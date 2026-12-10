<?php

namespace App\Services;

use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\Factura;
use App\Models\PuntoVenta;
use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PharData;
use RuntimeException;

class FacturaOfflineService
{
    public function __construct(private SiatFacturacionService $transporte) {}

    public function enviar(int $facturaId, string $codigoEvento, ?string $codigoRecepcion = null): Factura
    {
        return DB::transaction(function () use ($facturaId, $codigoEvento, $codigoRecepcion) {
            $factura = Factura::lockForUpdate()->findOrFail($facturaId);
            if ($factura->tipo_facturacion !== 'offline') {
                throw new RuntimeException('Solo se pueden enviar por paquete facturas fuera de línea.');
            }
            if ($factura->estado_siat === 'aceptada') {
                return $factura;
            }
            if ($factura->estado === 'anulada' || ! $factura->xml_fiscal) {
                throw new RuntimeException('La factura no está habilitada para el envío.');
            }
            if ((int) $factura->codigo_ambiente !== (int) config('control.AMBIENTE')) {
                throw new RuntimeException('El ambiente de la factura no coincide con la configuración actual.');
            }
            $ruta = 'emisiones/paquete-'.$factura->id.'.json';
            $disco = Storage::disk('local');
            $registro = $disco->exists($ruta) ? json_decode($disco->get($ruta), true, flags: JSON_THROW_ON_ERROR) : null;
            if ($registro && $registro['evento'] !== $codigoEvento) {
                throw new RuntimeException('Esta factura ya tiene un envío con otro evento significativo.');
            }
            $parametros = $this->parametros($factura);
            $recepcion = $codigoRecepcion ?? $factura->codigo_recepcion_paquete ?? ($registro['recepcion'] ?? null);
            if ($registro && ! $recepcion) {
                throw new RuntimeException('El envío anterior tiene respuesta incierta. Consulte SIAT y utilice --recepcion con el código del paquete; no se reenviará para evitar duplicados.');
            }
            if (! $recepcion) {
                $archivo = $this->crearPaquete($factura);
                $registro = ['evento' => $codigoEvento, 'estado' => 'enviando', 'recepcion' => null];
                $this->guardar($ruta, $registro);
                $respuesta = $this->transporte->ejecutar('recepcionPaqueteFactura', 'SolicitudServicioRecepcionPaquete', array_merge($parametros, [
                    'archivo' => $archivo, 'fechaEnvio' => now('America/La_Paz')->format('Y-m-d\TH:i:s.v'),
                    'hashArchivo' => hash('sha256', $archivo), 'cafc' => $factura->cafc,
                    'cantidadFacturas' => 1, 'codigoEvento' => $codigoEvento,
                ]), $factura->version);
                $resultado = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];
                $recepcion = $resultado['codigoRecepcion'] ?? null;
                $registro['respuesta'] = $respuesta;
                $registro['recepcion'] = $recepcion;
                $this->guardar($ruta, $registro);
                if (($resultado['transaccion'] ?? false) !== true || ! $recepcion) {
                    throw new RuntimeException('SIAT no confirmó la recepción del paquete: '.json_encode($resultado, JSON_UNESCAPED_UNICODE));
                }
            }
            $respuesta = $this->transporte->ejecutar('validacionRecepcionPaqueteFactura', 'SolicitudServicioValidacionRecepcionPaquete', array_merge($parametros, [
                'codigoRecepcion' => $recepcion,
            ]), $factura->version);
            $resultado = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];
            $estado = (int) ($resultado['codigoEstado'] ?? 0);
            $factura->forceFill([
                'codigo_evento' => $codigoEvento, 'codigo_recepcion_paquete' => $recepcion,
                'respuesta_siat' => $respuesta,
                'estado_siat' => ($resultado['transaccion'] ?? false) === true && $estado === 908
                    ? 'aceptada' : ($estado === 904 ? 'observada' : 'pendiente_validacion'),
            ])->save();

            return $factura->fresh();
        });
    }

    /** @return array<string, int|string> */
    private function parametros(Factura $factura): array
    {
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));
        $cufd = Cufd::where('sucursal_id', $factura->sucursal_id)->where('punto_venta_id', $factura->punto_venta_id)
            ->where('codigo_ambiente', $factura->codigo_ambiente)->where('version', $factura->version)
            ->where('fecha_vigencia', '>', now())->latest('id')->first();
        if (! $cufd) {
            throw new RuntimeException('Actualice el CUFD del punto de venta antes de enviar el paquete.');
        }
        $cuis = Cuis::findOrFail($cufd->cuis_id);

        return [
            'codigoAmbiente' => (int) $factura->codigo_ambiente, 'codigoDocumentoSector' => 1,
            'codigoEmision' => 2, 'codigoModalidad' => 2,
            'codigoPuntoVenta' => (int) PuntoVenta::findOrFail($factura->punto_venta_id)->codigoPuntoVenta,
            'codigoSistema' => $configuracion->codigo_sistema,
            'codigoSucursal' => (int) Sucursal::findOrFail($factura->sucursal_id)->codigo_sucursal,
            'cufd' => $cufd->codigo, 'cuis' => $cuis->codigo, 'nit' => $configuracion->nit,
            'tipoFacturaDocumento' => 1,
        ];
    }

    private function crearPaquete(Factura $factura): string
    {
        $disco = Storage::disk('local');
        $ruta = 'emisiones/paquete-'.$factura->id.'-'.bin2hex(random_bytes(8)).'.tar';
        $disco->makeDirectory('emisiones');
        try {
            $tar = new PharData($disco->path($ruta));
            $tar->addFromString($factura->cuf.'.xml', $factura->xml_fiscal);
            unset($tar);
            $archivo = gzencode($disco->get($ruta), 9);
            if ($archivo === false) {
                throw new RuntimeException('No se pudo comprimir el paquete.');
            }

            return $archivo;
        } finally {
            $disco->delete($ruta);
        }
    }

    /** @param array<string, mixed> $registro */
    private function guardar(string $ruta, array $registro): void
    {
        $disco = Storage::disk('local');
        $temporal = $ruta.'.'.bin2hex(random_bytes(8)).'.tmp';
        if (! $disco->put($temporal, json_encode($registro, JSON_THROW_ON_ERROR)) || ! $disco->move($temporal, $ruta)) {
            throw new RuntimeException('No se pudo respaldar el envío del paquete.');
        }
    }
}
