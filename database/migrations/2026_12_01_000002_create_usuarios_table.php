<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->comment('Tabla de usuarios del sistema de parqueo con auditoría y campos de autenticación');

            $table->id()->comment('ID único del usuario');
            $table->foreignId('rol_id')
                ->constrained('roles')
                ->restrictOnDelete()
                ->comment('FK: ID del rol asignado al usuario. Se elimina en cascada restrictivo para proteger historial');

            $table->string('nombres')->comment('Nombres del usuario');
            $table->string('ap_paterno')->nullable()->comment('Apellido paterno (opcional)');
            $table->string('ap_materno')->nullable()->comment('Apellido materno (opcional)');
            $table->string('cedula')->nullable()->unique()->comment('Cédula única del usuario (opcional)');
            $table->string('email')->unique()->comment('Email único para autenticación');
            $table->string('password')->comment('Contraseña hasheada');
            $table->string('direccion')->nullable()->comment('Dirección física del usuario (opcional)');
            $table->string('celular')->nullable()->comment('Número de celular (opcional)');
            $table->boolean('estado')->default(true)->comment('Indica si el usuario está activo (1) o inactivo (0)');
            $table->rememberToken()->comment('Token para funcionalidad "Recuérdame" en autenticación');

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
        Schema::dropIfExists('usuarios');
    }
};
