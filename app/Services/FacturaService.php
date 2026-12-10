<?php

namespace App\Services;

use App\Models\ConfiguracionCobro;
use App\Models\Factura;
use App\Models\Recepcion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class FacturaService
{
    protected RecepcionService $recepcionService;

    protected TarifarioService $tarifarioService;

    const MULTA_TICKET_PERDIDO = 50;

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
        ConfiguracionCobro $configuracion
    ): array {
        if ($minutos < 0) {
            throw new \Exception('Los minutos de estancia no son válidos.');
        }

        $minutosPorDia = 1440;
        $diasCompletos = intdiv($minutos, $minutosPorDia);
        $minutosRestantes = $minutos % $minutosPorDia;

        $minutosTolerancia = (int) $configuracion->minutos_tolerancia;

        $tarifas = $this->tarifarioService
            ->listarActivosPorTipo($tipoVehiculo);

        if ($tarifas->isEmpty()) {
            throw new \Exception(
                "No existen tarifas activas configuradas para {$tipoVehiculo}."
            );
        }

        $buscarTarifa = function (int $minutosEvaluados) use (
            $tarifas,
            $minutosTolerancia
        ) {
            foreach ($tarifas as $tarifa) {
                if (
                    $minutosEvaluados >= $tarifa->desde_minutos &&
                    $minutosEvaluados <= ($tarifa->hasta_minutos + $minutosTolerancia)
                ) {
                    return $tarifa;
                }
            }

            return null;
        };

        // Cada ciclo completo de 24 horas utiliza el último rango del tarifario.
        // Se evalúa el minuto 1439 porque algunos tarifarios terminan en 23:59.
        $tarifaCompleta = $buscarTarifa($minutosPorDia - 1);

        if ($diasCompletos > 0 && ! $tarifaCompleta) {
            throw new \Exception(
                "No existe una tarifa aplicable para el ciclo completo de 24 horas de {$tipoVehiculo}."
            );
        }

        $montoDiario = $diasCompletos * (float) ($tarifaCompleta?->precio ?? 0);

        // Los minutos restantes comienzan nuevamente desde cero.
        $tarifaRestante = null;
        $montoRestante = 0;

        if ($minutosRestantes > 0) {
            $tarifaRestante = $buscarTarifa($minutosRestantes);

            if (! $tarifaRestante) {
                throw new \Exception(
                    "No existe tarifa aplicable para {$tipoVehiculo} con {$minutosRestantes} minutos restantes."
                );
            }

            $montoRestante = (float) $tarifaRestante->precio;
        }

        $subtotal = round($montoDiario + $montoRestante, 2);

        return [
            'minutos_cobrados' => $minutos,
            'dias_completos' => $diasCompletos,
            'minutos_restantes' => $minutosRestantes,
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

        // Para una recepción activa, calcular hasta el momento actual.
        if ($recepcion->estado === 'activo') {
            $minutos = (int) Carbon::parse(
                $recepcion->fecha_hora_ingreso
            )->diffInMinutes(now());
        } else {
            $minutos = $this->recepcionService
                ->calcularMinutosEstancia($recepcion);
        }

        $configuracion = $this->obtenerConfiguracionCobro($auto->tipo);

        $cobro = $this->calcularTarifaCompleta(
            $auto->tipo,
            $minutos,
            $configuracion
        );

        $subtotal = $cobro['subtotal'];

        if ($descuento > $subtotal) {
            throw new \Exception(
                'El descuento no puede ser superior al subtotal.'
            );
        }

        $multa = $ticketPerdido
            ? (float) $configuracion->recargo_ticket_extraviado
            : 0;

        $neto = round($subtotal - $descuento + $multa, 2);
        $iva = strtoupper((string) config('control.VERSION')) === 'V3' ? round($neto * 0.13, 2) : 0.0;
        $montoTotal = round($neto + $iva, 2);

        return [
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'multa' => $multa,
            'monto_total' => $montoTotal,
            'iva' => $iva,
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
                    'Solo se pueden registrar cobros de recepciones finalizadas.'
                );
            }

            if ($recepcionActual->factura()->exists()) {
                throw new \Exception(
                    'Esta recepción ya tiene una factura generada.'
                );
            }

            $resultado = $calculoFiscal ?? $this->calcularMontoACobrar(
                $recepcionActual,
                $ticketPerdido,
                $descuento
            );

            return [
                'recepcion_id' => $recepcionActual->id,
                'auto_id' => $recepcionActual->auto_id,
                'minutos_estancia' => $resultado['minutos_estancia'],
                'tarifa' => $resultado['cobro'],
                'subtotal' => $resultado['subtotal'],
                'descuento' => $resultado['descuento'],
                'ticket_perdido' => $ticketPerdido,
                'multa' => $resultado['multa'],
                'monto_total' => $resultado['monto_total'],
                'metodo_pago' => $metodoPago,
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

            if ($recepcionActual->factura()->exists()) {
                throw new \Exception(
                    'Esta recepción ya tiene una factura generada.'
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

            // Recalcular los importes utilizando la configuración vigente.
            $resultado = $datosFactura['emision']['calculo'] ?? $this->calcularMontoACobrar(
                $recepcionActual,
                $datoCobro['ticket_perdido'],
                (float) $datoCobro['descuento']
            );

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

            $tarifaRestante = $cobro['tarifa_restante'] ? (object) $cobro['tarifa_restante'] : null;

            $descripcionTarifa = $datosFactura['descripcion_tarifa']
                ?? null;

            if (! $descripcionTarifa) {
                $partes = [];

                if ($cobro['dias_completos'] > 0) {
                    $partes[] = $cobro['dias_completos']
                        .' día(s) completo(s): Bs '
                        .number_format($cobro['monto_diario'], 2, '.', '');
                }

                if ($tarifaRestante) {
                    $partes[] = 'Tiempo restante '
                        .$cobro['minutos_restantes']
                        .' minutos, tarifa '
                        .$tarifaRestante->desde_minutos
                        .'-'
                        .$tarifaRestante->hasta_minutos
                        .' minutos: Bs '
                        .number_format($cobro['monto_restante'], 2, '.', '');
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
                'fecha_emision' => now(),
                'estado' => 'pagada',
                'usuario_creador_id' => $usuarioCreadorId,
            ];

            $emision = $datosFactura['emision'] ?? null;
            if ($emision) {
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
            }
            $factura = Factura::create($facturaData);
            foreach ($emision['detalles'] ?? [] as $detalle) {
                DB::table('factura_detalles')->insert([
                    'factura_id' => $factura->id,
                    'actividad_economica' => $detalle['actividadEconomica'],
                    'codigo_producto_sin' => $detalle['codigoProductoSin'],
                    'codigo_producto' => $detalle['codigoProducto'], 'descripcion' => $detalle['descripcion'],
                    'cantidad' => $detalle['cantidad'], 'unidad_medida' => $detalle['unidadMedida'],
                    'precio_unitario' => $detalle['precioUnitario'] ?? $detalle['precioNetoUnitario'],
                    'descuento' => $detalle['montoDescuento'], 'subtotal' => $detalle['subTotal'],
                    'created_at' => now(), 'updated_at' => now(),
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
