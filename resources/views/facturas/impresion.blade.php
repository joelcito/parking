<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $interno ? 'Comprobante' : 'Factura' }} {{ $cabecera['numeroFactura'] }} · {{ ucfirst($formato) }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #edf0f3; color: #111; font: 12px Arial, sans-serif; }
        .barra { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; padding: 16px; }
        .barra button, .barra a { font: inherit; padding: 10px 16px; border: 1px solid #ccd4db; border-radius: 6px; background: white; color: #222; text-decoration: none; cursor: pointer; }
        .barra button:first-child { background: #208468; color: white; border-color: #208468; }
        .documento { position: relative; width: 190mm; max-width: 100%; margin: 0 auto 24px; padding: 10mm; background: white; box-shadow: 0 4px 20px #0001; }
        .marca-anulacion {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            z-index: 1;
            font: bold min(25mm, 18vw)/1 Arial, sans-serif;
            color: #dc2626;
            opacity: .55;
            pointer-events: none;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .formato-rollo .marca-anulacion { font-size: min(11mm, 17vw); }
        h1 { font-size: 23px; margin: 16px 0 3px; }
        h2 { font-size: 17px; margin: 0 0 8px; }
        p { margin: 5px 0; line-height: 1.5; }
        .centrado { text-align: center; }
        .cabecera-emisor { display: flex; justify-content: space-between; gap: 20px; }
        .identificacion { text-align: right; min-width: 130px; }
        .cuf { overflow-wrap: anywhere; font-size: 10px; }
        .seccion { border-top: 1px solid #999; padding-top: 12px; margin-top: 14px; }
        .cliente { display: grid; grid-template-columns: 1fr 1fr; gap: 5px 14px; }
        .cliente p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 5px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        .detalles th { font-size: 10px; border-bottom: 1px solid #555; background: #f3f4f5; }
        .detalles td { border-bottom: 1px solid #e4e4e4; }
        .numero { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .resumen { display: flex; align-items: flex-start; gap: 20px; }
        .verificacion { text-align: center; flex: 0 0 35%; font-size: 10px; }
        .verificacion img { width: 32mm; height: 32mm; }
        .verificacion a { color: #111; overflow-wrap: anywhere; }
        .totales { flex: 1; }
        .totales td { padding: 5px; }
        .total td { font-weight: bold; background: #f1f3f4; border-top: 1px solid #555; font-size: 14px; }
        .legal { text-align: center; font-size: 10px; margin-top: 18px; }
        .credito { margin-top: 12px; text-align: center; font: 10px/1.4 Arial, sans-serif; color: #505862; break-inside: avoid; }
        .credito a { color: inherit; }
        .credito-impreso { display: none; }
        .aviso { border: 1px solid #333; padding: 8px; font-weight: bold; text-align: center; margin: 12px 0; }
        .documento-v3 .detalles th { background: #e8ebee; }
        .documento-v3 h1 { letter-spacing: 2px; }
        .literal { font-size: 11px; margin-top: 10px; }
        .formato-rollo .documento { width: 80mm; padding: 4mm; font: 11px/1.4 monospace; }
        .formato-rollo h1 { font-size: 17px; }
        .formato-rollo h2 { font-size: 13px; }
        .formato-rollo .cabecera-emisor, .formato-rollo .resumen { display: block; }
        .formato-rollo .cabecera-emisor, .formato-rollo .identificacion { text-align: center; }
        .formato-rollo .cliente { display: block; }
        .formato-rollo .seccion { border-top-style: dashed; padding-top: 8px; margin-top: 10px; }
        .formato-rollo .item { padding: 8px 0; border-bottom: 1px dashed #aaa; break-inside: avoid; }
        .formato-rollo .item p { margin: 2px 0; }
        .formato-rollo .item table td { padding: 2px 0; }
        .formato-rollo .verificacion { margin-top: 14px; }
        .formato-rollo .total td { font-size: 12px; }
        @page carta { size: letter; margin: 12mm; }
        @page oficio { size: 216mm 330mm; margin: 12mm; }
        @page rollo { size: auto; margin: 3mm; }
        @media print {
            body { background: white; }
            .barra, .solo-pantalla { display: none !important; }
            .credito-impreso { display: block; color: #111; }
            .documento { margin: 0; padding: 0; box-shadow: none; max-width: 100%; width: 100%; }
            .formato-carta { page: carta; }
            .formato-oficio { page: oficio; }
            .formato-rollo { page: rollo; }
            .formato-rollo .documento { width: 72mm; padding: 0; }
            .legal, .totales, .verificacion, .cabecera-emisor { break-inside: avoid; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
        @if ($pdfCorreo ?? false)
            @page { margin: 12mm; }
            body { font-family: Helvetica, sans-serif; }
            .documento { width: auto; }
            .cabecera-emisor, .resumen { display: table; width: 100%; table-layout: fixed; }
            .cabecera-emisor > div, .resumen > div { display: table-cell; vertical-align: top; }
            .identificacion { width: 29%; }
            .cliente { display: block; }
            .cliente p { margin: 3px 0; overflow-wrap: break-word; }
            .verificacion { width: 33%; }
            .detalles { font-size: 11px; }
            .detalles th { font-size: 9px; }
            .legal, .resumen { page-break-inside: avoid; }
        @endif
    </style>
</head>
<body class="formato-{{ $formato }}">
    @isset($otrosFormatos)
    <nav class="barra" aria-label="Opciones de impresión">
        <button type="button" onclick="window.print()">Imprimir {{ $formato }}</button>
        @foreach ($otrosFormatos as $otroFormato)
            <a href="{{ route('facturas.imprimir', [$factura->id, $otroFormato]) }}">Ver formato {{ $otroFormato }}</a>
        @endforeach
        <button type="button" onclick="window.close()">Cerrar ventana</button>
    </nav>
    @endisset
    <main class="documento documento-{{ strtolower($version ?? 'interno') }}">
        @if ($interno)
            <div class="aviso">COMPROBANTE INTERNO · SIN VALIDEZ FISCAL</div>
        @endif
        @if ($factura->estado === 'anulada')
            <div class="marca-anulacion">ANULADO</div>
        @endif
        <header>
            <div class="cabecera-emisor">
                <div>
                    <h2>{{ $cabecera['razonSocialEmisor'] ?? '' }}</h2>
                    <p>{{ $cabecera['municipio'] ?? '' }}</p>
                    <p>{{ $cabecera['direccion'] ?? '' }}</p>
                    @if (!empty($cabecera['telefono']))<p>Teléfono: {{ $cabecera['telefono'] }}</p>@endif
                    @if (!$interno)<p>Sucursal: {{ $cabecera['codigoSucursal'] ?? '0' }} · Punto de venta: {{ $cabecera['codigoPuntoVenta'] ?? '0' }}</p>@endif
                </div>
                <div class="identificacion">
                    @if (!$interno)<p><strong>NIT: {{ $cabecera['nitEmisor'] }}</strong></p>@endif
                    <p><strong>N.º {{ $cabecera['numeroFactura'] }}</strong></p>
                    @if ($version)<p>Compra venta · {{ $version }}</p>@endif
                </div>
            </div>
            <div class="centrado">
                <h1>{{ $interno ? 'COMPROBANTE' : 'FACTURA' }}</h1>
                @if (!$interno)<p>Con derecho a crédito fiscal</p><p class="cuf"><strong>CÓDIGO DE AUTORIZACIÓN</strong><br>{{ $cabecera['cuf'] }}</p>@endif
            </div>
        </header>
        <section class="cliente seccion">
            <p><strong>Fecha:</strong> {{ $fecha }}</p>
            <p><strong>NIT/CI/CEX:</strong> {{ $cabecera['numeroDocumento'] ?? '—' }}</p>
            <p><strong>Nombre / Razón social:</strong> {{ $cabecera['nombreRazonSocial'] ?? '—' }}</p>
            @if (filled($cabecera['complemento'] ?? null) && (string) $cabecera['complemento'] !== '0')
                <p><strong>Complemento:</strong> {{ $cabecera['complemento'] }}</p>
            @endif
            <p><strong>Código de cliente:</strong> {{ $cabecera['codigoCliente'] ?? $cabecera['numeroDocumento'] ?? '—' }}</p>
            <p><strong>Placa:</strong> {{ $factura->recepcion?->auto?->placa ?? '—' }}</p>
            <p><strong>Método de pago:</strong> {{ $factura->metodo_pago }}</p>
        </section>
        <section class="seccion" aria-label="Detalle de la factura">
            @if ($formato === 'rollo')
                @foreach ($detalles as $detalle)
                    <div class="item">
                        <p><strong>{{ $detalle['descripcion'] }}</strong></p>
                        <p>{{ $detalle['codigoProducto'] ?? '' }} · {{ $unidades[$detalle['unidadMedida'] ?? ''] ?? 'Servicio' }}</p>
                        <table><tr><td>{{ number_format((float) $detalle['cantidad'], 2) }} × {{ number_format((float) ($detalle['precioNetoUnitario'] ?? $detalle['precioUnitario'] ?? 0), 2) }}</td><td class="numero">{{ number_format((float) $detalle['subTotal'], 2) }}</td></tr></table>
                        @if ((float) ($detalle['montoDescuento'] ?? 0) > 0)<p>Descuento: {{ number_format((float) $detalle['montoDescuento'], 2) }}</p>@endif
                    </div>
                @endforeach
            @else
                <table class="detalles">
                    <thead><tr><th>CÓDIGO</th><th>CANTIDAD</th><th>UNIDAD</th><th>DESCRIPCIÓN</th><th>{{ $version === 'V3' ? 'PRECIO NETO UNITARIO' : 'PRECIO UNITARIO' }}</th><th>DESCUENTO</th><th>SUBTOTAL</th></tr></thead>
                    <tbody>@foreach ($detalles as $detalle)
                        <tr><td>{{ $detalle['codigoProducto'] ?? '—' }}</td><td class="numero">{{ number_format((float) $detalle['cantidad'], 2) }}</td><td>{{ $unidades[$detalle['unidadMedida'] ?? ''] ?? 'Servicio' }}</td><td>{{ $detalle['descripcion'] }}</td><td class="numero">{{ number_format((float) ($detalle['precioNetoUnitario'] ?? $detalle['precioUnitario'] ?? 0), 2) }}</td><td class="numero">{{ number_format((float) ($detalle['montoDescuento'] ?? 0), 2) }}</td><td class="numero">{{ number_format((float) $detalle['subTotal'], 2) }}</td></tr>
                    @endforeach</tbody>
                </table>
            @endif
        </section>
        <section class="resumen seccion">
            <div class="totales">
                @include($version === 'V3' ? 'facturas.components.totales-v3' : 'facturas.components.totales-v2')
                <p class="literal"><strong>Son:</strong> {{ $literal }}</p>
            </div>
            @if ($verificacion)
                <div class="verificacion">
                    @if (!empty($qr))<img src="{{ $qr }}" alt="Código QR para verificar la factura en SIAT">@endif
                    <p><a href="{{ $verificacion }}" target="_blank" rel="noopener">Verificar factura en SIAT</a></p>
                </div>
            @elseif (!$interno)
                <p class="solo-pantalla">No hay una URL de verificación SIAT configurada para el ambiente de esta factura.</p>
            @endif
        </section>
        @if (!$interno)
            <footer class="legal">
                <p>ESTA FACTURA CONTRIBUYE AL DESARROLLO DEL PAÍS, EL USO ILÍCITO SERÁ SANCIONADO PENALMENTE DE ACUERDO A LEY.</p>
                <p>{{ $cabecera['leyenda'] ?? '' }}</p>
                <p>Este documento es la Representación Gráfica de un Documento Fiscal Digital emitido en una modalidad de facturación en línea.</p>
                @if ($factura->tipo_facturacion === 'offline')<p>Emisión fuera de línea · {{ $factura->estado_siat === 'anulada' ? 'Anulada' : ($factura->estado_siat === 'aceptada' ? 'Aceptada por SIAT' : 'Pendiente de envío o validación en SIAT') }}</p>@endif
            </footer>
        @endif
        <div class="credito">
            @if ($pdfCorreo ?? false)
                @include('partials.footer')
            @else
                <div class="solo-pantalla">@include('partials.footer')</div>
                <div class="credito-impreso">Desarrollado por Infinitas Soluciones</div>
            @endif
        </div>
    </main>
</body>
</html>
