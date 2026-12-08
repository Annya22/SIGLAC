<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\Asignatura;
use App\Models\Certificado;
use App\Models\Estudiante;
use App\Models\EventoSolicitud;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\Nivel;
use App\Models\Solicitud;
use App\Models\SolicitudActa;
use App\Models\SolicitudCertificado;
use App\Models\SolicitudSubsanacion;
use App\Models\Subsanacion;
use App\Models\TipoActa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SolicitudController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LISTADO Y BÚSQUEDA DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $buscar = trim((string) $request->get('buscar', ''));
        $estado = trim((string) $request->get('estado', ''));

        $query = Solicitud::query()
            ->with([
                'estudiante',
                'institucionEducativa',
                'nivel',
                'createdBy',
            ]);

        if ($buscar !== '') {
            $query->where(function ($subquery) use ($buscar) {
                $subquery
                    ->where('codigo', 'like', "%{$buscar}%")
                    ->orWhere('numero_documento', 'like', "%{$buscar}%")
                    ->orWhere('nombres_solicitante', 'like', "%{$buscar}%")
                    ->orWhere('apellidos_solicitante', 'like', "%{$buscar}%")
                    ->orWhere('nombres_estudiante_declarados', 'like', "%{$buscar}%")
                    ->orWhere('institucion_declarada', 'like', "%{$buscar}%")
                    ->orWhereRaw(
                        "CONCAT_WS(
                            ' ',
                            nombres_solicitante,
                            apellidos_solicitante
                        ) LIKE ?",
                        ["%{$buscar}%"]
                    );
            });
        }

        if (in_array($estado, [
            'en_busqueda',
            'observada',
            'atendida',
            'no_localizada',
        ], true)) {
            $query->where('estado', $estado);
        }

        $solicitudes = $query
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view(
            'solicitudes.index',
            compact('solicitudes', 'buscar', 'estado')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE REGISTRO
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $estudiantes = Estudiante::query()
            ->where('activo', true)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        $instituciones = InstitucionEducativa::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $niveles = Nivel::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'solicitudes.create',
            compact('estudiantes', 'instituciones', 'niveles')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR SOLICITUD
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $datos = $request->validate(
            [
                'tipo_documento' => [
                    'nullable', 'string', 'max:20',
                ],

                'numero_documento' => [
                    'nullable', 'string', 'max:30',
                ],

                'nombres_solicitante' => [
                    'required', 'string', 'max:150',
                ],

                'apellidos_solicitante' => [
                    'nullable', 'string', 'max:150',
                ],

                'celular' => [
                    'nullable', 'string', 'max:30',
                ],

                'correo' => [
                    'nullable', 'email', 'max:254',
                ],

                'nombres_estudiante_declarados' => [
                    'nullable', 'string', 'max:250',
                ],

                'institucion_declarada' => [
                    'nullable', 'string', 'max:200',
                ],

                'nivel_declarado' => [
                    'nullable', 'string', 'max:50',
                ],

                'estudiante_id' => [
                    'nullable', 'integer', 'exists:estudiantes,id',
                ],

                'institucion_educativa_id' => [
                    'nullable',
                    'integer',
                    'exists:instituciones_educativas,id',
                ],

                'nivel_id' => [
                    'nullable', 'integer', 'exists:niveles,id',
                ],

                'anio_inicio_declarado' => [
                    'nullable', 'integer', 'between:1,9999',
                ],

                'anio_fin_declarado' => [
                    'nullable',
                    'integer',
                    'between:1,9999',
                    'gte:anio_inicio_declarado',
                ],

                'declara_desaprobado' => [
                    'required', 'in:si,no,no_precisa',
                ],

                'observaciones' => [
                    'nullable', 'string',
                ],
            ],
            [
                'nombres_solicitante.required' =>
                    'Ingrese los nombres del solicitante.',

                'correo.email' =>
                    'Ingrese un correo electrónico válido.',

                'estudiante_id.exists' =>
                    'El estudiante seleccionado no existe.',

                'institucion_educativa_id.exists' =>
                    'La institución educativa seleccionada no existe.',

                'nivel_id.exists' =>
                    'El nivel seleccionado no existe.',

                'anio_inicio_declarado.between' =>
                    'El año inicial declarado no es válido.',

                'anio_fin_declarado.between' =>
                    'El año final declarado no es válido.',

                'anio_fin_declarado.gte' =>
                    'El año final no puede ser menor que el año inicial.',

                'declara_desaprobado.in' =>
                    'Seleccione una opción válida sobre cursos desaprobados.',
            ]
        );

        DB::transaction(function () use ($datos) {

            $solicitud = Solicitud::create([
                'codigo' => 'TEMP-' . Str::uuid(),
                'fecha_ingreso' => now(),

                'tipo_documento' =>
                    $datos['tipo_documento'] ?? null,

                'numero_documento' =>
                    $datos['numero_documento'] ?? null,

                'nombres_solicitante' =>
                    $datos['nombres_solicitante'],

                'apellidos_solicitante' =>
                    $datos['apellidos_solicitante'] ?? null,

                'celular' =>
                    $datos['celular'] ?? null,

                'correo' =>
                    $datos['correo'] ?? null,

                'nombres_estudiante_declarados' =>
                    $datos['nombres_estudiante_declarados'] ?? null,

                'institucion_declarada' =>
                    $datos['institucion_declarada'] ?? null,

                'nivel_declarado' =>
                    $datos['nivel_declarado'] ?? null,

                'estudiante_id' =>
                    $datos['estudiante_id'] ?? null,

                'institucion_educativa_id' =>
                    $datos['institucion_educativa_id'] ?? null,

                'nivel_id' =>
                    $datos['nivel_id'] ?? null,

                'anio_inicio_declarado' =>
                    $datos['anio_inicio_declarado'] ?? null,

                'anio_fin_declarado' =>
                    $datos['anio_fin_declarado'] ?? null,

                'declara_desaprobado' =>
                    $datos['declara_desaprobado'],

                'estado' => 'en_busqueda',
                'observaciones' => $datos['observaciones'] ?? null,
                'respuesta' => null,
                'fecha_cierre' => null,
                'created_by' => auth()->id(),
                'updated_by' => null,
            ]);

            $solicitud->codigo = sprintf(
                'SOL-%s-%06d',
                now()->format('Y'),
                $solicitud->id
            );

            $solicitud->save();

            EventoSolicitud::create([
                'solicitud_id' => $solicitud->id,
                'usuario_id' => auth()->id(),
                'tipo' => 'registro',
                'estado_anterior' => null,
                'estado_nuevo' => 'en_busqueda',
                'detalle' =>
                    'Solicitud registrada e iniciada en estado En búsqueda.',
                'fecha' => now(),
            ]);
        });

        return redirect()
            ->route('solicitudes.index')
            ->with(
                'success',
                'La solicitud fue registrada correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | MOSTRAR DETALLE DE SOLICITUD
    |--------------------------------------------------------------------------
    */

    public function show(Solicitud $solicitud)
    {
        $solicitud->load([
            'estudiante',
            'institucionEducativa',
            'nivel',
            'createdBy',
            'updatedBy',

            // Actas vinculadas activas.

            'solicitudActas' => function ($query) {
                $query
                    ->where('activo', true)
                    ->with([
                        'acta.tipoActa',
                        'acta.institucionEducativa',
                        'acta.nivel',
                        'acta.grado',
                        'acta.ubicacion',
                    ])
                    ->orderByDesc('created_at');
            },

            // Subsanaciones vinculadas activas.

            'solicitudSubsanaciones' => function ($query) {
                $query
                    ->where('activo', true)
                    ->with([
                        'subsanacion.cursoDesaprobado.asignatura',

                        'subsanacion.cursoDesaprobado.actaEstudiante.estudiante',

                        'subsanacion.cursoDesaprobado.actaEstudiante.acta.tipoActa',

                        'subsanacion.cursoDesaprobado.actaEstudiante.acta.institucionEducativa',

                        'subsanacion.cursoDesaprobado.actaEstudiante.acta.nivel',

                        'subsanacion.cursoDesaprobado.actaEstudiante.acta.grado',

                        'subsanacion.cursoDesaprobado.actaEstudiante.acta.ubicacion',

                        'subsanacion.actaSubsanacion.tipoActa',

                        'subsanacion.actaSubsanacion.institucionEducativa',

                        'subsanacion.actaSubsanacion.nivel',

                        'subsanacion.actaSubsanacion.grado',

                        'subsanacion.actaSubsanacion.ubicacion',
                    ])
                    ->orderByDesc('created_at');
            },

            // Historial de atención.

            'eventos' => function ($query) {
                $query
                    ->with('usuario')
                    ->orderByDesc('fecha')
                    ->orderByDesc('id');
            },
        ]);

        /*
        |--------------------------------------------------------------------------
        | INTEGRACIÓN DE CERTIFICADOS HISTÓRICOS
        |--------------------------------------------------------------------------
        |
        | La consulta detallada de certificados se realiza mediante
        | SolicitudCertificadoController, en una interfaz independiente.
        |
        | De esta manera se conservan sus permisos específicos,
        | la paginación y el historial de vinculaciones sin duplicar
        | consultas documentales en la vista general de la solicitud.
        |
        */

        return view(
            'solicitudes.show',
            compact('solicitud')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE EDICIÓN
    |--------------------------------------------------------------------------
    */

    public function edit(Solicitud $solicitud)
    {
        /*
        |--------------------------------------------------------------------------
        | Verificar estado administrativo
        |--------------------------------------------------------------------------
        */

        if (!$this->solicitudEsEditable($solicitud)) {
            return redirect()
                ->route('solicitudes.show', $solicitud)
                ->with(
                    'error',
                    'La solicitud está cerrada o no se encuentra habilitada para edición. Debe verificar su estado antes de modificarla.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Estudiantes disponibles
        |--------------------------------------------------------------------------
        */

        $estudiantes = Estudiante::query()
            ->where(function ($query) use ($solicitud) {
                $query->where('activo', true);

                if ($solicitud->estudiante_id !== null) {
                    $query->orWhere(
                        'id',
                        $solicitud->estudiante_id
                    );
                }
            })
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Instituciones educativas disponibles
        |--------------------------------------------------------------------------
        */

        $instituciones = InstitucionEducativa::query()
            ->where(function ($query) use ($solicitud) {
                $query->where('activo', true);

                if ($solicitud->institucion_educativa_id !== null) {
                    $query->orWhere(
                        'id',
                        $solicitud->institucion_educativa_id
                    );
                }
            })
            ->orderBy('nombre')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Niveles educativos disponibles
        |--------------------------------------------------------------------------
        */

        $niveles = Nivel::query()
            ->where(function ($query) use ($solicitud) {
                $query->where('activo', true);

                if ($solicitud->nivel_id !== null) {
                    $query->orWhere(
                        'id',
                        $solicitud->nivel_id
                    );
                }
            })
            ->orderBy('nombre')
            ->get();

        return view(
            'solicitudes.edit',
            compact(
                'solicitud',
                'estudiantes',
                'instituciones',
                'niveles'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR REGISTROS IDENTIFICADOS
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Solicitud $solicitud
    ) {
        return DB::transaction(function () use ($request, $solicitud) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear solicitud durante la actualización
            |--------------------------------------------------------------------------
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            /*
            |--------------------------------------------------------------------------
            | Verificar estado administrativo actualizado
            |--------------------------------------------------------------------------
            */

            if (!$this->solicitudEsEditable($actual)) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'La solicitud está cerrada o no se encuentra habilitada para edición. Debe verificar su estado antes de modificarla.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Definir campos identificados
            |--------------------------------------------------------------------------
            */

            $campos = [
                'estudiante_id' => [
                    'estudiantes',
                    'Estudiante identificado',
                ],

                'institucion_educativa_id' => [
                    'instituciones_educativas',
                    'Institución identificada',
                ],

                'nivel_id' => [
                    'niveles',
                    'Nivel identificado',
                ],
            ];

            /*
            |--------------------------------------------------------------------------
            | Construir reglas de validación
            |--------------------------------------------------------------------------
            */

            $reglas = [];
            $mensajes = [];

            foreach ($campos as $campo => [$tabla, $etiqueta]) {

                $idActual = $actual->getAttribute($campo);

                $reglas[$campo] = [
                    'present',
                    'nullable',
                    'integer',

                    \Illuminate\Validation\Rule::exists($tabla, 'id')
                        ->where(function ($query) use ($idActual) {

                            $query->where(
                                function ($subquery) use ($idActual) {

                                    $subquery->where('activo', true);

                                    if ($idActual !== null) {
                                        $subquery->orWhere(
                                            'id',
                                            $idActual
                                        );
                                    }
                                }
                            );
                        }),
                ];

                $mensajes[$campo . '.present'] =
                    'El campo ' . $etiqueta . ' no está presente.';

                $mensajes[$campo . '.exists'] =
                    'El registro seleccionado para ' . $etiqueta .
                    ' no existe o está inactivo.';
            }

            /*
            |--------------------------------------------------------------------------
            | Validar información recibida
            |--------------------------------------------------------------------------
            */

            $datos = $request->validate(
                $reglas,
                $mensajes
            );

            /*
            |--------------------------------------------------------------------------
            | Normalizar registros identificados
            |--------------------------------------------------------------------------
            */

            $nuevosRegistros = [];

            foreach ($campos as $campo => [$tabla, $etiqueta]) {

                $nuevosRegistros[$campo] =
                    $datos[$campo] === null
                        ? null
                        : (int) $datos[$campo];

            }

            /*
            |--------------------------------------------------------------------------
            | Identificar cambios solicitados
            |--------------------------------------------------------------------------
            */

            $cambios = [];

            foreach ($campos as $campo => [$tabla, $etiqueta]) {

                $anterior = $actual->getAttribute($campo);

                $anteriorNormalizado = $anterior === null
                    ? null
                    : (int) $anterior;

                $nuevo = $nuevosRegistros[$campo];

                if ($anteriorNormalizado !== $nuevo) {

                    $cambios[] = sprintf(
                        '%s: %s → %s',
                        $etiqueta,

                        $anterior === null
                            ? 'Sin identificar'
                            : 'ID ' . $anterior,

                        $nuevo === null
                            ? 'Sin identificar'
                            : 'ID ' . $nuevo
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Evitar actualizaciones innecesarias
            |--------------------------------------------------------------------------
            */

            if ($cambios === []) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'success',
                        'No se realizaron cambios en la solicitud.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDAR COMPATIBILIDAD CON CERTIFICADOS HISTÓRICOS
            |--------------------------------------------------------------------------
            |
            | Los registros identificados no deben entrar en conflicto
            | con los certificados que mantienen una vinculación activa.
            |
            | La validación se realiza dentro de la misma transacción
            | y antes de modificar los atributos de la solicitud.
            |
            | No se desactivan automáticamente vinculaciones ni se
            | modifican los certificados originales.
            |
            */

            $this->validarCompatibilidadCertificados(
                $actual,
                $nuevosRegistros
            );

            /*
            |--------------------------------------------------------------------------
            | Aplicar cambios validados
            |--------------------------------------------------------------------------
            */

            foreach ($nuevosRegistros as $campo => $nuevo) {

                $actual->setAttribute(
                    $campo,
                    $nuevo
                );

            }

            /*
            |--------------------------------------------------------------------------
            | Actualizar auditoría
            |--------------------------------------------------------------------------
            */

            $actual->updated_by = auth()->id();

            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Registrar cambios en el historial
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => auth()->id(),
                'tipo' => 'observacion',
                'estado_anterior' => null,
                'estado_nuevo' => null,

                'detalle' =>
                    'Actualización de registros identificados. ' .
                    implode('; ', $cambios) . '.',

                'fecha' => now(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Regresar al detalle de la solicitud
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'Los registros identificados fueron actualizados correctamente.'
                );
        });
    }
        /*
    |--------------------------------------------------------------------------
    | REGISTRAR OBSERVACIONES DE SEGUIMIENTO
    |--------------------------------------------------------------------------
    */

    public function registrarObservacion(
        Request $request,
        Solicitud $solicitud
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.registrar_observacion'
            ),
            403
        );

        $datos = $request->validate(
            [
                'observacion' => [
                    'required', 'string', 'max:2000',
                ],
            ],
            [
                'observacion.required' =>
                    'Ingrese una observación de seguimiento.',

                'observacion.string' =>
                    'La observación debe contener texto válido.',

                'observacion.max' =>
                    'La observación no puede superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use ($datos, $solicitud) {

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            if (!$this->solicitudEsEditable($actual)) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'No se pueden registrar observaciones en una solicitud cerrada o que no se encuentre habilitada para seguimiento. Verifique su estado administrativo.'
                    );
            }

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => auth()->id(),
                'tipo' => 'observacion',
                'estado_anterior' => null,
                'estado_nuevo' => null,
                'detalle' => trim($datos['observacion']),
                'fecha' => now(),
            ]);

            $actual->updated_by = auth()->id();
            $actual->updated_at = now();
            $actual->save();

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'La observación de seguimiento fue registrada correctamente.'
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | CAMBIAR ESTADO DE SOLICITUD
    |--------------------------------------------------------------------------
    */

    public function cambiarEstado(
        Request $request,
        Solicitud $solicitud
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.cambiar_estado'
            ),
            403
        );

        $datos = $request->validate(
            [
                'estado' => [
                    'required',
                    'string',
                    'in:en_busqueda,observada',
                ],

                'motivo' => [
                    'required', 'string', 'max:2000',
                ],
            ],
            [
                'estado.required' =>
                    'Seleccione el nuevo estado de la solicitud.',

                'estado.string' =>
                    'El estado seleccionado no es válido.',

                'estado.in' =>
                    'Solo se permiten cambios entre los estados En búsqueda y Observada.',

                'motivo.required' =>
                    'Ingrese el motivo del cambio de estado.',

                'motivo.string' =>
                    'El motivo debe contener texto válido.',

                'motivo.max' =>
                    'El motivo no puede superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use ($datos, $solicitud) {

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            if (!$this->solicitudEsEditable($actual)) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'La solicitud está cerrada o no se encuentra habilitada para cambios de estado. Verifique su estado administrativo.'
                    );
            }

            $estadoAnterior = $actual->estado;
            $estadoNuevo = $datos['estado'];
            $motivo = trim($datos['motivo']);

            if ($estadoAnterior === $estadoNuevo) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'success',
                        'La solicitud ya se encuentra en el estado seleccionado. No se realizaron cambios.'
                    );
            }

            $actual->estado = $estadoNuevo;
            $actual->updated_by = auth()->id();
            $actual->updated_at = now();
            $actual->save();

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => auth()->id(),
                'tipo' => 'cambio_estado',
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'detalle' => $motivo,
                'fecha' => now(),
            ]);

            $estadoTexto = match ($estadoNuevo) {
                'en_busqueda' => 'En búsqueda',
                'observada' => 'Observada',
            };

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'El estado de la solicitud fue actualizado correctamente a: ' .
                    $estadoTexto . '.'
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | CIERRE DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    public function cerrarSolicitud(
        Request $request,
        Solicitud $solicitud
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.cambiar_estado'
            ),
            403
        );

        $datos = $request->validate(
            [
                'estado_cierre' => [
                    'required',
                    'string',
                    'in:atendida,no_localizada',
                ],

                'respuesta' => [
                    'required', 'string', 'max:2000',
                ],
            ],
            [
                'estado_cierre.required' =>
                    'Seleccione el estado final de la solicitud.',

                'estado_cierre.string' =>
                    'El estado final seleccionado no es válido.',

                'estado_cierre.in' =>
                    'La solicitud únicamente puede cerrarse como Atendida o No localizada.',

                'respuesta.required' =>
                    'Ingrese la respuesta o conclusión de la atención.',

                'respuesta.string' =>
                    'La respuesta debe contener texto válido.',

                'respuesta.max' =>
                    'La respuesta no puede superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use ($datos, $solicitud) {

            /*
            |--------------------------------------------------------------------------
            | Bloqueo administrativo de la solicitud
            |--------------------------------------------------------------------------
            |
            | El bloqueo permite coordinar el cierre con las operaciones
            | de actualización y vinculación documental que utilizan
            | el mismo registro de solicitud dentro de una transacción.
            |
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            /*
            |--------------------------------------------------------------------------
            | Verificar condiciones de cierre
            |--------------------------------------------------------------------------
            */

            if (!$this->solicitudEsEditable($actual)) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'La solicitud ya se encuentra cerrada o presenta una condición administrativa que impide realizar el cierre.'
                    );
            }

            $estadoAnterior = $actual->estado;
            $estadoNuevo = $datos['estado_cierre'];
            $respuesta = trim($datos['respuesta']);
            $fechaCierre = now();

            /*
            |--------------------------------------------------------------------------
            | Conservación de documentos vinculados
            |--------------------------------------------------------------------------
            |
            | El cierre administrativo no elimina, desactiva ni modifica
            | las vinculaciones de actas históricas, subsanaciones
            | y certificados históricos.
            |
            | Los documentos originales, sus registros académicos,
            | archivos digitalizados y ubicaciones físicas permanecen
            | disponibles de acuerdo con los permisos correspondientes.
            |
            | No se exige una cantidad mínima de documentos vinculados
            | para efectuar el cierre, conservando las reglas
            | administrativas existentes.
            |
            */

            $actual->estado = $estadoNuevo;
            $actual->respuesta = $respuesta;
            $actual->fecha_cierre = $fechaCierre;
            $actual->updated_by = auth()->id();
            $actual->updated_at = $fechaCierre;
            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Registrar cierre en el historial de atención
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => auth()->id(),
                'tipo' => 'cambio_estado',
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'detalle' => $respuesta,
                'fecha' => $fechaCierre,
            ]);

            $estadoTexto = match ($estadoNuevo) {
                'atendida' => 'Atendida',
                'no_localizada' => 'No localizada',
            };

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'La solicitud fue cerrada correctamente con el estado: ' .
                    $estadoTexto . '.'
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | REAPERTURA DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    public function reabrirSolicitud(
        Request $request,
        Solicitud $solicitud
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.cambiar_estado'
            ),
            403
        );

        $datos = $request->validate(
            [
                'motivo_reapertura' => [
                    'required', 'string', 'max:2000',
                ],
            ],
            [
                'motivo_reapertura.required' =>
                    'Ingrese el motivo de reapertura de la solicitud.',

                'motivo_reapertura.string' =>
                    'El motivo de reapertura debe contener texto válido.',

                'motivo_reapertura.max' =>
                    'El motivo de reapertura no puede superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use ($datos, $solicitud) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear solicitud durante la reapertura
            |--------------------------------------------------------------------------
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            /*
            |--------------------------------------------------------------------------
            | Verificar que la solicitud se encuentre cerrada
            |--------------------------------------------------------------------------
            */

            if (!in_array(
                $actual->estado,
                ['atendida', 'no_localizada'],
                true
            )) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'Solo se pueden reabrir solicitudes que se encuentren cerradas.'
                    );
            }

            $estadoAnterior = $actual->estado;
            $motivo = trim($datos['motivo_reapertura']);
            $fechaReapertura = now();

            /*
            |--------------------------------------------------------------------------
            | Registrar reapertura en el historial
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => auth()->id(),
                'tipo' => 'cambio_estado',
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => 'en_busqueda',
                'detalle' => $motivo,
                'fecha' => $fechaReapertura,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Restablecer condiciones administrativas
            |--------------------------------------------------------------------------
            |
            | La respuesta y fecha del cierre anterior se retiran
            | de la ficha vigente de la solicitud.
            |
            | El evento de cierre anterior permanece registrado
            | en el historial de atención.
            |
            */

            $actual->estado = 'en_busqueda';
            $actual->respuesta = null;
            $actual->fecha_cierre = null;
            $actual->updated_by = auth()->id();
            $actual->updated_at = $fechaReapertura;
            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Conservación de vinculaciones documentales
            |--------------------------------------------------------------------------
            |
            | Las actas, subsanaciones y certificados históricos
            | conservan el estado de sus vinculaciones.
            |
            | La reapertura no reactiva automáticamente vínculos
            | previamente desactivados.
            |
            | Las operaciones posteriores de vinculación,
            | reactivación y desvinculación deberán cumplir
            | los permisos y validaciones correspondientes.
            |
            */

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'La solicitud fue reabierta correctamente y se encuentra nuevamente En búsqueda.'
                );
        });
    }
        /*
    |--------------------------------------------------------------------------
    | MÓDULO 7.21 - BÚSQUEDA DE ACTAS HISTÓRICAS
    |--------------------------------------------------------------------------
    */

    public function buscarActas(
        Request $request,
        Solicitud $solicitud
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.vincular_documentos'
            ),
            403
        );

        if (!$this->solicitudEsEditable($solicitud)) {
            return redirect()
                ->route('solicitudes.show', $solicitud)
                ->with(
                    'error',
                    'La solicitud está cerrada o no se encuentra habilitada para vincular actas. Verifique su estado administrativo.'
                );
        }

        $solicitud->load([
            'estudiante',
            'institucionEducativa',
            'nivel',
        ]);

        $datos = $request->validate(
            [
                'buscar' => [
                    'nullable', 'string', 'max:250',
                ],

                'estudiante' => [
                    'nullable', 'string', 'max:250',
                ],

                'institucion_educativa_id' => [
                    'nullable', 'integer', 'min:1',
                ],

                'nivel_id' => [
                    'nullable', 'integer', 'min:1',
                ],

                'grado_id' => [
                    'nullable', 'integer', 'min:1',
                ],

                'tipo_acta_id' => [
                    'nullable', 'integer', 'min:1',
                ],

                'anio' => [
                    'nullable', 'integer', 'between:1,9999',
                ],
            ],
            [
                'buscar.max' =>
                    'La búsqueda no puede superar los 250 caracteres.',

                'estudiante.max' =>
                    'El nombre del estudiante no puede superar los 250 caracteres.',

                'anio.integer' =>
                    'Ingrese un año válido.',

                'anio.between' =>
                    'El año debe estar comprendido entre 1 y 9999.',
            ]
        );

        $filtros = [
            'buscar' => trim($datos['buscar'] ?? ''),

            'estudiante' => trim($datos['estudiante'] ?? ''),

            'institucion_educativa_id' =>
                $datos['institucion_educativa_id'] ?? null,

            'nivel_id' => $datos['nivel_id'] ?? null,

            'grado_id' => $datos['grado_id'] ?? null,

            'tipo_acta_id' => $datos['tipo_acta_id'] ?? null,

            'anio' => $datos['anio'] ?? null,
        ];

        $query = Acta::query()
            ->where('actas.activo', true)
            ->with([
                'tipoActa',
                'institucionEducativa',
                'nivel',
                'grado',
                'ubicacion',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Búsqueda general
        |--------------------------------------------------------------------------
        */

        if ($filtros['buscar'] !== '') {

            $buscar = $filtros['buscar'];

            $query->where(function ($subquery) use ($buscar) {
                $subquery
                    ->where(
                        'actas.numero_acta',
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
                    )

                    ->orWhereHas(
                        'tipoActa',
                        function ($tipoQuery) use ($buscar) {
                            $tipoQuery->where(
                                'nombre',
                                'like',
                                "%{$buscar}%"
                            );
                        }
                    );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Búsqueda por estudiante
        |--------------------------------------------------------------------------
        */

        if ($filtros['estudiante'] !== '') {

            $terminos = preg_split(
                '/\s+/u',
                $filtros['estudiante'],
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            $query->whereHas(
                'estudiantes',
                function ($estudianteQuery) use ($terminos) {

                    $estudianteQuery->where(
                        'acta_estudiantes.activo',
                        true
                    );

                    foreach ($terminos as $termino) {

                        $estudianteQuery->where(
                            function ($nombreQuery) use ($termino) {

                                $nombreQuery
                                    ->where(
                                        'estudiantes.nombres',
                                        'like',
                                        "%{$termino}%"
                                    )
                                    ->orWhere(
                                        'estudiantes.apellido_paterno',
                                        'like',
                                        "%{$termino}%"
                                    )
                                    ->orWhere(
                                        'estudiantes.apellido_materno',
                                        'like',
                                        "%{$termino}%"
                                    );
                            }
                        );
                    }
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filtros académicos y documentales
        |--------------------------------------------------------------------------
        */

        foreach ([
            'institucion_educativa_id',
            'nivel_id',
            'grado_id',
            'tipo_acta_id',
            'anio',
        ] as $campo) {

            if ($filtros[$campo] !== null) {
                $query->where(
                    'actas.' . $campo,
                    $filtros[$campo]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Resultados paginados
        |--------------------------------------------------------------------------
        */

        $actas = $query
            ->orderByDesc('actas.anio')
            ->orderByDesc('actas.id')
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Identificar vinculaciones existentes
        |--------------------------------------------------------------------------
        */

        $vinculos = SolicitudActa::query()
            ->where('solicitud_id', $solicitud->id)
            ->whereIn(
                'acta_id',
                $actas->getCollection()->pluck('id')->all()
            )
            ->get()
            ->keyBy('acta_id');

        /*
        |--------------------------------------------------------------------------
        | Catálogos para los filtros
        |--------------------------------------------------------------------------
        */

        $instituciones = InstitucionEducativa::query()
            ->orderBy('nombre')
            ->get();

        $niveles = Nivel::query()
            ->orderBy('nombre')
            ->get();

        $grados = Grado::query()
            ->orderBy('nombre')
            ->get();

        $tiposActa = TipoActa::query()
            ->orderBy('nombre')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Mostrar interfaz de selección
        |--------------------------------------------------------------------------
        */

        return view(
            'solicitudes.actas',
            compact(
                'solicitud',
                'actas',
                'vinculos',
                'filtros',
                'instituciones',
                'niveles',
                'grados',
                'tiposActa'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VINCULAR O REACTIVAR ACTA HISTÓRICA
    |--------------------------------------------------------------------------
    */

    public function vincularActa(
        Request $request,
        Solicitud $solicitud
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.vincular_documentos'
            ),
            403
        );

        $datos = $request->validate(
            [
                'acta_id' => [
                    'required', 'integer', 'exists:actas,id',
                ],

                'observaciones_vinculo' => [
                    'nullable', 'string', 'max:2000',
                ],
            ],
            [
                'acta_id.required' =>
                    'Seleccione el acta que desea vincular.',

                'acta_id.integer' =>
                    'El identificador del acta no es válido.',

                'acta_id.exists' =>
                    'El acta seleccionada no existe.',

                'observaciones_vinculo.string' =>
                    'Las observaciones deben contener texto válido.',

                'observaciones_vinculo.max' =>
                    'Las observaciones no pueden superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use ($datos, $solicitud) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear solicitud durante la vinculación
            |--------------------------------------------------------------------------
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            /*
            |--------------------------------------------------------------------------
            | Verificar estado administrativo
            |--------------------------------------------------------------------------
            */

            if (!$this->solicitudEsEditable($actual)) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'No se pueden vincular actas a una solicitud cerrada o que no se encuentre habilitada para modificaciones.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Verificar existencia y estado del acta
            |--------------------------------------------------------------------------
            */

            $acta = Acta::query()
                ->where('id', $datos['acta_id'])
                ->where('activo', true)
                ->lockForUpdate()
                ->first();

            if (!$acta) {
                return redirect()
                    ->route('solicitudes.actas.buscar', $actual)
                    ->with(
                        'error',
                        'El acta seleccionada no existe o se encuentra inactiva.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Buscar vinculación existente
            |--------------------------------------------------------------------------
            */

            $vinculo = SolicitudActa::query()
                ->where('solicitud_id', $actual->id)
                ->where('acta_id', $acta->id)
                ->lockForUpdate()
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Normalizar observaciones
            |--------------------------------------------------------------------------
            */

            $observaciones = trim(
                $datos['observaciones_vinculo'] ?? ''
            );

            $observaciones = $observaciones === ''
                ? null
                : $observaciones;

            $usuarioId = auth()->id();
            $fechaEvento = now();

            /*
            |--------------------------------------------------------------------------
            | Evitar vinculaciones duplicadas
            |--------------------------------------------------------------------------
            */

            if ($vinculo && $vinculo->activo) {
                return redirect()
                    ->route('solicitudes.actas.buscar', $actual)
                    ->with(
                        'success',
                        'El acta seleccionada ya se encuentra vinculada a esta solicitud.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Preparar identificación para el historial
            |--------------------------------------------------------------------------
            */

            $identificacionActa = sprintf(
                'Acta ID %s | Número: %s | Año: %s',
                $acta->id,
                $acta->numero_acta ?: 'Sin número',
                $acta->anio ?? 'No precisado'
            );

            /*
            |--------------------------------------------------------------------------
            | Reactivar vinculación existente
            |--------------------------------------------------------------------------
            */

            if ($vinculo) {

                $observacionesAnteriores = $vinculo->observaciones;

                $vinculo->activo = true;

                if ($observaciones !== null) {
                    $vinculo->observaciones = $observaciones;
                }

                $vinculo->updated_by = $usuarioId;
                $vinculo->save();

                $tipoEvento = 'reactivacion_acta';

                $detalleEvento =
                    'Se reactivó la vinculación del acta histórica. ' .
                    $identificacionActa . '.';

                if (
                    $observaciones !== null
                    && $observacionesAnteriores !== $observaciones
                    && $observacionesAnteriores !== null
                ) {
                    $detalleEvento .=
                        "\nObservaciones anteriores: " .
                        $observacionesAnteriores;
                }

                $mensaje =
                    'La vinculación del acta fue reactivada correctamente.';

            } else {

                /*
                |--------------------------------------------------------------------------
                | Crear nueva vinculación
                |--------------------------------------------------------------------------
                */

                $vinculo = SolicitudActa::create([
                    'solicitud_id' => $actual->id,
                    'acta_id' => $acta->id,
                    'observaciones' => $observaciones,
                    'activo' => true,
                    'created_by' => $usuarioId,
                    'updated_by' => null,
                ]);

                $tipoEvento = 'vinculacion_acta';

                $detalleEvento =
                    'Se vinculó un acta histórica a la solicitud. ' .
                    $identificacionActa . '.';

                $mensaje =
                    'El acta histórica fue vinculada correctamente.';
            }

            /*
            |--------------------------------------------------------------------------
            | Incorporar observaciones al historial
            |--------------------------------------------------------------------------
            */

            if ($vinculo->observaciones !== null) {
                $detalleEvento .=
                    "\nObservaciones del vínculo: " .
                    $vinculo->observaciones;
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar evento documental
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => $usuarioId,
                'tipo' => $tipoEvento,
                'estado_anterior' => null,
                'estado_nuevo' => null,
                'detalle' => $detalleEvento,
                'fecha' => $fechaEvento,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Actualizar auditoría de la solicitud
            |--------------------------------------------------------------------------
            */

            $actual->updated_by = $usuarioId;
            $actual->updated_at = $fechaEvento;
            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Regresar al detalle de la solicitud
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with('success', $mensaje);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DESVINCULAR ACTA HISTÓRICA
    |--------------------------------------------------------------------------
    */

    public function desvincularActa(
        Request $request,
        Solicitud $solicitud,
        SolicitudActa $solicitudActa
    ) {
        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.vincular_documentos'
            ),
            403
        );

        $datos = $request->validate(
            [
                'motivo_desvinculacion' => [
                    'nullable', 'string', 'max:2000',
                ],
            ],
            [
                'motivo_desvinculacion.string' =>
                    'El motivo debe contener texto válido.',

                'motivo_desvinculacion.max' =>
                    'El motivo de desvinculación no puede superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use (
            $datos,
            $solicitud,
            $solicitudActa
        ) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear solicitud durante la desvinculación
            |--------------------------------------------------------------------------
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            /*
            |--------------------------------------------------------------------------
            | Verificar estado administrativo
            |--------------------------------------------------------------------------
            */

            if (!$this->solicitudEsEditable($actual)) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'No se pueden desvincular actas de una solicitud cerrada o que no se encuentre habilitada para modificaciones.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Verificar pertenencia de la vinculación
            |--------------------------------------------------------------------------
            */

            $vinculo = SolicitudActa::query()
                ->where('solicitud_id', $actual->id)
                ->lockForUpdate()
                ->findOrFail($solicitudActa->id);

            /*
            |--------------------------------------------------------------------------
            | Evitar desvinculaciones duplicadas
            |--------------------------------------------------------------------------
            */

            if (!$vinculo->activo) {
                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'success',
                        'El acta ya se encuentra desvinculada de esta solicitud.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Obtener información documental
            |--------------------------------------------------------------------------
            */

            $acta = $vinculo->acta;

            $identificacionActa = sprintf(
                'Acta ID %s | Número: %s | Año: %s',
                $vinculo->acta_id,
                $acta?->numero_acta ?: 'Sin número',
                $acta?->anio ?? 'No precisado'
            );

            $motivo = trim(
                $datos['motivo_desvinculacion'] ?? ''
            );

            $usuarioId = auth()->id();
            $fechaEvento = now();

            /*
            |--------------------------------------------------------------------------
            | Desactivar únicamente la vinculación
            |--------------------------------------------------------------------------
            |
            | No se elimina el acta original ni se modifican sus
            | estudiantes, registros académicos, digitalizaciones,
            | ubicaciones físicas o certificados relacionados.
            |
            */

            $vinculo->activo = false;
            $vinculo->updated_by = $usuarioId;
            $vinculo->save();

            /*
            |--------------------------------------------------------------------------
            | Preparar detalle del historial
            |--------------------------------------------------------------------------
            */

            $detalleEvento =
                'Se desvinculó un acta histórica de la solicitud. ' .
                $identificacionActa . '.';

            if ($motivo !== '') {
                $detalleEvento .=
                    "\nMotivo de desvinculación: " . $motivo;
            }

            if ($vinculo->observaciones !== null) {
                $detalleEvento .=
                    "\nObservaciones del vínculo: " .
                    $vinculo->observaciones;
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar evento de desvinculación
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,
                'usuario_id' => $usuarioId,
                'tipo' => 'desvinculacion_acta',
                'estado_anterior' => null,
                'estado_nuevo' => null,
                'detalle' => $detalleEvento,
                'fecha' => $fechaEvento,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Actualizar auditoría de la solicitud
            |--------------------------------------------------------------------------
            */

            $actual->updated_by = $usuarioId;
            $actual->updated_at = $fechaEvento;
            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Regresar al detalle de la solicitud
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'El acta fue desvinculada correctamente. El documento original permanece registrado en SIGLAC.'
                );
        });
    }
        /*
    |--------------------------------------------------------------------------
    | MÓDULO 7.22 - BÚSQUEDA DE SUBSANACIONES
    |--------------------------------------------------------------------------
    */

    /**
     * Buscar subsanaciones académicas para vincularlas
     * a una solicitud de atención.
     */
    public function buscarSubsanaciones(
        Request $request,
        Solicitud $solicitud
    ) {
        /*
        |--------------------------------------------------------------------------
        | Verificar permisos y estado de la solicitud
        |--------------------------------------------------------------------------
        */

        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.vincular_documentos'
            ),
            403
        );

        if (!$this->solicitudEsEditable($solicitud)) {
            return redirect()
                ->route('solicitudes.show', $solicitud)
                ->with(
                    'error',
                    'La solicitud está cerrada o no se encuentra habilitada para vincular subsanaciones. Verifique su estado administrativo.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Cargar información de referencia
        |--------------------------------------------------------------------------
        */

        $solicitud->load([
            'estudiante',
            'institucionEducativa',
            'nivel',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Validar filtros
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate(
            [
                'buscar' => [
                    'nullable', 'string', 'max:250',
                ],

                'estudiante' => [
                    'nullable', 'string', 'max:250',
                ],

                'institucion_educativa_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'nivel_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'grado_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'asignatura_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'anio' => [
                    'nullable',
                    'integer',
                    'between:1,9999',
                ],

                'anio_subsanacion' => [
                    'nullable',
                    'integer',
                    'between:1,9999',
                ],

                'resultado' => [
                    'nullable',
                    'string',
                    'max:100',
                ],
            ],
            [
                'buscar.max' =>
                    'La búsqueda no puede superar los 250 caracteres.',

                'estudiante.max' =>
                    'El nombre del estudiante no puede superar los 250 caracteres.',

                'anio.integer' =>
                    'Ingrese un año académico válido.',

                'anio.between' =>
                    'El año académico debe estar comprendido entre 1 y 9999.',

                'anio_subsanacion.integer' =>
                    'Ingrese un año de subsanación válido.',

                'anio_subsanacion.between' =>
                    'El año de subsanación debe estar comprendido entre 1 y 9999.',

                'resultado.max' =>
                    'El resultado no puede superar los 100 caracteres.',
            ]
        );

        $filtros = [
            'buscar' =>
                trim($datos['buscar'] ?? ''),

            'estudiante' =>
                trim($datos['estudiante'] ?? ''),

            'institucion_educativa_id' =>
                $datos['institucion_educativa_id'] ?? null,

            'nivel_id' =>
                $datos['nivel_id'] ?? null,

            'grado_id' =>
                $datos['grado_id'] ?? null,

            'asignatura_id' =>
                $datos['asignatura_id'] ?? null,

            'anio' =>
                $datos['anio'] ?? null,

            'anio_subsanacion' =>
                $datos['anio_subsanacion'] ?? null,

            'resultado' =>
                trim($datos['resultado'] ?? ''),
        ];

        /*
        |--------------------------------------------------------------------------
        | Consulta principal de subsanaciones
        |--------------------------------------------------------------------------
        */

        $query = Subsanacion::query()
            ->where('subsanaciones.activo', true)
            ->with([
                // Curso desaprobado.

                'cursoDesaprobado',

                'cursoDesaprobado.asignatura',

                // Estudiante asociado.

                'cursoDesaprobado.actaEstudiante.estudiante',

                // Acta académica original.

                'cursoDesaprobado.actaEstudiante.acta.tipoActa',

                'cursoDesaprobado.actaEstudiante.acta.institucionEducativa',

                'cursoDesaprobado.actaEstudiante.acta.nivel',

                'cursoDesaprobado.actaEstudiante.acta.grado',

                'cursoDesaprobado.actaEstudiante.acta.ubicacion',

                // Documento de subsanación.

                'actaSubsanacion.tipoActa',

                'actaSubsanacion.institucionEducativa',

                'actaSubsanacion.nivel',

                'actaSubsanacion.grado',

                'actaSubsanacion.ubicacion',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Búsqueda general
        |--------------------------------------------------------------------------
        */

        if ($filtros['buscar'] !== '') {

            $buscar = $filtros['buscar'];

            $query->where(function ($subquery) use ($buscar) {

                $subquery

                    ->where(
                        'subsanaciones.resultado',
                        'like',
                        "%{$buscar}%"
                    )

                    ->orWhereHas(
                        'cursoDesaprobado.asignatura',
                        function ($asignaturaQuery) use ($buscar) {

                            $asignaturaQuery->where(
                                'asignaturas.nombre',
                                'like',
                                "%{$buscar}%"
                            );
                        }
                    )

                    ->orWhereHas(
                        'cursoDesaprobado.actaEstudiante.acta',
                        function ($actaQuery) use ($buscar) {

                            $actaQuery->where(
                                function ($documentoQuery) use ($buscar) {

                                    $documentoQuery
                                        ->where(
                                            'actas.numero_acta',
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
                    )

                    ->orWhereHas(
                        'actaSubsanacion',
                        function ($actaQuery) use ($buscar) {

                            $actaQuery->where(
                                function ($documentoQuery) use ($buscar) {

                                    $documentoQuery
                                        ->where(
                                            'actas.numero_acta',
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

                // Búsqueda adicional por identificador numérico.

                if (ctype_digit($buscar)) {
                    $subquery->orWhere(
                        'subsanaciones.id',
                        $buscar
                    );
                }
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Búsqueda por estudiante
        |--------------------------------------------------------------------------
        */

        if ($filtros['estudiante'] !== '') {

            $terminos = preg_split(
                '/\s+/u',
                $filtros['estudiante'],
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            $query->whereHas(
                'cursoDesaprobado.actaEstudiante.estudiante',
                function ($estudianteQuery) use ($terminos) {

                    foreach ($terminos as $termino) {

                        $estudianteQuery->where(
                            function ($nombreQuery) use ($termino) {

                                $nombreQuery
                                    ->where(
                                        'estudiantes.nombres',
                                        'like',
                                        "%{$termino}%"
                                    )
                                    ->orWhere(
                                        'estudiantes.apellido_paterno',
                                        'like',
                                        "%{$termino}%"
                                    )
                                    ->orWhere(
                                        'estudiantes.apellido_materno',
                                        'like',
                                        "%{$termino}%"
                                    );
                            }
                        );
                    }
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filtros del acta académica original
        |--------------------------------------------------------------------------
        */

        $camposActaOriginal = [
            'institucion_educativa_id',
            'nivel_id',
            'grado_id',
            'anio',
        ];

        $hayFiltrosActaOriginal = false;

        foreach ($camposActaOriginal as $campo) {

            if ($filtros[$campo] !== null) {
                $hayFiltrosActaOriginal = true;
                break;
            }
        }

        if ($hayFiltrosActaOriginal) {

            $query->whereHas(
                'cursoDesaprobado.actaEstudiante.acta',
                function ($actaQuery) use (
                    $filtros,
                    $camposActaOriginal
                ) {

                    foreach ($camposActaOriginal as $campo) {

                        if ($filtros[$campo] !== null) {

                            $actaQuery->where(
                                'actas.' . $campo,
                                $filtros[$campo]
                            );
                        }
                    }
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filtro por asignatura desaprobada
        |--------------------------------------------------------------------------
        */

        if ($filtros['asignatura_id'] !== null) {

            $query->whereHas(
                'cursoDesaprobado',
                function ($cursoQuery) use ($filtros) {

                    $cursoQuery->where(
                        'cursos_desaprobados.asignatura_id',
                        $filtros['asignatura_id']
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filtro por año de subsanación
        |--------------------------------------------------------------------------
        */

        if ($filtros['anio_subsanacion'] !== null) {

            $query->whereYear(
                'subsanaciones.fecha_subsanacion',
                $filtros['anio_subsanacion']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filtro por resultado académico
        |--------------------------------------------------------------------------
        */

        if ($filtros['resultado'] !== '') {

            $query->where(
                'subsanaciones.resultado',
                $filtros['resultado']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resultados paginados
        |--------------------------------------------------------------------------
        */

        $subsanaciones = $query
            ->orderByDesc('subsanaciones.fecha_subsanacion')
            ->orderByDesc('subsanaciones.id')
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Identificar vinculaciones existentes
        |--------------------------------------------------------------------------
        */

        $vinculos = SolicitudSubsanacion::query()
            ->where(
                'solicitud_id',
                $solicitud->id
            )
            ->whereIn(
                'subsanacion_id',
                $subsanaciones->getCollection()
                    ->pluck('id')
                    ->all()
            )
            ->get()
            ->keyBy('subsanacion_id');

        /*
        |--------------------------------------------------------------------------
        | Catálogos para los filtros
        |--------------------------------------------------------------------------
        */

        $instituciones = InstitucionEducativa::query()
            ->orderBy('nombre')
            ->get();

        $niveles = Nivel::query()
            ->orderBy('nombre')
            ->get();

        $grados = Grado::query()
            ->orderBy('nombre')
            ->get();

        $asignaturas = Asignatura::query()
            ->orderBy('nombre')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Resultados académicos existentes
        |--------------------------------------------------------------------------
        */

        $resultados = Subsanacion::query()
            ->where('activo', true)
            ->whereNotNull('resultado')
            ->where('resultado', '<>', '')
            ->select('resultado')
            ->distinct()
            ->orderBy('resultado')
            ->pluck('resultado');

        /*
        |--------------------------------------------------------------------------
        | Mostrar interfaz de selección
        |--------------------------------------------------------------------------
        */

        return view(
            'solicitudes.subsanaciones',
            compact(
                'solicitud',
                'subsanaciones',
                'vinculos',
                'filtros',
                'instituciones',
                'niveles',
                'grados',
                'asignaturas',
                'resultados'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VINCULAR O REACTIVAR SUBSANACIÓN
    |--------------------------------------------------------------------------
    */

    /**
     * Vincular una subsanación a una solicitud abierta.
     *
     * Si no existe un vínculo, se crea.
     * Si existe y está inactivo, se reactiva.
     * Si ya está activo, no se duplica.
     */
    public function vincularSubsanacion(
        Request $request,
        Solicitud $solicitud
    ) {
        /*
        |--------------------------------------------------------------------------
        | Verificar permiso
        |--------------------------------------------------------------------------
        */

        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.vincular_documentos'
            ),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Validar datos
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate(
            [
                'subsanacion_id' => [
                    'required',
                    'integer',
                    'exists:subsanaciones,id',
                ],

                'observaciones_vinculo' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ],
            [
                'subsanacion_id.required' =>
                    'Seleccione la subsanación que desea vincular.',

                'subsanacion_id.integer' =>
                    'El identificador de la subsanación no es válido.',

                'subsanacion_id.exists' =>
                    'La subsanación seleccionada no existe.',

                'observaciones_vinculo.string' =>
                    'Las observaciones deben contener texto válido.',

                'observaciones_vinculo.max' =>
                    'Las observaciones no pueden superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use (
            $datos,
            $solicitud
        ) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear solicitud
            |--------------------------------------------------------------------------
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            if (!$this->solicitudEsEditable($actual)) {

                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'No se pueden vincular subsanaciones a una solicitud cerrada o que no se encuentre habilitada para modificaciones.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Verificar existencia y estado de la subsanación
            |--------------------------------------------------------------------------
            */

            $subsanacion = Subsanacion::query()
                ->where(
                    'id',
                    $datos['subsanacion_id']
                )
                ->where('activo', true)
                ->lockForUpdate()
                ->first();

            if (!$subsanacion) {

                return redirect()
                    ->route(
                        'solicitudes.subsanaciones.buscar',
                        $actual
                    )
                    ->with(
                        'error',
                        'La subsanación seleccionada no existe o se encuentra inactiva.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Buscar vínculo existente
            |--------------------------------------------------------------------------
            */

            $vinculo = SolicitudSubsanacion::query()
                ->where(
                    'solicitud_id',
                    $actual->id
                )
                ->where(
                    'subsanacion_id',
                    $subsanacion->id
                )
                ->lockForUpdate()
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Evitar vinculaciones duplicadas
            |--------------------------------------------------------------------------
            */

            if ($vinculo && $vinculo->activo) {

                return redirect()
                    ->route(
                        'solicitudes.subsanaciones.buscar',
                        $actual
                    )
                    ->with(
                        'success',
                        'La subsanación seleccionada ya se encuentra vinculada a esta solicitud.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Normalizar observaciones
            |--------------------------------------------------------------------------
            */

            $observaciones = trim(
                $datos['observaciones_vinculo'] ?? ''
            );

            $observaciones = $observaciones === ''
                ? null
                : $observaciones;

            $usuarioId = auth()->id();

            $fechaEvento = now();

            /*
            |--------------------------------------------------------------------------
            | Recuperar información académica y documental
            |--------------------------------------------------------------------------
            */

            $subsanacion->load([
                'cursoDesaprobado.asignatura',
                'cursoDesaprobado.actaEstudiante.estudiante',
                'cursoDesaprobado.actaEstudiante.acta',
                'actaSubsanacion',
            ]);

            $curso = $subsanacion->cursoDesaprobado;

            $actaEstudiante = $curso?->actaEstudiante;

            $estudiante = $actaEstudiante?->estudiante;

            $actaOriginal = $actaEstudiante?->acta;

            $actaSubsanacion = $subsanacion->actaSubsanacion;

            $nombreEstudiante = $estudiante
                ? trim(
                    implode(' ', array_filter([
                        $estudiante->apellido_paterno,
                        $estudiante->apellido_materno,
                        $estudiante->nombres,
                    ]))
                )
                : 'No identificado';

            /*
            |--------------------------------------------------------------------------
            | Preparar identificación para el historial
            |--------------------------------------------------------------------------
            */

            $identificacionSubsanacion = sprintf(
                'Subsanación ID %s | Estudiante: %s | Asignatura: %s | Año académico original: %s | Acta de subsanación: %s | Fecha: %s | Resultado: %s',
                $subsanacion->id,
                $nombreEstudiante ?: 'No identificado',
                $curso?->asignatura?->nombre ?? 'No precisada',
                $actaOriginal?->anio ?? 'No precisado',
                $actaSubsanacion?->numero_acta ?: 'Sin número registrado',
                $subsanacion->fecha_subsanacion?->format('d/m/Y')
                    ?? 'No precisada',
                $subsanacion->resultado ?: 'No precisado'
            );

            /*
            |--------------------------------------------------------------------------
            | Reactivar vinculación existente
            |--------------------------------------------------------------------------
            */

            if ($vinculo) {

                $observacionesAnteriores =
                    $vinculo->observaciones;

                $vinculo->activo = true;

                // Conservar observaciones si no se ingresan nuevas.

                if ($observaciones !== null) {

                    $vinculo->observaciones =
                        $observaciones;
                }

                $vinculo->updated_by = $usuarioId;

                $vinculo->save();

                $tipoEvento =
                    'reactivacion_subsanacion';

                $detalleEvento =
                    'Se reactivó la vinculación de la subsanación. ' .
                    $identificacionSubsanacion . '.';

                if (
                    $observaciones !== null
                    && $observacionesAnteriores !== $observaciones
                    && $observacionesAnteriores !== null
                ) {

                    $detalleEvento .=
                        "\nObservaciones anteriores: " .
                        $observacionesAnteriores;
                }

                $mensaje =
                    'La vinculación de la subsanación fue reactivada correctamente.';

            } else {

                /*
                |--------------------------------------------------------------------------
                | Crear nueva vinculación
                |--------------------------------------------------------------------------
                */

                $vinculo = SolicitudSubsanacion::create([
                    'solicitud_id' => $actual->id,

                    'subsanacion_id' => $subsanacion->id,

                    'observaciones' => $observaciones,

                    'activo' => true,

                    'created_by' => $usuarioId,

                    'updated_by' => null,
                ]);

                $tipoEvento =
                    'vinculacion_subsanacion';

                $detalleEvento =
                    'Se vinculó una subsanación a la solicitud. ' .
                    $identificacionSubsanacion . '.';

                $mensaje =
                    'La subsanación fue vinculada correctamente.';
            }

            /*
            |--------------------------------------------------------------------------
            | Incorporar observaciones al historial
            |--------------------------------------------------------------------------
            */

            if ($vinculo->observaciones !== null) {

                $detalleEvento .=
                    "\nObservaciones del vínculo: " .
                    $vinculo->observaciones;
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar evento documental
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,

                'usuario_id' => $usuarioId,

                'tipo' => $tipoEvento,

                'estado_anterior' => null,

                'estado_nuevo' => null,

                'detalle' => $detalleEvento,

                'fecha' => $fechaEvento,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Actualizar auditoría de la solicitud
            |--------------------------------------------------------------------------
            */

            $actual->updated_by = $usuarioId;

            $actual->updated_at = $fechaEvento;

            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Regresar al detalle
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    $mensaje
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DESVINCULAR SUBSANACIÓN
    |--------------------------------------------------------------------------
    */

    /**
     * Desactivar una vinculación existente sin eliminar
     * la subsanación original ni su información académica.
     */
    public function desvincularSubsanacion(
        Request $request,
        Solicitud $solicitud,
        SolicitudSubsanacion $solicitudSubsanacion
    ) {
        /*
        |--------------------------------------------------------------------------
        | Verificar permiso
        |--------------------------------------------------------------------------
        */

        abort_unless(
            auth()->user()?->hasPermission(
                'solicitudes.vincular_documentos'
            ),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Validar motivo opcional
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate(
            [
                'motivo_desvinculacion' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ],
            [
                'motivo_desvinculacion.string' =>
                    'El motivo debe contener texto válido.',

                'motivo_desvinculacion.max' =>
                    'El motivo de desvinculación no puede superar los 2000 caracteres.',
            ]
        );

        return DB::transaction(function () use (
            $datos,
            $solicitud,
            $solicitudSubsanacion
        ) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear solicitud
            |--------------------------------------------------------------------------
            */

            $actual = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            if (!$this->solicitudEsEditable($actual)) {

                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'error',
                        'No se pueden desvincular subsanaciones de una solicitud cerrada o que no se encuentre habilitada para modificaciones.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Verificar pertenencia del vínculo
            |--------------------------------------------------------------------------
            */

            $vinculo = SolicitudSubsanacion::query()
                ->where(
                    'solicitud_id',
                    $actual->id
                )
                ->lockForUpdate()
                ->findOrFail(
                    $solicitudSubsanacion->id
                );

            /*
            |--------------------------------------------------------------------------
            | Evitar desvinculaciones duplicadas
            |--------------------------------------------------------------------------
            */

            if (!$vinculo->activo) {

                return redirect()
                    ->route('solicitudes.show', $actual)
                    ->with(
                        'success',
                        'La subsanación ya se encuentra desvinculada de esta solicitud.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Obtener información académica y documental
            |--------------------------------------------------------------------------
            */

            $vinculo->load([
                'subsanacion.cursoDesaprobado.asignatura',

                'subsanacion.cursoDesaprobado.actaEstudiante.estudiante',

                'subsanacion.cursoDesaprobado.actaEstudiante.acta',

                'subsanacion.actaSubsanacion',
            ]);

            $subsanacion = $vinculo->subsanacion;

            $curso = $subsanacion?->cursoDesaprobado;

            $actaEstudiante = $curso?->actaEstudiante;

            $estudiante = $actaEstudiante?->estudiante;

            $actaOriginal = $actaEstudiante?->acta;

            $actaSubsanacion = $subsanacion?->actaSubsanacion;

            $nombreEstudiante = $estudiante
                ? trim(
                    implode(' ', array_filter([
                        $estudiante->apellido_paterno,
                        $estudiante->apellido_materno,
                        $estudiante->nombres,
                    ]))
                )
                : 'No identificado';

            $identificacionSubsanacion = sprintf(
                'Subsanación ID %s | Estudiante: %s | Asignatura: %s | Año académico original: %s | Acta de subsanación: %s | Fecha: %s | Resultado: %s',
                $vinculo->subsanacion_id,
                $nombreEstudiante ?: 'No identificado',
                $curso?->asignatura?->nombre ?? 'No precisada',
                $actaOriginal?->anio ?? 'No precisado',
                $actaSubsanacion?->numero_acta ?: 'Sin número registrado',
                $subsanacion?->fecha_subsanacion?->format('d/m/Y')
                    ?? 'No precisada',
                $subsanacion?->resultado ?: 'No precisado'
            );

            $motivo = trim(
                $datos['motivo_desvinculacion'] ?? ''
            );

            $usuarioId = auth()->id();

            $fechaEvento = now();

            /*
            |--------------------------------------------------------------------------
            | Desactivar únicamente el vínculo
            |--------------------------------------------------------------------------
            */

            $vinculo->activo = false;

            $vinculo->updated_by = $usuarioId;

            $vinculo->save();

            /*
            |--------------------------------------------------------------------------
            | Preparar detalle del historial
            |--------------------------------------------------------------------------
            */

            $detalleEvento =
                'Se desvinculó una subsanación de la solicitud. ' .
                $identificacionSubsanacion . '.';

            if ($motivo !== '') {

                $detalleEvento .=
                    "\nMotivo de desvinculación: " .
                    $motivo;
            }

            if ($vinculo->observaciones !== null) {

                $detalleEvento .=
                    "\nObservaciones del vínculo: " .
                    $vinculo->observaciones;
            }

            /*
            |--------------------------------------------------------------------------
            | Registrar evento de desvinculación
            |--------------------------------------------------------------------------
            */

            EventoSolicitud::create([
                'solicitud_id' => $actual->id,

                'usuario_id' => $usuarioId,

                'tipo' => 'desvinculacion_subsanacion',

                'estado_anterior' => null,

                'estado_nuevo' => null,

                'detalle' => $detalleEvento,

                'fecha' => $fechaEvento,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Actualizar auditoría de la solicitud
            |--------------------------------------------------------------------------
            */

            $actual->updated_by = $usuarioId;

            $actual->updated_at = $fechaEvento;

            $actual->save();

            /*
            |--------------------------------------------------------------------------
            | Regresar al detalle
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('solicitudes.show', $actual)
                ->with(
                    'success',
                    'La subsanación fue desvinculada correctamente. El registro original permanece en SIGLAC.'
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | MÉTODOS AUXILIARES DE PROTECCIÓN ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    /**
     * Determinar si una solicitud se encuentra habilitada
     * para modificaciones administrativas y documentales.
     *
     * Una solicitud editable debe encontrarse en estado
     * En búsqueda u Observada y no tener fecha de cierre.
     */
    private function solicitudEsEditable(
        Solicitud $solicitud
    ): bool {
        return in_array(
            $solicitud->estado,
            [
                'en_busqueda',
                'observada',
            ],
            true
        ) && $solicitud->fecha_cierre === null;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE COMPATIBILIDAD CON CERTIFICADOS HISTÓRICOS
    |--------------------------------------------------------------------------
    */

    /**
     * Verificar que los nuevos registros identificados de una
     * solicitud sean compatibles con sus certificados vinculados.
     *
     * Este método debe ejecutarse dentro de una transacción,
     * después de bloquear el registro de la solicitud.
     *
     * No modifica certificados ni desactiva vinculaciones.
     *
     * @throws ValidationException
     */
    private function validarCompatibilidadCertificados(
        Solicitud $solicitud,
        array $nuevosRegistros
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Recuperar vinculaciones activas
        |--------------------------------------------------------------------------
        |
        | Los vínculos inactivos forman parte del historial
        | y no restringen la actualización de la solicitud.
        |
        */

        $vinculos = SolicitudCertificado::query()
            ->where(
                'solicitud_id',
                $solicitud->id
            )
            ->where(
                'activo',
                true
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Permitir actualización cuando no existen vínculos activos
        |--------------------------------------------------------------------------
        */

        if ($vinculos->isEmpty()) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Identificar certificados vinculados
        |--------------------------------------------------------------------------
        */

        $certificadoIds = $vinculos
            ->pluck('certificado_id')
            ->unique()
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Recuperar y bloquear certificados originales
        |--------------------------------------------------------------------------
        |
        | Se consideran todos los certificados que mantienen
        | una vinculación activa, incluso si el certificado
        | original fue posteriormente desactivado.
        |
        | No se modifica el estado del documento original.
        |
        */

        $certificados = Certificado::query()
            ->whereIn(
                'id',
                $certificadoIds
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        /*
        |--------------------------------------------------------------------------
        | Definir campos de correspondencia
        |--------------------------------------------------------------------------
        */

        $campos = [
            'estudiante_id' =>
                'estudiante identificado',

            'institucion_educativa_id' =>
                'institución educativa identificada',

            'nivel_id' =>
                'nivel educativo identificado',
        ];

        $errores = [];

        /*
        |--------------------------------------------------------------------------
        | Validar cada certificado vinculado
        |--------------------------------------------------------------------------
        */

        foreach ($vinculos as $vinculo) {

            $certificado = $certificados->get(
                $vinculo->certificado_id
            );

            /*
            |--------------------------------------------------------------------------
            | Verificar integridad referencial
            |--------------------------------------------------------------------------
            */

            if (!$certificado) {

                throw ValidationException::withMessages([
                    'estudiante_id' =>
                        'Existe una vinculación documental cuyo certificado original no pudo ser localizado. Debe revisarse la integridad de la solicitud antes de actualizar sus registros identificados.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Comparar registros identificados
            |--------------------------------------------------------------------------
            */

            foreach ($campos as $campo => $etiqueta) {

                $nuevo = $nuevosRegistros[$campo] ?? null;

                /*
                |--------------------------------------------------------------------------
                | Los campos sin identificar no imponen restricciones
                |--------------------------------------------------------------------------
                */

                if ($nuevo === null) {
                    continue;
                }

                $valorCertificado = $certificado
                    ->getAttribute($campo);

                /*
                |--------------------------------------------------------------------------
                | Verificar coincidencia
                |--------------------------------------------------------------------------
                |
                | Si la solicitud tiene un registro identificado,
                | el certificado debe contener el mismo identificador.
                |
                | Un valor nulo en el certificado no constituye
                | una coincidencia con un registro identificado.
                |
                */

                if (
                    $valorCertificado === null
                    || (int) $valorCertificado !== (int) $nuevo
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | Registrar incompatibilidad sin exponer datos académicos
                    |--------------------------------------------------------------------------
                    */

                    $errores[$campo] =
                        'El registro seleccionado para ' .
                        $etiqueta .
                        ' no es compatible con uno o más certificados históricos vinculados a esta solicitud. Revise las vinculaciones documentales antes de continuar.';
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Impedir actualización incompatible
        |--------------------------------------------------------------------------
        |
        | La excepción interrumpe la actualización y permite
        | que Laravel presente los mensajes de validación.
        |
        | La transacción revierte cualquier modificación
        | que pudiera haberse realizado durante la operación.
        |
        */

        if ($errores !== []) {

            throw ValidationException::withMessages(
                $errores
            );
        }
    }
}