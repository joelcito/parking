<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracionParqueoRequest;
use App\Models\SiatUnidadMedida;
use App\Services\ConfiguracionParqueoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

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
            'catalogos' => [
                'actividades' => DB::table('depende_actividades')->whereNull('deleted_at')
                    ->where('sucursal_id', auth()->user()->sucursal_id)->where('punto_venta_id', auth()->user()->punto_venta_id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))->select('codigo_caeb', 'descripcion')->distinct()->orderBy('descripcion')->get(),
                'servicios' => DB::table('producto_servicios')->whereNull('deleted_at')
                    ->where('sucursal_id', auth()->user()->sucursal_id)->where('punto_venta_id', auth()->user()->punto_venta_id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))->select('codigo_actividad', 'codigo_producto', 'descripcion_producto')->distinct()->orderBy('descripcion_producto')->get(),
                'unidades' => SiatUnidadMedida::orderBy('descripcion')->get(['codigo_clasificador', 'descripcion']),
            ],
        ]);
    }

    public function update(ConfiguracionParqueoRequest $request): JsonResponse
    {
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
