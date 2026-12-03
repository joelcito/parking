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
                <option value="mantenimiento">Mantenimiento</option>
                <option value="inactivo">Inactivo</option>
            </select>

            <button class="button primary full" type="submit">
                Guardar cambios
            </button>
        </form>
    </div>
</template>