<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table) {
            $table->id();

            // Auditoría
            $table->unsignedBigInteger('usuario_creador_id')->nullable();
            $table->unsignedBigInteger('usuario_modificador_id')->nullable();
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable();

            // Responsables
            $table->unsignedBigInteger('usuario_apertura_id');
            $table->unsignedBigInteger('usuario_cierre_id')->nullable();

            // Fechas
            $table->dateTime('fecha_apertura');
            $table->dateTime('fecha_cierre')->nullable();

            // Fondo inicial
            $table->decimal('fondo_inicial', 10, 2)->default(0);

            // Ingresos
            $table->decimal('total_efectivo', 10, 2)->default(0);
            $table->decimal('total_tarjeta', 10, 2)->default(0);
            $table->decimal('total_transferencia', 10, 2)->default(0);
            $table->decimal('total_recaudado', 10, 2)->default(0);

            // Cierre
            $table->decimal('saldo_esperado', 10, 2)->nullable();
            $table->decimal('efectivo_contado', 10, 2)->nullable();
            $table->decimal('diferencia', 10, 2)->nullable();

            // Observaciones
            $table->text('observaciones_apertura')->nullable();
            $table->text('observaciones_cierre')->nullable();

            // Estado
            $table->string('estado', 20)->default('abierta');

            // Relaciones
            $table->foreign('usuario_creador_id')->references('id')->on('usuarios');
            $table->foreign('usuario_modificador_id')->references('id')->on('usuarios');
            $table->foreign('usuario_eliminador_id')->references('id')->on('usuarios');
            $table->foreign('usuario_apertura_id')->references('id')->on('usuarios');
            $table->foreign('usuario_cierre_id')->references('id')->on('usuarios');

            $table->softDeletes();
            $table->timestamps();

            $table->index(['estado', 'fecha_apertura']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
