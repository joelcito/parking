<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura N.º {{ $cabecera['numeroFactura'] }}</title>
</head>
<body style="margin:0;background:#fff">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr><td align="center" style="padding:28px 10px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:570px;border:9px solid #ff471b;background:#fff">
            <tr><td style="padding:36px 5%;font:14px/1.55 Arial,sans-serif;color:#525b68;text-align:left">
                <h1 style="margin:0 0 18px;padding-bottom:12px;border-bottom:1px solid #999;font:bold 24px/1.25 Arial,sans-serif;color:#003b78">{{ $cabecera['razonSocialEmisor'] }}</h1>
                <p style="margin:0 0 24px">Hola, {{ $cabecera['nombreRazonSocial'] }}.</p>
                <p style="margin:0 0 24px">¡Gracias por confiar en nosotros! Adjuntamos tu factura computarizada
                    {{ $factura->tipo_facturacion === 'offline' ? 'fuera de línea' : 'en línea' }}
                    <strong>N.º {{ $cabecera['numeroFactura'] }}</strong>, emitida el {{ $fecha }}.
                    Encontrarás la representación gráfica en <strong>PDF</strong> y el documento fiscal en <strong>XML</strong>.</p>
                <p style="margin:0 0 24px">Si tienes alguna consulta sobre tu factura, comunícate con nosotros durante el mes de emisión por nuestros canales de atención.</p>
                <p style="margin:0">¡Que tengas un gran día!</p>
                <div style="margin-top:28px;padding-top:14px;border-top:1px solid #ddd;text-align:center;font:12px/1.5 Arial,sans-serif;color:#525b68">
                    @include('partials.footer')
                </div>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
