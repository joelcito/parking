<table aria-label="Totales V3">
    <tr><td>SUBTOTAL NETO</td><td class="numero">{{ number_format((float) ($cabecera['subTotalNeto'] ?? 0), 2) }}</td></tr>
    <tr><td>DESCUENTO</td><td class="numero">{{ number_format((float) ($cabecera['descuentoAdicional'] ?? 0), 2) }}</td></tr>
    @if ((float) ($cabecera['montoGiftCard'] ?? 0) > 0)<tr><td>MONTO GIFT CARD</td><td class="numero">{{ number_format((float) $cabecera['montoGiftCard'], 2) }}</td></tr>@endif
    <tr><td>TOTAL PRECIO NETO</td><td class="numero">{{ number_format((float) ($cabecera['totalPrecioNeto'] ?? 0), 2) }}</td></tr>
    <tr><td>IVA (13%)</td><td class="numero">{{ number_format((float) ($cabecera['iva'] ?? 0), 2) }}</td></tr>
    <tr class="total"><td>MONTO A PAGAR</td><td class="numero">Bs {{ number_format($total, 2) }}</td></tr>
</table>
