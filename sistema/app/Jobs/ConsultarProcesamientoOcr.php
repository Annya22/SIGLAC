<?php

namespace App\Jobs;

use App\Models\ProcesamientoOcr;
use App\Services\Ocr\OcrProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class ConsultarProcesamientoOcr implements ShouldQueue
{
    use Queueable;

    /*
    |--------------------------------------------------------------------------
    | Configuración del trabajo
    |--------------------------------------------------------------------------
    |
    | El trabajo puede liberarse nuevamente a la cola
    | mientras Amazon Textract realiza el reconocimiento.
    |
    */

    public int $tries = 300;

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
    | Consultar resultados del proveedor
    |--------------------------------------------------------------------------
    */

    public function handle(
        OcrProcessingService $service
    ): void {

        $segundos = $service->consultar(
            $this->procesamientoId
        );

        /*
        | Si el procesamiento continúa activo,
        | se programa nuevamente su consulta.
        |
        | Si el resultado es null, el trabajo
        | ha finalizado o no requiere otra consulta.
        */

        if ($segundos !== null) {

            $this->release(
                max(1, $segundos)
            );
        }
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

            'No se pudo finalizar el seguimiento '
            . 'del procesamiento OCR.',

            null,

            false,

            [
                ProcesamientoOcr::ESTADO_PROCESANDO,
            ]
        );
    }
}
