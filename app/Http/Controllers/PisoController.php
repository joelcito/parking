<?php

namespace App\Http\Controllers;

use App\Http\Requests\PisoRequest;
use App\Models\Piso;
use App\Services\PisoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PisoController extends Controller
{
    public function __construct(
        private PisoService $pisoService
    ) {}

    public function index(): JsonResponse
    {
        $pisos = Piso::with(['espacios' => function ($query) {
            $query->orderBy('codigo');
        }])->withCount('espacios')->orderBy('id')->get();

        return response()->json([
            'estado' => true,
            'pisos' => $pisos,
        ]);
    }

    public function show(Piso $piso): JsonResponse
    {
        $piso->load('espacios');

        return response()->json([
            'estado' => true,
            'piso' => $piso,
        ]);
    }

    public function store(PisoRequest $request): JsonResponse
    {
        $piso = $this->pisoService->crear(
            $request->validated(),
            auth()->id()
        );

        return response()->json([
            'estado' => true,
            'message' => 'Piso registrado correctamente.',
            'piso' => $piso,
        ], 201);
    }

    public function update(PisoRequest $request, Piso $piso): JsonResponse
    {
        $piso = $this->pisoService->actualizar(
            $piso,
            $request->validated(),
            auth()->id()
        );

        return response()->json([
            'estado' => true,
            'message' => 'Piso actualizado correctamente.',
            'piso' => $piso,
        ]);
    }

    public function destroy(Piso $piso): JsonResponse
    {
        $this->pisoService->eliminar($piso, auth()->id());

        return response()->json([
            'estado' => true,
            'message' => 'Piso eliminado correctamente.',
        ]);
    }

    public function restaurar(int $id): JsonResponse
    {
        $piso = $this->pisoService->restaurar($id);

        if (!$piso) {
            return response()->json([
                'estado' => false,
                'message' => 'No se encontró el piso.',
            ], 404);
        }

        return response()->json([
            'estado' => true,
            'message' => 'Piso restaurado correctamente.',
            'piso' => $piso,
        ]);
    }

    public function eliminadas(): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'pisos' => Piso::onlyTrashed()->get(),
        ]);
    }
}
