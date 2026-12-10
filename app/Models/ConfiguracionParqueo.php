<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfiguracionParqueo extends Model
{
    protected $table = 'configuracion_parqueos';

    protected $fillable = [
        'nombre_comercial',
        'nit',
        'razon_social',
        'direccion',
        'moneda',
        'simbolo_moneda',
        'hora_apertura',
        'hora_cierre',
        'api_token',
        'codigo_sistema',
        'codigo_cafc',
        'actividad_economica_siat',
        'producto_siat',
        'unidad_medida_siat',
        'leyenda_siat',
        'modalidad',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
    ];

    protected function casts(): array
    {
        return [
            'estado' => 'boolean',
            'hora_apertura' => 'datetime:H:i',
            'hora_cierre' => 'datetime:H:i',
        ];
    }

    public function usuarioCreador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_creador_id');
    }

    public function usuarioModificador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_modificador_id');
    }
}
