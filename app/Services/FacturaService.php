<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Recepcion;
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

    public function calcularMontoACobrar(Recepcion $recepcion, bool $ticketPerdido = false, float $descuento = 0): array
    {
        if ($recepcion->estado !== 'finalizado') {
            throw new \Exception('Solo se pueden calcular montos para recepciones finalizadas.');
        }

        if ($descuento < 0) {
            throw new \Exception('El descuento no puede ser negativo.');
        }

        $auto = $recepcion->auto;
        $minutos = $this->recepcionService->calcularMinutosEstancia($recepcion);

        $cobro = $this->tarifarioService->calcularCobro($auto->tipo, $minutos);

        if (!$cobro) {
            throw new \Exception("No existe tarifa aplicable para {$auto->tipo} con {$minutos} minutos.");
        }

        $subtotal = $cobro['precio'];

        if ($descuento > $subtotal) {
            throw new \Exception('El descuento no puede ser superior al subtotal.');
        }

        $multa = $ticketPerdido ? self::MULTA_TICKET_PERDIDO : 0;
        $montoTotal = $subtotal - $descuento + $multa;

        return [
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'multa' => $multa,
            'monto_total' => $montoTotal,
            'cobro' => $cobro,
        ];
    }

    public function registrarCobro(Recepcion $recepcion, bool $ticketPerdido = false, float $descuento = 0, string $metodoPago = null): array
    {
        return DB::transaction(function () use ($recepcion, $ticketPerdido, $descuento, $metodoPago) {
            $recepcion = Recepcion::lockForUpdate()->find($recepcion->id);

            if (!$recepcion) {
                throw new \Exception('La recepción no existe.');
            }

            if ($recepcion->estado !== 'finalizado') {
                throw new \Exception('Solo se pueden cobrar recepciones finalizadas.');
            }

            if ($recepcion->factura()->exists()) {
                throw new \Exception('Esta recepción ya tiene una factura generada.');
            }

            if ($descuento < 0) {
                throw new \Exception('El descuento no puede ser negativo.');
            }

            $auto = $recepcion->auto;
            $minutos = $this->recepcionService->calcularMinutosEstancia($recepcion);

            $cobro = $this->tarifarioService->calcularCobro($auto->tipo, $minutos);

            if (!$cobro) {
                throw new \Exception("No existe tarifa aplicable para {$auto->tipo} con {$minutos} minutos.");
            }

            $subtotal = $cobro['precio'];

            if ($descuento > $subtotal) {
                throw new \Exception('El descuento no puede ser superior al subtotal.');
            }

            $multa = $ticketPerdido ? self::MULTA_TICKET_PERDIDO : 0;
            $montoTotal = $subtotal - $descuento + $multa;

            return [
                'recepcion_id' => $recepcion->id,
                'auto_id' => $auto->id,
                'minutos_estancia' => $minutos,
                'tarifa' => $cobro,
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'ticket_perdido' => $ticketPerdido,
                'multa' => $multa,
                'monto_total' => $montoTotal,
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
    return DB::transaction(function () use ($recepcion, $datoCobro, $datosFactura, $usuarioCreadorId) {
        $recepcion = Recepcion::lockForUpdate()->find($recepcion->id);

        if (!$recepcion) {
            throw new \Exception('La recepción no existe.');
        }

        if ($recepcion->estado !== 'finalizado') {
            throw new \Exception('Solo se pueden facturar recepciones finalizadas.');
        }

        if ($recepcion->factura()->exists()) {
            throw new \Exception('Esta recepción ya tiene una factura generada.');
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
            if (!array_key_exists($campo, $datoCobro)) {
                throw new \Exception("Falta el dato obligatorio: {$campo}.");
            }
        }

        if ($datoCobro['recepcion_id'] != $recepcion->id) {
            throw new \Exception('Los datos del cobro no corresponden a esta recepción.');
        }

        $auto = $recepcion->auto;

        if (!$auto || $datoCobro['auto_id'] != $auto->id) {
            throw new \Exception('Los datos del vehículo no corresponden a esta recepción.');
        }

        if (
            !is_numeric($datoCobro['subtotal']) ||
            !is_numeric($datoCobro['descuento']) ||
            !is_numeric($datoCobro['multa']) ||
            !is_numeric($datoCobro['monto_total']) ||
            $datoCobro['subtotal'] < 0 ||
            $datoCobro['descuento'] < 0 ||
            $datoCobro['multa'] < 0 ||
            $datoCobro['monto_total'] < 0
        ) {
            throw new \Exception('Los importes del cobro no son válidos.');
        }

        if (!is_bool($datoCobro['ticket_perdido'])) {
            throw new \Exception('El indicador de ticket perdido no es válido.');
        }

        if (!is_array($datoCobro['tarifa'])) {
            throw new \Exception('Los datos de tarifa son inválidos.');
        }

        $camposTarifa = [
            'minutos_cobrados',
            'desde_minutos',
            'hasta_minutos',
            'precio',
        ];

        foreach ($camposTarifa as $campo) {
            if (!array_key_exists($campo, $datoCobro['tarifa'])) {
                throw new \Exception("Falta el dato de tarifa: {$campo}.");
            }
        }

        $minutos = $this->recepcionService->calcularMinutosEstancia($recepcion);

        if ($minutos != $datoCobro['minutos_estancia']) {
            throw new \Exception('Los minutos de estancia no coinciden.');
        }

        $cobro = $this->tarifarioService->calcularCobro($auto->tipo, $minutos);

        if (!$cobro) {
            throw new \Exception("No existe tarifa aplicable para {$auto->tipo} con {$minutos} minutos.");
        }

        foreach ($camposTarifa as $campo) {
            if (
                !is_numeric($datoCobro['tarifa'][$campo]) ||
                round((float) $cobro[$campo], 2) != round((float) $datoCobro['tarifa'][$campo], 2)
            ) {
                throw new \Exception('Los datos de tarifa no coinciden con la tarifa vigente.');
            }
        }

        if (round((float) $cobro['precio'], 2) != round((float) $datoCobro['subtotal'], 2)) {
            throw new \Exception('El subtotal no coincide con la tarifa calculada.');
        }

        $multaEsperada = $datoCobro['ticket_perdido']
            ? self::MULTA_TICKET_PERDIDO
            : 0;

        if (round((float) $datoCobro['multa'], 2) != $multaEsperada) {
            throw new \Exception('La multa no coincide con el estado del ticket.');
        }

        if ($datoCobro['descuento'] > $datoCobro['subtotal']) {
            throw new \Exception('El descuento no puede ser superior al subtotal.');
        }

        $montoEsperado = round(
            (float) $datoCobro['subtotal'] -
            (float) $datoCobro['descuento'] +
            (float) $datoCobro['multa'],
            2
        );

        if ($montoEsperado != round((float) $datoCobro['monto_total'], 2)) {
            throw new \Exception('El monto total no coincide con el cálculo.');
        }

        $facturaData = [
            'recepcion_id' => $recepcion->id,
            'numero' => $datosFactura['numero'] ?? null,
            'nit_cliente' => $datosFactura['nit_cliente'] ?? null,
            'razon_social_cliente' => $datosFactura['razon_social_cliente'] ?? null,
            'tipo_vehiculo' => $auto->tipo,
            'minutos_cobrados' => $cobro['minutos_cobrados'],
            'desde_minutos' => $cobro['desde_minutos'],
            'hasta_minutos' => $cobro['hasta_minutos'],
            'precio_aplicado' => $cobro['precio'],
            'descripcion_tarifa' => $datosFactura['descripcion_tarifa'] ?? null,
            'subtotal' => $datoCobro['subtotal'],
            'descuento' => $datoCobro['descuento'],
            'ticket_perdido' => $datoCobro['ticket_perdido'],
            'multa_ticket_perdido' => $datoCobro['multa'],
            'monto_total' => $datoCobro['monto_total'],
            'metodo_pago' => $datoCobro['metodo_pago'],
            'fecha_emision' => now(),
            'estado' => 'pagada',
            'usuario_creador_id' => $usuarioCreadorId,
        ];

        return Factura::create($facturaData);
    });
}


  
public function anular(Factura $factura, int $usuarioModificadorId): Factura
{
    return DB::transaction(function () use ($factura, $usuarioModificadorId) {
        $facturaActual = Factura::lockForUpdate()->find($factura->id);

        if (!$facturaActual) {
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

        if (!$facturaActual) {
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

        if (!$facturaActual) {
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
