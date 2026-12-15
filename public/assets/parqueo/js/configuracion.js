(function ($) {
    'use strict';

    $(function () {
        const { notify, request } = window.Parqueo;

        const $form = $('#config-form');

        if (!$form.length) return;

        const urlDatos   = $form.data('url-datos');
        const urlGuardar = $form.data('url-guardar');
        let serviciosSiat = [];

        function cargarOpciones(selector, registros, codigo, descripcion, seleccionado, mensaje) {
            const $select = $(selector).empty().append($('<option>').val('').text(mensaje));
            registros.forEach(function (registro) {
                $select.append($('<option>').val(registro[codigo]).text(`${registro[codigo]} — ${registro[descripcion] || ''}`));
            });
            $select.val(seleccionado == null ? '' : String(seleccionado)).trigger('change.select2');
        }

        function cargarServicios(seleccionado = '') {
            const actividad = $('#actividad_economica_siat').val();
            const servicios = serviciosSiat.filter(servicio => String(servicio.codigo_actividad) === actividad);
            cargarOpciones('#producto_siat', servicios, 'codigo_producto', 'descripcion_producto', seleccionado,
                actividad ? (servicios.length ? 'Seleccione un servicio' : 'No hay servicios sincronizados') : 'Seleccione primero una actividad');
        }

        $('#actividad_economica_siat').on('change', function () {
            cargarServicios();
        });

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
                const catalogos = response.catalogos || {};
                serviciosSiat = catalogos.servicios || [];
                cargarOpciones('#actividad_economica_siat', catalogos.actividades || [], 'codigo_caeb', 'descripcion', config?.actividad_economica_siat,
                    catalogos.actividades?.length ? 'Seleccione una actividad' : 'Sincronice las actividades SIAT');
                cargarServicios(config?.producto_siat);
                cargarOpciones('#unidad_medida_siat', catalogos.unidades || [], 'codigo_clasificador', 'descripcion', config?.unidad_medida_siat ?? 58,
                    catalogos.unidades?.length ? 'Seleccione una unidad' : 'Sincronice las unidades SIAT');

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
                $('#modalidad').val(Number(config.modalidad) ? 'ONLINE' : 'OFFLINE').trigger('change');
            })
            .fail(function () {
                notify('No se pudo cargar la configuración del parqueo.', 'error');
            });
        }

        // Guardar configuración
        $form.on('submit', function (event) {
            event.preventDefault();
            $form.find(':submit').prop('disabled', true);

            request({
                url: urlGuardar,
                method: 'PUT',
                data: $form.serialize()
            })
            .done(function (response) {
                notify(response.message, 'success');
                cargarConfiguracion();
            })
            .fail(function (xhr) {
                mostrarErrores(xhr);
            }).always(function () {
                $form.find(':submit').prop('disabled', false);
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
