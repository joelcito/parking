<?php

namespace App\Services;

use App\Models\AsignacionEspacio;
use App\Models\Auto;
use App\Models\Espacio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AsignacionEspacioService
{
    public function listar(): Collection
    {
        return AsignacionEspacio::all();
    }

    public function obtenerPorId(int $id): ?AsignacionEspacio
    {
        return AsignacionEspacio::find($id);
    }

    public function listarPorAuto(int $autoId): Collection
    {
        return AsignacionEspacio::where('auto_id', $autoId)->get();
    }

    public function listarPorEspacio(int $espacioId): Collection
    {
        return AsignacionEspacio::where('espacio_id', $espacioId)->get();
    }

    public function obtenerAsignacionActivaDelAuto(int $autoId): ?AsignacionEspacio
    {
        return AsignacionEspacio::where('auto_id', $autoId)
            ->where('estado', true)
            ->whereNull('fecha_fin')
            ->first();
    }

    public function obtenerAsignacionActivaDelEspacio(int $espacioId): ?AsignacionEspacio
    {
        return AsignacionEspacio::where('espacio_id', $espacioId)
            ->where('estado', true)
            ->whereNull('fecha_fin')
            ->first();
    }

    public function tieneAsignacionActiva(int $autoId): bool
    {
        return $this->obtenerAsignacionActivaDelAuto($autoId) !== null;
    }

    public function espacioTieneAsignacionActiva(int $espacioId): bool
    {
        return $this->obtenerAsignacionActivaDelEspacio($espacioId) !== null;
    }

    public function crear(array $data, int $usuarioCreadorId): AsignacionEspacio
    {
        return DB::transaction(function () use ($data, $usuarioCreadorId) {
            $autoId = $data['auto_id'];
            $espacioId = $data['espacio_id'];

            $auto = Auto::lockForUpdate()->find($autoId);
            $espacio = Espacio::lockForUpdate()->find($espacioId);

            if (!$auto || !$espacio) {
                throw new \Exception('El vehículo o el espacio no existe.');
            }

            if ($auto->tipo !== $espacio->tipo) {
                throw new \Exception("El tipo de vehículo ({$auto->tipo}) no es compatible con el tipo de espacio ({$espacio->tipo}).");
            }

            if ($espacio->estado !== 'disponible') {
                throw new \Exception("El espacio no está disponible. Estado actual: {$espacio->estado}.");
            }

            if ($espacio->recepciones()->where('estado', 'activo')->exists()) {
                throw new \Exception('El espacio ya tiene una recepción activa.');
            }

            if ($this->tieneAsignacionActiva($autoId)) {
                throw new \Exception('El vehículo ya tiene una asignación activa.');
            }

            if ($this->espacioTieneAsignacionActiva($espacioId)) {
                throw new \Exception('El espacio ya tiene una asignación activa.');
            }

            if (!isset($data['fecha_asignacion'])) {
                $data['fecha_asignacion'] = now();
            }

            $data['usuario_creador_id'] = $usuarioCreadorId;
            $data['estado'] = true;

            return AsignacionEspacio::create($data);
        });
    }

    public function actualizar(AsignacionEspacio $asignacion, array $data, int $usuarioModificadorId): AsignacionEspacio
{
    return DB::transaction(function () use ($asignacion, $data, $usuarioModificadorId) {
        $asignacion = AsignacionEspacio::lockForUpdate()->find($asignacion->id);

        if (!$asignacion) {
            throw new \Exception('La asignación no existe.');
        }

        if ($asignacion->estado && is_null($asignacion->fecha_fin)) {
            if (
                array_key_exists('auto_id', $data) ||
                array_key_exists('espacio_id', $data) ||
                array_key_exists('estado', $data) ||
                array_key_exists('fecha_fin', $data)
            ) {
                throw new \Exception('No se pueden modificar vehículo, espacio, estado ni fecha_fin de una asignación activa.');
            }
        }

        $data['usuario_modificador_id'] = $usuarioModificadorId;
        $asignacion->update($data);

        return $asignacion;
    });
}

    public function registrarFechaFin(AsignacionEspacio $asignacion, int $usuarioModificadorId): AsignacionEspacio
{
    return DB::transaction(function () use ($asignacion, $usuarioModificadorId) {
        $asignacion = AsignacionEspacio::lockForUpdate()->find($asignacion->id);

        if (!$asignacion) {
            throw new \Exception('La asignación no existe.');
        }

        if (!$asignacion->estado || !is_null($asignacion->fecha_fin)) {
            throw new \Exception('La asignación ya está finalizada.');
        }

        $auto = Auto::lockForUpdate()->find($asignacion->auto_id);

        if (!$auto) {
            throw new \Exception('El vehículo no existe.');
        }

        if ($auto->categoria_parqueo === 'propietario') {
            throw new \Exception('No se pueden finalizar asignaciones permanentes de propietarios.');
        }

        $asignacion->fecha_fin = now();
        $asignacion->estado = false;
        $asignacion->usuario_modificador_id = $usuarioModificadorId;
        $asignacion->save();

        return $asignacion;
    });
}

   public function finalizarAsignacionTemporalDelVehiculo(int $autoId, int $espacioId, int $usuarioModificadorId): ?AsignacionEspacio
{
    return DB::transaction(function () use ($autoId, $espacioId, $usuarioModificadorId) {
        $auto = Auto::lockForUpdate()->find($autoId);

        if (!$auto) {
            throw new \Exception('El vehículo no existe.');
        }

        if ($auto->categoria_parqueo === 'propietario') {
            throw new \Exception('No se pueden finalizar asignaciones permanentes de propietarios.');
        }

        $asignacion = AsignacionEspacio::where('auto_id', $autoId)
            ->where('espacio_id', $espacioId)
            ->where('estado', true)
            ->whereNull('fecha_fin')
            ->lockForUpdate()
            ->first();

        if (!$asignacion) {
            return null;
        }

        $asignacion->fecha_fin = now();
        $asignacion->estado = false;
        $asignacion->usuario_modificador_id = $usuarioModificadorId;
        $asignacion->save();

        return $asignacion;
    });
}

    public function eliminar(AsignacionEspacio $asignacion, int $usuarioEliminadorId): bool
    {
        return DB::transaction(function () use ($asignacion, $usuarioEliminadorId) {
            if ($asignacion->estado === true && is_null($asignacion->fecha_fin)) {
                throw new \Exception('No se pueden eliminar asignaciones activas.');
            }

            $asignacion->usuario_eliminador_id = $usuarioEliminadorId;
            $asignacion->save();

            return $asignacion->delete();
        });
    }

    public function restaurar(int $id): ?AsignacionEspacio
    {
        return DB::transaction(function () use ($id) {
            $asignacion = AsignacionEspacio::withTrashed()->find($id);

            if (!$asignacion || !$asignacion->trashed()) {
                return $asignacion;
            }

            $auto = Auto::lockForUpdate()->find($asignacion->auto_id);
            $espacio = Espacio::lockForUpdate()->find($asignacion->espacio_id);

            if (!$auto || !$espacio) {
                throw new \Exception('El vehículo o espacio no existe.');
            }

            if ($this->tieneAsignacionActiva($auto->id)) {
                throw new \Exception('El vehículo ya tiene una asignación activa.');
            }

            if ($this->espacioTieneAsignacionActiva($espacio->id)) {
                throw new \Exception('El espacio ya tiene una asignación activa.');
            }

            $asignacion->restore();

            return $asignacion;
        });
    }

    public function listarActivas(): Collection
    {
        return AsignacionEspacio::where('estado', true)
            ->whereNull('fecha_fin')
            ->get();
    }

    public function listarHistorialPorAuto(int $autoId): Collection
    {
        return AsignacionEspacio::where('auto_id', $autoId)->get();
    }

    public function listarHistorialPorEspacio(int $espacioId): Collection
    {
        return AsignacionEspacio::where('espacio_id', $espacioId)->get();
    }
}
