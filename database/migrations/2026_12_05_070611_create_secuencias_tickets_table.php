<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secuencias_tickets', function (Blueprint $table) {
            $table->id();

            $table->date('fecha')
                ->unique()
                ->comment('Fecha a la que corresponde la secuencia de tickets');

            $table->unsignedInteger('ultimo_numero')
                ->default(0)
                ->comment('Último número de ticket generado en esa fecha');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencias_tickets');
    }
};
