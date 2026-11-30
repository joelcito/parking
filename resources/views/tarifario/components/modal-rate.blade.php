    <template id="demo-rate">
        <div class="modal-header">
            <h2>Editar tarifa</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <form id="rate-form" data-id="0">
                <label for="rate-price">Automóvil · Importe en USD</label>
                <input id="rate-price" class="input" name="price" type="number" min="0" step="0.01" value="1.5" required>
                <p>Este cambio actualiza la tarjeta de tarifa de la demostración.</p>
                <button class="button primary full" type="submit">Guardar tarifa</button>
            </form>
        </div>
    </template>
