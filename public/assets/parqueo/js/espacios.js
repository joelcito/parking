// ==========================================
// FUNCIÓN GLOBAL - MOSTRAR/OCULTAR CAMPOS
// ==========================================
window.actualizarCamposReserva = function ($form) {
    $form = $form && $form.length
        ? $form
        : $('#edit-space-form');

    const $select = $form.find('#edit-space-status');
    const $fields = $form.find('#reservation-fields');
    const $owner = $form.find('#reservation-owner');

    if (!$select.length || !$fields.length) {
        console.warn('No se encontraron los campos de reserva');
        return;
    }

    const esReservado = $select.val() === 'reservado';

    $fields.css('display', esReservado ? 'block' : 'none');
    $owner.prop('required', esReservado);

    console.log(
        '[Reserva] Estado:', $select.val(),
        '| Campos visibles:', esReservado
    );
};

// ==========================================
// RESTO DEL CÓDIGO
// ==========================================
(function ($) {
    'use strict';

    console.log('[espacios.js] CARGADO');

    $(function () {

        const { notify, openModal, closeModal, request } = window.Parqueo;
        const $modal = $('#modal');

        // ==========================================
        // CUANDO EL MODAL SE ABRE COMPLETAMENTE
        // ==========================================
        $modal.off('shown.bs.modal.espacios');

        $modal.on('shown.bs.modal.espacios', function () {

            const $form = $modal.find('#edit-space-form');

            if ($form.length) {
                console.log('[modal abierto] Formulario encontrado');
                window.actualizarCamposReserva($form);
            }
        });

        // ==========================================
        // EVENTO CHANGE DEL SELECTOR DE ESTADO
        // ==========================================
        $(document).off('change.espacios', '#edit-space-status');

        $(document).on('change.espacios', '#edit-space-status', function () {

            const $form = $(this).closest('#edit-space-form');

            console.log('[change estado]', $(this).val());

            window.actualizarCamposReserva($form);
        });

        // ==========================================
        // GUARDAR CAMBIOS DEL ESTADO DEL ESPACIO
        // ==========================================
        $(document).off('submit.espacios', '#edit-space-form');

        $(document).on('submit.espacios', '#edit-space-form', function (event) {

            event.preventDefault();

            const $form = $(this);
            const $button = $form.find(':submit');

            const espacioId = $form.find('[name="espacio_id"]').val();
            const estado = $form.find('[name="estado"]').val();

            const propietarioNombre = (
                $form.find('[name="propietario_nombre"]').val() || ''
            ).trim();

            const placaReservada = (
                $form.find('[name="placa_reservada"]').val() || ''
            ).trim();

            console.log('[submit espacio]', {
                espacioId,
                estado,
                propietarioNombre,
                placaReservada
            });

            // Validar propietario cuando el espacio es reservado
            if (estado === 'reservado' && !propietarioNombre) {
                notify(
                    'Por favor ingresa el nombre del propietario.',
                    'error'
                );
                return;
            }

            const datos = {
                _token: $form.find('[name="_token"]').val(),
                _method: 'PATCH',
                estado: estado,
                propietario_nombre: propietarioNombre,
                placa_reservada: placaReservada
            };

            $button.prop('disabled', true);

            request({
                url: `/parqueo/espacios/${espacioId}/estado`,
                method: 'POST',
                data: datos,

                success: function (response) {

                    closeModal();

                    notify(
                        response.message ||
                        'Estado actualizado correctamente.',
                        'success'
                    );

                    window.location.reload();
                },

                error: function (xhr) {

                    console.error(
                        '[error actualizar espacio]',
                        xhr.responseJSON
                    );

                    const response = xhr.responseJSON;

                    if (response?.errors) {

                        const messages = Object.values(response.errors).flat();

                        notify(
                            messages[0] || 'Revisa los datos ingresados.',
                            'error'
                        );

                    } else {

                        notify(
                            response?.message ||
                            'No se pudo actualizar el estado.',
                            'error'
                        );
                    }
                },

                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });

        // ==========================================
        // ABRIR FORMULARIO PARA MODIFICAR UN ESPACIO
        // ==========================================
        $(document).off('click.espacios', '[data-action="edit-space"]');

        $(document).on('click.espacios', '[data-action="edit-space"]', function () {

            const espacioId = $(this).data('espacio-id');
            const codigo = $(this).data('espacio-codigo');
            const estado = $(this).data('espacio-estado');
            const tipo = $(this).data('espacio-tipo');
            const piso = $(this).data('piso-nombre');

            console.log('[edit-space click]', {
                espacioId,
                codigo,
                estado,
                tipo,
                piso
            });

            const $content = openModal('edit-space');

            if (!$content) {
                notify('No se pudo abrir el formulario.', 'error');
                return;
            }

            const $form = $content.find('#edit-space-form');
            const $select = $form.find('select[name="estado"]');

            if (!$form.length || !$select.length) {
                notify('No se encontró el formulario de edición.', 'error');
                return;
            }

            // Asignar valores iniciales
            $form.find('[name="espacio_id"]').val(espacioId);

            // Preparar opciones de estado
            $select.find('option[value="ocupado"]').remove();

            if (estado === 'ocupado') {
                $select.append(
                    '<option value="ocupado" disabled>Ocupado</option>'
                );
            }

            $select.val(estado);

            // Mostrar datos generales
            $form.find('#edit-space-code').text(codigo);
            $form.find('#edit-space-floor').text(piso);

            $form.find('#edit-space-type').text(
                tipo === 'motocicleta' ? 'Motocicleta' : 'Automóvil'
            );

            // Consultar información del espacio
            request({
                url: `/parqueo/espacios/${espacioId}`,
                method: 'GET',

                success: function (response) {

                    const espacio = response.espacio;

                    console.log('[GET espacio success]', espacio);

                    $form.find('[name="propietario_nombre"]')
                        .val(espacio.propietario_nombre || '');

                    $form.find('[name="placa_reservada"]')
                        .val(espacio.placa_reservada || '');

                    window.actualizarCamposReserva($form);
                },

                error: function (xhr) {

                    console.error('[GET espacio error]', xhr);

                    notify(
                        'No se pudieron recuperar los datos del espacio.',
                        'error'
                    );
                }
            });

            // Actualizar visibilidad inicial
            window.actualizarCamposReserva($form);
        });

        // ==========================================
        // ABRIR FORMULARIO PARA REGISTRAR ESPACIOS
        // ==========================================
        $(document).off('click.espacios', '[data-action="new-space"]');

        $(document).on('click.espacios', '[data-action="new-space"]', function () {

            const pisoId = $(this).data('piso-id');
            const pisoNombre = $(this).data('piso-nombre');

            const $content = openModal('new-space');

            if (!$content) {
                notify('No se pudo abrir el formulario.', 'error');
                return;
            }

            const $form = $content.find('#space-form');

            $form[0]?.reset();

            $form.find('[name="piso_id"]').val(pisoId);
            $form.find('#space-floor-name').text(pisoNombre);
        });

        // ==========================================
        // GUARDAR ESPACIO NUEVO
        // ==========================================
        $(document).off('submit.espacios', '#space-form');

        $(document).on('submit.espacios', '#space-form', function (event) {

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

                    notify(
                        response.message ||
                        'Espacio registrado correctamente.',
                        'success'
                    );

                    window.location.reload();
                },

                error: function (xhr) {

                    const response = xhr.responseJSON;

                    if (response?.errors) {

                        const messages = Object.values(response.errors).flat();

                        notify(
                            messages[0] || 'Revisa los datos ingresados.',
                            'error'
                        );

                    } else {

                        notify(
                            response?.message ||
                            'No se pudo registrar el espacio.',
                            'error'
                        );
                    }
                },

                complete: function () {
                    $button.prop('disabled', false);
                }
            });
        });

    });

})(jQuery);
