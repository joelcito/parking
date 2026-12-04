<form id="entry-form" class="card-body">
    @csrf

    <div class="form-row">
        <div>
            <label for="vehicle-type">TIPO DE VEHÍCULO</label>
            <select class="js-select2" id="vehicle-type" name="tipo" required>
                <option value="vehiculo" selected>Automóvil</option>
                <option value="motocicleta">Motocicleta</option>
            </select>
        </div>

        <div>
            <label for="parking-category">CATEGORÍA</label>
            <select class="js-select2" id="parking-category" name="categoria_parqueo" required>
                <option value="cliente" selected>Cliente</option>
                <option value="propietario">Propietario</option>
                <option value="administrativo">Personal administrativo</option>
            </select>
        </div>
    </div>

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
    <p class="field-hint" id="plate-hint">
        Ingresa la placa. Si el vehículo no existe, se registrará automáticamente.
    </p>

    <div class="form-row">
        <div>
            <label for="entry-floor">PISO</label>
            <select
                class="js-select2"
                id="entry-floor"
                name="piso_id"
                required
            >
                <option value="">Selecciona un piso</option>
            </select>
        </div>

        <div>
            <label for="entry-space">ESPACIO DISPONIBLE</label>
            <select
                class="js-select2"
                id="entry-space"
                name="espacio_id"
                required
                disabled
            >
                <option value="">Selecciona primero un piso</option>
            </select>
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
</form>
