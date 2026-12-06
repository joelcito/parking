(function ($) {
    'use strict';

    $(function () {
        const { notify, request, openModal, closeModal } = window.Parqueo;

        let $form = $();

        const urls = {
            calcular: function (id) {
                return `/parqueo/cobros/${id}/calcular`;
            },
            confirmar: function (id) {
                return `/parqueo/cobros/${id}/confirmar`;
            }
        };

        let recepcionActual = null;
        let consultaActual = null;
        let calculoValido = false;

        function formatoMoneda(valor) {
            return 'Bs ' + Number(valor || 0).toLocaleString('es-BO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function formatoDuracion(minutos) {
            minutos = Number(minutos || 0);

            const horas = Math.floor(minutos / 60);
            const restantes = minutos % 60;

            if (horas > 0) {
                return `${horas} h ${restantes} min`;
            }

            return `${restantes} min`;
        }

        function mostrarErrores(xhr) {
            const response = xhr.responseJSON;

            if (response?.errors) {
                const mensajes = Object.values(response.errors).flat();
                notify(mensajes.join('\n'), 'error');
                return;
            }

            notify(
                response?.message || 'No se pudo completar la operación.',
                'error'
            );
        }

        function limpiarImportes() {
            $('#charge-duration').text('—');
            $('#charge-subtotal').text(formatoMoneda(0));
            $('#charge-discount-display').text(formatoMoneda(0));
            $('#charge-surcharge').text(formatoMoneda(0));
            $('#charge-total').text(formatoMoneda(0));
        }

        function consultarImporte() {
            if (!recepcionActual) return;

            if (consultaActual) {
                consultaActual.abort();
            }

            calculoValido = false;

            const ticketPerdido = $('#charge-ticket-lost').is(':checked');
            const descuento = Number($('#charge-discount').val() || 0);

            if (!Number.isFinite(descuento) || descuento < 0) {
                notify('El descuento ingresado no es válido.', 'warning');
                return;
            }

            const $boton = $form.find('[type="submit"]');
            $boton.prop('disabled', true);

            consultaActual = request({
                url: urls.calcular(recepcionActual),
                method: 'GET',
                data: {
                    ticket_perdido: ticketPerdido ? 1 : 0,
                    descuento: descuento
                }
            });

            consultaActual
                .done(function (response) {
                    if (!response.success) {
                        notify(response.message || 'No se pudo calcular el importe.', 'error');
                        return;
                    }

                    const datos = response.data;

                    $('#charge-duration').text(
                        formatoDuracion(datos.minutos_estancia)
                    );

                    $('#charge-subtotal').text(
                        formatoMoneda(datos.subtotal)
                    );

                    $('#charge-discount-display').text(
                        formatoMoneda(datos.descuento)
                    );

                    $('#charge-surcharge').text(
                        formatoMoneda(datos.multa)
                    );

                    $('#charge-total').text(
                        formatoMoneda(datos.monto_total)
                    );

                    calculoValido = true;
                })
                .fail(function (xhr, status) {
                    if (status === 'abort') return;

                    limpiarImportes();
                    mostrarErrores(xhr);
                })
                .always(function () {
                    consultaActual = null;
                    $boton.prop('disabled', false);
                });
        }

        // Abrir el modal de cobro.
        $(document).on('click', '[data-charge]', function () {
            console.log('BOTÓN COBRAR DETECTADO');
            recepcionActual = Number($(this).data('charge'));
            calculoValido = false;

            // Abrir primero el modal.
            openModal('charge');

            // Obtener el formulario después de abrir el modal.
            $form = $('#charge-form');

            if (!$form.length) {
                notify('No se encontró el formulario de cobro.', 'error');
                return;
            }

            // Limpiar los campos.
            $form[0].reset();

            // Recuperar los datos de la fila seleccionada.
            const $fila = $(this).closest('tr');

            $('#charge-recepcion-id').val(recepcionActual);

            $('#charge-plate').text(
                $fila.find('.plate').text().trim() || '—'
            );

            $('#charge-entry').text(
                $fila.children('td').eq(2).text().trim() || '—'
            );

            $('#charge-ticket').text(
                $fila.children('td').eq(3).text().trim() || '—'
            );

            limpiarImportes();

            // Consultar el importe inicial.
            consultarImporte();
        });

        // Actualizar el cálculo cuando cambia el ticket o descuento.
        $(document).on(
            'change input',
            '#charge-ticket-lost, #charge-discount',
            function () {
                consultarImporte();
            }
        );

        // Confirmar cobro, salida y factura.
        $(document).on('submit', '#charge-form', function (event) {
            $form = $(this);
            event.preventDefault();

            if (!recepcionActual) {
                notify('No se identificó la recepción que se desea cobrar.', 'error');
                return;
            }

            if (!calculoValido) {
                notify('Espera a que se calcule correctamente el importe.', 'warning');
                return;
            }

            const $boton = $form.find('[type="submit"]');

            $boton.prop('disabled', true);

            request({
                url: urls.confirmar(recepcionActual),
                method: 'POST',
                data: {
                    ticket_perdido: $('#charge-ticket-lost').is(':checked') ? 1 : 0,
                    descuento: Number($('#charge-discount').val() || 0),
                    metodo_pago: $('#payment').val(),
                    nit_cliente: $('#tax-id').val(),
                    razon_social_cliente: $('#client').val()
                }
            })
                .done(function (response) {
                    if (!response.success) {
                        notify(response.message || 'No se pudo confirmar el cobro.', 'error');
                        return;
                    }

                    notify(
                        response.message || 'Cobro registrado correctamente.',
                        'success'
                    );

                    closeModal('charge');

                    recepcionActual = null;
                    calculoValido = false;

                    setTimeout(function () {
                        window.location.reload();
                    }, 800);
                })
                .fail(mostrarErrores)
                .always(function () {
                    $boton.prop('disabled', false);
                });
        });
    });
})(jQuery);
