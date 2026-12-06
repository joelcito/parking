<template id="demo-auto">
    <div class="modal-header">
        <h2 id="auto-modal-title">Nuevo vehículo</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="auto-form" method="POST">
            @csrf

            <input type="hidden" name="_method" id="auto-method" value="POST">

            <label for="auto-placa">Placa *</label>
            <input
                class="input"
                type="text"
                id="auto-placa"
                name="placa"
                maxlength="20"
                placeholder="Ej. 1234ABC"
                required
            >

            <label for="auto-tipo">Tipo de vehículo *</label>
            <select class="input" id="auto-tipo" name="tipo" required>
                <option value="">Selecciona un tipo</option>
                <option value="vehiculo">Vehículo</option>
                <option value="motocicleta">Motocicleta</option>
            </select>

            <label for="auto-categoria">Categoría de parqueo *</label>
            <select class="input" id="auto-categoria" name="categoria_parqueo" required>
                <option value="">Selecciona una categoría</option>
                <option value="propietario">Propietario</option>
                <option value="administrativo">Administrativo</option>
            </select>

            <div id="auto-persona-container">
                <label for="auto-persona">Persona responsable *</label>

                <select class="input" id="auto-persona" name="persona_id" required>
                    <option value="">Selecciona una persona</option>

                    @foreach($personas as $persona)
                        <option
                            value="{{ $persona->id }}"
                            data-tipo="{{ $persona->tipo_persona }}"
                        >
                            {{ $persona->apellidos }}, {{ $persona->nombres }}
                            ({{ ucfirst($persona->tipo_persona) }})
                        </option>
                    @endforeach
                </select>

                <small>
                    Selecciona al propietario o administrativo responsable del vehículo.
                </small>
            </div>

            <button class="button primary full" type="submit">
                Guardar vehículo
            </button>
        </form>
    </div>
</template>
