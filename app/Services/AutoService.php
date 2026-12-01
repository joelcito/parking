<?php

namespace App\Services;

use App\Models\Auto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AutoService
{
    public function listar(): Collection
    {
        return Auto::all();
    }

    public function obtenerPorId(int $id): ?Auto
    {
        return Auto::find($id);
    }

    public function obtenerPorPlaca(string $placa): ?Auto
    {
        return Auto::where('placa', $placa)->first();
    }

    public function listarPorTipo(string $tipo): Collection
    {
        return Auto::where('tipo', $tipo)->get();
    }

    public function listarPorCategoria(string $categoria): Collection
    {
        return Auto::where('categoria_parqueo', $categoria)->get();
    }

    public function crear(array $data, int $usuarioCreadorId): Auto
    {
        return DB::transaction(function () use ($data, $usuarioCreadorId) {
            $data['usuario_creador_id'] = $usuarioCreadorId;

            return Auto::create($data);
        });
    }

    public function actualizar(Auto $auto, array $data, int $usuarioModificadorId): Auto
{
    return DB::transaction(function () use ($auto, $data, $usuarioModificadorId) {
        $autoActual = Auto::lockForUpdate()->find($auto->id);

        if (!$autoActual) {
            throw new \Exception('El vehículo no existe.');
        }

        $camposPermitidos = [
            'placa',
            'marca',
            'modelo',
            'color',
            'tipo',
            'categoria_parqueo',
        ];

        $data = array_intersect_key($data, array_flip($camposPermitidos));

        if (empty($data)) {
            throw new \Exception('No hay datos válidos para actualizar.');
        }

        $data['usuario_modificador_id'] = $usuarioModificadorId;

        $autoActual->update($data);

        return $autoActual->fresh();
    });
}

   public function eliminar(Auto $auto, int $usuarioEliminadorId): bool
{
    return DB::transaction(function () use ($auto, $usuarioEliminadorId) {
        $autoActual = Auto::lockForUpdate()->find($auto->id);

        if (!$autoActual) {
            throw new \Exception('El vehículo no existe.');
        }

        if ($autoActual->recepciones()->exists()) {
            throw new \Exception('No se puede eliminar un vehículo que tiene historial de movimientos de parqueo.');
        }

        if ($autoActual->asignacionesEspacios()->exists()) {
            throw new \Exception('No se puede eliminar un vehículo que tiene historial de asignaciones de espacios.');
        }

        $autoActual->usuario_eliminador_id = $usuarioEliminadorId;
        $autoActual->save();

        return $autoActual->delete();
    });
}

  public function restaurar(int $id): ?Auto
{
    return DB::transaction(function () use ($id) {
        $auto = Auto::withTrashed()
            ->lockForUpdate()
            ->find($id);

        if (!$auto) {
            return null;
        }

        if (!$auto->trashed()) {
            return $auto;
        }

        $placaExistente = Auto::where('placa', $auto->placa)
            ->where('id', '!=', $auto->id)
            ->exists();

        if ($placaExistente) {
            throw new \Exception('No se puede restaurar el vehículo porque ya existe otro vehículo con esa placa.');
        }

        $auto->restore();

        return $auto->fresh();
    });
}
}
