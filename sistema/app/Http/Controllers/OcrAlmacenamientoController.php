<?php

namespace App\Http\Controllers;

use App\Http\Requests\OcrAlmacenamientoRequest;
use App\Models\Digitalizacion;
use App\Services\Ocr\OcrPersistenciaAcademicaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class OcrAlmacenamientoController extends Controller
{
    public function __construct(
        private OcrPersistenciaAcademicaService $persistencia
    ) {
    }

    public function store(
        OcrAlmacenamientoRequest $request,
        Digitalizacion $digitalizacion
    ): JsonResponse {

        $datos = $request->validated();

        try {

            $resultado = $this->persistencia->almacenar(
                $digitalizacion,
                $datos['revision_version'],
                $request->seleccionNormalizada(),
                $request->user()
            );

            return response()->json([

                'correcto' => true,

                'mensaje' =>
                    'La información académica fue almacenada correctamente.',

                'resultado' => $resultado,

            ], 201)->header(
                'Cache-Control',
                'no-store, private'
            );

        } catch (DomainException $e) {

            return response()->json([

                'correcto' => false,

                'mensaje' => $e->getMessage(),

            ], 422)->header(
                'Cache-Control',
                'no-store, private'
            );

        } catch (Throwable $e) {

            Log::error(
                'Error durante el almacenamiento académico OCR.',
                [
                    'digitalizacion_id' =>
                        $digitalizacion->getKey(),

                    'usuario_id' =>
                        $request->user()?->getKey(),

                    'tipo_excepcion' =>
                        get_class($e),
                ]
            );

            return response()->json([

                'correcto' => false,

                'mensaje' =>
                    'No fue posible completar el almacenamiento académico. '
                    . 'Consulte el estado del documento antes de volver a intentarlo.',

            ], 500)->header(
                'Cache-Control',
                'no-store, private'
            );

        }

    }
}