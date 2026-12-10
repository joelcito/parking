<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\SiatMotivoAnulacion;
use App\Services\EstadoFacturaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class EstadoFacturaController extends Controller
{
    public function motivos(): JsonResponse
    {
        return response()->json(['motivos' => SiatMotivoAnulacion::orderBy('tipo_clasificador')->get(['tipo_clasificador', 'descripcion'])]);
    }

    public function anular(Request $request, Factura $factura, EstadoFacturaService $servicio): JsonResponse
    {
        $datos = $request->validate(['motivo' => ['required', 'integer', Rule::exists('siat_motivo_anulaciones', 'tipo_clasificador')->whereNull('deleted_at')]]);

        return $this->ejecutar($factura, $servicio, false, (int) $request->user()->id, (int) $datos['motivo']);
    }

    public function revertir(Request $request, Factura $factura, EstadoFacturaService $servicio): JsonResponse
    {
        return $this->ejecutar($factura, $servicio, true, (int) $request->user()->id);
    }

    private function ejecutar(Factura $factura, EstadoFacturaService $servicio, bool $revertir, int $usuario, ?int $motivo = null): JsonResponse
    {
        try {
            $actual = $servicio->cambiar($factura, $revertir, $usuario, $motivo);

            return response()->json(['success' => true, 'message' => $revertir ? 'Anulación revertida y confirmada por SIAT.' : 'Factura anulada y confirmada por SIAT.',
                'data' => ['id' => $actual->id, 'estado' => $actual->estado, 'estado_siat' => $actual->estado_siat]]);
        } catch (Throwable $error) {
            report($error);

            return response()->json(['success' => false, 'message' => $error->getMessage()], 422);
        }
    }
}
