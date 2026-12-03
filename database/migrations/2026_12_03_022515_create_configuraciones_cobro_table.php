<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones_cobro', function (Blueprint $table) {
            $table->comment('Configuraciones de cobro diferenciadas por tipo de vehículo');

            $table->id()->comment('ID único de la configuración');

            $table->enum('tipo_vehiculo', ['vehiculo', 'motocicleta'])
                ->comment('Tipo de vehículo al que se aplica la configuración');

            $table->unsignedInteger('minutos_tolerancia')->default(10)
                ->comment('Minutos gratuitos permitidos antes de iniciar el cobro');

            $table->enum('modalidad_cobro', ['hora', 'fraccion'])
                ->default('fraccion')
                ->comment('Modalidad de cobro: hora completa o por fracciones');

            $table->unsignedInteger('minutos_fraccion')->default(60)
                ->comment('Duración en minutos de cada fracción de cobro');

            $table->decimal('tarifa_diaria', 10, 2)
                ->comment('Importe máximo a cobrar por cada día de estacionamiento');

            $table->decimal('recargo_ticket_extraviado', 10, 2)
                ->default(0)
                ->comment('Recargo adicional por pérdida del ticket');

            $table->boolean('estado')->default(true)
                ->comment('Indica si la configuración está vigente');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('Usuario que creó la configuración');

            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('Usuario que modificó la configuración');

            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('Usuario que eliminó la configuración');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                'tipo_vehiculo',
                'configuraciones_cobro_tipo_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones_cobro');
    }
};
