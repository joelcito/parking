(function ($) {
    'use strict';

    $(function () {
        const { notify, openModal, closeModal, request } = window.Parqueo;

        // Registrar piso
        $(document).on('click', '[data-action="new-floor"]', function () {
            const $content = openModal('new-floor');

            if (!$content) {
                notify('No se pudo abrir el formulario.', 'error');
                return;
            }

            $content.find('#floor-form')[0]?.reset();
        });

        // Editar piso
        $(document).on('click', '[data-action="edit-floor"]', function () {
            const $button = $(this);
            const $content = openModal('edit-floor');

            if (!$content) {
                notify('No se pudo abrir el formulario.', 'error');
                return;
            }

            $content.find('[name="piso_id"]').val($button.data('piso-id'));
            $content.find('[name="nombre"]').val($button.data('piso-nombre'));
            $content.find('[name="capacidad"]').val($button.data('piso-capacidad'));
            $content.find('[name="estado"]').val(String($button.data('piso-estado')));
        });

        // Guardar nuevo piso
        $(document).on('submit', '#floor-form', function (event) {
            event.preventDefault();

            const $form = $(this);
            const $button = $form.find(':submit');

            $button.prop('disabled', true);

            request({
                url: '/parqueo/pisos',
                method: 'POST',
                data: $form.serialize(),

                success: function (response) {
                    closeModal();
                    notify(response.message || 'Piso registrado correctamente.', 'success');
                    window.location.reload();
                },

                error: function (xhr) {
                    mostrarError(xhr, 'No se pudo registrar el piso.');
                },

                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });

        // Actualizar piso
        $(document).on('submit', '#edit-floor-form', function (event) {
            event.preventDefault();

            const $form = $(this);
            const $button = $form.find(':submit');
            const pisoId = $form.find('[name="piso_id"]').val();

            $button.prop('disabled', true);

            request({
                url: `/parqueo/pisos/${pisoId}`,
                method: 'PUT',
                data: $form.serialize(),

                success: function (response) {
                    closeModal();
                    notify(response.message || 'Piso actualizado correctamente.', 'success');
                    window.location.reload();
                },

                error: function (xhr) {
                    mostrarError(xhr, 'No se pudo actualizar el piso.');
                },

                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });

        function mostrarError(xhr, mensaje) {
            const response = xhr.responseJSON;

            if (response?.errors) {
                const messages = Object.values(response.errors).flat();
                notify(messages[0] || 'Revisa los datos ingresados.', 'error');
            } else {
                notify(response?.message || mensaje, 'error');
            }
        }
    });
})(jQuery);