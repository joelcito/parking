<?php

namespace App\Services;

use App\Models\Tarifario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TarifarioService
{
    public function listar(): Collection
    {
        return Tarifario::all();
    }

    public function obtenerPorId(int $id): ?Tarifario
    {
        return Tarifario::find($id);
    }

    public function listarPorTipo(string $tipo): Collection
    {
        return Tarifario::where('tipo_vehiculo', $tipo)
            ->orderBy('desde_minutos')
            ->get();
    }

    public function listarActivos(): Collection
    {
        return Tarifario::where('estado', true)
            ->orderBy('tipo_vehiculo')
            ->orderBy('desde_minutos')
            ->get();
    }

    public function listarActivosPorTipo(string $tipo): Collection
    {
        return Tarifario::where('tipo_vehiculo', $tipo)
            ->where('estado', true)
            ->orderBy('desde_minutos')
            ->get();
    }

    public function obtenerTarifaPorTipoYMinutos(string $tipo, int $minutos): ?Tarifario
    {
        return Tarifario::where('tipo_vehiculo', $tipo)
            ->where('estado', true)
            ->where('desde_minutos', '<=', $minutos)
            ->where('hasta_minutos', '>=', $minutos)
            ->first();
    }

    public function existeRangoSolapado(string $tipo, int $desdeMinutos, int $hastaMinutos, ?int $excluyendoId = null): bool
    {
        $query = Tarifario::where('tipo_vehiculo', $tipo)
            ->where('estado', true)
            ->where(function ($q) use ($desdeMinutos, $hastaMinutos) {
                $q->whereBetween('desde_minutos', [$desdeMinutos, $hastaMinutos])
                    ->orWhereBetween('hasta_minutos', [$desdeMinutos, $hastaMinutos])
                    ->orWhere(function ($subQ) use ($desdeMinutos, $hastaMinutos) {
                        $subQ->where('desde_minutos', '<=', $desdeMinutos)
                            ->where('hasta_minutos', '>=', $hastaMinutos);
                    });
            });

        if ($excluyendoId !== null) {
            $query->where('id', '!=', $excluyendoId);
        }

        return $query->exists();
    }

   public function crear(array $data, int $usuarioCreadorId): Tarifario
{
    return DB::transaction(function () use ($data, $usuarioCreadorId) {
        $desde = (int) $data['desde_minutos'];
        $hasta = (int) $data['hasta_minutos'];

        if ($desde < 0 || $hasta < $desde) {
            throw new \Exception('El rango de minutos no es válido.');
        }

        if (($data['estado'] ?? true) && $this->existeRangoSolapado(
            $data['tipo_vehiculo'],
            $desde,
            $hasta
        )) {
            throw new \Exception('El rango de minutos se superpone con una tarifa existente para este tipo de vehículo.');
        }

        $data['usuario_creador_id'] = $usuarioCreadorId;

        return Tarifario::create($data);
    });
}

    public function actualizar(Tarifario $tarifario, array $data, int $usuarioModificadorId): Tarifario
{
    return DB::transaction(function () use ($tarifario, $data, $usuarioModificadorId) {
        $tarifarioActual = Tarifario::lockForUpdate()->find($tarifario->id);

        if (!$tarifarioActual) {
            throw new \Exception('La tarifa no existe.');
        }

        $tipo = $data['tipo_vehiculo'] ?? $tarifarioActual->tipo_vehiculo;
        $desde = (int) ($data['desde_minutos'] ?? $tarifarioActual->desde_minutos);
        $hasta = (int) ($data['hasta_minutos'] ?? $tarifarioActual->hasta_minutos);
        $estado = $data['estado'] ?? $tarifarioActual->estado;

        if ($desde < 0 || $hasta < $desde) {
            throw new \Exception('El rango de minutos no es válido.');
        }

        if ($estado && $this->existeRangoSolapado(
            $tipo,
            $desde,
            $hasta,
            $tarifarioActual->id
        )) {
            throw new \Exception('El rango de minutos se superpone con una tarifa existente para este tipo de vehículo.');
        }

        $data['usuario_modificador_id'] = $usuarioModificadorId;

        $tarifarioActual->update($data);

        return $tarifarioActual->fresh();
    });
}
    public function eliminar(Tarifario $tarifario, int $usuarioEliminadorId): bool
{
    return DB::transaction(function () use ($tarifario, $usuarioEliminadorId) {
        $tarifarioActual = Tarifario::lockForUpdate()->find($tarifario->id);

        if (!$tarifarioActual) {
            throw new \Exception('La tarifa no existe.');
        }

        $tarifarioActual->usuario_eliminador_id = $usuarioEliminadorId;
        $tarifarioActual->save();

        return $tarifarioActual->delete();
    });
}

   public function restaurar(int $id): ?Tarifario
{
    return DB::transaction(function () use ($id) {
        $tarifario = Tarifario::withTrashed()
            ->lockForUpdate()
            ->find($id);

        if (!$tarifario) {
            return null;
        }

        if (!$tarifario->trashed()) {
            return $tarifario;
        }

        if ($tarifario->estado && $this->existeRangoSolapado(
            $tarifario->tipo_vehiculo,
            $tarifario->desde_minutos,
            $tarifario->hasta_minutos,
            $tarifario->id
        )) {
            throw new \Exception('No se puede restaurar la tarifa porque su rango se superpone con otra tarifa activa.');
        }

        $tarifario->restore();

        return $tarifario->fresh();
    });
}

    public function calcularCobro(string $tipo, int $minutos): ?array
    {
        $tarifa = $this->obtenerTarifaPorTipoYMinutos($tipo, $minutos);

        if (!$tarifa) {
            return null;
        }

        return [
            'tarifario_id' => $tarifa->id,
            'desde_minutos' => $tarifa->desde_minutos,
            'hasta_minutos' => $tarifa->hasta_minutos,
            'precio' => $tarifa->precio,
            'minutos_cobrados' => $minutos,
        ];
    }
}
