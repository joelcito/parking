(function ($) {
    'use strict';

    $(function () {
        const { notify, request, openModal, closeModal } = window.Parqueo;

        let $form = $();
        let recepcionActual = null;
        let consultaActual = null;
        let calculoValido = false;

        // Paginación
        let paginaActual = 1;
        let ultimaPagina = 1;
        let temporizadorBusqueda = null;

        const urls = {
            listado: '/parqueo/cobros',
            calcular: id => `/parqueo/cobros/${id}/calcular`,
            confirmar: id => `/parqueo/cobros/${id}/confirmar`,
            salidaSinCobro: id => `/parqueo/cobros/${id}/salida-sin-cobro`
        };

        // Evitar insertar directamente texto recibido del servidor en HTML.
        function escaparHtml(valor) {
            return $('<div>').text(valor ?? '').html();
        }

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

            return horas > 0
                ? `${horas} h ${restantes} min`
                : `${restantes} min`;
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

        // Construir las filas de la tabla.
        function mostrarRecepciones(recepciones) {
            const $tbody = $('#charges-tbody');

            if (!recepciones || recepciones.length === 0) {
                $tbody.html(`
                    <tr>
                        <td colspan="6" style="text-align:center; padding:24px;">
                            No hay vehículos pendientes de salida.
                        </td>
                    </tr>
                `);
                return;
            }

            let html = '';

            recepciones.forEach(function (recepcion) {
                const esCliente = recepcion.categoria_parqueo === 'cliente';

                const icono = recepcion.tipo === 'motocicleta'
                    ? '🏍️'
                    : '🚗';

                const accion = esCliente
                    ? `<button class="text-button" data-charge="${recepcion.id}">Cobrar</button>`
                    : `<button class="text-button" data-exit-no-charge="${recepcion.id}">Registrar salida</button>`;

                html += `
                    <tr>
                        <td>
                            <span class="vehicle-cell">
                                <span>${icono}</span>
                                <span class="plate">${escaparHtml(recepcion.placa)}</span>
                            </span>
                        </td>

                        <td>
                            ${escaparHtml(recepcion.piso)}
                            <span style="color:#b7bec8"> / </span>
                            ${escaparHtml(recepcion.espacio)}
                        </td>

                        <td>${escaparHtml(recepcion.fecha_hora_ingreso)}</td>

                        <td>TK-${escaparHtml(recepcion.numero_ticket)}</td>

                        <td>
                            <span class="badge">En parqueo</span>
                        </td>

                        <td>${accion}</td>
                    </tr>
                `;
            });

            $tbody.html(html);
        }

        // Actualizar contador y botones de paginación.
        function actualizarPaginacion(datos) {
            paginaActual = Number(datos.pagina_actual || 1);
            ultimaPagina = Number(datos.ultima_pagina || 1);

            $('#charge-record-count').text(
                `Mostrando ${datos.desde || 0} a ${datos.hasta || 0} de ${datos.total || 0} registros`
            );

            if (ultimaPagina <= 1) {
                $('#charge-pagination').empty();
                return;
            }

            let paginas = [];

            for (let i = 1; i <= ultimaPagina; i++) {
                if (
                    i === 1 ||
                    i === ultimaPagina ||
                    Math.abs(i - paginaActual) <= 1
                ) {
                    paginas.push(i);
                }
            }

            let html = `
                <button type="button"
                    class="pagination-button"
                    data-page="${paginaActual - 1}"
                    ${paginaActual <= 1 ? 'disabled' : ''}>
                    Anterior
                </button>
            `;

            let anterior = 0;

            paginas.forEach(function (pagina) {
                if (anterior && pagina - anterior > 1) {
                    html += `<span class="pagination-dots">...</span>`;
                }

                html += `
                    <button type="button"
                        class="pagination-button ${pagina === paginaActual ? 'active' : ''}"
                        data-page="${pagina}">
                        ${pagina}
                    </button>
                `;

                anterior = pagina;
            });

            html += `
                <button type="button"
                    class="pagination-button"
                    data-page="${paginaActual + 1}"
                    ${paginaActual >= ultimaPagina ? 'disabled' : ''}>
                    Siguiente
                </button>
            `;

            $('#charge-pagination').html(html);
        }

        // Consultar registros al servidor.
        function cargarRecepciones(pagina = 1) {
            request({
                url: urls.listado,
                method: 'GET',
                data: {
                    page: pagina,
                    search: $('#charge-search').val().trim(),
                    per_page: $('#charge-per-page').val() || 5
                }
            })
                .done(function (response) {
                    mostrarRecepciones(response.recepciones);
                    actualizarPaginacion(response.paginacion);
                })
                .fail(mostrarErrores);
        }

        // Búsqueda por placa.
        $('#charge-search').on('input', function () {
            clearTimeout(temporizadorBusqueda);

            temporizadorBusqueda = setTimeout(function () {
                cargarRecepciones(1);
            }, 350);
        });

        // Cambiar cantidad de registros.
        $('#charge-per-page').on('change', function () {
            cargarRecepciones(1);
        });

        // Cambiar de página.
        $(document).on('click', '#charge-pagination [data-page]', function () {
            const pagina = Number($(this).data('page'));

            if (
                !pagina ||
                pagina < 1 ||
                pagina > ultimaPagina ||
                pagina === paginaActual
            ) {
                return;
            }

            cargarRecepciones(pagina);
        });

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

                    datosFacturacion(datos.facturacion);

                    $('#charge-duration').text(
                        formatoDuracion(datos.minutos_estancia)
                    );

                    $('#charge-subtotal').text(formatoMoneda(datos.subtotal));
                    $('#charge-discount-display').text(formatoMoneda(datos.descuento));
                    $('#charge-surcharge').text(formatoMoneda(datos.multa));
                    $('#charge-total').text(formatoMoneda(datos.monto_total));

                    calculoValido = true;
                })
                .fail(function (xhr, status) {
                    if (status === 'abort') return;

                    datosFacturacion(xhr.responseJSON?.data?.facturacion);
                    limpiarImportes();
                    mostrarErrores(xhr);
                })
                .always(function () {
                    consultaActual = null;
                    $boton.prop('disabled', false);
                });
        }

        function datosFacturacion(facturacion) {
            const $estado = $('#datos-coneccion').empty();

            if (!facturacion) {
                return;
            }

            if (facturacion.cuis === null) {
                $estado.append($('<span>').addClass('badge red').text('No existe un CUIS vigente para este usuario.'));
                return;
            }

            const { verificacionSiat, cuis, cufd } = facturacion;
            const respuesta = verificacionSiat?.resultado?.RespuestaComunicacion;
            const mensajes = respuesta?.mensajesList;
            const descripcion = (Array.isArray(mensajes) ? mensajes[0] : mensajes)?.descripcion;
            const conectado = verificacionSiat?.estado === 'success' && respuesta?.transaccion === true;

            if (!conectado) {
                const detalle = descripcion || verificacionSiat?.msg;
                const mensaje = detalle ? 'Sin conexión con SIAT | ' + detalle : 'Sin conexión con SIAT';
                $estado.append($('<span>').addClass('badge red').css('white-space', 'normal').text(mensaje));
                return;
            }

            const cufdVigente = cufd?.estado === true;
            const vigencia = cufd?.cufd?.fecha_vigencia;
            const estadoCufd = cufdVigente ? 'CUFD vigente' : 'Sin CUFD vigente';

            $estado.append(
                $('<span>').addClass('badge').text(descripcion || 'Comunicación exitosa con SIAT'),
                document.createTextNode(' '),
                $('<span>').addClass('badge').text('CUIS: ' + cuis),
                document.createTextNode(' '),
                $('<span>').addClass(cufdVigente ? 'badge' : 'badge red')
                    .text(cufdVigente && vigencia ? estadoCufd + ' hasta ' + vigencia : estadoCufd)
            );
        }

        // Abrir modal de cobro.
        $(document).on('click', '[data-charge]', function () {
            recepcionActual = Number($(this).data('charge'));
            calculoValido = false;

            openModal('charge');

            $form = $('#charge-form');

            if (!$form.length) {
                notify('No se encontró el formulario de cobro.', 'error');
                return;
            }

            $form[0].reset();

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
            consultarImporte();

        });

        // Actualizar cálculo al modificar ticket o descuento.
        $(document).on(
            'change input',
            '#charge-ticket-lost, #charge-discount',
            consultarImporte
        );

        // Confirmar cobro.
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
                        cargarRecepciones(paginaActual);
                    }, 800);
                })
                .fail(mostrarErrores)
                .always(function () {
                    $boton.prop('disabled', false);
                });
        });

        // Registrar salida sin cobro.
        $(document).on('click', '[data-exit-no-charge]', function () {
            const recepcionId = Number($(this).data('exit-no-charge'));

            if (!recepcionId) {
                notify('No se identificó la recepción.', 'error');
                return;
            }

            Swal.fire({
                title: '¿Registrar salida?',
                text: 'Se registrará la salida sin generar cobro ni factura.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, registrar salida',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            }).then(function (result) {
                if (!result.isConfirmed) return;

                const $boton = $(`[data-exit-no-charge="${recepcionId}"]`);
                $boton.prop('disabled', true);

                request({
                    url: urls.salidaSinCobro(recepcionId),
                    method: 'PATCH'
                })
                    .done(function (response) {
                        if (!response.success) {
                            notify(
                                response.message || 'No se pudo registrar la salida.',
                                'error'
                            );
                            return;
                        }

                        notify(
                            response.message || 'Salida registrada correctamente.',
                            'success'
                        );

                        setTimeout(function () {
                            cargarRecepciones(paginaActual);
                        }, 800);
                    })
                    .fail(mostrarErrores)
                    .always(function () {
                        $boton.prop('disabled', false);
                    });
            });
        });

        // Carga inicial.
        cargarRecepciones(1);
    });
})(jQuery);
