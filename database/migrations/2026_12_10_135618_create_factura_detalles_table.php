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
        Schema::create('factura_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factura_id')->constrained('facturas')->restrictOnDelete();
            $table->string('actividad_economica', 20);
            $table->string('codigo_producto_sin', 30);
            $table->string('codigo_producto', 30);
            $table->text('descripcion');
            $table->decimal('cantidad', 14, 5);
            $table->unsignedInteger('unidad_medida');
            $table->decimal('precio_unitario', 14, 5);
            $table->decimal('descuento', 14, 5)->default(0);
            $table->decimal('subtotal', 14, 5);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factura_detalles');
    }
};
