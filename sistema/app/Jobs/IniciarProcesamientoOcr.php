<?php

namespace App\Jobs;

use App\Models\ProcesamientoOcr;
use App\Services\Ocr\OcrProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class IniciarProcesamientoOcr implements ShouldQueue
{
    use Queueable;

    /*
    |--------------------------------------------------------------------------
    | Configuración del trabajo
    |--------------------------------------------------------------------------
    */

    public int $tries = 3;

    public int $timeout = 2400;

    public bool $failOnTimeout = true;

    /*
    |--------------------------------------------------------------------------
    | Identificador del procesamiento
    |--------------------------------------------------------------------------
    */

    public function __construct(
        public int $procesamientoId
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Protección contra ejecución simultánea
    |--------------------------------------------------------------------------
    */

    public function middleware(): array
    {
        return [

            (new WithoutOverlapping(
                'siglac-ocr-' . $this->procesamientoId
            ))
                ->shared()
                ->releaseAfter(60)
                ->expireAfter(3600),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Ejecutar procesamiento
    |--------------------------------------------------------------------------
    */

    public function handle(
        OcrProcessingService $service
    ): void {

        $service->iniciar(
            $this->procesamientoId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Manejar fallo definitivo del trabajo
    |--------------------------------------------------------------------------
    */

    public function failed(
        ?Throwable $exception
    ): void {

        app(OcrProcessingService::class)->fallar(

            $this->procesamientoId,

            'El trabajo de inicio OCR no pudo finalizar. '
            . 'Revise el estado del procesamiento.',

            null,

            false,

            [
                ProcesamientoOcr::ESTADO_PENDIENTE,
                ProcesamientoOcr::ESTADO_INICIANDO,
            ]
        );
    }
}
