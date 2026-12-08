<?php

namespace App\Services\Ocr\Support;

use RuntimeException;

class TextractResultNormalizer
{
    /**
     * Transformar los bloques de Amazon Textract
     * o Tesseract OCR en una estructura organizada.
     */
    public function normalize(array $response): array
    {
        $provider = $response['Provider'] ?? 'textract';

        if (
            ! in_array(
                $provider,
                ['textract', 'tesseract'],
                true
            )
        ) {
            throw new RuntimeException(
                'El proveedor del resultado OCR no es compatible.'
            );
        }

        $blocks = $response['Blocks'] ?? [];

        if (! is_array($blocks) || $blocks === []) {
            throw new RuntimeException(
                'El procesamiento OCR no devolvió bloques de información.'
            );
        }

        if (
            isset($response['JobStatus'])
            && $response['JobStatus'] !== 'SUCCEEDED'
        ) {
            throw new RuntimeException(
                'El resultado OCR no corresponde a un trabajo completado.'
            );
        }

        $index = [];

        foreach ($blocks as $block) {
            if (! empty($block['Id'])) {
                $index[$block['Id']] = $block;
            }
        }

        $lines = [];
        $words = [];
        $forms = [];
        $tables = [];
        $wordConfidences = [];
        $pageCount = 0;

        foreach ($blocks as $block) {

            $type = $block['BlockType'] ?? '';

            $page = max(1, (int) ($block['Page'] ?? 1));

            $pageCount = max($pageCount, $page);

            switch ($type) {

                case 'LINE':

                    $lines[] = [
                        'id' => $block['Id'] ?? null,
                        'page' => $page,
                        'text' => trim(
                            (string) ($block['Text'] ?? '')
                        ),
                        'confidence' => $this->confidence($block),
                        'geometry' => $block['Geometry'] ?? null,
                    ];

                    break;

                case 'WORD':

                    $confidence = $this->confidence($block);

                    if ($confidence !== null) {
                        $wordConfidences[] = $confidence;
                    }

                    if ($provider === 'tesseract') {

                        $words[] = [
                            'id' => $block['Id'] ?? null,

                            'page' => $page,

                            'text' => trim(
                                (string) ($block['Text'] ?? '')
                            ),

                            'confidence' => $confidence,

                            'geometry' =>
                                $block['Geometry'] ?? null,
                        ];

                    }

                    break;

                case 'KEY_VALUE_SET':

                    if (
                        in_array(
                            'KEY',
                            $block['EntityTypes'] ?? [],
                            true
                        )
                    ) {
                        $form = $this->normalizeForm(
                            $block,
                            $index
                        );

                        if ($form !== null) {
                            $forms[] = $form;
                        }
                    }

                    break;

                case 'TABLE':

                    $tables[] = $this->normalizeTable(
                        $block,
                        $index
                    );

                    break;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Texto organizado por páginas
        |--------------------------------------------------------------------------
        */

        $pages = [];

        foreach ($lines as $line) {
            if ($line['text'] !== '') {
                $pages[$line['page']][] = $line['text'];
            }
        }

        ksort($pages);

        $textPages = [];

        foreach ($pages as $page => $pageLines) {

            $textPages[] =
                '--- Página ' . $page . " ---\n"
                . implode("\n", $pageLines);
        }

        $totalPages = max(
            $pageCount,
            (int) ($response['DocumentMetadata']['Pages'] ?? 0)
        );

        $normalized = [

            'schema_version' => 1,

            'provider' => $provider,

            'model_version' =>
                $response['AnalyzeDocumentModelVersion'] ?? null,

            'page_count' => $totalPages,

            'text' => implode("\n\n", $textPages),

            'confidence' => $wordConfidences !== []
                ? round(
                    array_sum($wordConfidences)
                    / count($wordConfidences),
                    2
                )
                : null,

            'lines' => $lines,

            'forms' => $forms,

            'tables' => $tables,

            'warnings' => $response['Warnings'] ?? [],

        ];

        /*
        |--------------------------------------------------------------------------
        | Información adicional del reconocimiento local
        |--------------------------------------------------------------------------
        |
        | Las palabras y sus coordenadas se conservan
        | para facilitar la interpretación posterior
        | de los documentos académicos.
        |
        | No se generan tablas ni formularios ficticios.
        |
        */

        if ($provider === 'tesseract') {

            $normalized['words'] = $words;

        }

        return $normalized;
    }

    /**
     * Organizar un par campo-valor.
     */
    private function normalizeForm(
        array $keyBlock,
        array $index
    ): ?array {

        $label = $this->readContent(
            $keyBlock,
            $index
        );

        if ($label['text'] === '') {
            return null;
        }

        $values = [];
        $confidences = $label['confidences'];
        $valueIds = [];
        $valueGeometries = [];

        foreach (
            $this->relatedIds($keyBlock, 'VALUE') as $valueId
        ) {

            if (! isset($index[$valueId])) {
                continue;
            }

            $valueBlock = $index[$valueId];

            $content = $this->readContent(
                $valueBlock,
                $index
            );

            if ($content['text'] !== '') {
                $values[] = $content['text'];
            }

            $confidences = array_merge(
                $confidences,
                $content['confidences']
            );

            $valueIds[] = $valueId;

            $valueGeometries[] =
                $valueBlock['Geometry'] ?? null;
        }

        return [
            'id' => $keyBlock['Id'] ?? null,

            'page' => max(
                1,
                (int) ($keyBlock['Page'] ?? 1)
            ),

            'label' => $label['text'],

            'value' => trim(implode(' ', $values)),

            'confidence' => $confidences !== []
                ? round(min($confidences), 2)
                : null,

            'value_ids' => $valueIds,

            'geometry' => $keyBlock['Geometry'] ?? null,

            'value_geometries' => $valueGeometries,
        ];
    }

    /**
     * Normalizar una tabla documental.
     */
    private function normalizeTable(
        array $tableBlock,
        array $index
    ): array {

        $cells = [];
        $mergedCells = [];
        $rows = 0;
        $columns = 0;

        foreach (
            $this->relatedIds($tableBlock, 'CHILD') as $cellId
        ) {

            if (! isset($index[$cellId])) {
                continue;
            }

            $cellBlock = $index[$cellId];

            if (
                ($cellBlock['BlockType'] ?? '') !== 'CELL'
            ) {
                continue;
            }

            $cell = $this->normalizeCell(
                $cellBlock,
                $index
            );

            if ($cell['row'] < 1 || $cell['column'] < 1) {
                continue;
            }

            $cells[] = $cell;

            $rows = max(
                $rows,
                $cell['row'] + $cell['row_span'] - 1
            );

            $columns = max(
                $columns,
                $cell['column'] + $cell['column_span'] - 1
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Celdas combinadas
        |--------------------------------------------------------------------------
        |
        | Se conservan por separado para evitar
        | duplicar texto o perder la estructura original.
        |
        */

        foreach (
            $this->relatedIds(
                $tableBlock,
                'MERGED_CELL'
            ) as $mergedId
        ) {

            if (! isset($index[$mergedId])) {
                continue;
            }

            $merged = $this->normalizeCell(
                $index[$mergedId],
                $index
            );

            if (
                $merged['row'] < 1
                || $merged['column'] < 1
            ) {
                continue;
            }

            $mergedCells[] = $merged;
        }

        usort(
            $cells,
            fn (array $a, array $b): int =>
                [$a['row'], $a['column']]
                <=> [$b['row'], $b['column']]
        );

        return [
            'id' => $tableBlock['Id'] ?? null,

            'page' => max(
                1,
                (int) ($tableBlock['Page'] ?? 1)
            ),

            'rows' => $rows,

            'columns' => $columns,

            'confidence' =>
                $this->confidence($tableBlock),

            'entity_types' =>
                $tableBlock['EntityTypes'] ?? [],

            'geometry' =>
                $tableBlock['Geometry'] ?? null,

            'cells' => $cells,

            'merged_cells' => $mergedCells,
        ];
    }

    /**
     * Organizar el contenido de una celda.
     */
    private function normalizeCell(
        array $block,
        array $index
    ): array {

        $content = $this->readContent(
            $block,
            $index
        );

        return [
            'id' => $block['Id'] ?? null,

            'row' => (int) ($block['RowIndex'] ?? 0),

            'column' => (int) ($block['ColumnIndex'] ?? 0),

            'row_span' => max(
                1,
                (int) ($block['RowSpan'] ?? 1)
            ),

            'column_span' => max(
                1,
                (int) ($block['ColumnSpan'] ?? 1)
            ),

            'text' => $content['text'],

            'confidence' =>
                $content['confidences'] !== []
                    ? round(
                        min($content['confidences']),
                        2
                    )
                    : null,

            'entity_types' =>
                $block['EntityTypes'] ?? [],

            'geometry' =>
                $block['Geometry'] ?? null,
        ];
    }

    /**
     * Leer texto y elementos de selección
     * asociados a un bloque.
     */
    private function readContent(
        array $block,
        array $index,
        array $visited = [],
        int $depth = 0
    ): array {

        if ($depth > 12) {
            return [
                'text' => '',
                'confidences' => [],
            ];
        }

        $id = $block['Id'] ?? null;

        if ($id !== null) {

            if (isset($visited[$id])) {
                return [
                    'text' => '',
                    'confidences' => [],
                ];
            }

            $visited[$id] = true;
        }

        $type = $block['BlockType'] ?? '';

        $confidence = $this->confidence($block);

        $confidences = $confidence !== null
            ? [$confidence]
            : [];

        if (
            in_array($type, ['WORD', 'LINE'], true)
        ) {
            return [
                'text' => trim(
                    (string) ($block['Text'] ?? '')
                ),
                'confidences' => $confidences,
            ];
        }

        if ($type === 'SELECTION_ELEMENT') {

            $text = match (
                $block['SelectionStatus'] ?? ''
            ) {
                'SELECTED' => '[MARCADO]',
                'NOT_SELECTED' => '[NO MARCADO]',
                default => '[SELECCIÓN INDETERMINADA]',
            };

            return [
                'text' => $text,
                'confidences' => $confidences,
            ];
        }

        $parts = [];

        foreach (
            $this->relatedIds($block, 'CHILD') as $childId
        ) {

            if (! isset($index[$childId])) {
                continue;
            }

            $child = $this->readContent(
                $index[$childId],
                $index,
                $visited,
                $depth + 1
            );

            if ($child['text'] !== '') {
                $parts[] = $child['text'];
            }

            $confidences = array_merge(
                $confidences,
                $child['confidences']
            );
        }

        return [
            'text' => trim(implode(' ', $parts)),
            'confidences' => $confidences,
        ];
    }

    /**
     * Obtener identificadores de bloques relacionados.
     */
    private function relatedIds(
        array $block,
        string $type
    ): array {

        $ids = [];

        foreach ($block['Relationships'] ?? [] as $relation) {

            if (($relation['Type'] ?? '') !== $type) {
                continue;
            }

            foreach ($relation['Ids'] ?? [] as $id) {

                if (is_string($id)) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Obtener la confianza informada por el proveedor OCR.
     */
    private function confidence(array $block): ?float
    {
        $value = $block['Confidence'] ?? null;

        if (! is_numeric($value)) {
            return null;
        }

        return round(
            max(0, min(100, (float) $value)),
            2
        );
    }
}