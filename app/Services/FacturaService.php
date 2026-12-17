<?php

namespace App\Services;

use App\Models\ConfiguracionCobro;
use App\Models\Factura;
use App\Models\Recepcion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FacturaService
{
    protected RecepcionService $recepcionService;

    protected TarifarioService $tarifarioService;

    public function __construct(RecepcionService $recepcionService, TarifarioService $tarifarioService)
    {
        $this->recepcionService = $recepcionService;
        $this->tarifarioService = $tarifarioService;
    }

    private function obtenerConfiguracionCobro(string $tipoVehiculo): ConfiguracionCobro
    {
        $configuracion = ConfiguracionCobro::query()
            ->where('tipo_vehiculo', $tipoVehiculo)
            ->where('estado', true)
            ->first();

        if (! $configuracion) {
            throw new \Exception(
                "No existe una configuración de cobro activa para {$tipoVehiculo}."
            );
        }

        return $configuracion;
    }

    private function calcularTarifaCompleta(
        string $tipoVehiculo,
        int $minutos,
        ConfiguracionCobro $configuracion,
        bool $dentroTolerancia
    ): array {
        if ($minutos < 0) {
            throw new \Exception('Los minutos de estancia no son válidos.');
        }

        $minutosPorDia = 1440;
        $minutos = max(1, $minutos);

        $tarifas = $this->tarifarioService
            ->listarActivosPorTipo($tipoVehiculo)
            ->sortBy('desde_minutos')
            ->values();

        if ($tarifas->isEmpty()) {
            throw new \Exception(
                "No existen tarifas activas configuradas para {$tipoVehiculo}."
            );
        }

        $primeraTarifa = $tarifas->first();
        $minutosPorBloqueAdicional =
            (int) $primeraTarifa->hasta_minutos
            - (int) $primeraTarifa->desde_minutos;

        if ($minutosPorBloqueAdicional <= 0) {
            throw new \Exception(
                "La duración de la primera tarifa de {$tipoVehiculo} no es válida."
            );
        }
        if ($dentroTolerancia) {
            return [
                'minutos_cobrados' => 0,
                'dias_completos' => 0,
                'minutos_restantes' => 0,
                'bloques_adicionales' => 0,
                'minutos_por_bloque' => $minutosPorBloqueAdicional,
                'monto_diario' => 0,
                'tarifa_restante' => null,
                'monto_restante' => 0,
                'subtotal' => 0,
                'desde_minutos' => 0,
                'hasta_minutos' => 0,
                'precio' => 0,
            ];
        }

        $diasCompletos = intdiv($minutos, $minutosPorDia);
        $minutosRestantes = $minutos % $minutosPorDia;
        $buscarTarifa = function (int $minutosEvaluados) use ($tarifas) {
            foreach ($tarifas as $tarifa) {
                if (
                    $minutosEvaluados >= (int) $tarifa->desde_minutos &&
                    $minutosEvaluados <= (int) $tarifa->hasta_minutos
                ) {
                    return $tarifa;
                }
            }

            return null;
        };

        $tarifaDiaria = (float) $configuracion->tarifa_diaria;
        if ($diasCompletos > 0 && $tarifaDiaria <= 0) {
            throw new \Exception(
                "La tarifa diaria configurada para {$tipoVehiculo} no es válida."
            );
        }

        $montoDiario = $diasCompletos * $tarifaDiaria;
        $tarifaRestante = null;
        $montoRestante = 0;
        $bloquesAdicionales = 0;

        if ($minutosRestantes > 0) {
            if ($diasCompletos > 0) {
                $tarifaRestante = $primeraTarifa;
                $bloquesAdicionales = (int) ceil(
                    $minutosRestantes / $minutosPorBloqueAdicional
                );

                $montoRestante = $bloquesAdicionales
                    * (float) $tarifaRestante->precio;
            } else {
                $tarifaRestante = $buscarTarifa($minutosRestantes);
                if (! $tarifaRestante) {
                    throw new \Exception(
                        "No existe tarifa aplicable para {$tipoVehiculo} "
                        ."con {$minutosRestantes} minutos."
                    );
                }
                $montoRestante = (float) $tarifaRestante->precio;
            }
        }

        $subtotal = round($montoDiario + $montoRestante, 2);

        return [
            'minutos_cobrados' => $minutos,
            'dias_completos' => $diasCompletos,
            'minutos_restantes' => $minutosRestantes,
            'bloques_adicionales' => $bloquesAdicionales,
            'minutos_por_bloque' => $minutosPorBloqueAdicional,
            'monto_diario' => round($montoDiario, 2),
            'tarifa_restante' => $tarifaRestante,
            'monto_restante' => round($montoRestante, 2),
            'subtotal' => $subtotal,
            'desde_minutos' => $tarifaRestante?->desde_minutos ?? 0,
            'hasta_minutos' => $tarifaRestante?->hasta_minutos ?? 0,
            'precio' => $subtotal,
        ];
    }

    public function listar(): Collection
    {
        return Factura::all();
    }

    public function obtenerPorId(int $id): ?Factura
    {
        return Factura::find($id);
    }

    public function obtenerPorNumero(string $numero): ?Factura
    {
        return Factura::where('numero', $numero)->first();
    }

    public function listarPorRecepcion(int $recepcionId): ?Factura
    {
        return Factura::where('recepcion_id', $recepcionId)->first();
    }

    public function listarPorEstado(string $estado): Collection
    {
        return Factura::where('estado', $estado)->get();
    }

    public function listarPagadas(): Collection
    {
        return Factura::where('estado', 'pagada')->get();
    }

    /** @return array{tipo_documento: mixed, nit_cliente: string, razon_social_cliente: string, complemento: ?string}|null */
    public function clienteAnterior(Recepcion $recepcion): ?array
    {
        $factura = Factura::query()
            ->whereHas('recepcion', fn ($query) => $query->where('auto_id', $recepcion->auto_id))
            ->where('recepcion_id', '!=', $recepcion->id)
            ->where('estado', 'pagada')
            ->where('estado_facturacion', 'facturada')
            ->whereIn('estado_siat', ['aceptada', 'pendiente_envio'])
            ->whereNotNull('nit_cliente')
            ->whereNotNull('razon_social_cliente')
            ->latest('fecha_emision')->latest('id')
            ->first(['tipo_documento', 'nit_cliente', 'razon_social_cliente', 'complemento']);

        return $factura?->only(['tipo_documento', 'nit_cliente', 'razon_social_cliente', 'complemento']);
    }

    public function calcularMontoACobrar(
        Recepcion $recepcion,
        bool $ticketPerdido = false,
        float $descuento = 0
    ): array {
        if (! in_array($recepcion->estado, ['activo', 'finalizado'], true)) {
            throw new \Exception(
                'Solo se pueden calcular montos para recepciones activas o finalizadas.'
            );
        }

        if ($descuento < 0) {
            throw new \Exception('El descuento no puede ser negativo.');
        }

        $auto = $recepcion->auto;

        if (! $auto) {
            throw new \Exception('No se encontró el vehículo de la recepción.');
        }

        if ($auto->categoria_parqueo !== 'cliente') {
            throw new \Exception(
                'Solo los vehículos de clientes generan cobros y facturas.'
            );
        }

        $fin = $recepcion->estado === 'activo' ? now() : $recepcion->fecha_hora_salida;
        if (! $fin) {
            throw new \RuntimeException('La recepción no tiene fecha de salida.');
        }

        $segundos = Carbon::parse($recepcion->fecha_hora_ingreso)->diffInSeconds($fin);
        $minutos = (int) floor($segundos / 60);
        $configuracion = $this->obtenerConfiguracionCobro($auto->tipo);
        $minutosTolerancia = (int) $configuracion->minutos_tolerancia;
        $dentroTolerancia = ! $ticketPerdido && $segundos <= $minutosTolerancia * 60;
        if ($ticketPerdido) {
            $cobro = [
                'minutos_cobrados' => 0,
                'dias_completos' => 0,
                'minutos_restantes' => 0,
                'bloques_adicionales' => 0,
                'minutos_por_bloque' => 0,
                'monto_diario' => 0,
                'tarifa_restante' => null,
                'monto_restante' => 0,
                'subtotal' => 0,
                'desde_minutos' => 0,
                'hasta_minutos' => 0,
                'precio' => 0,
            ];

            $subtotal = 0;
            $multa = (float) $configuracion->recargo_ticket_extraviado;
        } else {
            $cobro = $this->calcularTarifaCompleta(
                $auto->tipo,
                $minutos,
                $configuracion,
                $dentroTolerancia
            );

            $subtotal = $cobro['subtotal'];
            $multa = 0;
        }

        if ($descuento != 0) {
            throw new \InvalidArgumentException('No se aplican descuentos en los cobros de parqueo.');
        }

        $importes = new ImportesFactura($ticketPerdido ? $multa : $subtotal, strtoupper((string) config('control.VERSION')));

        return [
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'multa' => $multa,
            'monto_total' => $importes->total,
            'precio_neto' => $importes->neto,
            'iva_incluido' => $importes->iva,
            'puede_salir_sin_cobro' => $dentroTolerancia,
            'minutos_tolerancia' => $minutosTolerancia,
            'iva' => round($importes->iva, 2),
            'ticket_perdido' => $ticketPerdido,
            'minutos_estancia' => $minutos,
            'cobro' => $cobro,
        ];
    }

    public function registrarCobro(
        Recepcion $recepcion,
        bool $ticketPerdido = false,
        float $descuento = 0,
        ?string $metodoPago = null,
        ?array $calculoFiscal = null
    ): array {
        return DB::transaction(function () use (
            $recepcion,
            $ticketPerdido,
            $descuento,
            $metodoPago,
            $calculoFiscal
        ) {
            $recepcionActual = Recepcion::lockForUpdate()
                ->find($recepcion->id);

            if (! $recepcionActual) {
                throw new \Exception('La recepción no existe.');
            }

            if ($recepcionActual->estado !== 'finalizado') {
                throw new \Exception(
                    'Solo se pueden registrar pagos de recepciones finalizadas.'
                );
            }

            if ($recepcionActual->factura()->exists()) {
                throw new \Exception(
                    'Esta recepción ya tiene un pago o factura registrado.'
                );
            }

            $auto = $recepcionActual->auto;

            if (! $auto || $auto->categoria_parqueo !== 'cliente') {
                throw new \Exception(
                    'Solo se pueden registrar pagos de vehículos de clientes.'
                );
            }

            $resultado = $calculoFiscal ?? $this->calcularMontoACobrar(
                $recepcionActual,
                $ticketPerdido,
                $descuento
            );

            $cobro = $resultado['cobro'];

            $tarifaRestante = $cobro['tarifa_restante'] ?? null;

            if ($tarifaRestante instanceof Model) {
                $tarifaRestante = $tarifaRestante->toArray();
            }

            $datosCalculo = $resultado;
            $datosCalculo['cobro']['tarifa_restante'] = $tarifaRestante;

            $descripcion = [];

            if (($cobro['dias_completos'] ?? 0) > 0) {
                $descripcion[] = $cobro['dias_completos']
                    .' día(s) completo(s): Bs '
                    .number_format($cobro['monto_diario'], 2, '.', '');
            }

            if ($tarifaRestante && ($cobro['dias_completos'] ?? 0) > 0) {
                $descripcion[] = 'Tiempo adicional: '
                    .$cobro['bloques_adicionales']
                    .' bloques de '
                    .$cobro['minutos_por_bloque']
                    .' minutos: Bs '
                    .number_format($cobro['monto_restante'], 2, '.', '');
            } elseif ($tarifaRestante) {
                $descripcion[] = 'Tiempo restante '
                    .$cobro['minutos_restantes']
                    .' minutos: Bs '
                    .number_format($cobro['monto_restante'], 2, '.', '');
            }

            if ($ticketPerdido) {
                $descripcion[] = 'Ticket extraviado: Bs '
                    .number_format($resultado['multa'], 2, '.', '');
            }

            $factura = Factura::create([
                'recepcion_id' => $recepcionActual->id,

                'tipo_vehiculo' => $auto->tipo,
                'minutos_cobrados' => $cobro['minutos_cobrados'],
                'desde_minutos' => $cobro['desde_minutos'],
                'hasta_minutos' => $cobro['hasta_minutos'],
                'precio_aplicado' => $cobro['precio'],
                'descripcion_tarifa' => implode(' + ', $descripcion),
                'subtotal' => $resultado['subtotal'],
                'descuento' => $resultado['descuento'],
                'ticket_perdido' => $ticketPerdido,
                'multa_ticket_perdido' => $resultado['multa'],
                'monto_total' => $resultado['monto_total'],
                'iva' => $resultado['iva'],
                'metodo_pago' => $metodoPago,
                'fecha_pago' => now(),
                'fecha_emision' => null,
                'estado' => 'pagada',
                'estado_facturacion' => 'pendiente',
                'datos_calculo' => $datosCalculo,
                'usuario_creador_id' => auth()->id(),
            ]);

            return [
                'recepcion_id' => $recepcionActual->id,
                'auto_id' => $recepcionActual->auto_id,
                'minutos_estancia' => $resultado['minutos_estancia'],
                'tarifa' => $cobro,
                'subtotal' => $resultado['subtotal'],
                'descuento' => $resultado['descuento'],
                'ticket_perdido' => $ticketPerdido,
                'multa' => $resultado['multa'],
                'monto_total' => $resultado['monto_total'],
                'metodo_pago' => $metodoPago,
                'factura_id' => $factura->id,
            ];
        });
    }

    public function generarFacturaDelCobro(
        Recepcion $recepcion,
        array $datoCobro,
        array $datosFactura,
        int $usuarioCreadorId
    ): Factura {
        return DB::transaction(function () use (
            $recepcion,
            $datoCobro,
            $datosFactura,
            $usuarioCreadorId
        ) {
            $recepcionActual = Recepcion::lockForUpdate()
                ->find($recepcion->id);

            if (! $recepcionActual) {
                throw new \Exception('La recepción no existe.');
            }

            if ($recepcionActual->estado !== 'finalizado') {
                throw new \Exception(
                    'Solo se pueden facturar recepciones finalizadas.'
                );
            }

            $facturaExistente = Factura::where(
                'recepcion_id',
                $recepcionActual->id
            )->lockForUpdate()->first();

            if (! $facturaExistente) {
                throw new \Exception(
                    'No existe un pago registrado para esta recepción.'
                );
            }
            if (! $facturaExistente) {
                throw new \Exception(
                    'No existe un pago registrado para esta recepción.'
                );
            }

            if ($facturaExistente->estado !== 'pagada') {
                throw new \Exception(
                    'El pago de esta recepción no se encuentra confirmado.'
                );
            }
            if ($facturaExistente->estado !== 'pagada') {
                throw new \Exception(
                    'El pago de esta recepción no se encuentra confirmado.'
                );
            }

            if ($facturaExistente->estado_facturacion !== 'pendiente') {
                throw new \Exception(
                    'Este pago ya tiene una factura emitida.'
                );
            }
            if ($facturaExistente->estado_facturacion !== 'pendiente') {
                throw new \Exception(
                    'Este pago ya tiene una factura emitida.'
                );
            }

            $emision = $datosFactura['emision'] ?? null;
            $emision = $datosFactura['emision'] ?? null;

            if (! is_array($emision)) {
                throw new \Exception(
                    'No se recibieron los datos de emisión fiscal.'
                );
            }
            if (! is_array($emision)) {
                throw new \Exception(
                    'No se recibieron los datos de emisión fiscal.'
                );
            }

            if (
                empty($emision['cabecera']['fechaEmision']) ||
                empty($emision['numero']) ||
                empty($emision['cuf']) ||
                empty($emision['xml'])
            ) {
                throw new \Exception(
                    'Los datos de emisión fiscal están incompletos.'
                );
            }
            if (
                empty($emision['cabecera']['fechaEmision']) ||
                empty($emision['numero']) ||
                empty($emision['cuf']) ||
                empty($emision['xml'])
            ) {
                throw new \Exception(
                    'Los datos de emisión fiscal están incompletos.'
                );
            }

            if (
                ! isset($emision['datos']) ||
                ! is_array($emision['datos']) ||
                ! isset($emision['cabecera']['codigoMetodoPago']) ||
                ! isset($emision['detalles']) ||
                ! is_array($emision['detalles'])
            ) {
                throw new \Exception(
                    'La información fiscal de la emisión está incompleta.'
                );
            }
            if (
                ! isset($emision['datos']) ||
                ! is_array($emision['datos']) ||
                ! isset($emision['cabecera']['codigoMetodoPago']) ||
                ! isset($emision['detalles']) ||
                ! is_array($emision['detalles'])
            ) {
                throw new \Exception(
                    'La información fiscal de la emisión está incompleta.'
                );
            }

            $camposEmision = [
                'version',
                'sucursal_id',
                'punto_venta_id',
                'ambiente',
                'cufd_id',
                'estado',
                'respuesta',
                'calculo',
                'cafc',
            ];
            $camposEmision = [
                'version',
                'sucursal_id',
                'punto_venta_id',
                'ambiente',
                'cufd_id',
                'estado',
                'respuesta',
                'calculo',
                'cafc',
            ];

            foreach ($camposEmision as $campo) {
                if (! array_key_exists($campo, $emision)) {
                    throw new \Exception(
                        "Falta el campo obligatorio de emisión: {$campo}."
                    );
                }
            }
            foreach ($camposEmision as $campo) {
                if (! array_key_exists($campo, $emision)) {
                    throw new \Exception(
                        "Falta el campo obligatorio de emisión: {$campo}."
                    );
                }
            }

            if (
                ! is_array($emision['calculo']) ||
                ! array_key_exists('iva', $emision['calculo'])
            ) {
                throw new \Exception(
                    'El cálculo fiscal de la emisión está incompleto.'
                );
            }
            if (
                ! is_array($emision['calculo']) ||
                ! array_key_exists('iva', $emision['calculo'])
            ) {
                throw new \Exception(
                    'El cálculo fiscal de la emisión está incompleto.'
                );
            }

            $camposObligatorios = [
                'recepcion_id',
                'auto_id',
                'minutos_estancia',
                'tarifa',
                'subtotal',
                'descuento',
                'ticket_perdido',
                'multa',
                'monto_total',
                'metodo_pago',
            ];

            foreach ($camposObligatorios as $campo) {
                if (! array_key_exists($campo, $datoCobro)) {
                    throw new \Exception(
                        "Falta el dato obligatorio: {$campo}."
                    );
                }
            }

            if ((int) $datoCobro['recepcion_id'] !== $recepcionActual->id) {
                throw new \Exception(
                    'Los datos del cobro no corresponden a esta recepción.'
                );
            }

            $auto = $recepcionActual->auto;

            if (! $auto || (int) $datoCobro['auto_id'] !== $auto->id) {
                throw new \Exception(
                    'Los datos del vehículo no corresponden a esta recepción.'
                );
            }

            if (! is_bool($datoCobro['ticket_perdido'])) {
                throw new \Exception(
                    'El indicador de ticket perdido no es válido.'
                );
            }

            foreach (['subtotal', 'descuento', 'multa', 'monto_total'] as $campo) {
                if (! is_numeric($datoCobro[$campo]) || (float) $datoCobro[$campo] < 0) {
                    throw new \Exception(
                        "El importe {$campo} no es válido."
                    );
                }
            }

            if (! is_array($datoCobro['tarifa'])) {
                throw new \Exception('Los datos de tarifa son inválidos.');
            }

            $resultado = $facturaExistente->datos_calculo;
            if (! is_array($resultado) || empty($resultado['cobro'])) {
                throw new \Exception(
                    'No se encontraron los datos originales del cálculo del pago.'
                );
            }
            if (
                round((float) $datoCobro['descuento'], 2) !==
                round((float) $facturaExistente->descuento, 2)
            ) {
                throw new \Exception(
                    'El descuento no coincide con el pago registrado.'
                );
            }

            if (
                $datoCobro['ticket_perdido'] !==
                (bool) $facturaExistente->ticket_perdido
            ) {
                throw new \Exception(
                    'El indicador de ticket perdido no coincide con el pago registrado.'
                );
            }
            if (
                $datoCobro['ticket_perdido'] !==
                (bool) $facturaExistente->ticket_perdido
            ) {
                throw new \Exception(
                    'El indicador de ticket perdido no coincide con el pago registrado.'
                );
            }

            if (
                $datoCobro['metodo_pago'] !==
                $facturaExistente->metodo_pago
            ) {
                throw new \Exception(
                    'El método de pago no coincide con el pago registrado.'
                );
            }
            if (
                $datoCobro['metodo_pago'] !==
                $facturaExistente->metodo_pago
            ) {
                throw new \Exception(
                    'El método de pago no coincide con el pago registrado.'
                );
            }

            if ((int) $datoCobro['minutos_estancia'] !== $resultado['minutos_estancia']) {
                throw new \Exception(
                    'Los minutos de estancia no coinciden.'
                );
            }

            if (
                round((float) $datoCobro['subtotal'], 2) !==
                round($resultado['subtotal'], 2)
            ) {
                throw new \Exception(
                    'El subtotal no coincide con la tarifa calculada.'
                );
            }

            if (
                round((float) $datoCobro['multa'], 2) !==
                round($resultado['multa'], 2)
            ) {
                throw new \Exception(
                    'La multa no coincide con la configuración de cobro.'
                );
            }

            if (
                round((float) $datoCobro['monto_total'], 2) !==
                round($resultado['monto_total'], 2)
            ) {
                throw new \Exception(
                    'El monto total no coincide con el cálculo.'
                );
            }

            $cobro = $resultado['cobro'];

            $tarifaRestante = ! empty($cobro['tarifa_restante'])
              ? (object) $cobro['tarifa_restante']
              : null;

            $descripcionTarifa = $datosFactura['descripcion_tarifa']
                ?? null;

            if (! $descripcionTarifa) {
                $partes = [];

                if ($cobro['dias_completos'] > 0) {
                    $partes[] = $cobro['dias_completos']
                        .' día(s) completo(s): Bs '
                        .number_format($cobro['monto_diario'], 2, '.', '');
                }

                if ($tarifaRestante && $cobro['dias_completos'] > 0) {
                    $partes[] = 'Tiempo adicional: '
                        .$cobro['bloques_adicionales']
                        .' bloques de '
                        .$cobro['minutos_por_bloque']
                        .' minutos: Bs '
                        .number_format($cobro['monto_restante'], 2, '.', '');
                } elseif ($tarifaRestante) {
                    $partes[] = 'Tiempo restante '
                        .$cobro['minutos_restantes']
                        .' minutos, tarifa '
                        .$tarifaRestante->desde_minutos
                        .'-'
                        .$tarifaRestante->hasta_minutos
                        .' minutos: Bs '
                        .number_format($cobro['monto_restante'], 2, '.', '');
                }

                if ($datoCobro['ticket_perdido']) {
                    $partes[] = 'Ticket extraviado: Bs '
                        .number_format($resultado['multa'], 2, '.', '');
                }

                $descripcionTarifa = implode(' + ', $partes);
            }

            $facturaData = [
                'recepcion_id' => $recepcionActual->id,
                'numero' => $datosFactura['numero'] ?? null,
                'nit_cliente' => $datosFactura['nit_cliente'] ?? null,
                'razon_social_cliente' => $datosFactura['razon_social_cliente'] ?? null,
                'tipo_vehiculo' => $auto->tipo,
                'minutos_cobrados' => $cobro['minutos_cobrados'],
                'desde_minutos' => $cobro['desde_minutos'],
                'hasta_minutos' => $cobro['hasta_minutos'],
                'precio_aplicado' => $cobro['precio'],
                'descripcion_tarifa' => $descripcionTarifa,
                'subtotal' => $resultado['subtotal'],
                'descuento' => $resultado['descuento'],
                'ticket_perdido' => $datoCobro['ticket_perdido'],
                'multa_ticket_perdido' => $resultado['multa'],
                'monto_total' => $resultado['monto_total'],
                'metodo_pago' => $datoCobro['metodo_pago'],
                'fecha_emision' => null,
                'fecha_pago' => $facturaExistente->fecha_pago,
                'estado' => 'pagada',
                'estado_facturacion' => 'facturada',
                'datos_calculo' => $resultado,
                'usuario_modificador_id' => $usuarioCreadorId,
            ];

            $fiscal = $emision['datos'];
            $facturaData = array_merge($facturaData, [
                'numero' => (string) $emision['numero'],
                'numero_fiscal' => $emision['numero'],
                'version' => $emision['version'],
                'sucursal_id' => $emision['sucursal_id'],
                'punto_venta_id' => $emision['punto_venta_id'],
                'codigo_ambiente' => $emision['ambiente'],
                'cufd_id' => $emision['cufd_id'], 'cuf' => $emision['cuf'],
                'tipo_documento' => $fiscal['tipo_documento'], 'tipo_moneda' => $fiscal['tipo_moneda'],
                'codigo_metodo_pago' => $emision['cabecera']['codigoMetodoPago'],
                'metodo_pago' => $emision['metodo_pago_descripcion'] ?? $datoCobro['metodo_pago'],
                'complemento' => $emision['cabecera']['complemento'],
                'excepcion' => (bool) ($fiscal['excepcion'] ?? false),
                'tipo_facturacion' => $fiscal['tipo_facturacion'],
                'estado_siat' => $emision['estado'],
                'codigo_recepcion' => $emision['respuesta']['resultado']['RespuestaServicioFacturacion']['codigoRecepcion'] ?? null,
                'xml_fiscal' => $emision['xml'], 'respuesta_siat' => $emision['respuesta'],
                'iva' => $emision['calculo']['iva'], 'cafc' => $emision['cafc'],
                'fecha_emision' => Carbon::parse($emision['cabecera']['fechaEmision']),
            ]);

            $facturaExistente->update($facturaData);
            $factura = $facturaExistente->fresh();

            foreach ($emision['detalles'] as $detalle) {
                DB::table('factura_detalles')->insert([
                    'factura_id' => $factura->id,
                    'actividad_economica' => $detalle['actividadEconomica'],
                    'codigo_producto_sin' => $detalle['codigoProductoSin'],
                    'codigo_producto' => $detalle['codigoProducto'],
                    'descripcion' => $detalle['descripcion'],
                    'cantidad' => $detalle['cantidad'],
                    'unidad_medida' => $detalle['unidadMedida'],
                    'precio_unitario' => $detalle['precioUnitario']
                        ?? $detalle['precioNetoUnitario'],
                    'descuento' => $detalle['montoDescuento'],
                    'subtotal' => $detalle['subTotal'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $factura;
        });
    }

    public function anular(Factura $factura, int $usuarioModificadorId): Factura
    {
        return DB::transaction(function () use ($factura, $usuarioModificadorId) {
            $facturaActual = Factura::lockForUpdate()->find($factura->id);

            if (! $facturaActual) {
                throw new \Exception('La factura no existe.');
            }

            if ($facturaActual->estado === 'pagada') {
                throw new \Exception('No se pueden anular facturas pagadas.');
            }

            if ($facturaActual->estado === 'anulada') {
                throw new \Exception('Esta factura ya fue anulada.');
            }

            $facturaActual->estado = 'anulada';
            $facturaActual->usuario_modificador_id = $usuarioModificadorId;
            $facturaActual->save();

            return $facturaActual->fresh();
        });
    }

    public function actualizar(Factura $factura, array $data, int $usuarioModificadorId): Factura
    {
        return DB::transaction(function () use ($factura, $data, $usuarioModificadorId) {
            $facturaActual = Factura::lockForUpdate()->find($factura->id);

            if (! $facturaActual) {
                throw new \Exception('La factura no existe.');
            }

            if ($facturaActual->estado === 'pagada') {
                throw new \Exception('No se pueden modificar facturas pagadas.');
            }

            if ($facturaActual->estado === 'anulada') {
                throw new \Exception('No se pueden modificar facturas anuladas.');
            }

            $camposPermitidos = [
                'numero',
                'nit_cliente',
                'razon_social_cliente',
                'descripcion_tarifa',
            ];

            $data = array_intersect_key($data, array_flip($camposPermitidos));

            if (empty($data)) {
                throw new \Exception('No hay datos válidos para actualizar.');
            }

            $data['usuario_modificador_id'] = $usuarioModificadorId;
            $facturaActual->update($data);

            return $facturaActual->fresh();
        });
    }

    public function eliminar(Factura $factura, int $usuarioEliminadorId): bool
    {
        return DB::transaction(function () use ($factura, $usuarioEliminadorId) {
            $facturaActual = Factura::lockForUpdate()->find($factura->id);

            if (! $facturaActual) {
                throw new \Exception('La factura no existe.');
            }

            if ($facturaActual->estado === 'pagada') {
                throw new \Exception('No se pueden eliminar facturas pagadas.');
            }

            $facturaActual->usuario_eliminador_id = $usuarioEliminadorId;
            $facturaActual->save();

            return $facturaActual->delete();
        });
    }

    public function restaurar(int $id): ?Factura
    {
        $factura = Factura::withTrashed()->find($id);

        if ($factura && $factura->trashed()) {
            $factura->restore();
        }

        return $factura;
    }

    public function obtenerTotalPagado(): float
    {
        return Factura::where('estado', 'pagada')
            ->sum('monto_total');
    }

    public function obtenerTotalMultas(): float
    {
        return Factura::where('ticket_perdido', true)
            ->sum('multa_ticket_perdido');
    }

    public function obtenerTotalPorCategoria(string $categoria): float
    {
        return Factura::query()
            ->join('recepciones', 'facturas.recepcion_id', '=', 'recepciones.id')
            ->join('autos', 'recepciones.auto_id', '=', 'autos.id')
            ->where('autos.categoria_parqueo', $categoria)
            ->sum('facturas.monto_total');
    }
}
