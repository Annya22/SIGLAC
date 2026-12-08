<?php

namespace App\Services\Ocr\Support;

class LocalTableReconstructor
{
    private const MAX_WORDS = 30000;

    private const MAX_COLUMNS = 60;

    private const MAX_ROWS = 500;

    private const MAX_TABLES = 100;

    /**
     * Reconstruir tablas a partir de las posiciones
     * de las palabras reconocidas mediante Tesseract.
     *
     * Las tablas obtenidas son propuestas de interpretación
     * y requieren obligatoriamente revisión humana.
     */
    public function reconstruct(array $document): array
    {
        if (($document['provider'] ?? '') !== 'tesseract') {
            return $document;
        }

        if (! empty($document['tables'])) {
            return $document;
        }

        $words = $document['words'] ?? [];

        if (
            ! is_array($words)
            || $words === []
            || count($words) > self::MAX_WORDS
        ) {
            return $document;
        }

        $pages = $this->organizePages($words);

        $tables = [];

        foreach ($pages as $page => $pageWords) {

            $rows = $this->organizeRows($pageWords);

            $pageTables = $this->reconstructPage(
                (int) $page,
                $rows
            );

            foreach ($pageTables as $table) {

                if (count($tables) >= self::MAX_TABLES) {
                    break 2;
                }

                $tables[] = $table;
            }
        }

        $document['tables'] = $tables;

        $document['table_reconstruction'] = [

            'method' => 'local_geometry',

            'schema_version' => 1,

            'table_count' => count($tables),

            'requires_review' => true,

        ];

        $warnings = $document['warnings'] ?? [];

        if (! is_array($warnings)) {
            $warnings = [];
        }

        $warnings[] = [

            'ErrorCode' => $tables !== []
                ? 'LOCAL_TABLES_REQUIRE_REVIEW'
                : 'LOCAL_TABLES_NOT_IDENTIFIED',

            'Pages' => array_keys($pages),

        ];

        $document['warnings'] = $warnings;

        return $document;
    }

    /*
    |--------------------------------------------------------------------------
    | Organizar palabras por páginas
    |--------------------------------------------------------------------------
    */

    private function organizePages(array $words): array
    {
        $pages = [];

        foreach ($words as $word) {

            if (! is_array($word)) {
                continue;
            }

            $text = trim(
                (string) ($word['text'] ?? '')
            );

            if ($text === '') {
                continue;
            }

            $box = $word['geometry']['BoundingBox'] ?? null;

            if (! is_array($box)) {
                continue;
            }

            $valid = true;

            foreach (
                ['Left', 'Top', 'Width', 'Height'] as $key
            ) {

                if (
                    ! isset($box[$key])
                    || ! is_numeric($box[$key])
                    || ! is_finite((float) $box[$key])
                ) {
                    $valid = false;

                    break;
                }
            }

            if (! $valid) {
                continue;
            }

            $left = (float) $box['Left'];

            $top = (float) $box['Top'];

            $width = (float) $box['Width'];

            $height = (float) $box['Height'];

            if (
                $left < 0
                || $top < 0
                || $width <= 0
                || $height <= 0
                || $left + $width > 1.001
                || $top + $height > 1.001
            ) {
                continue;
            }

            $page = max(
                1,
                (int) ($word['page'] ?? 1)
            );

            $confidence = $word['confidence'] ?? null;

            $confidence = is_numeric($confidence)
                && is_finite((float) $confidence)
                    ? round(
                        max(
                            0,
                            min(100, (float) $confidence)
                        ),
                        2
                    )
                    : null;

            $pages[$page][] = [

                'id' => $word['id'] ?? null,

                'text' => $text,

                'confidence' => $confidence,

                'left' => $left,

                'top' => $top,

                'right' => min(1, $left + $width),

                'bottom' => min(1, $top + $height),

                'height' => $height,

                'center_y' => $top + ($height / 2),

            ];
        }

        ksort($pages);

        return $pages;
    }

    /*
    |--------------------------------------------------------------------------
    | Organizar palabras por filas visuales
    |--------------------------------------------------------------------------
    */

    private function organizeRows(array $words): array
    {
        if ($words === []) {
            return [];
        }

        usort(
            $words,
            fn (array $a, array $b): int =>
                [$a['center_y'], $a['left']]
                <=>
                [$b['center_y'], $b['left']]
        );

        $rows = [];

        $current = [];

        $center = null;

        $referenceHeight = $this->median(
            array_column($words, 'height')
        );

        $tolerance = max(
            0.001,
            $referenceHeight * 0.45
        );

        foreach ($words as $word) {

            if (
                $center !== null
                && abs(
                    $word['center_y'] - $center
                ) > $tolerance
            ) {

                $rows[] = $this->prepareRow($current);

                $current = [];

                $center = null;
            }

            $current[] = $word;

            $center = array_sum(
                array_column($current, 'center_y')
            ) / count($current);
        }

        if ($current !== []) {

            $rows[] = $this->prepareRow($current);
        }

        return $rows;
    }

    private function prepareRow(array $words): array
    {
        usort(
            $words,
            fn (array $a, array $b): int =>
                $a['left'] <=> $b['left']
        );

        return [

            'words' => $words,

            'top' => min(
                array_column($words, 'top')
            ),

            'bottom' => max(
                array_column($words, 'bottom')
            ),

            'height' => $this->median(
                array_column($words, 'height')
            ),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Separar grupos de palabras
    |--------------------------------------------------------------------------
    */

    private function groupWords(array $row): array
    {
        $words = $row['words'];

        $groups = [];

        $current = [];

        $right = null;

        $gapLimit = max(
            0.006,
            $row['height'] * 0.85
        );

        foreach ($words as $word) {

            if (
                $right !== null
                && $word['left'] - $right > $gapLimit
            ) {

                $groups[] = $this->prepareGroup(
                    $current
                );

                $current = [];

                $right = null;
            }

            $current[] = $word;

            $right = $right === null
                ? $word['right']
                : max($right, $word['right']);
        }

        if ($current !== []) {

            $groups[] = $this->prepareGroup(
                $current
            );
        }

        return $groups;
    }

    private function prepareGroup(array $words): array
    {
        return [

            'text' => implode(
                ' ',
                array_column($words, 'text')
            ),

            'left' => min(
                array_column($words, 'left')
            ),

            'right' => max(
                array_column($words, 'right')
            ),

            'words' => $words,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Identificar encabezados académicos
    |--------------------------------------------------------------------------
    */

    private function identifyHeader(array $groups): ?array
    {
        if (
            count($groups) < 2
            || count($groups) > self::MAX_COLUMNS
        ) {
            return null;
        }

        $labels = [];

        foreach ($groups as $group) {

            $labels[] = $this->normalizeLabel(
                $group['text']
            );
        }

        $studentHeaders = [

            'apellidos y nombres',

            'nombres y apellidos',

            'apellidos y nombres del estudiante',

            'nombre completo',

            'nombre del estudiante',

            'nombre del alumno',

            'estudiante',

            'alumno',

            'apellido paterno',

            'apellido materno',

            'primer apellido',

            'segundo apellido',

            'ap paterno',

            'ap materno',

            'nombres',

            'nombres del estudiante',

            'nombres del alumno',

        ];

        $gradeHeaders = [

            'grado',

            'grados',

            'grado academico',

            'grado de estudios',

        ];

        $yearHeaders = [

            'ano',

            'anos',

            'ano academico',

            'ano lectivo',

            'ano escolar',

            'ano de estudios',

        ];

        $hasStudent = array_intersect(
            $labels,
            $studentHeaders
        ) !== [];

        $hasGrade = array_intersect(
            $labels,
            $gradeHeaders
        ) !== [];

        $hasYear = array_intersect(
            $labels,
            $yearHeaders
        ) !== [];

        if ($hasStudent) {

            return [
                'type' => 'students',
                'groups' => $groups,
            ];
        }

        if ($hasGrade && $hasYear) {

            return [
                'type' => 'periods',
                'groups' => $groups,
            ];
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Reconstruir tablas de una página
    |--------------------------------------------------------------------------
    */

    private function reconstructPage(
        int $page,
        array $rows
    ): array {

        $tables = [];

        $totalRows = count($rows);

        for ($index = 0; $index < $totalRows; $index++) {

            $groups = $this->groupWords(
                $rows[$index]
            );

            $header = $this->identifyHeader($groups);

            if ($header === null) {
                continue;
            }

            $tableNumber = count($tables) + 1;

            $tableId =
                'local-p'
                . $page
                . '-t'
                . $tableNumber;

            $boundaries = $this->columnBoundaries(
                $groups
            );

            $cells = [];

            $columnCount = count($groups);

            foreach ($groups as $column => $group) {

                $cells[] = $this->createCell(
                    $tableId,
                    1,
                    $column + 1,
                    $group['words'],
                    true
                );
            }

            $rowNumber = 1;

            $previousRow = $rows[$index];

            $lastAcceptedIndex = $index;

            for (
                $next = $index + 1;
                $next < $totalRows;
                $next++
            ) {

                if ($rowNumber >= self::MAX_ROWS) {
                    break;
                }

                $row = $rows[$next];

                $nextGroups = $this->groupWords($row);

                if (
                    $this->identifyHeader(
                        $nextGroups
                    ) !== null
                ) {
                    break;
                }

                $verticalGap =
                    $row['top']
                    - $previousRow['bottom'];

                $maxGap = max(
                    0.025,
                    $previousRow['height'] * 3
                );

                if ($verticalGap > $maxGap) {
                    break;
                }

                if ($this->isFooter($row)) {
                    break;
                }

                $assigned = $this->assignColumns(
                    $row['words'],
                    $boundaries
                );

                if ($assigned === null) {
                    break;
                }

                if (count($assigned) < 2) {
                    break;
                }

                if (
                    ! $this->isAcademicRow(
                        $header,
                        $assigned
                    )
                ) {
                    break;
                }

                $rowNumber++;

                foreach ($assigned as $column => $words) {

                    $cells[] = $this->createCell(
                        $tableId,
                        $rowNumber,
                        (int) $column,
                        $words,
                        false
                    );
                }

                $previousRow = $row;

                $lastAcceptedIndex = $next;
            }

            if ($rowNumber < 2) {
                continue;
            }

            $tables[] = [

                'id' => $tableId,

                'page' => $page,

                'rows' => $rowNumber,

                'columns' => $columnCount,

                'confidence' => null,

                'entity_types' => [],

                'geometry' => $this->tableGeometry(
                    $cells
                ),

                'cells' => $cells,

                'merged_cells' => [],

                'source' => 'local_geometry',

                'table_type' => $header['type'],

                'requires_review' => true,

            ];

            $index = $lastAcceptedIndex;

            if (count($tables) >= self::MAX_TABLES) {
                break;
            }
        }

        return $tables;
    }

    /*
    |--------------------------------------------------------------------------
    | Estimar límites de columnas
    |--------------------------------------------------------------------------
    */

    private function columnBoundaries(
        array $groups
    ): array {

        $boundaries = [0.0];

        $total = count($groups);

        for ($index = 0; $index < $total - 1; $index++) {

            $boundaries[] = (

                $groups[$index]['right']

                + $groups[$index + 1]['left']

            ) / 2;
        }

        $boundaries[] = 1.0;

        return $boundaries;
    }

    /*
    |--------------------------------------------------------------------------
    | Asignar palabras a columnas
    |--------------------------------------------------------------------------
    */

    private function assignColumns(
        array $words,
        array $boundaries
    ): ?array {

        $columns = [];

        $total = count($boundaries) - 1;

        foreach ($words as $word) {

            $selected = null;

            for (
                $column = 0;
                $column < $total;
                $column++
            ) {

                $left = $boundaries[$column];

                $right = $boundaries[$column + 1];

                if (
                    $word['left'] >= $left
                    && $word['right'] <= $right
                ) {

                    $selected = $column + 1;

                    break;
                }
            }

            // No dividir ni asignar arbitrariamente
            // una palabra que cruza columnas.

            if ($selected === null) {
                return null;
            }

            $columns[$selected][] = $word;
        }

        ksort($columns);

        return $columns;
    }

    /*
    |--------------------------------------------------------------------------
    | Validar estructura básica de una fila académica
    |--------------------------------------------------------------------------
    */

    private function isAcademicRow(
        array $header,
        array $columns
    ): bool {

        $nameFound = false;

        $gradeFound = false;

        $yearFound = false;

        foreach (
            $header['groups'] as $index => $group
        ) {

            $label = $this->normalizeLabel(
                $group['text']
            );

            $words = $columns[$index + 1] ?? [];

            $text = trim(
                implode(
                    ' ',
                    array_column($words, 'text')
                )
            );

            if ($text === '') {
                continue;
            }

            if ($header['type'] === 'students') {

                if (
                    in_array(
                        $label,
                        [
                            'apellidos y nombres',
                            'nombres y apellidos',
                            'apellidos y nombres del estudiante',
                            'nombre completo',
                            'nombre del estudiante',
                            'nombre del alumno',
                            'estudiante',
                            'alumno',
                            'apellido paterno',
                            'apellido materno',
                            'primer apellido',
                            'segundo apellido',
                            'ap paterno',
                            'ap materno',
                            'nombres',
                            'nombres del estudiante',
                            'nombres del alumno',
                        ],
                        true
                    )
                    && preg_match(
                        "/^[\p{L}\p{M}\s.,'’\-]+$/u",
                        $text
                    ) === 1
                    && preg_match(
                        '/\p{L}/u',
                        $text
                    ) === 1
                ) {

                    $nameFound = true;
                }
            }

            if ($header['type'] === 'periods') {

                if (
                    in_array(
                        $label,
                        [
                            'grado',
                            'grados',
                            'grado academico',
                            'grado de estudios',
                        ],
                        true
                    )
                    && preg_match(
                        '/^(?:[1-6](?:\s*(?:[.º°ª]+|ro|do|to|er|mo|o|a))?|primer[oa]?|segund[oa]|tercer[oa]?|cuart[oa]|quint[oa]|sext[oa])(?:\s+grado)?$/iu',
                        $text
                    ) === 1
                ) {

                    $gradeFound = true;
                }

                if (
                    in_array(
                        $label,
                        [
                            'ano',
                            'anos',
                            'ano academico',
                            'ano lectivo',
                            'ano escolar',
                            'ano de estudios',
                        ],
                        true
                    )
                    && preg_match(
                        '/^[0-9]{4}$/D',
                        $text
                    ) === 1
                    && (int) $text >= 1800
                    && (int) $text <= (int) date('Y')
                ) {

                    $yearFound = true;
                }
            }
        }

        return match ($header['type']) {

            'students' => $nameFound,

            'periods' => $gradeFound && $yearFound,

            default => false,

        };
    }

    /*
    |--------------------------------------------------------------------------
    | Identificar finales de tabla
    |--------------------------------------------------------------------------
    */

    private function isFooter(array $row): bool
    {
        $text = $this->normalizeLabel(
            implode(
                ' ',
                array_column(
                    $row['words'],
                    'text'
                )
            )
        );

        return preg_match(
            '/^(total|subtotal|firma|firmas|observaciones|resumen|cantidad|director|directora|secretario|secretaria|sello|certifica|certificamos)(\s|$)/u',
            $text
        ) === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Construir una celda normalizada
    |--------------------------------------------------------------------------
    */

    private function createCell(
        string $tableId,
        int $row,
        int $column,
        array $words,
        bool $header
    ): array {

        usort(
            $words,
            fn (array $a, array $b): int =>
                $a['left'] <=> $b['left']
        );

        $confidences = array_column(
            $words,
            'confidence'
        );

        $confidence = in_array(
            null,
            $confidences,
            true
        )
            ? null
            : round(min($confidences), 2);

        return [

            'id' =>
                $tableId
                . '-r'
                . $row
                . '-c'
                . $column,

            'row' => $row,

            'column' => $column,

            'row_span' => 1,

            'column_span' => 1,

            'text' => implode(
                ' ',
                array_column($words, 'text')
            ),

            'confidence' => $confidence,

            'entity_types' => $header
                ? ['COLUMN_HEADER']
                : [],

            'geometry' => $this->geometry(
                min(array_column($words, 'left')),
                min(array_column($words, 'top')),
                max(array_column($words, 'right')),
                max(array_column($words, 'bottom'))
            ),

            'source_word_ids' => array_values(
                array_filter(
                    array_column($words, 'id'),
                    fn ($id): bool =>
                        is_string($id)
                        && $id !== ''
                )
            ),

            'requires_review' => true,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Geometría de la tabla
    |--------------------------------------------------------------------------
    */

    private function tableGeometry(array $cells): array
    {
        $lefts = [];

        $tops = [];

        $rights = [];

        $bottoms = [];

        foreach ($cells as $cell) {

            $box = $cell['geometry']['BoundingBox'];

            $lefts[] = $box['Left'];

            $tops[] = $box['Top'];

            $rights[] =
                $box['Left'] + $box['Width'];

            $bottoms[] =
                $box['Top'] + $box['Height'];
        }

        return $this->geometry(
            min($lefts),
            min($tops),
            max($rights),
            max($bottoms)
        );
    }

    private function geometry(
        float $left,
        float $top,
        float $right,
        float $bottom
    ): array {

        return [

            'BoundingBox' => [

                'Left' => $left,

                'Top' => $top,

                'Width' => $right - $left,

                'Height' => $bottom - $top,

            ],

            'Polygon' => [

                ['X' => $left, 'Y' => $top],

                ['X' => $right, 'Y' => $top],

                ['X' => $right, 'Y' => $bottom],

                ['X' => $left, 'Y' => $bottom],

            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Calcular mediana
    |--------------------------------------------------------------------------
    */

    private function median(array $values): float
    {
        if ($values === []) {
            return 0.0;
        }

        sort($values, SORT_NUMERIC);

        $count = count($values);

        $middle = intdiv($count, 2);

        if ($count % 2 === 1) {
            return (float) $values[$middle];
        }

        return (

            $values[$middle - 1]

            + $values[$middle]

        ) / 2;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar encabezados
    |--------------------------------------------------------------------------
    */

    private function normalizeLabel(
        string $value
    ): string {

        $value = mb_strtolower(
            trim($value),
            'UTF-8'
        );

        $value = strtr($value, [

            'á' => 'a',

            'é' => 'e',

            'í' => 'i',

            'ó' => 'o',

            'ú' => 'u',

            'ü' => 'u',

            'ñ' => 'n',

            'º' => '',

            '°' => '',

        ]);

        $value = preg_replace(
            '/[^\p{L}\p{N}\s]+/u',
            ' ',
            $value
        ) ?? '';

        $value = preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? '';

        return trim($value);
    }
}