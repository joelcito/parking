<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Factura extends Model
{
    use SoftDeletes;

    protected $table = 'facturas';

    protected $fillable = [
        'recepcion_id',
        'numero',
        'nit_cliente',
        'razon_social_cliente',
        'tipo_vehiculo',
        'minutos_cobrados',
        'desde_minutos',
        'hasta_minutos',
        'precio_aplicado',
        'descripcion_tarifa',
        'subtotal',
        'descuento',
        'ticket_perdido',
        'multa_ticket_perdido',
        'monto_total',
        'metodo_pago',
        'fecha_emision',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected $casts = [
        'minutos_cobrados' => 'integer',
        'desde_minutos' => 'integer',
        'hasta_minutos' => 'integer',
        'precio_aplicado' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'ticket_perdido' => 'boolean',
        'multa_ticket_perdido' => 'decimal:2',
        'monto_total' => 'decimal:2',
        'fecha_emision' => 'datetime',
        'tipo_vehiculo' => 'string',
        'estado' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relaciones con tablas de negocio
    public function recepcion(): BelongsTo
    {
        return $this->belongsTo(Recepcion::class, 'recepcion_id');
    }

    // Relaciones de auditoría
    public function usuarioCreador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_creador_id');
    }

    public function usuarioModificador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_modificador_id');
    }

    public function usuarioEliminador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_eliminador_id');
    }
}
