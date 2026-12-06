<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('espacios', function (Blueprint $table) {
            $table->string('propietario_nombre', 150)
                ->nullable()
                ->after('codigo');

            $table->string('placa_reservada', 20)
                ->nullable()
                ->after('propietario_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('espacios', function (Blueprint $table) {
            $table->dropColumn([
                'propietario_nombre',
                'placa_reservada',
            ]);
        });
    }
};
