<?php

namespace App\Services;

use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\Factura;
use App\Models\PuntoVenta;
use App\Models\SiatMotivoAnulacion;
use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EstadoFacturaService
{
    public function __construct(private SiatFacturacionService $siat) {}

    public function cambiar(Factura $factura, bool $revertir, int $usuarioId, ?int $motivo = null): Factura
    {
        return DB::transaction(function () use ($factura, $revertir, $usuarioId, $motivo) {
            $actual = Factura::lockForUpdate()->findOrFail($factura->id);
            if ($revertir ? ! $actual->puedeRevertirAnulacion() : ! $actual->puedeAnular()) {
                throw new RuntimeException($revertir ? 'Esta factura no permite revertir su anulación.' : 'Esta factura no puede anularse. Debe estar aceptada por SIAT y no haber sido revertida.');
            }
            if (! $revertir && ! SiatMotivoAnulacion::where('tipo_clasificador', $motivo)->exists()) {
                throw new RuntimeException('Seleccione un motivo de anulación sincronizado con SIAT.');
            }
            if ((int) $actual->codigo_ambiente !== (int) config('control.AMBIENTE')) {
                throw new RuntimeException('El ambiente de la factura no coincide con el ambiente actual.');
            }
            $parametros = $this->parametros($actual);
            $accion = $revertir ? 'reversion' : 'anulacion';
            $ruta = 'emisiones/'.$accion.'-'.$actual->id.'.json';
            $disco = Storage::disk('local');
            $registro = $disco->exists($ruta) ? json_decode($disco->get($ruta), true, flags: JSON_THROW_ON_ERROR) : null;
            if ($registro && $registro['cuf'] !== $actual->cuf) {
                throw new RuntimeException('El respaldo de la operación no corresponde al CUF de la factura.');
            }
            if (($registro['estado'] ?? null) === 'enviando') {
                $consulta = $this->siat->ejecutar('verificacionEstadoFactura', 'SolicitudServicioVerificacionEstadoFactura', $parametros, $actual->version);
                $resultado = $consulta['resultado']['RespuestaServicioFacturacion'] ?? [];
                $confirmados = $revertir ? [690, 907, 908] : [905];
                if (($resultado['transaccion'] ?? false) !== true || ! in_array((int) ($resultado['codigoEstado'] ?? 0), $confirmados, true)) {
                    throw new RuntimeException('La operación anterior tiene respuesta incierta. Verifique el CUF en SIAT antes de continuar; el estado local se conserva.');
                }
                $registro['estado'] = 'confirmada';
                $registro['respuesta'] = $consulta;
                $this->guardar($ruta, $registro);
            }
            if (($registro['estado'] ?? null) !== 'confirmada') {
                $registro = ['estado' => 'enviando', 'cuf' => $actual->cuf, 'motivo' => $motivo, 'usuario_id' => $usuarioId, 'fecha' => now()->toDateTimeString()];
                $this->guardar($ruta, $registro);
                if (! $revertir) {
                    $parametros['codigoMotivo'] = $motivo;
                }
                $respuesta = $this->siat->ejecutar(
                    $revertir ? 'reversionAnulacionFactura' : 'anulacionFactura',
                    $revertir ? 'SolicitudServicioReversionAnulacionFactura' : 'SolicitudServicioAnulacionFactura',
                    $parametros, $actual->version
                );
                $resultado = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];
                $confirmada = ($respuesta['estado'] ?? null) === 'success' && ($resultado['transaccion'] ?? false) === true
                    && (int) ($resultado['codigoEstado'] ?? 0) === ($revertir ? 907 : 905);
                $registro['respuesta'] = $respuesta;
                if (! $confirmada) {
                    if (($resultado['transaccion'] ?? null) === false) {
                        $registro['estado'] = 'rechazada';
                    }
                    $this->guardar($ruta, $registro);
                    throw new RuntimeException('SIAT no confirmó la operación: '.json_encode($resultado['mensajesList'] ?? $respuesta['msg'] ?? 'Respuesta no confirmada.', JSON_UNESCAPED_UNICODE));
                }
                $registro['estado'] = 'confirmada';
                $this->guardar($ruta, $registro);
            }
            $campos = $revertir ? [
                'estado' => $actual->estado_antes_anulacion, 'estado_siat' => 'aceptada',
                'fecha_reversion' => $registro['fecha'], 'usuario_reversion_id' => $registro['usuario_id'],
                'respuesta_reversion' => $registro['respuesta'],
            ] : [
                'estado_antes_anulacion' => $actual->estado, 'estado' => 'anulada', 'estado_siat' => 'anulada',
                'motivo_anulacion' => $registro['motivo'], 'fecha_anulacion' => $registro['fecha'],
                'usuario_anulacion_id' => $registro['usuario_id'], 'respuesta_anulacion' => $registro['respuesta'],
            ];
            $actual->forceFill(array_merge($campos, ['usuario_modificador_id' => $usuarioId]))->save();

            return $actual->fresh();
        });
    }

    /** @return array<string, int|string> */
    private function parametros(Factura $factura): array
    {
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));
        $cufd = Cufd::where('sucursal_id', $factura->sucursal_id)->where('punto_venta_id', $factura->punto_venta_id)
            ->where('codigo_ambiente', $factura->codigo_ambiente)->where('version', $factura->version)
            ->where('fecha_vigencia', '>', now('America/La_Paz')->format('Y-m-d H:i:s'))->latest('id')->first();
        if (! $cufd) {
            throw new RuntimeException('Se necesita un CUFD vigente del punto de venta y versión de esta factura.');
        }
        $cuis = Cuis::findOrFail($cufd->cuis_id);
        if ((int) $cuis->sucursal_id !== (int) $factura->sucursal_id || (int) $cuis->punto_venta_id !== (int) $factura->punto_venta_id
            || $cuis->fechaVigencia <= now('America/La_Paz')->format('Y-m-d H:i:s')) {
            throw new RuntimeException('El CUIS asociado no está vigente para esta operación.');
        }

        return [
            'codigoAmbiente' => (int) $factura->codigo_ambiente, 'codigoDocumentoSector' => 1,
            'codigoEmision' => 1, 'codigoModalidad' => 2,
            'codigoPuntoVenta' => (int) PuntoVenta::findOrFail($factura->punto_venta_id)->codigoPuntoVenta,
            'codigoSistema' => $configuracion->codigo_sistema,
            'codigoSucursal' => (int) Sucursal::findOrFail($factura->sucursal_id)->codigo_sucursal,
            'cufd' => $cufd->codigo, 'cuis' => $cuis->codigo, 'nit' => $configuracion->nit,
            'tipoFacturaDocumento' => 1, 'cuf' => $factura->cuf,
        ];
    }

    /** @param array<string, mixed> $registro */
    private function guardar(string $ruta, array $registro): void
    {
        $disco = Storage::disk('local');
        $temporal = $ruta.'.'.bin2hex(random_bytes(8)).'.tmp';
        if (! $disco->put($temporal, json_encode($registro, JSON_THROW_ON_ERROR)) || ! $disco->move($temporal, $ruta)) {
            throw new RuntimeException('No se pudo respaldar la operación fiscal.');
        }
    }
}
