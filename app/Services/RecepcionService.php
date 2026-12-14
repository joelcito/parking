<?php

namespace App\Services;

use App\Models\Auto;
use App\Models\Espacio;
use App\Models\Recepcion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\ConfiguracionCobro;

class RecepcionService
{
    protected AsignacionEspacioService $asignacionEspacioService;
    protected EspacioService $espacioService;

    public function __construct(AsignacionEspacioService $asignacionEspacioService, EspacioService $espacioService)
    {
        $this->asignacionEspacioService = $asignacionEspacioService;
        $this->espacioService = $espacioService;
    }

    public function listar(): Collection
    {
        return Recepcion::all();
    }

    public function obtenerPorId(int $id): ?Recepcion
    {
        return Recepcion::find($id);
    }

    public function listarPorAuto(int $autoId): Collection
    {
        return Recepcion::where('auto_id', $autoId)->get();
    }

    public function listarPorEspacio(int $espacioId): Collection
    {
        return Recepcion::where('espacio_id', $espacioId)->get();
    }

    public function listarActivas(): Collection
    {
        return Recepcion::where('estado', 'activo')->get();
    }

    public function listarPorFecha(Carbon $fecha): Collection
    {
        return Recepcion::whereDate('fecha_hora_ingreso', $fecha)->get();
    }

    public function listarPorFechaYEstado(Carbon $fecha, string $estado): Collection
    {
        return Recepcion::whereDate('fecha_hora_ingreso', $fecha)
            ->where('estado', $estado)
            ->get();
    }

    public function obtenerRecepcionActivaDelAuto(int $autoId): ?Recepcion
    {
        return Recepcion::where('auto_id', $autoId)
            ->where('estado', 'activo')
            ->first();
    }

    public function tieneRecepcionActiva(int $autoId): bool
    {
        return $this->obtenerRecepcionActivaDelAuto($autoId) !== null;
    }

    public function obtenerUltimoNumeroTicketDelDia(Carbon $fecha): int
    {
        $ultimoTicket = Recepcion::whereDate('fecha_ticket', $fecha)
            ->whereNotNull('numero_ticket')
            ->orderByDesc('numero_ticket')
            ->first();

        return $ultimoTicket ? $ultimoTicket->numero_ticket : 0;
    }

    public function existeTicketEnDia(Carbon $fecha, int $numeroTicket): bool
    {
        return Recepcion::whereDate('fecha_ticket', $fecha)
            ->where('numero_ticket', $numeroTicket)
            ->exists();
    }


    private function esAsignacionPermanente(Auto $auto): bool
{
    return $auto->categoria_parqueo === 'propietario';
}

    public function crear(array $data, int $usuarioRecepcionId): Recepcion
{
    return DB::transaction(function () use ($data, $usuarioRecepcionId) {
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

        if ($this->tieneRecepcionActiva($autoId)) {
            throw new \Exception('El vehículo ya tiene una recepción activa.');
        }

        if ($auto->tipo !== $espacio->tipo) {
            throw new \Exception(
                "El tipo de vehículo ({$auto->tipo}) no es compatible con el tipo de espacio ({$espacio->tipo})."
            );
        }

        if (
            Recepcion::where('espacio_id', $espacio->id)
                ->where('estado', 'activo')
                ->exists()
        ) {
            throw new \DomainException('El espacio ya tiene una recepción activa.');
        }

        $esPermanente = $this->esAsignacionPermanente($auto);


       
        if ($auto->categoria_parqueo === 'propietario') {

            if ($espacio->estado !== 'reservado') {
                throw new \DomainException(
                    'Debes seleccionar un espacio reservado para propietarios.'
                );
            }

        } else {

            if ($espacio->estado !== 'disponible') {
                throw new \DomainException(
                    'El espacio no está disponible.'
                );
            }

            $tieneAsignacionPermanente = $espacio->asignacionesEspacios()
                ->where('estado', true)
                ->whereNull('fecha_fin')
                ->exists();

            if ($tieneAsignacionPermanente) {
                throw new \DomainException(
                    'El espacio tiene una asignación permanente.'
                );
            }
        }

        $data['usuario_recepcion_id'] = $usuarioRecepcionId;
        $data['usuario_creador_id'] = $usuarioRecepcionId;
        $data['estado'] = 'activo';

        if (!isset($data['fecha_hora_ingreso'])) {
            $data['fecha_hora_ingreso'] = now();
        }

        $fechaIngreso = Carbon::parse($data['fecha_hora_ingreso']);
        $data['fecha_ticket'] = $fechaIngreso->toDateString();

        if (!$esPermanente) {
            $asignacionTemporal = $this->asignacionEspacioService->crear(
                [
                    'auto_id' => $autoId,
                    'espacio_id' => $espacioId,
                    'fecha_asignacion' => $fechaIngreso,
                ],
                $usuarioRecepcionId
            );

            if (!$asignacionTemporal) {
                throw new \Exception('No se pudo crear la asignación temporal.');
            }
        }

        $espacio->estado = 'ocupado';
        $espacio->usuario_modificador_id = $usuarioRecepcionId;
        $espacio->save();

        $data['numero_ticket'] = $this->generarNumeroTicketConBloqueoReal(
            $fechaIngreso
        );

        return Recepcion::create($data);
    });
}
    
    private function generarNumeroTicketConBloqueoReal(Carbon $fecha): int
    {
        $fechaStr = $fecha->toDateString();
        $ultimoTicket = Recepcion::where('fecha_ticket', $fechaStr)
            ->whereNotNull('numero_ticket')
            ->max('numero_ticket') ?? 0;
        DB::table('secuencias_tickets')->insertOrIgnore([
            'fecha' => $fechaStr,
            'ultimo_numero' => $ultimoTicket,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secuencia = DB::table('secuencias_tickets')
            ->where('fecha', $fechaStr)
            ->lockForUpdate()
            ->first();

        $ultimoNumero = max(
            (int) $secuencia->ultimo_numero,
            (int) $ultimoTicket
        );

        $nuevoNumero = $ultimoNumero + 1;

        DB::table('secuencias_tickets')
            ->where('fecha', $fechaStr)
            ->update([
                'ultimo_numero' => $nuevoNumero,
                'updated_at' => now(),
            ]);

        return $nuevoNumero;
    }


    public function registrarSalida(
    Recepcion $recepcion,
    int $usuarioSalidaId,
    int $usuarioModificadorId
): Recepcion {
    return DB::transaction(function () use (
        $recepcion,
        $usuarioSalidaId,
        $usuarioModificadorId
    ) {
        $recepcion = Recepcion::lockForUpdate()->find($recepcion->id);

        if (!$recepcion) {
            throw new \Exception('La recepción no existe.');
        }

        if ($recepcion->estado !== 'activo') {
            throw new \Exception('Solo se pueden registrar salidas de recepciones activas.');
        }

        if (!is_null($recepcion->fecha_hora_salida)) {
            throw new \Exception('Esta recepción ya tiene registrada una salida.');
        }

        $auto = Auto::lockForUpdate()->find($recepcion->auto_id);
        $espacio = Espacio::lockForUpdate()->find($recepcion->espacio_id);

        if (!$auto || !$espacio) {
            throw new \Exception('El vehículo o el espacio no existe.');
        }

        $esPermanente = $this->esAsignacionPermanente($auto);

        $recepcion->fecha_hora_salida = now();
        $recepcion->usuario_salida_id = $usuarioSalidaId;
        $recepcion->estado = 'finalizado';
        $recepcion->usuario_modificador_id = $usuarioModificadorId;
        $recepcion->save();

        if (!$esPermanente) {
            $asignacion = $this->asignacionEspacioService
                ->finalizarAsignacionTemporalDelVehiculo(
                    $auto->id,
                    $espacio->id,
                    $usuarioModificadorId
                );

            if (!$asignacion) {
                throw new \Exception(
                    'No se encontró la asignación temporal del vehículo.'
                );
            }
        }

        $otrasRecepcionesActivas = Recepcion::where('espacio_id', $espacio->id)
            ->where('estado', 'activo')
            ->exists();

        if (!$otrasRecepcionesActivas) {
            $espacio->estado = $esPermanente ? 'reservado' : 'disponible';
            $espacio->usuario_modificador_id = $usuarioModificadorId;

            if (!$esPermanente) {
                $espacio->propietario_nombre = null;
                $espacio->placa_reservada = null;
            }

            $espacio->save();
        }

        return $recepcion;
    });
}

 
public function cancelar(
    Recepcion $recepcion,
    int $usuarioModificadorId
): Recepcion {
    return DB::transaction(function () use ($recepcion, $usuarioModificadorId) {
        $recepcion = Recepcion::lockForUpdate()->find($recepcion->id);

        if (!$recepcion) {
            throw new \Exception('La recepción no existe.');
        }

        if ($recepcion->estado === 'cancelado') {
            throw new \Exception('Esta recepción ya fue cancelada.');
        }

        if (
            $recepcion->estado === 'finalizado' &&
            $recepcion->factura()->exists()
        ) {
            throw new \Exception(
                'No se puede cancelar una recepción que tiene factura generada.'
            );
        }

        if ($recepcion->estado !== 'activo') {
            throw new \Exception(
                'Solo se pueden cancelar recepciones activas.'
            );
        }

        $auto = Auto::lockForUpdate()->find($recepcion->auto_id);
        $espacio = Espacio::lockForUpdate()->find($recepcion->espacio_id);

        if (!$auto || !$espacio) {
            throw new \Exception('El vehículo o el espacio no existe.');
        }

        // Validar tolerancia únicamente para clientes.
        if ($auto->categoria_parqueo === 'cliente') {
            $configuracion = ConfiguracionCobro::where(
                'tipo_vehiculo',
                $auto->tipo
            )
                ->where('estado', true)
                ->first();

            if (!$configuracion) {
                throw new \DomainException(
                    'No existe una configuración de cobro activa para este tipo de vehículo.'
                );
            }

            $fechaIngreso = Carbon::parse(
                $recepcion->fecha_hora_ingreso
            );

            $segundosTranscurridos = $fechaIngreso->diffInSeconds(now());
            $segundosTolerancia = (int) $configuracion->minutos_tolerancia * 60;

            if ($segundosTranscurridos > $segundosTolerancia) {
                throw new \DomainException(
                    'Se superó el tiempo de tolerancia de '
                    . $configuracion->minutos_tolerancia
                    . ' minutos. Debe realizarse el cobro correspondiente.'
                );
            }
        }

        $esPermanente = $this->esAsignacionPermanente($auto);

        // Cerrar asignación temporal.
        if (!$esPermanente) {
            $asignacion = $this->asignacionEspacioService
                ->finalizarAsignacionTemporalDelVehiculo(
                    $auto->id,
                    $espacio->id,
                    $usuarioModificadorId
                );

            if (!$asignacion) {
                throw new \Exception(
                    'No se encontró la asignación temporal del vehículo.'
                );
            }
        }

        // Cancelar recepción.
        $recepcion->estado = 'cancelado';
        $recepcion->fecha_hora_salida = now();
        $recepcion->usuario_salida_id = $usuarioModificadorId;
        $recepcion->usuario_modificador_id = $usuarioModificadorId;
        $recepcion->save();

        // Verificar que no existan otras recepciones activas.
        $otrasRecepcionesActivas = Recepcion::where(
            'espacio_id',
            $espacio->id
        )
            ->where('estado', 'activo')
            ->where('id', '!=', $recepcion->id)
            ->exists();

        // Liberar espacio o devolverlo a reservado.
        if (!$otrasRecepcionesActivas) {
            $espacio->estado = $esPermanente
                ? 'reservado'
                : 'disponible';

            $espacio->usuario_modificador_id = $usuarioModificadorId;

            if (!$esPermanente) {
                $espacio->propietario_nombre = null;
                $espacio->placa_reservada = null;
            }

            $espacio->save();
        }

        return $recepcion->fresh();
    });
}


  public function actualizar(
    Recepcion $recepcion,
    array $data,
    int $usuarioModificadorId
): Recepcion {
    return DB::transaction(function () use ($recepcion, $data, $usuarioModificadorId) {
        $recepcion = Recepcion::lockForUpdate()->find($recepcion->id);

        if (!$recepcion) {
            throw new \Exception('La recepción no existe.');
        }

        if (in_array($recepcion->estado, ['finalizado', 'cancelado'], true)) {
            throw new \Exception(
                'No se pueden modificar recepciones finalizadas o canceladas.'
            );
        }

        if (
            $recepcion->estado === 'activo' &&
            (
                array_key_exists('auto_id', $data) ||
                array_key_exists('espacio_id', $data)
            )
        ) {
            throw new \Exception(
                'No se pueden cambiar auto_id ni espacio_id de una recepción activa.'
            );
        }

        unset(
            $data['estado'],
            $data['numero_ticket'],
            $data['fecha_ticket'],
            $data['fecha_hora_salida'],
            $data['usuario_salida_id'],
            $data['usuario_recepcion_id'],
            $data['usuario_creador_id']
        );

        $data['usuario_modificador_id'] = $usuarioModificadorId;

        $recepcion->update($data);

        return $recepcion->fresh();
    });
}
   public function eliminar(
    Recepcion $recepcion,
    int $usuarioEliminadorId
): bool {
    return DB::transaction(function () use ($recepcion, $usuarioEliminadorId) {
        $recepcion = Recepcion::lockForUpdate()->find($recepcion->id);

        if (!$recepcion) {
            throw new \Exception('La recepción no existe.');
        }

        if ($recepcion->factura()->exists()) {
            throw new \Exception(
                'No se puede eliminar una recepción que tiene factura generada.'
            );
        }

        if ($recepcion->estado === 'activo') {
            throw new \Exception(
                'No se puede eliminar una recepción activa. Finalícela o cancélela primero.'
            );
        }

        $recepcion->usuario_eliminador_id = $usuarioEliminadorId;
        $recepcion->save();

        return $recepcion->delete();
    });
}

    public function restaurar(int $id): ?Recepcion
{
    return DB::transaction(function () use ($id) {
        $recepcion = Recepcion::withTrashed()
            ->lockForUpdate()
            ->find($id);

        if (!$recepcion || !$recepcion->trashed()) {
            return $recepcion;
        }

        if (Recepcion::withTrashed()
            ->whereDate('fecha_ticket', $recepcion->fecha_ticket)
            ->where('numero_ticket', $recepcion->numero_ticket)
            ->where('id', '!=', $recepcion->id)
            ->exists()) {
            throw new \Exception('No se puede restaurar: el número de ticket ya está registrado.');
        }

        $recepcion->restore();

        return $recepcion->fresh();
    });
}

    public function calcularMinutosEstancia(Recepcion $recepcion): int
    {
        if ($recepcion->estado !== 'finalizado') {
            throw new \Exception('Solo se pueden calcular minutos para recepciones finalizadas.');
        }

        if (is_null($recepcion->fecha_hora_salida)) {
            throw new \Exception('La recepción no tiene registrada una fecha de salida.');
        }

        return $recepcion->fecha_hora_ingreso->diffInMinutes($recepcion->fecha_hora_salida);
    }

    public function obtenerRecepcionesFinalizadasSinFactura(): Collection
    {
        return Recepcion::where('estado', 'finalizado')
            ->doesntHave('factura')
            ->get();
    }
}


