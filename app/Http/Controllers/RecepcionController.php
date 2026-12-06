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
                ->get()
                ->map(fn ($recepcion) => [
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
                ]);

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

    if (!$auto) {
        return response()->json([
            'existe' => false,
            'message' => 'Vehículo no registrado. Se registrará como nuevo.',
        ]);
    }

    if ($auto->trashed() || !$auto->estado) {
        return response()->json([
            'message' => 'El vehículo está deshabilitado o eliminado.',
        ], 422);
    }

    $recepcionActiva = $this->recepcionService
        ->obtenerRecepcionActivaDelAuto($auto->id);

    $esPermanente = in_array(
        $auto->categoria_parqueo,
        ['propietario', 'administrativo'],
        true
    );

    $respuesta = [
        'existe' => true,
        'ya_en_parqueo' => $recepcionActiva !== null,
        'auto' => [
            'id' => $auto->id,
            'placa' => $auto->placa,
            'tipo' => $auto->tipo,
            'categoria_parqueo' => $auto->categoria_parqueo,
        ],
        'asignacion_permanente' => null,
    ];

    if ($esPermanente) {
        $asignacion = $auto->asignacionesEspacios()
            ->with('espacio.piso')
            ->where('estado', true)
            ->whereNull('fecha_fin')
            ->first();

        if (!$asignacion || !$asignacion->espacio) {
            return response()->json([
                'message' => 'El vehículo no tiene una asignación permanente activa.',
            ], 422);
        }

        if (!$asignacion->espacio->piso?->estado) {
            return response()->json([
                'message' => 'El piso de la asignación permanente está deshabilitado.',
            ], 422);
        }

        $respuesta['asignacion_permanente'] = [
            'espacio_id' => $asignacion->espacio->id,
            'codigo' => $asignacion->espacio->codigo,
            'estado' => $asignacion->espacio->estado,
            'piso_id' => $asignacion->espacio->piso_id,
            'piso' => $asignacion->espacio->piso->nombre,
        ];
    }

    return response()->json($respuesta);
}
   
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
    'placa' => [
        'nullable',
        'required_if:categoria_parqueo,cliente,propietario',
        'string',
        'max:20',
    ],
    'auto_id' => [
        'nullable',
        'required_if:categoria_parqueo,administrativo',
        'integer',
        'exists:autos,id',
    ],
    'tipo' => [
        'nullable',
        'required_if:categoria_parqueo,cliente,propietario',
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
                $usuarioId = auth()->id();

             
$categoria = $validated['categoria_parqueo'];

if ($categoria === 'administrativo') {

    $auto = Auto::withTrashed()
        ->whereKey($validated['auto_id'])
        ->lockForUpdate()
        ->first();

    if (!$auto || $auto->trashed() || !$auto->estado) {
        throw new \DomainException(
            'El vehículo asociado al administrativo no está disponible.'
        );
    }

    if ($auto->categoria_parqueo !== 'administrativo') {
        throw new \DomainException(
            'El vehículo no corresponde a la categoría administrativa.'
        );
    }

} else {

    // Cliente y propietario ingresan matrícula y tipo.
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

} elseif ($auto->categoria_parqueo === 'administrativo') {

   
    $asignacion = $auto->asignacionesEspacios()
        ->where('estado', true)
        ->whereNull('fecha_fin')
        ->where('espacio_id', $espacio->id)
        ->lockForUpdate()
        ->first();

    if (!$asignacion) {
        throw new \DomainException(
            'El administrativo debe ingresar utilizando su espacio asignado permanentemente.'
        );
    }

    if ($espacio->estado !== 'reservado') {
        throw new \DomainException(
            'El espacio asignado no está reservado o ya está ocupado.'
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
