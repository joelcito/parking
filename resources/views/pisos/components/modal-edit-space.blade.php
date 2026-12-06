<template id="demo-edit-space">
    <div class="modal-header">
        <h2>Modificar espacio</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <div class="space-details">
            <h3 id="edit-space-code"></h3>
            <p id="edit-space-floor"></p>
            <p>Tipo: <strong id="edit-space-type"></strong></p>
        </div>

        <form id="edit-space-form">
            @csrf

            <input type="hidden" name="espacio_id">

            <label for="edit-space-status">Estado del espacio</label>
            <select
                class="input"
                id="edit-space-status"
                name="estado"
                required
            >
                <option value="disponible">Disponible</option>
                <option value="reservado">Reservado</option>
                <option value="mantenimiento">Mantenimiento</option>
                <option value="inactivo">Inactivo</option>
            </select>

            <div id="reservation-fields" style="display: none; margin-top: 1rem;">
                <div class="form-group">
                    <label for="reservation-owner">
                        Nombre del propietario
                    </label>
                    <input
                        class="input"
                        id="reservation-owner"
                        name="propietario_nombre"
                        type="text"
                        maxlength="150"
                        placeholder="Nombre completo del propietario"
                    >
                </div>

                <div class="form-group">
                    <label for="reservation-plate">
                        Placa reservada (opcional)
                    </label>
                    <input
                        class="input"
                        id="reservation-plate"
                        name="placa_reservada"
                        type="text"
                        maxlength="20"
                        placeholder="Ej. 1414ABC"
                    >
                </div>
            </div>

            <button class="button primary full" type="submit">
                Guardar cambios
            </button>
        </form>
    </div>

    <script>
        // Debug script - this runs when the template is cloned
        console.log('[MODAL TEMPLATE] edit-space template ready');
    </script>
</template>