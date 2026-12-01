<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifarios', function (Blueprint $table) {
            $table->comment('Tabla de rangos de tarifas por tipo de vehículo según duración de estancia');

            $table->id()->comment('ID único de la tarifa');
            $table->enum('tipo_vehiculo', ['vehiculo', 'motocicleta'])
                ->comment('Tipo de vehículo: vehículo de 4 ruedas o motocicleta');
            $table->unsignedInteger('desde_minutos')
                ->comment('Límite inferior del rango de duración en minutos (inclusive)');
            $table->unsignedInteger('hasta_minutos')
                ->comment('Límite superior del rango de duración en minutos (inclusive)');
            $table->decimal('precio', 10, 2)
                ->comment('Precio a cobrar para una estancia en este rango de duración');
            $table->boolean('estado')->default(true)
                ->comment('Indica si la tarifa está vigente (1) o derogada (0)');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro por última vez');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro (soft delete)');

            $table->timestamps();
            $table->softDeletes();

            // Índices: búsquedas por tipo de vehículo y estado
            $table->index('tipo_vehiculo', 'tarifarios_tipo_vehiculo_index');
            $table->index('estado', 'tarifarios_estado_index');
            $table->index(['tipo_vehiculo', 'estado', 'desde_minutos', 'hasta_minutos'], 'tarifarios_busqueda_index');
        });

        // Restricción CHECK: validar que el rango sea válido
        DB::statement('ALTER TABLE tarifarios ADD CONSTRAINT tarifarios_rango_check CHECK (hasta_minutos >= desde_minutos)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifarios');
    }
};
