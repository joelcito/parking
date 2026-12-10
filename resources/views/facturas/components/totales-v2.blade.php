<table aria-label="Totales V2">
    <tr><td>SUBTOTAL</td><td class="numero">{{ number_format(array_sum(array_map(fn ($detalle) => (float) $detalle['subTotal'], $detalles)), 2) }}</td></tr>
    <tr><td>DESCUENTO</td><td class="numero">{{ number_format((float) ($cabecera['descuentoAdicional'] ?? 0), 2) }}</td></tr>
    @if ((float) ($cabecera['montoGiftCard'] ?? 0) > 0)<tr><td>MONTO GIFT CARD</td><td class="numero">{{ number_format((float) $cabecera['montoGiftCard'], 2) }}</td></tr>@endif
    <tr class="total"><td>TOTAL A PAGAR</td><td class="numero">Bs {{ number_format($total, 2) }}</td></tr>
</table>
