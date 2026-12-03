<template id="demo-new-floor">
    <div class="modal-header">
        <h2>Registrar piso</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="floor-form">
            @csrf

            <label for="new-floor-name">Nombre del piso</label>
            <input
                class="input"
                id="new-floor-name"
                name="nombre"
                placeholder="Ej. Piso 1 o Sótano 1"
                maxlength="255"
                required
            >

            <label for="new-floor-capacity">Capacidad de espacios</label>
            <input
                class="input"
                id="new-floor-capacity"
                name="capacidad"
                type="number"
                min="1"
                required
            >

            <input type="hidden" name="estado" value="1">

            <button class="button primary full" type="submit">
                Guardar piso
            </button>
        </form>
    </div>
</template>
