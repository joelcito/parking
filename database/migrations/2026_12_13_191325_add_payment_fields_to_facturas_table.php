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
            $table->dateTime('fecha_emision')->nullable()->change();

            $table->dateTime('fecha_pago')->nullable()
                ->after('fecha_emision');

            $table->enum('estado_facturacion', [
                'pendiente',
                'facturada',
            ])->default('pendiente')->after('estado');

            $table->json('datos_calculo')->nullable()
                ->after('estado_facturacion');
        });
    }

    public function down(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->dropColumn([
                'fecha_pago',
                'estado_facturacion',
                'datos_calculo',
            ]);

            $table->dateTime('fecha_emision')->nullable(false)->change();
        });
    }


    
};
