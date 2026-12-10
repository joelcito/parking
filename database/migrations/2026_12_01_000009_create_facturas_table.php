<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->comment('Tabla de facturas generadas por movimientos de parqueo con historial de tarifas y auditoría');

            $table->id()->comment('ID único de la factura');
            $table->foreignId('recepcion_id')
                ->unique()
                ->constrained('recepciones')
                ->restrictOnDelete()
                ->comment('FK: ID único del movimiento (recepción). Relación 1:1 con recepciones. Eliminación restrictiva para proteger historial');

            // $table->foreignId('sucursal_id')
            //     ->constrained('sucursales')
            //     ->restrictOnDelete()
            //     ->comment('FK: Id a la sucursal que perteneces la factura');

            // $table->foreignId('punto_venta_id')
            //     ->constrained('punto_ventas')
            //     ->restrictOnDelete()
            //     ->comment('FK: Id a la punto_venta que perteneces la factura');

            // $table->foreignId('cufd_id')
            //     ->constrained('cufds')
            //     ->restrictOnDelete()
            //     ->comment('FK: Id a la cufd que perteneces la factura');

            $table->string('numero')->nullable()->unique()
                ->comment('Número de factura único (NULL si no ha sido emitida formalmente, se asigna en proceso de facturación)');

            $table->string('version')->nullable()->comment('Emision de la factura en que version se emitio');

            $table->string('nit_cliente')->nullable()
                ->comment('NIT del cliente para facturación (NULL si es cliente genérico o no requiere NIT)');

            $table->string('razon_social_cliente')->nullable()
                ->comment('Razón social del cliente para facturación (NULL si es cliente genérico)');

            $table->enum('tipo_vehiculo', ['vehiculo', 'motocicleta'])
                ->comment('Tipo de vehículo cobrado (copia de datos de tarifa para historial)');

            $table->unsignedInteger('minutos_cobrados')
                ->comment('Total de minutos de estancia cobrados (duración real de la recepción)');

            $table->unsignedInteger('desde_minutos')
                ->comment('Límite inferior del rango de tarifa aplicada en minutos (valor histórico)');

            $table->unsignedInteger('hasta_minutos')
                ->comment('Límite superior del rango de tarifa aplicada en minutos (valor histórico)');

            $table->decimal('precio_aplicado', 10, 2)
                ->comment('Precio unitario de la tarifa aplicada (valor histórico)');

            $table->string('descripcion_tarifa')->nullable()
                ->comment('Descripción de la tarifa aplicada para referencia histórica (ej: "Tarifa Vehículo 60-120min")');

            $table->decimal('subtotal', 10, 2)->default(0) // total
                ->comment('Subtotal: precio_aplicado (monto base a cobrar)');

            $table->decimal('descuento', 10, 2)->default(0)
                ->comment('Descuento aplicado a la tarifa (ej: cortesía, promoción)');

            $table->boolean('ticket_perdido')->default(false)
                ->comment('Indica si se aplicó multa por pérdida de ticket');

            $table->decimal('multa_ticket_perdido', 10, 2)->default(0)
                ->comment('Monto de multa por pérdida de ticket (si aplica)');

            $table->decimal('monto_total', 10, 2) // total
                ->comment('Monto total a cobrar: subtotal - descuento + multa_ticket_perdido');

            $table->string('metodo_pago')->nullable()
                ->comment('Método de pago: efectivo, tarjeta, transferencia, etc. (NULL si no ha sido pagado)');

            $table->dateTime('fecha_emision')
                ->comment('Fecha y hora de emisión de la factura');

            $table->enum('estado', ['pendiente', 'pagada', 'anulada'])
                ->comment('Estado: pendiente (no pagada), pagada (cobrada), anulada (anulada sin efecto)');

            $table->unsignedBigInteger('usuario_creador_id')->nullable()
                ->comment('ID del usuario que creó el registro');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable()
                ->comment('ID del usuario que modificó el registro por última vez');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable()
                ->comment('ID del usuario que eliminó el registro (soft delete)');

            $table->timestamps();
            $table->softDeletes();

            // Índices: búsquedas por estado y período de facturación
            $table->index('estado', 'facturas_estado_index');
            $table->index('fecha_emision', 'facturas_emision_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas');
    }
};
