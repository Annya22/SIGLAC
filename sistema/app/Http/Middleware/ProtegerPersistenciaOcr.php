<?php

namespace App\Http\Middleware;

use App\Models\Digitalizacion;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ProtegerPersistenciaOcr
{
    /*
    |--------------------------------------------------------------------------
    | Proteger información documental persistida
    |--------------------------------------------------------------------------
    */

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $digitalizacion = $request->route(
            'digitalizacion'
        );

        if (
            !$digitalizacion instanceof Digitalizacion
        ) {

            abort(
                404,
                'La digitalización no existe.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Bloqueo transaccional
        |--------------------------------------------------------------------------
        */

        return DB::transaction(
            function () use (
                $request,
                $next,
                $digitalizacion
            ): Response {

                $documento = Digitalizacion::query()
                    ->whereKey($digitalizacion->id)
                    ->lockForUpdate()
                    ->first();

                if (!$documento) {

                    abort(
                        404,
                        'La digitalización no existe.'
                    );

                }

                /*
                |--------------------------------------------------------------------------
                | Obtener información documental
                |--------------------------------------------------------------------------
                */

                $datos = $documento->datos_extraidos;

                /*
                |--------------------------------------------------------------------------
                | Proteger información con formato inesperado
                |--------------------------------------------------------------------------
                */

                if (
                    $datos !== null
                    && !is_array($datos)
                ) {

                    return $this->rechazar(

                        $request,

                        'La información documental tiene un formato '
                        . 'inválido y requiere verificación.'

                    );

                }

                $datos = $datos ?? [];

                /*
                |--------------------------------------------------------------------------
                | Proteger documentos definitivamente validados
                |--------------------------------------------------------------------------
                */

                if (
                    $documento->estado_revision === 'validado'
                    || array_key_exists(
                        'cierre_documental',
                        $datos
                    )
                ) {

                    return $this->rechazar(

                        $request,

                        'El documento fue validado definitivamente. '
                        . 'No se permite realizar esta modificación.'

                    );

                }

                /*
                |--------------------------------------------------------------------------
                | Proteger persistencia académica
                |--------------------------------------------------------------------------
                */

                if (
                    array_key_exists(
                        'persistencia_academica',
                        $datos
                    )
                ) {

                    return $this->rechazar(

                        $request,

                        'La información académica ya fue almacenada. '
                        . 'No se permite realizar esta modificación.'

                    );

                }

                /*
                |--------------------------------------------------------------------------
                | Actualizar parámetro de la ruta
                |--------------------------------------------------------------------------
                */

                $request->route()->setParameter(

                    'digitalizacion',

                    $documento

                );

                /*
                |--------------------------------------------------------------------------
                | Continuar operación autorizada
                |--------------------------------------------------------------------------
                */

                return $next($request);

            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Respuesta de protección documental
    |--------------------------------------------------------------------------
    */

    private function rechazar(
        Request $request,
        string $mensaje
    ): Response {

        if ($request->expectsJson()) {

            return response()->json([

                'correcto' => false,

                'mensaje' => $mensaje,

            ], 409)->header(
                'Cache-Control',
                'no-store, private'
            );

        }

        abort(
            409,
            $mensaje
        );
    }
}