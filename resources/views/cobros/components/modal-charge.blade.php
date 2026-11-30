    <template id="demo-charge">
        <div class="modal-header">
            <h2>Cobrar estacionamiento</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <div class="notice">Importe de ejemplo predefinido para este vehículo.</div>
            <div class="receipt-line">
                <span>Placa</span>
                <strong>ABC-123</strong>
            </div>
            <div class="receipt-line">
                <span>Entrada</span>
                <strong>08:42 · Piso 1</strong>
            </div>
            <div class="receipt-line">
                <span>Ticket</span>
                <strong>TK-001284</strong>
            </div>
            <div class="receipt-total">
                <span>Total</span>
                <span>USD 4,50</span>
            </div>
            <form id="charge-form" data-id="TK-001284">
                <label for="client">Nombre o razón social</label>
                <input id="client" name="client" class="input" placeholder="Consumidor final">
                <label for="tax-id">Identificación fiscal (opcional)</label>
                <input id="tax-id" name="tax" class="input" placeholder="RIF / Cédula">
                <label for="payment">Método de pago</label>
                <select class="js-select2" id="payment" name="method">
                    <option>Efectivo</option>
                    <option>Tarjeta</option>
                    <option>Transferencia</option>
                    <option>Pago móvil</option>
                </select>
                <button class="button primary full" type="submit">Confirmar cobro y emitir factura</button>
            </form>
        </div>
    </template>


