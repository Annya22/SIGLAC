<?php

use App\Http\Controllers\CertificadoController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    'usuario.activo',
    'permiso:certificados.ver',
])
    ->prefix('certificados')
    ->name('certificados.')
    ->group(function () {

        Route::get('/', [
            CertificadoController::class,
            'index',
        ])->name('index');

        Route::get('/crear', [
            CertificadoController::class,
            'create',
        ])->middleware('permiso:certificados.crear')
            ->name('create');

        Route::post('/', [
            CertificadoController::class,
            'store',
        ])->middleware('permiso:certificados.crear')
            ->name('store');

        Route::get('/{certificado}/editar', [
            CertificadoController::class,
            'edit',
        ])->middleware('permiso:certificados.editar')
            ->name('edit');

        Route::put('/{certificado}', [
            CertificadoController::class,
            'update',
        ])->middleware('permiso:certificados.editar')
            ->name('update');

        Route::patch('/{certificado}/estado', [
            CertificadoController::class,
            'cambiarEstado',
        ])->middleware('permiso:certificados.cambiar_estado')
            ->name('cambiar-estado');
    });