
<template id="demo-user">
    <div class="modal-header">
        <h2 id="user-modal-title">Nuevo usuario</h2>
        <button type="button" class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>
    <div class="modal-body">
        <form id="user-form" method="POST" action="{{ route('usuarios.store') }}" data-id="0">
            @csrf
            <input type="hidden" name="_method" id="user-method" value="POST">
            <div class="form-grid">
                <div>
                    <label for="sucursal_id">Sucursal</label>
                    <select id="sucursal_id" name="sucursal_id" class="input">
                        <option value="">Sin sucursal asignada</option>
                        @foreach ($sucursales as $sucursal)
                            <option value="{{ $sucursal->id }}">{{ $sucursal->codigo_sucursal }} · {{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="punto_venta_id">Punto de venta</label>
                    <select id="punto_venta_id" name="punto_venta_id" class="input" disabled>
                        <option value="">Seleccione primero una sucursal</option>
                    </select>
                </div>
                <div>
                    <label for="rol_id">Rol <span class="required">*</span></label>
                    <select id="rol_id" name="rol_id" class="input" required>
                        <option value="">Seleccione un rol</option>
                        @foreach($roles as $rol)
                            <option value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="nombres">Nombre <span class="required">*</span></label>
                    <input type="text" id="nombres" name="nombres"
                           class="input" maxlength="255" required
                           placeholder="Ingrese el nombre">
                </div>

                <div>
                    <label for="ap_paterno">Apellido paterno <span class="optional">(Opcional)</span></label>
                    <input type="text" id="ap_paterno" name="ap_paterno"
                           class="input" maxlength="255"
                           placeholder="Ingrese el apellido paterno">
                </div>

                <div>
                    <label for="ap_materno">Apellido materno <span class="optional">(Opcional)</span></label>
                    <input type="text" id="ap_materno" name="ap_materno"
                           class="input" maxlength="255"
                           placeholder="Ingrese el apellido materno">
                </div>

                <div>
                    <label for="cedula">Cédula de identidad <span class="optional">(Opcional)</span></label>
                    <input type="text" id="cedula" name="cedula"
                           class="input" maxlength="20"
                           placeholder="Ingrese la cédula">
                </div>

                <div>
                    <label for="celular">Celular <span class="optional">(Opcional)</span></label>
                    <input type="tel" id="celular" name="celular"
                           class="input" maxlength="20"
                           placeholder="Ingrese el celular">
                </div>

                <div>
                    <label for="email">Correo electrónico <span class="required">*</span></label>
                    <input type="email" id="email" name="email"
                           class="input" maxlength="255" required
                           placeholder="usuario@correo.com">
                </div>

                <div>
                    <label for="password">
                        Contraseña <span class="required" id="password-required">*</span>
                    </label>
                    <input type="password" id="password" name="password"
                           class="input" minlength="8"
                           autocomplete="new-password"
                           placeholder="Mínimo 8 caracteres">
                </div>

                <div>
                    <label for="direccion">Dirección <span class="optional">(Opcional)</span></label>
                    <input type="text" id="direccion" name="direccion"
                           class="input" maxlength="255"
                           placeholder="Ingrese la dirección">
                </div>

                <div>
                    <label for="estado">Estado <span class="required">*</span></label>
                    <select id="estado" name="estado" class="input" required>
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="button" data-action="close">
                    Cancelar
                </button>
                <button type="submit" class="button primary">
                    Guardar usuario
                </button>
            </div>

        </form>
    </div>
</template>
