<?php

namespace App\Services\Ocr\Providers;

use App\Services\Ocr\Contracts\OcrProviderInterface;
use RuntimeException;

class DisabledOcrProvider implements OcrProviderInterface
{
    /**
     * Identificador del proveedor.
     */
    public function name(): string
    {
        return 'disabled';
    }

    /**
     * Impedir el procesamiento cuando el OCR
     * se encuentre deshabilitado.
     */
    public function start(
        string $absolutePath,
        string $mimeType,
        string $requestId
    ): array {

        throw new RuntimeException(
            'El servicio OCR se encuentra deshabilitado. '
            . 'Puede continuar con el registro manual '
            . 'de la información documental.'
        );
    }

    /**
     * No existen operaciones OCR disponibles
     * mientras el proveedor esté deshabilitado.
     */
    public function poll(array $operation): array
    {
        throw new RuntimeException(
            'No es posible consultar operaciones OCR '
            . 'porque el servicio está deshabilitado.'
        );
    }

    /**
     * El proveedor deshabilitado no genera
     * recursos temporales.
     */
    public function cleanup(array $operation): void
    {
        // No existen recursos externos que eliminar.
    }
}