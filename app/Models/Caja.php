<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Caja extends Model
{
    use SoftDeletes;

    protected $table = 'cajas';

    protected $fillable = [
        // Auditoría
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',

        // Responsables
        'usuario_apertura_id',
        'usuario_cierre_id',

        // Fechas
        'fecha_apertura',
        'fecha_cierre',

        // Fondo inicial
        'fondo_inicial',

        // Ingresos
        'total_efectivo',
        'total_tarjeta',
        'total_transferencia',
        'total_recaudado',

        // Cierre
        'saldo_esperado',
        'efectivo_contado',
        'diferencia',

        // Observaciones
        'observaciones_apertura',
        'observaciones_cierre',

        // Estado
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',

            'fondo_inicial' => 'decimal:2',

            'total_efectivo' => 'decimal:2',
            'total_tarjeta' => 'decimal:2',
            'total_transferencia' => 'decimal:2',
            'total_recaudado' => 'decimal:2',

            'saldo_esperado' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
        ];
    }

    // Usuario que abrió la caja
    public function usuarioApertura(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'usuario_apertura_id'
        );
    }

    // Usuario que cerró la caja
    public function usuarioCierre(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'usuario_cierre_id'
        );
    }

    // Auditoría
    public function usuarioCreador(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'usuario_creador_id'
        );
    }

    public function usuarioModificador(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'usuario_modificador_id'
        );
    }

    public function usuarioEliminador(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'usuario_eliminador_id'
        );
    }

    // Consultas auxiliares
    public function scopeAbierta($query)
    {
        return $query->where('estado', 'abierta');
    }

    public function scopeCerrada($query)
    {
        return $query->where('estado', 'cerrada');
    }
}
