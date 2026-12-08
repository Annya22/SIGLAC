<?php

namespace App\Services\Ocr\Contracts;

interface OcrProviderInterface
{
    /**
     * Identificador del proveedor OCR.
     */
    public function name(): string;

    /**
     * Iniciar el procesamiento de un documento.
     *
     * El archivo original permanece almacenado
     * en el entorno local de SIGLAC.
     *
     * @param string $absolutePath Ruta absoluta del archivo.
     * @param string $mimeType Tipo MIME del documento.
     * @param string $requestId Identificador único del intento.
     *
     * @return array{
     *     status: string,
     *     operation: array|null,
     *     result: array|null
     * }
     */
    public function start(
        string $absolutePath,
        string $mimeType,
        string $requestId
    ): array;

    /**
     * Consultar el estado de una operación asíncrona.
     *
     * @param array $operation Datos de la operación.
     *
     * @return array{
     *     status: string,
     *     operation: array|null,
     *     result: array|null
     * }
     */
    public function poll(array $operation): array;

    /**
     * Liberar los recursos temporales utilizados
     * durante el procesamiento.
     *
     * Debe ejecutarse cuando la operación haya
     * finalizado y sus resultados estén almacenados,
     * o cuando corresponda limpiar una operación fallida.
     *
     * No debe eliminar el documento original de SIGLAC.
     */
    public function cleanup(array $operation): void;
}