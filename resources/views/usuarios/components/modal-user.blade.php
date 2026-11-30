    <template id="demo-user">
        <div class="modal-header">
            <h2>Editar usuario</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <form id="user-form" data-id="0">
                <label for="user-name">Nombre completo</label>
                <input id="user-name" name="name" class="input" value="Joel Flores" required>
                <label for="user-email">Correo electrónico</label>
                <input id="user-email" name="email" type="email" class="input" value="joel@parqueo.demo" required>
                <label for="user-role">Rol</label>
                <select class="js-select2" id="user-role" name="role">
                    <option selected>Administrador</option>
                    <option >Supervisor</option>
                    <option >Recepcionista</option>
                    <option >Cajero</option>
                </select>
                <label for="user-status">Estado</label>
                <select class="js-select2" id="user-status" name="status">
                    <option selected>Activo</option>
                    <option >Inactivo</option>
                </select>
                <p>Perfil visual de ejemplo; no genera credenciales de acceso.</p>
                <button class="button primary full" type="submit">Guardar usuario</button>
            </form>
        </div>
    </template>


