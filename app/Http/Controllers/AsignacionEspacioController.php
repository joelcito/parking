<?php

namespace App\Http\Controllers;

use App\Models\AsignacionEspacio;
use App\Models\Auto;
use App\Models\Espacio;
use App\Services\AsignacionEspacioService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class AsignacionEspacioController extends Controller
{
    protected AsignacionEspacioService $asignacionService;

    public function __construct(AsignacionEspacioService $asignacionService)
    {
        $this->asignacionService = $asignacionService;
    }

    
    public function index(): JsonResponse
    {
        $perPage = request()->get('per_page', 10);
        $page = request()->get('page', 1);

        $asignaciones = AsignacionEspacio::with([
            'auto.persona',
            'espacio.piso',
            'usuarioCreador',
            'usuarioModificador',
        ])
            ->where('estado', true)
            ->whereNull('fecha_fin')
            ->whereHas('auto', function ($query) {
                $query->whereIn('categoria_parqueo', [
                    'propietario',
                    'administrativo',
                ]);
            })
            ->orderByDesc('fecha_asignacion')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $asignaciones->items(),
            'pagination' => [
                'total' => $asignaciones->total(),
                'per_page' => $asignaciones->perPage(),
                'current_page' => $asignaciones->currentPage(),
                'last_page' => $asignaciones->lastPage(),
                'from' => $asignaciones->firstItem(),
                'to' => $asignaciones->lastItem(),
            ],
        ]);
    }

   
    public function vehiculosDisponibles(): JsonResponse
    {
        $autos = Auto::with('persona')
            ->where('estado', true)
            ->whereIn('categoria_parqueo', [
                'propietario',
                'administrativo',
            ])
            ->whereHas('persona', function ($query) {
                $query->where('estado', true);
            })
            ->whereDoesntHave('asignacionesEspacios', function ($query) {
                $query->where('estado', true)
                    ->whereNull('fecha_fin');
            })
            ->orderBy('placa')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $autos,
        ]);
    }

    
    
   
    public function espaciosDisponibles(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'piso_id' => ['required', 'integer', 'exists:pisos,id'],
        ]);

        $espacios = Espacio::with('piso')
            ->where('piso_id', $validated['piso_id'])
            ->where('estado', 'disponible')
            ->whereHas('piso', function ($query) {
                $query->where('estado', true);
            })
            ->whereDoesntHave('asignacionesEspacios', function ($query) {
                $query->where('estado', true)
                    ->whereNull('fecha_fin');
            })
            ->whereDoesntHave('recepciones', function ($query) {
                $query->where('estado', 'activo');
            })
            ->orderBy('codigo')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $espacios,
        ]);
    }


    /**
     * Registrar asignación permanente.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'auto_id' => ['required', 'integer', 'exists:autos,id'],
            'espacio_id' => ['required', 'integer', 'exists:espacios,id'],
        ]);

        $auto = Auto::findOrFail($validated['auto_id']);

        if (!in_array($auto->categoria_parqueo, [
            'propietario',
            'administrativo',
        ], true)) {
            throw ValidationException::withMessages([
                'auto_id' => 'Solo se pueden asignar espacios permanentes a propietarios o administrativos.',
            ]);
        }

        if (!$auto->estado) {
            throw ValidationException::withMessages([
                'auto_id' => 'El vehículo debe estar activo.',
            ]);
        }

        try {
            $asignacion = $this->asignacionService->crear(
                $validated,
                (int) auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Asignación permanente registrada correctamente.',
                'data' => $asignacion->load([
                    'auto.persona',
                    'espacio.piso',
                ]),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Consultar una asignación.
     */
    public function show(int $id): JsonResponse
    {
        $asignacion = AsignacionEspacio::with([
            'auto.persona',
            'espacio.piso',
            'usuarioCreador',
            'usuarioModificador',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $asignacion,
        ]);
    }

    /**
     * Finalizar asignación permanente.
     *
     * No se permite finalizarla desde este módulo.
     */
    public function destroy(int $id): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Las asignaciones permanentes no se finalizan desde este módulo. Debe realizarse una reasignación autorizada.',
        ], 422);
    }


    public function finalizar(int $id): JsonResponse
{
    try {
        $asignacion = AsignacionEspacio::findOrFail($id);

        $asignacion = $this->asignacionService->registrarFechaFin(
            $asignacion,
            (int) auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'La asignación permanente fue finalizada correctamente.',
            'data' => $asignacion
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 422);
    }
}

public function cambiarEspacio(Request $request, int $id): JsonResponse
{
    $validated = $request->validate([
        'espacio_id' => [
            'required',
            'integer',
            'exists:espacios,id'
        ],
    ]);

    try {
        $asignacion = AsignacionEspacio::findOrFail($id);

        $nuevaAsignacion = $this->asignacionService->cambiarEspacio(
            $asignacion,
            (int) $validated['espacio_id'],
            (int) auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'El espacio de la asignación fue cambiado correctamente.',
            'data' => $nuevaAsignacion->load([
                'auto.persona',
                'espacio.piso'
            ]),
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 422);
    }
}

    }
