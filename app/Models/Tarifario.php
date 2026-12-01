<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tarifario extends Model
{
    use SoftDeletes;

    protected $table = 'tarifarios';

    protected $fillable = [
        'tipo_vehiculo',
        'desde_minutos',
        'hasta_minutos',
        'precio',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected $casts = [
        'tipo_vehiculo' => 'string',
        'desde_minutos' => 'integer',
        'hasta_minutos' => 'integer',
        'precio' => 'decimal:2',
        'estado' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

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
