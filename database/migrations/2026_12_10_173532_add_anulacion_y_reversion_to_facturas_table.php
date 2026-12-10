<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->string('estado_antes_anulacion', 20)->nullable();
            $table->unsignedInteger('motivo_anulacion')->nullable();
            $table->dateTime('fecha_anulacion')->nullable();
            $table->unsignedBigInteger('usuario_anulacion_id')->nullable();
            $table->json('respuesta_anulacion')->nullable();
            $table->dateTime('fecha_reversion')->nullable();
            $table->unsignedBigInteger('usuario_reversion_id')->nullable();
            $table->json('respuesta_reversion')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->dropColumn(['estado_antes_anulacion', 'motivo_anulacion', 'fecha_anulacion', 'usuario_anulacion_id', 'respuesta_anulacion', 'fecha_reversion', 'usuario_reversion_id', 'respuesta_reversion']);
        });
    }
};
