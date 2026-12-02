<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->comment('Tabla de permisos del sistema de parqueo');

            $table->id()->comment('ID único del permiso');

            $table->string('nombre')
                ->comment('Nombre descriptivo del permiso');

            $table->string('slug')->unique()
                ->comment('Identificador único del permiso');

            $table->string('modulo')
                ->comment('Módulo del sistema al que pertenece');

            $table->text('descripcion')->nullable()
                ->comment('Descripción del permiso');

            $table->boolean('estado')->default(true)
                ->comment('Indica si el permiso está activo');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');

            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro');

            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro');

            $table->timestamps();
            $table->softDeletes();

            $table->index('modulo');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};
