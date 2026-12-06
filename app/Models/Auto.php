<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;


class Auto extends Model
{
    use SoftDeletes;

    protected $table = 'autos';

    protected $fillable = [
    'persona_id',
    'placa',
    'tipo',
    'categoria_parqueo',
    'estado',
    'usuario_creador_id',
    'usuario_modificador_id',
    'usuario_eliminador_id',
];

    protected $casts = [
        'tipo' => 'string',
        'categoria_parqueo' => 'string',
        'estado' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relaciones con tablas de negocio
    public function asignacionesEspacios(): HasMany
    {
        return $this->hasMany(AsignacionEspacio::class, 'auto_id');
    }

    public function recepciones(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'auto_id');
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

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    }
