<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pisos', function (Blueprint $table) {
            $table->comment('Tabla de pisos/niveles de estacionamiento del parqueo');

            $table->id()->comment('ID único del piso');
            $table->string('nombre')->unique()->comment('Nombre único del piso (ej: Piso 1, Sótano A, Planta Alta)');
            $table->unsignedInteger('capacidad')->comment('Cantidad máxima de espacios en el piso');
            $table->boolean('estado')->default(true)->comment('Indica si el piso está operativo (1) o fuera de servicio (0)');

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
        Schema::dropIfExists('pisos');
    }
};
