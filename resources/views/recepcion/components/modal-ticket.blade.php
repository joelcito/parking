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
            {{-- <button class="button primary" id="ticket-print-button" type="button" data-action="print">
                Imprimir
            </button> --}}
            <button class="button" data-action="close" type="button">
                Cerrar
            </button>
        </div>
    </div>
</template>


<template id="demo-ticket-salida">
    <div class="modal-header">
        <h2>Comprobante de salida</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <div class="ticket-print ticket-salida-print" id="ticket-salida-print">

            <div class="ticket-salida-header">
                <strong>PAR-KING SRL</strong>
                <span>COMPROBANTE DE PARQUEO</span>
            </div>

            <div class="ticket-salida-line">
                <span>ESPACIO</span>
                <strong id="salida-ticket-ubicacion">PISO 3 / N.º 19</strong>
            </div>

            <div class="ticket-salida-line">
                <span>PLACA</span>
                <strong id="salida-ticket-placa">—</strong>
            </div>

            <div class="ticket-salida-line">
                <span>VEHÍCULO</span>
                <strong id="salida-ticket-tipo">—</strong>
            </div>

            <div class="ticket-salida-separator"></div>

            <div class="ticket-salida-line">
                <span>INGRESO</span>
                <strong id="salida-ticket-ingreso">—</strong>
            </div>

            <div class="ticket-salida-line">
                <span>SALIDA</span>
                <strong id="salida-ticket-fecha">—</strong>
            </div>

            <div class="ticket-salida-line">
                <span>TARIFA</span>
                <strong id="salida-ticket-tarifa">—</strong>
            </div>

            <div class="ticket-salida-line">
                <span>TIEMPO</span>
                <strong id="salida-ticket-tiempo">—</strong>
            </div>

            <div class="ticket-salida-separator"></div>

            <div class="ticket-salida-total">
                <span>TOTAL BS</span>
                <strong id="salida-ticket-total">Bs 0.00</strong>
            </div>

            <div class="ticket-salida-footer">
                <strong>¡GRACIAS POR SU VISITA!</strong>
                <span>makroabastogranvia.com.bo</span>
                <small>COMPROBANTE SIN VALOR FISCAL</small>
            </div>

        </div>

        <div class="modal-actions">
            {{-- <button
                class="button primary"
              id="ticket-salida-print-button"
                type="button"
                data-action="print-qz">
                Imprimir
            </button> --}}

            <button class="button" data-action="close" type="button">
                Cerrar
            </button>
        </div>
    </div>
</template>
