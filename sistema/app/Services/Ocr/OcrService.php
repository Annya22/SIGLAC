<?php

namespace App\Services\Ocr;

use App\Services\Ocr\Contracts\OcrProviderInterface;
use App\Services\Ocr\Providers\DisabledOcrProvider;
use App\Services\Ocr\Providers\TesseractOcrProvider;
use App\Services\Ocr\Providers\TextractOcrProvider;
use RuntimeException;

class OcrService
{
    /**
     * Obtener el identificador del proveedor configurado.
     */
    public function driver(): string
    {
        return (string) config(
            'ocr.driver',
            'disabled'
        );
    }

    /**
     * Verificar si el reconocimiento OCR está habilitado.
     *
     * Esto no comprueba la disponibilidad de los ejecutables
     * locales ni las credenciales de AWS.
     */
    public function isEnabled(): bool
    {
        return in_array(
            $this->driver(),
            [
                'tesseract',
                'textract',
            ],
            true
        );
    }

    /**
     * Resolver el proveedor OCR correspondiente.
     *
     * Los nuevos motores OCR podrán incorporarse
     * sin modificar los controladores del sistema.
     */
    public function provider(): OcrProviderInterface
    {
        return match ($this->driver()) {

            'disabled' => app(
                DisabledOcrProvider::class
            ),

            'tesseract' => app(
                TesseractOcrProvider::class
            ),

            'textract' => app(
                TextractOcrProvider::class
            ),

            default => throw new RuntimeException(
                'El proveedor OCR configurado no es compatible.'
            ),
        };
    }

    /**
     * Obtener información general del servicio.
     *
     * No incluye credenciales ni realiza peticiones
     * a servicios externos.
     */
    public function configuration(): array
    {
        return [
            'driver' => $this->driver(),

            'enabled' => $this->isEnabled(),

            'minimum_confidence' => (int) config(
                'ocr.minimum_confidence',
                80
            ),

            'allowed_mime_types' => config(
                'ocr.allowed_mime_types',
                []
            ),
        ];
    }

    /**
     * Iniciar el procesamiento de un documento.
     */
    public function start(
        string $absolutePath,
        string $mimeType,
        string $requestId
    ): array {

        return $this->provider()->start(
            $absolutePath,
            $mimeType,
            $requestId
        );
    }

    /**
     * Consultar el estado de un procesamiento.
     */
    public function poll(array $operation): array
    {
        $provider = $this->provider();

        $this->validateProvider(
            $provider,
            $operation
        );

        return $provider->poll($operation);
    }

    /**
     * Liberar recursos temporales.
     */
    public function cleanup(array $operation): void
    {
        if ($operation === []) {
            return;
        }

        $provider = $this->provider();

        $this->validateProvider(
            $provider,
            $operation
        );

        $provider->cleanup($operation);
    }

    /**
     * Comprobar que la operación corresponde
     * al proveedor actualmente seleccionado.
     */
    private function validateProvider(
        OcrProviderInterface $provider,
        array $operation
    ): void {

        if (
            ($operation['provider'] ?? null)
            !== $provider->name()
        ) {
            throw new RuntimeException(
                'El proveedor de la operación OCR no coincide '
                . 'con el proveedor configurado actualmente.'
            );
        }
    }
}