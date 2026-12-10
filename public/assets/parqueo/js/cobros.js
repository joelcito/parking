(function ($) {
    'use strict';

    $(function () {
        const { notify, request, openModal, closeModal } = window.Parqueo;

        let $form = $();
        let recepcionActual = null;
        let consultaActual = null;
        let calculoValido = false;
        let consultaNit = null;
        let nitVerificado = null;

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
            $('#charge-iva-line').prop('hidden', true);
            $('#charge-iva').text(formatoMoneda(0));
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
                    descuento: descuento,
                    tipo_facturacion: $('#charge-emission').val() || 'online'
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
                    $('#charge-iva-line').prop('hidden', !Number(datos.iva));
                    $('#charge-iva').text(formatoMoneda(datos.iva));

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

        function cargarCatalogo(selector, registros, predeterminado) {
            const $select = $(selector);
            const anterior = $select.val();
            $select.empty().append($('<option>').val('').text('Seleccione una opción'));
            (registros || []).forEach(function (registro) {
                $select.append($('<option>').val(registro.tipo_clasificador).text(registro.descripcion));
            });
            const existe = valor => $select.find('option').toArray().some(opcion => opcion.value === String(valor));
            $select.val(anterior && existe(anterior) ? anterior : (existe(predeterminado) ? String(predeterminado) : ''));
            $select.trigger('change.select2');
        }

        function reiniciarVerificacionNit() {
            if (consultaNit) {
                consultaNit.abort();
                consultaNit = null;
            }
            nitVerificado = null;
            $('#charge-nit-status').empty().removeClass('charge-nit-alert success warning error loading');
            $('#charge-exception').prop('checked', false).prop('disabled', true);
            $('#charge-exception-section').prop('hidden', true);
            $('#charge-verify-nit').prop('disabled', false);
        }

        function actualizarDocumento() {
            reiniciarVerificacionNit();
            const tipo = $('#charge-document-type').val();
            $('#charge-verify-nit').prop('hidden', tipo !== '5' || $('#charge-emission').val() !== 'online');
            $('#charge-complement-section').prop('hidden', tipo !== '1');
            $('#charge-complement').prop('disabled', tipo !== '1');
            if (tipo !== '1') {
                $('#charge-complement').val('');
            }
        }

        $(document).on('change', '#charge-document-type', actualizarDocumento);
        $(document).on('input', '#tax-id', reiniciarVerificacionNit);
        $(document).on('change', '#charge-emission', function () {
            const offline = $(this).val() === 'offline';
            $('#charge-offline-section').prop('hidden', !offline).prop('disabled', !offline);
            $('#charge-use-cafc').trigger('change');
            actualizarDocumento();
            consultarImporte();
        });
        $(document).on('change', '#payment', function () {
            const tarjeta = $(this).find('option:selected').text().toLocaleUpperCase().includes('TARJETA');
            $('#charge-card-section').prop('hidden', !tarjeta);
            $('#charge-card-number').prop('disabled', !tarjeta).prop('required', tarjeta);
        });
        $(document).on('change', '#charge-use-cafc', function () {
            const usaCafc = $(this).val() === 'Si';
            $('#charge-cafc-section').prop('hidden', !usaCafc);
            $('#charge-cafc-number').prop('disabled', !usaCafc).prop('required', usaCafc);
        });
        $(document).on('click', '#charge-verify-nit', function () {
            const nit = $('#tax-id').val().trim();
            reiniciarVerificacionNit();
            if (!/^\d+$/.test(nit)) {
                $('#charge-nit-status').addClass('charge-nit-alert warning').text('Ingrese un NIT numérico.');
                return;
            }
            const $boton = $(this).prop('disabled', true);
            $('#charge-nit-status').addClass('charge-nit-alert loading').text('Verificando NIT con SIAT…');
            consultaNit = request({
                url: $form.data('verify-nit-url'),
                method: 'POST',
                data: { nit }
            }).done(function (respuesta) {
                nitVerificado = respuesta.valido ? nit : null;
                $('#charge-nit-status').removeClass('loading').addClass(
                    respuesta.valido ? 'success' : (respuesta.permite_excepcion ? 'warning' : 'error')
                ).text(respuesta.message);
                $('#charge-exception-section').prop('hidden', !respuesta.permite_excepcion);
                $('#charge-exception').prop('disabled', !respuesta.permite_excepcion)
                    .prop('checked', respuesta.permite_excepcion === true);
            }).fail(function (xhr, estado) {
                if (estado !== 'abort') {
                    $('#charge-nit-status').removeClass('loading').addClass('error')
                        .text(xhr.responseJSON?.message || 'No se pudo verificar el NIT.');
                }
            }).always(function () {
                consultaNit = null;
                $boton.prop('disabled', false);
            });
        });
        $(document).on('blur', '#tax-id', function () {
            if ($('#charge-document-type').val() === '5' && $(this).val().trim()) {
                $('#charge-verify-nit').trigger('click');
            }
        });

        function datosFacturacion(facturacion) {
            const $estado = $('#datos-coneccion').empty();

            if (!facturacion) {
                return;
            }

            cargarCatalogo('#charge-document-type', facturacion.tipoDocumento, 5);
            cargarCatalogo('#payment', facturacion.tipoMetodoPago, 1);
            $('#payment').trigger('change');
            cargarCatalogo('#charge-currency', facturacion.tipoMonedas, 1);
            $('#charge-verify-nit').prop('hidden', $('#charge-document-type').val() !== '5' || $('#charge-emission').val() !== 'online');
            const $cufd = $('#charge-offline-cufd');
            const seleccionado = $cufd.val();
            $cufd.empty().append($('<option>').val('').text('Seleccione un CUFD'));
            (facturacion.cufdsOffline || []).forEach(function (cufd) {
                $cufd.append($('<option>').val(cufd.id).text(`${cufd.codigo_control} | Hasta ${cufd.fecha_vigencia}`));
            });
            $cufd.val(seleccionado);
            $('#charge-currency option').each(function () {
                $(this).prop('disabled', this.value !== '1' && this.value !== '');
            });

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
            reiniciarVerificacionNit();
            actualizarDocumento();
            $('#charge-offline-section').prop('hidden', true).prop('disabled', true);
            $('#payment').trigger('change');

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

            if ($('#charge-emission').val() === 'online' && $('#charge-document-type').val() === '5' &&
                nitVerificado !== $('#tax-id').val().trim() && !$('#charge-exception').is(':checked')) {
                notify('Verifique el NIT antes de confirmar el cobro.', 'warning');
                return;
            }

            const $boton = $form.find('[type="submit"]');
            $boton.prop('disabled', true);

            const ventanaFactura = window.open('about:blank', '_blank', 'width=500,height=800,scrollbars=yes,resizable=yes');
            let cobroConfirmado = false;
            if (ventanaFactura) {
                ventanaFactura.opener = null;
                ventanaFactura.document.title = 'Preparando factura';
                ventanaFactura.document.body.textContent = 'Emitiendo la factura. Esta ventana se actualizará al confirmar el cobro…';
            }

            request({
                url: urls.confirmar(recepcionActual),
                method: 'POST',
                data: {
                    ticket_perdido: $('#charge-ticket-lost').is(':checked') ? 1 : 0,
                    descuento: Number($('#charge-discount').val() || 0),
                    metodo_pago: $('#payment').val(),
                    nit_cliente: $('#tax-id').val(),
                    razon_social_cliente: $('#client').val(),
                    tipo_documento: $('#charge-document-type').val(),
                    tipo_moneda: $('#charge-currency').val(),
                    complemento: $('#charge-complement').val(),
                    excepcion: $('#charge-exception').is(':checked') ? 1 : 0,
                    tipo_facturacion: $('#charge-emission').val(),
                    fecha_emision_offLine: $('#charge-offline-date').val(),
                    hora_emision_offLine: $('#charge-offline-time').val(),
                    cufd_offLine: $('#charge-offline-cufd').val(),
                    uso_cafc: $('#charge-emission').val() === 'offline' ? $('#charge-use-cafc').val() : 'No',
                    numero_factura_cafc: $('#charge-cafc-number').is(':enabled') ? $('#charge-cafc-number').val() : '',
                    numero_tarjeta: $('#charge-card-number').is(':enabled') ? $('#charge-card-number').val() : ''
                }
            })
                .done(function (response) {
                    if (!response.success) {
                        notify(response.message || 'No se pudo confirmar el cobro.', 'error');
                        return;
                    }

                    cobroConfirmado = true;
                    const impresion = response.data?.impresion_rollo;
                    if (impresion && ventanaFactura && !ventanaFactura.closed) {
                        ventanaFactura.location.replace(impresion);
                    } else if (impresion) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Factura emitida',
                            text: 'Abre la factura en rollo para imprimirla.',
                            confirmButtonText: 'Abrir factura',
                            showCancelButton: true,
                            cancelButtonText: 'Cerrar'
                        }).then(function (resultado) {
                            if (resultado.isConfirmed) {
                                window.open(impresion, '_blank', 'noopener');
                            }
                        });
                    }
                    if (!impresion || (ventanaFactura && !ventanaFactura.closed)) {
                        notify(response.message || 'Cobro registrado correctamente.', 'success');
                    }
                    if (!impresion && ventanaFactura && !ventanaFactura.closed) {
                        ventanaFactura.close();
                    }

                    closeModal('charge');
                    recepcionActual = null;
                    calculoValido = false;

                    setTimeout(function () {
                        cargarRecepciones(paginaActual);
                    }, 800);
                })
                .fail(mostrarErrores)
                .always(function () {
                    if (!cobroConfirmado && ventanaFactura && !ventanaFactura.closed) {
                        ventanaFactura.close();
                    }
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
