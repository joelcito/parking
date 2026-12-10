<?php

namespace App\Services;

use App\Models\ConfiguracionParqueo;
use App\Models\UrlApiServicioSiat;
use RuntimeException;
use SoapClient;

class SiatFacturacionService
{
    /** @param array<string, mixed> $solicitud
     * @return array<string, mixed>
     */
    public function ejecutar(string $metodo, string $nombreSolicitud, array $solicitud, string $version): array
    {
        $configuracion = ConfiguracionParqueo::findOrFail(config('control.CONFIGURACION_PARQUEO'));
        $url = app(UrlApiServicioSiat::class)->getUrlFacturacionCompraVentaElctronica(config('control.AMBIENTE'), 2, $version);
        if (! $url?->url_servicio) {
            throw new RuntimeException('No está configurada la URL SIAT de compra venta para '.$version.'.');
        }
        $contexto = stream_context_create(['http' => ['header' => $configuracion->api_token, 'timeout' => 20]]);
        $cliente = new SoapClient($url->url_servicio, [
            'stream_context' => $contexto, 'connection_timeout' => 15, 'cache_wsdl' => WSDL_CACHE_NONE,
        ]);
        foreach ($cliente->__getTypes() as $tipo) {
            if (preg_match('/^struct '.preg_quote($metodo, '/').'\s*\{\s*\S+\s+(\w+)\s*;/', $tipo, $coincidencias)) {
                $nombreSolicitud = $coincidencias[1];
                break;
            }
        }
        $respuesta = $cliente->__soapCall($metodo, [[$nombreSolicitud => $solicitud]]);

        return ['estado' => 'success', 'resultado' => json_decode(json_encode($respuesta, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR)];
    }
}
