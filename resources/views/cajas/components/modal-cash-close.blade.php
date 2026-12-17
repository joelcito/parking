<template id="demo-cash-close">
    <div class="modal-header cash-close-header">
        <div class="cash-close-heading">
            <span class="cash-close-eyebrow">CONTROL DE CAJA</span>
            <h2>Cierre de caja</h2>
            <p>Resumen financiero y arqueo de efectivo</p>
        </div>

        <button
            class="close"
            data-action="close"
            aria-label="Cerrar"
        >×</button>
    </div>

    <div class="modal-body cash-close-body">

        <!-- Resumen financiero -->
        <section class="cash-close-summary">

            <div class="cash-summary-main">
                <div>
                    <span class="cash-summary-label">TOTAL RECAUDADO</span>
                    <strong id="cierre-total-recaudado">Bs 0,00</strong>
                    <small>Ingresos acumulados durante el turno</small>
                </div>
                <span class="cash-summary-icon">Bs</span>
            </div>

            <div class="cash-summary-details">
                <div class="cash-detail-item">
                    <span>Fondo inicial</span>
                    <strong id="cierre-fondo">Bs 0,00</strong>
                </div>

                <div class="cash-detail-item">
                    <span>Saldo esperado en efectivo</span>
                    <strong id="cierre-saldo-esperado">Bs 0,00</strong>
                </div>
            </div>

        </section>

        <!-- Arqueo -->
        <form id="cash-form">

            <div class="cash-close-section-heading">
                <div>
                    <h3>Arqueo de efectivo</h3>
                    <p>Registra el dinero disponible físicamente en caja.</p>
                </div>
            </div>

            <div class="cash-close-field">
                <label for="cash-count">
                    Efectivo contado físicamente
                </label>

                <div class="cash-input-wrapper">
                    <span>Bs</span>
                    <input
                        id="cash-count"
                        name="efectivo_contado"
                        type="number"
                        step="0.01"
                        min="0"
                        placeholder="0.00"
                        required
                    >
                </div>
            </div>

            <!-- Diferencia -->
            <div class="cash-difference-card">
                <div class="cash-difference-info">
                    <span>Diferencia de caja</span>
                    <small>Contado menos saldo esperado</small>
                </div>

                <strong id="cierre-diferencia">Bs 0,00</strong>
            </div>

            <!-- Observaciones -->
            <div class="cash-close-field">
                <label for="cash-note">
                    Observaciones
                    <span>(Opcional)</span>
                </label>

                <textarea
                    id="cash-note"
                    name="observaciones_cierre"
                    rows="3"
                    placeholder="Escribe alguna observación sobre el cierre..."
                ></textarea>
            </div>

            <!-- Acciones -->
            <div class="cash-close-actions">
                <button
                    type="button"
                    class="button"
                    data-action="close"
                >
                    Cancelar
                </button>

                <button
                    type="submit"
                    id="btn-confirmar-cierre"
                    class="button primary"
                >
                    Confirmar cierre
                </button>
            </div>

        </form>
    </div>
</template>
