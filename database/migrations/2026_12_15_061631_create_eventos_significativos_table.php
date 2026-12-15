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
        Schema::create('eventos_significativos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_creador_id')->constrained('usuarios');
            $table->foreignId('usuario_modificador_id')->nullable()->constrained('usuarios');
            $table->foreignId('usuario_eliminador_id')->nullable()->constrained('usuarios');
            $table->foreignId('siat_evento_significativo_id')->constrained('siat_evento_significativos');
            $table->foreignId('cufd_evento_id')->constrained('cufds');
            $table->foreignId('cufd_activo_id')->nullable()->constrained('cufds');
            $table->string('descripcion');
            $table->dateTime('fecha_ini_evento');
            $table->dateTime('fecha_fin_evento');
            $table->string('codigo_recepcion')->nullable();
            $table->string('estado')->default('borrador');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eventos_significativos');
    }
};
