<template id="demo-edit-floor">
    <div class="modal-header">
        <h2>Editar piso</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="edit-floor-form">
            @csrf
            @method('PUT')

            <input type="hidden" name="piso_id">

            <label for="edit-floor-name">Nombre del piso</label>
            <input
                class="input"
                id="edit-floor-name"
                name="nombre"
                maxlength="255"
                required
            >

            <label for="edit-floor-capacity">Capacidad de espacios</label>
            <input
                class="input"
                id="edit-floor-capacity"
                name="capacidad"
                type="number"
                min="1"
                required
            >

            <label for="edit-floor-status">Estado</label>
            <select class="input" id="edit-floor-status" name="estado" required>
                <option value="1">Habilitado</option>
                <option value="0">Deshabilitado</option>
            </select>

            <button class="button primary full" type="submit">
                Guardar cambios
            </button>
        </form>
    </div>
</template>