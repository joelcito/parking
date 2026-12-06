<template id="demo-ticket">
    <div class="modal-header">
        <h2>Ticket de ingreso</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <div class="ticket-print" id="ticket-print">
            <div style="text-align:center">
                <div class="eyebrow">PARQUEO CENTRAL</div>
                <h2 id="ticket-placa">—</h2>
                <p>COMPROBANTE DE INGRESO</p>
            </div>

            <div class="receipt-line">
                <span>Ticket</span>
                <strong id="ticket-numero">—</strong>
            </div>

            <div class="receipt-line">
                <span>Fecha y hora de ingreso</span>
                <strong id="ticket-fecha">—</strong>
            </div>

            <div class="receipt-line">
                <span>Ubicación</span>
                <strong id="ticket-ubicacion">—</strong>
            </div>

            <div class="receipt-line">
                <span>Vehículo</span>
                <strong id="ticket-tipo">—</strong>
            </div>

            <div class="receipt-line">
                <span>Categoría</span>
                <strong id="ticket-categoria">—</strong>
            </div>

            <p>Conserva este ticket para realizar tu salida.</p>
        </div>

        <div class="modal-actions">
            <button class="button primary" id="ticket-print-button" type="button" data-action="print">
                Imprimir
            </button>
            <button class="button" data-action="close" type="button">
                Cerrar
            </button>
        </div>
    </div>
</template>
