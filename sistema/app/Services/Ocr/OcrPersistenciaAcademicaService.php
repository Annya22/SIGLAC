<?php

namespace App\Services\Ocr;

use App\Models\Acta;
use App\Models\ActaEstudiante;
use App\Models\Asignatura;
use App\Models\Certificado;
use App\Models\CertificadoPeriodo;
use App\Models\CursoDesaprobado;
use App\Models\Digitalizacion;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\InstitucionNivel;
use App\Models\Nivel;
use App\Models\Subsanacion;
use App\Models\TipoActa;
use App\Models\Ubicacion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class OcrPersistenciaAcademicaService
{
    /*
    |--------------------------------------------------------------------------
    | Tipos documentales admitidos
    |--------------------------------------------------------------------------
    */

    private const TIPOS_ACTA = [
        'acta_historica',
        'acta_subsanacion',
    ];

    private const TIPOS_ADMITIDOS = [
        'acta_historica',
        'acta_subsanacion',
        'certificado_historico',
    ];

    private const ANIO_MINIMO = 1800;

    private const VERSION_ESQUEMA = 1;

    private const MAX_ASIGNATURAS = 3000;

    private const MAX_ESTUDIANTES = 500;

    private const MAX_PERIODOS = 30;

    private const RESULTADOS_SUBSANACION = [
        'aprobado' => 'Aprobado',
        'desaprobado' => 'Desaprobado',
        'pendiente' => 'Pendiente',
    ];

    /*
    |--------------------------------------------------------------------------
    | Dependencias
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private OcrIntegridadAcademicaService $integridad,
        private OcrConfirmacionAcademicaService $confirmacion,
        private OcrCatalogosService $catalogos
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento académico transaccional
    |--------------------------------------------------------------------------
    */

    public function almacenar(
        Digitalizacion $digitalizacion,
        string $version,
        array $seleccion,
        User $usuario
    ): array {

        if (!$digitalizacion->exists) {

            throw new DomainException(
                'La digitalizacion no existe.'
            );

        }

        if (!$usuario->exists) {

            throw new DomainException(
                'El usuario responsable no existe.'
            );

        }

        $digitalizacionId = (int) $digitalizacion->getKey();

        $usuarioId = (int) $usuario->getKey();

        if ($digitalizacionId <= 0 || $usuarioId <= 0) {

            throw new DomainException(
                'Los identificadores de almacenamiento no son validos.'
            );

        }

        return DB::transaction(
            function () use (
                $digitalizacionId,
                $usuarioId,
                $version,
                $seleccion
            ) {

                /*
                |--------------------------------------------------------------------------
                | 1. Bloqueo de la digitalización
                |--------------------------------------------------------------------------
                */

                $documento = Digitalizacion::query()
                    ->whereKey($digitalizacionId)
                    ->lockForUpdate()
                    ->first();

                if (!$documento) {

                    throw new DomainException(
                        'La digitalizacion ya no se encuentra disponible.'
                    );

                }

                /*
                |--------------------------------------------------------------------------
                | 2. Usuario responsable
                |--------------------------------------------------------------------------
                */

                $responsable = User::query()
                    ->whereKey($usuarioId)
                    ->first();

                if (!$responsable || !$responsable->activo) {

                    throw new DomainException(
                        'El usuario responsable no se encuentra activo.'
                    );

                }

                $this->validarPermisos(
                    $responsable,
                    $documento->tipo_documento
                );

                /*
                |--------------------------------------------------------------------------
                | 3. Estado documental y versión
                |--------------------------------------------------------------------------
                */

                $revision = $this->integridad->validarDocumento(
                    $documento,
                    $version
                );

                $this->confirmacion->validarProcesamientoInactivo(
                    $documento
                );

                $this->validarAlmacenamientoPendiente(
                    $documento
                );

                /*
                |--------------------------------------------------------------------------
                | 4. Bloqueo de registros académicos seleccionados
                |--------------------------------------------------------------------------
                */

                $this->bloquearSeleccion(
                    $documento->tipo_documento,
                    $seleccion
                );

                /*
                |--------------------------------------------------------------------------
                | 5. Revalidación de la confirmación académica
                |--------------------------------------------------------------------------
                */

                $confirmacion = $this->confirmacion->confirmar(
                    $documento,
                    $version,
                    $seleccion
                );

                if (($confirmacion['confirmado'] ?? false) !== true) {

                    throw new DomainException(
                        'La seleccion academica no ha sido confirmada.'
                    );

                }

                $datosAcademicos =
                    $confirmacion['datos_academicos'] ?? null;

                if (!is_array($datosAcademicos)) {

                    throw new DomainException(
                        'No existen datos academicos confirmados.'
                    );

                }

                $this->validarPermisosAcademicosAdicionales(
                    $responsable,
                    $documento->tipo_documento,
                    $datosAcademicos
                );

                /*
                |--------------------------------------------------------------------------
                | 6. Ubicación física
                |--------------------------------------------------------------------------
                */

                $ubicacionId = $this->validarIdentificador(
                    $seleccion['ubicacion_id'] ?? null,
                    'ubicacion'
                );

                $ubicacion = $this->catalogos->validarUbicacion(
                    $ubicacionId
                );

                $datosAcademicos['ubicacion_id'] =
                    (int) $ubicacion->getKey();

                /*
                |--------------------------------------------------------------------------
                | 7. Tipo de acta
                |--------------------------------------------------------------------------
                */

                $esActa = in_array(
                    $documento->tipo_documento,
                    self::TIPOS_ACTA,
                    true
                );

                if ($esActa) {

                    $tipoActaId = $this->validarIdentificador(
                        $seleccion['tipo_acta_id'] ?? null,
                        'tipo de acta'
                    );

                    $tipoActa = $this->catalogos->validarTipoActa(
                        $tipoActaId
                    );

                    $this->validarTipoActaDocumental(
                        $documento->tipo_documento,
                        $tipoActa
                    );

                    $datosAcademicos['tipo_acta_id'] =
                        (int) $tipoActa->getKey();

                }

                /*
                |--------------------------------------------------------------------------
                | 8. Preparación de datos documentales
                |--------------------------------------------------------------------------
                */

                $datosDocumentales =
                    $this->prepararDatosDocumentales(
                        $documento->tipo_documento,
                        $revision
                    );

                /*
                |--------------------------------------------------------------------------
                | 9. Preparación de asignaturas y subsanaciones
                |--------------------------------------------------------------------------
                */

                $datosAcademicos =
                    $this->prepararPersistenciaAsignaturas(
                        $documento->tipo_documento,
                        $datosAcademicos,
                        $datosDocumentales,
                        $seleccion
                    );

                /*
                |--------------------------------------------------------------------------
                | 10. Almacenamiento académico
                |--------------------------------------------------------------------------
                */

                if ($esActa) {

                    $resultado = $this->almacenarActa(
                        $documento,
                        $datosAcademicos,
                        $datosDocumentales,
                        $usuarioId
                    );

                } else {

                    $resultado = $this->almacenarCertificado(
                        $documento,
                        $datosAcademicos,
                        $datosDocumentales,
                        $usuarioId
                    );

                }

                /*
                |--------------------------------------------------------------------------
                | 11. Trazabilidad del almacenamiento
                |--------------------------------------------------------------------------
                */

                $trazabilidad = [

                    'schema_version' => self::VERSION_ESQUEMA,

                    'digitalizacion_id' => $digitalizacionId,

                    'tipo_documento' => $documento->tipo_documento,

                    'revision_version' => $version,

                    'datos_academicos' => $datosAcademicos,

                    'datos_documentales' => $datosDocumentales,

                    'decisiones' =>
                        $confirmacion['decisiones'] ?? [],

                    'justificacion' =>
                        $confirmacion['justificacion'] ?? null,

                    'resultado' => $resultado,

                    'almacenado_por' => $usuarioId,

                    'almacenado_en' => now()->toIso8601String(),

                    'persistido' => true,

                    'cierre_documental_pendiente' => true,

                ];

                $this->guardarTrazabilidad(
                    $documento,
                    $trazabilidad,
                    $usuarioId
                );

                /*
                |--------------------------------------------------------------------------
                | 12. Resultado final
                |--------------------------------------------------------------------------
                */

                return [

                    'schema_version' => self::VERSION_ESQUEMA,

                    'digitalizacion_id' => $digitalizacionId,

                    'tipo_documento' => $documento->tipo_documento,

                    'revision_version' => $version,

                    'acta_id' => $resultado['acta_id'] ?? null,

                    'certificado_id' =>
                        $resultado['certificado_id'] ?? null,

                    'total_estudiantes' =>
                        $resultado['total_estudiantes'] ?? 0,

                    'total_periodos' =>
                        $resultado['total_periodos'] ?? 0,

                    'total_asignaturas' =>
                        $resultado['total_asignaturas'] ?? 0,

                    'total_cursos_desaprobados' =>
                        $resultado['total_cursos_desaprobados'] ?? 0,

                    'total_subsanaciones' =>
                        $resultado['total_subsanaciones'] ?? 0,

                    'cursos_desaprobados_ids' =>
                        $resultado['cursos_desaprobados_ids'] ?? [],

                    'subsanaciones_ids' =>
                        $resultado['subsanaciones_ids'] ?? [],

                    'persistido' => true,

                    'estado_revision' => $documento->estado_revision,

                    'cierre_documental_pendiente' => true,

                    'mensaje' =>
                        'La informacion academica fue almacenada correctamente. '
                        . 'El cierre documental se encuentra pendiente.',

                ];

            },
            3
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de permisos
    |--------------------------------------------------------------------------
    */

    private function validarPermisos(
        User $usuario,
        string $tipoDocumento
    ): void {

        if (!in_array(
            $tipoDocumento,
            self::TIPOS_ADMITIDOS,
            true
        )) {

            throw new DomainException(
                'El tipo documental no admite almacenamiento academico.'
            );

        }

        $permisos = [

            'digitalizaciones.ver',

            'digitalizaciones.revisar',

            'estudiantes.ver',

        ];

        if (in_array(
            $tipoDocumento,
            self::TIPOS_ACTA,
            true
        )) {

            $permisos[] = 'actas.crear';

        } else {

            $permisos[] = 'certificados.crear';

        }

        if ($tipoDocumento === 'acta_subsanacion') {

            $permisos[] = 'subsanaciones.crear';

        }

        foreach ($permisos as $permiso) {

            if (!$usuario->hasPermission($permiso)) {

                throw new DomainException(
                    'El usuario no dispone del permiso requerido: '
                    . $permiso
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Permisos adicionales de persistencia académica
    |--------------------------------------------------------------------------
    */

    private function validarPermisosAcademicosAdicionales(
        User $usuario,
        string $tipoDocumento,
        array $datosAcademicos
    ): void {

        $cursosDesaprobados =
            $datosAcademicos['cursos_desaprobados'] ?? [];

        $subsanaciones =
            $datosAcademicos['subsanaciones'] ?? [];

        if (
            !is_array($cursosDesaprobados)
            || !is_array($subsanaciones)
        ) {

            throw new DomainException(
                'La clasificacion academica confirmada no es valida.'
            );

        }

        if ($cursosDesaprobados !== []) {

            if ($tipoDocumento !== 'acta_historica') {

                throw new DomainException(
                    'Los cursos desaprobados solo pueden originarse '
                    . 'en actas historicas.'
                );

            }

            if (
                !$usuario->hasPermission(
                    'cursos_desaprobados.crear'
                )
            ) {

                throw new DomainException(
                    'El usuario no dispone del permiso '
                    . 'para registrar cursos desaprobados.'
                );

            }

        }

        if ($subsanaciones !== []) {

            if ($tipoDocumento !== 'acta_subsanacion') {

                throw new DomainException(
                    'Las subsanaciones requieren un acta '
                    . 'de subsanacion.'
                );

            }

            if (
                !$usuario->hasPermission(
                    'subsanaciones.crear'
                )
            ) {

                throw new DomainException(
                    'El usuario no dispone del permiso '
                    . 'para registrar subsanaciones.'
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Compatibilidad del tipo de acta
    |--------------------------------------------------------------------------
    */

    private function validarTipoActaDocumental(
        string $tipoDocumento,
        TipoActa $tipoActa
    ): void {

        if (!$tipoActa->activo) {

            throw new DomainException(
                'El tipo de acta seleccionado esta inactivo.'
            );

        }

        $nombre = mb_strtolower(
            trim((string) $tipoActa->nombre),
            'UTF-8'
        );

        $esSubsanacion =
            $nombre === 'acta de subsanación';

        if (
            $tipoDocumento === 'acta_subsanacion'
            && !$esSubsanacion
        ) {

            throw new DomainException(
                'El tipo de acta seleccionado debe corresponder '
                . 'a Acta de subsanacion.'
            );

        }

        if (
            $tipoDocumento === 'acta_historica'
            && $esSubsanacion
        ) {

            throw new DomainException(
                'Un acta historica no puede almacenarse '
                . 'como acta de subsanacion.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Prevención de almacenamiento repetido
    |--------------------------------------------------------------------------
    */

    public function validarAlmacenamientoPendiente(
        Digitalizacion $digitalizacion
    ): void {

        if (!$digitalizacion->exists) {

            throw new DomainException(
                'La digitalizacion no existe.'
            );

        }

        $datos = $digitalizacion->datos_extraidos;

        if (!is_array($datos)) {

            throw new DomainException(
                'La digitalizacion no contiene datos OCR validos.'
            );

        }

        if (array_key_exists('persistencia_academica', $datos)) {

            throw new DomainException(
                'La digitalizacion ya contiene un registro de '
                . 'persistencia academica. No puede almacenarse nuevamente.'
            );

        }

        if (array_key_exists('cierre_documental', $datos)) {

            throw new DomainException(
                'La digitalizacion contiene un cierre documental. '
                . 'No puede almacenarse nuevamente.'
            );

        }

        if ($digitalizacion->acta_id !== null) {

            throw new DomainException(
                'La digitalizacion ya se encuentra vinculada con un acta. '
                . 'No se permite crear otra acta automaticamente.'
            );

        }

        $certificadoExistente = Certificado::query()
            ->where(
                'digitalizacion_id',
                $digitalizacion->getKey()
            )
            ->exists();

        if ($certificadoExistente) {

            throw new DomainException(
                'La digitalizacion ya se encuentra vinculada '
                . 'con un certificado.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Bloqueo de catálogos y registros seleccionados
    |--------------------------------------------------------------------------
    */

    private function bloquearSeleccion(
        string $tipoDocumento,
        array $seleccion
    ): void {

        $institucionId = $this->validarIdentificador(
            $seleccion['institucion_educativa_id'] ?? null,
            'institucion educativa'
        );

        $nivelId = $this->validarIdentificador(
            $seleccion['nivel_id'] ?? null,
            'nivel educativo'
        );

        $ubicacionId = $this->validarIdentificador(
            $seleccion['ubicacion_id'] ?? null,
            'ubicacion'
        );

        $institucion = InstitucionEducativa::query()
            ->whereKey($institucionId)
            ->lockForUpdate()
            ->first();

        if (!$institucion || !$institucion->activo) {

            throw new DomainException(
                'La institucion educativa no esta disponible.'
            );

        }

        $nivel = Nivel::query()
            ->whereKey($nivelId)
            ->lockForUpdate()
            ->first();

        if (!$nivel || !$nivel->activo) {

            throw new DomainException(
                'El nivel educativo no esta disponible.'
            );

        }

        $relacion = InstitucionNivel::query()
            ->where(
                'institucion_educativa_id',
                $institucionId
            )
            ->where('nivel_id', $nivelId)
            ->where('activo', true)
            ->lockForUpdate()
            ->first();

        if (!$relacion) {

            throw new DomainException(
                'La institucion no dispone del nivel seleccionado.'
            );

        }

        $ubicacion = Ubicacion::query()
            ->whereKey($ubicacionId)
            ->lockForUpdate()
            ->first();

        if (!$ubicacion || !$ubicacion->activo) {

            throw new DomainException(
                'La ubicacion seleccionada no esta disponible.'
            );

        }

        $esActa = in_array(
            $tipoDocumento,
            self::TIPOS_ACTA,
            true
        );

        $grados = [];

        if ($esActa) {

            $tipoActaId = $this->validarIdentificador(
                $seleccion['tipo_acta_id'] ?? null,
                'tipo de acta'
            );

            $tipoActa = TipoActa::query()
                ->whereKey($tipoActaId)
                ->lockForUpdate()
                ->first();

            if (!$tipoActa || !$tipoActa->activo) {

                throw new DomainException(
                    'El tipo de acta no esta disponible.'
                );

            }

            $this->validarTipoActaDocumental(
                $tipoDocumento,
                $tipoActa
            );

            $grados[] = $this->validarIdentificador(
                $seleccion['grado_id'] ?? null,
                'grado'
            );

        } else {

            $periodos =
                $seleccion['periodos_academicos'] ?? [];

            if (
                !is_array($periodos)
                || count($periodos) === 0
                || count($periodos) > self::MAX_PERIODOS
            ) {

                throw new DomainException(
                    'La cantidad de periodos academicos no es valida.'
                );

            }

            foreach ($periodos as $periodo) {

                if (!is_array($periodo)) {

                    throw new DomainException(
                        'Existe un periodo academico invalido.'
                    );

                }

                $grados[] = $this->validarIdentificador(
                    $periodo['grado_id'] ?? null,
                    'grado del periodo'
                );

            }

        }

        $grados = array_values(array_unique($grados));

        sort($grados, SORT_NUMERIC);

        $gradosBloqueados = Grado::query()
            ->whereIn('id', $grados)
            ->where('nivel_id', $nivelId)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        if ($gradosBloqueados->count() !== count($grados)) {

            throw new DomainException(
                'Uno o mas grados seleccionados no estan disponibles.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Estudiantes seleccionados
        |--------------------------------------------------------------------------
        */

        $filas = $seleccion['estudiantes'] ?? [];

        if (
            !is_array($filas)
            || count($filas) === 0
            || count($filas) > self::MAX_ESTUDIANTES
        ) {

            throw new DomainException(
                'La cantidad de estudiantes no es valida.'
            );

        }

        $estudiantes = [];

        foreach ($filas as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una seleccion de estudiante invalida.'
                );

            }

            $estudiantes[] = $this->validarIdentificador(
                $fila['estudiante_id'] ?? null,
                'estudiante'
            );

        }

        if (!$esActa) {

            $estudiantes[] = $this->validarIdentificador(
                $seleccion['estudiante_id'] ?? null,
                'estudiante del certificado'
            );

        }

        $estudiantes = array_values(
            array_unique($estudiantes)
        );

        sort($estudiantes, SORT_NUMERIC);

        $estudiantesBloqueados = Estudiante::query()
            ->whereIn('id', $estudiantes)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        if (
            $estudiantesBloqueados->count()
            !== count($estudiantes)
        ) {

            throw new DomainException(
                'Uno o mas estudiantes seleccionados '
                . 'no se encuentran disponibles.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Asignaturas seleccionadas
        |--------------------------------------------------------------------------
        */

        $this->bloquearAsignaturasSeleccionadas(
            $tipoDocumento,
            $seleccion
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Bloqueo de asignaturas y cursos desaprobados de origen
    |--------------------------------------------------------------------------
    */

    private function bloquearAsignaturasSeleccionadas(
        string $tipoDocumento,
        array $seleccion
    ): void {

        $filas = $seleccion['asignaturas'] ?? [];

        if (
            !is_array($filas)
            || !array_is_list($filas)
            || count($filas) > self::MAX_ASIGNATURAS
        ) {

            throw new DomainException(
                'La seleccion de asignaturas no es valida.'
            );

        }

        if (
            $tipoDocumento === 'acta_subsanacion'
            && $filas === []
        ) {

            throw new DomainException(
                'El acta de subsanacion debe contener '
                . 'asignaturas confirmadas y cursos de origen.'
            );

        }

        if ($filas === []) {

            return;

        }

        $asignaturasIds = [];

        $cursosIds = [];

        foreach ($filas as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una seleccion de asignatura invalida.'
                );

            }

            if (
                ($fila['confirmado'] ?? false)
                !== true
            ) {

                throw new DomainException(
                    'Todas las asignaturas deben estar confirmadas.'
                );

            }

            $asignaturasIds[] =
                $this->validarIdentificador(
                    $fila['asignatura_id'] ?? null,
                    'asignatura'
                );

            if ($tipoDocumento === 'acta_subsanacion') {

                $cursosIds[] =
                    $this->validarIdentificador(
                        $fila['curso_desaprobado_id'] ?? null,
                        'curso desaprobado de origen'
                    );

            } elseif (
                ($fila['curso_desaprobado_id'] ?? null)
                !== null
            ) {

                throw new DomainException(
                    'Solo las subsanaciones pueden seleccionar '
                    . 'un curso desaprobado de origen.'
                );

            }

        }

        $asignaturasIds = array_values(
            array_unique($asignaturasIds)
        );

        sort($asignaturasIds, SORT_NUMERIC);

        $asignaturasBloqueadas = Asignatura::query()
            ->whereIn('id', $asignaturasIds)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        if (
            $asignaturasBloqueadas->count()
            !== count($asignaturasIds)
        ) {

            throw new DomainException(
                'Una o mas asignaturas seleccionadas '
                . 'no se encuentran disponibles.'
            );

        }

        if ($cursosIds === []) {

            return;

        }

        if (
            count(array_unique($cursosIds))
            !== count($cursosIds)
        ) {

            throw new DomainException(
                'Un curso desaprobado de origen no puede '
                . 'seleccionarse mas de una vez en el mismo documento.'
            );

        }

        sort($cursosIds, SORT_NUMERIC);

        $cursosBloqueados = CursoDesaprobado::query()
            ->whereIn('id', $cursosIds)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get([
                'id',
                'acta_estudiante_id',
                'asignatura_id',
            ]);

        if (
            $cursosBloqueados->count()
            !== count($cursosIds)
        ) {

            throw new DomainException(
                'Uno o mas cursos desaprobados de origen '
                . 'no se encuentran disponibles.'
            );

        }

        $relacionesIds = $cursosBloqueados
            ->pluck('acta_estudiante_id')
            ->map(
                static fn ($id): int => (int) $id
            )
            ->unique()
            ->sort()
            ->values()
            ->all();

        $relacionesBloqueadas = ActaEstudiante::query()
            ->whereIn('id', $relacionesIds)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get([
                'id',
                'acta_id',
                'estudiante_id',
            ]);

        if (
            $relacionesBloqueadas->count()
            !== count($relacionesIds)
        ) {

            throw new DomainException(
                'Una o mas relaciones academicas de origen '
                . 'se encuentran inactivas.'
            );

        }

        $actasIds = $relacionesBloqueadas
            ->pluck('acta_id')
            ->map(
                static fn ($id): int => (int) $id
            )
            ->unique()
            ->sort()
            ->values()
            ->all();

        $actasBloqueadas = Acta::query()
            ->whereIn('id', $actasIds)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get([
                'id',
                'tipo_acta_id',
            ]);

        if (
            $actasBloqueadas->count()
            !== count($actasIds)
        ) {

            throw new DomainException(
                'Una o mas actas historicas de origen '
                . 'no se encuentran disponibles.'
            );

        }

        $tiposIds = $actasBloqueadas
            ->pluck('tipo_acta_id')
            ->map(
                static fn ($id): int => (int) $id
            )
            ->unique()
            ->sort()
            ->values()
            ->all();

        $tiposBloqueados = TipoActa::query()
            ->whereIn('id', $tiposIds)
            ->where('activo', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get([
                'id',
                'nombre',
            ]);

        if (
            $tiposBloqueados->count()
            !== count($tiposIds)
        ) {

            throw new DomainException(
                'Uno o mas tipos de actas de origen '
                . 'no se encuentran disponibles.'
            );

        }

        foreach ($tiposBloqueados as $tipoActa) {

            $nombre = mb_strtolower(
                trim((string) $tipoActa->nombre),
                'UTF-8'
            );

            if ($nombre === 'acta de subsanación') {

                throw new DomainException(
                    'El curso desaprobado de origen no puede '
                    . 'pertenecer a otra acta de subsanacion.'
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Preparación de datos documentales revisados
    |--------------------------------------------------------------------------
    */

    public function prepararDatosDocumentales(
        string $tipoDocumento,
        array $revision
    ): array {

        if (!in_array(
            $tipoDocumento,
            self::TIPOS_ADMITIDOS,
            true
        )) {

            throw new DomainException(
                'El tipo documental no admite persistencia academica.'
            );

        }

        $campos = $revision['fields'] ?? null;

        if (!is_array($campos)) {

            throw new DomainException(
                'Los campos de la revision no son validos.'
            );

        }

        $observaciones = $this->validarTexto(
            $revision['observaciones'] ?? null,
            10000,
            'observaciones'
        );

        if (in_array(
            $tipoDocumento,
            self::TIPOS_ACTA,
            true
        )) {

            return [

                'numero_acta' => $this->validarTexto(
                    $campos['numero_acta'] ?? null,
                    50,
                    'numero de acta'
                ),

                'anio' => $this->integridad->validarAnio(
                    $campos['anio_academico'] ?? null
                ),

                'fecha_acta' => $this->validarFecha(
                    $campos['fecha_acta'] ?? null,
                    'fecha del acta'
                ),

                'seccion' => $this->validarTexto(
                    $campos['seccion'] ?? null,
                    30,
                    'seccion'
                ),

                'observaciones' => $observaciones,

            ];

        }

        return [

            'numero_serie' => $this->validarTexto(
                $campos['numero_serie'] ?? null,
                100,
                'numero de serie'
            ),

            'fecha_emision' => $this->validarFecha(
                $campos['fecha_emision'] ?? null,
                'fecha de emision'
            ),

            'observaciones' => $observaciones,

        ];

    }
        /*
    |--------------------------------------------------------------------------
    | Preparación de la persistencia de asignaturas
    |--------------------------------------------------------------------------
    */

    private function prepararPersistenciaAsignaturas(
        string $tipoDocumento,
        array $datosAcademicos,
        array $datosDocumentales,
        array $seleccion
    ): array {

        $asignaturas =
            $datosAcademicos['asignaturas'] ?? [];

        $seleccionadas =
            $seleccion['asignaturas'] ?? [];

        if (
            !is_array($asignaturas)
            || !array_is_list($asignaturas)
            || !is_array($seleccionadas)
            || !array_is_list($seleccionadas)
            || count($asignaturas) > self::MAX_ASIGNATURAS
            || count($asignaturas) !== count($seleccionadas)
        ) {

            throw new DomainException(
                'La informacion de asignaturas confirmadas '
                . 'no es consistente.'
            );

        }

        $seleccionPorIndice = [];

        foreach ($seleccionadas as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una seleccion academica incorrecta.'
                );

            }

            $indice = filter_var(
                $fila['indice'] ?? null,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                    ],
                ]
            );

            if (
                $indice === false
                || $indice >= count($asignaturas)
                || isset($seleccionPorIndice[$indice])
            ) {

                throw new DomainException(
                    'Existe un indice de asignatura '
                    . 'duplicado o incorrecto.'
                );

            }

            $seleccionPorIndice[$indice] = $fila;

        }

        $preparadas = [];

        $cursosDesaprobados = [];

        $subsanaciones = [];

        $indicesUtilizados = [];

        $cursosUtilizados = [];

        foreach ($asignaturas as $asignatura) {

            if (!is_array($asignatura)) {

                throw new DomainException(
                    'Existe una asignatura confirmada incorrecta.'
                );

            }

            $indice = filter_var(
                $asignatura['indice'] ?? null,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                    ],
                ]
            );

            if (
                $indice === false
                || !isset($seleccionPorIndice[$indice])
                || isset($indicesUtilizados[$indice])
            ) {

                throw new DomainException(
                    'No existe correspondencia entre '
                    . 'la asignatura confirmada y la seleccion.'
                );

            }

            $indicesUtilizados[$indice] = true;

            $fila = $seleccionPorIndice[$indice];

            if (
                ($asignatura['confirmado'] ?? false) !== true
                || ($fila['confirmado'] ?? false) !== true
            ) {

                throw new DomainException(
                    'Existe una asignatura pendiente '
                    . 'de confirmacion.'
                );

            }

            $asignaturaId =
                $this->validarIdentificador(
                    $asignatura['asignatura_id'] ?? null,
                    'asignatura confirmada'
                );

            $asignaturaSeleccionadaId =
                $this->validarIdentificador(
                    $fila['asignatura_id'] ?? null,
                    'asignatura seleccionada'
                );

            if (
                $asignaturaId !== $asignaturaSeleccionadaId
            ) {

                throw new DomainException(
                    'La asignatura seleccionada no coincide '
                    . 'con la asignatura confirmada.'
                );

            }

            $asignatura['curso_desaprobado_id'] = null;

            $asignatura['origen_subsanacion'] = null;

            $resultado =
                $asignatura['resultado'] ?? null;

            $esCursoDesaprobado =
                ($asignatura['es_curso_desaprobado'] ?? false)
                === true;

            $esSubsanacion =
                ($asignatura['es_subsanacion'] ?? false)
                === true;

            $requiereOrigen =
                ($asignatura[
                    'requiere_vinculo_curso_desaprobado'
                ] ?? false) === true;

            if (
                $esCursoDesaprobado
                && $esSubsanacion
            ) {

                throw new DomainException(
                    'Una asignatura no puede generar '
                    . 'simultaneamente un curso desaprobado '
                    . 'y una subsanacion.'
                );

            }

            if ($esCursoDesaprobado) {

                if (
                    $tipoDocumento !== 'acta_historica'
                    || $resultado !== 'desaprobado'
                    || $requiereOrigen
                ) {

                    throw new DomainException(
                        'La clasificacion del curso '
                        . 'desaprobado no es valida.'
                    );

                }

                $asignatura['observacion_persistencia'] =
                    $this->validarTexto(
                        $asignatura['observacion'] ?? null,
                        255,
                        'observacion del curso desaprobado '
                        . 'de la fila ' . ($indice + 1)
                    );

                $cursosDesaprobados[] = $asignatura;

            }

            if ($tipoDocumento === 'acta_subsanacion') {

                if (
                    !$esSubsanacion
                    || !$requiereOrigen
                ) {

                    throw new DomainException(
                        'La asignatura del acta de subsanacion '
                        . 'no contiene una clasificacion valida.'
                    );

                }

                if (
                    !is_string($resultado)
                    || !array_key_exists(
                        $resultado,
                        self::RESULTADOS_SUBSANACION
                    )
                ) {

                    throw new DomainException(
                        'La subsanacion de la fila '
                        . ($indice + 1)
                        . ' debe contener un resultado expreso: '
                        . 'Aprobado, Desaprobado o Pendiente.'
                    );

                }

                $cursoId =
                    $this->validarIdentificador(
                        $fila['curso_desaprobado_id'] ?? null,
                        'curso desaprobado de origen '
                        . 'de la fila ' . ($indice + 1)
                    );

                if (isset($cursosUtilizados[$cursoId])) {

                    throw new DomainException(
                        'El mismo curso desaprobado de origen '
                        . 'fue seleccionado mas de una vez.'
                    );

                }

                $cursosUtilizados[$cursoId] = true;

                $origen =
                    $this->validarCursoDesaprobadoOrigen(
                        $cursoId,
                        $asignatura,
                        $datosAcademicos,
                        $datosDocumentales
                    );

                $asignatura['curso_desaprobado_id'] =
                    $cursoId;

                $asignatura['origen_subsanacion'] =
                    $origen;

                $asignatura['resultado_persistencia'] =
                    self::RESULTADOS_SUBSANACION[$resultado];

                $asignatura['calificacion_persistencia'] =
                    $this->validarTexto(
                        $asignatura['calificacion'] ?? null,
                        20,
                        'calificacion de la subsanacion '
                        . 'de la fila ' . ($indice + 1)
                    );

                $asignatura['observacion_persistencia'] =
                    $this->validarTexto(
                        $asignatura['observacion'] ?? null,
                        255,
                        'observacion de la subsanacion '
                        . 'de la fila ' . ($indice + 1)
                    );

                $asignatura['fecha_subsanacion'] =
                    $datosDocumentales['fecha_acta'] ?? null;

                $subsanaciones[] = $asignatura;

            } else {

                if (
                    $esSubsanacion
                    || $requiereOrigen
                    || ($fila['curso_desaprobado_id'] ?? null)
                        !== null
                ) {

                    throw new DomainException(
                        'El documento no admite vinculaciones '
                        . 'con cursos desaprobados de origen.'
                    );

                }

            }

            $preparadas[] = $asignatura;

        }

        if (
            $tipoDocumento === 'acta_subsanacion'
            && $subsanaciones === []
        ) {

            throw new DomainException(
                'El acta de subsanacion no contiene '
                . 'subsanaciones confirmadas.'
            );

        }

        if (
            $tipoDocumento === 'acta_historica'
            && count($cursosDesaprobados)
                !== count(
                    $datosAcademicos['cursos_desaprobados']
                    ?? []
                )
        ) {

            throw new DomainException(
                'La cantidad de cursos desaprobados '
                . 'no coincide con la confirmacion academica.'
            );

        }

        if (
            $tipoDocumento === 'acta_subsanacion'
            && count($subsanaciones)
                !== count(
                    $datosAcademicos['subsanaciones']
                    ?? []
                )
        ) {

            throw new DomainException(
                'La cantidad de subsanaciones no coincide '
                . 'con la confirmacion academica.'
            );

        }

        $datosAcademicos['asignaturas'] =
            $preparadas;

        $datosAcademicos['cursos_desaprobados'] =
            $cursosDesaprobados;

        $datosAcademicos['subsanaciones'] =
            $subsanaciones;

        return $datosAcademicos;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación del curso desaprobado de origen
    |--------------------------------------------------------------------------
    */

    private function validarCursoDesaprobadoOrigen(
        int $cursoId,
        array $asignatura,
        array $datosAcademicos,
        array $datosDocumentales
    ): array {

        $curso = CursoDesaprobado::query()
            ->whereKey($cursoId)
            ->lockForUpdate()
            ->first();

        if (!$curso || !$curso->activo) {

            throw new DomainException(
                'El curso desaprobado de origen '
                . 'no se encuentra disponible.'
            );

        }

        $asignaturaId =
            $this->validarIdentificador(
                $asignatura['asignatura_id'] ?? null,
                'asignatura'
            );

        $estudianteId =
            $this->validarIdentificador(
                $asignatura['estudiante_id'] ?? null,
                'estudiante'
            );

        if (
            (int) $curso->asignatura_id !== $asignaturaId
        ) {

            throw new DomainException(
                'La asignatura del curso desaprobado '
                . 'no coincide con la asignatura subsanada.'
            );

        }

        $asignaturaRegistrada = Asignatura::query()
            ->whereKey($asignaturaId)
            ->lockForUpdate()
            ->first();

        if (
            !$asignaturaRegistrada
            || !$asignaturaRegistrada->activo
        ) {

            throw new DomainException(
                'La asignatura relacionada con el curso '
                . 'desaprobado no se encuentra activa.'
            );

        }

        $relacion = ActaEstudiante::query()
            ->whereKey($curso->acta_estudiante_id)
            ->lockForUpdate()
            ->first();

        if (!$relacion || !$relacion->activo) {

            throw new DomainException(
                'La relacion academica del curso '
                . 'desaprobado se encuentra inactiva.'
            );

        }

        if (
            (int) $relacion->estudiante_id
            !== $estudianteId
        ) {

            throw new DomainException(
                'El curso desaprobado seleccionado '
                . 'pertenece a otro estudiante.'
            );

        }

        $estudiante = Estudiante::query()
            ->whereKey($estudianteId)
            ->lockForUpdate()
            ->first();

        if (!$estudiante || !$estudiante->activo) {

            throw new DomainException(
                'El estudiante relacionado con el curso '
                . 'desaprobado no se encuentra activo.'
            );

        }

        $actaOrigen = Acta::query()
            ->whereKey($relacion->acta_id)
            ->lockForUpdate()
            ->first();

        if (!$actaOrigen || !$actaOrigen->activo) {

            throw new DomainException(
                'El acta historica de origen '
                . 'no se encuentra disponible.'
            );

        }

        $tipoOrigen = TipoActa::query()
            ->whereKey($actaOrigen->tipo_acta_id)
            ->lockForUpdate()
            ->first();

        if (!$tipoOrigen || !$tipoOrigen->activo) {

            throw new DomainException(
                'El tipo del acta de origen '
                . 'no se encuentra disponible.'
            );

        }

        $this->validarTipoActaDocumental(
            'acta_historica',
            $tipoOrigen
        );

        $institucionId =
            $this->validarIdentificador(
                $datosAcademicos[
                    'institucion_educativa_id'
                ] ?? null,
                'institucion educativa'
            );

        $nivelId =
            $this->validarIdentificador(
                $datosAcademicos['nivel_id'] ?? null,
                'nivel educativo'
            );

        $gradoId =
            $this->validarIdentificador(
                $asignatura['grado_id'] ?? null,
                'grado academico'
            );

        if (
            (int) $actaOrigen->institucion_educativa_id
            !== $institucionId
        ) {

            throw new DomainException(
                'La institucion educativa del curso '
                . 'desaprobado no coincide con la '
                . 'institucion del acta de subsanacion.'
            );

        }

        if (
            (int) $actaOrigen->nivel_id !== $nivelId
        ) {

            throw new DomainException(
                'El nivel educativo del curso desaprobado '
                . 'no coincide con el nivel de la subsanacion.'
            );

        }

        if (
            (int) $actaOrigen->grado_id !== $gradoId
        ) {

            throw new DomainException(
                'El grado academico del curso desaprobado '
                . 'no coincide con el grado de la subsanacion.'
            );

        }

        $anioOrigen =
            $this->integridad->validarAnio(
                $actaOrigen->anio
            );

        $anioSubsanacion =
            $this->integridad->validarAnio(
                $datosDocumentales['anio'] ?? null
            );

        if ($anioSubsanacion < $anioOrigen) {

            throw new DomainException(
                'El anio de la subsanacion no puede '
                . 'ser anterior al anio del curso desaprobado.'
            );

        }

        $fechaOrigen = $actaOrigen->fecha_acta;

        $fechaSubsanacion =
            $datosDocumentales['fecha_acta'] ?? null;

        if (
            $fechaOrigen instanceof \DateTimeInterface
        ) {

            $fechaOrigen =
                $fechaOrigen->format('Y-m-d');

        }

        if (
            is_string($fechaOrigen)
            && $fechaOrigen !== ''
            && $fechaSubsanacion !== null
        ) {

            $fechaOrigen =
                $this->validarFecha(
                    $fechaOrigen,
                    'fecha del acta historica de origen'
                );

            if (
                $fechaOrigen !== null
                && $fechaSubsanacion < $fechaOrigen
            ) {

                throw new DomainException(
                    'La fecha de subsanacion no puede '
                    . 'ser anterior a la fecha del acta '
                    . 'historica de origen.'
                );

            }

        }

        return [

            'curso_desaprobado_id' =>
                (int) $curso->getKey(),

            'acta_estudiante_id' =>
                (int) $relacion->getKey(),

            'acta_origen_id' =>
                (int) $actaOrigen->getKey(),

            'numero_acta_origen' =>
                $actaOrigen->numero_acta,

            'estudiante_id' => $estudianteId,

            'asignatura_id' => $asignaturaId,

            'institucion_educativa_id' =>
                $institucionId,

            'nivel_id' => $nivelId,

            'grado_id' => $gradoId,

            'anio_origen' => $anioOrigen,

            'anio_subsanacion' => $anioSubsanacion,

            'fecha_acta_origen' => $fechaOrigen,

            'fecha_subsanacion' => $fechaSubsanacion,

            'vinculo_explicito' => true,

            'integridad_verificada' => true,

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento de actas
    |--------------------------------------------------------------------------
    */

    private function almacenarActa(
        Digitalizacion $digitalizacion,
        array $datosAcademicos,
        array $datosDocumentales,
        int $usuarioId
    ): array {

        $this->validarDuplicadoActa(
            $datosAcademicos,
            $datosDocumentales
        );

        $estudiantes =
            $datosAcademicos['estudiantes'] ?? [];

        if (
            !is_array($estudiantes)
            || count($estudiantes) === 0
            || count($estudiantes) > self::MAX_ESTUDIANTES
        ) {

            throw new DomainException(
                'El acta debe contener estudiantes confirmados.'
            );

        }

        $acta = Acta::query()->create([

            'tipo_acta_id' =>
                $datosAcademicos['tipo_acta_id'],

            'institucion_educativa_id' =>
                $datosAcademicos['institucion_educativa_id'],

            'nivel_id' =>
                $datosAcademicos['nivel_id'],

            'grado_id' =>
                $datosAcademicos['grado_id'],

            'ubicacion_id' =>
                $datosAcademicos['ubicacion_id'],

            'numero_acta' =>
                $datosDocumentales['numero_acta'],

            'anio' =>
                $datosDocumentales['anio'],

            'fecha_acta' =>
                $datosDocumentales['fecha_acta'],

            'seccion' =>
                $datosDocumentales['seccion'],

            'observaciones' =>
                $datosDocumentales['observaciones'],

            'activo' => true,

            'created_by' => $usuarioId,

            'updated_by' => $usuarioId,

        ]);

        $relaciones = [];

        foreach ($estudiantes as $estudiante) {

            if (!is_array($estudiante)) {

                throw new DomainException(
                    'Existe un estudiante confirmado incorrecto.'
                );

            }

            $estudianteId =
                $this->validarIdentificador(
                    $estudiante['estudiante_id'] ?? null,
                    'estudiante del acta'
                );

            if (isset($relaciones[$estudianteId])) {

                throw new DomainException(
                    'El estudiante se encuentra duplicado '
                    . 'en el acta confirmada.'
                );

            }

            $relacion = ActaEstudiante::query()->create([

                'acta_id' => $acta->getKey(),

                'estudiante_id' => $estudianteId,

                'activo' => true,

                'created_by' => $usuarioId,

                'updated_by' => $usuarioId,

            ]);

            $relaciones[$estudianteId] =
                (int) $relacion->getKey();

        }

        /*
        |--------------------------------------------------------------------------
        | Registro de cursos desaprobados
        |--------------------------------------------------------------------------
        */

        $cursosRegistrados = [];

        if (
            $digitalizacion->tipo_documento
            === 'acta_historica'
        ) {

            $cursosRegistrados =
                $this->almacenarCursosDesaprobados(
                    $datosAcademicos[
                        'cursos_desaprobados'
                    ] ?? [],
                    $relaciones,
                    $usuarioId
                );

        }

        /*
        |--------------------------------------------------------------------------
        | Registro de subsanaciones
        |--------------------------------------------------------------------------
        */

        $subsanacionesRegistradas = [];

        if (
            $digitalizacion->tipo_documento
            === 'acta_subsanacion'
        ) {

            $subsanacionesRegistradas =
                $this->almacenarSubsanaciones(
                    $acta,
                    $datosAcademicos[
                        'subsanaciones'
                    ] ?? [],
                    $relaciones,
                    $usuarioId
                );

        }

        $digitalizacion->acta_id =
            $acta->getKey();

        return [

            'acta_id' =>
                (int) $acta->getKey(),

            'certificado_id' => null,

            'total_estudiantes' =>
                count($estudiantes),

            'total_periodos' => 0,

            'total_asignaturas' =>
                count(
                    $datosAcademicos['asignaturas']
                    ?? []
                ),

            'total_cursos_desaprobados' =>
                count($cursosRegistrados),

            'total_subsanaciones' =>
                count($subsanacionesRegistradas),

            'cursos_desaprobados_ids' =>
                array_column(
                    $cursosRegistrados,
                    'curso_desaprobado_id'
                ),

            'subsanaciones_ids' =>
                array_column(
                    $subsanacionesRegistradas,
                    'subsanacion_id'
                ),

            'cursos_desaprobados_registrados' =>
                $cursosRegistrados,

            'subsanaciones_registradas' =>
                $subsanacionesRegistradas,

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento de cursos desaprobados
    |--------------------------------------------------------------------------
    */

    private function almacenarCursosDesaprobados(
        array $cursos,
        array $relaciones,
        int $usuarioId
    ): array {

        $registrados = [];

        $combinaciones = [];

        foreach ($cursos as $curso) {

            if (
                !is_array($curso)
                || ($curso['confirmado'] ?? false) !== true
                || ($curso['es_curso_desaprobado'] ?? false)
                    !== true
                || ($curso['resultado'] ?? null)
                    !== 'desaprobado'
            ) {

                throw new DomainException(
                    'Existe un curso desaprobado '
                    . 'sin confirmacion expresa.'
                );

            }

            $estudianteId =
                $this->validarIdentificador(
                    $curso['estudiante_id'] ?? null,
                    'estudiante del curso desaprobado'
                );

            $asignaturaId =
                $this->validarIdentificador(
                    $curso['asignatura_id'] ?? null,
                    'asignatura del curso desaprobado'
                );

            if (!isset($relaciones[$estudianteId])) {

                throw new DomainException(
                    'El estudiante del curso desaprobado '
                    . 'no pertenece al acta almacenada.'
                );

            }

            $relacionId =
                $relaciones[$estudianteId];

            $clave =
                $relacionId . ':' . $asignaturaId;

            if (isset($combinaciones[$clave])) {

                throw new DomainException(
                    'Existe un curso desaprobado duplicado '
                    . 'para el mismo estudiante y asignatura.'
                );

            }

            $combinaciones[$clave] = true;

            $existente = CursoDesaprobado::query()
                ->where(
                    'acta_estudiante_id',
                    $relacionId
                )
                ->where(
                    'asignatura_id',
                    $asignaturaId
                )
                ->lockForUpdate()
                ->first(['id']);

            if ($existente) {

                throw new DomainException(
                    'El curso desaprobado ya se encuentra '
                    . 'registrado para el estudiante del acta.'
                );

            }

            $registro =
                CursoDesaprobado::query()->create([

                    'acta_estudiante_id' =>
                        $relacionId,

                    'asignatura_id' =>
                        $asignaturaId,

                    'observacion' =>
                        $curso[
                            'observacion_persistencia'
                        ] ?? null,

                    'activo' => true,

                    'created_by' => $usuarioId,

                    'updated_by' => $usuarioId,

                ]);

            $registrados[] = [

                'indice' => $curso['indice'],

                'curso_desaprobado_id' =>
                    (int) $registro->getKey(),

                'acta_estudiante_id' =>
                    $relacionId,

                'estudiante_id' =>
                    $estudianteId,

                'asignatura_id' =>
                    $asignaturaId,

                'calificacion' =>
                    $curso['calificacion'] ?? null,

                'resultado' => 'desaprobado',

                'observacion' =>
                    $curso['observacion'] ?? null,

                'persistido' => true,

            ];

        }

        return $registrados;

    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento de subsanaciones
    |--------------------------------------------------------------------------
    */

    private function almacenarSubsanaciones(
        Acta $acta,
        array $subsanaciones,
        array $relaciones,
        int $usuarioId
    ): array {

        if ($subsanaciones === []) {

            throw new DomainException(
                'No existen subsanaciones confirmadas '
                . 'para el acta.'
            );

        }

        $registradas = [];

        $cursosUtilizados = [];

        foreach ($subsanaciones as $subsanacion) {

            if (
                !is_array($subsanacion)
                || ($subsanacion['confirmado'] ?? false)
                    !== true
                || ($subsanacion['es_subsanacion'] ?? false)
                    !== true
            ) {

                throw new DomainException(
                    'Existe una subsanacion '
                    . 'sin confirmacion expresa.'
                );

            }

            $cursoId =
                $this->validarIdentificador(
                    $subsanacion[
                        'curso_desaprobado_id'
                    ] ?? null,
                    'curso desaprobado de origen'
                );

            $estudianteId =
                $this->validarIdentificador(
                    $subsanacion['estudiante_id'] ?? null,
                    'estudiante de la subsanacion'
                );

            $asignaturaId =
                $this->validarIdentificador(
                    $subsanacion['asignatura_id'] ?? null,
                    'asignatura subsanada'
                );

            if (!isset($relaciones[$estudianteId])) {

                throw new DomainException(
                    'El estudiante de la subsanacion '
                    . 'no pertenece al acta almacenada.'
                );

            }

            if (isset($cursosUtilizados[$cursoId])) {

                throw new DomainException(
                    'El curso desaprobado de origen '
                    . 'se encuentra duplicado.'
                );

            }

            $cursosUtilizados[$cursoId] = true;

            $origen =
                $subsanacion['origen_subsanacion']
                ?? null;

            if (
                !is_array($origen)
                || ($origen['integridad_verificada'] ?? false)
                    !== true
                || ($origen['vinculo_explicito'] ?? false)
                    !== true
                || ($origen['curso_desaprobado_id'] ?? null)
                    !== $cursoId
                || ($origen['estudiante_id'] ?? null)
                    !== $estudianteId
                || ($origen['asignatura_id'] ?? null)
                    !== $asignaturaId
            ) {

                throw new DomainException(
                    'No se ha verificado correctamente '
                    . 'el origen de la subsanacion.'
                );

            }

            $resultado =
                $subsanacion['resultado_persistencia']
                ?? null;

            if (
                !in_array(
                    $resultado,
                    array_values(
                        self::RESULTADOS_SUBSANACION
                    ),
                    true
                )
            ) {

                throw new DomainException(
                    'El resultado de la subsanacion '
                    . 'no es valido.'
                );

            }

            $existente = Subsanacion::query()
                ->where(
                    'curso_desaprobado_id',
                    $cursoId
                )
                ->where(
                    'acta_subsanacion_id',
                    $acta->getKey()
                )
                ->lockForUpdate()
                ->first(['id']);

            if ($existente) {

                throw new DomainException(
                    'La subsanacion ya se encuentra '
                    . 'registrada para el curso y el acta.'
                );

            }

            $registro =
                Subsanacion::query()->create([

                    'curso_desaprobado_id' =>
                        $cursoId,

                    'acta_subsanacion_id' =>
                        $acta->getKey(),

                    'fecha_subsanacion' =>
                        $subsanacion[
                            'fecha_subsanacion'
                        ] ?? null,

                    'resultado' =>
                        $resultado,

                    'calificacion' =>
                        $subsanacion[
                            'calificacion_persistencia'
                        ] ?? null,

                    'observacion' =>
                        $subsanacion[
                            'observacion_persistencia'
                        ] ?? null,

                    'activo' => true,

                    'created_by' => $usuarioId,

                    'updated_by' => $usuarioId,

                ]);

            $registradas[] = [

                'indice' =>
                    $subsanacion['indice'],

                'subsanacion_id' =>
                    (int) $registro->getKey(),

                'curso_desaprobado_id' =>
                    $cursoId,

                'acta_subsanacion_id' =>
                    (int) $acta->getKey(),

                'acta_estudiante_subsanacion_id' =>
                    $relaciones[$estudianteId],

                'acta_origen_id' =>
                    $origen['acta_origen_id'],

                'estudiante_id' =>
                    $estudianteId,

                'asignatura_id' =>
                    $asignaturaId,

                'fecha_subsanacion' =>
                    $subsanacion[
                        'fecha_subsanacion'
                    ] ?? null,

                'resultado' =>
                    $resultado,

                'calificacion' =>
                    $subsanacion[
                        'calificacion_persistencia'
                    ] ?? null,

                'observacion' =>
                    $subsanacion[
                        'observacion_persistencia'
                    ] ?? null,

                'origen_subsanacion' =>
                    $origen,

                'persistido' => true,

            ];

        }

        return $registradas;

    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento de certificados históricos
    |--------------------------------------------------------------------------
    */

    private function almacenarCertificado(
        Digitalizacion $digitalizacion,
        array $datosAcademicos,
        array $datosDocumentales,
        int $usuarioId
    ): array {

        $this->validarDuplicadoCertificado(
            $datosAcademicos,
            $datosDocumentales
        );

        $periodos =
            $datosAcademicos['periodos_academicos'] ?? [];

        if (
            !is_array($periodos)
            || count($periodos) === 0
            || count($periodos) > self::MAX_PERIODOS
        ) {

            throw new DomainException(
                'El certificado debe contener periodos academicos.'
            );

        }

        $certificado = Certificado::query()->create([

            'estudiante_id' =>
                $datosAcademicos['estudiante_id'],

            'institucion_educativa_id' =>
                $datosAcademicos['institucion_educativa_id'],

            'nivel_id' =>
                $datosAcademicos['nivel_id'],

            'ubicacion_id' =>
                $datosAcademicos['ubicacion_id'],

            'digitalizacion_id' =>
                $digitalizacion->getKey(),

            'numero_serie' =>
                $datosDocumentales['numero_serie'],

            'fecha_emision' =>
                $datosDocumentales['fecha_emision'],

            'observaciones' =>
                $datosDocumentales['observaciones'],

            'activo' => true,

            'created_by' => $usuarioId,

            'updated_by' => $usuarioId,

        ]);

        foreach ($periodos as $periodo) {

            CertificadoPeriodo::query()->create([

                'certificado_id' =>
                    $certificado->getKey(),

                'grado_id' =>
                    $periodo['grado_id'],

                'anio' =>
                    $periodo['anio'],

                'observaciones' => null,

                'activo' => true,

                'created_by' => $usuarioId,

                'updated_by' => $usuarioId,

            ]);

        }

        return [

            'acta_id' => null,

            'certificado_id' =>
                (int) $certificado->getKey(),

            'total_estudiantes' => 1,

            'total_periodos' =>
                count($periodos),

            'total_asignaturas' =>
                count(
                    $datosAcademicos['asignaturas']
                    ?? []
                ),

            'total_cursos_desaprobados' => 0,

            'total_subsanaciones' => 0,

            'cursos_desaprobados_ids' => [],

            'subsanaciones_ids' => [],

            'cursos_desaprobados_registrados' => [],

            'subsanaciones_registradas' => [],

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Detección conservadora de posibles actas duplicadas
    |--------------------------------------------------------------------------
    */

    private function validarDuplicadoActa(
        array $datosAcademicos,
        array $datosDocumentales
    ): void {

        $consulta = Acta::query()
            ->where(
                'tipo_acta_id',
                $datosAcademicos['tipo_acta_id']
            )
            ->where(
                'institucion_educativa_id',
                $datosAcademicos['institucion_educativa_id']
            )
            ->where(
                'nivel_id',
                $datosAcademicos['nivel_id']
            )
            ->where(
                'grado_id',
                $datosAcademicos['grado_id']
            )
            ->where(
                'anio',
                $datosDocumentales['anio']
            );

        $numeroActa =
            $datosDocumentales['numero_acta'];

        if ($numeroActa === null) {

            $consulta->whereNull('numero_acta');

        } else {

            $consulta->where(
                'numero_acta',
                $numeroActa
            );

        }

        $seccion = $datosDocumentales['seccion'];

        if ($seccion === null) {

            $consulta->whereNull('seccion');

        } else {

            $consulta->where(
                'seccion',
                $seccion
            );

        }

        $existente = $consulta
            ->orderBy('id')
            ->lockForUpdate()
            ->first(['id']);

        if ($existente) {

            throw new DomainException(
                'Se encontro un acta posiblemente duplicada. '
                . 'Registro existente ID: '
                . $existente->getKey()
                . '. Revise el archivo academico antes de continuar.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Detección conservadora de certificados duplicados
    |--------------------------------------------------------------------------
    */

    private function validarDuplicadoCertificado(
        array $datosAcademicos,
        array $datosDocumentales
    ): void {

        $consulta = Certificado::query()
            ->where(
                'estudiante_id',
                $datosAcademicos['estudiante_id']
            )
            ->where(
                'institucion_educativa_id',
                $datosAcademicos['institucion_educativa_id']
            )
            ->where(
                'nivel_id',
                $datosAcademicos['nivel_id']
            );

        $numeroSerie =
            $datosDocumentales['numero_serie'];

        if ($numeroSerie !== null) {

            $consulta->where(
                'numero_serie',
                $numeroSerie
            );

        } else {

            $consulta->whereNull('numero_serie');

            $fechaEmision =
                $datosDocumentales['fecha_emision'];

            if ($fechaEmision !== null) {

                $consulta->where(
                    'fecha_emision',
                    $fechaEmision
                );

            } else {

                $consulta->whereNull('fecha_emision');

            }

        }

        $existente = $consulta
            ->orderBy('id')
            ->lockForUpdate()
            ->first(['id']);

        if ($existente) {

            throw new DomainException(
                'Se encontro un certificado posiblemente duplicado. '
                . 'Registro existente ID: '
                . $existente->getKey()
                . '. Revise el archivo academico antes de continuar.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Conservación de la trazabilidad OCR
    |--------------------------------------------------------------------------
    */

    private function guardarTrazabilidad(
        Digitalizacion $digitalizacion,
        array $trazabilidad,
        int $usuarioId
    ): void {

        $datos = $digitalizacion->datos_extraidos;

        if (!is_array($datos)) {

            throw new DomainException(
                'No se pueden conservar los datos originales del OCR.'
            );

        }

        if (array_key_exists(
            'persistencia_academica',
            $datos
        )) {

            throw new DomainException(
                'Ya existe una trazabilidad de almacenamiento.'
            );

        }

        if (array_key_exists(
            'cierre_documental',
            $datos
        )) {

            throw new DomainException(
                'El documento contiene un cierre definitivo.'
            );

        }

        $datos['persistencia_academica'] =
            $trazabilidad;

        $digitalizacion->datos_extraidos = $datos;

        $digitalizacion->updated_by = $usuarioId;

        if (!$digitalizacion->save()) {

            throw new DomainException(
                'No fue posible guardar la trazabilidad documental.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de identificadores
    |--------------------------------------------------------------------------
    */

    private function validarIdentificador(
        mixed $valor,
        string $campo
    ): int {

        if (!is_int($valor) && !is_string($valor)) {

            throw new DomainException(
                'El identificador de ' . $campo . ' no es valido.'
            );

        }

        $identificador = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($identificador === false) {

            throw new DomainException(
                'El identificador de ' . $campo . ' no es valido.'
            );

        }

        return (int) $identificador;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de textos documentales
    |--------------------------------------------------------------------------
    */

    private function validarTexto(
        mixed $valor,
        int $longitudMaxima,
        string $campo
    ): ?string {

        if ($valor === null) {

            return null;

        }

        if (!is_string($valor) && !is_int($valor)) {

            throw new DomainException(
                'El campo ' . $campo . ' no contiene un texto valido.'
            );

        }

        $texto = trim((string) $valor);

        if ($texto === '') {

            return null;

        }

        if (!mb_check_encoding($texto, 'UTF-8')) {

            throw new DomainException(
                'El campo ' . $campo
                . ' contiene caracteres invalidos.'
            );

        }

        if (mb_strlen($texto, 'UTF-8') > $longitudMaxima) {

            throw new DomainException(
                'El campo ' . $campo
                . ' supera la longitud maxima de '
                . $longitudMaxima
                . ' caracteres. No se recortara '
                . 'automaticamente la informacion.'
            );

        }

        return $texto;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación estricta de fechas
    |--------------------------------------------------------------------------
    */

    private function validarFecha(
        mixed $valor,
        string $campo
    ): ?string {

        if ($valor === null) {

            return null;

        }

        if (!is_string($valor)) {

            throw new DomainException(
                'El campo ' . $campo . ' no contiene una fecha valida.'
            );

        }

        $fecha = trim($valor);

        if ($fecha === '') {

            return null;

        }

        if (!preg_match(
            '/^\d{4}-\d{2}-\d{2}$/D',
            $fecha
        )) {

            throw new DomainException(
                'El campo ' . $campo
                . ' debe utilizar el formato AAAA-MM-DD.'
            );

        }

        $partes = explode('-', $fecha);

        $anio = (int) $partes[0];

        $mes = (int) $partes[1];

        $dia = (int) $partes[2];

        if (!checkdate($mes, $dia, $anio)) {

            throw new DomainException(
                'El campo ' . $campo
                . ' contiene una fecha inexistente.'
            );

        }

        if (
            $anio < self::ANIO_MINIMO
            || $fecha > now()->toDateString()
        ) {

            throw new DomainException(
                'El campo ' . $campo
                . ' se encuentra fuera del rango permitido.'
            );

        }

        return $fecha;

    }

}