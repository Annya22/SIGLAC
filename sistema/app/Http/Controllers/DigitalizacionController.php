<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\Certificado;
use App\Models\Digitalizacion;
use App\Models\ProcesamientoOcr;
use App\Services\Ocr\OcrProcessingService;
use App\Services\Ocr\OcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DigitalizacionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Listado del repositorio documental
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $buscar = trim((string) $request->get('buscar', ''));

        $digitalizaciones = Digitalizacion::query()
            ->select([
                'digitalizaciones.id',
                'digitalizaciones.acta_id',
                'digitalizaciones.tipo_documento',
                'digitalizaciones.nombre_original',
                'digitalizaciones.mime_type',
                'digitalizaciones.tamanio_bytes',
                'digitalizaciones.numero_paginas',
                'digitalizaciones.motor_ocr',
                'digitalizaciones.estado_ocr',
                'digitalizaciones.confianza_ocr',
                'digitalizaciones.estado_revision',

                /*
                | Recuperar la información estructurada
                | necesaria para identificar la persistencia
                | académica y el cierre documental.
                */

                'digitalizaciones.datos_extraidos',

                'digitalizaciones.activo',
                'digitalizaciones.created_by',
                'digitalizaciones.revisado_por',
                'digitalizaciones.created_at',
            ])
            ->addSelect([
                'procesamiento_activo_id' =>
                    ProcesamientoOcr::query()
                        ->select('id')
                        ->whereColumn(
                            'procesamientos_ocr.digitalizacion_id',
                            'digitalizaciones.id'
                        )
                        ->where(function ($query) {
                            $query->whereIn(
                                'estado',
                                ProcesamientoOcr::ESTADOS_ACTIVOS
                            )->orWhere('bloqueo_activo', true);
                        })
                        ->limit(1),

                'certificado_vinculado_id' =>
                    Certificado::query()
                        ->select('id')
                        ->whereColumn(
                            'certificados.digitalizacion_id',
                            'digitalizaciones.id'
                        )
                        ->limit(1),
            ])
            ->with([
                'acta.tipoActa',
                'acta.institucionEducativa',
                'createdBy',
                'revisadoPor',
            ])
            ->when(
                $buscar !== '',
                function ($query) use ($buscar) {

                    $query->where(
                        function ($subquery) use ($buscar) {

                            $subquery
                                ->where(
                                    'nombre_original',
                                    'like',
                                    "%{$buscar}%"
                                )
                                ->orWhere(
                                    'tipo_documento',
                                    'like',
                                    "%{$buscar}%"
                                )
                                ->orWhere(
                                    'estado_ocr',
                                    'like',
                                    "%{$buscar}%"
                                )
                                ->orWhere(
                                    'estado_revision',
                                    'like',
                                    "%{$buscar}%"
                                )
                                ->orWhereHas(
                                    'acta',
                                    function ($actaQuery) use ($buscar) {

                                        $actaQuery
                                            ->where(
                                                'numero_acta',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhere(
                                                'anio',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhereHas(
                                                'institucionEducativa',
                                                function ($institucionQuery) use ($buscar) {

                                                    $institucionQuery->where(
                                                        'nombre',
                                                        'like',
                                                        "%{$buscar}%"
                                                    );
                                                }
                                            );
                                    }
                                );
                        }
                    );
                }
            )
            ->orderByDesc('digitalizaciones.id')
            ->paginate(10)
            ->withQueryString();

        $ocrHabilitado = app(OcrService::class)
            ->isEnabled();

        $tiposDocumento = $this->tiposDocumento();

        return view(
            'digitalizaciones.index',
            compact(
                'digitalizaciones',
                'buscar',
                'ocrHabilitado',
                'tiposDocumento'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Formulario de carga documental
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $actas = Acta::query()
            ->with([
                'tipoActa',
                'institucionEducativa',
                'nivel',
                'grado',
            ])
            ->where('activo', true)
            ->orderByDesc('anio')
            ->orderByDesc('id')
            ->get();

        $tiposDocumento = $this->tiposDocumento();

        return view(
            'digitalizaciones.create',
            compact('actas', 'tiposDocumento')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar documento digitalizado
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $datos = $request->validate([

            'tipo_documento' => [
                'required',
                'string',
                Rule::in(
                    array_keys($this->tiposDocumento())
                ),
            ],

            'acta_id' => [
                'nullable',
                'integer',
                'exists:actas,id',
            ],

            'archivo' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:20480',
            ],

        ], [

            'tipo_documento.required' =>
                'Debe seleccionar el tipo de documento.',

            'tipo_documento.in' =>
                'El tipo de documento seleccionado no es válido.',

            'acta_id.exists' =>
                'El acta seleccionada no existe.',

            'archivo.required' =>
                'Debe seleccionar un documento para digitalizar.',

            'archivo.file' =>
                'El archivo seleccionado no es válido.',

            'archivo.mimes' =>
                'Solo se permiten archivos PDF, JPG, JPEG o PNG.',

            'archivo.max' =>
                'El archivo no debe superar los 20 MB.',

        ]);

        /*
        | Los certificados se vincularán mediante
        | su propio registro documental.
        */

        if (
            $datos['tipo_documento'] === 'certificado_historico'
            && ! empty($datos['acta_id'])
        ) {
            throw ValidationException::withMessages([
                'acta_id' => 'Un certificado histórico no debe '
                    . 'vincularse directamente como archivo de un acta. '
                    . 'Utilice el registro de certificados históricos.',
            ]);
        }

        $acta = null;

        if (! empty($datos['acta_id'])) {

            $acta = Acta::findOrFail(
                $datos['acta_id']
            );

            if (! $acta->activo) {
                throw ValidationException::withMessages([
                    'acta_id' =>
                        'El acta seleccionada se encuentra inactiva.',
                ]);
            }
        }

        $archivo = $request->file('archivo');

        $mimeType = $archivo->getMimeType();

        /*
        | La extensión se determina a partir
        | del contenido reconocido del archivo.
        */

        $extension = match ($mimeType) {

            'application/pdf' => 'pdf',

            'image/jpeg' => 'jpg',

            'image/png' => 'png',

            default => null,
        };

        if ($extension === null) {
            throw ValidationException::withMessages([
                'archivo' =>
                    'No se pudo identificar un formato permitido.',
            ]);
        }

        $hash = hash_file(
            'sha256',
            $archivo->getRealPath()
        );

        if ($hash === false) {
            throw ValidationException::withMessages([
                'archivo' =>
                    'No fue posible verificar la integridad del archivo.',
            ]);
        }

        $duplicado = Digitalizacion::query()
            ->where('hash_sha256', $hash)
            ->exists();

        if ($duplicado) {
            throw ValidationException::withMessages([
                'archivo' =>
                    'Este archivo ya fue registrado anteriormente en SIGLAC.',
            ]);
        }

        $nombreArchivo =
            Str::uuid()->toString() . '.' . $extension;

        $anio = $acta?->anio
            ? (string) $acta->anio
            : now()->format('Y');

        $directorio =
            'digitalizaciones/'
            . $anio
            . '/'
            . $datos['tipo_documento'];

        $rutaArchivo = null;

        try {

            DB::beginTransaction();

            $rutaArchivo = Storage::disk('local')
                ->putFileAs(
                    $directorio,
                    $archivo,
                    $nombreArchivo
                );

            if (! $rutaArchivo) {
                throw new \RuntimeException(
                    'No fue posible almacenar el archivo.'
                );
            }

            Digitalizacion::create([

                'acta_id' => $acta?->id,

                'tipo_documento' =>
                    $datos['tipo_documento'],

                'nombre_original' =>
                    $archivo->getClientOriginalName(),

                'nombre_archivo' =>
                    $nombreArchivo,

                'ruta_archivo' =>
                    $rutaArchivo,

                'mime_type' =>
                    $mimeType,

                'tamanio_bytes' =>
                    $archivo->getSize(),

                'numero_paginas' => null,

                'hash_sha256' => $hash,

                'motor_ocr' => null,

                'estado_ocr' => 'pendiente',

                'texto_ocr' => null,

                'datos_extraidos' => null,

                'confianza_ocr' => null,

                'error_ocr' => null,

                'estado_revision' => 'pendiente',

                'revisado_por' => null,

                'fecha_revision' => null,

                'observacion_revision' => null,

                'activo' => true,

                'created_by' => Auth::id(),

                'updated_by' => Auth::id(),

            ]);

            DB::commit();

        } catch (Throwable $exception) {

            DB::rollBack();

            if (
                $rutaArchivo
                && Storage::disk('local')
                    ->exists($rutaArchivo)
            ) {
                Storage::disk('local')
                    ->delete($rutaArchivo);
            }

            throw $exception;
        }

        return redirect()
            ->route('digitalizaciones.index')
            ->with(
                'success',
                'Documento digitalizado registrado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Descarga protegida del archivo original
    |--------------------------------------------------------------------------
    */

    public function descargar(
        Digitalizacion $digitalizacion
    ) {

        if (
            ! Storage::disk('local')
                ->exists($digitalizacion->ruta_archivo)
        ) {
            return redirect()
                ->route('digitalizaciones.index')
                ->with(
                    'error',
                    'El archivo físico no fue encontrado en el almacenamiento.'
                );
        }

        return Storage::disk('local')->download(
            $digitalizacion->ruta_archivo,
            $digitalizacion->nombre_original
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Activar o desactivar un documento
    |--------------------------------------------------------------------------
    */

    public function cambiarEstado(
        Digitalizacion $digitalizacion
    ) {

        $activo = DB::transaction(
            function () use ($digitalizacion) {

                /*
                | Obtener el documento actualizado y bloquear
                | el registro durante toda la operación.
                */

                $documento = Digitalizacion::query()
                    ->lockForUpdate()
                    ->findOrFail($digitalizacion->id);

                /*
                | Proteger documentos con persistencia académica,
                | cierre documental o validación definitiva.
                */

                $motivoBloqueo =
                    $this->obtenerMotivoBloqueoDocumental(
                        $documento
                    );

                if ($motivoBloqueo !== null) {

                    throw ValidationException::withMessages([

                        'ocr' => $motivoBloqueo,

                    ]);

                }

                /*
                | Impedir cambios de estado mientras exista
                | un procesamiento OCR activo.
                */

                if (
                    $documento->estado_ocr === 'procesando'
                    || $this->tieneProcesamientoActivo($documento)
                ) {
                    throw ValidationException::withMessages([

                        'ocr' => 'No puede cambiar el estado de un documento '
                            . 'mientras tiene un procesamiento OCR activo.',

                    ]);
                }

                /*
                | Cambiar el estado únicamente cuando no exista
                | ninguna restricción documental.
                */

                $documento->update([

                    'activo' => ! $documento->activo,

                    'updated_by' => Auth::id(),

                ]);

                return $documento->activo;
            },
            3
        );

        return redirect()
            ->route('digitalizaciones.index')
            ->with(
                'success',
                $activo
                    ? 'Digitalización activada correctamente.'
                    : 'Digitalización desactivada correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultar estado e historial OCR
    |--------------------------------------------------------------------------
    */

    public function estadoOcr(
        Digitalizacion $digitalizacion,
        OcrService $ocr
    ) {

        $procesamientos = ProcesamientoOcr::query()
            ->select([
                'id',
                'digitalizacion_id',
                'proveedor',
                'estado',
                'intentos',
                'consultas',
                'error',
                'fecha_inicio',
                'fecha_fin',
                'proxima_consulta',
                'limpieza_pendiente',
                'created_by',
                'created_at',
            ])
            ->with('createdBy:id,name')
            ->where(
                'digitalizacion_id',
                $digitalizacion->id
            )
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ocrHabilitado = $ocr->isEnabled();

        $procesamientoActivo =
            $this->tieneProcesamientoActivo(
                $digitalizacion
            );

        /*
        | Determinar si el documento tiene restricciones
        | derivadas de la persistencia o del cierre.
        */

        $motivoBloqueoDocumental =
            $this->obtenerMotivoBloqueoDocumental(
                $digitalizacion
            );

        $documentoProtegido =
            $motivoBloqueoDocumental !== null;

        /*
        | El inicio del OCR solamente se habilita cuando
        | todas las condiciones de seguridad se cumplen.
        */

        $puedeIniciar =
            Auth::user()->hasPermission(
                'digitalizaciones.procesar_ocr'
            )
            && $ocrHabilitado
            && $digitalizacion->activo
            && ! $procesamientoActivo
            && ! $documentoProtegido
            && in_array(
                $digitalizacion->estado_ocr,
                ['pendiente', 'error'],
                true
            )
            && ! in_array(
                $digitalizacion->estado_revision,
                ['validado', 'en_revision'],
                true
            );

        $tipoDocumento =
            $this->tiposDocumento()[
                $digitalizacion->tipo_documento
            ]
            ?? $digitalizacion->tipo_documento;

        return response()
            ->view(
                'digitalizaciones.ocr',
                compact(
                    'digitalizacion',
                    'procesamientos',
                    'ocrHabilitado',
                    'procesamientoActivo',
                    'puedeIniciar',
                    'tipoDocumento',
                    'documentoProtegido',
                    'motivoBloqueoDocumental'
                )
            )
            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Solicitar procesamiento OCR
    |--------------------------------------------------------------------------
    */

    public function iniciarOcr(
        Request $request,
        Digitalizacion $digitalizacion,
        OcrProcessingService $service
    ) {

        $request->validate([
            'confirmar_procesamiento' => [
                'required',
                'accepted',
            ],
        ], [
            'confirmar_procesamiento.accepted' =>
                'Debe confirmar el procesamiento externo del documento.',

            'confirmar_procesamiento.required' =>
                'Debe confirmar el procesamiento externo del documento.',
        ]);

        try {

            DB::transaction(function () use (
                $digitalizacion,
                $service
            ) {

                $documento = Digitalizacion::query()
                    ->lockForUpdate()
                    ->findOrFail($digitalizacion->id);

                /*
                | Protección adicional contra el reinicio OCR
                | de documentos almacenados o cerrados.
                */

                $motivoBloqueo =
                    $this->obtenerMotivoBloqueoDocumental(
                        $documento
                    );

                if ($motivoBloqueo !== null) {

                    throw ValidationException::withMessages([

                        'ocr' => $motivoBloqueo,

                    ]);

                }

                /*
                | Verificar que el documento se encuentre activo.
                */

                if (! $documento->activo) {

                    throw ValidationException::withMessages([

                        'ocr' => 'No puede procesar un documento inactivo.',

                    ]);

                }

                /*
                | No permitir procesamientos simultáneos.
                */

                if (
                    $documento->estado_ocr === 'procesando'
                    || $this->tieneProcesamientoActivo($documento)
                ) {

                    throw ValidationException::withMessages([

                        'ocr' => 'El documento ya tiene '
                            . 'un procesamiento OCR activo.',

                    ]);

                }

                /*
                | No sustituir resultados OCR exitosos
                | durante esta etapa de implementación.
                */

                if (
                    ! in_array(
                        $documento->estado_ocr,
                        ['pendiente', 'error'],
                        true
                    )
                ) {
                    throw ValidationException::withMessages([

                        'ocr' => 'El estado actual del documento '
                            . 'no permite iniciar otro procesamiento.',

                    ]);
                }

                /*
                | No sustituir una revisión académica iniciada
                | o definitivamente validada.
                */

                if (
                    in_array(
                        $documento->estado_revision,
                        ['validado', 'en_revision'],
                        true
                    )
                ) {

                    throw ValidationException::withMessages([

                        'ocr' => 'El estado de revisión documental '
                            . 'no permite iniciar otro procesamiento OCR.',

                    ]);

                }

                /*
                | Solicitar el procesamiento al servicio OCR.
                */

                $service->solicitar(
                    $documento,
                    (int) Auth::id()
                );

            });

        } catch (ValidationException $exception) {

            throw $exception;

        } catch (Throwable $exception) {

            Log::warning(
                'No se pudo registrar el procesamiento OCR.',
                [
                    'digitalizacion_id' => $digitalizacion->id,
                    'tipo_error' => get_class($exception),
                ]
            );

            return redirect()
                ->route(
                    'digitalizaciones.ocr.estado',
                    $digitalizacion
                )
                ->with(
                    'error',
                    'No se pudo registrar el procesamiento OCR. '
                    . 'Verifique la configuración del servicio.'
                );
        }

        return redirect()
            ->route(
                'digitalizaciones.ocr.estado',
                $digitalizacion
            )
            ->with(
                'success',
                'Procesamiento OCR registrado y enviado a la cola.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Protección de persistencia y cierre documental
    |--------------------------------------------------------------------------
    */

    private function obtenerMotivoBloqueoDocumental(
        Digitalizacion $digitalizacion
    ): ?string {

        /*
        | El estado validado representa una revisión definitiva.
        */

        if (
            $digitalizacion->estado_revision === 'validado'
        ) {

            return 'El documento fue validado definitivamente. '
                . 'No se permite realizar esta modificación.';

        }

        /*
        | Obtener los datos estructurados del documento.
        */

        $datos = $digitalizacion->datos_extraidos;

        /*
        | Un documento sin datos OCR todavía no tiene
        | indicadores de persistencia o cierre.
        */

        if ($datos === null) {

            return null;

        }

        /*
        | Aplicar una protección conservadora cuando
        | la estructura documental no sea válida.
        */

        if (! is_array($datos)) {

            return 'La información documental tiene un formato '
                . 'inválido y requiere verificación.';

        }

        /*
        | Proteger el cierre documental definitivo.
        */

        if (
            array_key_exists(
                'cierre_documental',
                $datos
            )
        ) {

            return 'El documento cuenta con un cierre documental. '
                . 'No se permite realizar esta modificación.';

        }

        /*
        | Proteger la información académica almacenada,
        | incluso cuando el cierre todavía esté pendiente.
        */

        if (
            array_key_exists(
                'persistencia_academica',
                $datos
            )
        ) {

            return 'La información académica del documento '
                . 'ya fue almacenada. '
                . 'No se permite realizar esta modificación.';

        }

        /*
        | No se identificaron restricciones documentales.
        */

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas auxiliares
    |--------------------------------------------------------------------------
    */

    private function tieneProcesamientoActivo(
        Digitalizacion $digitalizacion
    ): bool {

        return ProcesamientoOcr::query()
            ->where(
                'digitalizacion_id',
                $digitalizacion->id
            )
            ->where(function ($query) {
                $query->whereIn(
                    'estado',
                    ProcesamientoOcr::ESTADOS_ACTIVOS
                )->orWhere('bloqueo_activo', true);
            })
            ->exists();
    }

    private function tiposDocumento(): array
    {
        return [

            'acta_historica' =>
                'Acta histórica',

            'acta_subsanacion' =>
                'Acta de subsanación',

            'certificado_historico' =>
                'Certificado histórico',

            'otro_documento' =>
                'Otro documento histórico',

        ];
    }
}