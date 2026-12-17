<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Factura;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CajaController extends Controller
{
    public function index()
{
    return view('cajas.listado', [
        'module' => 'cajas',
    ]);
}


public function abrir(Request $request): JsonResponse
{
    $datos = $request->validate([
        'fondo_inicial' => ['required', 'numeric', 'min:0'],
        'observaciones_apertura' => ['nullable', 'string', 'max:1000'],
    ]);

    $bloqueo = DB::selectOne(
        'SELECT GET_LOCK(?, 10) AS adquirido',
        ['parqueo_caja_unica']
    );

    if ((int) $bloqueo->adquirido !== 1) {
        return response()->json([
            'success' => false,
            'message' => 'No se pudo iniciar la apertura de caja. Intenta nuevamente.',
        ], 409);
    }

    try {
        $caja = DB::transaction(function () use ($datos) {
            $cajaAbierta = Caja::abierta()->first();
            if ($cajaAbierta) {
                throw ValidationException::withMessages([
                    'caja' => 'Ya existe una caja abierta. Debes cerrarla antes de abrir otra.',
                ]);
            }

            $usuarioId = Auth::id();
            $fondoInicial = (float) $datos['fondo_inicial'];

            return Caja::create([
                'usuario_apertura_id' => $usuarioId,
                'usuario_cierre_id' => null,
                'fecha_apertura' => now(),
                'fecha_cierre' => null,
                'fondo_inicial' => $fondoInicial,
                'total_efectivo' => 0,
                'total_tarjeta' => 0,
                'total_transferencia' => 0,
                'total_recaudado' => 0,
                'saldo_esperado' => $fondoInicial,
                'efectivo_contado' => null,
                'diferencia' => null,
                'observaciones_apertura' => $datos['observaciones_apertura'] ?? null,
                'estado' => 'abierta',
                'usuario_creador_id' => $usuarioId,
                'usuario_modificador_id' => null,
                'usuario_eliminador_id' => null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'La caja se abrió correctamente.',
            'caja' => $caja->load('usuarioApertura'),
        ], 201);
    } finally {
        DB::selectOne(
            'SELECT RELEASE_LOCK(?)',
            ['parqueo_caja_unica']
        );
    }
}

   
public function actual(): JsonResponse
{
    $caja = Caja::abierta()
        ->with(['usuarioApertura'])
        ->first();

    if (! $caja) {
        return response()->json([
            'success' => true,
            'caja' => null,
            'message' => 'No existe una caja abierta.',
        ]);
    }
    $totales = $this->calcularTotales($caja);
    return response()->json([
        'success' => true,
        'caja' => $caja,
        'totales' => $totales,
    ]);
}

private function calcularTotales(Caja $caja): array
{
    $fechaCorte = $caja->fecha_cierre ?? now();
    $facturas = Factura::query()
        ->leftJoin('siat_tipo_metodo_pagos', function ($join) {
            $join->on(
                'facturas.metodo_pago',
                '=',
                'siat_tipo_metodo_pagos.tipo_clasificador'
            )->whereNull('siat_tipo_metodo_pagos.deleted_at');
        })
        ->where('facturas.estado', 'pagada')
        ->whereBetween('facturas.fecha_pago', [
            $caja->fecha_apertura,
            $fechaCorte,
        ])
        ->select(
            'facturas.metodo_pago',
            'siat_tipo_metodo_pagos.descripcion'
        )
        ->selectRaw('SUM(facturas.monto_total) as total')
        ->groupBy(
            'facturas.metodo_pago',
            'siat_tipo_metodo_pagos.descripcion'
        )
        ->get();

    $efectivo = 0;
    $tarjeta = 0;
    $transferencia = 0;
    $otros = 0;

    foreach ($facturas as $factura) {
        $monto = (float) $factura->total;

        switch ((string) $factura->metodo_pago) {
            case '1':
                $efectivo += $monto;
                break;

            case '2':
                $tarjeta += $monto;
                break;

            case '7':
                $transferencia += $monto;
                break;

            default:
                $otros += $monto;
                break;
        }
    }

    $totalRecaudado = $efectivo
        + $tarjeta
        + $transferencia
        + $otros;

    $fondoInicial = (float) $caja->fondo_inicial;

    return [
        'efectivo' => round($efectivo, 2),
        'tarjeta' => round($tarjeta, 2),
        'transferencia' => round($transferencia, 2),
        'otros' => round($otros, 2),
        'total_recaudado' => round($totalRecaudado, 2),
        'fondo_inicial' => round($fondoInicial, 2),
        'saldo_esperado' => round(
            $fondoInicial + $efectivo,
            2
        ),
    ];
}

public function cerrar(Request $request): JsonResponse
{
    $datos = $request->validate([
        'efectivo_contado' => ['required', 'numeric', 'min:0'],
        'observaciones_cierre' => ['nullable', 'string', 'max:1000'],
    ]);
    $bloqueo = DB::selectOne(
        'SELECT GET_LOCK(?, 10) AS adquirido',
        ['parqueo_caja_unica']
    );

    if ((int) $bloqueo->adquirido !== 1) {
        return response()->json([
            'success' => false,
            'message' => 'No se pudo iniciar el cierre. Intenta nuevamente.',
        ], 409);
    }

    try {
        $caja = DB::transaction(function () use ($datos) {

            $caja = Caja::abierta()
                ->lockForUpdate()
                ->first();

            if (! $caja) {
                throw ValidationException::withMessages([
                    'caja' => 'No existe una caja abierta para cerrar.',
                ]);
            }

            $fechaCierre = now();
            $caja->fecha_cierre = $fechaCierre;
            $totales = $this->calcularTotales($caja);
            $efectivoContado = round(
                (float) $datos['efectivo_contado'],
                2
            );

            $saldoEsperado = $totales['saldo_esperado'];
            $diferencia = round(
                $efectivoContado - $saldoEsperado,
                2
            );

            $usuarioId = Auth::id();

            $caja->usuario_cierre_id = $usuarioId;
            $caja->usuario_modificador_id = $usuarioId;

            $caja->total_efectivo = $totales['efectivo'];
            $caja->total_tarjeta = $totales['tarjeta'];
            $caja->total_transferencia = $totales['transferencia'];
            $caja->total_recaudado = $totales['total_recaudado'];

            $caja->saldo_esperado = $saldoEsperado;
            $caja->efectivo_contado = $efectivoContado;
            $caja->diferencia = $diferencia;

            $caja->observaciones_cierre =
                $datos['observaciones_cierre'] ?? null;

            $caja->estado = 'cerrada';

            $caja->save();

            return $caja->load([
                'usuarioApertura',
                'usuarioCierre',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'La caja se cerró correctamente.',
            'caja' => $caja,
        ]);

    } finally {
        DB::selectOne(
            'SELECT RELEASE_LOCK(?)',
            ['parqueo_caja_unica']
        );
    }
}



public function historial(): JsonResponse
{
    $cajas = Caja::with([
            'usuarioApertura',
            'usuarioCierre',
        ])
        ->orderByDesc('fecha_apertura')
        ->limit(50)
        ->get()
        ->map(function ($caja) {

            // Para cajas cerradas se conservan los importes registrados.
            // Para la caja abierta se calculan los importes actuales.
            if ($caja->estado === 'abierta') {
                $totales = $this->calcularTotales($caja);

                $caja->total_efectivo = $totales['efectivo'];
                $caja->total_tarjeta = $totales['tarjeta'];
                $caja->total_transferencia = $totales['transferencia'];
                $caja->total_recaudado = $totales['total_recaudado'];
                $caja->saldo_esperado = $totales['saldo_esperado'];
            }

            return $caja;
        });

    return response()->json([
        'success' => true,
        'cajas' => $cajas,
    ]);
}

}
