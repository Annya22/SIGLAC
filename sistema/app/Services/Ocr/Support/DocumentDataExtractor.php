<?php

namespace App\Services\Ocr\Support;

use InvalidArgumentException;

class DocumentDataExtractor
{
    /**
     * Extraer posibles datos académicos y documentales
     * a partir de un resultado OCR normalizado.
     *
     * Los datos extraídos son propuestas pendientes
     * de revisión, no registros académicos definitivos.
     */
    public function extract(
        array $document,
        string $documentType
    ): array {

        $allowedTypes = [
            'acta_historica',
            'acta_subsanacion',
            'certificado_historico',
            'otro_documento',
        ];

        if (
            ! in_array(
                $documentType,
                $allowedTypes,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'El tipo de documento no es válido.'
            );
        }

        $minimumConfidence = max(
            0,
            min(
                100,
                (int) config(
                    'ocr.minimum_confidence',
                    80
                )
            )
        );

        $definitions = $this->definitions(
            $documentType
        );

        $candidates = [];

        foreach ($definitions as $field => $aliases) {
            $candidates[$field] = [];
        }

        /*
        |--------------------------------------------------------------------------
        | Extraer campos reconocidos como formulario
        |--------------------------------------------------------------------------
        */

        foreach ($document['forms'] ?? [] as $form) {

            $this->registerCandidate(
                $candidates,
                $definitions,
                (string) ($form['label'] ?? ''),
                (string) ($form['value'] ?? ''),
                $form['confidence'] ?? null,
                (int) ($form['page'] ?? 1),
                'formulario',
                $form['id'] ?? null
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Extraer líneas con etiqueta y valor explícitos
        |--------------------------------------------------------------------------
        |
        | Ejemplo:
        |
        | Código modular: 0685453
        |
        | No se asignan valores a partir de números
        | aislados o de coincidencias ambiguas.
        |
        */

        foreach ($document['lines'] ?? [] as $line) {

            $text = trim(
                (string) ($line['text'] ?? '')
            );

            if (
                preg_match(
                    '/^([^:]{1,100}):\s*(.+)$/u',
                    $text,
                    $matches
                ) !== 1
            ) {
                continue;
            }

            $this->registerCandidate(
                $candidates,
                $definitions,
                $matches[1],
                $matches[2],
                $line['confidence'] ?? null,
                (int) ($line['page'] ?? 1),
                'linea',
                $line['id'] ?? null
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resolver candidatos
        |--------------------------------------------------------------------------
        */

        $fields = [];

        foreach ($candidates as $field => $items) {

            $fields[$field] = $this->resolveCandidates(
                $items,
                $minimumConfidence
            );
        }

        $warnings = [];

        foreach ($fields as $field => $information) {

            if ($information['status'] === 'conflicto') {
                $warnings[] =
                    'Se encontraron valores diferentes para: '
                    . $field;
            }

            if ($information['status'] === 'valor_invalido') {
                $warnings[] =
                    'Se encontraron valores no válidos para: '
                    . $field;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Referencias de tablas pendientes de interpretación
        |--------------------------------------------------------------------------
        */

        $tableReferences = [];

        foreach ($document['tables'] ?? [] as $table) {

            $tableReferences[] = [
                'id' => $table['id'] ?? null,

                'page' => $table['page'] ?? 1,

                'rows' => $table['rows'] ?? 0,

                'columns' => $table['columns'] ?? 0,

                'confidence' =>
                    $table['confidence'] ?? null,

                'status' => 'pendiente_revision',
            ];
        }

        return [
            'schema_version' => 1,

            'document_type' => $documentType,

            'status' => 'pendiente_revision',

            'minimum_confidence' => $minimumConfidence,

            'fields' => $fields,

            'table_references' => $tableReferences,

            'students' => [],

            'academic_periods' => [],

            'subjects' => [],

            'warnings' => $warnings,
        ];
    }

    /**
     * Definir etiquetas documentales reconocidas.
     */
    private function definitions(string $type): array
    {
        if ($type === 'otro_documento') {
            return [];
        }

        $common = [

            'codigo_modular' => [
                'Código modular',
                'Cod. modular',
                'Código de la institución educativa',
            ],

            'institucion_educativa' => [
                'Institución educativa',
                'Nombre de la institución educativa',
                'Nombre de la I.E.',
                'Centro educativo',
                'Nombre del centro educativo',
                'Nombre del CEBA',
                'Centro de educación básica alternativa',
            ],

            'nivel' => [
                'Nivel',
                'Nivel educativo',
                'Nivel de educación',
            ],

            'ciclo' => [
                'Ciclo',
                'Ciclo educativo',
                'Ciclo de EBA',
            ],

            'modalidad' => [
                'Modalidad',
                'Modalidad educativa',
            ],
        ];

        $acta = [

            'numero_acta' => [
                'Número de acta',
                'N.º de acta',
                'N° de acta',
                'Nro. de acta',
                'N° acta',
                'Nro. acta',
            ],

            'anio_academico' => [
                'Año académico',
                'Año lectivo',
                'Año escolar',
            ],

            'grado' => [
                'Grado',
                'Grado académico',
                'Grado de estudios',
            ],

            'seccion' => [
                'Sección',
            ],

            'fecha_acta' => [
                'Fecha del acta',
                'Fecha de elaboración del acta',
            ],
        ];

        $certificado = [

            'numero_serie' => [
                'Número de serie',
                'N.º de serie',
                'N° de serie',
                'N° serie',
                'Serie',
            ],

            'fecha_emision' => [
                'Fecha de emisión',
                'Fecha de expedición',
            ],

            'nombres' => [
                'Nombres del estudiante',
                'Nombres del alumno',
                'Nombres del interesado',
            ],

            'apellido_paterno' => [
                'Apellido paterno',
                'Primer apellido',
            ],

            'apellido_materno' => [
                'Apellido materno',
                'Segundo apellido',
            ],

            'nombre_completo' => [
                'Apellidos y nombres',
                'Nombres y apellidos',
                'Apellidos y nombres del estudiante',
                'Nombre completo del estudiante',
                'Nombre del estudiante',
                'Nombre del alumno',
            ],

            'dni' => [
                'DNI',
                'D.N.I.',
                'Número de DNI',
                'DNI del estudiante',
                'Documento nacional de identidad',
            ],

            'codigo_estudiante' => [
                'Código de estudiante',
                'Código del estudiante',
                'Código del alumno',
                'Código de matrícula',
                'Código modular del estudiante',
            ],
        ];

        return match ($type) {

            'acta_historica',
            'acta_subsanacion' =>
                array_merge($common, $acta),

            'certificado_historico' =>
                array_merge($common, $certificado),

            default => [],
        };
    }

    /**
     * Registrar un candidato procedente del OCR.
     */
    private function registerCandidate(
        array &$candidates,
        array $definitions,
        string $label,
        string $rawValue,
        mixed $confidence,
        int $page,
        string $source,
        ?string $sourceId
    ): void {

        $normalizedLabel = $this->normalizeLabel(
            $label
        );

        $rawValue = trim($rawValue);

        if (
            $normalizedLabel === ''
            || $rawValue === ''
        ) {
            return;
        }

        foreach ($definitions as $field => $aliases) {

            $normalizedAliases = array_map(
                fn (string $alias): string =>
                    $this->normalizeLabel($alias),
                $aliases
            );

            if (
                ! in_array(
                    $normalizedLabel,
                    $normalizedAliases,
                    true
                )
            ) {
                continue;
            }

            $value = $this->normalizeValue(
                $field,
                $rawValue
            );

            $candidates[$field][] = [
                'value' => $value,

                'raw_value' => $rawValue,

                'label' => $label,

                'valid' => $value !== null,

                'confidence' => is_numeric($confidence)
                    ? round(
                        max(
                            0,
                            min(100, (float) $confidence)
                        ),
                        2
                    )
                    : null,

                'page' => max(1, $page),

                'source' => $source,

                'source_id' => $sourceId,
            ];

            break;
        }
    }

    /**
     * Resolver posibles duplicidades y contradicciones.
     */
    private function resolveCandidates(
        array $items,
        int $minimumConfidence
    ): array {

        if ($items === []) {

            return [
                'value' => null,
                'confidence' => null,
                'status' => 'no_detectado',
                'requires_review' => true,
                'candidates' => [],
            ];
        }

        $valid = array_values(
            array_filter(
                $items,
                fn (array $item): bool =>
                    $item['valid'] === true
            )
        );

        if ($valid === []) {

            return [
                'value' => null,
                'confidence' => null,
                'status' => 'valor_invalido',
                'requires_review' => true,
                'candidates' => $items,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Identificar valores diferentes
        |--------------------------------------------------------------------------
        */

        $groups = [];

        foreach ($valid as $item) {

            $key = mb_strtolower(
                (string) $item['value'],
                'UTF-8'
            );

            $groups[$key][] = $item;
        }

        if (count($groups) > 1) {

            return [
                'value' => null,
                'confidence' => null,
                'status' => 'conflicto',
                'requires_review' => true,
                'candidates' => $items,
            ];
        }

        usort(
            $valid,
            fn (array $a, array $b): int =>
                ($b['confidence'] ?? -1)
                <=> ($a['confidence'] ?? -1)
        );

        $best = $valid[0];

        $confidence = $best['confidence'];

        $hasInvalid = count($valid) !== count($items);

        $status = match (true) {

            $hasInvalid => 'valor_invalido',

            $confidence === null =>
                'sin_confianza',

            $confidence < $minimumConfidence =>
                'baja_confianza',

            default => 'detectado',
        };

        return [
            'value' => $hasInvalid
                ? null
                : $best['value'],

            'confidence' => $hasInvalid
                ? null
                : $confidence,

            'status' => $status,

            'requires_review' => true,

            'candidates' => $items,
        ];
    }

    /**
     * Normalizar etiquetas sin modificar
     * los nombres propios del documento.
     */
    private function normalizeLabel(
        string $label
    ): string {

        $label = mb_strtolower(
            trim($label),
            'UTF-8'
        );

        $label = strtr($label, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
        ]);

        $label = preg_replace(
            '/[^\p{L}\p{N}\s]+/u',
            ' ',
            $label
        ) ?? '';

        $label = preg_replace(
            '/[º°]/u',
            ' ',
            $label
        ) ?? '';

        $label = preg_replace(
            '/\s+/u',
            ' ',
            $label
        ) ?? '';

        return trim($label);
    }

    /**
     * Validar valores según su significado.
     */
    private function normalizeValue(
        string $field,
        string $value
    ): string|int|null {

        $value = trim($value);

        $value = preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? '';

        if ($value === '') {
            return null;
        }

        if (
            in_array(
                $value,
                [
                    '-',
                    '--',
                    '---',
                    '[MARCADO]',
                    '[NO MARCADO]',
                    '[SELECCIÓN INDETERMINADA]',
                ],
                true
            )
        ) {
            return null;
        }

        switch ($field) {

            case 'codigo_modular':

                $code = preg_replace(
                    '/\s+/u',
                    '',
                    $value
                );

                return preg_match(
                    '/^[0-9]{7}$/D',
                    $code
                ) === 1
                    ? $code
                    : null;

            case 'dni':

                $dni = preg_replace(
                    '/\s+/u',
                    '',
                    $value
                );

                return preg_match(
                    '/^[0-9]{8}$/D',
                    $dni
                ) === 1
                    ? $dni
                    : null;

            case 'anio_academico':

                if (
                    preg_match(
                        '/^[0-9]{4}$/D',
                        $value
                    ) !== 1
                ) {
                    return null;
                }

                $year = (int) $value;

                return $year >= 1800
                    && $year <= (int) date('Y')
                        ? $year
                        : null;

            case 'fecha_acta':
            case 'fecha_emision':

                return $this->normalizeDate(
                    $value
                );

            case 'numero_acta':

                return mb_strlen($value) <= 50
                    ? $value
                    : null;

            case 'numero_serie':

                return mb_strlen($value) <= 100
                    ? $value
                    : null;

            case 'codigo_estudiante':
            case 'seccion':

                return mb_strlen($value) <= 30
                    ? $value
                    : null;

            case 'apellido_paterno':
            case 'apellido_materno':

                return mb_strlen($value) <= 100
                    ? $value
                    : null;

            case 'nombres':

                return mb_strlen($value) <= 150
                    ? $value
                    : null;

            default:

                return mb_strlen($value) <= 255
                    ? $value
                    : null;
        }
    }

    /**
     * Convertir fechas explícitas al formato ISO.
     */
    private function normalizeDate(
        string $value
    ): ?string {

        if (
            preg_match(
                '/^([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})$/D',
                $value,
                $matches
            ) === 1
        ) {

            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];

        } elseif (
            preg_match(
                '/^([0-9]{1,2})[\/.-]([0-9]{1,2})[\/.-]([0-9]{4})$/D',
                $value,
                $matches
            ) === 1
        ) {

            $day = (int) $matches[1];
            $month = (int) $matches[2];
            $year = (int) $matches[3];

        } else {

            return null;
        }

        if (
            $year < 1800
            || $year > (int) date('Y')
            || ! checkdate($month, $day, $year)
        ) {
            return null;
        }

        return sprintf(
            '%04d-%02d-%02d',
            $year,
            $month,
            $day
        );
    }
}