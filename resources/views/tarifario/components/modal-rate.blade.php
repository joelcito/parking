
<template id="demo-rate">
    <div class="modal-header">
        <h2 id="rate-modal-title">Gestionar tarifas</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">

        <!-- Listado de tarifas -->
        <div id="rate-list-section">

            <button
                type="button"
                class="button primary full"
                id="rate-new-button">
                + Nueva tarifa
            </button>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Desde</th>
                            <th>Hasta</th>
                            <th>Precio</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="rate-table-body">
                    </tbody>
                </table>
            </div>

            <p id="rate-empty-message" hidden>
                No hay tarifas registradas para este tipo de vehículo.
            </p>
        </div>

        <!-- Formulario de registro y edición -->
        <div id="rate-form-section" hidden>

            <form id="rate-form" data-id="0"
                  onsubmit="guardarTarifa(event)">

                <input type="hidden" name="tipo_vehiculo" id="rate-type">

                <label for="rate-from">Desde (hora)</label>
                <input
                    id="rate-from"
                    class="input"
                    name="desde_hora"
                    type="time"
                    step="60"
                    required
                >

                <label for="rate-to">Hasta (hora)</label>
                <input
                    id="rate-to"
                    class="input"
                    name="hasta_hora"
                    type="time"
                    step="60"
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
                <select
                    id="rate-state"
                    class="input"
                    name="estado"
                    required>
                    <option value="1">Activo</option>
                    <option value="0">Inactivo</option>
                </select>

                <button class="button primary full" type="submit">
                    Guardar tarifa
                </button>

                <button
                    class="button full"
                    type="button"
                    id="rate-cancel-button">
                    Volver al listado
                </button>

            </form>
        </div>

    </div>
</template>
