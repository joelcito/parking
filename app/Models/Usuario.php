<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    protected $fillable = [
        'rol_id',
        'sucursal_id',
        'punto_venta_id',
        'nombres',
        'ap_paterno',
        'ap_materno',
        'cedula',
        'email',
        'password',
        'direccion',
        'celular',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'estado' => 'boolean',
        'password' => 'hashed',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relaciones con tablas de negocio
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function tienePermiso(string $slug): bool
    {
        if (! $this->estado || ! $this->rol || ! $this->rol->estado) {
            return false;
        }

        return $this->rol->permisos()
            ->where('permisos.slug', $slug)
            ->where('permisos.estado', true)
            ->exists();
    }

    public function autos(): HasMany
    {
        return $this->hasMany(Auto::class, 'usuario_creador_id');
    }

    public function recepcionesIngreso(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'usuario_recepcion_id');
    }

    public function recepcionesSalida(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'usuario_salida_id');
    }

    // Relaciones de auditoría inversas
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

    public function rolesCreados(): HasMany
    {
        return $this->hasMany(Rol::class, 'usuario_creador_id');
    }

    public function rolesModificados(): HasMany
    {
        return $this->hasMany(Rol::class, 'usuario_modificador_id');
    }

    public function rolesEliminados(): HasMany
    {
        return $this->hasMany(Rol::class, 'usuario_eliminador_id');
    }

    public function usuariosCreados(): HasMany
    {
        return $this->hasMany(Usuario::class, 'usuario_creador_id');
    }

    public function usuariosModificados(): HasMany
    {
        return $this->hasMany(Usuario::class, 'usuario_modificador_id');
    }

    public function usuariosEliminados(): HasMany
    {
        return $this->hasMany(Usuario::class, 'usuario_eliminador_id');
    }

    public function autosCreados(): HasMany
    {
        return $this->hasMany(Auto::class, 'usuario_creador_id');
    }

    public function autosModificados(): HasMany
    {
        return $this->hasMany(Auto::class, 'usuario_modificador_id');
    }

    public function autosEliminados(): HasMany
    {
        return $this->hasMany(Auto::class, 'usuario_eliminador_id');
    }

    public function pisosCreados(): HasMany
    {
        return $this->hasMany(Piso::class, 'usuario_creador_id');
    }

    public function pisosModificados(): HasMany
    {
        return $this->hasMany(Piso::class, 'usuario_modificador_id');
    }

    public function pisosEliminados(): HasMany
    {
        return $this->hasMany(Piso::class, 'usuario_eliminador_id');
    }

    public function espaciosCreados(): HasMany
    {
        return $this->hasMany(Espacio::class, 'usuario_creador_id');
    }

    public function espaciosModificados(): HasMany
    {
        return $this->hasMany(Espacio::class, 'usuario_modificador_id');
    }

    public function espaciosEliminados(): HasMany
    {
        return $this->hasMany(Espacio::class, 'usuario_eliminador_id');
    }

    public function asignacionesCreadas(): HasMany
    {
        return $this->hasMany(AsignacionEspacio::class, 'usuario_creador_id');
    }

    public function asignacionesModificadas(): HasMany
    {
        return $this->hasMany(AsignacionEspacio::class, 'usuario_modificador_id');
    }

    public function asignacionesEliminadas(): HasMany
    {
        return $this->hasMany(AsignacionEspacio::class, 'usuario_eliminador_id');
    }

    public function tarifariosCreadosCreados(): HasMany
    {
        return $this->hasMany(Tarifario::class, 'usuario_creador_id');
    }

    public function tarifariosCreadosModificados(): HasMany
    {
        return $this->hasMany(Tarifario::class, 'usuario_modificador_id');
    }

    public function tarifariosCreadosEliminados(): HasMany
    {
        return $this->hasMany(Tarifario::class, 'usuario_eliminador_id');
    }

    public function recepcionesCreadas(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'usuario_creador_id');
    }

    public function recepcionesModificadas(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'usuario_modificador_id');
    }

    public function recepcionesEliminadas(): HasMany
    {
        return $this->hasMany(Recepcion::class, 'usuario_eliminador_id');
    }

    public function facturasCreadas(): HasMany
    {
        return $this->hasMany(Factura::class, 'usuario_creador_id');
    }

    public function facturasModificadas(): HasMany
    {
        return $this->hasMany(Factura::class, 'usuario_modificador_id');
    }

    public function facturasEliminadas(): HasMany
    {
        return $this->hasMany(Factura::class, 'usuario_eliminador_id');
    }

    public function sucursal()
    {
        return $this->belongsTo('App\Models\Sucursal', 'sucursal_id');
    }

    public function puntoVenta()
    {
        return $this->belongsTo('App\Models\PuntoVenta', 'punto_venta_id');
    }
}
