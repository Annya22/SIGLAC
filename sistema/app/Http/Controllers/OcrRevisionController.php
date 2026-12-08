<?php

namespace App\Http\Controllers;

use App\Models\Digitalizacion;
use App\Models\ProcesamientoOcr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OcrRevisionController extends Controller
{
    private const MAX_ESTUDIANTES = 500;

    private const MAX_PERIODOS = 30;

    private const MAX_ASIGNATURAS = 3000;

    private const MAX_REVISION_BYTES = 1000000;

    private const MAX_RESULTADO_BYTES = 8388608;

    /*
    |--------------------------------------------------------------------------
    | Consultar los resultados y el borrador de revisión
    |--------------------------------------------------------------------------
    */

    public function show(Digitalizacion $digitalizacion)
    {
        $datos = $this->obtenerDatos($digitalizacion);

        $extraccion = $datos['extraccion'];

        $campos = $this->camposDocumento(
            $digitalizacion->tipo_documento
        );

        $camposEstudiante = $this->camposEstudiante();

        $camposAsignatura = $this->camposAsignatura();

        $revision = $datos['revision']
            ?? $this->prepararRevision(
                $digitalizacion,
                $extraccion
            );

        $revision['subjects'] =
            $revision['subjects'] ?? [];

        $editable =
            $this->puedeEditar($digitalizacion);

        $version = $this->version(
            $digitalizacion,
            $datos
        );

        /*
        | Recuperar el formulario anterior si hubo
        | errores de validación y la versión no cambió.
        */

        if (
            $editable
            && old('version') === $version
            && is_string(old('contenido'))
            && strlen(old('contenido'))
                <= self::MAX_REVISION_BYTES
        ) {
            $anterior = json_decode(
                old('contenido'),
                true
            );

            if (
                is_array($anterior)
                && isset($anterior['fields'])
                && is_array($anterior['fields'])
                && is_array($anterior['students'] ?? null)
                && is_array(
                    $anterior['academic_periods'] ?? null
                )
                && is_array(
                    $anterior['subjects'] ?? []
                )
            ) {
                $revision = $anterior;

                $revision['subjects'] =
                    $revision['subjects'] ?? [];
            }
        }

        return response()
            ->view(
                'digitalizaciones.revision',
                compact(
                    'digitalizacion',
                    'datos',
                    'extraccion',
                    'campos',
                    'camposEstudiante',
                    'camposAsignatura',
                    'revision',
                    'editable',
                    'version'
                )
            )
            ->header('Cache-Control', 'no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Guardar correcciones como borrador
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Digitalizacion $digitalizacion
    ) {

        $entrada = $request->validate([

            'version' => [
                'required',
                'string',
                'size:64',
            ],

            'contenido' => [
                'required',
                'string',
                'json',
                'max:' . self::MAX_REVISION_BYTES,
            ],

        ]);

        if (
            strlen($entrada['contenido'])
            > self::MAX_REVISION_BYTES
        ) {
            throw ValidationException::withMessages([
                'contenido' =>
                    'La revisión supera el tamaño permitido.',
            ]);
        }

        $contenido = json_decode(
            $entrada['contenido'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (! is_array($contenido)) {
            throw ValidationException::withMessages([
                'contenido' =>
                    'La estructura de revisión no es válida.',
            ]);
        }

        DB::transaction(function () use (
            $digitalizacion,
            $entrada,
            $contenido
        ) {

            $documento = Digitalizacion::query()
                ->lockForUpdate()
                ->findOrFail($digitalizacion->id);

            $datos = $this->obtenerDatos($documento);

            if (! $this->puedeEditar($documento)) {
                throw ValidationException::withMessages([
                    'revision' =>
                        'El documento no admite modificaciones.',
                ]);
            }

            if (
                ! hash_equals(
                    $this->version($documento, $datos),
                    $entrada['version']
                )
            ) {
                throw ValidationException::withMessages([
                    'revision' =>
                        'Otro usuario modificó la revisión. '
                        . 'Consulte la versión actual antes de continuar.',
                ]);
            }

            /*
            | Mantener compatibilidad con formularios
            | anteriores que todavía no envían asignaturas.
            */

            $contenidoValidable = $contenido;

            if (
                ! array_key_exists(
                    'subjects',
                    $contenidoValidable
                )
            ) {

                $asignaturasAnteriores =
                    $datos['revision']['subjects'] ?? [];

                if ($asignaturasAnteriores !== []) {

                    throw ValidationException::withMessages([
                        'subjects' =>
                            'El formulario no contiene la información '
                            . 'académica previamente revisada. '
                            . 'Actualice la página antes de continuar.',
                    ]);
                }

                $contenidoValidable['subjects'] = [];
            }

            $correcciones = $this->validarContenido(
                $contenidoValidable,
                $documento->tipo_documento
            );

            /*
            | Conservar la extracción original.
            | Guardar las modificaciones por separado.
            */

            $datos['revision'] = [

                'schema_version' => 1,

                'version' => (string) Str::uuid(),

                'fields' =>
                    $correcciones['fields'],

                'students' =>
                    $correcciones['students'],

                'academic_periods' =>
                    $correcciones['academic_periods'],

                'subjects' =>
                    $correcciones['subjects'],

                'observaciones' =>
                    $correcciones['observaciones'],

                'updated_by' => Auth::id(),

                'updated_at' => now()->toIso8601String(),

            ];

            $resultadoJson = json_encode(
                $datos,
                JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
            );

            if (
                strlen($resultadoJson)
                + strlen(
                    (string) $documento->texto_ocr
                )
                > self::MAX_RESULTADO_BYTES
            ) {

                throw ValidationException::withMessages([
                    'contenido' =>
                        'Los resultados OCR y la revisión '
                        . 'superan el tamaño máximo permitido.',
                ]);
            }

            $documento->update([

                'datos_extraidos' => $datos,

                'estado_revision' => 'en_revision',

                'updated_by' => Auth::id(),

            ]);

        }, 3);

        return redirect()
            ->route(
                'digitalizaciones.ocr.revision',
                $digitalizacion
            )
            ->with(
                'success',
                'Correcciones guardadas como borrador. '
                . 'La información todavía no ha sido validada.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Validación de correcciones
    |--------------------------------------------------------------------------
    */

    private function validarContenido(
        array $contenido,
        string $tipo
    ): array {

        $campos = $this->camposDocumento($tipo);

        $esActa = in_array(
            $tipo,
            ['acta_historica', 'acta_subsanacion'],
            true
        );

        $esCertificado =
            $tipo === 'certificado_historico';

        $admiteAsignaturas =
            $esActa || $esCertificado;

        $reglas = [

            'fields' => [
                'present',
                'array',
            ],

            'students' => [
                'present',
                'array',
                'list',
                'max:' . (
                    $esActa
                        ? self::MAX_ESTUDIANTES
                        : 0
                ),
            ],

            'academic_periods' => [
                'present',
                'array',
                'list',
                'max:' . (
                    $esCertificado
                        ? self::MAX_PERIODOS
                        : 0
                ),
            ],

            'subjects' => [
                'present',
                'array',
                'list',
                'max:' . (
                    $admiteAsignaturas
                        ? self::MAX_ASIGNATURAS
                        : 0
                ),
            ],

            'observaciones' => [
                'nullable',
                'string',
                'max:10000',
            ],

        ];

        foreach ($campos as $campo => $etiqueta) {

            $reglas['fields.' . $campo] =
                $this->reglaCampo($campo);
        }

        $reglas['students.*'] = [

            'array:' . implode(
                ',',
                array_keys($this->camposEstudiante())
            ),

        ];

        foreach (
            $this->camposEstudiante() as $campo => $etiqueta
        ) {

            $reglas['students.*.' . $campo] =
                $this->reglaCampo($campo);
        }

        $reglas['academic_periods.*'] = [
            'array:grado,anio',
        ];

        $reglas['academic_periods.*.grado'] = [
            'nullable',
            'integer',
            'between:1,6',
        ];

        $reglas['academic_periods.*.anio'] = [
            'nullable',
            'integer',
            'between:1800,' . now()->year,
        ];

        /*
        |--------------------------------------------------------------------------
        | Validación de asignaturas y resultados
        |--------------------------------------------------------------------------
        */

        $reglas['subjects.*'] = [
            'array:estudiante_indice,periodo_indice,'
                . 'asignatura,calificacion,resultado,observacion',
        ];

        $reglas['subjects.*.estudiante_indice'] = [
            'nullable',
            'integer',
            'between:0,' . (self::MAX_ESTUDIANTES - 1),
        ];

        $reglas['subjects.*.periodo_indice'] = [
            'nullable',
            'integer',
            'between:0,' . (self::MAX_PERIODOS - 1),
        ];

        $reglas['subjects.*.asignatura'] = [
            'nullable',
            'string',
            'max:255',
        ];

        $reglas['subjects.*.calificacion'] = [
            'nullable',
            'string',
            'max:50',
        ];

        $reglas['subjects.*.resultado'] = [
            'nullable',
            'string',
            'in:' . implode(
                ',',
                array_keys(
                    $this->resultadosAcademicos()
                )
            ),
        ];

        $reglas['subjects.*.observacion'] = [
            'nullable',
            'string',
            'max:1000',
        ];

        /*
        | Rechazar campos que no correspondan
        | al tipo documental.
        */

        $camposEnviados = $contenido['fields'] ?? [];

        if (
            is_array($camposEnviados)
            && array_diff(
                array_keys($camposEnviados),
                array_keys($campos)
            ) !== []
        ) {
            throw ValidationException::withMessages([
                'fields' => 'Se enviaron campos no admitidos.',
            ]);
        }

        $contenido = $this->limpiarValores(
            $contenido
        );

        $validados = Validator::make(
            $contenido,
            $reglas
        )->validate();

        $fields = [];

        foreach ($campos as $campo => $etiqueta) {

            $fields[$campo] =
                $validados['fields'][$campo] ?? null;
        }

        $students = [];

        $indicesEstudiantes = [];

        foreach (
            $validados['students'] as $indice => $fila
        ) {

            $estudiante = [];

            foreach (
                $this->camposEstudiante() as $campo => $etiqueta
            ) {

                $estudiante[$campo] =
                    $fila[$campo] ?? null;
            }

            if (
                count(
                    array_filter(
                        $estudiante,
                        fn ($valor) => $valor !== null
                    )
                ) > 0
            ) {

                $indicesEstudiantes[$indice] =
                    count($students);

                $students[] = $estudiante;
            }
        }

        $periodos = [];

        $indicesPeriodos = [];

        foreach (
            $validados['academic_periods'] as $indice => $fila
        ) {

            $grado = $fila['grado'] ?? null;

            $anio = $fila['anio'] ?? null;

            if ($grado === null && $anio === null) {
                continue;
            }

            $indicesPeriodos[$indice] =
                count($periodos);

            $periodos[] = [

                'grado' => $grado !== null
                    ? (int) $grado
                    : null,

                'anio' => $anio !== null
                    ? (int) $anio
                    : null,

            ];
        }

        $asignaturas = $this->validarAsignaturas(
            $validados['subjects'],
            $tipo,
            $indicesEstudiantes,
            $indicesPeriodos
        );

        return [

            'fields' => $fields,

            'students' => $students,

            'academic_periods' => $periodos,

            'subjects' => $asignaturas,

            'observaciones' =>
                $validados['observaciones'] ?? null,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validar relaciones académicas del borrador
    |--------------------------------------------------------------------------
    */

    private function validarAsignaturas(
        array $filas,
        string $tipo,
        array $indicesEstudiantes,
        array $indicesPeriodos
    ): array {

        $resultado = [];

        $esActa = in_array(
            $tipo,
            ['acta_historica', 'acta_subsanacion'],
            true
        );

        $esCertificado =
            $tipo === 'certificado_historico';

        foreach ($filas as $indice => $fila) {

            $asignatura =
                $fila['asignatura'] ?? null;

            $calificacion =
                $fila['calificacion'] ?? null;

            $resultadoAcademico =
                $fila['resultado'] ?? null;

            $observacion =
                $fila['observacion'] ?? null;

            $estudianteIndice =
                $fila['estudiante_indice'] ?? null;

            $periodoIndice =
                $fila['periodo_indice'] ?? null;

            if (
                $asignatura === null
                && $calificacion === null
                && $resultadoAcademico === null
                && $observacion === null
                && $estudianteIndice === null
                && $periodoIndice === null
            ) {
                continue;
            }

            if (
                $asignatura === null
                || preg_match(
                    '/\p{L}/u',
                    $asignatura
                ) !== 1
            ) {

                throw ValidationException::withMessages([
                    'subjects.' . $indice . '.asignatura' =>
                        'Indique una asignatura válida '
                        . 'en la fila académica '
                        . ($indice + 1) . '.',
                ]);
            }

            /*
            | La calificación se conserva como texto.
            | No se presume una escala de evaluación.
            */

            if (
                $calificacion !== null
                && preg_match(
                    '/[\p{L}\p{N}]/u',
                    $calificacion
                ) !== 1
            ) {

                throw ValidationException::withMessages([
                    'subjects.' . $indice . '.calificacion' =>
                        'La calificación de la fila '
                        . ($indice + 1)
                        . ' no tiene un formato válido.',
                ]);
            }

            if ($estudianteIndice !== null) {

                $estudianteIndice =
                    (int) $estudianteIndice;

                if (
                    ! $esActa
                    || ! array_key_exists(
                        $estudianteIndice,
                        $indicesEstudiantes
                    )
                ) {

                    throw ValidationException::withMessages([
                        'subjects.' . $indice
                            . '.estudiante_indice' =>
                            'La asignatura de la fila '
                            . ($indice + 1)
                            . ' hace referencia a un '
                            . 'estudiante inexistente.',
                    ]);
                }

                $estudianteIndice =
                    $indicesEstudiantes[
                        $estudianteIndice
                    ];
            }

            if ($periodoIndice !== null) {

                $periodoIndice =
                    (int) $periodoIndice;

                if (
                    ! $esCertificado
                    || ! array_key_exists(
                        $periodoIndice,
                        $indicesPeriodos
                    )
                ) {

                    throw ValidationException::withMessages([
                        'subjects.' . $indice
                            . '.periodo_indice' =>
                            'La asignatura de la fila '
                            . ($indice + 1)
                            . ' hace referencia a un '
                            . 'periodo académico inexistente.',
                    ]);
                }

                $periodoIndice =
                    $indicesPeriodos[
                        $periodoIndice
                    ];
            }

            /*
            | Se permiten referencias pendientes
            | durante la revisión del borrador.
            |
            | La confirmación definitiva deberá exigir
            | las relaciones académicas correspondientes.
            */

            $resultado[] = [

                'estudiante_indice' =>
                    $estudianteIndice,

                'periodo_indice' =>
                    $periodoIndice,

                'asignatura' =>
                    $asignatura,

                'calificacion' =>
                    $calificacion,

                'resultado' =>
                    $resultadoAcademico,

                'observacion' =>
                    $observacion,

            ];
        }

        return $resultado;
    }

    /*
    |--------------------------------------------------------------------------
    | Resultados académicos admitidos
    |--------------------------------------------------------------------------
    */

    private function resultadosAcademicos(): array
    {
        return [

            'aprobado' => 'Aprobado',

            'desaprobado' => 'Desaprobado',

            'promovido' => 'Promovido',

            'no_promovido' => 'No promovido',

            'retirado' => 'Retirado',

            'trasladado' => 'Trasladado',

            'ausente' => 'Ausente',

            'no_presentado' => 'No presentado',

            'pendiente' => 'Pendiente',

            'recuperacion' => 'Recuperación',

            'subsanacion' => 'Subsanación',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Reglas de cada campo
    |--------------------------------------------------------------------------
    */

    private function reglaCampo(string $campo): array
    {
        return match ($campo) {

            'codigo_modular' => [
                'nullable',
                'string',
                'regex:/^[0-9]{7}$/D',
            ],

            'dni' => [
                'nullable',
                'string',
                'regex:/^[0-9]{8}$/D',
            ],

            'anio_academico' => [
                'nullable',
                'integer',
                'between:1800,' . now()->year,
            ],

            'fecha_acta',
            'fecha_emision' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:1800-01-01',
                'before_or_equal:today',
            ],

            'numero_acta',
            'grado' => [
                'nullable',
                'string',
                'max:50',
            ],

            'numero_serie',
            'apellido_paterno',
            'apellido_materno' => [
                'nullable',
                'string',
                'max:100',
            ],

            'codigo_estudiante',
            'seccion' => [
                'nullable',
                'string',
                'max:30',
            ],

            'nombres' => [
                'nullable',
                'string',
                'max:150',
            ],

            'nombre_completo' => [
                'nullable',
                'string',
                'max:350',
            ],

            default => [
                'nullable',
                'string',
                'max:255',
            ],

        };
    }

    /*
    |--------------------------------------------------------------------------
    | Campos según el tipo documental
    |--------------------------------------------------------------------------
    */

    private function camposDocumento(string $tipo): array
    {
        if ($tipo === 'otro_documento') {
            return [];
        }

        $comunes = [

            'codigo_modular' => 'Código modular',

            'institucion_educativa' =>
                'Institución educativa',

            'nivel' => 'Nivel educativo',

            'ciclo' => 'Ciclo educativo',

            'modalidad' => 'Modalidad educativa',

        ];

        return match ($tipo) {

            'acta_historica',
            'acta_subsanacion' => array_merge(
                $comunes,
                [
                    'numero_acta' => 'Número de acta',

                    'anio_academico' => 'Año académico',

                    'grado' => 'Grado',

                    'seccion' => 'Sección',

                    'fecha_acta' => 'Fecha del acta',
                ]
            ),

            'certificado_historico' => array_merge(
                $comunes,
                [
                    'numero_serie' => 'Número de serie',

                    'fecha_emision' => 'Fecha de emisión',
                ],
                $this->camposEstudiante()
            ),

            default => [],

        };
    }

    private function camposEstudiante(): array
    {
        return [

            'apellido_paterno' => 'Apellido paterno',

            'apellido_materno' => 'Apellido materno',

            'nombres' => 'Nombres',

            'nombre_completo' => 'Nombre completo',

            'dni' => 'DNI',

            'codigo_estudiante' =>
                'Código de estudiante',

        ];
    }

    private function camposAsignatura(): array
    {
        return [

            'asignatura' => 'Asignatura o área curricular',

            'calificacion' => 'Calificación',

            'resultado' => 'Resultado académico',

            'observacion' => 'Observación',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar la revisión inicial
    |--------------------------------------------------------------------------
    */

    private function prepararRevision(
        Digitalizacion $documento,
        array $extraccion
    ): array {

        $fields = [];

        foreach (
            $this->camposDocumento(
                $documento->tipo_documento
            ) as $campo => $etiqueta
        ) {

            $fields[$campo] =
                $extraccion['fields'][$campo]['value']
                ?? null;
        }

        $students = [];

        foreach (
            $extraccion['students'] ?? [] as $fila
        ) {

            $estudiante = [];

            foreach (
                $this->camposEstudiante() as $campo => $etiqueta
            ) {

                $estudiante[$campo] =
                    $fila['fields'][$campo]['value']
                    ?? null;
            }

            $students[] = $estudiante;
        }

        $periodos = [];

        foreach (
            $extraccion['academic_periods'] ?? [] as $fila
        ) {

            $periodos[] = [

                'grado' =>
                    $fila['fields']['grado']['value']
                    ?? null,

                'anio' =>
                    $fila['fields']['anio']['value']
                    ?? null,

            ];
        }

        $asignaturas = $this->prepararAsignaturas(
            $documento->tipo_documento,
            $extraccion
        );

        return [

            'fields' => $fields,

            'students' => $students,

            'academic_periods' => $periodos,

            'subjects' => $asignaturas,

            'observaciones' => null,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar asignaturas reconocidas mediante OCR
    |--------------------------------------------------------------------------
    */

    private function prepararAsignaturas(
        string $tipo,
        array $extraccion
    ): array {

        if (
            ! in_array(
                $tipo,
                [
                    'acta_historica',
                    'acta_subsanacion',
                    'certificado_historico',
                ],
                true
            )
        ) {
            return [];
        }

        $estudiantes =
            array_values(
                $extraccion['students'] ?? []
            );

        $periodos =
            array_values(
                $extraccion['academic_periods'] ?? []
            );

        $asignaturas = [];

        foreach (
            $extraccion['subjects'] ?? [] as $fila
        ) {

            if (! is_array($fila)) {
                continue;
            }

            $campos = $fila['fields'] ?? [];

            $asignatura =
                $campos['asignatura']['value']
                ?? null;

            if (
                ! is_string($asignatura)
                || trim($asignatura) === ''
            ) {
                continue;
            }

            $estudianteIndice = null;

            $periodoIndice = null;

            if (
                in_array(
                    $tipo,
                    [
                        'acta_historica',
                        'acta_subsanacion',
                    ],
                    true
                )
            ) {

                $estudianteIndice =
                    $this->buscarIndiceEstudiante(
                        $fila['student_reference'] ?? null,
                        $estudiantes
                    );
            }

            if (
                $tipo === 'certificado_historico'
            ) {

                $periodoIndice =
                    $this->buscarIndicePeriodo(
                        $fila,
                        $periodos
                    );
            }

            $resultado =
                $campos['resultado']['value']
                ?? null;

            if (
                ! is_string($resultado)
                || ! array_key_exists(
                    $resultado,
                    $this->resultadosAcademicos()
                )
            ) {

                $resultado = null;
            }

            $calificacion =
                $campos['calificacion']['value']
                ?? null;

            $asignaturas[] = [

                'estudiante_indice' =>
                    $estudianteIndice,

                'periodo_indice' =>
                    $periodoIndice,

                'asignatura' =>
                    $asignatura,

                'calificacion' =>
                    is_string($calificacion)
                    || is_int($calificacion)
                    || is_float($calificacion)
                        ? (string) $calificacion
                        : null,

                'resultado' =>
                    $resultado,

                'observacion' =>
                    $campos['observacion']['value']
                    ?? null,

            ];
        }

        return $asignaturas;
    }

    /*
    |--------------------------------------------------------------------------
    | Relacionar asignaturas con estudiantes reconocidos
    |--------------------------------------------------------------------------
    */

    private function buscarIndiceEstudiante(
        mixed $referencia,
        array $estudiantes
    ): ?int {

        if (
            ! is_array($referencia)
            || ! isset(
                $referencia['table_id'],
                $referencia['page'],
                $referencia['row']
            )
        ) {
            return null;
        }

        $coincidencias = [];

        foreach (
            $estudiantes as $indice => $estudiante
        ) {

            if (
                ($estudiante['table_id'] ?? null)
                    === $referencia['table_id']

                && (int) ($estudiante['page'] ?? 0)
                    === (int) $referencia['page']

                && (int) ($estudiante['row'] ?? 0)
                    === (int) $referencia['row']
            ) {

                $coincidencias[] = $indice;
            }
        }

        return count($coincidencias) === 1
            ? $coincidencias[0]
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Relacionar asignaturas con periodos académicos
    |--------------------------------------------------------------------------
    */

    private function buscarIndicePeriodo(
        array $asignatura,
        array $periodos
    ): ?int {

        $grado =
            $asignatura['period']['grado']['value']
            ?? null;

        $anio =
            $asignatura['period']['anio']['value']
            ?? null;

        if ($grado === null || $anio === null) {
            return null;
        }

        $coincidencias = [];

        foreach ($periodos as $indice => $periodo) {

            $gradoPeriodo =
                $periodo['fields']['grado']['value']
                ?? null;

            $anioPeriodo =
                $periodo['fields']['anio']['value']
                ?? null;

            if (
                $gradoPeriodo !== null
                && $anioPeriodo !== null

                && (int) $gradoPeriodo === (int) $grado

                && (int) $anioPeriodo === (int) $anio
            ) {

                $coincidencias[] = $indice;
            }
        }

        return count($coincidencias) === 1
            ? $coincidencias[0]
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Comprobar disponibilidad de resultados
    |--------------------------------------------------------------------------
    */

    private function obtenerDatos(
        Digitalizacion $documento
    ): array {

        $datos = $documento->datos_extraidos;

        abort_unless(

            $documento->estado_ocr === 'procesado'

            && is_array($datos)

            && is_array($datos['extraccion'] ?? null)

            && is_array($datos['normalizado'] ?? null),

            409,

            'El documento todavía no tiene resultados OCR disponibles.'

        );

        return $datos;
    }

    /*
    |--------------------------------------------------------------------------
    | Proteger documentos finalizados o en procesamiento
    |--------------------------------------------------------------------------
    */

    private function puedeEditar(
        Digitalizacion $documento
    ): bool {

        $datos = $documento->datos_extraidos;

        if (! is_array($datos)) {
            return false;
        }

        /*
        | No modificar documentos que ya tienen
        | almacenamiento académico o cierre documental.
        */

        if (
            array_key_exists(
                'persistencia_academica',
                $datos
            )

            || array_key_exists(
                'cierre_documental',
                $datos
            )
        ) {
            return false;
        }

        return $documento->activo

            && $documento->estado_ocr === 'procesado'

            && in_array(
                $documento->estado_revision,
                ['pendiente', 'en_revision'],
                true
            )

            && ! ProcesamientoOcr::query()
                ->where(
                    'digitalizacion_id',
                    $documento->id
                )
                ->where(function ($query) {

                    $query->whereIn(
                        'estado',
                        ProcesamientoOcr::ESTADOS_ACTIVOS
                    )
                    ->orWhere(
                        'bloqueo_activo',
                        true
                    );

                })
                ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Control de versiones del borrador
    |--------------------------------------------------------------------------
    */

    private function version(
        Digitalizacion $documento,
        array $datos
    ): string {

        return hash(
            'sha256',
            json_encode([
                $documento->id,

                $datos['procesamiento_id'] ?? null,

                $datos['revision']['version'] ?? null,

                $documento->estado_revision,
            ], JSON_THROW_ON_ERROR)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Normalización básica de valores ingresados
    |--------------------------------------------------------------------------
    */

    private function limpiarValores(array $datos): array
    {
        foreach ($datos as $clave => $valor) {

            if (is_array($valor)) {

                $datos[$clave] =
                    $this->limpiarValores($valor);

            } elseif (is_string($valor)) {

                $valor = trim($valor);

                $datos[$clave] =
                    $valor === '' ? null : $valor;
            }
        }

        return $datos;
    }
}