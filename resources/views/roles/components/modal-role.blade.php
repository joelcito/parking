<template id="demo-role">
    <div class="modal-header">
        <h2 id="role-modal-title">Permisos · Administrador</h2>
        <button type="button" class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
        <form id="permissions-form">
            <div class="permissions">
                <!-- Los permisos se cargarán dinámicamente -->
            </div>

            <div class="modal-footer">
                <button type="button" class="button" data-action="close">
                    Cancelar
                </button>

                <button class="button primary" type="submit">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</template>
