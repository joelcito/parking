<template id="demo-persona">
    <div class="modal-header">
        <h2 id="persona-modal-title">Nueva persona</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="persona-form" method="POST">
            @csrf
            <input type="hidden" name="_method" id="persona-method" value="POST">

            <label for="nombres">Nombres *</label>
            <input
                class="input"
                type="text"
                id="nombres"
                name="nombres"
                maxlength="150"
                placeholder="Ej. Juan"
                required>

            <label for="apellidos">Apellidos *</label>
            <input
                class="input"
                type="text"
                id="apellidos"
                name="apellidos"
                maxlength="150"
                placeholder="Ej. García"
                required>

            <label for="documento_identidad">Documento de identidad *</label>
            <input
                class="input"
                type="text"
                id="documento_identidad"
                name="documento_identidad"
                maxlength="30"
                placeholder="Ej. 12345678"
                required>

            <label for="telefono">Teléfono</label>
            <input
                class="input"
                type="text"
                id="telefono"
                name="telefono"
                maxlength="30"
                placeholder="Ej. +591 76543210">

            <label for="tipo_persona">Tipo de persona *</label>
            <select class="input" id="tipo_persona" name="tipo_persona" required>
                <option value="">Selecciona un tipo</option>
                <option value="propietario">Propietario</option>
                <option value="administrativo">Administrativo</option>
            </select>

            <button class="button primary full" type="submit">
                Guardar persona
            </button>
        </form>
    </div>
</template>
