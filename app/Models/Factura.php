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
        'sucursal_id', 'punto_venta_id', 'cufd_id', 'cuf', 'numero_fiscal', 'version',
        'codigo_ambiente', 'tipo_documento', 'tipo_moneda', 'codigo_metodo_pago',
        'complemento', 'excepcion', 'tipo_facturacion', 'estado_siat', 'codigo_recepcion',
        'xml_fiscal', 'respuesta_siat', 'iva', 'cafc',
        'codigo_evento', 'codigo_recepcion_paquete',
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
        'fecha_pago',
        'estado_facturacion',
        'datos_calculo',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected $casts = [
        'fecha_anulacion' => 'datetime',
        'fecha_reversion' => 'datetime',
        'respuesta_anulacion' => 'array',
        'respuesta_reversion' => 'array',
        'respuesta_siat' => 'array',
        'excepcion' => 'boolean',
        'iva' => 'decimal:2',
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
        'fecha_pago' => 'datetime',
'datos_calculo' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function puedeAnular(): bool
    {
        return filled($this->cuf) && filled($this->xml_fiscal) && $this->estado_siat === 'aceptada'
            && in_array($this->estado, ['pagada', 'pendiente'], true) && $this->fecha_reversion === null;
    }

    public function estadoFiscal(): string
    {
        if ($this->estado === 'anulada' || $this->estado_siat === 'anulada') {
            return 'Anulada';
        }

        return match ($this->estado_siat) {
            'aceptada'             => 'Vigente',
            'pendiente_envio'      => 'Pendiente de envío',
            'pendiente_validacion' => 'Pendiente de validación',
            'observada'            => 'Observada',
            default                => filled($this->cuf) && filled($this->xml_fiscal) ? 'Sin confirmación SIAT' : 'Comprobante interno',
        };
    }

    public function puedeRevertirAnulacion(): bool
    {
        return filled($this->cuf) && filled($this->xml_fiscal) && $this->estado === 'anulada'
            && $this->estado_siat === 'anulada' && $this->fecha_reversion === null
            && in_array($this->estado_antes_anulacion, ['pagada', 'pendiente'], true);
    }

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
