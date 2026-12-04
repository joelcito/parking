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
       Schema::create('configuracion_parqueos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_comercial', 150);
            $table->string('identificacion_fiscal', 50)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('moneda', 3)->default('BOB');
            $table->string('simbolo_moneda', 10)->default('Bs');
            $table->time('hora_apertura')->nullable();
            $table->time('hora_cierre')->nullable();
            $table->boolean('estado')->default(true);

            $table->foreignId('usuario_creador_id')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->foreignId('usuario_modificador_id')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuracion_parqueos');
    }
};
