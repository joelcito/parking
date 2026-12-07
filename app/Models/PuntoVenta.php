<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PuntoVenta extends Model
{
    use HasFactory,SoftDeletes;

    public function sucursal(){
        return $this->belongsTo('App\Models\Sucursal', 'sucursal_id');
    }

    public function cuisVigente(){

        $sucursal = $this->sucursal;

        return Cuis::where('punto_venta_id', $this->id)
                    ->where('sucursal_id', $sucursal->id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))
                    ->where('version', config('control.VERSION'))
                    ->where('fechaVigencia', '>', date('Y-m-d H:i:s'))
                    ->orderBy('id', 'desc')
                    ->first();

    }
}
