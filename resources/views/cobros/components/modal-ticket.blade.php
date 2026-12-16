    <template id="demo-ticket">
        <div class="modal-header">
            <h2>Ticket de ingreso</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <div style="text-align:center">
                <div class="eyebrow">PARQUEO CENTRAL</div>
                <h2>ABC-123</h2>
                <p>COMPROBANTE DE DEMOSTRACIÓN</p>
            </div>
            <div class="receipt-line">
                <span>Ticket</span>
                <strong>TK-001284</strong>
            </div>
            <div class="receipt-line">
                <span>Entrada</span>
                <strong>08:42</strong>
            </div>
            <div class="receipt-line">
                <span>Ubicación</span>
                <strong>Piso 1 · Lugar 3</strong>
            </div>
            <div class="receipt-line">
                <span>Vehículo</span>
                <strong>Automóvil</strong>
            </div>
            <p>Conserva este ticket para realizar tu salida. Apertura de barrera simulada.</p>
            <div class="modal-actions">
                {{-- <button
                    type="button"
                    id="ticket-salida-print-button"
                    class="button primary">
                    Imprimir
                </button> --}}
                <button class="button " data-action="close">Listo</button>
            </div>
        </div>
    </template>
