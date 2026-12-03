<template id="demo-configuracion-cobro">
    <div class="modal-header">
        <h2 id="configuracion-cobro-titulo">Configuración de cobro</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
      <form id="configuracion-cobro-form" onsubmit="guardarConfiguracionCobro(event)">
            <input type="hidden" id="configuracion-cobro-tipo" name="tipo_vehiculo">

            <label for="config-tolerancia">Tolerancia (minutos)</label>
            <input id="config-tolerancia" class="input" name="minutos_tolerancia"
                type="number" min="0" required>

            <label for="config-modalidad">Modalidad de cobro</label>
            <select id="config-modalidad" class="input" name="modalidad_cobro" required>
                <option value="hora">Hora completa</option>
                <option value="fraccion">Por fracción</option>
            </select>

            <label for="config-fraccion">Duración de fracción (minutos)</label>
            <input id="config-fraccion" class="input" name="minutos_fraccion"
                type="number" min="1" required>

            <label for="config-diaria">Tarifa diaria máxima (Bs)</label>
            <input id="config-diaria" class="input" name="tarifa_diaria"
                type="number" min="0" step="0.01" required>

            <label for="config-extravio">Recargo por ticket extraviado (Bs)</label>
            <input id="config-extravio" class="input" name="recargo_ticket_extraviado"
                type="number" min="0" step="0.01" required>

            <label for="config-estado">Estado</label>
            <select id="config-estado" class="input" name="estado" required>
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
            </select>

            <button class="button primary full" type="submit">
                Guardar configuración
            </button>
        </form>
    </div>
</template>