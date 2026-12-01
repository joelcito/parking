<?php

namespace App\Services;

use App\Models\Rol;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class RolService
{
    public function listar(): Collection
    {
        return Rol::all();
    }

    public function obtenerPorId(int $id): ?Rol
    {
        return Rol::find($id);
    }

    public function crear(array $data, int $usuarioCreadorId): Rol
    {
        return DB::transaction(function () use ($data, $usuarioCreadorId) {
            $data['usuario_creador_id'] = $usuarioCreadorId;

            return Rol::create($data);
        });
    }

    public function actualizar(Rol $rol, array $data, int $usuarioModificadorId): Rol
{
    return DB::transaction(function () use ($rol, $data, $usuarioModificadorId) {
        $rolActual = Rol::lockForUpdate()->find($rol->id);

        if (!$rolActual) {
            throw new \Exception('El rol no existe.');
        }

       $camposPermitidos = ['nombre', 'estado'];
        $data = array_intersect_key($data, array_flip($camposPermitidos));

        if (empty($data)) {
            throw new \Exception('No hay datos válidos para actualizar.');
        }

        $data['usuario_modificador_id'] = $usuarioModificadorId;
        $rolActual->update($data);

        return $rolActual->fresh();
    });
}

 public function eliminar(Rol $rol, int $usuarioEliminadorId): bool
{
    return DB::transaction(function () use ($rol, $usuarioEliminadorId) {
        $rolActual = Rol::lockForUpdate()->find($rol->id);

        if (!$rolActual) {
            throw new \Exception('El rol no existe.');
        }

        if ($rolActual->usuarios()->exists()) {
            throw new \Exception('No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $rolActual->usuario_eliminador_id = $usuarioEliminadorId;
        $rolActual->save();

        return $rolActual->delete();
    });
}

   public function restaurar(int $id): ?Rol
{
    return DB::transaction(function () use ($id) {
        $rol = Rol::withTrashed()->lockForUpdate()->find($id);

        if (!$rol) {
            return null;
        }

        if (!$rol->trashed()) {
            return $rol;
        }

        $rolExistente = Rol::where('nombre', $rol->nombre)
            ->where('id', '!=', $rol->id)
            ->exists();

        if ($rolExistente) {
            throw new \Exception('No se puede restaurar el rol porque ya existe otro con ese nombre.');
        }

        $rol->restore();

        return $rol->fresh();
    });
}
}
