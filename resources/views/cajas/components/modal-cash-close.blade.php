<template id="demo-cash-close">
    <div class="modal-header">
        <h2>Cierre de caja</h2>

        <button
            class="close"
            data-action="close"
            aria-label="Cerrar"
        >×</button>
    </div>

    <div class="modal-body">

        <div class="receipt-line">
            <span>Fondo inicial</span>
            <strong id="cierre-fondo">Bs 0,00</strong>
        </div>

        <div class="receipt-line">
            <span>Ingresos en efectivo</span>
            <strong id="cierre-ingresos">Bs 0,00</strong>
        </div>

        <div class="receipt-line">
            <span>Saldo esperado</span>
            <strong id="cierre-saldo-esperado">Bs 0,00</strong>
        </div>

        <form id="cash-form">
            <label for="cash-count" style="margin-top:20px">
                Efectivo contado (Bs)
            </label>

            <input
                class="input"
                id="cash-count"
                name="efectivo_contado"
                type="number"
                step="0.01"
                min="0"
                placeholder="0.00"
                required
            >

            <div class="receipt-line" style="margin-top:15px">
                <span>Diferencia</span>
                <strong id="cierre-diferencia">Bs 0,00</strong>
            </div>

            <label for="cash-note">Observaciones del cierre</label>

            <textarea
                class="input"
                id="cash-note"
                name="observaciones_cierre"
                rows="3"
                placeholder="Observaciones del turno..."
            ></textarea>

            <button
                class="button primary full"
                type="submit"
                id="btn-confirmar-cierre"
            >
                Confirmar cierre de caja
            </button>
        </form>
    </div>
</template>
