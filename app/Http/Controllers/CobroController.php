<?php

namespace App\Http\Controllers;

use App\Models\AsignacionEspacio;
use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\Recepcion;
use App\Models\SiatTipoDocumentoIdentidad;
use App\Models\SiatTipoMetodoPago;
use App\Models\SiatTipoMoneda;
use App\Models\UrlApiServicioSiat;
use App\Services\EmisionFacturaService;
use App\Services\FacturaService;
use App\Services\RecepcionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CobroController extends Controller
{
    public function verificarNit(Request $request, SiatController $siat): JsonResponse
    {
        $datos = $request->validate([
            'nit' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:30'],
        ]);

        $usuario = $request->user();
        $cuis = $usuario->puntoVenta?->cuisVigente();
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));

        if (! $cuis || ! $usuario->sucursal) {
            return response()->json(['message' => 'Debe contar con una sucursal y un CUIS vigente.'], 422);
        }

        $servicio = app(UrlApiServicioSiat::class)->getUrlCodigos(
            config('control.AMBIENTE'),
            config('control.MODALIDAD'),
            config('control.VERSION')
        );

        $resultado = json_decode($siat->verificarNit(
            $servicio->url_servicio,
            $configuracion->api_token,
            config('control.AMBIENTE'),
            config('control.MODALIDAD'),
            $configuracion->codigo_sistema,
            $usuario->sucursal->codigo_sucursal,
            $cuis->codigo,
            $configuracion->nit,
            $datos['nit']
        ), true);

        $respuesta = $resultado['resultado']['RespuestaVerificarNit'] ?? null;

        if (($resultado['estado'] ?? null) !== 'success' || ! is_bool($respuesta['transaccion'] ?? null)) {
            return response()->json(['message' => 'No se pudo verificar el NIT con SIAT. Intente nuevamente.'], 422);
        }

        $mensajes = $respuesta['mensajesList'] ?? [];
        $codigo = $mensajes['codigo'] ?? $mensajes[0]['codigo'] ?? null;
        $valido = $respuesta['transaccion'];

        return response()->json([
            'valido' => $valido,
            'permite_excepcion' => ! $valido && (string) $codigo === '994',
            'message' => $valido ? 'NIT válido.' : ($mensajes['descripcion'] ?? $mensajes[0]['descripcion'] ?? 'NIT no validado por SIAT.'),
        ]);
    }

    public function calcular(
        Request $request,
        Recepcion $recepcion,
        FacturaService $facturaService
    ): JsonResponse {
        $datos = $request->validate([
            'ticket_perdido' => ['nullable', 'boolean'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'tipo_facturacion' => ['nullable', 'in:online,offline'],
        ]);

        if ($recepcion->estado !== 'activo') {
            return response()->json([
                'success' => false,
                'message' => 'La recepción no está activa.',
            ], 422);
        }

        $recepcion->load('auto');

        if (! $recepcion->auto ||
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

            $offline = $request->input('tipo_facturacion') === 'offline';
            $cuis = $puntoVenta?->cuisVigente();
            if ($offline && ! $cuis && $puntoVenta && $sucursal) {
                $cufdAnterior = Cufd::where('sucursal_id', $sucursal->id)->where('punto_venta_id', $puntoVenta->id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))->where('version', config('control.VERSION'))->latest('id')->first();
                $cuis = $cufdAnterior ? Cuis::find($cufdAnterior->cuis_id) : null;
            }

            if (! $cuis) {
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

            $url1 = $UrlSincronizacion?->url_servicio;
            $header = $configuracion?->api_token;
            if (! $offline && (! $url1 || ! $header)) {
                throw new \RuntimeException('Complete la URL y el token de SIAT antes de emitir en línea.');
            }

            // Instancia del controlador SIAT
            $siat = app(SiatController::class);

            // Verificar comunicación con Impuestos Nacionales
            $verificacionSiat = $offline ? null : json_decode(
                $siat->verificarComunicacion(
                    $url1,
                    $header
                )
            );

            $cufd = $offline ? ['estado' => false, 'cufd' => null] : $siat->verificarConeccion(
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
                    'iva' => $resultado['iva'],
                    'cobro' => $resultado['cobro'],
                    'facturacion' => [
                        'verificacionSiat' => $verificacionSiat,
                        'cuis' => $cuis->codigo,
                        'cufd' => $cufd,
                        'tipoDocumento' => $tipoDocumento,
                        'tipoMetodoPago' => $tipoMetodoPago,
                        'tipoMonedas' => $tipoMonedas,
                        'cufdsOffline' => Cufd::where('sucursal_id', $sucursal->id)->where('punto_venta_id', $puntoVenta->id)
                            ->where('codigo_ambiente', config('control.AMBIENTE'))->where('version', config('control.VERSION'))
                            ->latest('id')->limit(60)->get(['id', 'codigo_control', 'fecha_vigencia']),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage().' - '.$e->getLine().' - '.$e->getFile(),
            ], 422);
        }
    }

    public function confirmar(
        Request $request,
        Recepcion $recepcion,
        FacturaService $facturaService,
        RecepcionService $recepcionService,
        EmisionFacturaService $emisionService
    ): JsonResponse {

        $metodoPago = SiatTipoMetodoPago::where('tipo_clasificador', $request->input('metodo_pago'))->first();
        $requiereTarjeta = $metodoPago && stripos($metodoPago->descripcion, 'TARJETA') !== false;
        $datos = $request->validate([
            'ticket_perdido' => ['required', 'boolean'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'metodo_pago' => [
                'required',
                'integer',
                Rule::exists('siat_tipo_metodo_pagos', 'tipo_clasificador')->whereNull('deleted_at'),
            ],
            'nit_cliente' => ['required', 'string', 'max:30', 'regex:/^[a-zA-Z0-9]+$/'],
            'razon_social_cliente' => ['required', 'string', 'max:255'],
            'tipo_documento' => ['required', 'integer', 'exists:siat_tipo_documento_identidades,tipo_clasificador'],
            'tipo_moneda' => ['required', 'integer', 'in:1'],
            'tipo_facturacion' => ['required', 'in:online,offline'],
            'complemento' => ['nullable', 'string', 'max:10'],
            'excepcion' => ['required', 'boolean'],
            'numero_tarjeta' => ['nullable', Rule::requiredIf($requiereTarjeta), 'regex:/^[0-9]{4}0{8}[0-9]{4}$/'],
            'fecha_emision_offLine' => ['nullable', 'required_if:tipo_facturacion,offline', 'date_format:Y-m-d'],
            'hora_emision_offLine' => ['nullable', 'required_if:tipo_facturacion,offline', 'date_format:H:i'],
            'cufd_offLine' => ['nullable', 'required_if:tipo_facturacion,offline', 'integer', 'exists:cufds,id'],
            'uso_cafc' => ['nullable', 'in:No,Si'],
            'numero_factura_cafc' => ['nullable', 'required_if:uso_cafc,Si', 'integer', 'min:1', 'max:9999999999'],
        ]);
        if ((int) $datos['tipo_documento'] !== 5) {
            $datos['excepcion'] = false;
        }
        if ((int) $datos['tipo_documento'] !== 1) {
            $datos['complemento'] = null;
        }
        if (! $requiereTarjeta) {
            $datos['numero_tarjeta'] = null;
        }

        try {
            $factura = DB::transaction(function () use (
                $recepcion,
                $datos,
                $facturaService,
                $recepcionService,
                $emisionService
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
                    ! $recepcionActual->auto ||
                    $recepcionActual->auto->categoria_parqueo !== 'cliente'
                ) {
                    throw new \Exception(
                        'Solo se pueden cobrar vehículos de clientes.'
                    );
                }

                $usuarioId = (int) auth()->id();

                ConfiguracionParqueo::query()->lockForUpdate()->findOrFail(config('control.CONFIGURACION_PARQUEO'));
                if ($recepcionActual->factura()->exists()) {
                    throw new \RuntimeException('Esta recepción ya tiene una factura.');
                }
                $asignacion = AsignacionEspacio::where('auto_id', $recepcionActual->auto_id)
                    ->where('espacio_id', $recepcionActual->espacio_id)->where('estado', true)
                    ->whereNull('fecha_fin')->lockForUpdate()->first();
                if (! $asignacion || ! $recepcionActual->espacio) {
                    throw new \RuntimeException('La recepción no tiene una asignación de espacio activa.');
                }
                $emision = $emisionService->emitir($recepcionActual, $datos,
                    fn (): array => $facturaService->calcularMontoACobrar($recepcionActual, (bool) $datos['ticket_perdido'], (float) ($datos['descuento'] ?? 0)));
                $datos = $emision['datos'];

                $recepcionService->registrarSalida(
                    $recepcionActual,
                    $usuarioId,
                    $usuarioId
                );

                $datoCobro = $facturaService->registrarCobro(
                    $recepcionActual,
                    (bool) $datos['ticket_perdido'],
                    (float) ($datos['descuento'] ?? 0),
                    (string) $datos['metodo_pago'],
                    $emision['calculo']
                );

                return $facturaService->generarFacturaDelCobro(
                    $recepcionActual,
                    $datoCobro,
                    [
                        'nit_cliente' => $datos['nit_cliente'] ?? null,
                        'razon_social_cliente' => $datos['razon_social_cliente'] ?? null,
                        'emision' => $emision,
                    ],
                    $usuarioId
                );
            });

            return response()->json([
                'success' => true,
                'message' => $factura->estado_siat === 'pendiente_envio'
                    ? 'Cobro registrado. Factura fuera de línea generada, pendiente de envío a SIAT.'
                    : 'Factura aceptada por SIAT y cobro registrado correctamente.',
                'data' => [
                    'factura_id' => $factura->id,
                    'numero' => $factura->numero,
                    'recepcion_id' => $factura->recepcion_id,
                    'monto_total' => $factura->monto_total,
                    'metodo_pago' => $factura->metodo_pago,
                    'estado' => $factura->estado,
                    'estado_siat' => $factura->estado_siat,
                    'numero_fiscal' => $factura->numero_fiscal,
                    'cuf' => $factura->cuf,
                    'impresion_rollo' => route('facturas.imprimir', [$factura->id, 'rollo']),
                    'impresion_carta' => route('facturas.imprimir', [$factura->id, 'carta']),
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
                    ! $recepcionBloqueada->auto ||
                    ! in_array(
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
