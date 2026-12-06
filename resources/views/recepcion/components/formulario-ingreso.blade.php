<form id="entry-form" class="card-body">
    @csrf

    <div class="entry-form-layout">

        <!-- FORMULARIO PRINCIPAL -->
        <div class="entry-main">

            <label>TIPO DE INGRESO</label>

            <div class="entry-category-options">
                <label class="entry-category-option">
                    <input type="radio" name="categoria_parqueo" value="cliente" checked>
                    <span>
                        <strong>Cliente</strong>
                        <small>Ingreso temporal</small>
                    </span>
                </label>

                <label class="entry-category-option">
                    <input type="radio" name="categoria_parqueo" value="propietario">
                    <span>
                        <strong>Propietario</strong>
                        <small>Espacio reservado</small>
                    </span>
                </label>

                <label class="entry-category-option">
                    <input type="radio" name="categoria_parqueo" value="administrativo">
                    <span>
                        <strong>Administrativo</strong>
                        <small>Personal autorizado</small>
                    </span>
                </label>
            </div>

            <div class="form-row">
                <div>
                    <label for="vehicle-type">TIPO DE VEHÍCULO</label>
                    <select class="js-select2" id="vehicle-type" name="tipo" required>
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
                        pattern="[A-Za-z0-9- ]{3,20}"
                        aria-describedby="plate-hint"
                    >
                </div>
            </div>

            <p class="field-hint" id="plate-hint">
                Ingresa la placa del vehículo.
            </p>

            <div id="temporary-space-fields">
                <div class="form-row">
                    <div>
                        <label for="entry-floor">PISO</label>
                        <select class="js-select2" id="entry-floor" name="piso_id" required>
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

            <!-- Ubicación asignada -->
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

        <!-- PANEL LATERAL DE ESPACIOS DE PROPIETARIOS -->
        <aside id="owner-reserved-panel" class="owner-reserved-panel" hidden>
            <div class="owner-panel-header">
                <strong>Espacios de propietarios</strong>
                <small>Selecciona el espacio correspondiente</small>
            </div>

            <div id="owner-reserved-spaces">
                <p class="text-muted">
                    Selecciona Propietario para consultar sus espacios.
                </p>
            </div>

            <input type="hidden" id="owner-reserved-space-id" name="espacio_id_propietario">
        </aside>

    </div>
</form>
