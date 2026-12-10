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
            $table->unsignedBigInteger('sucursal_id')->nullable()->index();
            $table->unsignedBigInteger('punto_venta_id')->nullable()->index();
            $table->unsignedBigInteger('cufd_id')->nullable();
            $table->string('cuf', 200)->nullable()->unique();
            $table->unsignedBigInteger('numero_fiscal')->nullable();
            $table->unsignedTinyInteger('codigo_ambiente')->nullable();
            $table->unsignedTinyInteger('tipo_documento')->nullable();
            $table->unsignedInteger('tipo_moneda')->nullable();
            $table->unsignedInteger('codigo_metodo_pago')->nullable();
            $table->string('complemento', 10)->nullable();
            $table->boolean('excepcion')->default(false);
            $table->string('tipo_facturacion', 10)->nullable();
            $table->string('estado_siat', 30)->nullable()->index();
            $table->string('codigo_recepcion')->nullable();
            $table->longText('xml_fiscal')->nullable();
            $table->json('respuesta_siat')->nullable();
            $table->decimal('iva', 10, 2)->default(0);
            $table->string('cafc')->nullable();
            $table->unique(['sucursal_id', 'punto_venta_id', 'codigo_ambiente', 'version', 'numero_fiscal', 'cafc'], 'facturas_numero_fiscal_unique');
        });

        Schema::table('configuracion_parqueos', function (Blueprint $table) {
            $table->string('actividad_economica_siat', 20)->nullable();
            $table->string('producto_siat', 30)->nullable();
            $table->unsignedInteger('unidad_medida_siat')->default(58);
            $table->text('leyenda_siat')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->dropUnique('facturas_numero_fiscal_unique');
            $table->dropColumn(['sucursal_id', 'punto_venta_id', 'cufd_id', 'cuf', 'numero_fiscal', 'codigo_ambiente', 'tipo_documento', 'tipo_moneda', 'codigo_metodo_pago', 'complemento', 'excepcion', 'tipo_facturacion', 'estado_siat', 'codigo_recepcion', 'xml_fiscal', 'respuesta_siat', 'iva', 'cafc']);
        });

        Schema::table('configuracion_parqueos', function (Blueprint $table) {
            $table->dropColumn(['actividad_economica_siat', 'producto_siat', 'unidad_medida_siat', 'leyenda_siat']);
        });
    }
};
