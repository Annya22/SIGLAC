<?php

namespace App\Services\Ocr\Providers;

use App\Services\Ocr\Contracts\OcrProviderInterface;
use Aws\S3\S3Client;
use Aws\Textract\TextractClient;
use RuntimeException;

class TextractOcrProvider implements OcrProviderInterface
{
    private ?TextractClient $textract = null;

    private ?S3Client $s3 = null;

    private const MAX_SYNC_BYTES = 5_000_000;

    private const MAX_IMAGE_BYTES = 10_000_000;

    private const MAX_PDF_BYTES = 20 * 1024 * 1024;

    private const MAX_RESULT_BLOCKS = 30000;

    /**
     * Identificador del proveedor OCR.
     */
    public function name(): string
    {
        return 'textract';
    }

    /**
     * Iniciar el procesamiento documental.
     */
    public function start(
        string $absolutePath,
        string $mimeType,
        string $requestId
    ): array {

        $this->assertEnabled();

        $size = $this->validateDocument(
            $absolutePath,
            $mimeType
        );

        if (trim($requestId) === '') {
            throw new RuntimeException(
                'El identificador del procesamiento OCR es obligatorio.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Procesamiento síncrono de imágenes pequeñas
        |--------------------------------------------------------------------------
        */

        if (
            in_array($mimeType, ['image/jpeg', 'image/png'], true)
            && $size <= self::MAX_SYNC_BYTES
        ) {
            return $this->analyzeImage($absolutePath);
        }

        /*
        |--------------------------------------------------------------------------
        | Procesamiento asíncrono
        |--------------------------------------------------------------------------
        |
        | Los PDF y las imágenes de mayor tamaño
        | se procesan mediante almacenamiento temporal en S3.
        |
        */

        return $this->startAsync(
            $absolutePath,
            $mimeType,
            $requestId
        );
    }

    /**
     * Analizar una imagen directamente.
     */
    private function analyzeImage(string $absolutePath): array
    {
        $bytes = file_get_contents($absolutePath);

        if ($bytes === false) {
            throw new RuntimeException(
                'No se pudo leer el documento original.'
            );
        }

        $response = $this->textractClient()->analyzeDocument([
            'Document' => [
                'Bytes' => $bytes,
            ],
            'FeatureTypes' => $this->featureTypes(),
        ])->toArray();

        $blocks = $response['Blocks'] ?? [];

        $this->validateBlockCount(count($blocks));

        return [
            'status' => 'completed',
            'operation' => null,
            'result' => [
                'Blocks' => $blocks,
                'DocumentMetadata' =>
                    $response['DocumentMetadata'] ?? [],
                'AnalyzeDocumentModelVersion' =>
                    $response['AnalyzeDocumentModelVersion'] ?? null,
                'Warnings' => $response['Warnings'] ?? [],
                'JobStatus' => 'SUCCEEDED',
            ],
        ];
    }

    /**
     * Iniciar un trabajo asíncrono.
     */
    private function startAsync(
        string $absolutePath,
        string $mimeType,
        string $requestId
    ): array {

        $bucket = $this->bucket();

        $prefix = $this->prefix();

        $extension = match ($mimeType) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => throw new RuntimeException(
                'Formato documental no admitido.'
            ),
        };

        /*
        |--------------------------------------------------------------------------
        | Identificador de procesamiento
        |--------------------------------------------------------------------------
        |
        | Se utiliza un token estable por intento
        | para evitar iniciar repetidamente
        | el mismo trabajo asíncrono.
        |
        */

        $token = hash('sha256', $requestId);

        $key = $prefix . '/' . $token . '.' . $extension;

        /*
        |--------------------------------------------------------------------------
        | Cargar archivo temporal a Amazon S3
        |--------------------------------------------------------------------------
        */

        $this->s3Client()->putObject([
            'Bucket' => $bucket,
            'Key' => $key,
            'SourceFile' => $absolutePath,
            'ContentType' => $mimeType,
            'ServerSideEncryption' => 'AES256',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Iniciar análisis documental
        |--------------------------------------------------------------------------
        */

        $response = $this->textractClient()
            ->startDocumentAnalysis([
                'DocumentLocation' => [
                    'S3Object' => [
                        'Bucket' => $bucket,
                        'Name' => $key,
                    ],
                ],
                'FeatureTypes' => $this->featureTypes(),
                'ClientRequestToken' => $token,
            ])->toArray();

        $jobId = $response['JobId'] ?? null;

        if (! is_string($jobId) || $jobId === '') {
            throw new RuntimeException(
                'Amazon Textract no devolvió un identificador de trabajo.'
            );
        }

        return [
            'status' => 'processing',

            'operation' => [
                'provider' => $this->name(),
                'job_id' => $jobId,
                'bucket' => $bucket,
                'key' => $key,
                'region' => $this->region(),
                'request_token' => $token,
                'started_at' => now()->toIso8601String(),
            ],

            'result' => null,
        ];
    }

    /**
     * Consultar un trabajo asíncrono.
     */
    public function poll(array $operation): array
    {
        $this->assertEnabled();

        $this->validateOperation($operation);

        $parameters = [
            'JobId' => $operation['job_id'],
            'MaxResults' => 1000,
        ];

        $response = $this->textractClient()
            ->getDocumentAnalysis($parameters)
            ->toArray();

        $jobStatus = $response['JobStatus'] ?? 'UNKNOWN';

        /*
        |--------------------------------------------------------------------------
        | Trabajo todavía en procesamiento
        |--------------------------------------------------------------------------
        */

        if ($jobStatus === 'IN_PROGRESS') {
            return [
                'status' => 'processing',
                'operation' => $operation,
                'result' => null,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Trabajo fallido o parcialmente completado
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                $jobStatus,
                ['FAILED', 'PARTIAL_SUCCESS'],
                true
            )
        ) {
            return [
                'status' => 'failed',

                'operation' => $operation,

                'result' => [
                    'JobStatus' => $jobStatus,

                    'StatusMessage' =>
                        $response['StatusMessage']
                        ?? 'El análisis documental no finalizó correctamente.',

                    'Warnings' =>
                        $response['Warnings'] ?? [],
                ],
            ];
        }

        if ($jobStatus !== 'SUCCEEDED') {
            throw new RuntimeException(
                'Amazon Textract devolvió un estado no reconocido.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Recuperar resultados completos
        |--------------------------------------------------------------------------
        |
        | Textract puede devolver los resultados
        | en varias respuestas paginadas.
        |
        */

        $blocks = $response['Blocks'] ?? [];

        $metadata = $response['DocumentMetadata'] ?? [];

        $modelVersion =
            $response['AnalyzeDocumentModelVersion'] ?? null;

        $warnings = $response['Warnings'] ?? [];

        $nextToken = $response['NextToken'] ?? null;

        $seenTokens = [];

        $this->validateBlockCount(count($blocks));

        while (! empty($nextToken)) {

            if (isset($seenTokens[$nextToken])) {
                throw new RuntimeException(
                    'Se detectó una paginación repetida en Textract.'
                );
            }

            $seenTokens[$nextToken] = true;

            $page = $this->textractClient()
                ->getDocumentAnalysis([
                    'JobId' => $operation['job_id'],
                    'MaxResults' => 1000,
                    'NextToken' => $nextToken,
                ])->toArray();

            if (($page['JobStatus'] ?? null) !== 'SUCCEEDED') {
                throw new RuntimeException(
                    'No se pudieron recuperar todos los resultados OCR.'
                );
            }

            $pageBlocks = $page['Blocks'] ?? [];

            $this->validateBlockCount(
                count($blocks) + count($pageBlocks)
            );

            foreach ($pageBlocks as $block) {
                $blocks[] = $block;
            }

            foreach ($page['Warnings'] ?? [] as $warning) {
                $warnings[] = $warning;
            }

            $nextToken = $page['NextToken'] ?? null;
        }

        return [
            'status' => 'completed',

            'operation' => $operation,

            'result' => [
                'Blocks' => $blocks,
                'DocumentMetadata' => $metadata,
                'AnalyzeDocumentModelVersion' => $modelVersion,
                'Warnings' => $warnings,
                'JobStatus' => 'SUCCEEDED',
            ],
        ];
    }

    /**
     * Eliminar los recursos temporales de S3.
     *
     * Este método debe invocarse después de
     * almacenar los resultados correspondientes.
     */
    public function cleanup(array $operation): void
    {
        if ($operation === []) {
            return;
        }

        $this->assertEnabled();

        $this->validateOperation($operation);

        if (
            ! config(
                'ocr.textract.delete_after_processing',
                true
            )
        ) {
            return;
        }

        $this->s3Client()->deleteObject([
            'Bucket' => $operation['bucket'],
            'Key' => $operation['key'],
        ]);
    }

    /**
     * Validar el documento local.
     */
    private function validateDocument(
        string $absolutePath,
        string $mimeType
    ): int {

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
            [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ]
        );

        if (
            ! in_array($mimeType, $allowed, true)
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
                'El formato del documento no está permitido.'
            );
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);

        $detectedMime = $fileInfo->file($absolutePath);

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

        $limit = $mimeType === 'application/pdf'
            ? self::MAX_PDF_BYTES
            : self::MAX_IMAGE_BYTES;

        if ($size > $limit) {
            throw new RuntimeException(
                'El documento supera el tamaño permitido para OCR.'
            );
        }

        return $size;
    }

    /**
     * Validar los datos de una operación asíncrona.
     */
    private function validateOperation(array $operation): void
    {
        foreach (
            [
                'provider',
                'job_id',
                'bucket',
                'key',
                'region',
                'request_token',
            ] as $field
        ) {
            if (
                ! isset($operation[$field])
                || ! is_string($operation[$field])
                || trim($operation[$field]) === ''
            ) {
                throw new RuntimeException(
                    'La operación OCR contiene datos incompletos.'
                );
            }
        }

        if (
            $operation['provider'] !== $this->name()
            || $operation['bucket'] !== $this->bucket()
            || $operation['region'] !== $this->region()
        ) {
            throw new RuntimeException(
                'La operación no corresponde a la configuración OCR actual.'
            );
        }

        $token = $operation['request_token'];

        if (
            preg_match('/^[a-f0-9]{64}$/D', $token) !== 1
        ) {
            throw new RuntimeException(
                'El identificador de la operación no es válido.'
            );
        }

        $expectedKeys = [
            $this->prefix() . '/' . $token . '.pdf',
            $this->prefix() . '/' . $token . '.jpg',
            $this->prefix() . '/' . $token . '.png',
        ];

        if (
            ! in_array(
                $operation['key'],
                $expectedKeys,
                true
            )
        ) {
            throw new RuntimeException(
                'La ruta temporal de la operación no es válida.'
            );
        }
    }

    /**
     * Limitar el volumen de resultados
     * para proteger los recursos del servidor.
     */
    private function validateBlockCount(int $count): void
    {
        if ($count > self::MAX_RESULT_BLOCKS) {
            throw new RuntimeException(
                'El documento contiene demasiados bloques OCR. '
                . 'Divida el documento en archivos más pequeños.'
            );
        }
    }

    /**
     * Verificar que el proveedor está habilitado.
     */
    private function assertEnabled(): void
    {
        if (config('ocr.driver') !== 'textract') {
            throw new RuntimeException(
                'Amazon Textract no se encuentra habilitado.'
            );
        }
    }

    /**
     * Tipos de análisis admitidos.
     */
    private function featureTypes(): array
    {
        $features = config(
            'ocr.textract.feature_types',
            ['TABLES', 'FORMS']
        );

        if (
            ! is_array($features)
            || $features === []
            || array_diff($features, ['TABLES', 'FORMS']) !== []
        ) {
            throw new RuntimeException(
                'La configuración de características OCR no es válida.'
            );
        }

        return array_values(array_unique($features));
    }

    /**
     * Región de AWS.
     */
    private function region(): string
    {
        $region = trim(
            (string) config(
                'ocr.textract.region',
                'us-east-1'
            )
        );

        if ($region === '') {
            throw new RuntimeException(
                'No se ha configurado la región de AWS.'
            );
        }

        return $region;
    }

    /**
     * Bucket temporal de S3.
     */
    private function bucket(): string
    {
        $bucket = trim(
            (string) config('ocr.textract.bucket')
        );

        if ($bucket === '') {
            throw new RuntimeException(
                'No se ha configurado el bucket temporal de Amazon S3.'
            );
        }

        return $bucket;
    }

    /**
     * Prefijo reservado para documentos OCR.
     */
    private function prefix(): string
    {
        $prefix = trim(
            (string) config(
                'ocr.textract.prefix',
                'siglac/ocr'
            ),
            '/'
        );

        if (
            $prefix === ''
            || preg_match(
                '/^[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*$/D',
                $prefix
            ) !== 1
        ) {
            throw new RuntimeException(
                'El prefijo de almacenamiento OCR no es válido.'
            );
        }

        return $prefix;
    }

    /**
     * Configuración común de los clientes AWS.
     *
     * Las credenciales serán obtenidas mediante
     * la cadena de proveedores del SDK.
     */
    private function clientOptions(): array
    {
        return [
            'version' => 'latest',

            'region' => $this->region(),

            'retries' => 0,

            'http' => [
                'connect_timeout' => (float) config(
                    'ocr.textract.connect_timeout',
                    10
                ),

                'timeout' => (float) config(
                    'ocr.textract.timeout',
                    60
                ),
            ],
        ];
    }

    /**
     * Crear el cliente Textract únicamente
     * cuando se necesita utilizarlo.
     */
    private function textractClient(): TextractClient
    {
        if ($this->textract === null) {
            $this->textract = new TextractClient(
                $this->clientOptions()
            );
        }

        return $this->textract;
    }

    /**
     * Crear el cliente S3 únicamente
     * cuando se necesita utilizarlo.
     */
    private function s3Client(): S3Client
    {
        if ($this->s3 === null) {
            $this->s3 = new S3Client(
                $this->clientOptions()
            );
        }

        return $this->s3;
    }
}