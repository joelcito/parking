    <template id="demo-new-floor">
        <div class="modal-header">
            <h2>Nuevo piso</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <form id="floor-form">
                <label for="new-floor-name">Nombre del piso</label>
                <input class="input" id="new-floor-name" placeholder="Ej. Sótano 1" required>
                <label for="new-floor-capacity">Capacidad</label>
                <input class="input" id="new-floor-capacity" type="number" min="1" required>
                <p>Formulario de muestra. El plano de este piloto conserva tres pisos de 24 lugares.</p>
                <button class="button primary full" type="submit">Aceptar demostración</button>
            </form>
        </div>
    </template>
