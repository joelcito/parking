<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\AsignacionEspacio;

class Espacio extends Model
{
    use SoftDeletes;

    protected $table = 'espacios';

    
    protected $fillable = [
        'piso_id',
        'codigo',
        'propietario_nombre',
        'placa_reservada',
        'tipo',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];


    protected $casts = [
        'tipo' => 'string',
        'estado' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relaciones con tablas de negocio
    public function piso(): BelongsTo
    {
        return $this->belongsTo(Piso::class, 'piso_id');
    }

    public function asignacionesEspacios(): HasMany
    {
        return $this->hasMany(AsignacionEspacio::class, 'espacio_id');
    }

    public function recepciones(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'espacio_id');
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
