    <template id="demo-cash-close">
        <div class="modal-header">
            <h2>Cierre de caja</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <div class="receipt-line">
                <span>Saldo esperado de ejemplo</span>
                <strong>USD 146,00</strong>
            </div>
            <form id="cash-form">
                <label for="cash-count" style="margin-top:20px">Efectivo contado (USD)</label>
                <input class="input" id="cash-count" name="count" type="number" step="0.01" min="0" placeholder="0,00" required>
                <label for="cash-note">Observaciones</label>
                <input class="input" id="cash-note" placeholder="Observaciones del turno">
                <button class="button primary full" type="submit">Simular cierre de caja</button>
            </form>
        </div>
    </template>
