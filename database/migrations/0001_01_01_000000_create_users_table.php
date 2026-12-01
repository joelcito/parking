<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->comment('Tabla de sesiones de usuario para almacenamiento en base de datos');

            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()
                ->comment('ID del usuario autenticado (NULL si sesión de visitante no autenticado). No tiene FK para permitir eliminación de usuarios sin afectar historial');
            $table->string('ip_address', 45)->nullable()
                ->comment('Dirección IP del cliente que creó la sesión');
            $table->text('user_agent')->nullable()
                ->comment('User agent del navegador o cliente (información del dispositivo)');
            $table->longText('payload')
                ->comment('Datos serializados de la sesión en formato comprimido');
            $table->integer('last_activity')->index()
                ->comment('Timestamp Unix de la última actividad en la sesión (usado para expiración)');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
