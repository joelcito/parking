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
use App\Models\Factura;

class RecepcionController extends Controller
{
    public function __construct(
        private readonly AutoService $autoService,
        private readonly PisoService $pisoService,
        private readonly EspacioService $espacioService,
        private readonly RecepcionService $recepcionService
    ) {}


// public function index(Request $request): JsonResponse
// {
//     $pisos = $this->pisoService->listarActivos()
//         ->map(fn ($piso) => [
//             'id' => $piso->id,
//             'nombre' => $piso->nombre,
//             'capacidad' => $piso->capacidad,
//         ]);

//     $recepciones = Recepcion::with([
//         'auto',
//         'espacio.piso',
//         'usuarioRecepcion',
//     ])
//         ->where('estado', 'activo')
//         ->orderByDesc('fecha_hora_ingreso')
//         ->get()
//         ->map(fn ($recepcion) => [
//             'id' => $recepcion->id,
//             'numero_ticket' => $recepcion->numero_ticket,
//             'fecha_hora_ingreso' => $recepcion->fecha_hora_ingreso,
//             'categoria_parqueo' => $recepcion->auto?->categoria_parqueo,
//             'estado' => $recepcion->estado,
//             'auto' => [
//                 'placa' => $recepcion->auto?->placa,
//                 'tipo' => $recepcion->auto?->tipo,
//             ],
//             'espacio' => [
//                 'codigo' => $recepcion->espacio?->codigo,
//                 'piso' => [
//                     'nombre' => $recepcion->espacio?->piso?->nombre,
//                 ],
//             ],
//         ])
//         ->values();

//     return response()->json([
//         'pisos' => $pisos,
//         'recepciones' => $recepciones,
//         'total_vehiculos' => $recepciones->count(),
//     ]);
// }

 

public function index(Request $request): JsonResponse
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
        ->orderByDesc('fecha_hora_ingreso')
        ->get();
    $facturas = Factura::whereIn(
        'recepcion_id',
        $recepciones->pluck('id')
    )
        ->get()
        ->keyBy('recepcion_id');

    $recepciones = $recepciones
        ->map(function ($recepcion) use ($facturas) {
            $factura = $facturas->get($recepcion->id);

            return [
                'id' => $recepcion->id,
                'numero_ticket' => $recepcion->numero_ticket,
                'fecha_hora_ingreso' => $recepcion->fecha_hora_ingreso,
                'categoria_parqueo' => $recepcion->auto?->categoria_parqueo,
                'estado' => $recepcion->estado,

                'auto' => [
                    'placa' => $recepcion->auto?->placa,
                    'tipo' => $recepcion->auto?->tipo,
                ],

                'espacio' => [
                    'codigo' => $recepcion->espacio?->codigo,
                    'piso' => [
                        'nombre' => $recepcion->espacio?->piso?->nombre,
                    ],
                ],

               
                'factura' => $factura ? [
                    'id' => $factura->id,
                    'estado' => $factura->estado,
                    'estado_facturacion' => $factura->estado_facturacion,
                    'monto_total' => $factura->monto_total,
                    'fecha_pago' => $factura->fecha_pago,
                ] : null,
            ];
        })
        ->values();

    return response()->json([
        'pisos' => $pisos,
        'recepciones' => $recepciones,
        'total_vehiculos' => $recepciones->count(),
    ]);
}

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


public function espaciosReservados(): JsonResponse
{
    $espacios = Espacio::with('piso:id,nombre')
        ->where('estado', 'reservado')
        ->whereNotNull('propietario_nombre')
        ->whereHas('piso', function ($query) {
            $query->where('estado', true);
        })
        ->whereDoesntHave('recepciones', function ($query) {
            $query->where('estado', 'activo');
        })
        ->orderBy('piso_id')
        ->orderBy('codigo')
        ->get()
        ->map(function ($espacio) {
            return [
                'id' => $espacio->id,
                'codigo' => $espacio->codigo,
                'tipo' => $espacio->tipo,
                'piso_id' => $espacio->piso_id,
                'piso' => $espacio->piso?->nombre,
                'propietario_nombre' => $espacio->propietario_nombre,
                'placa_reservada' => $espacio->placa_reservada,
            ];
        })
        ->values();

    return response()->json([
        'espacios' => $espacios,
    ]);
}

  
public function consultarPorPlaca(Request $request): JsonResponse
{
    $validated = $request->validate([
        'placa' => ['required', 'string', 'max:20'],
    ]);

    $placa = strtoupper(
        preg_replace('/\s+/', '', trim($validated['placa']))
    );

    $auto = Auto::withTrashed()
        ->where('placa', $placa)
        ->first();

    $recepcionActiva = $auto
        ? $this->recepcionService->obtenerRecepcionActivaDelAuto($auto->id)
        : null;

    $espacio = Espacio::with('piso:id,nombre')
        ->whereRaw(
            "UPPER(REPLACE(placa_reservada, ' ', '')) = ?",
            [$placa]
        )
        ->whereIn('estado', ['reservado', 'ocupado'])
        ->whereHas('piso', function ($query) {
            $query->where('estado', true);
        })
        ->first();

    if ($recepcionActiva) {
        return response()->json([
            'placa' => $placa,
            'ya_en_parqueo' => true,
            'reservado' => false,
            'bloqueado' => true,
            'tipo' => $auto?->tipo,
            'message' => 'Este vehículo ya se encuentra en el parqueo.',
        ]);
    }

    if ($espacio) {
        $reservado = $espacio->estado === 'reservado';

        return response()->json([
            'placa' => $placa,
            'ya_en_parqueo' => !$reservado,
            'reservado' => $reservado,
            'bloqueado' => true,
            'tipo' => $auto?->tipo,
            'espacio' => [
                'id' => $espacio->id,
                'codigo' => $espacio->codigo,
                'tipo' => $espacio->tipo,
                'piso_id' => $espacio->piso_id,
                'piso' => $espacio->piso?->nombre,
                'estado' => $espacio->estado,
            ],
            'message' => $reservado
                ? 'Esta matrícula tiene un espacio reservado.'
                : 'Esta matrícula ya tiene un espacio ocupado.',
        ]);
    }

    return response()->json([
        'placa' => $placa,
        'ya_en_parqueo' => false,
        'reservado' => false,
        'bloqueado' => false,
        'tipo' => $auto?->tipo,
        'message' => 'Matrícula disponible para registrar el ingreso.',
    ]);
}
   
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
                'placa' => [
                'required',
                'string',
                'max:20',
            ],
            'auto_id' => [
                'nullable',
                'integer',
                'exists:autos,id',
            ],
            'tipo' => [
                'required',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
                'categoria_parqueo' => [
                    'required',
                    Rule::in(['propietario', 'cliente', 'administrativo']),
                ],
                'piso_id' => ['required', 'integer', 'exists:pisos,id'],
                'espacio_id' => ['required', 'integer', 'exists:espacios,id'],
            ]);

            try {
            $recepcion = DB::transaction(function () use ($validated) {
            $caja = \App\Models\Caja::abierta()
                ->lockForUpdate()
                ->first();

            if (!$caja) {
                throw new \DomainException(
                    'No se puede recepcionar vehículos. Primero debe abrir una caja.'
                );
            }

            $usuarioId = auth()->id();
            $categoria = $validated['categoria_parqueo'];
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
                throw new \DomainException('El vehículo está deshabilitado.');
            }

            if ($auto) {
                if (
                    $auto->tipo !== $validated['tipo']
                    || $auto->categoria_parqueo !== $categoria
                ) {
                    throw new \DomainException(
                        'La placa ya está registrada con otro tipo o categoría de vehículo.'
                    );
                }
            } else {
                $auto = $this->autoService->crear([
                    'placa' => $placa,
                    'tipo' => $validated['tipo'],
                    'categoria_parqueo' => $categoria,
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

                if (
                    $espacio->estado !== 'reservado'
                    || empty($espacio->propietario_nombre)
                ) {
                    throw new \DomainException(
                        'Debes seleccionar un espacio reservado para propietarios.'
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
                        'El espacio ya tiene una asignación permanente.'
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
