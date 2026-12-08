<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitud_certificados', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Relaciones principales
            |--------------------------------------------------------------------------
            */

            $table->foreignId('solicitud_id')
                ->constrained('solicitudes')
                ->cascadeOnDelete();

            $table->foreignId('certificado_id')
                ->constrained('certificados')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Información del vínculo
            |--------------------------------------------------------------------------
            */

            $table->text('observaciones')
                ->nullable();

            $table->boolean('activo')
                ->default(true);

            /*
            |--------------------------------------------------------------------------
            | Auditoría
            |--------------------------------------------------------------------------
            */

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Restricciones e índices
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'solicitud_id',
                    'certificado_id',
                ],
                'solicitud_certificado_unico'
            );

            $table->index([
                'solicitud_id',
                'activo',
            ]);

            $table->index('certificado_id');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitud_certificados');
    }
};