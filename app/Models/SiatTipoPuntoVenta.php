<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiatTipoPuntoVenta extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'siat_tipo_punto_ventas';

    protected $fillable = [
        'codigo_clasificador',
        'descripcion',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];
}
