<?php

namespace App\Services\Ocr\Providers;

use App\Services\Ocr\Contracts\OcrProviderInterface;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

class TesseractOcrProvider implements OcrProviderInterface
{
    private const MAX_RESULT_BLOCKS = 30000;

    /**
     * Identificador del proveedor OCR.
     */
    public function name(): string
    {
        return 'tesseract';
    }

    /**
     * Iniciar el procesamiento OCR local.
     */
    public function start(
        string $absolutePath,
        string $mimeType,
        string $requestId
    ): array {

        $this->assertEnabled();

        $this->validateConfiguration();

        $this->validateDocument(
            $absolutePath,
            $mimeType
        );

        if (trim($requestId) === '') {
            throw new RuntimeException(
                'El identificador del procesamiento OCR es obligatorio.'
            );
        }

        $deadline = microtime(true) + $this->integerConfig(
            'max_processing_seconds',
            1800,
            1,
            1800
        );

        $directory = $this->createTemporaryDirectory(
            $requestId
        );

        $blocks = [];

        $warnings = [];

        try {

            if ($mimeType === 'application/pdf') {

                $pages = $this->getPdfPageCount(
                    $absolutePath,
                    $deadline
                );

                for ($page = 1; $page <= $pages; $page++) {

                    $this->assertRemainingTime($deadline);

                    $imagePath = $this->convertPdfPage(
                        $absolutePath,
                        $page,
                        $directory,
                        $deadline
                    );

                    try {

                        $pageBlocks = $this->recognizeImage(
                            $imagePath,
                            $page,
                            $directory,
                            $deadline
                        );

                        $this->appendBlocks(
                            $blocks,
                            $pageBlocks
                        );

                        if (count($pageBlocks) === 1) {
                            $warnings[] = [
                                'ErrorCode' => 'NO_TEXT_DETECTED',
                                'Pages' => [$page],
                            ];
                        }

                    } finally {

                        if (is_file($imagePath)) {
                            File::delete($imagePath);
                        }

                    }
                }

            } else {

                $pages = 1;

                $pageBlocks = $this->recognizeImage(
                    $absolutePath,
                    1,
                    $directory,
                    $deadline
                );

                $this->appendBlocks(
                    $blocks,
                    $pageBlocks
                );

                if (count($pageBlocks) === 1) {
                    $warnings[] = [
                        'ErrorCode' => 'NO_TEXT_DETECTED',
                        'Pages' => [1],
                    ];
                }

            }

            $hasText = false;

            foreach ($blocks as $block) {

                if (
                    ($block['BlockType'] ?? null) === 'LINE'
                    && trim((string) ($block['Text'] ?? '')) !== ''
                ) {
                    $hasText = true;

                    break;
                }

            }

            if (! $hasText) {
                throw new RuntimeException(
                    'No se pudo reconocer texto en el documento.'
                );
            }

            $warnings[] = [
                'ErrorCode' => 'LOCAL_OCR_LAYOUT_NOT_ANALYZED',
                'Pages' => range(1, $pages),
            ];

            $result = [
                'Blocks' => $blocks,

                'DocumentMetadata' => [
                    'Pages' => $pages,
                ],

                'AnalyzeDocumentModelVersion' => null,

                'Provider' => $this->name(),

                'Warnings' => $warnings,

                'JobStatus' => 'SUCCEEDED',
            ];

            $encoded = json_encode(
                $result,
                JSON_UNESCAPED_UNICODE
                | JSON_INVALID_UTF8_SUBSTITUTE
                | JSON_THROW_ON_ERROR
            );

            if (
                strlen($encoded) > $this->integerConfig(
                    'max_output_bytes',
                    8388608,
                    1024,
                    8388608
                )
            ) {
                throw new RuntimeException(
                    'El resultado OCR supera el tamaño permitido.'
                );
            }

            $this->assertRemainingTime($deadline);

            return [
                'status' => 'completed',

                'operation' => null,

                'result' => $result,
            ];

        } finally {

            $this->removeTemporaryDirectory(
                $directory
            );

        }
    }

    /**
     * Tesseract no utiliza operaciones asíncronas externas.
     */
    public function poll(array $operation): array
    {
        throw new RuntimeException(
            'Tesseract no admite consultas de operaciones asíncronas.'
        );
    }

    /**
     * Los recursos locales se eliminan al finalizar start().
     *
     * No se aceptan rutas externas para evitar eliminar
     * documentos originales u otros archivos del sistema.
     */
    public function cleanup(array $operation): void
    {
        if ($operation !== []) {
            throw new RuntimeException(
                'Tesseract no admite operaciones de limpieza externas.'
            );
        }
    }

    /**
     * Validar el documento original.
     */
    private function validateDocument(
        string $absolutePath,
        string $mimeType
    ): void {

        if (
            ! is_file($absolutePath)
            || ! is_readable($absolutePath)
        ) {
            throw new RuntimeException(
                'El documento original no existe o no puede leerse.'
            );
        }

        $allowed = config(
            'ocr.allowed_mime_types',
            []
        );

        if (
            ! is_array($allowed)
            || ! in_array($mimeType, $allowed, true)
            || ! in_array(
                $mimeType,
                [
                    'application/pdf',
                    'image/jpeg',
                    'image/png',
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'El formato documental no está permitido.'
            );
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);

        $detectedMime = $fileInfo->file(
            $absolutePath
        );

        if ($detectedMime !== $mimeType) {
            throw new RuntimeException(
                'El contenido del archivo no coincide con su formato declarado.'
            );
        }

        $size = filesize($absolutePath);

        if ($size === false || $size <= 0) {
            throw new RuntimeException(
                'El documento está vacío o no se pudo determinar su tamaño.'
            );
        }

        $limit = $this->integerConfig(
            'max_file_size_bytes',
            20971520,
            1,
            20971520
        );

        if ($size > $limit) {
            throw new RuntimeException(
                'El documento supera el tamaño permitido para OCR.'
            );
        }

        if ($mimeType !== 'application/pdf') {
            $this->imageDimensions($absolutePath);
        }
    }

    /**
     * Validar la configuración del proveedor.
     */
    private function validateConfiguration(): void
    {
        $this->executable('executable');

        $this->language();

        $this->tessdataPath();

        $this->integerConfig('oem', 1, 1, 1);

        $this->integerConfig('psm', 3, 3, 13);

        $this->integerConfig('dpi', 300, 150, 400);

        $this->integerConfig('max_pages', 50, 1, 50);

        $this->integerConfig(
            'max_image_pixels',
            25000000,
            1,
            25000000
        );

        $this->integerConfig(
            'max_output_bytes',
            8388608,
            1024,
            8388608
        );

        $this->integerConfig('timeout', 120, 1, 120);

        $this->integerConfig(
            'pdfinfo_timeout',
            30,
            1,
            60
        );

        $this->integerConfig(
            'conversion_timeout',
            120,
            1,
            120
        );

        $this->integerConfig(
            'max_processing_seconds',
            1800,
            1,
            1800
        );
    }

    /**
     * Obtener el número de páginas del PDF.
     */
    private function getPdfPageCount(
        string $absolutePath,
        float $deadline
    ): int {

        $output = $this->runProcess(
            [
                $this->executable('pdfinfo_executable'),
                $absolutePath,
            ],
            $this->integerConfig(
                'pdfinfo_timeout',
                30,
                1,
                60
            ),
            $deadline,
            'No se pudo obtener información del PDF.'
        );

        if (
            preg_match(
                '/^Encrypted:\s+yes\b/im',
                $output
            ) === 1
        ) {
            throw new RuntimeException(
                'No se admiten documentos PDF cifrados.'
            );
        }

        if (
            preg_match(
                '/^Pages:\s+(\d+)\s*$/mi',
                $output,
                $matches
            ) !== 1
        ) {
            throw new RuntimeException(
                'No se pudo determinar el número de páginas del PDF.'
            );
        }

        $pages = (int) $matches[1];

        $maxPages = $this->integerConfig(
            'max_pages',
            50,
            1,
            50
        );

        if ($pages < 1 || $pages > $maxPages) {
            throw new RuntimeException(
                'El PDF supera el número de páginas permitido.'
            );
        }

        return $pages;
    }

    /**
     * Verificar las dimensiones de una página PDF
     * antes de convertirla en una imagen.
     */
    private function validatePdfPageDimensions(
        string $absolutePath,
        int $page,
        float $deadline
    ): void {

        $output = $this->runProcess(
            [
                $this->executable('pdfinfo_executable'),
                '-f',
                (string) $page,
                '-l',
                (string) $page,
                $absolutePath,
            ],
            $this->integerConfig(
                'pdfinfo_timeout',
                30,
                1,
                60
            ),
            $deadline,
            'No se pudieron determinar las dimensiones del PDF.'
        );

        if (
            preg_match(
                '/^Page(?:\s+\d+)?\s+size:\s+'
                . '(\d+(?:\.\d+)?)\s+x\s+'
                . '(\d+(?:\.\d+)?)\s+pts/im',
                $output,
                $matches
            ) !== 1
        ) {
            throw new RuntimeException(
                'Las dimensiones de la página PDF no son válidas.'
            );
        }

        $dpi = $this->integerConfig(
            'dpi',
            300,
            150,
            400
        );

        $width = ceil(
            ((float) $matches[1] / 72) * $dpi
        );

        $height = ceil(
            ((float) $matches[2] / 72) * $dpi
        );

        $this->validatePixelCount(
            $width,
            $height
        );
    }

    /**
     * Convertir una página PDF en una imagen PNG.
     */
    private function convertPdfPage(
        string $absolutePath,
        int $page,
        string $directory,
        float $deadline
    ): string {

        $this->validatePdfPageDimensions(
            $absolutePath,
            $page,
            $deadline
        );

        $prefix = $directory
            . DIRECTORY_SEPARATOR
            . 'pagina_'
            . $page;

        $this->runProcess(
            [
                $this->executable('pdftoppm_executable'),
                '-f',
                (string) $page,
                '-l',
                (string) $page,
                '-r',
                (string) $this->integerConfig(
                    'dpi',
                    300,
                    150,
                    400
                ),
                '-png',
                '-singlefile',
                $absolutePath,
                $prefix,
            ],
            $this->integerConfig(
                'conversion_timeout',
                120,
                1,
                120
            ),
            $deadline,
            'No se pudo convertir una página del PDF.'
        );

        $imagePath = $prefix . '.png';

        if (
            ! is_file($imagePath)
            || ! is_readable($imagePath)
        ) {
            throw new RuntimeException(
                'No se generó la imagen de la página PDF.'
            );
        }

        $this->imageDimensions($imagePath);

        return $imagePath;
    }

    /**
     * Reconocer una imagen mediante Tesseract.
     */
    private function recognizeImage(
        string $imagePath,
        int $page,
        string $directory,
        float $deadline
    ): array {

        [$width, $height] = $this->imageDimensions(
            $imagePath
        );

        $outputBase = $directory
            . DIRECTORY_SEPARATOR
            . 'ocr_'
            . $page;

        $outputFile = $outputBase . '.tsv';

        try {

            $this->runProcess(
                [
                    $this->executable('executable'),
                    $imagePath,
                    $outputBase,
                    '--tessdata-dir',
                    $this->tessdataPath(),
                    '-l',
                    $this->language(),
                    '--oem',
                    (string) $this->integerConfig(
                        'oem',
                        1,
                        1,
                        1
                    ),
                    '--psm',
                    (string) $this->integerConfig(
                        'psm',
                        3,
                        3,
                        13
                    ),
                    'tsv',
                ],
                $this->integerConfig(
                    'timeout',
                    120,
                    1,
                    120
                ),
                $deadline,
                'Tesseract no pudo reconocer el documento.'
            );

            if (
                ! is_file($outputFile)
                || ! is_readable($outputFile)
            ) {
                throw new RuntimeException(
                    'Tesseract no generó el resultado TSV.'
                );
            }

            $size = filesize($outputFile);

            if (
                $size === false
                || $size <= 0
                || $size > $this->integerConfig(
                    'max_output_bytes',
                    8388608,
                    1024,
                    8388608
                )
            ) {
                throw new RuntimeException(
                    'El archivo de resultados OCR no es válido.'
                );
            }

            return $this->parseTsv(
                $outputFile,
                $page,
                $width,
                $height,
                $deadline
            );

        } finally {

            if (is_file($outputFile)) {
                File::delete($outputFile);
            }

        }
    }

    /**
     * Convertir la salida TSV en bloques documentales.
     *
     * Se utiliza una estructura compatible con los bloques
     * PAGE, LINE y WORD empleados por el normalizador actual.
     *
     * No se generan bloques TABLE, CELL ni KEY_VALUE_SET
     * porque Tesseract no proporciona directamente
     * dichas relaciones documentales.
     */
    private function parseTsv(
        string $outputFile,
        int $page,
        int $imageWidth,
        int $imageHeight,
        float $deadline
    ): array {

        $handle = fopen($outputFile, 'rb');

        if ($handle === false) {
            throw new RuntimeException(
                'No se pudo leer el resultado OCR.'
            );
        }

        $lines = [];

        $words = [];

        $wordCount = 0;

        try {

            $header = fgets($handle);

            if ($header === false) {
                throw new RuntimeException(
                    'El resultado TSV está vacío.'
                );
            }

            $header = preg_replace(
                '/^\xEF\xBB\xBF/',
                '',
                rtrim($header, "\r\n")
            );

            $expectedHeader = implode(
                "\t",
                [
                    'level',
                    'page_num',
                    'block_num',
                    'par_num',
                    'line_num',
                    'word_num',
                    'left',
                    'top',
                    'width',
                    'height',
                    'conf',
                    'text',
                ]
            );

            if ($header !== $expectedHeader) {
                throw new RuntimeException(
                    'La estructura del resultado TSV no es válida.'
                );
            }

            while (($row = fgets($handle)) !== false) {

                $this->assertRemainingTime($deadline);

                $columns = explode(
                    "\t",
                    rtrim($row, "\r\n"),
                    12
                );

                if (count($columns) !== 12) {
                    continue;
                }

                if ($columns[0] !== '5') {
                    continue;
                }

                $text = trim($columns[11]);

                if (
                    $text === ''
                    || ! is_numeric($columns[10])
                ) {
                    continue;
                }

                $confidence = (float) $columns[10];

                if (
                    ! is_finite($confidence)
                    || $confidence < 0
                    || $confidence > 100
                ) {
                    continue;
                }

                $left = (int) $columns[6];

                $top = (int) $columns[7];

                $width = (int) $columns[8];

                $height = (int) $columns[9];

                if (
                    $left < 0
                    || $top < 0
                    || $width <= 0
                    || $height <= 0
                    || $left >= $imageWidth
                    || $top >= $imageHeight
                ) {
                    continue;
                }

                $width = min(
                    $width,
                    $imageWidth - $left
                );

                $height = min(
                    $height,
                    $imageHeight - $top
                );

                $lineKey = implode(
                    '-',
                    [
                        $columns[1],
                        $columns[2],
                        $columns[3],
                        $columns[4],
                    ]
                );

                $wordCount++;

                $wordId = 'p'
                    . $page
                    . '-w'
                    . $wordCount;

                if (! isset($lines[$lineKey])) {

                    $lines[$lineKey] = [
                        'id' => 'p'
                            . $page
                            . '-l'
                            . (count($lines) + 1),

                        'texts' => [],

                        'children' => [],

                        'confidence_sum' => 0.0,

                        'count' => 0,

                        'left' => $left,

                        'top' => $top,

                        'right' => $left + $width,

                        'bottom' => $top + $height,
                    ];

                }

                if (
                    1 + count($lines) + $wordCount
                    > self::MAX_RESULT_BLOCKS
                ) {
                    throw new RuntimeException(
                        'El documento contiene demasiados bloques OCR.'
                    );
                }

                $lines[$lineKey]['texts'][] = $text;

                $lines[$lineKey]['children'][] = $wordId;

                $lines[$lineKey]['confidence_sum'] +=
                    $confidence;

                $lines[$lineKey]['count']++;

                $lines[$lineKey]['left'] = min(
                    $lines[$lineKey]['left'],
                    $left
                );

                $lines[$lineKey]['top'] = min(
                    $lines[$lineKey]['top'],
                    $top
                );

                $lines[$lineKey]['right'] = max(
                    $lines[$lineKey]['right'],
                    $left + $width
                );

                $lines[$lineKey]['bottom'] = max(
                    $lines[$lineKey]['bottom'],
                    $top + $height
                );

                $words[] = [
                    'BlockType' => 'WORD',

                    'Id' => $wordId,

                    'Page' => $page,

                    'Text' => $text,

                    'Confidence' => round(
                        $confidence,
                        2
                    ),

                    'Geometry' => $this->geometry(
                        $left,
                        $top,
                        $width,
                        $height,
                        $imageWidth,
                        $imageHeight
                    ),
                ];

            }

        } finally {

            fclose($handle);

        }

        $pageChildren = [];

        $lineBlocks = [];

        foreach ($lines as $line) {

            $this->assertRemainingTime($deadline);

            $pageChildren[] = $line['id'];

            $lineBlocks[] = [
                'BlockType' => 'LINE',

                'Id' => $line['id'],

                'Page' => $page,

                'Text' => implode(
                    ' ',
                    $line['texts']
                ),

                'Confidence' => round(
                    $line['confidence_sum']
                    / max(1, $line['count']),
                    2
                ),

                'Geometry' => $this->geometry(
                    $line['left'],
                    $line['top'],
                    $line['right'] - $line['left'],
                    $line['bottom'] - $line['top'],
                    $imageWidth,
                    $imageHeight
                ),

                'Relationships' => [
                    [
                        'Type' => 'CHILD',
                        'Ids' => $line['children'],
                    ],
                ],
            ];

        }

        $pageBlock = [
            'BlockType' => 'PAGE',

            'Id' => 'p' . $page,

            'Page' => $page,

            'Geometry' => $this->geometry(
                0,
                0,
                $imageWidth,
                $imageHeight,
                $imageWidth,
                $imageHeight
            ),
        ];

        if ($pageChildren !== []) {
            $pageBlock['Relationships'] = [
                [
                    'Type' => 'CHILD',
                    'Ids' => $pageChildren,
                ],
            ];
        }

        return array_merge(
            [$pageBlock],
            $lineBlocks,
            $words
        );
    }

    /**
     * Generar coordenadas normalizadas entre cero y uno.
     */
    private function geometry(
        int $left,
        int $top,
        int $width,
        int $height,
        int $imageWidth,
        int $imageHeight
    ): array {

        $x = $left / $imageWidth;

        $y = $top / $imageHeight;

        $w = $width / $imageWidth;

        $h = $height / $imageHeight;

        return [
            'BoundingBox' => [
                'Left' => round($x, 8),
                'Top' => round($y, 8),
                'Width' => round($w, 8),
                'Height' => round($h, 8),
            ],

            'Polygon' => [
                [
                    'X' => round($x, 8),
                    'Y' => round($y, 8),
                ],
                [
                    'X' => round($x + $w, 8),
                    'Y' => round($y, 8),
                ],
                [
                    'X' => round($x + $w, 8),
                    'Y' => round($y + $h, 8),
                ],
                [
                    'X' => round($x, 8),
                    'Y' => round($y + $h, 8),
                ],
            ],
        ];
    }

    /**
     * Incorporar los bloques de una página.
     */
    private function appendBlocks(
        array &$blocks,
        array $pageBlocks
    ): void {

        if (
            count($blocks) + count($pageBlocks)
            > self::MAX_RESULT_BLOCKS
        ) {
            throw new RuntimeException(
                'El documento contiene demasiados bloques OCR. '
                . 'Divida el documento en archivos más pequeños.'
            );
        }

        foreach ($pageBlocks as $block) {
            $blocks[] = $block;
        }
    }

    /**
     * Obtener y validar las dimensiones de una imagen.
     */
    private function imageDimensions(
        string $imagePath
    ): array {

        $dimensions = @getimagesize($imagePath);

        if (
            $dimensions === false
            || ! isset(
                $dimensions[0],
                $dimensions[1],
                $dimensions['mime']
            )
            || ! in_array(
                $dimensions['mime'],
                ['image/jpeg', 'image/png'],
                true
            )
        ) {
            throw new RuntimeException(
                'No se pudieron obtener las dimensiones de la imagen.'
            );
        }

        $width = (int) $dimensions[0];

        $height = (int) $dimensions[1];

        $this->validatePixelCount(
            $width,
            $height
        );

        return [
            $width,
            $height,
        ];
    }

    /**
     * Limitar las dimensiones de procesamiento.
     */
    private function validatePixelCount(
        float $width,
        float $height
    ): void {

        $maxPixels = $this->integerConfig(
            'max_image_pixels',
            25000000,
            1,
            25000000
        );

        if (
            ! is_finite($width)
            || ! is_finite($height)
            || $width <= 0
            || $height <= 0
            || ($width * $height) > $maxPixels
        ) {
            throw new RuntimeException(
                'La imagen supera las dimensiones permitidas para OCR.'
            );
        }
    }

    /**
     * Ejecutar una herramienta local mediante argumentos
     * separados, sin construir comandos de consola manuales.
     */
    private function runProcess(
        array $command,
        int $timeout,
        float $deadline,
        string $errorMessage
    ): string {

        $this->assertRemainingTime($deadline);

        $remaining = $deadline - microtime(true);

        $effectiveTimeout = min(
            (float) $timeout,
            $remaining
        );

        if ($effectiveTimeout <= 0) {
            throw new RuntimeException(
                'Se superó el tiempo máximo de procesamiento OCR.'
            );
        }

        $process = new Process(
            $command,
            null,
            [
                'LC_ALL' => 'C',
                'LANG' => 'C',
                'OMP_THREAD_LIMIT' => '2',
            ],
            null,
            $effectiveTimeout
        );

        $outputBytes = 0;

        try {

            $process->run(
                function (
                    string $type,
                    string $buffer
                ) use (&$outputBytes): void {

                    $outputBytes += strlen($buffer);

                    if ($outputBytes > 1048576) {
                        throw new RuntimeException(
                            'La herramienta OCR generó demasiada salida.'
                        );
                    }

                }
            );

            if (! $process->isSuccessful()) {
                throw new RuntimeException(
                    $errorMessage
                );
            }

            return $process->getOutput();

        } catch (\Throwable $exception) {

            throw new RuntimeException(
                $errorMessage,
                0,
                $exception
            );

        } finally {

            if ($process->isRunning()) {
                $process->stop(1);
            }

        }
    }

    /**
     * Crear un directorio temporal privado y exclusivo.
     */
    private function createTemporaryDirectory(
        string $requestId
    ): string {

        $root = rtrim(
            (string) config(
                'ocr.tesseract.temporary_path',
                storage_path('app/private/ocr-temporal')
            ),
            '/\\'
        );

        if ($root === '') {
            throw new RuntimeException(
                'La ruta temporal OCR no está configurada.'
            );
        }

        File::ensureDirectoryExists(
            $root,
            0700,
            true
        );

        $resolvedRoot = realpath($root);

        $privateRoot = realpath(
            storage_path('app/private')
        );

        if (
            $resolvedRoot === false
            || $privateRoot === false
        ) {
            throw new RuntimeException(
                'No se pudo resolver la ruta temporal privada.'
            );
        }

        $normalizedRoot = $this->normalizePath(
            $resolvedRoot
        );

        $normalizedPrivate = $this->normalizePath(
            $privateRoot
        );

        if (
            ! str_starts_with(
                $normalizedRoot,
                $normalizedPrivate . '/'
            )
        ) {
            throw new RuntimeException(
                'El almacenamiento temporal OCR debe ser privado.'
            );
        }

        $directory = $resolvedRoot
            . DIRECTORY_SEPARATOR
            . 'ocr_'
            . hash('sha256', $requestId)
            . '_'
            . bin2hex(random_bytes(8));

        if (
            ! mkdir($directory, 0700)
            || ! is_dir($directory)
        ) {
            throw new RuntimeException(
                'No se pudo crear el directorio temporal OCR.'
            );
        }

        return $directory;
    }

    /**
     * Eliminar únicamente el directorio temporal
     * creado para este procesamiento.
     */
    private function removeTemporaryDirectory(
        string $directory
    ): void {

        if (! is_dir($directory)) {
            return;
        }

        $root = realpath(
            (string) config(
                'ocr.tesseract.temporary_path',
                storage_path('app/private/ocr-temporal')
            )
        );

        $resolved = realpath($directory);

        if (
            $root === false
            || $resolved === false
            || is_link($directory)
        ) {
            throw new RuntimeException(
                'No se pudo validar el directorio temporal OCR.'
            );
        }

        if (
            $this->normalizePath(dirname($resolved))
                !== $this->normalizePath($root)
            || preg_match(
                '/^ocr_[a-f0-9]{64}_[a-f0-9]{16}$/D',
                basename($resolved)
            ) !== 1
        ) {
            throw new RuntimeException(
                'La ruta temporal OCR no es válida.'
            );
        }

        if (! File::deleteDirectory($resolved)) {
            throw new RuntimeException(
                'No se pudieron eliminar los archivos temporales OCR.'
            );
        }
    }

    /**
     * Normalizar rutas para comparaciones seguras.
     */
    private function normalizePath(
        string $path
    ): string {

        $path = rtrim(
            str_replace('\\', '/', $path),
            '/'
        );

        if (PHP_OS_FAMILY === 'Windows') {
            return strtolower($path);
        }

        return $path;
    }

    /**
     * Obtener un ejecutable configurado.
     */
    private function executable(
        string $key
    ): string {

        $value = trim(
            (string) config(
                'ocr.tesseract.' . $key
            )
        );

        if (
            $value === ''
            || str_contains($value, "\0")
        ) {
            throw new RuntimeException(
                'Un ejecutable OCR no está configurado.'
            );
        }

        if (
            str_contains($value, '/')
            || str_contains($value, '\\')
        ) {

            $resolved = realpath($value);

            if (
                $resolved === false
                || ! is_file($resolved)
            ) {
                throw new RuntimeException(
                    'No se encontró un ejecutable OCR configurado.'
                );
            }

            return $resolved;

        }

        if (
            preg_match(
                '/^[a-zA-Z0-9_.-]+$/D',
                $value
            ) !== 1
        ) {
            throw new RuntimeException(
                'El nombre del ejecutable OCR no es válido.'
            );
        }

        return $value;
    }

    /**
     * Idiomas de reconocimiento configurados.
     */
    private function language(): string
    {
        $language = trim(
            (string) config(
                'ocr.tesseract.language',
                'spa'
            )
        );

        if (
            preg_match(
                '/^[a-zA-Z0-9_]+(?:\+[a-zA-Z0-9_]+)*$/D',
                $language
            ) !== 1
        ) {
            throw new RuntimeException(
                'La configuración de idiomas OCR no es válida.'
            );
        }

        return $language;
    }

    /**
     * Validar los modelos de reconocimiento instalados.
     */
    private function tessdataPath(): string
    {
        $path = realpath(
            (string) config(
                'ocr.tesseract.tessdata_path'
            )
        );

        if ($path === false || ! is_dir($path)) {
            throw new RuntimeException(
                'No se encontró el directorio de idiomas de Tesseract.'
            );
        }

        foreach (
            explode('+', $this->language())
            as $language
        ) {

            $model = $path
                . DIRECTORY_SEPARATOR
                . $language
                . '.traineddata';

            if (
                ! is_file($model)
                || ! is_readable($model)
            ) {
                throw new RuntimeException(
                    'No se encontró un modelo de idioma requerido por OCR.'
                );
            }

        }

        return $path;
    }

    /**
     * Obtener un parámetro entero dentro de límites seguros.
     */
    private function integerConfig(
        string $key,
        int $default,
        int $minimum,
        int $maximum
    ): int {

        $value = config(
            'ocr.tesseract.' . $key,
            $default
        );

        if (
            filter_var(
                $value,
                FILTER_VALIDATE_INT
            ) === false
        ) {
            throw new RuntimeException(
                'Un parámetro numérico OCR no es válido.'
            );
        }

        $value = (int) $value;

        if (
            $value < $minimum
            || $value > $maximum
        ) {
            throw new RuntimeException(
                'Un parámetro OCR está fuera de los límites permitidos.'
            );
        }

        return $value;
    }

    /**
     * Controlar el tiempo total de procesamiento.
     */
    private function assertRemainingTime(
        float $deadline
    ): void {

        if (microtime(true) >= $deadline) {
            throw new RuntimeException(
                'Se superó el tiempo máximo de procesamiento OCR.'
            );
        }
    }

    /**
     * Verificar que Tesseract se encuentra habilitado.
     */
    private function assertEnabled(): void
    {
        if (config('ocr.driver') !== 'tesseract') {
            throw new RuntimeException(
                'Tesseract OCR no se encuentra habilitado.'
            );
        }
    }
}