<?php

namespace App\Services;

use App\Models\Piso;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PisoService
{
    public function listar(): Collection
    {
        return Piso::all();
    }

    public function obtenerPorId(int $id): ?Piso
    {
        return Piso::find($id);
    }

    public function obtenerPorNombre(string $nombre): ?Piso
    {
        return Piso::where('nombre', $nombre)->first();
    }

    public function listarActivos(): Collection
    {
        return Piso::where('estado', true)->get();
    }

    public function obtenerCapacidadDisponible(int $pisoId): int
    {
        $piso = $this->obtenerPorId($pisoId);
        if (!$piso) {
            return 0;
        }

        $espaciosOcupados = $piso->espacios()->where('estado', '!=', 'disponible')->count();

        return max(0, $piso->capacidad - $espaciosOcupados);
    }

    public function crear(array $data, int $usuarioCreadorId): Piso
    {
        return DB::transaction(function () use ($data, $usuarioCreadorId) {
            $data['usuario_creador_id'] = $usuarioCreadorId;

            return Piso::create($data);
        });
    }

   

   public function actualizar(Piso $piso, array $data, int $usuarioModificadorId): Piso
{
    return DB::transaction(function () use ($piso, $data, $usuarioModificadorId) {
        $pisoActual = Piso::lockForUpdate()->find($piso->id);

        if (!$pisoActual) {
            throw new \Exception('El piso no existe.');
        }

        $camposPermitidos = ['nombre', 'capacidad', 'estado'];
        $data = array_intersect_key($data, array_flip($camposPermitidos));

        if (empty($data)) {
            throw new \Exception('No hay datos válidos para actualizar.');
        }

        $data['usuario_modificador_id'] = $usuarioModificadorId;

        $pisoActual->update($data);

        return $pisoActual->fresh();
    });
}
public function eliminar(Piso $piso, int $usuarioEliminadorId): bool
{
    return DB::transaction(function () use ($piso, $usuarioEliminadorId) {
        $pisoActual = Piso::lockForUpdate()->find($piso->id);

        if (!$pisoActual) {
            throw new \Exception('El piso no existe.');
        }

        if ($pisoActual->espacios()->exists()) {
            throw new \Exception('No se puede eliminar un piso que contiene espacios de parqueo.');
        }

        $pisoActual->usuario_eliminador_id = $usuarioEliminadorId;
        $pisoActual->save();

        return $pisoActual->delete();
    });
}

   public function restaurar(int $id): ?Piso
{
    return DB::transaction(function () use ($id) {
        $piso = Piso::withTrashed()->lockForUpdate()->find($id);

        if (!$piso) {
            return null;
        }

        if (!$piso->trashed()) {
            return $piso;
        }

        $pisoExistente = Piso::where('nombre', $piso->nombre)
            ->where('id', '!=', $piso->id)
            ->exists();

        if ($pisoExistente) {
            throw new \Exception('No se puede restaurar el piso porque ya existe otro con ese nombre.');
        }

        $piso->restore();

        return $piso->fresh();
    });
}
}
