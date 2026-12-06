<?php

namespace App\Services;

use App\Models\Espacio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EspacioService
{
    public function listar(): Collection
    {
        return Espacio::all();
    }

    public function obtenerPorId(int $id): ?Espacio
    {
        return Espacio::find($id);
    }

    public function listarPorPiso(int $pisoId): Collection
    {
        return Espacio::where('piso_id', $pisoId)->get();
    }

    public function listarDisponibles(): Collection
    {
        return Espacio::where('estado', 'disponible')->get();
    }

    public function listarDisponiblesPorTipo(string $tipo): Collection
    {
        return Espacio::where('tipo', $tipo)
            ->where('estado', 'disponible')
            ->get();
    }

    public function listarPorPisoYTipo(int $pisoId, string $tipo): Collection
    {
        return Espacio::where('piso_id', $pisoId)
            ->where('tipo', $tipo)
            ->get();
    }

    public function listarDisponiblesPorPisoYTipo(int $pisoId, string $tipo): Collection
    {
        return Espacio::where('piso_id', $pisoId)
            ->where('tipo', $tipo)
            ->where('estado', 'disponible')
            ->get();
    }

    public function obtenerPorCodigoYPiso(string $codigo, int $pisoId): ?Espacio
    {
        return Espacio::where('codigo', $codigo)
            ->where('piso_id', $pisoId)
            ->first();
    }

    public function tieneAsignacionActiva(int $espacioId): bool
    {
        return Espacio::where('id', $espacioId)
            ->whereHas('asignacionesEspacios', function ($query) {
                $query->where('estado', true)
                    ->whereNull('fecha_fin');
            })
            ->exists();
    }

    public function crear(array $data, int $usuarioCreadorId): Espacio
    {
        return DB::transaction(function () use ($data, $usuarioCreadorId) {
            $data['usuario_creador_id'] = $usuarioCreadorId;

            return Espacio::create($data);
        });
    }

   public function actualizar(Espacio $espacio, array $data, int $usuarioModificadorId): Espacio
{
    return DB::transaction(function () use ($espacio, $data, $usuarioModificadorId) {
        $espacio = Espacio::lockForUpdate()->find($espacio->id);

        if (!$espacio) {
            throw new \Exception('El espacio no existe.');
        }

        if (isset($data['estado']) && $data['estado'] !== $espacio->estado) {
            throw new \Exception(
                'Para cambiar el estado del espacio debe utilizar el método cambiarEstado().'
            );
        }

        $data['usuario_modificador_id'] = $usuarioModificadorId;
        $espacio->update($data);

        return $espacio;
    });
}

   
public function cambiarEstado(
    Espacio $espacio,
    string $nuevoEstado,
    int $usuarioModificadorId,
    array $datosReserva = []
): Espacio {
    return DB::transaction(function () use (
        $espacio,
        $nuevoEstado,
        $usuarioModificadorId,
        $datosReserva
    ) {
        $espacio = Espacio::lockForUpdate()->find($espacio->id);

        if (!$espacio) {
            throw new \Exception('El espacio no existe.');
        }

        $estadosPermitidos = [
            'disponible',
            'reservado',
            'mantenimiento',
            'inactivo',
        ];

        if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
            throw new \Exception('El estado solicitado no es válido.');
        }

        if ($nuevoEstado === $espacio->estado) {
            throw new \Exception('El espacio ya tiene ese estado.');
        }

        if ($this->tieneAsignacionActiva($espacio->id)) {
            throw new \Exception(
                'No se puede modificar un espacio que tiene una asignación activa.'
            );
        }

        if ($espacio->recepciones()->where('estado', 'activo')->exists()) {
            throw new \Exception(
                'No se puede modificar un espacio que tiene una recepción activa.'
            );
        }

        if ($nuevoEstado === 'reservado') {
            $nombre = trim($datosReserva['propietario_nombre'] ?? '');

            if ($nombre === '') {
                throw new \Exception(
                    'Debe registrar el nombre del propietario para reservar el espacio.'
                );
            }

            $espacio->propietario_nombre = $nombre;

            $placa = trim($datosReserva['placa_reservada'] ?? '');

            $espacio->placa_reservada = $placa !== ''
                ? $placa
                : null;
        }

        if ($nuevoEstado === 'disponible') {
            $espacio->propietario_nombre = null;
            $espacio->placa_reservada = null;
        }

        $espacio->estado = $nuevoEstado;
        $espacio->usuario_modificador_id = $usuarioModificadorId;
        $espacio->save();

        return $espacio;
    });
}


    public function eliminar(Espacio $espacio, int $usuarioEliminadorId): bool
    {
        return DB::transaction(function () use ($espacio, $usuarioEliminadorId) {
            if ($espacio->asignacionesEspacios()->exists()) {
                throw new \Exception('No se puede eliminar un espacio que tiene historial de asignaciones.');
            }

            $espacio->usuario_eliminador_id = $usuarioEliminadorId;
            $espacio->save();

            return $espacio->delete();
        });
    }

    public function restaurar(int $id): ?Espacio
    {
        $espacio = Espacio::withTrashed()->find($id);

        if ($espacio && $espacio->trashed()) {
            $espacio->restore();
        }

        return $espacio;
    }
}
