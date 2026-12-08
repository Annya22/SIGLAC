<?php

use App\Http\Controllers\DigitalizacionController;
use App\Http\Controllers\OcrAlmacenamientoController;
use App\Http\Controllers\OcrAutocompletadoController;
use App\Http\Controllers\OcrCierreDocumentalController;
use App\Http\Controllers\OcrConfirmacionAcademicaController;
use App\Http\Controllers\OcrRevisionController;
use App\Http\Middleware\ProtegerPersistenciaOcr;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de digitalización y procesamiento OCR
|--------------------------------------------------------------------------
*/

Route::middleware([

    'auth',

    'usuario.activo',

    'permiso:digitalizaciones.ver',

])
    ->prefix('digitalizaciones')
    ->name('digitalizaciones.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Estado del procesamiento OCR
        |--------------------------------------------------------------------------
        */

        Route::get(

            '/{digitalizacion}/ocr',

            [
                DigitalizacionController::class,
                'estadoOcr',
            ]

        )->name('ocr.estado');

        /*
        |--------------------------------------------------------------------------
        | Inicio del procesamiento OCR
        |--------------------------------------------------------------------------
        */

        Route::post(

            '/{digitalizacion}/ocr',

            [
                DigitalizacionController::class,
                'iniciarOcr',
            ]

        )->middleware([

            'permiso:digitalizaciones.procesar_ocr',

            ProtegerPersistenciaOcr::class,

        ])->name('ocr.iniciar');

        /*
        |--------------------------------------------------------------------------
        | Revisión documental
        |--------------------------------------------------------------------------
        */

        Route::get(

            '/{digitalizacion}/ocr/revision',

            [
                OcrRevisionController::class,
                'show',
            ]

        )->middleware(

            'permiso:digitalizaciones.revisar'

        )->name('ocr.revision');

        /*
        |--------------------------------------------------------------------------
        | Actualización de la revisión documental
        |--------------------------------------------------------------------------
        */

        Route::put(

            '/{digitalizacion}/ocr/revision',

            [
                OcrRevisionController::class,
                'update',
            ]

        )->middleware([

            'permiso:digitalizaciones.revisar',

            ProtegerPersistenciaOcr::class,

        ])->name('ocr.revision.update');

        /*
        |--------------------------------------------------------------------------
        | Autocompletado académico
        |--------------------------------------------------------------------------
        */

        Route::get(

            '/{digitalizacion}/ocr/autocompletado',

            [
                OcrAutocompletadoController::class,
                'show',
            ]

        )->middleware(

            'permiso:digitalizaciones.revisar'

        )->name('ocr.autocompletado');

        /*
        |--------------------------------------------------------------------------
        | Confirmación y persistencia académica
        |--------------------------------------------------------------------------
        */

        Route::middleware([

            'permiso:digitalizaciones.revisar',

            'permiso:estudiantes.ver',

        ])->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Interfaz de confirmación académica
            |--------------------------------------------------------------------------
            */

            Route::get(

                '/{digitalizacion}/ocr/confirmacion',

                [
                    OcrConfirmacionAcademicaController::class,
                    'show',
                ]

            )->name('ocr.confirmacion');

            /*
            |--------------------------------------------------------------------------
            | Consulta de catálogos académicos
            |--------------------------------------------------------------------------
            */

            Route::get(

                '/{digitalizacion}/ocr/confirmacion/catalogos/{catalogo}',

                [
                    OcrConfirmacionAcademicaController::class,
                    'catalogo',
                ]

            )->where(

                'catalogo',

                'instituciones|niveles|grados|estudiantes|ubicaciones|tipos-acta|asignaturas|cursos-desaprobados'

            )->middleware(

                'throttle:120,1'

            )->name('ocr.confirmacion.catalogo');

            /*
            |--------------------------------------------------------------------------
            | Validación académica preliminar
            |--------------------------------------------------------------------------
            */

            Route::post(

                '/{digitalizacion}/ocr/confirmacion/validar',

                [
                    OcrConfirmacionAcademicaController::class,
                    'validar',
                ]

            )->middleware([

                'throttle:20,1',

                ProtegerPersistenciaOcr::class,

            ])->name('ocr.confirmacion.validar');

            /*
            |--------------------------------------------------------------------------
            | Almacenamiento académico definitivo
            |--------------------------------------------------------------------------
            */

            Route::post(

                '/{digitalizacion}/ocr/confirmacion/almacenar',

                [
                    OcrAlmacenamientoController::class,
                    'store',
                ]

            )->middleware(

                'throttle:10,1'

            )->name('ocr.confirmacion.almacenar');

            /*
            |--------------------------------------------------------------------------
            | Cierre documental definitivo
            |--------------------------------------------------------------------------
            */

            Route::post(

                '/{digitalizacion}/ocr/cierre',

                [
                    OcrCierreDocumentalController::class,
                    'store',
                ]

            )->middleware(

                'throttle:10,1'

            )->name('ocr.cierre');

        });

    });