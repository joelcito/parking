(function ($) {
    'use strict';

    $(function () {
        const { notify, openModal, closeModal, request } = window.Parqueo;


        // Guardar cambios del estado del espacio
$(document).on('submit', '#edit-space-form', function (event) {
    event.preventDefault();

    const $form = $(this);
    const $button = $form.find(':submit');
    const espacioId = $form.find('[name="espacio_id"]').val();
    const estado = $form.find('[name="estado"]').val();

    $button.prop('disabled', true);

    request({
        url: `/parqueo/espacios/${espacioId}/estado`,
        method: 'PATCH',
        data: {
            estado: estado
        },

        success: function (response) {
            closeModal();
            notify(response.message || 'Estado actualizado correctamente.', 'success');
            window.location.reload();
        },

        error: function (xhr) {
            const response = xhr.responseJSON;

            if (response?.errors) {
                const messages = Object.values(response.errors).flat();
                notify(messages[0] || 'Revisa los datos ingresados.', 'error');
            } else {
                notify(response?.message || 'No se pudo actualizar el estado.', 'error');
            }
        },

        complete: function () {
            $button.prop('disabled', false);
        }
    });
});
        // Abrir formulario para modificar un espacio
    $(document).on('click', '[data-action="edit-space"]', function () {
        const espacioId = $(this).data('espacio-id');
        const codigo = $(this).data('espacio-codigo');
        const estado = $(this).data('espacio-estado');
        const tipo = $(this).data('espacio-tipo');
        const piso = $(this).data('piso-nombre');

        const $content = openModal('edit-space');

        if (!$content) {
            notify('No se pudo abrir el formulario.', 'error');
            return;
        }

        const $select = $content.find('#edit-space-status');

        $content.find('#edit-space-code').text(codigo);
        $content.find('#edit-space-floor').text(piso);
        $content.find('#edit-space-type').text(
            tipo === 'motocicleta' ? 'Motocicleta' : 'Automóvil'
        );

        $content.find('[name="espacio_id"]').val(espacioId);

        // Mostrar también el estado ocupado, aunque no sea modificable desde aquí.
        $select.find('option[value="ocupado"]').remove();

        if (estado === 'ocupado') {
            $select.append('<option value="ocupado" disabled>Ocupado</option>');
        }

        $select.val(estado);
    });

        // Abrir formulario para registrar espacios
        $(document).on('click', '[data-action="new-space"]', function () {
            const pisoId = $(this).data('piso-id');
            const pisoNombre = $(this).data('piso-nombre');

            const $content = openModal('new-space');

            if (!$content) {
                notify('No se pudo abrir el formulario.', 'error');
                return;
            }

            $content.find('#space-form')[0]?.reset();
            $content.find('[name="piso_id"]').val(pisoId);
            $content.find('#space-floor-name').text(pisoNombre);
        });

        // Guardar espacio
        $(document).on('submit', '#space-form', function (event) {
            event.preventDefault();

            const $form = $(this);
            const $button = $form.find(':submit');

            $button.prop('disabled', true);

            request({
                url: '/parqueo/espacios',
                method: 'POST',
                data: $form.serialize(),

                success: function (response) {
                    closeModal();
                    notify(response.message || 'Espacio registrado correctamente.', 'success');
                    window.location.reload();
                },

                error: function (xhr) {
                    const response = xhr.responseJSON;

                    if (response?.errors) {
                        const messages = Object.values(response.errors).flat();
                        notify(messages[0] || 'Revisa los datos ingresados.', 'error');
                    } else {
                        notify(response?.message || 'No se pudo registrar el espacio.', 'error');
                    }
                },

                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });
    });
})(jQuery);
