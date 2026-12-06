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

            if (!$auto->estado) {
                throw new \Exception('El vehículo está inactivo.');
            }

            $esPermanente = in_array(
            $auto->categoria_parqueo,
            ['propietario', 'administrativo'],
            true
        );

       if (!in_array(
    $auto->categoria_parqueo,
    ['propietario', 'administrativo', 'cliente'],
    true
)) {
    throw new \Exception('La categoría del vehículo no es válida.');
}

            if (!$espacio->piso || !$espacio->piso->estado) {
                throw new \Exception('No se puede asignar un espacio de un piso deshabilitado.');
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

            if ($espacio->trashed()) {
                throw new \Exception('No se puede asignar un espacio eliminado.');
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

           $asignacion = AsignacionEspacio::create($data);


if ($esPermanente) {
    $espacio->estado = 'reservado';
    $espacio->usuario_modificador_id = $usuarioCreadorId;

    $guardado = $espacio->save();

    $espacioVerificado = Espacio::find($espacio->id);

    logger()->info('DIAGNOSTICO RESERVA ESPACIO', [
        'asignacion_id' => $asignacion->id,
        'auto_id' => $auto->id,
        'categoria' => $auto->categoria_parqueo,
        'es_permanente' => $esPermanente,
        'espacio_id' => $espacio->id,
        'guardado' => $guardado,
        'estado_memoria' => $espacio->estado,
        'estado_bd' => $espacioVerificado?->estado,
        'conexion' => $espacio->getConnectionName(),
        'base_datos' => $espacio->getConnection()->getDatabaseName(),
        'tabla' => $espacio->getTable(),
    ]);
}
return $asignacion;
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

   public function registrarFechaFin(
    AsignacionEspacio $asignacion,
    int $usuarioModificadorId
): AsignacionEspacio {
    return DB::transaction(function () use ($asignacion, $usuarioModificadorId) {
        $asignacion = AsignacionEspacio::lockForUpdate()
            ->find($asignacion->id);

        if (!$asignacion) {
            throw new \Exception('La asignación no existe.');
        }

        if (!$asignacion->estado || !is_null($asignacion->fecha_fin)) {
            throw new \Exception('La asignación ya está finalizada.');
        }

        $auto = Auto::lockForUpdate()->find($asignacion->auto_id);
        $espacio = Espacio::lockForUpdate()->find($asignacion->espacio_id);

        if (!$auto || !$espacio) {
            throw new \Exception('El vehículo o el espacio no existe.');
        }

        if (!in_array(
            $auto->categoria_parqueo,
            ['propietario', 'administrativo'],
            true
        )) {
            throw new \Exception(
                'Esta operación corresponde a asignaciones permanentes.'
            );
        }

        if ($espacio->recepciones()->where('estado', 'activo')->exists()) {
            throw new \Exception(
                'No se puede finalizar la asignación mientras el vehículo esté dentro del parqueo.'
            );
        }

        $asignacion->fecha_fin = now();
        $asignacion->estado = false;
        $asignacion->usuario_modificador_id = $usuarioModificadorId;
        $asignacion->save();

        $espacio->estado = 'disponible';
        $espacio->propietario_nombre = null;
        $espacio->placa_reservada = null;
        $espacio->usuario_modificador_id = $usuarioModificadorId;
        $espacio->save();

        return $asignacion;
    });
}


    public function cambiarEspacio(
        AsignacionEspacio $asignacion,
        int $nuevoEspacioId,
        int $usuarioModificadorId
    ): AsignacionEspacio {
        return DB::transaction(function () use (
            $asignacion,
            $nuevoEspacioId,
            $usuarioModificadorId
        ) {
            $asignacion = AsignacionEspacio::lockForUpdate()
                ->find($asignacion->id);

            if (!$asignacion) {
                throw new \Exception('La asignación no existe.');
            }

            if (!$asignacion->estado || !is_null($asignacion->fecha_fin)) {
                throw new \Exception('Solo se pueden cambiar asignaciones activas.');
            }

            $auto = Auto::lockForUpdate()->find($asignacion->auto_id);
$espacioAnterior = Espacio::lockForUpdate()
    ->find($asignacion->espacio_id);
            $nuevoEspacio = Espacio::with('piso')
                ->lockForUpdate()
                ->find($nuevoEspacioId);

            if (!$auto || !$nuevoEspacio || !$espacioAnterior) {
                throw new \Exception('El vehículo o el nuevo espacio no existe.');
            }

            if (!$auto->estado) {
                throw new \Exception('El vehículo está inactivo.');
            }

            if ($nuevoEspacio->id === $asignacion->espacio_id) {
                throw new \Exception('Selecciona un espacio diferente al actual.');
            }

            if ($nuevoEspacio->trashed()) {
                throw new \Exception('El espacio fue eliminado.');
            }

            if (!$nuevoEspacio->piso || !$nuevoEspacio->piso->estado) {
                throw new \Exception('El piso está deshabilitado.');
            }

            if ($nuevoEspacio->tipo !== $auto->tipo) {
                throw new \Exception('El nuevo espacio no es compatible con el vehículo.');
            }

            if ($nuevoEspacio->estado !== 'disponible') {
                throw new \Exception('El nuevo espacio no está disponible.');
            }

            if ($nuevoEspacio->recepciones()->where('estado', 'activo')->exists()) {
                throw new \Exception('El nuevo espacio tiene una recepción activa.');
            }

            if ($this->espacioTieneAsignacionActiva($nuevoEspacioId)) {
                throw new \Exception('El nuevo espacio ya tiene una asignación activa.');
            }
            if ($espacioAnterior->recepciones()->where('estado', 'activo')->exists()) {
    throw new \Exception(
        'No se puede cambiar el espacio mientras el vehículo esté dentro del parqueo.'
    );
}

            $fechaFin = now();

            $asignacion->fecha_fin = $fechaFin;
            $asignacion->estado = false;
            $asignacion->usuario_modificador_id = $usuarioModificadorId;
            $asignacion->save();

// Conservar los datos de reserva.
$propietarioNombre = $espacioAnterior->propietario_nombre;
$placaReservada = $espacioAnterior->placa_reservada;

// Liberar el espacio anterior.
$espacioAnterior->estado = 'disponible';
$espacioAnterior->propietario_nombre = null;
$espacioAnterior->placa_reservada = null;
$espacioAnterior->usuario_modificador_id = $usuarioModificadorId;
$espacioAnterior->save();

// Reservar el nuevo espacio.
$nuevoEspacio->estado = 'reservado';
$nuevoEspacio->propietario_nombre = $propietarioNombre;
$nuevoEspacio->placa_reservada = $placaReservada;
$nuevoEspacio->usuario_modificador_id = $usuarioModificadorId;
$nuevoEspacio->save();

return AsignacionEspacio::create([
    'auto_id' => $auto->id,
    'espacio_id' => $nuevoEspacio->id,
    'fecha_asignacion' => $fechaFin,
    'estado' => true,
    'usuario_creador_id' => $usuarioModificadorId,
]);
        });
    }

   public function finalizarAsignacionTemporalDelVehiculo(int $autoId, int $espacioId, int $usuarioModificadorId): ?AsignacionEspacio
{
    return DB::transaction(function () use ($autoId, $espacioId, $usuarioModificadorId) {
        $auto = Auto::lockForUpdate()->find($autoId);

        if (!$auto) {
            throw new \Exception('El vehículo no existe.');
        }

       if (in_array($auto->categoria_parqueo, ['propietario', 'administrativo'], true)) {
            throw new \Exception('No se pueden finalizar asignaciones permanentes de propietarios o administrativos.');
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
        $asignacion = AsignacionEspacio::withTrashed()
            ->lockForUpdate()
            ->find($id);

        if (!$asignacion || !$asignacion->trashed()) {
            return $asignacion;
        }

        $auto = Auto::lockForUpdate()->find($asignacion->auto_id);
        $espacio = Espacio::with('piso')
            ->lockForUpdate()
            ->find($asignacion->espacio_id);

        if (!$auto || !$espacio) {
            throw new \Exception('El vehículo o espacio no existe.');
        }

        if (!$auto->estado) {
            throw new \Exception('El vehículo está inactivo.');
        }

        if (!$espacio->piso || !$espacio->piso->estado) {
            throw new \Exception('El piso está deshabilitado.');
        }

        if ($this->tieneAsignacionActiva($auto->id)) {
            throw new \Exception('El vehículo ya tiene una asignación activa.');
        }

        if ($this->espacioTieneAsignacionActiva($espacio->id)) {
            throw new \Exception('El espacio ya tiene una asignación activa.');
        }

        if ($espacio->recepciones()->where('estado', 'activo')->exists()) {
            throw new \Exception('El espacio tiene una recepción activa.');
        }

        $esPermanente = in_array(
            $auto->categoria_parqueo,
            ['propietario', 'administrativo'],
            true
        );

        if ($esPermanente && $espacio->estado !== 'disponible') {
            throw new \Exception('El espacio no está disponible para restaurar la asignación.');
        }

        if ($esPermanente) {
            $espacio->estado = 'reservado';
            $espacio->usuario_modificador_id = $asignacion->usuario_creador_id;
            $espacio->save();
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
