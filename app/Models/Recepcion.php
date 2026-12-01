<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Recepcion extends Model
{
    use SoftDeletes;

    protected $table = 'recepciones';

    protected $fillable = [
        'fecha_ticket',
        'numero_ticket',
        'auto_id',
        'espacio_id',
        'usuario_recepcion_id',
        'fecha_hora_ingreso',
        'fecha_hora_salida',
        'usuario_salida_id',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected $casts = [
        'fecha_ticket' => 'date',
        'numero_ticket' => 'integer',
        'fecha_hora_ingreso' => 'datetime',
        'fecha_hora_salida' => 'datetime',
        'estado' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relaciones con tablas de negocio
    public function auto(): BelongsTo
    {
        return $this->belongsTo(Auto::class, 'auto_id');
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacio::class, 'espacio_id');
    }

    public function usuarioRecepcion(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_recepcion_id');
    }

    public function usuarioSalida(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_salida_id');
    }

    public function factura(): HasOne
    {
        return $this->hasOne(Factura::class, 'recepcion_id');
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
