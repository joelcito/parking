(function ($) {
    'use strict';

    $(function () {
        const { notify, request } = window.Parqueo;

        const $form = $('#config-form');

        if (!$form.length) return;

        const urlDatos   = $form.data('url-datos');
        const urlGuardar = $form.data('url-guardar');

        const simbolos = {
            BOB: 'Bs',
            USD: '$',
            EUR: '€'
        };

        // Actualizar símbolo según la moneda
        $('#moneda').on('change', function () {
            $('#simbolo-moneda').val(
                simbolos[$(this).val()] || 'Bs'
            );
        });

        // Cargar configuración existente
        function cargarConfiguracion() {
            request({
                url: urlDatos,
                method: 'GET'
            })
            .done(function (response) {
                const config = response.configuracion;

                if (!config) return;

                $form.find('[name="nombre_comercial"]').val(config.nombre_comercial);
                $form.find('[name="nit"]').val(config.nit);
                $form.find('[name="direccion"]').val(config.direccion);
                $form.find('[name="moneda"]').val(config.moneda);
                $form.find('[name="simbolo_moneda"]').val(config.simbolo_moneda);
                $form.find('[name="hora_apertura"]').val(config.hora_apertura?.substring(0, 5) || '');
                $form.find('[name="hora_cierre"]').val(config.hora_cierre?.substring(0, 5) || '');
                $form.find('[name="estado"]').val(String(Number(config.estado)));
                $form.find('[name="razon_social"]').val(config.razon_social);
                $form.find('[name="codigo_sistema"]').val(config.codigo_sistema);
                $form.find('[name="codigo_cafc"]').val(config.codigo_cafc);
                $form.find('[name="api_token"]').val(config.api_token);
                $('#modalidad').val(config.modalidad ? 'ONLINE' : 'OFFLINE');
            })
            .fail(function () {
                notify('No se pudo cargar la configuración del parqueo.', 'error');
            });
        }

        // Guardar configuración
        $form.on('submit', function (event) {
            event.preventDefault();

            request({
                url: urlGuardar,
                method: 'PUT',
                data: $form.serialize()
            })
            .done(function (response) {
                notify(response.message || 'Configuración guardada correctamente.', 'success');
                cargarConfiguracion();
            })
            .fail(function (xhr) {
                mostrarErrores(xhr);
            });
        });

        function mostrarErrores(xhr) {
            const response = xhr.responseJSON;

            if (response?.errors) {
                const mensajes = Object.values(response.errors).flat();
                notify(mensajes.join('\n'), 'error');
                return;
            }

            notify(
                response?.message || 'No se pudo guardar la configuración.',
                'error'
            );
        }

        cargarConfiguracion();
    });
})(jQuery);
