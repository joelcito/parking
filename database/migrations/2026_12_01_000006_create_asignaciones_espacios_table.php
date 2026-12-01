<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignaciones_espacios', function (Blueprint $table) {
            $table->comment('Tabla de asignaciones de vehículos a espacios de parqueo con historial completo');

            $table->id()->comment('ID único de la asignación');
            $table->foreignId('auto_id')
                ->constrained('autos')
                ->restrictOnDelete()
                ->comment('FK: ID del vehículo asignado. Eliminación restrictiva para proteger historial');

            $table->foreignId('espacio_id')
                ->constrained('espacios')
                ->restrictOnDelete()
                ->comment('FK: ID del espacio ocupado. Eliminación restrictiva para proteger historial');

            $table->dateTime('fecha_asignacion')
                ->comment('Fecha y hora en que se asignó el espacio al vehículo');
            $table->dateTime('fecha_fin')->nullable()
                ->comment('Fecha y hora en que se liberó el espacio (NULL si aún está ocupado)');

            $table->boolean('estado')->default(true)
                ->comment('Indica si la asignación está activa (1) o finalizada (0). Debe ser false cuando fecha_fin se registra');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro por última vez');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro (soft delete)');

            $table->timestamps();
            $table->softDeletes();

            // Columnas generadas (virtual): permiten un índice único sobre asignaciones activas
            // Son NULL si la asignación no está activa (estado=0 o deleted_at IS NOT NULL)
            // Así un vehículo o espacio solo puede tener una asignación activa, pero se mantiene historial
            $table->unsignedBigInteger('auto_activo_id')->nullable()
                ->virtualAs('IF(`estado` = 1 AND `deleted_at` IS NULL, `auto_id`, NULL)')
                ->comment('Columna virtual: auto_id solo si asignación activa. Usada para validar unicidad');

            $table->unsignedBigInteger('espacio_activo_id')->nullable()
                ->virtualAs('IF(`estado` = 1 AND `deleted_at` IS NULL, `espacio_id`, NULL)')
                ->comment('Columna virtual: espacio_id solo si asignación activa. Usada para validar unicidad');

            // Índices únicos sobre columnas virtuales: previenen múltiples asignaciones activas
            $table->unique('auto_activo_id', 'asig_auto_activo_unique');
            $table->unique('espacio_activo_id', 'asig_espacio_activo_unique');

            // Índices para búsquedas de historial
            $table->index(['auto_id', 'fecha_asignacion'], 'asig_auto_fecha_index');
            $table->index(['espacio_id', 'fecha_asignacion'], 'asig_espacio_fecha_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones_espacios');
    }
};
