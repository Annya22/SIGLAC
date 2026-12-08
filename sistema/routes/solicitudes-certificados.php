<?php

use App\Http\Controllers\SolicitudCertificadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Integración de solicitudes con certificados históricos
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'usuario.activo',
    'permiso:solicitudes.ver',
    'permiso:certificados.ver',
])
    ->prefix('solicitudes/{solicitud}/certificados')
    ->name('solicitudes.certificados.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Consulta y búsqueda de certificados históricos
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [SolicitudCertificadoController::class, 'index']
        )
            ->name('index');

        /*
        |--------------------------------------------------------------------------
        | Vinculación y desvinculación de certificados
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permiso:solicitudes.vincular_documentos'
        )->group(function () {

            Route::post(
                '/',
                [SolicitudCertificadoController::class, 'store']
            )
                ->name('store');

            Route::patch(
                '/{solicitudCertificado}/desvincular',
                [SolicitudCertificadoController::class, 'desvincular']
            )
                ->name('desvincular');

        });
    });