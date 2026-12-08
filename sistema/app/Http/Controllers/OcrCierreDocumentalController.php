<?php

namespace App\Http\Controllers;

use App\Http\Requests\OcrCierreDocumentalRequest;
use App\Models\Digitalizacion;
use App\Services\Ocr\OcrCierreDocumentalService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class OcrCierreDocumentalController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Dependencias
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private OcrCierreDocumentalService $cierre
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Ejecutar cierre documental definitivo
    |--------------------------------------------------------------------------
    */

    public function store(
        OcrCierreDocumentalRequest $request,
        Digitalizacion $digitalizacion
    ): JsonResponse {

        $datos = $request->validated();

        try {

            /*
            |--------------------------------------------------------------------------
            | Ejecutar servicio transaccional
            |--------------------------------------------------------------------------
            */

            $resultado = $this->cierre->cerrar(

                $digitalizacion,

                $datos['revision_version'],

                $request->user(),

                $request->observacionNormalizada()

            );

            /*
            |--------------------------------------------------------------------------
            | Respuesta satisfactoria
            |--------------------------------------------------------------------------
            */

            return response()->json([

                'correcto' => true,

                'mensaje' =>
                    'El documento fue validado y cerrado correctamente.',

                'resultado' =>
                    $resultado,

            ], 200)->header(
                'Cache-Control',
                'no-store, private'
            );

        } catch (DomainException $exception) {

            /*
            |--------------------------------------------------------------------------
            | Incumplimiento de reglas documentales
            |--------------------------------------------------------------------------
            */

            return response()->json([

                'correcto' => false,

                'mensaje' =>
                    $exception->getMessage(),

            ], 422)->header(
                'Cache-Control',
                'no-store, private'
            );

        } catch (Throwable $exception) {

            /*
            |--------------------------------------------------------------------------
            | Registrar error técnico sin exponer información sensible
            |--------------------------------------------------------------------------
            */

            Log::error(
                'Error durante el cierre documental OCR.',
                [

                    'digitalizacion_id' =>
                        $digitalizacion->id,

                    'usuario_id' =>
                        $request->user()?->id,

                    'tipo_excepcion' =>
                        get_class($exception),

                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Respuesta de error controlada
            |--------------------------------------------------------------------------
            */

            return response()->json([

                'correcto' => false,

                'mensaje' =>
                    'No fue posible verificar el resultado '
                    . 'del cierre documental. '
                    . 'Consulte el estado del documento '
                    . 'antes de intentar nuevamente.',

            ], 500)->header(
                'Cache-Control',
                'no-store, private'
            );

        }
    }
}