<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autos', function (Blueprint $table) {
            $table->comment('Tabla de vehículos y motocicletas registrados en el parqueo');

            $table->id()->comment('ID único del vehículo');
            $table->string('placa')->unique()->comment('Placa única del vehículo');
            $table->enum('tipo', ['vehiculo', 'motocicleta'])->comment('Tipo: vehículo de 4 ruedas o motocicleta');
            $table->enum('categoria_parqueo', ['propietario', 'cliente', 'administrativo'])
                ->comment('Categoría: propietario (fijo), cliente (temporal) o administrativo (empresa)');
            $table->boolean('estado')->default(true)->comment('Indica si el vehículo está activo (1) o inactivo (0)');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro por última vez');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro (soft delete)');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autos');
    }
};
