<?php

namespace App\Http\Controllers;

use App\Models\Certificado;
use App\Models\Solicitud;
use App\Models\SolicitudCertificado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SolicitudCertificadoController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Buscar certificados históricos
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request,
        Solicitud $solicitud
    ) {
        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:250',
        ]);

        $buscar = trim(
            (string) ($filtros['buscar'] ?? '')
        );

        $usuario = $request->user();

        $puedeVerEstudiantes = $usuario->hasPermission(
            'estudiantes.ver'
        );

        $puedeVerDigitalizaciones = $usuario->hasPermission(
            'digitalizaciones.ver'
        );

        $puedeDescargar = $puedeVerDigitalizaciones
            && $usuario->hasPermission(
                'digitalizaciones.descargar'
            );

        $puedeVincular = $usuario->hasPermission(
            'solicitudes.vincular_documentos'
        ) && $this->esEditable($solicitud);

        /*
        |--------------------------------------------------------------------------
        | Certificados vinculados
        |--------------------------------------------------------------------------
        */

        $vinculos = SolicitudCertificado::query()
            ->where('solicitud_id', $solicitud->id)
            ->with([
                'certificado.institucionEducativa',
                'certificado.nivel',
                'certificado.ubicacion',
            ])
            ->orderByDesc('activo')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'pagina_vinculos')
            ->withQueryString();

        if ($puedeVerEstudiantes) {

            $vinculos->getCollection()->load(
                'certificado.estudiante'
            );
        }

        if ($puedeVerDigitalizaciones) {

            $vinculos->getCollection()->load(
                'certificado.digitalizacion'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Certificados disponibles
        |--------------------------------------------------------------------------
        */

        $query = Certificado::query()
            ->where('certificados.activo', true)
            ->with([
                'institucionEducativa',
                'nivel',
                'ubicacion',
            ])
            ->whereHas('estudiante', function ($subquery) {

                $subquery->where('activo', true);

            })
            ->whereNotIn(
                'certificados.id',
                SolicitudCertificado::query()
                    ->where('solicitud_id', $solicitud->id)
                    ->where('activo', true)
                    ->select('certificado_id')
            );

        if ($puedeVerEstudiantes) {
            $query->with('estudiante');
        }

        if ($puedeVerDigitalizaciones) {
            $query->with('digitalizacion');
        }

        /*
        |--------------------------------------------------------------------------
        | Correspondencia con registros identificados
        |--------------------------------------------------------------------------
        */

        if ($solicitud->estudiante_id !== null) {

            $query->where(
                'estudiante_id',
                $solicitud->estudiante_id
            );
        }

        if ($solicitud->institucion_educativa_id !== null) {

            $query->where(
                'institucion_educativa_id',
                $solicitud->institucion_educativa_id
            );
        }

        if ($solicitud->nivel_id !== null) {

            $query->where(
                'nivel_id',
                $solicitud->nivel_id
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Búsqueda general
        |--------------------------------------------------------------------------
        */

        if ($buscar !== '') {

            $query->where(function ($subquery) use (
                $buscar,
                $puedeVerEstudiantes
            ) {

                $subquery
                    ->where(
                        'numero_serie',
                        'like',
                        "%{$buscar}%"
                    )
                    ->orWhereHas(
                        'institucionEducativa',
                        function ($institucionQuery) use ($buscar) {

                            $institucionQuery
                                ->where('nombre', 'like', "%{$buscar}%")
                                ->orWhere(
                                    'codigo_modular',
                                    'like',
                                    "%{$buscar}%"
                                );
                        }
                    );

                if ($puedeVerEstudiantes) {

                    $subquery->orWhereHas(
                        'estudiante',
                        function ($estudianteQuery) use ($buscar) {

                            $estudianteQuery
                                ->where('numero_documento', 'like', "%{$buscar}%")
                                ->orWhere('nombres', 'like', "%{$buscar}%")
                                ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                                ->orWhere('apellido_materno', 'like', "%{$buscar}%")
                                ->orWhereRaw(
                                    "CONCAT_WS(
                                        ' ',
                                        apellido_paterno,
                                        apellido_materno,
                                        nombres
                                    ) LIKE ?",
                                    ["%{$buscar}%"]
                                );
                        }
                    );
                }
            });
        }

        $certificados = $query
            ->orderByDesc('fecha_emision')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'pagina_certificados')
            ->withQueryString();

        return view(
            'solicitudes.certificados',
            compact(
                'solicitud',
                'certificados',
                'vinculos',
                'buscar',
                'puedeVerEstudiantes',
                'puedeVerDigitalizaciones',
                'puedeDescargar',
                'puedeVincular'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Vincular certificado
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        Solicitud $solicitud
    ) {
        $datos = $request->validate([
            'certificado_id' => 'required|integer|min:1',
            'observaciones' => 'nullable|string|max:5000',
        ]);

        $usuarioId = $request->user()->id;

        DB::transaction(function () use (
            $solicitud,
            $datos,
            $usuarioId
        ) {

            $solicitudActual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            $this->validarEdicion($solicitudActual);

            $certificado = Certificado::query()
                ->where('activo', true)
                ->lockForUpdate()
                ->findOrFail($datos['certificado_id']);

            $this->validarCorrespondencia(
                $solicitudActual,
                $certificado
            );

            $estudianteActivo = DB::table('estudiantes')
                ->where('id', $certificado->estudiante_id)
                ->where('activo', true)
                ->lockForUpdate()
                ->first();

            if (!$estudianteActivo) {

                throw ValidationException::withMessages([
                    'certificado_id' =>
                        'El estudiante titular no se encuentra activo.',
                ]);
            }

            $vinculo = SolicitudCertificado::query()
                ->where('solicitud_id', $solicitudActual->id)
                ->where('certificado_id', $certificado->id)
                ->lockForUpdate()
                ->first();

            if ($vinculo && $vinculo->activo) {

                throw ValidationException::withMessages([
                    'certificado_id' =>
                        'El certificado ya se encuentra vinculado.',
                ]);
            }

            $reactivado = $vinculo !== null;

            if (!$vinculo) {

                $vinculo = new SolicitudCertificado();

                $vinculo->solicitud_id = $solicitudActual->id;
                $vinculo->certificado_id = $certificado->id;
                $vinculo->created_by = $usuarioId;
            }

            $vinculo->activo = true;

            $vinculo->observaciones =
                $datos['observaciones'] ?? null;

            $vinculo->updated_by = $usuarioId;

            $vinculo->save();

            $detalle = $reactivado
                ? 'Se reactivó el vínculo del certificado histórico.'
                : 'Se vinculó un certificado histórico.';

            $detalle .= ' Certificado ID: ' . $certificado->id;

            if ($certificado->numero_serie) {

                $detalle .= '. Serie: '
                    . $certificado->numero_serie;
            }

            if (!empty($datos['observaciones'])) {

                $detalle .= '. Observaciones: '
                    . $datos['observaciones'];
            }

            $this->registrarEvento(
                $solicitudActual,
                $usuarioId,
                $detalle
            );
        });

        return redirect()
            ->route('solicitudes.certificados.index', $solicitud)
            ->with(
                'success',
                'Certificado vinculado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Desvinculación lógica
    |--------------------------------------------------------------------------
    */

    public function desvincular(
        Request $request,
        Solicitud $solicitud,
        SolicitudCertificado $solicitudCertificado
    ) {
        $datos = $request->validate([
            'motivo' => 'required|string|min:5|max:5000',
        ]);

        $usuarioId = $request->user()->id;

        DB::transaction(function () use (
            $solicitud,
            $solicitudCertificado,
            $datos,
            $usuarioId
        ) {

            $solicitudActual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            $this->validarEdicion($solicitudActual);

            $vinculo = SolicitudCertificado::query()
                ->where('solicitud_id', $solicitudActual->id)
                ->lockForUpdate()
                ->findOrFail($solicitudCertificado->id);

            if (!$vinculo->activo) {

                throw ValidationException::withMessages([
                    'motivo' =>
                        'El vínculo ya se encuentra inactivo.',
                ]);
            }

            $vinculo->activo = false;
            $vinculo->updated_by = $usuarioId;
            $vinculo->save();

            $detalle = 'Se desvinculó el certificado histórico ID: '
                . $vinculo->certificado_id
                . '. Motivo: '
                . $datos['motivo'];

            $this->registrarEvento(
                $solicitudActual,
                $usuarioId,
                $detalle
            );
        });

        return redirect()
            ->route('solicitudes.certificados.index', $solicitud)
            ->with(
                'success',
                'Certificado desvinculado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Control del estado administrativo
    |--------------------------------------------------------------------------
    */

    private function esEditable(
        Solicitud $solicitud
    ): bool {
        return $solicitud->fecha_cierre === null
            && in_array(
                $solicitud->estado,
                [
                    'en_busqueda',
                    'observada',
                ],
                true
            );
    }

    private function validarEdicion(
        Solicitud $solicitud
    ): void {
        if (!$this->esEditable($solicitud)) {

            throw ValidationException::withMessages([
                'solicitud' =>
                    'La solicitud no permite modificar sus vínculos documentales.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Correspondencia académica
    |--------------------------------------------------------------------------
    */

    private function validarCorrespondencia(
        Solicitud $solicitud,
        Certificado $certificado
    ): void {
        $campos = [
            'estudiante_id' => 'estudiante',
            'institucion_educativa_id' => 'institución educativa',
            'nivel_id' => 'nivel educativo',
        ];

        foreach ($campos as $campo => $etiqueta) {

            if (
                $solicitud->{$campo} !== null
                && (int) $solicitud->{$campo}
                    !== (int) $certificado->{$campo}
            ) {

                throw ValidationException::withMessages([
                    'certificado_id' =>
                        'El certificado no corresponde al '
                        . $etiqueta
                        . ' identificado en la solicitud.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Trazabilidad administrativa
    |--------------------------------------------------------------------------
    */

    private function registrarEvento(
        Solicitud $solicitud,
        int $usuarioId,
        string $detalle
    ): void {
        $fecha = now();

        DB::table('eventos_solicitud')->insert([
            'solicitud_id' => $solicitud->id,
            'usuario_id' => $usuarioId,
            'tipo' => 'observacion',
            'estado_anterior' => null,
            'estado_nuevo' => null,
            'detalle' => $detalle,
            'fecha' => $fecha,
            'created_at' => $fecha,
            'updated_at' => $fecha,
        ]);

        DB::table('solicitudes')
            ->where('id', $solicitud->id)
            ->update([
                'updated_by' => $usuarioId,
                'updated_at' => $fecha,
            ]);
    }
}