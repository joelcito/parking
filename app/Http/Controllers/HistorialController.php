<?php

namespace App\Http\Controllers;

use App\Models\Recepcion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class HistorialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'tipo' => ['required', 'in:cobrados,ocupados,ingresados'],
            'placa' => ['nullable', 'string', 'max:20'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'tipo_vehiculo' => ['nullable', 'in:vehiculo,motocicleta'],
            'categoria' => ['nullable', 'in:cliente,propietario,administrativo'],
            'estado' => ['nullable', 'in:activo,finalizado,cancelado'],
        ]);

        $tipo = $request->input('tipo');

        $consulta = Recepcion::query()
            ->with([
                'auto',
                'espacio.piso',
                'factura',
            ]);

        // 1. VEHÍCULOS COBRADOS
        if ($tipo === 'cobrados') {
            $consulta
                ->where('estado', 'finalizado')
                ->whereHas('factura', function ($query) {
                    $query->where('estado', 'pagada');
                });
        }

        // 2. VEHÍCULOS OCUPADOS
        if ($tipo === 'ocupados') {
            $consulta->where('estado', 'activo');
        }

        // 3. HISTORIAL GENERAL DE INGRESOS
        // No se aplica una condición de estado:
        // incluye activos, finalizados y cancelados.

        // FILTRO POR PLACA
        if ($request->filled('placa')) {
            $placa = strtoupper(trim($request->placa));

            $consulta->whereHas('auto', function ($query) use ($placa) {
                $query->where('placa', 'like', "%{$placa}%");
            });
        }

        // FILTRO POR FECHA DE INGRESO
        if ($request->filled('desde')) {
            $consulta->whereDate(
                'fecha_hora_ingreso',
                '>=',
                $request->desde
            );
        }

        if ($request->filled('hasta')) {
            $consulta->whereDate(
                'fecha_hora_ingreso',
                '<=',
                $request->hasta
            );
        }

        // FILTRO POR TIPO DE VEHÍCULO
        if ($request->filled('tipo_vehiculo')) {
            $consulta->whereHas('auto', function ($query) use ($request) {
                $query->where('tipo', $request->tipo_vehiculo);
            });
        }

        // FILTRO POR CATEGORÍA
        if ($request->filled('categoria')) {
            $consulta->whereHas('auto', function ($query) use ($request) {
                $query->where(
                    'categoria_parqueo',
                    $request->categoria
                );
            });
        }

        // FILTRO POR ESTADO (solo tiene sentido en el historial general)
        if ($tipo === 'ingresados' && $request->filled('estado')) {
            $consulta->where('estado', $request->estado);
        }

        $recepciones = $consulta
            ->orderByDesc('fecha_hora_ingreso')
            ->get();

        $registros = $recepciones->map(function ($recepcion) {
            $auto = $recepcion->auto;
            $espacio = $recepcion->espacio;
            $piso = $espacio?->piso;
            $factura = $recepcion->factura;

            $fechaIngreso = $recepcion->fecha_hora_ingreso;
            $fechaSalida = $recepcion->fecha_hora_salida;

            // Para una recepción activa, calcular hasta el momento actual.
            $fechaFin = $fechaSalida ?: (
                $recepcion->estado === 'activo' ? now() : null
            );

            $minutos = $fechaIngreso && $fechaFin
                ? $fechaIngreso->diffInMinutes($fechaFin)
                : 0;

            $horas = intdiv((int) $minutos, 60);
            $restantes = (int) $minutos % 60;

            $tiempo = $horas > 0
                ? "{$horas} h {$restantes} min"
                : "{$restantes} min";

            $estadoTexto = match ($recepcion->estado) {
                'activo' => 'En parqueo',
                'cancelado' => 'Salió sin cobro',
                'finalizado' => $factura?->estado === 'pagada'
                    ? 'Pagado'
                    : 'Finalizado',
                default => ucfirst($recepcion->estado),
            };

            return [
                'id' => $recepcion->id,
                'placa' => $auto?->placa ?? '—',
                'tipo_vehiculo' => $auto?->tipo ?? '—',
                'categoria' => $auto?->categoria_parqueo ?? '—',

                'piso' => $piso?->nombre ?? '—',
                'espacio' => $espacio?->codigo ?? '—',

                'fecha_ingreso' => $fechaIngreso
                    ? $fechaIngreso->format('d/m/Y H:i')
                    : '—',

                'fecha_salida' => $fechaSalida
                    ? $fechaSalida->format('d/m/Y H:i')
                    : '—',

                'tiempo' => $tiempo,
                'ticket' => $recepcion->numero_ticket,

                'estado' => $recepcion->estado,
                'estado_texto' => $estadoTexto,

                'total' => $factura?->monto_total ?? 0,
                'metodo_pago' => $factura?->metodo_pago ?? '—',

                'factura' => $factura
                    ? $factura->estado_facturacion
                    : 'Sin factura',
            ];
        });

        return response()->json([
            'success' => true,
            'total' => $registros->count(),
            'registros' => $registros,
        ]);
    }
}
