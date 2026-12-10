<template id="demo-charge">
    <div class="modal-header">
        <h2>Cobrar estacionamiento</h2>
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

        <form id="charge-form">
            <input type="hidden" name="recepcion_id" id="charge-recepcion-id">

            <label>
                <input
                    type="checkbox"
                    name="ticket_perdido"
                    id="charge-ticket-lost"
                    value="1"
                >
                Ticket extraviado
            </label>

            <label for="charge-discount">Descuento (Bs)</label>
            <input
                type="number"
                name="descuento"
                id="charge-discount"
                class="input"
                min="0"
                step="0.01"
                value="0"
            >

            <div class="receipt-line">
                <span>Subtotal</span>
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

            <div class="receipt-total">
                <span>Total a pagar</span>
                <span id="charge-total">Bs 0,00</span>
            </div>

            <label for="client">Nombre o razón social</label>
            <input
                id="client"
                name="razon_social_cliente"
                class="input"
                placeholder="Consumidor final"
            >

            <label for="tax-id">NIT o identificación fiscal (opcional)</label>
            <input
                id="tax-id"
                name="nit_cliente"
                class="input"
                placeholder="Ingrese NIT o identificación"
            >

            <label for="payment">Método de pago</label>
            <select class="js-select2" id="payment" name="metodo_pago" required>
                <option value="">Seleccione un método</option>
                <option value="efectivo">Efectivo</option>
                <option value="tarjeta">Tarjeta</option>
                <option value="transferencia">Transferencia</option>
                <option value="pago_movil">Pago móvil</option>
            </select>

            <button class="button primary full" type="submit">
                Confirmar cobro y emitir factura
            </button>
        </form>
    </div>
</template>
