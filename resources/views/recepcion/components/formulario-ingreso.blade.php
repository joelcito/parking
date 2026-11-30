    <form id="entry-form" class="card-body">
        <div class="tabs">
            <button type="button" class="tab active" data-type="Automóvil">@include('partials.icon', ['name' => 'car'])Automóvil</button>
            <button type="button" class="tab " data-type="Moto">@include('partials.icon', ['name' => 'bike'])Moto</button>
            <button type="button" class="tab " data-type="Propietario">@include('partials.icon', ['name' => 'users'])Propietario</button>
            <button type="button" class="tab " data-type="Personal">@include('partials.icon', ['name' => 'users'])Personal</button>
        </div>
        <label for="plate">NÚMERO DE PLACA</label>
        <input id="plate" class="input plate-field" name="plate" placeholder="Ej. ABC-123" maxlength="12" required autocomplete="off" pattern="[A-Za-z0-9- ]{3,12}" aria-describedby="plate-hint">
        <p class="field-hint" id="plate-hint">Ingresa la placa del vehículo para generar su ticket.</p>
        <div class="form-row">
            <div>
                <label for="entry-floor">Piso</label>
                <select class="js-select2" id="entry-floor">
                    <option value="1" selected>Piso 1</option>
                    <option value="2" >Piso 2</option>
                    <option value="3" >Piso 3</option>
                </select>
            </div>
            <div>
                <label for="rate">Tarifa</label>
                <select class="js-select2" id="rate">
                    <option>Automóvil · $ 1,50 / h</option>
                </select>
            </div>
        </div>
        <div class="assignment">@include('partials.icon', ['name' => 'pin'])
            <div>
                <small>UBICACIÓN ASIGNADA</small>
                <strong>Piso 1 · Lugar 01</strong>
            </div>
            <span class="badge">Disponible</span>
        </div>
        <button class="button primary full" type="submit">@include('partials.icon', ['name' => 'plus'])Registrar ingreso y generar ticket</button>
        <p class="quick-info">Ticket de muestra · La barrera se simula al registrar</p>
    </form>


