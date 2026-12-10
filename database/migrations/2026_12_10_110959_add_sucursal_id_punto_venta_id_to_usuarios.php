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
        Schema::table('usuarios', function (Blueprint $table) {
            $table->foreignId('sucursal_id')
                ->nullable()
                ->after('rol_id')
                ->constrained('sucursales')
                ->restrictOnDelete();

            $table->foreignId('punto_venta_id')
                ->nullable()
                ->after('rol_id')
                ->constrained('punto_ventas')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
            $table->dropForeign(['punto_venta_id']);
            $table->dropColumn('punto_venta_id');
        });
    }
};
