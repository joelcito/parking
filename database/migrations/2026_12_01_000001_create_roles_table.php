<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->comment('Tabla de roles del sistema de parqueo');

            $table->id()->comment('ID único del rol');
            $table->string('nombre')->unique()->comment('Nombre único del rol (ej: Administrador, Operador, Cliente)');
            $table->boolean('estado')->default(true)->comment('Indica si el rol está activo (1) o inactivo (0)');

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
        Schema::dropIfExists('roles');
    }
};
