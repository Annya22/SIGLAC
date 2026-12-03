<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Certificados históricos
        |--------------------------------------------------------------------------
        */

        Schema::create('certificados', function (Blueprint $table) {

            $table->id();

            $table->foreignId('estudiante_id')
                ->constrained('estudiantes')
                ->restrictOnDelete();

            $table->foreignId('institucion_educativa_id')
                ->nullable()
                ->constrained('instituciones_educativas')
                ->restrictOnDelete();

            $table->foreignId('nivel_id')
                ->constrained('niveles')
                ->restrictOnDelete();

            $table->foreignId('ubicacion_id')
                ->nullable()
                ->constrained('ubicaciones')
                ->restrictOnDelete();

            $table->foreignId('digitalizacion_id')
                ->nullable()
                ->unique()
                ->constrained('digitalizaciones')
                ->restrictOnDelete();

            $table->string('numero_serie', 100)
                ->nullable();

            $table->date('fecha_emision')
                ->nullable();

            $table->text('observaciones')
                ->nullable();

            $table->boolean('activo')
                ->default(true);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('numero_serie');
            $table->index('fecha_emision');
            $table->index('activo');
        });

        /*
        |--------------------------------------------------------------------------
        | Periodos académicos del certificado
        |--------------------------------------------------------------------------
        */

        Schema::create('certificado_periodos', function (Blueprint $table) {

            $table->id();

            $table->foreignId('certificado_id')
                ->constrained('certificados')
                ->cascadeOnDelete();

            $table->foreignId('grado_id')
                ->constrained('grados')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('anio');

            $table->text('observaciones')
                ->nullable();

            $table->boolean('activo')
                ->default(true);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                [
                    'certificado_id',
                    'grado_id',
                    'anio',
                ],
                'certificado_grado_anio_unique'
            );

            $table->index('anio');
            $table->index('activo');
        });

        /*
        |--------------------------------------------------------------------------
        | Actas vinculadas con el certificado
        |--------------------------------------------------------------------------
        */

        Schema::create('certificado_actas', function (Blueprint $table) {

            $table->id();

            $table->foreignId('certificado_id')
                ->constrained('certificados')
                ->cascadeOnDelete();

            $table->foreignId('acta_id')
                ->constrained('actas')
                ->restrictOnDelete();

            $table->text('observaciones')
                ->nullable();

            $table->boolean('activo')
                ->default(true);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                [
                    'certificado_id',
                    'acta_id',
                ],
                'certificado_acta_unique'
            );

            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificado_actas');

        Schema::dropIfExists('certificado_periodos');

        Schema::dropIfExists('certificados');
    }
};