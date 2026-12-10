<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionParqueo;
use App\Models\Recepcion;
use App\Models\SiatTipoDocumentoIdentidad;
use App\Models\SiatTipoMetodoPago;
use App\Models\SiatTipoMoneda;
use App\Models\UrlApiServicioSiat;
use Illuminate\Http\JsonResponse;
use App\Services\FacturaService;
use Illuminate\Http\Request;
use App\Services\RecepcionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CobroController extends Controller
{

    public function calcular(
        Request $request,
        Recepcion $recepcion,
        FacturaService $facturaService
    ): JsonResponse {
        $datos = $request->validate([
            'ticket_perdido' => ['nullable', 'boolean'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($recepcion->estado !== 'activo') {
            return response()->json([
                'success' => false,
                'message' => 'La recepción no está activa.',
            ], 422);
        }

        $recepcion->load('auto');

        if (!$recepcion->auto ||
            $recepcion->auto->categoria_parqueo !== 'cliente') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden cobrar vehículos de clientes.',
            ], 422);
        }

        try {
            $resultado = $facturaService->calcularMontoACobrar(
                $recepcion,
                $request->boolean('ticket_perdido'),
                (float) ($datos['descuento'] ?? 0)
            );

            // AQUI AREMOS LOS DATOS DE FACTURACION
            $usuario = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal = $usuario->sucursal;

            // dd(
            //     $puntoVenta,
            //     $sucursal
            // );

            $cuis = $puntoVenta?->cuisVigente();

            if (!$cuis) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontro un Cuis Vigente',
                    'data' => ['facturacion' => ['cuis' => null]],
                ], 422);
            }

            // Obtener URL del servicio SIAT
            $urlApiServicioSiat = app(UrlApiServicioSiat::class);

            $UrlSincronizacion = $urlApiServicioSiat->getUrlCodigos(
                config('control.AMBIENTE'),
                config('control.MODALIDAD'),
                config('control.VERSION')
            );

            $configuracion = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));

            $url1 = $UrlSincronizacion->url_servicio;
            $header = $configuracion->api_token;

             // Instancia del controlador SIAT
            $siat = app(SiatController::class);

            // Verificar comunicación con Impuestos Nacionales
            $verificacionSiat = json_decode(
                $siat->verificarComunicacion(
                    $url1,
                    $header
                )
            );

            $cufd = $siat->verificarConeccion(
                                        $sucursal->id,
                                        $cuis->id,
                                        $puntoVenta->id,
                                        config('control.AMBIENTE')
                                    );

            // Catálogos generales del SIAT
            $tipoDocumento = SiatTipoDocumentoIdentidad::all();
            $tipoMetodoPago = SiatTipoMetodoPago::all();
            $tipoMonedas = SiatTipoMoneda::all();

            return response()->json([
                'success' => true,
                'message' => 'Importe calculado correctamente.',
                'data' => [
                    'recepcion_id' => $recepcion->id,
                    'placa' => $recepcion->auto->placa,
                    'minutos_estancia' => $resultado['minutos_estancia'],
                    'subtotal' => $resultado['subtotal'],
                    'descuento' => $resultado['descuento'],
                    'ticket_perdido' => $resultado['ticket_perdido'],
                    'multa' => $resultado['multa'],
                    'monto_total' => $resultado['monto_total'],
                    'cobro' => $resultado['cobro'],
                    'facturacion' => [
                        'verificacionSiat' => $verificacionSiat,
                        'cuis'             => $cuis->codigo,
                        'cufd'             => $cufd,
                        'tipoDocumento'    => $tipoDocumento,
                        'tipoMetodoPago'   => $tipoMetodoPago,
                        'tipoMonedas'      => $tipoMonedas
                    ]
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()." - ".$e->getLine() ." - ".$e->getFile(),
            ], 422);
        }
    }


    public function confirmar(
    Request $request,
    Recepcion $recepcion,
    FacturaService $facturaService,
    RecepcionService $recepcionService
): JsonResponse {
    $datos = $request->validate([
        'ticket_perdido' => ['required', 'boolean'],
        'descuento' => ['nullable', 'numeric', 'min:0'],
        'metodo_pago' => [
            'required',
            'in:efectivo,tarjeta,transferencia,pago_movil',
        ],
        'nit_cliente' => ['nullable', 'string', 'max:30'],
        'razon_social_cliente' => ['nullable', 'string', 'max:255'],
    ]);

    try {
        $factura = DB::transaction(function () use (
            $recepcion,
            $datos,
            $facturaService,
            $recepcionService
        ) {
            $recepcionActual = Recepcion::lockForUpdate()
                ->findOrFail($recepcion->id);

            if ($recepcionActual->estado !== 'activo') {
                throw new \Exception(
                    'La recepción ya no está activa.'
                );
            }

            $recepcionActual->load('auto');

            if (
                !$recepcionActual->auto ||
                $recepcionActual->auto->categoria_parqueo !== 'cliente'
            ) {
                throw new \Exception(
                    'Solo se pueden cobrar vehículos de clientes.'
                );
            }

            $usuarioId = (int) auth()->id();


            $recepcionService->registrarSalida(
                $recepcionActual,
                $usuarioId,
                $usuarioId
            );


            $datoCobro = $facturaService->registrarCobro(
                $recepcionActual,
                (bool) $datos['ticket_perdido'],
                (float) ($datos['descuento'] ?? 0),
                $datos['metodo_pago']
            );


            return $facturaService->generarFacturaDelCobro(
                $recepcionActual,
                $datoCobro,
                [
                    'nit_cliente' => $datos['nit_cliente'] ?? null,
                    'razon_social_cliente' =>
                        $datos['razon_social_cliente'] ?? null,
                ],
                $usuarioId
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Pago registrado y factura generada correctamente.',
            'data' => [
                'factura_id' => $factura->id,
                'numero' => $factura->numero,
                'recepcion_id' => $factura->recepcion_id,
                'monto_total' => $factura->monto_total,
                'metodo_pago' => $factura->metodo_pago,
                'estado' => $factura->estado,
            ],
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 422);
    }
}
public function registrarSalidaSinCobro(
    Recepcion $recepcion,
    RecepcionService $recepcionService
): JsonResponse {
    try {
        $recepcionActual = DB::transaction(function () use (
            $recepcion,
            $recepcionService
        ) {
            $recepcionBloqueada = Recepcion::lockForUpdate()
                ->findOrFail($recepcion->id);

            if ($recepcionBloqueada->estado !== 'activo') {
                throw new \Exception('La recepción ya no está activa.');
            }

            $recepcionBloqueada->load('auto');

            if (
                !$recepcionBloqueada->auto ||
                !in_array(
                    $recepcionBloqueada->auto->categoria_parqueo,
                    ['propietario', 'administrativo'],
                    true
                )
            ) {
                throw new \Exception(
                    'Esta salida sin cobro solo corresponde a propietarios y administrativos.'
                );
            }

            $usuarioId = (int) auth()->id();

            $recepcionService->registrarSalida(
                $recepcionBloqueada,
                $usuarioId,
                $usuarioId
            );

            return $recepcionBloqueada->fresh(['auto', 'espacio']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Salida registrada correctamente. No se generó ningún cobro ni factura.',
            'data' => [
                'recepcion_id' => $recepcionActual->id,
                'placa' => $recepcionActual->auto->placa,
                'categoria_parqueo' => $recepcionActual->auto->categoria_parqueo,
                'estado' => $recepcionActual->estado,
                'fecha_hora_salida' => $recepcionActual->fecha_hora_salida,
            ],
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 422);
    }
}
}
