    <template id="demo-lost">
        <div class="modal-header">
            <h2>Ticket extraviado</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <p>Busca la placa para recuperar el ticket del vehículo. El recargo mostrado en el tarifario es ilustrativo.</p>
            <form id="lost-form">
                <label for="lost-plate">Número de placa</label>
                <input id="lost-plate" class="input plate-field" name="plate" required>
                <button class="button primary full" type="submit">Buscar vehículo</button>
            </form>
        </div>
    </template>
