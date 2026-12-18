<form id="entry-form" class="card-body entry-compact">
    @csrf
    <div class="entry-form-layout">
        <div class="entry-main">
            <label>TIPO DE INGRESO</label>
            <div class="entry-category-options">
                <label class="entry-category-option">
                    <input type="radio" name="categoria_parqueo" value="cliente" checked>
                    <span>
                        <strong>Cliente</strong>
                    </span>
                </label>

                <label class="entry-category-option">
                    <input type="radio" name="categoria_parqueo" value="propietario">
                    <span>
                        <strong>Propietario</strong>
                    </span>
                </label>

                <label class="entry-category-option">
                    <input type="radio" name="categoria_parqueo" value="administrativo">
                    <span>
                        <strong>Administrativo</strong>
                    </span>
                </label>
            </div>

            <div class="form-row">
                <div>
                    <label for="vehicle-type">TIPO DE VEHÍCULO</label>
                    <select class="js-select2" id="vehicle-type" name="tipo" required disabled>
                        <option value="vehiculo" selected>Automóvil</option>
                        <option value="motocicleta">Motocicleta</option>
                    </select>
                </div>

                <div>
                    <label for="plate">NÚMERO DE PLACA</label>
                    <input
                        id="plate"
                        class="input plate-field"
                        name="placa"
                        placeholder="Ej. ABC-123"
                        maxlength="20"
                        required
                        autocomplete="off"
                        pattern="[A-Za-z0-9\x20\x2D]{3,20}"
                        aria-describedby="plate-hint"
                    >
                </div>
            </div>

            <div id="temporary-space-fields">
                <div class="form-row">
                    <div>
                        <label for="entry-floor">PISO</label>
                        <select class="js-select2" id="entry-floor" name="piso_id" required disabled>
                            <option value="">Selecciona un piso</option>
                        </select>
                    </div>

                    <div>
                        <label for="entry-space">ESPACIO DISPONIBLE</label>
                        <select class="js-select2" id="entry-space" name="espacio_id" required disabled>
                            <option value="">Selecciona primero un piso</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="assignment" id="entry-assignment">
                @include('partials.icon', ['name' => 'pin'])
                <div>
                    <small>UBICACIÓN ASIGNADA</small>
                    <strong id="assignment-location">Pendiente de selección</strong>
                </div>
                <span class="badge" id="assignment-status">Sin asignar</span>
            </div>

            <button class="button primary full" type="submit" id="entry-submit">
                @include('partials.icon', ['name' => 'plus'])
                Registrar ingreso y generar ticket
            </button>

            <p class="quick-info" id="entry-info">
                El ticket se generará al confirmar el ingreso.
            </p>
        </div>
        
    </div>
</form>
<style>
    /* Formulario compacto */
    .entry-compact {
        padding: 14px 16px !important;
    }

    .entry-compact .entry-form-layout {
        gap: 14px;
    }

    .entry-compact .entry-main {
        gap: 9px;
    }

    .entry-compact .entry-category-options {
        gap: 7px;
        margin: 5px 0 10px;
    }

    .entry-compact .entry-category-option {
        padding: 7px 9px;
        font-size: 12px;
    }

    .entry-compact .form-row {
        gap: 10px;
        margin-bottom: 8px;
    }

    .entry-compact input.input,
    .entry-compact select {
        min-height: 34px;
        height: 34px;
        padding: 5px 9px;
        font-size: 12px;
    }

    .entry-compact .assignment {
        padding: 8px 10px;
        margin: 7px 0;
        min-height: 45px;
    }

    .entry-compact .button {
        min-height: 36px;
        padding: 7px 12px;
        font-size: 12px;
    }

    .entry-compact .quick-info,
    .entry-compact .field-hint {
        font-size: 10px;
        margin: 5px 0;
    }
</style>