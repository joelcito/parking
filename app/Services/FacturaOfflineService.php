<?php

namespace App\Services;

use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\Factura;
use App\Models\PuntoVenta;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PharData;
use RuntimeException;

class FacturaOfflineService
{
    public function __construct(private SiatFacturacionService $transporte, private FacturaXmlService $xml) {}

    public function procesarEvento(object $evento, bool $reenviar = false): string
    {
        $codigo = (string) $evento->codigo_recepcion;
        $cufd = Cufd::findOrFail($evento->cufd_evento_id);
        $facturas = Factura::where('cufd_id', $cufd->id)
            ->where('sucursal_id', $cufd->sucursal_id)->where('punto_venta_id', $cufd->punto_venta_id)
            ->where('version', $cufd->version)->where('codigo_ambiente', $cufd->codigo_ambiente)
            ->where('tipo_facturacion', 'offline')->whereIn('estado_siat', ['pendiente_envio', 'pendiente_validacion', 'observada'])
            ->whereBetween('fecha_emision', [$evento->fecha_ini_evento, $evento->fecha_fin_evento])
            ->where(fn (Builder $query): Builder => $query->whereNull('codigo_evento')->orWhere('codigo_evento', $codigo))
            ->orderBy('id')->get(['id', 'cafc', 'codigo_recepcion_paquete', 'estado_siat', 'codigo_evento']);
        $estado = 'registrado';
        if ($reenviar) {
            $estado = match (true) {
                $facturas->contains('estado_siat', 'pendiente_envio') => 'pendiente_envio',
                $facturas->contains('estado_siat', 'pendiente_validacion') => 'pendiente_validacion',
                default => 'registrado',
            };
            $facturas = $facturas->where('estado_siat', 'observada')->where('codigo_evento', $codigo);
            if ($facturas->isEmpty()) {
                throw new RuntimeException('No hay paquetes observados para reenviar en este evento.');
            }
        }
        foreach ($facturas->groupBy(fn (Factura $fila): string => $fila->cafc.'|'.$fila->codigo_recepcion_paquete) as $grupo) {
            foreach ($grupo->chunk(500) as $parte) {
                $resultado = $this->enviarPaquete($parte->modelKeys(), $codigo, reenviar: $reenviar);
                if ($resultado->estado_siat === 'observada') {
                    $estado = 'observado';
                } elseif ($resultado->estado_siat !== 'aceptada' && $estado === 'registrado') {
                    $estado = 'pendiente_validacion';
                }
            }
        }

        return $estado;
    }

    public function enviar(int $facturaId, string $codigoEvento, ?string $codigoRecepcion = null): Factura
    {
        return $this->enviarPaquete([$facturaId], $codigoEvento, $codigoRecepcion);
    }

    /** @param list<int> $ids */
    private function enviarPaquete(array $ids, string $codigoEvento, ?string $codigoRecepcion = null, bool $reenviar = false): Factura
    {
        return DB::transaction(function () use ($ids, $codigoEvento, $codigoRecepcion, $reenviar): Factura {
            $facturas = Factura::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $factura = $facturas->firstOrFail();
            if ($reenviar && $facturas->contains(fn (Factura $fila): bool => $fila->estado_siat !== 'observada'
                || (string) $fila->codigo_evento !== $codigoEvento || ! $fila->codigo_recepcion_paquete)) {
                throw new RuntimeException('El paquete debe estar observado y tener una recepción previa para reenviarse.');
            }
            if ($facturas->count() !== count($ids) || $facturas->contains(fn (Factura $fila): bool => $fila->cufd_id !== $factura->cufd_id || $fila->cafc !== $factura->cafc ||
                $fila->tipo_facturacion !== 'offline' || ! $fila->xml_fiscal || ! $fila->cuf ||
                $fila->estado === 'anulada' || $fila->codigo_recepcion_paquete !== $factura->codigo_recepcion_paquete ||
                ($fila->codigo_evento !== null && (string) $fila->codigo_evento !== $codigoEvento))) {
                throw new RuntimeException('El paquete contiene facturas incompatibles. Actualiza el listado.');
            }
            if ($factura->estado_siat === 'aceptada') {
                return $factura;
            }
            if ((int) $factura->codigo_ambiente !== (int) config('control.AMBIENTE')) {
                throw new RuntimeException('El ambiente de la factura no coincide con la configuración actual.');
            }
            $disco = Storage::disk('local');
            $registro = null;
            foreach ($ids as $id) {
                $anterior = 'emisiones/paquete-'.$id.'.json';
                if ($disco->exists($anterior)) {
                    $detalle = json_decode($disco->get($anterior), true, flags: JSON_THROW_ON_ERROR);
                    if (isset($detalle['recepcion_anterior']) && empty($detalle['recepcion']) && ! $codigoRecepcion) {
                        throw new RuntimeException('Reenvío sin confirmar. Verifica la recepción en SIAT antes de continuar.');
                    }
                    if (($detalle['ids'] ?? [$id]) !== $ids) {
                        throw new RuntimeException('Existe un envío anterior con otra composición. Revise la recepción antes de continuar.');
                    }
                    if (! $registro || ! empty($detalle['recepcion'])) {
                        $registro = $detalle;
                    }
                }
            }
            if ($registro && $registro['evento'] !== $codigoEvento) {
                throw new RuntimeException('Esta factura ya tiene un envío con otro evento significativo.');
            }
            $parametros = $this->parametros($factura);
            $recepcion = $codigoRecepcion ?? ($registro['recepcion'] ?? $factura->codigo_recepcion_paquete);
            if ($registro && ! $recepcion) {
                throw new RuntimeException('El envío anterior tiene respuesta incierta. Consulte SIAT y utilice --recepcion con el código del paquete; no se reenviará para evitar duplicados.');
            }
            $respuesta = null;
            $anterior = null;
            if ($reenviar && $recepcion && $factura->estado_siat === 'observada' && $recepcion === $factura->codigo_recepcion_paquete) {
                $respuesta = $this->consultarPaquete($parametros, $recepcion, $factura->version);
                $validacion = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];
                if ((int) ($validacion['codigoEstado'] ?? 0) === 904
                    && ($validacion['codigoRecepcion'] ?? $recepcion) === $recepcion
                    && $facturas->every(fn (Factura $fila): bool => $fila->estado_siat === 'observada')) {
                    $anterior = $recepcion;
                    $this->guardar('emisiones/observado-'.$factura->id.'-'.hash('sha256', $recepcion).'.json', [
                        'ids' => $ids, 'recepcion' => $recepcion, 'respuesta' => $respuesta,
                        'cufs' => $facturas->pluck('cuf', 'id')->all(),
                    ]);
                    $recepcion = null;
                    $respuesta = null;
                }
            }
            if (! $recepcion) {
                $archivo = $this->crearPaquete($facturas);
                $registro = ['ids' => $ids, 'evento' => $codigoEvento, 'estado' => 'enviando', 'recepcion' => null, 'recepcion_anterior' => $anterior];
                foreach ($ids as $id) {
                    $this->guardar('emisiones/paquete-'.$id.'.json', $registro);
                }
                $envio = $this->transporte->ejecutar('recepcionPaqueteFactura', 'SolicitudServicioRecepcionPaquete', array_merge($parametros, [
                    'archivo' => $archivo, 'fechaEnvio' => now('America/La_Paz')->format('Y-m-d\TH:i:s.v'),
                    'hashArchivo' => hash('sha256', $archivo), 'cafc' => $factura->cafc,
                    'cantidadFacturas' => count($ids), 'codigoEvento' => $codigoEvento,
                ]), $factura->version);
                $resultado = $envio['resultado']['RespuestaServicioFacturacion'] ?? [];
                $recepcion = $resultado['codigoRecepcion'] ?? null;
                $registro['recepcion'] = $recepcion;
                foreach ($ids as $id) {
                    $this->guardar('emisiones/paquete-'.$id.'.json', $registro);
                }
                if (($resultado['transaccion'] ?? false) !== true || ! $recepcion) {
                    throw new RuntimeException('SIAT no confirmó la recepción del paquete: '.json_encode($resultado, JSON_UNESCAPED_UNICODE));
                }
            }
            $respuesta ??= $this->consultarPaquete($parametros, $recepcion, $factura->version);
            $resultado = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];
            $estado = (int) ($resultado['codigoEstado'] ?? 0);
            foreach ($facturas as $fila) {
                $fila->forceFill([
                    'codigo_evento' => $codigoEvento, 'codigo_recepcion_paquete' => $recepcion,
                    'respuesta_siat' => $respuesta,
                    'estado_siat' => ($resultado['transaccion'] ?? false) === true && $estado === 908
                        ? 'aceptada' : ($estado === 904 ? 'observada' : 'pendiente_validacion'),
                ])->save();
            }

            return $factura->fresh();
        });
    }

    /** @param array<string, int|string> $parametros
     * @return array<string, mixed>
     */
    private function consultarPaquete(array $parametros, string $recepcion, string $version): array
    {
        try {
            return $this->transporte->ejecutar('validacionRecepcionPaqueteFactura', 'SolicitudServicioValidacionRecepcionPaquete', array_merge($parametros, [
                'codigoRecepcion' => $recepcion,
            ]), $version);
        } catch (\SoapFault|RuntimeException $error) {
            report($error);

            return ['estado' => 'pendiente_validacion'];
        }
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

    private function crearPaquete(Collection $facturas): string
    {
        $factura = $facturas->first();
        $disco = Storage::disk('local');
        $ruta = 'emisiones/paquete-'.$factura->id.'-'.bin2hex(random_bytes(8)).'.tar';
        $disco->makeDirectory('emisiones');
        try {
            $tar = new PharData($disco->path($ruta));
            foreach ($facturas as $fila) {
                $this->xml->validarCuf($fila->xml_fiscal, $fila->cuf);
                $tar->addFromString($fila->cuf.'.xml', $fila->xml_fiscal);
            }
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
