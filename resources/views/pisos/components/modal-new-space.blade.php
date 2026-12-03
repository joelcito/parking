<template id="demo-new-space">
    <div class="modal-header">
        <h2>Registrar espacio</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="space-form">
            @csrf

            <input type="hidden" name="piso_id">

            <p>
                Piso: <strong id="space-floor-name"></strong>
            </p>

            <label for="space-code">Código del espacio</label>
            <input
                class="input"
                id="space-code"
                name="codigo"
                type="text"
                placeholder="Ej. A-01"
                maxlength="50"
                required
            >

            <label for="space-type">Tipo de espacio</label>
            <select class="input" id="space-type" name="tipo" required>
                <option value="">Selecciona un tipo</option>
                <option value="vehiculo">Automóvil</option>
                <option value="motocicleta">Motocicleta</option>
            </select>

            <input type="hidden" name="estado" value="disponible">

            <button class="button primary full" type="submit">
                Guardar espacio
            </button>
        </form>
    </div>
</template>
