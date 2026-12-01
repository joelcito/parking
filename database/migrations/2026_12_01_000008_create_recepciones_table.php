<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recepciones', function (Blueprint $table) {
            $table->comment('Tabla de movimientos de entrada y salida de vehículos del parqueo con tickets y auditoría');

            $table->id()->comment('ID único del movimiento de recepción');
            $table->date('fecha_ticket')->nullable()
                ->comment('Fecha del ticket (NULL para movimientos sin ticket)');
            $table->unsignedInteger('numero_ticket')->nullable()
                ->comment('Número secuencial diario del ticket (NULL para movimientos sin ticket, inicia en 1 cada día)');

            $table->foreignId('auto_id')
                ->constrained('autos')
                ->restrictOnDelete()
                ->comment('FK: ID del vehículo que ingresa. Eliminación restrictiva para proteger historial');

            $table->foreignId('espacio_id')
                ->constrained('espacios')
                ->restrictOnDelete()
                ->comment('FK: ID del espacio ocupado. Eliminación restrictiva para proteger historial');

            $table->foreignId('usuario_recepcion_id')
                ->constrained('usuarios')
                ->restrictOnDelete()
                ->comment('FK: ID del usuario que registra el ingreso. Eliminación restrictiva para proteger auditoría');

            $table->dateTime('fecha_hora_ingreso')
                ->comment('Fecha y hora exacta de ingreso del vehículo');
            $table->dateTime('fecha_hora_salida')->nullable()
                ->comment('Fecha y hora exacta de salida del vehículo (NULL si aún está dentro)');

            $table->foreignId('usuario_salida_id')->nullable()
                ->constrained('usuarios')
                ->nullOnDelete()
                ->comment('FK: ID del usuario que registra la salida (NULL si no ha salido). Eliminación setta NULL por ser opcional');

            $table->enum('estado', ['activo', 'finalizado', 'cancelado'])
                ->default('activo')
                ->comment('Estado: activo (vehículo dentro), finalizado (vehículo salió), cancelado (movimiento anulado)');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro por última vez');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro (soft delete)');

            $table->timestamps();
            $table->softDeletes();

            // Restricción: ticket único por día
            $table->unique(['fecha_ticket', 'numero_ticket'], 'recepciones_ticket_unique');

            // Índices: búsquedas por vehículo, espacio y fechas
            $table->index(['auto_id', 'estado'], 'recepciones_auto_estado_index');
            $table->index(['espacio_id', 'estado'], 'recepciones_espacio_estado_index');
            $table->index('fecha_hora_ingreso', 'recepciones_ingreso_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recepciones');
    }
};
