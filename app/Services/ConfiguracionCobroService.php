<?php

namespace App\Services;

use App\Models\ConfiguracionCobro;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfiguracionCobroService
{
    public function listar()
    {
        return ConfiguracionCobro::query()
            ->orderBy('tipo_vehiculo')
            ->get();
    }

    public function obtenerPorTipo(string $tipoVehiculo): ?ConfiguracionCobro
    {
        return ConfiguracionCobro::query()
            ->where('tipo_vehiculo', $tipoVehiculo)
            ->where('estado', true)
            ->first();
    }

    public function guardar(array $datos, ?int $usuarioId = null): ConfiguracionCobro
    {
        return DB::transaction(function () use ($datos, $usuarioId) {
            $configuracion = ConfiguracionCobro::query()
                ->where('tipo_vehiculo', $datos['tipo_vehiculo'])
                ->lockForUpdate()
                ->first();

            if ($configuracion) {
                $configuracion->fill([
                    ...$datos,
                    'usuario_modificador_id' => $usuarioId,
                ]);
                $configuracion->save();

                return $configuracion->refresh();
            }

            return ConfiguracionCobro::create([
                ...$datos,
                'usuario_creador_id' => $usuarioId,
            ]);
        });
    }
}