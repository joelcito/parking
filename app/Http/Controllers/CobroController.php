<?php

namespace App\Http\Controllers;

use App\Mail\FacturaEmitida;
use App\Models\AsignacionEspacio;
use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\Factura;
use App\Models\Recepcion;
use App\Models\SiatTipoDocumentoIdentidad;
use App\Models\SiatTipoMetodoPago;
use App\Models\SiatTipoMoneda;
use App\Models\UrlApiServicioSiat;
use App\Services\EmisionFacturaService;
use App\Services\EventoSignificativoService;
use App\Services\FacturaService;
use App\Services\RecepcionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class CobroController extends Controller
{
    private function enviarFactura(Factura $factura, ?string $correo): string
    {
        if (blank($correo)) {
            return '';
        }

        if (in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array'], true)) {
            return ' No se envió el correo. El envío está deshabilitado en este entorno.';
        }

        try {
            Mail::to($correo)->send(new FacturaEmitida($factura));

            return ' Factura enviada por correo.';
        } catch (\Throwable $exception) {
            report($exception);

            return ' No se pudo enviar el correo. La factura ya está registrada.';
        }
    }

    private function aplicarModalidad(Request $request): void
    {
        if (! ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'))->modalidad) {
            $request->merge(['tipo_facturacion' => 'offline', 'uso_cafc' => 'No', 'numero_factura_cafc' => null,
                'fecha_emision_offLine' => now()->format('Y-m-d'), 'hora_emision_offLine' => now()->format('H:i'),
                'cufd_offLine' => app(EventoSignificativoService::class)->cufdActual()->id]);
        }
    }

    public function verificarNit(Request $request, SiatController $siat): JsonResponse
    {
        $datos = $request->validate([
            'nit' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:30'],
        ]);

        $usuario = $request->user();
        $cuis = $usuario->puntoVenta?->cuisVigente();
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));

        abort_unless($configuracion->modalidad, 422, 'La verificación del NIT requiere conexión en línea.');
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

    public function facturasPendientes(): JsonResponse
    {
        try {
            $facturas = Factura::query()
                ->with([
                    'recepcion.auto',
                ])
                ->where('estado', 'pagada')
                ->where('estado_facturacion', 'pendiente')
                ->whereHas('recepcion.auto', function ($query) {
                    $query->where('categoria_parqueo', 'cliente');
                })
                ->orderBy('fecha_pago')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Cobros pendientes de facturación obtenidos correctamente.',
                'data' => $facturas->map(function (Factura $factura) {
                    return [
                        'factura_id' => $factura->id,
                        'recepcion_id' => $factura->recepcion_id,
                        'placa' => $factura->recepcion?->auto?->placa,
                        'fecha_pago' => $factura->fecha_pago,
                        'monto_total' => $factura->monto_total,
                        'metodo_pago' => $factura->metodo_pago,
                        'ticket_perdido' => $factura->ticket_perdido,
                        'estado' => $factura->estado,
                        'estado_facturacion' => $factura->estado_facturacion,
                    ];
                }),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function prepararEmisionFactura(
        Factura $factura,
        FacturaService $facturaService
    ): JsonResponse {
        try {
            $factura->load('recepcion.auto');

            if (
                $factura->estado !== 'pagada' ||
                $factura->estado_facturacion !== 'pendiente'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'La factura no está pendiente de emisión.',
                ], 422);
            }

            $recepcion = $factura->recepcion;

            if (
                ! $recepcion ||
                ! $recepcion->auto ||
                $recepcion->auto->categoria_parqueo !== 'cliente' ||
                $recepcion->estado !== 'finalizado'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'La recepción no corresponde a un cobro finalizado de cliente.',
                ], 422);
            }

            $resultado = $factura->datos_calculo;

            if (is_string($resultado)) {
                $resultado = json_decode($resultado, true);
            }

            if (! is_array($resultado) || ! isset($resultado['cobro'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron los datos originales del cobro.',
                ], 422);
            }

            $usuario = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal = $usuario->sucursal;

            if (! $puntoVenta || ! $sucursal) {
                return response()->json([
                    'success' => false,
                    'message' => 'El usuario no tiene punto de venta o sucursal configurados.',
                ], 422);
            }

            $cuis = $puntoVenta->cuisVigente();

            if (! $cuis) {
                $cufdAnterior = Cufd::where('sucursal_id', $sucursal->id)
                    ->where('punto_venta_id', $puntoVenta->id)
                    ->where('codigo_ambiente', config('control.AMBIENTE'))
                    ->where('version', config('control.VERSION'))
                    ->latest('id')
                    ->first();

                $cuis = $cufdAnterior
                    ? Cuis::find($cufdAnterior->cuis_id)
                    : null;
            }

            if (! $cuis) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró un CUIS vigente.',
                ], 422);
            }

            $urlApiServicioSiat = app(UrlApiServicioSiat::class);

            $urlSincronizacion = $urlApiServicioSiat->getUrlCodigos(
                config('control.AMBIENTE'),
                config('control.MODALIDAD'),
                config('control.VERSION')
            );

            $configuracion = ConfiguracionParqueo::find(
                config('control.CONFIGURACION_PARQUEO')
            );

            $url = $urlSincronizacion?->url_servicio;
            $header = $configuracion?->api_token;

            $offline = ! $configuracion?->modalidad;
            if (! $offline && (! $url || ! $header)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Complete la URL y el token de SIAT antes de emitir.',
                ], 422);
            }

            $siat = app(SiatController::class);

            $verificacionSiat = $offline ? null : json_decode(
                $siat->verificarComunicacion($url, $header)
            );

            $cufd = $offline ? ['estado' => false, 'cufd' => null] : $siat->verificarConeccion(
                $sucursal->id,
                $cuis->id,
                $puntoVenta->id,
                config('control.AMBIENTE')
            );

            return response()->json([
                'success' => true,
                'message' => 'Datos de la factura recuperados correctamente.',
                'data' => [
                    'factura_id' => $factura->id,
                    'recepcion_id' => $recepcion->id,
                    'placa' => $recepcion->auto->placa,
                    'ticket' => $recepcion->numero_ticket,
                    'fecha_ticket' => $recepcion->fecha_ticket,
                    'fecha_entrada' => $recepcion->fecha_hora_ingreso,
                    'fecha_salida' => $recepcion->fecha_hora_salida,
                    'fecha_pago' => $factura->fecha_pago,
                    'metodo_pago' => $factura->metodo_pago,
                    'ticket_perdido' => $factura->ticket_perdido,

                    // Importes originales, no recalculados.
                    'subtotal' => $resultado['subtotal'],
                    'descuento' => $resultado['descuento'],
                    'multa' => $resultado['multa'],
                    'iva' => $resultado['iva'],
                    'precio_neto' => $resultado['precio_neto'] ?? null,
                    'iva_incluido' => $resultado['iva_incluido'] ?? null,
                    'monto_total' => $factura->monto_total,
                    'minutos_estancia' => $resultado['minutos_estancia'] ?? null,
                    'cobro' => $resultado['cobro'],

                    'facturacion' => [
                        'clienteAnterior' => $facturaService->clienteAnterior($recepcion),
                        'offlineConfigurado' => ! $configuracion->modalidad,
                        'verificacionSiat' => $verificacionSiat,
                        'cuis' => $cuis->codigo,
                        'cufd' => $cufd,
                        'tipoDocumento' => SiatTipoDocumentoIdentidad::all(),
                        'tipoMetodoPago' => SiatTipoMetodoPago::all(),
                        'tipoMonedas' => SiatTipoMoneda::all(),
                        'cufdsOffline' => Cufd::where('sucursal_id', $sucursal->id)
                            ->where('punto_venta_id', $puntoVenta->id)
                            ->where('codigo_ambiente', config('control.AMBIENTE'))
                            ->where('version', config('control.VERSION'))
                            ->latest('id')
                            ->limit(60)
                            ->get([
                                'id',
                                'codigo_control',
                                'fecha_vigencia',
                            ]),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function emitirFacturaPendiente(
        Request $request,
        Factura $factura,
        FacturaService $facturaService,
        EmisionFacturaService $emisionService
    ): JsonResponse {
        try {

            // dd(
            //     $request,
            //     $factura,
            //     $facturaService,
            //     $emisionService
            // );
            // Recuperar el cobro original y su recepción.
            $factura->load('recepcion.auto');

            if (
                $factura->estado !== 'pagada' ||
                $factura->estado_facturacion !== 'pendiente'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'El cobro no está pendiente de facturación.',
                ], 422);
            }

            $recepcion = $factura->recepcion;

            if (
                ! $recepcion ||
                ! $recepcion->auto ||
                $recepcion->auto->categoria_parqueo !== 'cliente'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró una recepción válida para este cobro.',
                ], 422);
            }

            if ($recepcion->estado !== 'finalizado') {
                return response()->json([
                    'success' => false,
                    'message' => 'La recepción no se encuentra finalizada.',
                ], 422);
            }

            // Recuperar exclusivamente el cálculo original del pago.
            $resultado = $factura->datos_calculo;

            if (
                ! is_array($resultado) ||
                ! isset($resultado['cobro']) ||
                ! is_array($resultado['cobro'])
            ) {
                throw new \RuntimeException(
                    'No se encontró el cálculo original del cobro.'
                );
            }

            // Identificar el método de pago original.
            $metodoRegistrado = trim((string) $factura->metodo_pago);

            // Primero buscar por código SIAT.
            $metodoPago = SiatTipoMetodoPago::where(
                'tipo_clasificador',
                $metodoRegistrado
            )->first();

            // Si no existe por código, buscar por descripción.
            // Esto permite procesar los registros de prueba antiguos.
            if (! $metodoPago) {
                $metodoPago = SiatTipoMetodoPago::whereRaw(
                    'UPPER(TRIM(descripcion)) = ?',
                    [mb_strtoupper($metodoRegistrado)]
                )->first();
            }

            if (! $metodoPago) {
                throw new \RuntimeException(
                    'No se encontró el método de pago original en el catálogo SIAT.'
                );
            }

            $requiereTarjeta = stripos(
                $metodoPago->descripcion,
                'TARJETA'
            ) !== false;

            // Validar los datos fiscales que se proporcionarán ahora.
            $this->aplicarModalidad($request);
            $requiereOffline = $request->input('tipo_facturacion') === 'offline';

            $datos = $request->validate([
                'correo_cliente' => ['nullable', 'string', 'email:rfc', 'max:254'],
                'nit_cliente' => [
                    'required',
                    'string',
                    'max:30',
                    'regex:/^[a-zA-Z0-9]+$/',
                ],

                'razon_social_cliente' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'tipo_documento' => [
                    'required',
                    'integer',
                    'exists:siat_tipo_documento_identidades,tipo_clasificador',
                ],

                'tipo_moneda' => [
                    'required',
                    'integer',
                    'in:1',
                ],

                'tipo_facturacion' => [
                    'required',
                    'in:online,offline',
                ],

                'complemento' => [
                    'nullable',
                    'string',
                    'max:10',
                ],

                'excepcion' => [
                    'required',
                    'boolean',
                ],

                'numero_tarjeta' => [
                    'nullable',
                    Rule::requiredIf(
                        $requiereTarjeta
                    ),
                    'regex:/^[0-9]{4}0{8}[0-9]{4}$/',
                ],

                'fecha_emision_offLine' => [
                    'nullable',
                    Rule::requiredIf(
                        $requiereOffline
                    ),
                    'date_format:Y-m-d',
                ],

                'hora_emision_offLine' => [
                    'nullable',
                    Rule::requiredIf(
                        $requiereOffline
                    ),
                    'date_format:H:i',
                ],

                'cufd_offLine' => [
                    'nullable',
                    Rule::requiredIf(
                        $requiereOffline
                    ),
                    'integer',
                    'exists:cufds,id',
                ],

                'uso_cafc' => [
                    'nullable',
                    'in:No,Si',
                ],

                'numero_factura_cafc' => [
                    'nullable',
                    Rule::requiredIf(
                        $request->input('uso_cafc') === 'Si'
                    ),
                    'integer',
                    'min:1',
                    'max:9999999999',
                ],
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

            // SIAT necesita el código clasificador, no la descripción.
            $datos['metodo_pago'] = (string) $metodoPago->tipo_clasificador;

            // Emitir utilizando el cálculo guardado al registrar el pago.
            $emision = $emisionService->emitir(
                $recepcion,
                Arr::except($datos, 'correo_cliente'),
                fn (): array => $resultado
            );

            // Reconstruir los datos del cobro original.
            $datoCobro = [
                'recepcion_id' => $factura->recepcion_id,
                'auto_id' => $recepcion->auto_id,
                'minutos_estancia' => $resultado['minutos_estancia'],
                'tarifa' => $resultado['cobro'],
                'subtotal' => $factura->subtotal,
                'descuento' => $factura->descuento,
                'ticket_perdido' => (bool) $factura->ticket_perdido,
                'multa' => $factura->multa_ticket_perdido,
                'monto_total' => $factura->monto_total,
                'metodo_pago' => $factura->metodo_pago,
            ];

            // Actualizar el mismo registro de factura.
            $facturaActualizada = $facturaService->generarFacturaDelCobro(
                $recepcion,
                $datoCobro,
                [
                    'nit_cliente' => $datos['nit_cliente'],
                    'razon_social_cliente' => $datos['razon_social_cliente'],
                    'emision' => $emision,
                ],
                (int) auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => ($facturaActualizada->estado_siat === 'pendiente_envio'
                    ? 'Factura generada fuera de línea y pendiente de envío a SIAT.'
                    : 'Factura emitida correctamente.').$this->enviarFactura($facturaActualizada, $datos['correo_cliente'] ?? null),
                'data' => [
                    'factura_id' => $facturaActualizada->id,
                    'recepcion_id' => $facturaActualizada->recepcion_id,
                    'monto_total' => $facturaActualizada->monto_total,
                    'estado' => $facturaActualizada->estado,
                    'estado_facturacion' => $facturaActualizada->estado_facturacion,
                    'numero' => $facturaActualizada->numero,
                    'numero_fiscal' => $facturaActualizada->numero_fiscal,
                    'cuf' => $facturaActualizada->cuf,
                    'estado_siat' => $facturaActualizada->estado_siat,
                    'impresion_rollo' => route(
                        'facturas.imprimir',
                        [$facturaActualizada->id, 'rollo']
                    ),
                    'impresion_carta' => route(
                        'facturas.imprimir',
                        [$facturaActualizada->id, 'carta']
                    ),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function calcular(
        Request $request,
        Recepcion $recepcion,
        FacturaService $facturaService
    ): JsonResponse {

        // Si no se envía la opción, asumir que requiere factura.
        if (! $request->has('requiere_factura')) {
            $request->merge([
                'requiere_factura' => 1,
            ]);
        }

        $datos = $request->validate([
            'ticket_perdido' => ['nullable', 'boolean'],
            'descuento' => ['nullable', 'numeric', 'in:0'],
            'requiere_factura' => ['required', 'boolean'],
            'tipo_facturacion' => [
                'nullable',
                Rule::requiredIf($request->boolean('requiere_factura')),
                'in:online,offline',
            ],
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

            $puedeSalirSinCobro = $resultado['puede_salir_sin_cobro'];
            $minutosTolerancia = $resultado['minutos_tolerancia'];
            if ($puedeSalirSinCobro || ! $request->boolean('requiere_factura')) {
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
                        'precio_neto' => $resultado['precio_neto'],
                        'iva_incluido' => $resultado['iva_incluido'],
                        'cobro' => $resultado['cobro'],
                        'puede_salir_sin_cobro' => $puedeSalirSinCobro,
                        'minutos_tolerancia' => $minutosTolerancia,
                        'facturacion' => null,
                    ],
                ]);
            }

            $usuario = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal = $usuario->sucursal;

            $this->aplicarModalidad($request);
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
                    'precio_neto' => $resultado['precio_neto'],
                    'iva_incluido' => $resultado['iva_incluido'],
                    'cobro' => $resultado['cobro'],
                    'puede_salir_sin_cobro' => $puedeSalirSinCobro,
                    'minutos_tolerancia' => $minutosTolerancia,
                    'facturacion' => [
                        'clienteAnterior' => $facturaService->clienteAnterior($recepcion),
                        'offlineConfigurado' => ! $configuracion->modalidad,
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

    public function cancelarDentroTolerancia(
        Recepcion $recepcion,
        RecepcionService $recepcionService
    ): JsonResponse {
        try {
            $recepcionActual = Recepcion::with('auto', 'espacio.piso')
                ->findOrFail($recepcion->id);

            if ($recepcionActual->estado !== 'activo') {
                return response()->json([
                    'success' => false,
                    'message' => 'La recepción ya no está activa.',
                ], 422);
            }

            if (
                ! $recepcionActual->auto ||
                $recepcionActual->auto->categoria_parqueo !== 'cliente'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta operación solo corresponde a clientes.',
                ], 422);
            }

            // El servicio verifica nuevamente la tolerancia y cancela
            // la recepción liberando el espacio correspondiente.
            $recepcionCancelada = $recepcionService->cancelar(
                $recepcionActual,
                (int) auth()->id()
            );

            // Preparar datos para el comprobante de salida.
            $recepcionCancelada->load('auto', 'espacio.piso');

            $comprobanteSalida = $this->datosComprobanteSalida(
                $recepcionCancelada,
                null,
                true
            );

            return response()->json([
                'success' => true,
                'message' => 'Salida registrada dentro del tiempo de tolerancia. No se realizó ningún cobro.',
                'data' => [
                    'recepcion_id' => $recepcionCancelada->id,
                    'placa' => $recepcionActual->auto->placa,
                    'estado' => $recepcionCancelada->estado,
                    'fecha_hora_ingreso' => $recepcionActual->fecha_hora_ingreso,
                    'fecha_hora_salida' => now()->format('Y-m-d H:i:s'),
                    'sin_cobro' => true,
                    'comprobante_salida' => $comprobanteSalida,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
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

        // dd(
        //     $request,
        //     $recepcion,
        //     $facturaService,
        //     $recepcionService,
        //     $emisionService
        // );

        $requiereFactura = $request->boolean('requiere_factura');
        if ($requiereFactura) {
            $this->aplicarModalidad($request);
        }

        $metodoPago = SiatTipoMetodoPago::where(
            'tipo_clasificador',
            $request->input('metodo_pago')
        )->first();

        $requiereTarjeta = $metodoPago &&
            stripos($metodoPago->descripcion, 'TARJETA') !== false;

        $datos = $request->validate([
            'requiere_factura' => ['required', 'boolean'],

            'ticket_perdido' => ['required', 'boolean'],
            'descuento' => ['nullable', 'numeric', 'in:0'],

            'metodo_pago' => [
                'required',
                'integer',
                Rule::exists('siat_tipo_metodo_pagos', 'tipo_clasificador')
                    ->whereNull('deleted_at'),
            ],

            // Datos fiscales: obligatorios solamente cuando se factura.
            'correo_cliente' => [Rule::excludeIf(! $requiereFactura), 'nullable', 'string', 'email:rfc', 'max:254'],
            'nit_cliente' => [
                'nullable',
                Rule::requiredIf($requiereFactura),
                'string',
                'max:30',
                'regex:/^[a-zA-Z0-9]+$/',
            ],

            'razon_social_cliente' => [
                'nullable',
                Rule::requiredIf($requiereFactura),
                'string',
                'max:255',
            ],

            'tipo_documento' => [
                'nullable',
                Rule::requiredIf($requiereFactura),
                'integer',
                'exists:siat_tipo_documento_identidades,tipo_clasificador',
            ],

            'tipo_moneda' => [
                'nullable',
                Rule::requiredIf($requiereFactura),
                'integer',
                'in:1',
            ],

            'tipo_facturacion' => [
                'nullable',
                Rule::requiredIf($requiereFactura),
                'in:online,offline',
            ],

            'complemento' => ['nullable', 'string', 'max:10'],

            'excepcion' => [
                'nullable',
                Rule::requiredIf($requiereFactura),
                'boolean',
            ],

            'numero_tarjeta' => [
                'nullable',
                Rule::requiredIf($requiereFactura && $requiereTarjeta),
                'regex:/^[0-9]{4}0{8}[0-9]{4}$/',
            ],

            'fecha_emision_offLine' => [
                'nullable',
                Rule::requiredIf(
                    $requiereFactura &&
                    $request->input('tipo_facturacion') === 'offline'
                ),
                'date_format:Y-m-d',
            ],

            'hora_emision_offLine' => [
                'nullable',
                Rule::requiredIf(
                    $requiereFactura &&
                    $request->input('tipo_facturacion') === 'offline'
                ),
                'date_format:H:i',
            ],

            'cufd_offLine' => [
                'nullable',
                Rule::requiredIf(
                    $requiereFactura &&
                    $request->input('tipo_facturacion') === 'offline'
                ),
                'integer',
                'exists:cufds,id',
            ],

            'uso_cafc' => ['nullable', 'in:No,Si'],

            'numero_factura_cafc' => [
                'nullable',
                Rule::requiredIf(
                    $requiereFactura &&
                    $request->input('uso_cafc') === 'Si'
                ),
                'integer',
                'min:1',
                'max:9999999999',
            ],
        ]);

        if ($requiereFactura) {
            if ((int) $datos['tipo_documento'] !== 5) {
                $datos['excepcion'] = false;
            }

            if ((int) $datos['tipo_documento'] !== 1) {
                $datos['complemento'] = null;
            }

            if (! $requiereTarjeta) {
                $datos['numero_tarjeta'] = null;
            }
        }

        try {

            $factura = DB::transaction(function () use (
                $recepcion,
                $datos,
                $requiereFactura,
                $facturaService,
                $recepcionService,
                $emisionService
            ) {
                $recepcionActual = Recepcion::lockForUpdate()
                    ->findOrFail($recepcion->id);

                if ($recepcionActual->estado !== 'activo') {
                    throw new \Exception('La recepción ya no está activa.');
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

                if ($requiereFactura) {
                    ConfiguracionParqueo::query()
                        ->lockForUpdate()
                        ->findOrFail(config('control.CONFIGURACION_PARQUEO'));
                }

                if ($recepcionActual->factura()->exists()) {
                    throw new \RuntimeException(
                        'Esta recepción ya tiene un registro de cobro.'
                    );
                }

                $asignacion = AsignacionEspacio::where(
                    'auto_id',
                    $recepcionActual->auto_id
                )
                    ->where('espacio_id', $recepcionActual->espacio_id)
                    ->where('estado', true)
                    ->whereNull('fecha_fin')
                    ->lockForUpdate()
                    ->first();

                if (! $asignacion || ! $recepcionActual->espacio) {
                    throw new \RuntimeException(
                        'La recepción no tiene una asignación de espacio activa.'
                    );
                }

                // Obtener el cálculo antes de registrar la salida.
                if ($requiereFactura) {
                    // Se conserva el flujo actual de emisión, incluido el offline.
                    $emision = $emisionService->emitir(
                        $recepcionActual,
                        Arr::except($datos, 'correo_cliente'),
                        fn (): array => $facturaService->calcularMontoACobrar(
                            $recepcionActual,
                            (bool) $datos['ticket_perdido'],
                            (float) ($datos['descuento'] ?? 0)
                        )
                    );

                    $datos = $emision['datos'];
                    $calculo = $emision['calculo'];
                } else {
                    // Cobro sin factura: no se consulta ni se invoca SIAT.
                    $calculo = $facturaService->calcularMontoACobrar(
                        $recepcionActual,
                        (bool) $datos['ticket_perdido'],
                        (float) ($datos['descuento'] ?? 0)
                    );
                }

                if ($calculo['puede_salir_sin_cobro'] ?? false) {
                    throw new \RuntimeException('Dentro de la tolerancia, selecciona Salir sin cobro.');
                }

                // Registrar la salida del vehículo.
                $recepcionService->registrarSalida(
                    $recepcionActual,
                    $usuarioId,
                    $usuarioId
                );

                // Registrar el pago en ambos casos.
                $datoCobro = $facturaService->registrarCobro(
                    $recepcionActual,
                    (bool) $datos['ticket_perdido'],
                    (float) ($datos['descuento'] ?? 0),
                    (string) $datos['metodo_pago'],
                    $calculo
                );

                if ($requiereFactura) {
                    // Completar el mismo registro con los datos fiscales.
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
                }

                // Sin factura: recuperar el registro de pago ya creado.
                return $recepcionActual->factura()->firstOrFail();
            });

            $comprobanteSalida = null;

            if (! $requiereFactura) {
                $factura->load([
                    'recepcion.auto',
                    'recepcion.espacio.piso',
                ]);

                $comprobanteSalida = $this->datosComprobanteSalida(
                    $factura->recepcion,
                    $factura,
                    false
                );
            }

            return response()->json([
                'success' => true,
                'message' => ! $requiereFactura
                    ? 'Cobro registrado correctamente. No se emitió factura.'
                    : (
                        $factura->estado_siat === 'pendiente_envio'
                            ? 'Cobro registrado. Factura fuera de línea generada, pendiente de envío a SIAT.'
                            : 'Factura aceptada por SIAT y cobro registrado correctamente.'
                    ).$this->enviarFactura($factura, $datos['correo_cliente'] ?? null),
                'data' => [
                    'factura_id' => $factura->id,
                    'recepcion_id' => $factura->recepcion_id,
                    'monto_total' => $factura->monto_total,
                    'metodo_pago' => $factura->metodo_pago,
                    'estado' => $factura->estado,
                    'estado_facturacion' => $factura->estado_facturacion,
                    'requiere_factura' => $requiereFactura,
                    'comprobante_salida' => $comprobanteSalida,

                    'numero' => $requiereFactura ? $factura->numero : null,
                    'numero_fiscal' => $requiereFactura
                        ? $factura->numero_fiscal
                        : null,
                    'cuf' => $requiereFactura ? $factura->cuf : null,
                    'estado_siat' => $requiereFactura
                        ? $factura->estado_siat
                        : null,

                    'impresion_rollo' => $requiereFactura
                        ? route('facturas.imprimir', [$factura->id, 'rollo'])
                        : null,

                    'impresion_carta' => $requiereFactura
                        ? route('facturas.imprimir', [$factura->id, 'carta'])
                        : null,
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

            $comprobanteSalida = $this->datosComprobanteSalida(
                $recepcionActual,
                null,
                true
            );

            return response()->json([
                'success' => true,
                'message' => 'Salida registrada correctamente. No se generó ningún cobro ni factura.',
                'data' => [
                    'recepcion_id' => $recepcionActual->id,
                    'placa' => $recepcionActual->auto->placa,
                    'categoria_parqueo' => $recepcionActual->auto->categoria_parqueo,
                    'estado' => $recepcionActual->estado,
                    'fecha_hora_salida' => $recepcionActual->fecha_hora_salida,
                    'comprobante_salida' => $comprobanteSalida,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function datosComprobanteSalida(
        Recepcion $recepcion,
        ?Factura $factura = null,
        bool $sinCobro = false
    ): array {
        $recepcion->loadMissing([
            'auto',
            'espacio.piso',
        ]);

        $espacio = $recepcion->espacio;
        $piso = $espacio?->piso;

        $fechaIngreso = $recepcion->fecha_hora_ingreso
            ? Carbon::parse(
                $recepcion->fecha_hora_ingreso
            )
            : null;

        $fechaSalida = $recepcion->fecha_hora_salida
            ? Carbon::parse(
                $recepcion->fecha_hora_salida
            )
            : now();

        $minutos = $fechaIngreso
            ? $fechaIngreso->diffInMinutes($fechaSalida)
            : 0;

        $datosCalculo = $factura?->datos_calculo;

        if (is_string($datosCalculo)) {
            $datosCalculo = json_decode($datosCalculo, true);
        }

        $tarifa = is_array($datosCalculo)
            ? ($datosCalculo['cobro'] ?? null)
            : null;

        return [
            'recepcion_id' => $recepcion->id,
            'numero_ticket' => $recepcion->numero_ticket,
            'placa' => $recepcion->auto?->placa ?? '—',

            'tipo_vehiculo' => ($recepcion->auto?->tipo ?? '') === 'motocicleta'
                ? 'Motocicleta'
                : 'Automóvil',

            'categoria_parqueo' => $recepcion->auto?->categoria_parqueo,

            'piso' => $piso?->nombre ?? '—',
            'espacio' => $espacio?->codigo ?? '—',

            'ubicacion' => trim(
                ($piso?->nombre ?? '—').' / '.
                ($espacio?->codigo ?? '—')
            ),

            'fecha_ingreso' => $fechaIngreso?->format('d/m/Y H:i') ?? '—',
            'fecha_salida' => $fechaSalida->format('d/m/Y H:i'),

            'tiempo' => $minutos.' minutos',
            'minutos_estancia' => $minutos,

            'tarifa' => $sinCobro
                ? 'SIN COBRO'
                : ($tarifa ?? 'Parqueo'),

            'total' => $sinCobro
                ? 0
                : (float) ($factura?->monto_total ?? 0),

            'sin_cobro' => $sinCobro,

            'sitio_web' => 'makroabastogranvia.com.bo',
            'leyenda' => 'COMPROBANTE SIN VALOR FISCAL',
        ];
    }
}
