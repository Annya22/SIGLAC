<?php

namespace App\Services\Ocr;

use App\Models\Asignatura;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\Nivel;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OcrCoincidenciasService
{
    public const EXACTA = 'exacta';

    public const PROBABLE = 'probable';

    public const AMBIGUA = 'ambigua';

    public const SIN_COINCIDENCIA = 'sin_coincidencia';

    private const MAX_CANDIDATOS = 20;

    private const MAX_ASIGNATURAS = 3000;

    /*
    |--------------------------------------------------------------------------
    | Coincidencias de instituciones educativas
    |--------------------------------------------------------------------------
    */

    public function buscarInstitucion(
        ?string $codigoModular,
        ?string $nombre
    ): array {
        $codigo = trim((string) $codigoModular);

        $nombreNormalizado = $this->normalizar($nombre);

        if ($codigo !== '') {

            if (!preg_match('/^[0-9]{7}$/', $codigo)) {
                return $this->resultado(
                    self::SIN_COINCIDENCIA,
                    collect(),
                    'El codigo modular no tiene siete digitos.'
                );
            }

            $instituciones = InstitucionEducativa::query()
                ->where('codigo_modular', $codigo)
                ->orderBy('id')
                ->get();

            if ($instituciones->isNotEmpty()) {

                $compatible = $instituciones->count() === 1
                    && (
                        $nombreNormalizado === ''
                        || $this->normalizar(
                            $instituciones->first()->nombre
                        ) === $nombreNormalizado
                    );

                return $this->clasificar(
                    $instituciones,
                    $compatible,
                    'Coincidencia por codigo modular.'
                );
            }
        }

        if ($nombreNormalizado === '') {
            return $this->resultado(
                self::SIN_COINCIDENCIA,
                collect(),
                'No existe informacion suficiente de la institucion.'
            );
        }

        $instituciones = InstitucionEducativa::query()
            ->orderBy('id')
            ->cursor()
            ->filter(
                fn ($institucion) =>
                    $this->normalizar($institucion->nombre)
                    === $nombreNormalizado
            )
            ->take(self::MAX_CANDIDATOS + 1)
            ->collect();

        return $this->clasificar(
            $instituciones,
            false,
            'Coincidencia por nombre de institucion. Requiere confirmacion.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Coincidencias de niveles educativos
    |--------------------------------------------------------------------------
    */

    public function buscarNivel(
        ?string $nombre,
        ?int $institucionId = null
    ): array {
        $nombreNormalizado = $this->normalizar($nombre);

        if ($nombreNormalizado === '') {
            return $this->resultado(
                self::SIN_COINCIDENCIA,
                collect(),
                'No se ha identificado el nivel educativo.'
            );
        }

        $consulta = Nivel::query();

        if ($institucionId !== null) {

            $consulta->whereHas(
                'institucionNiveles',
                function ($query) use ($institucionId) {

                    $query
                        ->where(
                            'institucion_educativa_id',
                            $institucionId
                        )
                        ->where('activo', true)
                        ->whereHas(
                            'institucionEducativa',
                            fn ($institucion) =>
                                $institucion->where('activo', true)
                        );
                }
            );
        }

        $niveles = $consulta
            ->orderBy('id')
            ->get()
            ->filter(
                fn ($nivel) =>
                    $this->normalizar($nivel->nombre)
                    === $nombreNormalizado
            )
            ->values();

        return $this->clasificar(
            $niveles,
            $institucionId !== null,
            'Coincidencia por nivel educativo.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Coincidencias de grados academicos
    |--------------------------------------------------------------------------
    */

    public function buscarGrado(
        string|int|null $grado,
        ?int $nivelId
    ): array {
        if ($nivelId === null) {
            return $this->resultado(
                self::SIN_COINCIDENCIA,
                collect(),
                'Debe identificarse primero el nivel educativo.'
            );
        }

        $valor = $this->normalizar((string) $grado);

        if ($valor === '') {
            return $this->resultado(
                self::SIN_COINCIDENCIA,
                collect(),
                'No se ha identificado el grado academico.'
            );
        }

        $orden = $this->obtenerOrdenGrado($valor);

        $grados = Grado::query()
            ->where('nivel_id', $nivelId)
            ->whereHas(
                'nivel',
                fn ($nivel) => $nivel->where('activo', true)
            )
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->filter(
                function ($registro) use ($valor, $orden) {

                    if (
                        $this->normalizar($registro->nombre)
                        === $valor
                    ) {
                        return true;
                    }

                    return $orden !== null
                        && (int) $registro->orden === $orden;
                }
            )
            ->values();

        return $this->clasificar(
            $grados,
            true,
            'Coincidencia de grado dentro del nivel educativo.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Coincidencias de estudiantes
    |--------------------------------------------------------------------------
    */

    public function buscarEstudiante(
        array $datos
    ): array {
        $dni = trim((string) ($datos['dni'] ?? ''));

        $paterno = $this->normalizar(
            $datos['apellido_paterno'] ?? null
        );

        $materno = $this->normalizar(
            $datos['apellido_materno'] ?? null
        );

        $nombres = $this->normalizar(
            $datos['nombres'] ?? null
        );

        $nombreCompleto = $this->normalizar(
            $datos['nombre_completo'] ?? null
        );

        /*
        | Busqueda prioritaria por DNI.
        */

        if ($dni !== '') {

            if (!preg_match('/^[0-9]{8}$/', $dni)) {
                return $this->resultado(
                    self::SIN_COINCIDENCIA,
                    collect(),
                    'El DNI no tiene ocho digitos.'
                );
            }

            $estudiantes = Estudiante::query()
                ->where('tipo_documento', 'DNI')
                ->where('numero_documento', $dni)
                ->orderBy('id')
                ->get();

            if ($estudiantes->isNotEmpty()) {

                $compatible = $estudiantes->count() === 1
                    && $this->identidadCompatible(
                        $estudiantes->first(),
                        $paterno,
                        $materno,
                        $nombres,
                        $nombreCompleto
                    );

                return $this->clasificar(
                    $estudiantes,
                    $compatible,
                    'Coincidencia por DNI.'
                );
            }
        }

        /*
        | Busqueda alternativa por identidad nominal.
        |
        | Nunca genera una vinculacion automatica.
        */

        if (
            ($paterno === '' || $nombres === '')
            && $nombreCompleto === ''
        ) {
            return $this->resultado(
                self::SIN_COINCIDENCIA,
                collect(),
                'No existe informacion suficiente del estudiante.'
            );
        }

        $estudiantes = Estudiante::query()
            ->orderBy('id')
            ->cursor()
            ->filter(
                function ($estudiante) use (
                    $paterno,
                    $materno,
                    $nombres,
                    $nombreCompleto
                ) {
                    return $this->identidadCompatible(
                        $estudiante,
                        $paterno,
                        $materno,
                        $nombres,
                        $nombreCompleto
                    );
                }
            )
            ->take(self::MAX_CANDIDATOS + 1)
            ->collect();

        return $this->clasificar(
            $estudiantes,
            false,
            'Coincidencia nominal. Verifique la identidad del estudiante.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Coincidencia individual de asignatura
    |--------------------------------------------------------------------------
    |
    | La coincidencia constituye exclusivamente una propuesta.
    | No registra asignaturas ni establece vinculos academicos.
    |
    */

    public function buscarAsignatura(
        ?string $nombre
    ): array {
        $resultados = $this->buscarAsignaturas([
            $nombre,
        ]);

        return $resultados[0];
    }

    /*
    |--------------------------------------------------------------------------
    | Coincidencias agrupadas de asignaturas
    |--------------------------------------------------------------------------
    |
    | Recibe un arreglo de nombres revisados y devuelve
    | un resultado de coincidencia por cada indice recibido.
    |
    | El catalogo se recorre una sola vez, evitando consultas
    | repetidas por cada asignatura de la revision documental.
    |
    | Las coincidencias exactas requieren un unico registro
    | activo con nombre compatible.
    |
    | Las diferencias de acentuacion o puntuacion pueden
    | producir coincidencias probables, pero nunca una
    | seleccion automatica.
    |
    | La existencia de varios candidatos compatibles
    | requiere seleccion y confirmacion humana.
    |
    */

    public function buscarAsignaturas(
        array $nombres
    ): array {
        if (count($nombres) > self::MAX_ASIGNATURAS) {

            throw new DomainException(
                'La consulta supera el limite de asignaturas permitido.'
            );

        }

        if ($nombres === []) {

            return [];

        }

        $solicitudes = [];

        $clavesSolicitadas = [];

        $grupos = [];

        $resultados = [];

        /*
        |--------------------------------------------------------------------------
        | Preparar nombres revisados
        |--------------------------------------------------------------------------
        */

        foreach ($nombres as $indice => $nombre) {

            if ($nombre !== null && !is_string($nombre)) {

                throw new DomainException(
                    'Se encontro un nombre de asignatura incorrecto.'
                );

            }

            if (
                is_string($nombre)
                && mb_strlen($nombre) > 255
            ) {

                throw new DomainException(
                    'El nombre de una asignatura supera el limite permitido.'
                );

            }

            $nombreEstricto = $this
                ->normalizarNombreAsignatura($nombre);

            $nombreNormalizado = $this
                ->normalizar($nombre);

            $solicitudes[$indice] = [
                'nombre_estricto' =>
                    $nombreEstricto,

                'nombre_normalizado' =>
                    $nombreNormalizado,
            ];

            if ($nombreNormalizado !== '') {

                $clavesSolicitadas[
                    $nombreNormalizado
                ] = true;

            }
        }

        /*
        |--------------------------------------------------------------------------
        | Consultar catalogo de asignaturas
        |--------------------------------------------------------------------------
        |
        | Se incluyen registros activos e inactivos para
        | identificar posibles duplicidades y advertir sobre
        | coincidencias que no pueden seleccionarse.
        |
        | Se conserva como maximo un candidato adicional
        | al limite visible para detectar truncamiento.
        |
        */

        if ($clavesSolicitadas !== []) {

            $asignaturas = Asignatura::query()
                ->select([
                    'id',
                    'nombre',
                    'activo',
                ])
                ->orderBy('id')
                ->cursor();

            foreach ($asignaturas as $asignatura) {

                $clave = $this->normalizar(
                    $asignatura->nombre
                );

                if (
                    $clave === ''
                    || !isset($clavesSolicitadas[$clave])
                ) {

                    continue;

                }

                if (!isset($grupos[$clave])) {

                    $grupos[$clave] = [];

                }

                if (
                    count($grupos[$clave])
                    >= self::MAX_CANDIDATOS + 1
                ) {

                    continue;

                }

                $grupos[$clave][] = $asignatura;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Clasificar coincidencias
        |--------------------------------------------------------------------------
        */

        $cache = [];

        foreach ($solicitudes as $indice => $solicitud) {

            $nombreEstricto =
                $solicitud['nombre_estricto'];

            $nombreNormalizado =
                $solicitud['nombre_normalizado'];

            if ($nombreNormalizado === '') {

                $resultados[$indice] =
                    $this->resultado(
                        self::SIN_COINCIDENCIA,
                        collect(),
                        'No se ha identificado el nombre de la asignatura.'
                    );

                continue;

            }

            $claveCache = hash(
                'sha256',
                $nombreEstricto
            );

            if (array_key_exists($claveCache, $cache)) {

                $resultados[$indice] =
                    $cache[$claveCache];

                continue;

            }

            $candidatos = collect(
                $grupos[$nombreNormalizado] ?? []
            );

            if ($candidatos->isEmpty()) {

                $resultado = $this->resultado(
                    self::SIN_COINCIDENCIA,
                    $candidatos,
                    'No se encontraron asignaturas compatibles.'
                );

            } elseif ($candidatos->count() > 1) {

                $resultado = $this->resultado(
                    self::AMBIGUA,
                    $candidatos,
                    'Existen varias asignaturas compatibles. '
                    . 'Se requiere seleccion manual.'
                );

            } else {

                $candidato = $candidatos->first();

                $nombreRegistrado = $this
                    ->normalizarNombreAsignatura(
                        $candidato->nombre
                    );

                $coincidenciaExacta =
                    $nombreRegistrado !== ''
                    && $nombreRegistrado === $nombreEstricto;

                $mensaje = $coincidenciaExacta

                    ? 'Coincidencia por nombre de asignatura.'

                    : 'Coincidencia por nombre normalizado. '
                        . 'Verifique la asignatura correspondiente.';

                $resultado = $this->clasificar(
                    $candidatos,
                    $coincidenciaExacta,
                    $mensaje
                );

            }

            $cache[$claveCache] = $resultado;

            $resultados[$indice] = $resultado;

        }

        return $resultados;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizacion estricta del nombre de asignatura
    |--------------------------------------------------------------------------
    |
    | Conserva los caracteres, acentos y signos originales.
    | Solo normaliza mayusculas, minusculas y espacios.
    |
    | Se utiliza para distinguir coincidencias exactas
    | de coincidencias que requieren confirmacion adicional.
    |
    */

    private function normalizarNombreAsignatura(
        ?string $nombre
    ): string {
        $nombre = trim((string) $nombre);

        if ($nombre === '') {

            return '';

        }

        $nombre = preg_replace(
            '/\s+/u',
            ' ',
            $nombre
        ) ?? '';

        return Str::lower(
            trim($nombre)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar compatibilidad de identidad
    |--------------------------------------------------------------------------
    */

    private function identidadCompatible(
        Estudiante $estudiante,
        string $paterno,
        string $materno,
        string $nombres,
        string $nombreCompleto
    ): bool {
        $campos = [
            [
                $paterno,
                $this->normalizar(
                    $estudiante->apellido_paterno
                ),
            ],
            [
                $materno,
                $this->normalizar(
                    $estudiante->apellido_materno
                ),
            ],
            [
                $nombres,
                $this->normalizar(
                    $estudiante->nombres
                ),
            ],
        ];

        foreach ($campos as [$revisado, $registrado]) {

            if (
                $revisado !== ''
                && $revisado !== $registrado
            ) {
                return false;
            }
        }

        if ($nombreCompleto !== '') {

            $apellidosPrimero = $this->normalizar(
                implode(' ', [
                    $estudiante->apellido_paterno,
                    $estudiante->apellido_materno,
                    $estudiante->nombres,
                ])
            );

            $nombresPrimero = $this->normalizar(
                implode(' ', [
                    $estudiante->nombres,
                    $estudiante->apellido_paterno,
                    $estudiante->apellido_materno,
                ])
            );

            if (!in_array(
                $nombreCompleto,
                [$apellidosPrimero, $nombresPrimero],
                true
            )) {
                return false;
            }
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizacion de texto
    |--------------------------------------------------------------------------
    */

    public function normalizar(
        ?string $valor
    ): string {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return '';
        }

        $valor = Str::ascii($valor);

        $valor = Str::upper($valor);

        $valor = preg_replace(
            '/[^A-Z0-9]+/',
            ' ',
            $valor
        ) ?? '';

        return trim(
            preg_replace('/\s+/', ' ', $valor) ?? ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Interpretar orden del grado
    |--------------------------------------------------------------------------
    */

    private function obtenerOrdenGrado(
        string $valor
    ): ?int {
        $equivalencias = [
            1 => [
                '1', '1RO', '1ER', '1 O',
                '1 RO', 'PRIMERO', 'PRIMER',
            ],
            2 => [
                '2', '2DO', '2 O',
                '2 DO', 'SEGUNDO',
            ],
            3 => [
                '3', '3RO', '3ER', '3 O',
                '3 RO', 'TERCERO', 'TERCER',
            ],
            4 => [
                '4', '4TO', '4 O',
                '4 TO', 'CUARTO',
            ],
            5 => [
                '5', '5TO', '5 O',
                '5 TO', 'QUINTO',
            ],
            6 => [
                '6', '6TO', '6 O',
                '6 TO', 'SEXTO',
            ],
        ];

        $valor = preg_replace(
            '/\s+GRADO$/',
            '',
            $valor
        ) ?? $valor;

        foreach ($equivalencias as $orden => $opciones) {

            if (in_array($valor, $opciones, true)) {
                return $orden;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Clasificar coincidencias
    |--------------------------------------------------------------------------
    */

    private function clasificar(
        Collection $registros,
        bool $permiteExacta,
        string $mensaje
    ): array {
        if ($registros->isEmpty()) {
            return $this->resultado(
                self::SIN_COINCIDENCIA,
                $registros,
                'No se encontraron registros compatibles.'
            );
        }

        if ($registros->count() > 1) {
            return $this->resultado(
                self::AMBIGUA,
                $registros,
                'Existen varios registros posibles. '
                . 'Se requiere seleccion manual.'
            );
        }

        $registro = $registros->first();

        if (!$registro->activo) {
            return $this->resultado(
                self::PROBABLE,
                $registros,
                'El registro encontrado se encuentra inactivo.'
            );
        }

        if ($permiteExacta) {
            return $this->resultado(
                self::EXACTA,
                $registros,
                $mensaje
            );
        }

        return $this->resultado(
            self::PROBABLE,
            $registros,
            $mensaje
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Estructura uniforme de resultados
    |--------------------------------------------------------------------------
    */

    private function resultado(
        string $estado,
        Collection $registros,
        string $mensaje
    ): array {
        $total = $registros->count();

        $candidatos = $registros
            ->take(self::MAX_CANDIDATOS)
            ->map(
                fn (Model $registro) =>
                    $this->serializarCandidato($registro)
            )
            ->values()
            ->all();

        $seleccionadoId = null;

        if (
            $estado === self::EXACTA
            && $total === 1
            && $registros->first()->activo
        ) {
            $seleccionadoId = (int) $registros
                ->first()
                ->getKey();
        }

        return [
            'estado' => $estado,

            'seleccionado_id' => $seleccionadoId,

            'requiere_confirmacion' =>
                $estado !== self::EXACTA,

            'cantidad_candidatos' => count($candidatos),

            'candidatos_truncados' =>
                $total > self::MAX_CANDIDATOS,

            'candidatos' => $candidatos,

            'mensaje' => $mensaje,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Serializar candidatos
    |--------------------------------------------------------------------------
    */

    private function serializarCandidato(
        Model $registro
    ): array {
        $datos = [
            'id' => (int) $registro->getKey(),
            'activo' => (bool) $registro->activo,
        ];

        if ($registro instanceof InstitucionEducativa) {

            return array_merge($datos, [
                'codigo_modular' =>
                    $registro->codigo_modular,

                'nombre' =>
                    $registro->nombre,
            ]);
        }

        if ($registro instanceof Nivel) {

            return array_merge($datos, [
                'nombre' => $registro->nombre,

                'orden' => $registro->orden,
            ]);
        }

        if ($registro instanceof Grado) {

            return array_merge($datos, [
                'nivel_id' => $registro->nivel_id,

                'nombre' => $registro->nombre,

                'orden' => $registro->orden,
            ]);
        }

        if ($registro instanceof Estudiante) {

            return array_merge($datos, [
                'tipo_documento' =>
                    $registro->tipo_documento,

                'numero_documento' =>
                    $registro->numero_documento,

                'apellido_paterno' =>
                    $registro->apellido_paterno,

                'apellido_materno' =>
                    $registro->apellido_materno,

                'nombres' =>
                    $registro->nombres,
            ]);
        }

        if ($registro instanceof Asignatura) {

            return array_merge($datos, [
                'nombre' => $registro->nombre,
            ]);
        }

        return $datos;
    }
}