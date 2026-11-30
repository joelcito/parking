    <template id="demo-barrier">
        <div class="modal-header">
            <h2>Apertura manual de brazo</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <p>Entrada principal · Acción simulada</p>
            <div class="barrier-visual">
                <div class="barrier-post">
                    <div class="barrier-arm" id="demo-arm">
                    </div>
                </div>
            </div>
            <form id="barrier-form">
                <label for="barrier-reason">Motivo de apertura</label>
                <select class="js-select2" id="barrier-reason">
                    <option>Ingreso autorizado</option>
                    <option>Salida autorizada</option>
                    <option>Emergencia</option>
                    <option>Mantenimiento</option>
                </select>
                <button class="button primary full" type="submit">Simular apertura</button>
            </form>
        </div>
    </template>


