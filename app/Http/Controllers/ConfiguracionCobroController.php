<?php

namespace App\Http\Controllers;

use App\Services\ConfiguracionCobroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConfiguracionCobroController extends Controller
{
    public function __construct(
        private ConfiguracionCobroService $configuracionService
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->configuracionService->listar(),
        ]);
    }

   public function show(string $tipo): JsonResponse
{
    abort_unless(
        in_array($tipo, ['vehiculo', 'motocicleta'], true),
        404
    );

    $configuracion = $this->configuracionService->obtenerPorTipo($tipo);

    return response()->json([
        'existe' => $configuracion !== null,
        'data' => $configuracion,
    ]);
}

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tipo_vehiculo' => [
                'required',
                Rule::in(['vehiculo', 'motocicleta']),
            ],
            'minutos_tolerancia' => ['required', 'integer', 'min:0'],
            'modalidad_cobro' => [
                'required',
                Rule::in(['hora', 'fraccion']),
            ],
            'minutos_fraccion' => ['required', 'integer', 'min:1'],
            'tarifa_diaria' => ['required', 'numeric', 'min:0'],
            'recargo_ticket_extraviado' => ['required', 'numeric', 'min:0'],
            'estado' => ['required', 'boolean'],
        ]);

        $configuracion = $this->configuracionService->guardar(
            $datos,
            $request->user()->id
        );

        return response()->json([
            'message' => 'Configuración de cobro guardada correctamente.',
            'data' => $configuracion,
        ]);
    }
}