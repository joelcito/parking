<?php

namespace App\Http\Controllers;

use App\Http\Requests\EspacioRequest;
use App\Models\Espacio;
use App\Services\EspacioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EspacioController extends Controller
{
    public function __construct(
        private EspacioService $espacioService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $espacios = Espacio::with('piso')
            ->when($request->filled('piso_id'), function ($query) use ($request) {
                $query->where('piso_id', $request->integer('piso_id'));
            })
            ->orderBy('piso_id')
            ->orderBy('codigo')
            ->get();

        return response()->json([
            'estado' => true,
            'espacios' => $espacios,
        ]);
    }

    public function show(Espacio $espacio): JsonResponse
    {
        $espacio->load('piso');

        return response()->json([
            'estado' => true,
            'espacio' => $espacio,
        ]);
    }

    public function store(EspacioRequest $request): JsonResponse
    {
        $espacio = $this->espacioService->crear(
            $request->validated(),
            auth()->id()
        );

        return response()->json([
            'estado' => true,
            'message' => 'Espacio registrado correctamente.',
            'espacio' => $espacio,
        ], 201);
    }

    public function update(EspacioRequest $request, Espacio $espacio): JsonResponse
    {
        $espacio = $this->espacioService->actualizar(
            $espacio,
            $request->validated(),
            auth()->id()
        );

        return response()->json([
            'estado' => true,
            'message' => 'Espacio actualizado correctamente.',
            'espacio' => $espacio,
        ]);
    }

   
    
public function cambiarEstado(Request $request, Espacio $espacio): JsonResponse
{
    
    $datos = $request->validate([
        'estado' => 'required|in:disponible,reservado,mantenimiento,inactivo',
        'propietario_nombre' => 'required_if:estado,reservado|nullable|string|max:150',
        'placa_reservada' => 'nullable|string|max:20',
    ]);

    $espacio = $this->espacioService->cambiarEstado(
        $espacio,
        $datos['estado'],
        auth()->id(),
        [
            'propietario_nombre' => $datos['propietario_nombre'] ?? null,
            'placa_reservada' => $datos['placa_reservada'] ?? null,
        ]
    );

    return response()->json([
        'estado' => true,
        'message' => 'Estado del espacio actualizado correctamente.',
        'espacio' => $espacio,
    ]);
}



    public function destroy(Espacio $espacio): JsonResponse
    {
        $this->espacioService->eliminar($espacio, auth()->id());

        return response()->json([
            'estado' => true,
            'message' => 'Espacio eliminado correctamente.',
        ]);
    }

    public function restaurar(int $id): JsonResponse
    {
        $espacio = $this->espacioService->restaurar($id);

        if (!$espacio) {
            return response()->json([
                'estado' => false,
                'message' => 'No se encontró el espacio.',
            ], 404);
        }

        return response()->json([
            'estado' => true,
            'message' => 'Espacio restaurado correctamente.',
            'espacio' => $espacio,
        ]);
    }

    public function eliminadas(): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'espacios' => Espacio::onlyTrashed()->with('piso')->get(),
        ]);
    }
}
