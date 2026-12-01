<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('espacios', function (Blueprint $table) {
            $table->comment('Tabla de espacios individuales (plazas de parqueo) en cada piso');

            $table->id()->comment('ID único del espacio');
            $table->foreignId('piso_id')
                ->constrained('pisos')
                ->restrictOnDelete()
                ->comment('FK: ID del piso que contiene el espacio. Eliminación restrictiva para proteger historial');

            $table->string('codigo')->comment('Código del espacio dentro del piso (ej: A-01, A-02)');
            $table->enum('tipo', ['vehiculo', 'motocicleta'])
                ->comment('Tipo de vehículo permitido: vehículo de 4 ruedas o motocicleta');
            $table->enum('estado', ['disponible', 'ocupado', 'mantenimiento', 'inactivo'])
                ->default('disponible')
                ->comment('Estado: disponible (libre), ocupado (con vehículo), mantenimiento (no disponible) o inactivo (deshabilitado)');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro por última vez');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro (soft delete)');

            $table->timestamps();
            $table->softDeletes();

            // Restricción: código único por piso
            $table->unique(['piso_id', 'codigo'], 'espacios_piso_codigo_unique');

            // Índices: búsquedas por tipo y estado
            $table->index(['tipo', 'estado'], 'espacios_tipo_estado_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('espacios');
    }
};
