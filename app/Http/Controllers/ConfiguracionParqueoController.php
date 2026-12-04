<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracionParqueoRequest;
use App\Services\ConfiguracionParqueoService;
use Illuminate\Http\JsonResponse;

class ConfiguracionParqueoController extends Controller
{
    public function __construct(
        private ConfiguracionParqueoService $configuracionService
    ) {}

    public function show(): JsonResponse
    {
        $configuracion = $this->configuracionService->obtener();

        return response()->json([
            'estado' => true,
            'configuracion' => $configuracion,
        ]);
    }

    public function update(
        ConfiguracionParqueoRequest $request
    ): JsonResponse {
        $configuracion = $this->configuracionService->guardar(
            $request->validated(),
            auth()->id()
        );

        return response()->json([
            'estado' => true,
            'message' => 'Configuración del parqueo guardada correctamente.',
            'configuracion' => $configuracion,
        ]);
    }
}