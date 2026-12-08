<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear la tabla de seguimiento
     * de procesamientos OCR.
     */
    public function up(): void
    {
        Schema::create(
            'procesamientos_ocr',
            function (Blueprint $table) {

                $table->id();

                /*
                |--------------------------------------------------------------------------
                | Documento relacionado
                |--------------------------------------------------------------------------
                */

                $table->foreignId('digitalizacion_id')
                    ->constrained('digitalizaciones')
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Identificación del procesamiento
                |--------------------------------------------------------------------------
                */

                $table->uuid('request_id')
                    ->unique();

                $table->string('proveedor', 50);

                /*
                |--------------------------------------------------------------------------
                | Estado del procesamiento
                |--------------------------------------------------------------------------
                |
                | pendiente
                | iniciando
                | procesando
                | completado
                | error
                | cancelado
                |
                */

                $table->string('estado', 30)
                    ->default('pendiente');

                /*
                |--------------------------------------------------------------------------
                | Control de concurrencia
                |--------------------------------------------------------------------------
                |
                | true: procesamiento activo.
                | null: procesamiento finalizado.
                |
                | Solo puede existir un procesamiento
                | activo por documento digitalizado.
                |
                */

                $table->boolean('bloqueo_activo')
                    ->nullable()
                    ->default(true);

                $table->unique(
                    [
                        'digitalizacion_id',
                        'bloqueo_activo',
                    ],
                    'ocr_documento_activo_unique'
                );

                /*
                |--------------------------------------------------------------------------
                | Información del proveedor externo
                |--------------------------------------------------------------------------
                |
                | Puede almacenar el identificador
                | del trabajo de Textract y las
                | referencias temporales de Amazon S3.
                |
                */

                $table->json('operacion')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | Control de intentos y consultas
                |--------------------------------------------------------------------------
                */

                $table->unsignedSmallInteger('intentos')
                    ->default(0);

                $table->unsignedInteger('consultas')
                    ->default(0);

                $table->text('error')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | Control de limpieza de recursos temporales
                |--------------------------------------------------------------------------
                */

                $table->boolean('limpieza_pendiente')
                    ->default(false);

                /*
                |--------------------------------------------------------------------------
                | Fechas del procesamiento
                |--------------------------------------------------------------------------
                */

                $table->timestamp('fecha_inicio')
                    ->nullable();

                $table->timestamp('fecha_ultima_consulta')
                    ->nullable();

                $table->timestamp('proxima_consulta')
                    ->nullable();

                $table->timestamp('fecha_fin')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | Usuario responsable
                |--------------------------------------------------------------------------
                */

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Auditoría
                |--------------------------------------------------------------------------
                */

                $table->timestamps();

                /*
                |--------------------------------------------------------------------------
                | Índices para seguimiento
                |--------------------------------------------------------------------------
                */

                $table->index(
                    ['digitalizacion_id', 'estado'],
                    'ocr_documento_estado_index'
                );

                $table->index(
                    ['estado', 'proxima_consulta'],
                    'ocr_consulta_pendiente_index'
                );

                $table->index('limpieza_pendiente');
            }
        );
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        Schema::dropIfExists('procesamientos_ocr');
    }
};