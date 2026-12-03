<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConfiguracionCobro extends Model
{
    use SoftDeletes;

    protected $table = 'configuraciones_cobro';

    protected $fillable = [
        'tipo_vehiculo',
        'minutos_tolerancia',
        'modalidad_cobro',
        'minutos_fraccion',
        'tarifa_diaria',
        'recargo_ticket_extraviado',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected function casts(): array
    {
        return [
            'minutos_tolerancia' => 'integer',
            'minutos_fraccion' => 'integer',
            'tarifa_diaria' => 'decimal:2',
            'recargo_ticket_extraviado' => 'decimal:2',
            'estado' => 'boolean',
        ];
    }
}