
<template id="demo-rate">
    <div class="modal-header">
        <h2 id="rate-modal-title">Registrar tarifa</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="rate-form" data-id="0">

            <label for="rate-type">Tipo de vehículo</label>
            <select id="rate-type" class="input" name="tipo_vehiculo" required>
                <option value="vehiculo">Automóvil</option>
                <option value="motocicleta">Motocicleta</option>
            </select>

            <label for="rate-from">Desde (minutos)</label>
            <input
                id="rate-from"
                class="input"
                name="desde_minutos"
                type="number"
                min="0"
                step="1"
                required
            >

            <label for="rate-to">Hasta (minutos)</label>
            <input
                id="rate-to"
                class="input"
                name="hasta_minutos"
                type="number"
                min="0"
                step="1"
                required
            >

            <label for="rate-price">Precio (Bs)</label>
            <input
                id="rate-price"
                class="input"
                name="precio"
                type="number"
                min="0.01"
                step="0.01"
                required
            >

            <label for="rate-state">Estado</label>
            <select id="rate-state" class="input" name="estado" required>
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
            </select>

            <button class="button primary full" type="submit">
                Guardar tarifa
            </button>
        </form>
    </div>
</template>
