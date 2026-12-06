<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sucursal extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sucursales';


    public function facturas(){
        return $this->hasMany(Factura::class);
    }

    public function cantidadFacturas(){
        return $this->facturas()->count();
    }

    // public function productos(){
    //     return $this->hasMany(Servicio::class, 'empresa_id', 'empresa_id')->where('tipo', 'producto');
    // }

    // public function puntoVentas(){
    //     return $this->hasMany(PuntoVenta::class);
    // }

    // public function movimiento(){
    //     return $this->hasMany(Movimiento::class);
    // }

    public function empresa(){
        return $this->belongsTo('App\Models\Empresa', 'empresa_id');
    }
}
