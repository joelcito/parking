<?php

namespace App\Services;

use App\Http\Controllers\SiatController;
use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\Factura;
use App\Models\Recepcion;
use App\Models\SiatTipoMetodoPago;
use App\Models\UrlApiServicioSiat;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EmisionFacturaService
{
    public function __construct(private FacturaXmlService $xml, private SiatController $siat, private SiatFacturacionService $transporte) {}

    /** @param array<string, mixed> $datos
     * @param  array<string, mixed>|Closure(): array<string, mixed>  $calculo
     * @return array<string, mixed>
     */
    public function emitir(Recepcion $recepcion, array $datos, array|Closure $calculo): array
    {
        $configuracion = ConfiguracionParqueo::lockForUpdate()->findOrFail(config('control.CONFIGURACION_PARQUEO'));
        if (! $configuracion->modalidad) {
            $cufd = app(EventoSignificativoService::class)->cufdActual();
            $datos['tipo_facturacion'] = 'offline';
            $datos['cufd_offLine'] = $cufd->id;
            $datos['uso_cafc'] = 'No';
            $datos['automatico'] = true;
        }
        $ruta = 'emisiones/recepcion-'.$recepcion->id.'.json';
        $disco = Storage::disk('local');
        if ($disco->exists($ruta)) {
            $anterior = json_decode($disco->get($ruta), true, flags: JSON_THROW_ON_ERROR);
            if ((int) $anterior['ambiente'] !== (int) config('control.AMBIENTE') || $anterior['version'] !== strtoupper((string) config('control.VERSION'))
                || (int) $anterior['sucursal_id'] !== (int) auth()->user()->sucursal_id || (int) $anterior['punto_venta_id'] !== (int) auth()->user()->punto_venta_id) {
                throw new RuntimeException('Existe una emisión previa para esta recepción en otro ambiente, versión o punto de venta. Revísela antes de continuar.');
            }
            if ($anterior['estado'] === 'aceptada' || $anterior['estado'] === 'pendiente_envio') {
                return $anterior;
            }
            if ($anterior['estado'] === 'enviando' && ! $configuracion->modalidad) {
                throw new RuntimeException('Hay una emisión en línea sin confirmar. Verifica su estado al recuperar la conexión.');
            }
            if ($anterior['estado'] === 'enviando') {
                $respuesta = $this->consultar($anterior);
                $resultado = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];
                $mensajes = $resultado['mensajesList'] ?? [];
                if (($respuesta['estado'] ?? null) === 'success'
                    && (int) ($resultado['codigoEstado'] ?? 0) === 902
                    && ($resultado['transaccion'] ?? null) === false
                    && is_array($mensajes) && $mensajes !== []
                    && collect(array_is_list($mensajes) ? $mensajes : [$mensajes])->every(
                        fn (mixed $mensaje): bool => (int) ($mensaje['codigo'] ?? 0) === 924
                    )) {
                    $anterior['estado'] = 'rechazada';
                    $anterior['respuesta'] = $respuesta;
                    $this->guardar($ruta, $anterior);
                    throw new RuntimeException('El SIAT confirmó que la factura anterior no existe (902/924). No se registró una nueva factura. Revisa los datos y vuelve a confirmar para emitir.');
                }
                if (! $this->estaAceptada($respuesta, true)) {
                    throw new RuntimeException('La emisión anterior tiene respuesta incierta. CUF: '.$anterior['cuf'].'. Verifique su estado en SIAT antes de volver a emitir.');
                }
                $anterior['estado'] = 'aceptada';
                $anterior['respuesta'] = $respuesta;
                $this->guardar($ruta, $anterior);

                return $anterior;
            }
            if ($anterior['estado'] === 'rechazada') {
                $this->guardar('emisiones/rechazada-'.$recepcion->id.'-'.$anterior['cuf'].'.json', $anterior);
            }
        }

        $preparada = $this->preparar($recepcion, $datos, $calculo instanceof Closure ? $calculo() : $calculo);
        $preparada['estado'] = $datos['tipo_facturacion'] === 'offline' ? 'pendiente_envio' : 'enviando';
        $this->guardar($ruta, $preparada);

        if ($preparada['estado'] === 'pendiente_envio') {
            return $preparada;
        }

        $respuesta = $this->enviar($preparada);
        if (! $this->estaAceptada($respuesta)) {
            if (($respuesta['estado'] ?? null) === 'success' && in_array((int) ($respuesta['resultado']['RespuestaServicioFacturacion']['codigoEstado'] ?? 0), [902, 904], true)) {
                $preparada['estado'] = 'rechazada';
                $preparada['respuesta'] = $respuesta;
                $this->guardar($ruta, $preparada);
            }
            $mensaje = $respuesta['resultado']['RespuestaServicioFacturacion']['mensajesList'] ?? $respuesta['msg'] ?? 'Sin respuesta confirmada de SIAT.';
            throw new RuntimeException('SIAT no aceptó la factura: '.json_encode($mensaje, JSON_UNESCAPED_UNICODE));
        }

        $preparada['estado'] = 'aceptada';
        $preparada['respuesta'] = $respuesta;
        $this->guardar($ruta, $preparada);

        return $preparada;
    }

    /** @param array<string, mixed> $respuesta */
    private function estaAceptada(array $respuesta, bool $consulta = false): bool
    {
        $resultado = $respuesta['resultado']['RespuestaServicioFacturacion'] ?? [];

        return ($respuesta['estado'] ?? null) === 'success'
            && ($resultado['transaccion'] ?? false) === true
            && in_array((int) ($resultado['codigoEstado'] ?? 0), $consulta ? [908, 690] : [908], true);
    }

    /** @param array<string, mixed> $emision
     * @return array<string, mixed>
     */
    public function enviar(array $emision): array
    {
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));
        $archivo = gzencode($emision['xml'], 9);
        if ($archivo === false) {
            throw new RuntimeException('No se pudo comprimir la factura.');
        }

        return $this->transporte->ejecutar('recepcionFactura', 'SolicitudServicioRecepcionFactura', [
            'codigoAmbiente' => $emision['ambiente'], 'codigoDocumentoSector' => 1, 'codigoEmision' => 1, 'codigoModalidad' => 2,
            'codigoPuntoVenta' => $emision['cabecera']['codigoPuntoVenta'], 'codigoSistema' => $configuracion->codigo_sistema,
            'codigoSucursal' => $emision['cabecera']['codigoSucursal'], 'cufd' => $emision['cabecera']['cufd'],
            'cuis' => $emision['cuis'], 'nit' => $configuracion->nit, 'tipoFacturaDocumento' => 1,
            'archivo' => $archivo, 'fechaEnvio' => $emision['cabecera']['fechaEmision'], 'hashArchivo' => hash('sha256', $archivo),
        ], $emision['version']);
    }

    /** @param array<string, mixed> $emision
     * @return array<string, mixed>
     */
    public function consultar(array $emision): array
    {
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));

        return $this->transporte->ejecutar('verificacionEstadoFactura', 'SolicitudServicioVerificacionEstadoFactura', [
            'codigoAmbiente' => config('control.AMBIENTE'), 'codigoDocumentoSector' => 1,
            'codigoEmision' => 1, 'codigoModalidad' => 2,
            'codigoPuntoVenta' => $emision['cabecera']['codigoPuntoVenta'],
            'codigoSistema' => $configuracion->codigo_sistema,
            'codigoSucursal' => $emision['cabecera']['codigoSucursal'],
            'cufd' => $emision['cabecera']['cufd'], 'cuis' => $emision['cuis'],
            'nit' => $configuracion->nit, 'tipoFacturaDocumento' => 1, 'cuf' => $emision['cuf'],
        ], $emision['version']);
    }

    private function urlFacturacion(): string
    {
        $url = app(UrlApiServicioSiat::class)->getUrlFacturacionCompraVentaElctronica(config('control.AMBIENTE'), 2, config('control.VERSION'));
        if (! $url?->url_servicio) {
            throw new RuntimeException('No está configurada la URL de facturación compra venta para esta versión.');
        }

        return $url->url_servicio;
    }

    /** @param array<string, mixed> $contenido */
    private function guardar(string $ruta, array $contenido): void
    {
        $disco = Storage::disk('local');
        $temporal = $ruta.'.'.bin2hex(random_bytes(8)).'.tmp';
        if (! $disco->put($temporal, json_encode($contenido, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) || ! $disco->move($temporal, $ruta)) {
            throw new RuntimeException('No se pudo conservar el respaldo de la emisión.');
        }
    }

    /** @param array<string, mixed> $datos
     * @param  array<string, mixed>  $calculo
     * @return array<string, mixed>
     */
    public function preparar(Recepcion $recepcion, array $datos, array $calculo): array
    {
        $version = strtoupper((string) config('control.VERSION'));
        if (! in_array($version, ['V2', 'V3'], true) || (int) config('control.MODALIDAD') !== 2) {
            throw new RuntimeException('Solo se admite facturación computarizada compra venta V2 o V3.');
        }
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));
        $usuario = auth()->user();
        $sucursal = $usuario->sucursal;
        $puntoVenta = $usuario->puntoVenta;
        if (! $sucursal || ! $puntoVenta || (int) $puntoVenta->sucursal_id !== (int) $sucursal->id) {
            throw new RuntimeException('La sucursal y el punto de venta del usuario no son válidos.');
        }
        foreach (['nit', 'razon_social', 'codigo_sistema', 'actividad_economica_siat', 'producto_siat', 'unidad_medida_siat'] as $campo) {
            if (blank($configuracion->{$campo})) {
                throw new RuntimeException('Complete la configuración de facturación: '.$campo.'.');
            }
        }
        $productoHomologado = DB::table('producto_servicios')
            ->where('punto_venta_id', $puntoVenta->id)->where('sucursal_id', $sucursal->id)
            ->where('codigo_ambiente', config('control.AMBIENTE'))->whereNull('deleted_at')
            ->where('codigo_actividad', $configuracion->actividad_economica_siat)
            ->where('codigo_producto', $configuracion->producto_siat)->exists();
        if (! $productoHomologado) {
            throw new RuntimeException('El servicio de parqueo no tiene una homologación SIAT sincronizada para este punto de venta.');
        }
        $offline = $datos['tipo_facturacion'] === 'offline';
        if ($offline) {
            $datos['excepcion'] = $this->xml->requiereExcepcionOffline((int) $datos['tipo_documento']);
        }
        $fecha = $offline && empty($datos['automatico'])
            ? Carbon::createFromFormat('Y-m-d H:i', $datos['fecha_emision_offLine'].' '.$datos['hora_emision_offLine'], 'America/La_Paz')->startOfMinute()
            : now('America/La_Paz');
        $cufd = Cufd::query()->where('sucursal_id', $sucursal->id)->where('punto_venta_id', $puntoVenta->id)
            ->where('codigo_ambiente', config('control.AMBIENTE'))->where('version', config('control.VERSION'))
            ->when($offline, fn ($consulta) => $consulta->whereKey($datos['cufd_offLine']))
            ->where('created_at', '<=', $fecha->copy()->setTimezone(config('app.timezone')))
            ->where('fecha_vigencia', '>=', $fecha->format('Y-m-d H:i:s'))->latest('id')->first();
        if (! $cufd || ! $cufd->codigo_control || ! $cufd->codigo || ! $cufd->direccion) {
            throw new RuntimeException('No existe un CUFD válido para la fecha, sucursal y punto de venta indicados. Abra nuevamente el formulario para actualizarlo.');
        }
        $cuis = Cuis::findOrFail($cufd->cuis_id);
        if ($cuis->version !== $version || (int) $cuis->codigo_ambiente !== (int) $cufd->codigo_ambiente
            || (int) $cuis->punto_venta_id !== (int) $puntoVenta->id || (int) $cuis->sucursal_id !== (int) $sucursal->id || Carbon::parse($cuis->fechaVigencia)->lt($fecha)) {
            throw new RuntimeException('El CUIS asociado no es válido para esta emisión.');
        }
        if ($version === 'V3' && blank($cufd->codigo_interno)) {
            throw new RuntimeException('El CUFD V3 no tiene código interno.');
        }
        if ($fecha->isFuture()) {
            throw new RuntimeException('La fecha de emisión no puede estar en el futuro.');
        }
        if ($fecha->lt($recepcion->fecha_hora_ingreso)) {
            throw new RuntimeException('La emisión no puede ser anterior al ingreso del vehículo.');
        }
        $usaCafc = $offline && ($datos['uso_cafc'] ?? 'No') === 'Si';
        if ($usaCafc && blank($configuracion->codigo_cafc)) {
            throw new RuntimeException('No existe un CAFC configurado.');
        }
        if (! $offline) {
            $this->urlFacturacion();
        }
        if (! $offline && (int) $datos['tipo_documento'] === 5) {
            $url = app(UrlApiServicioSiat::class)->getUrlCodigos(config('control.AMBIENTE'), 2, config('control.VERSION'));
            $resultadoNit = json_decode($this->siat->verificarNit($url->url_servicio, $configuracion->api_token, config('control.AMBIENTE'), 2, $configuracion->codigo_sistema, $sucursal->codigo_sucursal, $cuis->codigo, $configuracion->nit, $datos['nit_cliente']), true, flags: JSON_THROW_ON_ERROR);
            $verificacion = $resultadoNit['resultado']['RespuestaVerificarNit'] ?? [];
            $mensajes = $verificacion['mensajesList'] ?? [];
            $codigo = $mensajes['codigo'] ?? $mensajes[0]['codigo'] ?? null;
            if (($resultadoNit['estado'] ?? null) !== 'success' || (($verificacion['transaccion'] ?? false) !== true && ! ((string) $codigo === '994' && ! empty($datos['excepcion'])))) {
                throw new RuntimeException('No se pudo validar el NIT. Revise el documento o la excepción autorizada.');
            }
        }
        $montos = new ImportesFactura($calculo['subtotal'], $calculo['multa'], $calculo['descuento'], $version);
        if ($aviso = $montos->avisoEmision()) {
            $pruebaConfirmada = $version === 'V3' && ! $offline && (int) config('control.AMBIENTE') === 2
                && in_array($montos->total, [5.0, 7.0], true)
                && (float) ($datos['prueba_redondeo'] ?? 0) === $montos->total
                && parse_url($this->urlFacturacion(), PHP_URL_HOST) === 'pilotosiatservicios.impuestos.gob.bo';
            if (! $pruebaConfirmada) {
                throw new RuntimeException($aviso);
            }
        }
        $numero = $usaCafc ? (int) $datos['numero_factura_cafc'] : $this->siguienteNumero($sucursal->id, $puntoVenta->id, $version);
        if ($usaCafc && Factura::withTrashed()->where('sucursal_id', $sucursal->id)->where('punto_venta_id', $puntoVenta->id)
            ->where('codigo_ambiente', config('control.AMBIENTE'))->where('version', $version)->where('cafc', $configuracion->codigo_cafc)->where('numero_fiscal', $numero)->exists()) {
            throw new RuntimeException('El número de factura CAFC ya fue utilizado.');
        }
        $cuf = $this->xml->generarCuf((string) $configuracion->nit, $fecha->format('Y-m-d\TH:i:s.v'), (int) $sucursal->codigo_sucursal, $offline ? 2 : 1, $numero, (int) $puntoVenta->codigoPuntoVenta, $cufd->codigo_control);
        $complemento = (int) $datos['tipo_documento'] === 1 ? ($datos['complemento'] ?? null) : null;
        if ($version === 'V3' && blank($complemento)) {
            $complemento = '0';
        }
        $cabecera = [
            'nitEmisor' => $configuracion->nit, 'razonSocialEmisor' => $configuracion->razon_social,
            'municipio' => $sucursal->municipio, 'telefono' => $sucursal->celular,
            'numeroFactura' => $numero, 'cuf' => $cuf, 'cufd' => $cufd->codigo,
            'codigoSucursal' => (int) $sucursal->codigo_sucursal, 'direccion' => $cufd->direccion,
            'codigoPuntoVenta' => (int) $puntoVenta->codigoPuntoVenta,
            'fechaEmision' => $fecha->format('Y-m-d\TH:i:s.v'),
            'nombreRazonSocial' => $datos['razon_social_cliente'],
            'codigoTipoDocumentoIdentidad' => (int) $datos['tipo_documento'],
            'numeroDocumento' => $datos['nit_cliente'],
            'complemento' => $complemento,
            'codigoCliente' => $datos['nit_cliente'],
            'codigoMetodoPago' => $this->codigoMetodoPago($datos['metodo_pago']),
            'numeroTarjeta' => $datos['numero_tarjeta'] ?? null,
        ];
        $total = $montos->total;
        $importes = $version === 'V3'
            ? ['subTotalNeto' => $this->decimal($montos->subtotalNeto), 'totalPrecioNeto' => $this->decimal($montos->neto), 'iva' => $this->decimal($montos->iva), 'montoaPagar' => $this->decimal($total)]
            : ['montoTotal' => $this->decimal($total), 'montoTotalSujetoIva' => $this->decimal($total)];
        $cabecera = array_merge($cabecera, $importes, [
            'codigoMoneda' => 1, 'tipoCambio' => 1, 'montoTotalMoneda' => $this->decimal($total),
            'montoGiftCard' => null, 'descuentoAdicional' => $this->decimal($montos->descuentoNeto),
            'codigoExcepcion' => ! empty($datos['excepcion']) ? 1 : 0,
        ]);
        if ($version === 'V2') {
            $cabecera['cafc'] = $usaCafc ? $configuracion->codigo_cafc : null;
        }
        $cabecera['leyenda'] = Arr::random(config('facturacion.leyendas'));
        $cabecera['usuario'] = $usuario->email;
        if ($version === 'V3') {
            $cabecera['codigoInterno'] = $cufd->codigo_interno;
        }
        $cabecera['codigoDocumentoSector'] = 1;
        $detalles = [];
        $cobro = $calculo['cobro'] ?? [];
        $desde = (int) ($cobro['desde_minutos'] ?? 0);
        $hasta = (int) ($cobro['hasta_minutos'] ?? 0);
        $descripcionParqueo = 'Servicio de estacionamiento - placa '.$recepcion->auto->placa;
        if (($cobro['dias_completos'] ?? 0) === 0 && $hasta > $desde) {
            $descripcionParqueo = $desde % 60 === 0 && $hasta % 60 === 0
                ? sprintf('%d-%d HORAS', intdiv($desde, 60), intdiv($hasta, 60))
                : sprintf('%d:%02d-%d:%02d HORAS', intdiv($desde, 60), $desde % 60, intdiv($hasta, 60), $hasta % 60);
        }
        foreach ([['PARQUEO', $descripcionParqueo, $montos->subtotalNeto - $montos->multaNeta], ['TICKET', 'Recargo por ticket extraviado', $montos->multaNeta]] as [$codigoProducto, $descripcion, $importe]) {
            if ($importe <= 0 && ($codigoProducto === 'TICKET' || ($version === 'V3' && $montos->multaNeta > 0))) {
                continue;
            }
            $detalles[] = [
                'actividadEconomica' => $configuracion->actividad_economica_siat,
                'codigoProductoSin' => $configuracion->producto_siat,
                'codigoProducto' => $codigoProducto, 'descripcion' => $descripcion,
                'cantidad' => 1, 'unidadMedida' => (int) $configuracion->unidad_medida_siat,
                ($version === 'V3' ? 'precioNetoUnitario' : 'precioUnitario') => $this->decimal($importe),
                'montoDescuento' => '0.00', 'subTotal' => $this->decimal($importe),
                'numeroSerie' => null, 'numeroImei' => null,
            ];
        }
        $calculo['iva'] = round($montos->iva, 2);
        $calculo['monto_total'] = $total;

        return [
            'cuf' => $cuf, 'numero' => $numero, 'version' => $version, 'cufd_id' => $cufd->id,
            'sucursal_id' => $sucursal->id, 'punto_venta_id' => $puntoVenta->id,
            'ambiente' => (int) config('control.AMBIENTE'), 'cuis' => $cuis->codigo,
            'cabecera' => $cabecera, 'detalles' => $detalles, 'datos' => $datos,
            'metodo_pago_descripcion' => SiatTipoMetodoPago::where('tipo_clasificador', $cabecera['codigoMetodoPago'])->value('descripcion'),
            'calculo' => $calculo, 'fecha_cobro' => now()->toDateTimeString(),
            'cafc' => $usaCafc ? $configuracion->codigo_cafc : null,
            'xml' => $this->xml->construir($cabecera, $detalles), 'respuesta' => null,
        ];
    }

    private function siguienteNumero(int $sucursal, int $puntoVenta, string $version): int
    {
        $ruta = 'emisiones/secuencia-'.config('control.AMBIENTE').'-'.$version.'-'.$sucursal.'-'.$puntoVenta.'.json';
        $disco = Storage::disk('local');
        $actual = $disco->exists($ruta) ? (int) $disco->get($ruta) : 0;
        $ultimo = (int) Factura::withTrashed()->where('sucursal_id', $sucursal)->where('punto_venta_id', $puntoVenta)
            ->where('codigo_ambiente', config('control.AMBIENTE'))->where('version', $version)->whereNull('cafc')->max('numero_fiscal');
        $numero = max($actual, $ultimo) + 1;
        if (! $disco->put($ruta, (string) $numero)) {
            throw new RuntimeException('No se pudo reservar el número fiscal.');
        }

        return $numero;
    }

    public function codigoMetodoPago(int|string $metodo): int
    {
        $catalogo = SiatTipoMetodoPago::where('tipo_clasificador', $metodo)->first();
        if (! $catalogo) {
            throw new RuntimeException('El método de pago seleccionado no existe en el catálogo SIAT sincronizado.');
        }

        return (int) $catalogo->tipo_clasificador;
    }

    private function decimal(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }
}
