<?php

namespace App\Http\Requests;

use App\Models\Digitalizacion;
use Illuminate\Foundation\Http\FormRequest;

class OcrAlmacenamientoRequest extends FormRequest
{
    private const TIPOS_ACTA = [
        'acta_historica',
        'acta_subsanacion',
    ];

    private const TIPOS_ADMITIDOS = [
        'acta_historica',
        'acta_subsanacion',
        'certificado_historico',
    ];

    private const MAX_ESTUDIANTES = 500;

    private const MAX_PERIODOS = 30;

    private const MAX_ASIGNATURAS = 3000;

    private const MAX_SOLICITUD_BYTES = 2000000;

    /*
    |--------------------------------------------------------------------------
    | Autorización del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $usuario = $this->user();

        $digitalizacion = $this->route('digitalizacion');

        if (
            !$usuario
            || !$usuario->activo
            || !$digitalizacion instanceof Digitalizacion
        ) {
            return false;
        }

        if (!in_array(
            $digitalizacion->tipo_documento,
            self::TIPOS_ADMITIDOS,
            true
        )) {
            return false;
        }

        $permisos = [
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'estudiantes.ver',
        ];

        if (in_array(
            $digitalizacion->tipo_documento,
            self::TIPOS_ACTA,
            true
        )) {

            $permisos[] = 'actas.crear';

            $permisos[] = 'actas.asignar_estudiantes';

        } else {

            $permisos[] = 'certificados.crear';

        }

        if (
            $digitalizacion->tipo_documento
            === 'acta_subsanacion'
        ) {

            $permisos[] = 'subsanaciones.crear';

            $permisos[] = 'cursos_desaprobados.ver';

            $permisos[] = 'asignaturas.ver';

            $permisos[] = 'actas.ver';

        }

        foreach (array_unique($permisos) as $permiso) {

            if (!$usuario->hasPermission($permiso)) {

                return false;

            }

        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Reglas de validación
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        $digitalizacion = $this->route('digitalizacion');

        $esActa = in_array(
            $digitalizacion->tipo_documento,
            self::TIPOS_ACTA,
            true
        );

        $esSubsanacion =
            $digitalizacion->tipo_documento
            === 'acta_subsanacion';

        $reglas = [

            'revision_version' => [
                'required',
                'string',
                'max:100',
            ],

            'confirmar_almacenamiento' => [
                'required',
                'accepted',
            ],

            'seleccion' => [
                'required',
                'array:institucion_educativa_id,nivel_id,grado_id,estudiante_id,ubicacion_id,tipo_acta_id,estudiantes,periodos_academicos,asignaturas,confirmado,justificacion',
            ],

            'seleccion.institucion_educativa_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.nivel_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.ubicacion_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.confirmado' => [
                'required',
                'accepted',
            ],

            'seleccion.justificacion' => [
                'nullable',
                'string',
                'max:2000',
            ],

            /*
             * Estudiantes confirmados.
             */

            'seleccion.estudiantes' => [
                'required',
                'array',
                'min:1',
                $esActa
                    ? 'max:' . self::MAX_ESTUDIANTES
                    : 'size:1',
            ],

            'seleccion.estudiantes.*' => [
                'required',
                'array:indice,estudiante_id,confirmado,justificacion',
            ],

            'seleccion.estudiantes.*.indice' => [
                'required',
                'integer',
                'min:0',
                'max:' . (self::MAX_ESTUDIANTES - 1),
                'distinct',
            ],

            'seleccion.estudiantes.*.estudiante_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],

            'seleccion.estudiantes.*.confirmado' => [
                'required',
                'accepted',
            ],

            'seleccion.estudiantes.*.justificacion' => [
                'nullable',
                'string',
                'max:2000',
            ],

            /*
             * Asignaturas confirmadas.
             *
             * Se conservan los índices de la revisión
             * documental y los identificadores elegidos.
             *
             * Las calificaciones y resultados académicos
             * se obtienen de la revisión guardada.
             */

            'seleccion.asignaturas' => [
                $esSubsanacion
                    ? 'required'
                    : 'sometimes',

                'array',

                'max:' . self::MAX_ASIGNATURAS,
            ],

            'seleccion.asignaturas.*' => [
                'required',
                'array:indice,asignatura_id,curso_desaprobado_id,confirmado,justificacion',
            ],

            'seleccion.asignaturas.*.indice' => [
                'required',
                'integer',
                'min:0',
                'max:' . (self::MAX_ASIGNATURAS - 1),
                'distinct',
            ],

            'seleccion.asignaturas.*.asignatura_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.asignaturas.*.confirmado' => [
                'required',
                'accepted',
            ],

            'seleccion.asignaturas.*.justificacion' => [
                'nullable',
                'string',
                'max:2000',
            ],

        ];

        /*
         * Cursos desaprobados de origen.
         */

        if ($esSubsanacion) {

            $reglas['seleccion.asignaturas'][] = 'min:1';

            $reglas[
                'seleccion.asignaturas.*.curso_desaprobado_id'
            ] = [
                'required',
                'integer',
                'min:1',
                'distinct',
            ];

        } else {

            $reglas[
                'seleccion.asignaturas.*.curso_desaprobado_id'
            ] = [
                'nullable',
                'prohibited',
            ];

        }

        /*
         * Reglas específicas de actas.
         */

        if ($esActa) {

            $reglas['seleccion.grado_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.tipo_acta_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.estudiante_id'] = [
                'nullable',
                'prohibited',
            ];

            $reglas['seleccion.periodos_academicos'] = [
                'nullable',
                'array',
                'max:0',
            ];

        } else {

            /*
             * Reglas específicas de certificados.
             */

            $reglas['seleccion.grado_id'] = [
                'nullable',
                'prohibited',
            ];

            $reglas['seleccion.tipo_acta_id'] = [
                'nullable',
                'prohibited',
            ];

            $reglas['seleccion.estudiante_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.periodos_academicos'] = [
                'required',
                'array',
                'min:1',
                'max:' . self::MAX_PERIODOS,
            ];

            $reglas['seleccion.periodos_academicos.*'] = [
                'required',
                'array:indice,grado_id,anio,confirmado,justificacion',
            ];

            $reglas['seleccion.periodos_academicos.*.indice'] = [
                'required',
                'integer',
                'min:0',
                'max:' . (self::MAX_PERIODOS - 1),
                'distinct',
            ];

            $reglas['seleccion.periodos_academicos.*.grado_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.periodos_academicos.*.anio'] = [
                'required',
                'integer',
                'min:1800',
                'max:' . now()->year,
            ];

            $reglas['seleccion.periodos_academicos.*.confirmado'] = [
                'required',
                'accepted',
            ];

            $reglas['seleccion.periodos_academicos.*.justificacion'] = [
                'nullable',
                'string',
                'max:2000',
            ];

        }

        return $reglas;
    }

    /*
    |--------------------------------------------------------------------------
    | Protección del tamaño de la solicitud
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        if (
            strlen($this->getContent())
            > self::MAX_SOLICITUD_BYTES
        ) {

            abort(
                413,
                'La solicitud de almacenamiento supera el tamaño permitido.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validaciones complementarias
    |--------------------------------------------------------------------------
    */

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {

            if ($validator->errors()->isNotEmpty()) {

                return;

            }

            $seleccion = $this->input('seleccion', []);

            if (!is_array($seleccion)) {

                return;

            }

            $digitalizacion = $this->route('digitalizacion');

            $usuario = $this->user();

            /*
             * Comprobar que las colecciones sean listas
             * y no arreglos asociativos arbitrarios.
             */

            $colecciones = [
                'estudiantes',
                'periodos_academicos',
                'asignaturas',
            ];

            foreach ($colecciones as $campo) {

                $filas = $seleccion[$campo] ?? [];

                if (
                    !is_array($filas)
                    || !array_is_list($filas)
                ) {

                    $validator->errors()->add(
                        'seleccion.' . $campo,
                        'La colección de ' . $campo
                        . ' debe contener una lista válida.'
                    );

                }

            }

            if ($validator->errors()->isNotEmpty()) {

                return;

            }

            /*
             * Obtener exclusivamente la revisión
             * documental guardada en el servidor.
             */

            $datosExtraidos =
                $digitalizacion->datos_extraidos;

            if (
                !is_array($datosExtraidos)
                || !is_array(
                    $datosExtraidos['revision'] ?? null
                )
            ) {

                $validator->errors()->add(
                    'revision_version',
                    'El documento no contiene una revisión válida.'
                );

                return;

            }

            $revision = $datosExtraidos['revision'];

            $versionGuardada =
                $revision['version'] ?? null;

            $versionSolicitada =
                $this->input('revision_version');

            if (
                !is_string($versionGuardada)
                || trim($versionGuardada) === ''
                || !is_string($versionSolicitada)
                || !hash_equals(
                    $versionGuardada,
                    $versionSolicitada
                )
            ) {

                $validator->errors()->add(
                    'revision_version',
                    'La revisión documental ha cambiado. '
                    . 'Actualice la página antes de almacenar.'
                );

                return;

            }

            $asignaturasRevisadas =
                $revision['subjects'] ?? [];

            $asignaturasSeleccionadas =
                $seleccion['asignaturas'] ?? [];

            if (
                !is_array($asignaturasRevisadas)
                || !array_is_list($asignaturasRevisadas)
                || count($asignaturasRevisadas)
                    > self::MAX_ASIGNATURAS
            ) {

                $validator->errors()->add(
                    'seleccion.asignaturas',
                    'La revisión contiene una estructura '
                    . 'de asignaturas inválida.'
                );

                return;

            }

            /*
             * No permitir omitir asignaturas revisadas
             * durante el almacenamiento definitivo.
             */

            if (
                count($asignaturasRevisadas)
                !== count($asignaturasSeleccionadas)
            ) {

                $validator->errors()->add(
                    'seleccion.asignaturas',
                    'Debe confirmar todas las asignaturas '
                    . 'de la revisión documental.'
                );

                return;

            }

            if (
                $asignaturasRevisadas !== []
                && !$usuario->hasPermission(
                    'asignaturas.ver'
                )
            ) {

                abort(
                    403,
                    'No dispone de autorización para consultar asignaturas.'
                );

            }

            /*
             * Comprobar correspondencia entre los índices
             * seleccionados y las asignaturas revisadas.
             */

            foreach (
                $asignaturasSeleccionadas
                as $posicion => $fila
            ) {

                $indice = (int) $fila['indice'];

                if (
                    !array_key_exists(
                        $indice,
                        $asignaturasRevisadas
                    )
                    || !is_array(
                        $asignaturasRevisadas[$indice]
                    )
                ) {

                    $validator->errors()->add(
                        'seleccion.asignaturas.'
                            . $posicion
                            . '.indice',

                        'La asignatura seleccionada no corresponde '
                        . 'a una fila válida de la revisión.'
                    );

                }

            }

            /*
             * La autorización para registrar cursos
             * desaprobados se determina a partir de
             * los resultados revisados en el servidor.
             *
             * Nunca se deduce una desaprobación a
             * partir de una calificación numérica.
             */

            if (
                $digitalizacion->tipo_documento
                === 'acta_historica'
            ) {

                foreach (
                    $asignaturasRevisadas
                    as $asignatura
                ) {

                    if (
                        !is_array($asignatura)
                    ) {

                        $validator->errors()->add(
                            'seleccion.asignaturas',
                            'Existe una asignatura revisada inválida.'
                        );

                        continue;

                    }

                    if (
                        ($asignatura['resultado'] ?? null)
                        === 'desaprobado'
                        && !$usuario->hasPermission(
                            'cursos_desaprobados.crear'
                        )
                    ) {

                        abort(
                            403,
                            'No dispone de autorización para '
                            . 'registrar cursos desaprobados.'
                        );

                    }

                }

            }

            /*
             * Las relaciones académicas, los registros
             * activos, los duplicados y la compatibilidad
             * de los cursos de origen se verifican
             * nuevamente dentro de la transacción
             * del servicio de persistencia.
             */

        });
    }

    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'revision_version.required' =>
                'No se ha proporcionado la versión de revisión.',

            'confirmar_almacenamiento.required' =>
                'Debe autorizar expresamente el almacenamiento académico.',

            'confirmar_almacenamiento.accepted' =>
                'Debe confirmar el almacenamiento definitivo.',

            'seleccion.required' =>
                'No se ha proporcionado la selección académica.',

            'seleccion.institucion_educativa_id.required' =>
                'Debe seleccionar una institución educativa.',

            'seleccion.nivel_id.required' =>
                'Debe seleccionar un nivel educativo.',

            'seleccion.grado_id.required' =>
                'Debe seleccionar un grado.',

            'seleccion.ubicacion_id.required' =>
                'Debe seleccionar una ubicación física.',

            'seleccion.tipo_acta_id.required' =>
                'Debe seleccionar el tipo de acta.',

            'seleccion.estudiante_id.required' =>
                'Debe seleccionar el estudiante del certificado.',

            'seleccion.confirmado.accepted' =>
                'Debe confirmar la selección académica.',

            'seleccion.estudiantes.required' =>
                'Debe proporcionar los estudiantes confirmados.',

            'seleccion.estudiantes.*.indice.distinct' =>
                'No se permite repetir una fila de estudiante.',

            'seleccion.estudiantes.*.estudiante_id.distinct' =>
                'No se permite seleccionar un estudiante más de una vez.',

            'seleccion.estudiantes.*.confirmado.accepted' =>
                'Todos los estudiantes deben estar confirmados.',

            'seleccion.periodos_academicos.required' =>
                'Debe proporcionar los periodos académicos.',

            'seleccion.periodos_academicos.*.indice.distinct' =>
                'No se permite repetir una fila de periodo académico.',

            'seleccion.periodos_academicos.*.confirmado.accepted' =>
                'Todos los periodos académicos deben estar confirmados.',

            'seleccion.asignaturas.required' =>
                'Debe proporcionar las asignaturas confirmadas.',

            'seleccion.asignaturas.array' =>
                'La selección de asignaturas no tiene un formato válido.',

            'seleccion.asignaturas.min' =>
                'Debe confirmar al menos una asignatura.',

            'seleccion.asignaturas.max' =>
                'La cantidad de asignaturas supera el límite permitido.',

            'seleccion.asignaturas.*.indice.required' =>
                'Debe identificar la fila de la asignatura revisada.',

            'seleccion.asignaturas.*.indice.distinct' =>
                'No se permite repetir una fila de asignatura.',

            'seleccion.asignaturas.*.asignatura_id.required' =>
                'Debe seleccionar una asignatura del catálogo.',

            'seleccion.asignaturas.*.asignatura_id.integer' =>
                'El identificador de la asignatura no es válido.',

            'seleccion.asignaturas.*.confirmado.required' =>
                'Debe confirmar cada asignatura.',

            'seleccion.asignaturas.*.confirmado.accepted' =>
                'Todas las asignaturas deben estar confirmadas.',

            'seleccion.asignaturas.*.justificacion.max' =>
                'La justificación de la asignatura supera los 2000 caracteres.',

            'seleccion.asignaturas.*.curso_desaprobado_id.required' =>
                'Debe seleccionar el curso desaprobado de origen.',

            'seleccion.asignaturas.*.curso_desaprobado_id.integer' =>
                'El identificador del curso desaprobado no es válido.',

            'seleccion.asignaturas.*.curso_desaprobado_id.distinct' =>
                'No se permite seleccionar el mismo curso de origen más de una vez.',

            'seleccion.asignaturas.*.curso_desaprobado_id.prohibited' =>
                'Este tipo de documento no admite cursos desaprobados de origen.',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de la selección académica
    |--------------------------------------------------------------------------
    */

    public function seleccionNormalizada(): array
    {
        $datos = $this->validated();

        $seleccion = $datos['seleccion'];

        $resultado = [

            'institucion_educativa_id' =>
                (int) $seleccion['institucion_educativa_id'],

            'nivel_id' =>
                (int) $seleccion['nivel_id'],

            'ubicacion_id' =>
                (int) $seleccion['ubicacion_id'],

            'grado_id' =>
                isset($seleccion['grado_id'])
                    ? (int) $seleccion['grado_id']
                    : null,

            'tipo_acta_id' =>
                isset($seleccion['tipo_acta_id'])
                    ? (int) $seleccion['tipo_acta_id']
                    : null,

            'estudiante_id' =>
                isset($seleccion['estudiante_id'])
                    ? (int) $seleccion['estudiante_id']
                    : null,

            'confirmado' => true,

            'justificacion' =>
                $this->normalizarTexto(
                    $seleccion['justificacion'] ?? null
                ),

            'estudiantes' => [],

            'periodos_academicos' => [],

            'asignaturas' => [],

        ];

        /*
         * Normalizar estudiantes confirmados.
         */

        foreach ($seleccion['estudiantes'] as $fila) {

            $resultado['estudiantes'][] = [

                'indice' =>
                    (int) $fila['indice'],

                'estudiante_id' =>
                    (int) $fila['estudiante_id'],

                'confirmado' => true,

                'justificacion' =>
                    $this->normalizarTexto(
                        $fila['justificacion'] ?? null
                    ),

            ];

        }

        /*
         * Normalizar periodos académicos.
         */

        foreach (
            $seleccion['periodos_academicos'] ?? []
            as $periodo
        ) {

            $resultado['periodos_academicos'][] = [

                'indice' =>
                    (int) $periodo['indice'],

                'grado_id' =>
                    (int) $periodo['grado_id'],

                'anio' =>
                    (int) $periodo['anio'],

                'confirmado' => true,

                'justificacion' =>
                    $this->normalizarTexto(
                        $periodo['justificacion'] ?? null
                    ),

            ];

        }

        /*
         * Normalizar asignaturas confirmadas.
         */

        foreach (
            $seleccion['asignaturas'] ?? []
            as $asignatura
        ) {

            $resultado['asignaturas'][] = [

                'indice' =>
                    (int) $asignatura['indice'],

                'asignatura_id' =>
                    (int) $asignatura['asignatura_id'],

                'curso_desaprobado_id' =>
                    isset(
                        $asignatura['curso_desaprobado_id']
                    )
                        ? (int) $asignatura[
                            'curso_desaprobado_id'
                        ]
                        : null,

                'confirmado' => true,

                'justificacion' =>
                    $this->normalizarTexto(
                        $asignatura['justificacion'] ?? null
                    ),

            ];

        }

        return $resultado;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de textos
    |--------------------------------------------------------------------------
    */

    private function normalizarTexto(
        ?string $texto
    ): ?string {

        if ($texto === null) {

            return null;

        }

        $texto = trim($texto);

        return $texto === '' ? null : $texto;
    }
}