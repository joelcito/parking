<?php

namespace App\Services;

use App\Models\ConfiguracionParqueo;
use App\Models\Factura;
use App\Models\SiatUnidadMedida;
use App\Models\UrlApiServicioSiat;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use NumberFormatter;
use SimpleXMLElement;

class ImpresionFacturaService
{
    /** @return array<string, mixed> */
    public function datos(Factura $factura): array
    {
        $factura->loadMissing('recepcion.auto');
        $interno = blank($factura->xml_fiscal);
        $cabecera = [];
        $detalles = [];
        $version = null;
        if (! $interno) {
            abort_if(str_contains(strtoupper($factura->xml_fiscal), '<!DOCTYPE') || str_contains(strtoupper($factura->xml_fiscal), '<!ENTITY'), 422, 'El XML de la factura no es válido.');
            $anterior = libxml_use_internal_errors(true);
            try {
                $xml = simplexml_load_string($factura->xml_fiscal, SimpleXMLElement::class, LIBXML_NONET);
                abort_unless($xml && isset($xml->cabecera), 422, 'No se pudo leer el XML de la factura.');
                $version = strtoupper((string) $factura->version);
                if (! in_array($version, ['V2', 'V3'], true)) {
                    $version = isset($xml->cabecera->montoaPagar) ? 'V3' : 'V2';
                }
                foreach ($xml->cabecera->children() as $nombre => $valor) {
                    $cabecera[$nombre] = (string) $valor;
                }
                foreach ($xml->detalle as $detalle) {
                    $fila = [];
                    foreach ($detalle->children() as $nombre => $valor) {
                        $fila[$nombre] = (string) $valor;
                    }
                    $detalles[] = $fila;
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($anterior);
            }
        } else {
            $configuracion = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));
            $cabecera = [
                'razonSocialEmisor' => $configuracion?->razon_social ?: $configuracion?->nombre_comercial,
                'direccion' => $configuracion?->direccion,
                'numeroFactura' => $factura->numero ?: $factura->id,
                'nombreRazonSocial' => $factura->razon_social_cliente,
                'numeroDocumento' => $factura->nit_cliente,
                'fechaEmision' => $factura->fecha_emision?->toIso8601String(),
                'montoTotal' => $factura->monto_total,
                'descuentoAdicional' => $factura->descuento,
            ];
            $detalles[] = ['descripcion' => $factura->descripcion_tarifa ?: 'Servicio de estacionamiento', 'cantidad' => 1, 'precioUnitario' => $factura->subtotal, 'montoDescuento' => 0, 'subTotal' => $factura->subtotal];
            if ((float) $factura->multa_ticket_perdido > 0) {
                $detalles[] = ['descripcion' => 'Recargo por ticket extraviado', 'cantidad' => 1, 'precioUnitario' => $factura->multa_ticket_perdido, 'montoDescuento' => 0, 'subTotal' => $factura->multa_ticket_perdido];
            }
        }
        $total = (float) ($cabecera[$version === 'V3' ? 'montoaPagar' : 'montoTotal'] ?? 0);
        $literal = class_exists(NumberFormatter::class)
            ? (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format((int) floor($total))
            : number_format(floor($total), 0, ',', '.');
        $centavos = (int) round($total * 100) % 100;
        $unidades = SiatUnidadMedida::whereIn('codigo_clasificador', array_filter(array_column($detalles, 'unidadMedida')))->pluck('descripcion', 'codigo_clasificador');
        $verificacion = null;
        if (! $interno) {
            $servicio = app(UrlApiServicioSiat::class)->getUrlVerificaFactura($factura->codigo_ambiente);
            if ($servicio?->url_servicio && in_array(parse_url($servicio->url_servicio, PHP_URL_SCHEME), ['http', 'https'], true)) {
                $verificacion = rtrim($servicio->url_servicio, '?&').(str_contains($servicio->url_servicio, '?') ? '&' : '?')
                    .http_build_query(['nit' => $cabecera['nitEmisor'], 'cuf' => $cabecera['cuf'], 'numero' => $cabecera['numeroFactura'], 't' => 1]);
            }
        }

        $qr = $verificacion ? 'data:image/svg+xml;base64,'.base64_encode((new Writer(new ImageRenderer(new RendererStyle(256, 4), new SvgImageBackEnd)))->writeString($verificacion)) : null;

        return [
            'factura' => $factura, 'cabecera' => $cabecera, 'detalles' => $detalles,
            'version' => $version, 'interno' => $interno, 'total' => $total,
            'literal' => ucfirst((string) $literal).' '.sprintf('%02d', $centavos).'/100 Bolivianos',
            'fecha' => ! empty($cabecera['fechaEmision']) ? Carbon::parse($cabecera['fechaEmision'])->format('d/m/Y H:i:s') : '—',
            'unidades' => $unidades, 'verificacion' => $verificacion, 'qr' => $qr,
        ];
    }
}
