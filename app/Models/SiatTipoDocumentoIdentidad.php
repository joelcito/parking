<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiatTipoDocumentoIdentidad extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'siat_tipo_documento_identidades';

    protected $fillable = [
        'tipo_clasificador',
        'descripcion',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];
}
