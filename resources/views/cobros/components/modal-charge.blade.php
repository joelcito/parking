<template id="demo-charge">
    <div class="modal-header">
        <h2 id="charge-modal-title">Cobrar estacionamiento</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <div class="notice">
            Verifica los datos del vehículo y el importe antes de confirmar el cobro.
        </div>
        <div id="datos-coneccion" role="status"></div>

        <div class="receipt-line">
            <span>Placa</span>
            <strong id="charge-plate">—</strong>
        </div>
        <div class="receipt-line">
            <span>Tipo de vehículo</span>
            <strong id="charge-vehicle-type">—</strong>
        </div>

        <div class="receipt-line">
            <span>Entrada</span>
            <strong id="charge-entry">—</strong>
        </div>

        <div class="receipt-line">
            <span>Ticket</span>
            <strong id="charge-ticket">—</strong>
        </div>

        <div class="receipt-line">
            <span>Tiempo de estancia</span>
            <strong id="charge-duration">—</strong>
        </div>

        <form id="charge-form" data-verify-nit-url="{{ route('cobros.verificar-nit') }}">
            <input type="hidden" name="recepcion_id" id="charge-recepcion-id">
            <input type="hidden" name="factura_id" id="charge-factura-id">

            <label>
                <input
                    type="checkbox"
                    name="ticket_perdido"
                    id="charge-ticket-lost"
                    value="1"
                >
                Ticket extraviado
            </label>

            {{-- <label for="charge-discount">Descuento (Bs)</label>
            <input
                type="number"
                name="descuento"
                id="charge-discount"
                class="input"
                min="0"
                step="0.01"
                value="0"
            > --}}

            <div class="receipt-line">
                <span>{{ config('control.VERSION') === 'V3' ? 'Tarifa con IVA' : 'Subtotal' }}</span>
                <strong id="charge-subtotal">Bs 0,00</strong>
            </div>

            <div class="receipt-line">
                <span>Descuento</span>
                <strong id="charge-discount-display">Bs 0,00</strong>
            </div>

            <div class="receipt-line">
                <span>Recargo por ticket extraviado</span>
                <strong id="charge-surcharge">Bs 0,00</strong>
            </div>

            @if (config('control.VERSION') === 'V3')
                <div class="receipt-line">
                    <span>Subtotal sin IVA</span>
                    <strong id="charge-net">Bs 0,00</strong>
                </div>
                <div class="receipt-line" id="charge-iva-line" hidden>
                    <span>IVA (13%) incluido</span>
                    <strong id="charge-iva">Bs 0,00</strong>
                </div>
            @endif

            <div class="receipt-total">
                <span>Total a pagar</span>
                <span id="charge-total">Bs 0,00</span>
            </div>

            <div class="form-group">
                <div style="display: flex; align-items: center; flex-wrap: nowrap; gap: 20px;">
                    <span style="white-space: nowrap; font-weight: 600;">
                        ¿El cliente requiere factura?
                    </span>
                    <label style="display: inline-flex; align-items: center; gap: 6px; margin: 0; white-space: nowrap;">
                        <input
                            type="radio"
                            name="requiere_factura"
                            id="charge-requires-invoice"
                            value="1"
                            checked
                        >
                        Con factura
                    </label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; margin: 0; white-space: nowrap;">
                        <input
                            type="radio"
                            name="requiere_factura"
                            value="0"
                        >
                        Sin factura
                    </label>

                </div>
            </div>

        <div id="charge-fiscal-fields">
            <p id="charge-emission-warning" role="alert" class="alert alert-warning"
                data-piloto="{{ config('control.VERSION') === 'V3' && (int) config('control.AMBIENTE') === 2 ? '1' : '0' }}" hidden></p>
            <h3>Datos de facturación</h3>

            <div class="charge-billing-grid">
                <div class="charge-billing-field">
                    <label for="charge-currency">Moneda</label>
                    <select id="charge-currency" name="tipo_moneda" class="js-select2" required>
                        <option value="">Cargando monedas…</option>
                    </select>
                </div>
                <div class="charge-billing-field">
                    <label for="charge-document-type">Tipo de documento</label>
                    <select id="charge-document-type" name="tipo_documento" class="js-select2" required>
                        <option value="">Cargando documentos…</option>
                    </select>
                </div>
                <div class="charge-billing-field charge-document-fields">
                    <div class="charge-document-number">
                    <label for="tax-id">NIT o número de documento</label>
                    <input
                        id="tax-id"
                        name="nit_cliente"
                        class="input"
                        placeholder="Ingrese NIT o identificación"
                        required
                        maxlength="30"
                    >
                    </div>
                    <div id="charge-complement-section" hidden>
                        <label for="charge-complement">Compl.</label>
                        <input id="charge-complement" name="complemento" class="input" placeholder="Ej. 1A" maxlength="10" disabled>
                    </div>
                </div>
                <div class="charge-billing-field">
                    <label for="client">Nombre o razón social</label>
                    <input id="client" name="razon_social_cliente" class="input" placeholder="Consumidor final" required maxlength="255">
                </div>
                <div class="charge-billing-field">
                    <label for="charge-emission">Tipo de facturación</label>
                    <select id="charge-emission" name="tipo_facturacion" class="input">
                        <option value="online">En línea</option>
                        <option value="offline">Fuera de línea</option>
                    </select>
                </div>
                
            </div>
            <div class="charge-billing-extras">
                <div id="charge-card-section" hidden>
                    <label for="charge-card-number">Tarjeta enmascarada (primeros 4 dígitos + 8 ceros + últimos 4 dígitos)</label>
                    <input id="charge-card-number" name="numero_tarjeta" class="input" inputmode="numeric" pattern="[0-9]{4}0{8}[0-9]{4}" maxlength="16" placeholder="1234000000005678" disabled>
                </div>
            <button type="button" class="text-button" id="charge-verify-nit" hidden>Verificar NIT</button>
            <div id="charge-nit-status" role="status" aria-live="polite"></div>

            <div id="charge-exception-section" hidden>
                <label><input type="checkbox" id="charge-exception" name="excepcion" value="1" disabled> Enviar con excepción</label>
            </div>

            <fieldset id="charge-offline-section" hidden disabled>
                <legend>Facturación fuera de línea</legend>
                <div class="charge-billing-grid">
                <div class="charge-billing-field">
                <label for="charge-offline-date">Fecha de emisión</label>
                <input type="date" id="charge-offline-date" name="fecha_emision_offLine" class="input" required>
                </div>
                <div class="charge-billing-field">
                <label for="charge-offline-time">Hora de emisión</label>
                <input type="time" id="charge-offline-time" name="hora_emision_offLine" class="input" required>
                </div>
                <div class="charge-billing-field">
                <label for="charge-offline-cufd">CUFD para la emisión</label>
                <select id="charge-offline-cufd" name="cufd_offLine" class="input" required>
                    <option value="">Seleccione un CUFD</option>
                </select>
                </div>
                <div class="charge-billing-field">
                <label for="charge-use-cafc">Uso del CAFC</label>
                <select id="charge-use-cafc" name="uso_cafc" class="input">
                    <option value="No">No</option>
                    <option value="Si">Sí</option>
                </select>
                </div>
                <div id="charge-cafc-section" class="charge-billing-field" hidden>
                    <label for="charge-cafc-number">Número de factura CAFC</label>
                    <input type="number" id="charge-cafc-number" name="numero_factura_cafc" class="input" min="1" step="1" disabled>
                </div>
                </div>
                <p class="notice">La factura se generará fuera de línea y quedará pendiente de envío a SIAT mediante un evento significativo.</p>
            </fieldset>

            </div>

</div>
<div class="charge-billing-field">
                    <label for="payment">Método de pago</label>
                    <select class="js-select2" id="payment" name="metodo_pago" required>
                        <option value="">Cargando métodos de pago SIAT…</option>
                    </select>
                </div>
            <button
                class="button primary full"
                type="submit"
                id="charge-submit-button"
            >
                Confirmar cobro
            </button>
        </form>
    </div>
</template>
