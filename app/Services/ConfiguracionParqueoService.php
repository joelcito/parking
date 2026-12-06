<?php

namespace App\Services;

use App\Models\ConfiguracionParqueo;
use Illuminate\Support\Facades\DB;

class ConfiguracionParqueoService
{
    public function obtener(): ?ConfiguracionParqueo
    {
        return ConfiguracionParqueo::query()->first();
    }

    public function guardar(array $datos, int $usuarioId): ConfiguracionParqueo
    {
        return DB::transaction(function () use ($datos, $usuarioId) {
            $configuracion = ConfiguracionParqueo::query()->first();

            if (!$configuracion) {
                $datos['usuario_creador_id'] = $usuarioId;
                $configuracion = new ConfiguracionParqueo();
            }

            $datos['usuario_modificador_id'] = $usuarioId;
            $datos['modalidad'] = $datos['modalidad'] === 'ONLINE';

            $configuracion->fill($datos);
            $configuracion->save();

            return $configuracion->fresh([
                'usuarioCreador',
                'usuarioModificador',
            ]);
        });
    }
}
