<?php

namespace App\Http\Controllers;

use App\Models\Auto;
use App\Models\Espacio;
use App\Models\Piso;
use App\Models\Recepcion;
use App\Services\AutoService;
use App\Services\EspacioService;
use App\Services\PisoService;
use App\Services\RecepcionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecepcionController extends Controller
{
    public function __construct(
        private readonly AutoService $autoService,
        private readonly PisoService $pisoService,
        private readonly EspacioService $espacioService,
        private readonly RecepcionService $recepcionService
    ) {}

    /**
     * Datos iniciales del módulo de recepción.
     */
    public function index(): JsonResponse
    {
        $pisos = $this->pisoService->listarActivos()
            ->map(fn ($piso) => [
                'id' => $piso->id,
                'nombre' => $piso->nombre,
                'capacidad' => $piso->capacidad,
            ]);

        $recepciones = Recepcion::with([
            'auto',
            'espacio.piso',
            'usuarioRecepcion',
        ])
            ->where('estado', 'activo')
            ->orderByDesc('fecha_hora_ingreso')
            ->get();

        return response()->json([
            'pisos' => $pisos,
            'recepciones' => $recepciones,
            'total_vehiculos' => $recepciones->count(),
        ]);
    }

    /**
     * Consultar espacios disponibles por piso y tipo de vehículo.
     */
    public function espaciosDisponibles(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'piso_id' => ['required', 'integer', 'exists:pisos,id'],
            'tipo' => ['required', Rule::in(['vehiculo', 'motocicleta'])],
        ]);

        $piso = $this->pisoService->obtenerPorId($validated['piso_id']);

        if (!$piso || !$piso->estado) {
            return response()->json([
                'message' => 'El piso no está habilitado.',
            ], 422);
        }

        $espacios = $this->espacioService
            ->listarDisponiblesPorPisoYTipo(
                $piso->id,
                $validated['tipo']
            )
            ->filter(function ($espacio) {
                return !$espacio->recepciones()
                    ->where('estado', 'activo')
                    ->exists()
                    && !$espacio->asignacionesEspacios()
                    ->where('estado', true)
                    ->whereNull('fecha_fin')
                    ->exists();
            })
            ->values()
            ->map(fn ($espacio) => [
                'id' => $espacio->id,
                'codigo' => $espacio->codigo,
                'tipo' => $espacio->tipo,
            ]);

        return response()->json([
            'espacios' => $espacios,
        ]);
    }

    /**
     * Registrar vehículo e ingreso en una sola operación.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'placa' => ['required', 'string', 'max:20'],
            'tipo' => ['required', Rule::in(['vehiculo', 'motocicleta'])],
            'categoria_parqueo' => [
                'required',
                Rule::in(['propietario', 'cliente', 'administrativo']),
            ],
            'piso_id' => ['required', 'integer', 'exists:pisos,id'],
            'espacio_id' => ['required', 'integer', 'exists:espacios,id'],
        ]);

        try {
            $recepcion = DB::transaction(function () use ($validated) {
                $usuarioId = auth()->id();

                $placa = strtoupper(
                    preg_replace('/\s+/', '', trim($validated['placa']))
                );

                $auto = Auto::withTrashed()
                    ->where('placa', $placa)
                    ->lockForUpdate()
                    ->first();

                if ($auto && $auto->trashed()) {
                    throw new \DomainException(
                        'La placa pertenece a un vehículo eliminado. Debe restaurarse antes de registrar el ingreso.'
                    );
                }

                if ($auto && !$auto->estado) {
                    throw new \DomainException(
                        'El vehículo está deshabilitado.'
                    );
                }

                if ($auto) {
                    if (
                        $auto->tipo !== $validated['tipo']
                        || $auto->categoria_parqueo !== $validated['categoria_parqueo']
                    ) {
                        throw new \DomainException(
                            'La placa ya está registrada con otro tipo o categoría de vehículo.'
                        );
                    }
                } else {
                    $auto = $this->autoService->crear([
                        'placa' => $placa,
                        'tipo' => $validated['tipo'],
                        'categoria_parqueo' => $validated['categoria_parqueo'],
                        'estado' => true,
                    ], $usuarioId);
                }

                if ($this->recepcionService->tieneRecepcionActiva($auto->id)) {
                    throw new \DomainException(
                        'Este vehículo ya tiene un ingreso activo en el parqueo.'
                    );
                }

                $piso = $this->pisoService->obtenerPorId(
                    $validated['piso_id']
                );

                if (!$piso || !$piso->estado) {
                    throw new \DomainException(
                        'El piso seleccionado no está habilitado.'
                    );
                }

                $espacio = Espacio::with('piso')
                    ->lockForUpdate()
                    ->find($validated['espacio_id']);

                if (!$espacio || $espacio->piso_id != $piso->id) {
                    throw new \DomainException(
                        'El espacio no pertenece al piso seleccionado.'
                    );
                }

                if ($espacio->tipo !== $auto->tipo) {
                    throw new \DomainException(
                        'El espacio no es compatible con el tipo de vehículo.'
                    );
                }

                if ($auto->categoria_parqueo === 'propietario') {
                    $asignacion = $auto->asignacionesEspacios()
                        ->where('estado', true)
                        ->whereNull('fecha_fin')
                        ->first();

                    if (!$asignacion || $asignacion->espacio_id != $espacio->id) {
                        throw new \DomainException(
                            'El propietario debe ingresar utilizando su espacio asignado permanentemente.'
                        );
                    }
                } else {
                    if ($espacio->estado !== 'disponible') {
                        throw new \DomainException(
                            'El espacio seleccionado no está disponible.'
                        );
                    }

                    if ($espacio->asignacionesEspacios()
                        ->where('estado', true)
                        ->whereNull('fecha_fin')
                        ->exists()) {
                        throw new \DomainException(
                            'El espacio ya tiene una asignación activa.'
                        );
                    }
                }

                return $this->recepcionService->crear([
                    'auto_id' => $auto->id,
                    'espacio_id' => $espacio->id,
                ], $usuarioId);
            });

            $recepcion->load([
                'auto',
                'espacio.piso',
                'usuarioRecepcion',
            ]);

            return response()->json([
                'message' => 'Ingreso registrado correctamente.',
                'recepcion' => $recepcion,
                'ticket' => [
                    'numero' => $recepcion->numero_ticket,
                    'fecha' => $recepcion->fecha_ticket,
                    'placa' => $recepcion->auto->placa,
                    'tipo' => $recepcion->auto->tipo,
                    'piso' => $recepcion->espacio->piso->nombre,
                    'espacio' => $recepcion->espacio->codigo,
                    'fecha_hora_ingreso' => $recepcion->fecha_hora_ingreso,
                ],
            ], 201);

        } catch (\DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'No fue posible registrar el ingreso. Intenta nuevamente.',
            ], 500);
        }
    }
}
