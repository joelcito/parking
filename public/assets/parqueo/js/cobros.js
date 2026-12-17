(function ($) {
    'use strict';
    $(function () {
        const { notify, request, openModal, closeModal } = window.Parqueo;
        let $form = $();
        let recepcionActual = null;
        let consultaActual = null;
        let calculoValido = false;

        let modoFormulario = 'cobro';
let facturaPendienteActual = null;

        let consultaNit = null;
        let nitVerificado = null;
        const urls = {
            listado: '/parqueo/cobros',
            calcular: id => `/parqueo/cobros/${id}/calcular`,
            confirmar: id => `/parqueo/cobros/${id}/confirmar`,
            salidaSinCobro: id => `/parqueo/cobros/${id}/salida-sin-cobro`,
            salidaTolerancia: id => `/parqueo/cobros/${id}/salir-sin-cobro-tolerancia`,
            prepararEmision: id => `/parqueo/facturas/${id}/preparar-emision`,
            emitirFactura: id => `/parqueo/facturas/${id}/emitir`
        };

        function escaparHtml(valor) {
            return $('<div>').text(valor ?? '').html();
        }

        function formatoMoneda(valor) {
            return 'Bs ' + Number(valor || 0).toLocaleString('es-BO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function mostrarImportes(datos) {
            const total = Number(datos.monto_total);
            const perdido = Boolean(datos.ticket_perdido) || Number(datos.multa) > 0;
            $('#charge-concept').text(perdido ? 'Multa por ticket extraviado' : 'Tarifa de estacionamiento');
            $('#charge-subtotal, #charge-total').text(formatoMoneda(total));
            const ivaIncluido = datos.iva_incluido ?? datos.iva;
            const tieneDesglose = datos.precio_neto != null && ivaIncluido != null;
            $('#charge-net').text(formatoMoneda(datos.precio_neto)).closest('.receipt-line').toggle(tieneDesglose);
            $('#charge-iva-line').prop('hidden', !tieneDesglose).toggle(tieneDesglose);
            $('#charge-iva').text(formatoMoneda(ivaIncluido));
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


function imprimirComprobanteSalida(datos) {
    if (!datos) {
        notify(
            'La operación se registró, pero el servidor no devolvió los datos del comprobante de salida.',
            'warning'
        );
        return;
    }

    if (!window.Impresora) {
        notify('No se cargó el módulo de impresión.', 'warning');
        return;
    }

    window.Impresora.imprimirSalida(datos)
        .then(function () {
            notify('Comprobante de salida enviado a la impresora.', 'success');
        })
        .catch(function (error) {
            console.error('Error al imprimir comprobante de salida:', error);

            notify(
                'La salida se registró, pero no se pudo imprimir: ' +
                (error.message || 'Error de impresión.'),
                'warning'
            );
        });
}



function fechaOrdenable(fecha) {
    const [dia, mes, resto] = fecha.split('/');
    const [anio, hora] = resto.split(' ');

    return `${anio}-${mes}-${dia} ${hora}`;
}

function mostrarRecepciones(recepciones) {
    const $tbody = $('#charges-tbody');

    if (!recepciones || recepciones.length === 0) {
        $tbody.html(`
            <tr>
                <td colspan="6" style="text-align:center; padding:24px;">
                    No hay recepciones registradas.
                </td>
            </tr>
        `);
        return;
    }

    let html = '';

    recepciones.forEach(function (recepcion) {
        const esCliente = recepcion.categoria_parqueo === 'cliente';
        const estaActivo = recepcion.estado === 'activo';
        const factura = recepcion.factura;

        const icono = recepcion.tipo === 'motocicleta'
        ? '<i class="fas fa-motorcycle icon-motocicleta"></i>'
        : '<i class="fas fa-car icon-vehiculo"></i>';

        let estadoTexto = '';
        let accion = '';
        let b = '';

        const urlCarta = window.urlFacturaCarta;
        const urlRollo = window.urlFacturaRollo;

        if (estaActivo) {
            estadoTexto = 'En parqueo';

            accion = esCliente
                ? `
                    <button type="button" class="text-button btn-charge"
                            data-charge="${recepcion.id}"
                            data-tipo="${recepcion.tipo || ''}">
                        <i class="fas fa-wallet"></i>
                        <span>Cobrar</span>
                    </button>
                `
                : `
                    <button type="button" class="text-button btn-exit"
                            data-exit-no-charge="${recepcion.id}">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Registrar salida</span>
                    </button>
                `;
        } else if (
            factura &&
            factura.estado === 'pagada' &&
            factura.estado_facturacion === 'pendiente'
        ) {
            estadoTexto = 'Pagado · Pendiente de factura';

            accion = `
                <button type="button" class="text-button btn-emit-invoice"
                        data-emit-invoice="${factura.id}">
                    <i class="fas fa-file-invoice"></i>
                    <span>Emitir factura</span>
                </button>
            `;
        } else if (factura && factura.estado === 'pagada') {
            estadoTexto = 'Pagado · Facturado';
            accion = `<span class="badge">Facturado</span>`;

            b = `
                <a class="button invoice-action"
                    href="${urlCarta.replace('__ID__', factura.id)}"
                    target="_blank"
                    rel="noopener"
                    title="Imprimir en formato carta"
                    aria-label="Imprimir en formato carta">
                    <i class="fas fa-file-alt" aria-hidden="true"></i>
                </a>

                <a class="button invoice-action"
                    href="${urlRollo.replace('__ID__', factura.id)}"
                    target="_blank"
                    rel="noopener"
                    title="Imprimir en formato rollo"
                    aria-label="Imprimir en formato rollo">
                    <i class="fas fa-receipt" aria-hidden="true"></i>
                </a>
            `;

            accion += " " + b;
        } else if (factura && factura.estado === 'anulada') {
            estadoTexto = 'Finalizado · Factura anulada';
            accion = '—';
        } else {
            estadoTexto = 'Finalizado';
            accion = '—';
        }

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
                <td data-order="${fechaOrdenable(recepcion.fecha_hora_ingreso)}">
                    ${escaparHtml(recepcion.fecha_hora_ingreso)}
                </td>
                <td>TK-${escaparHtml(recepcion.numero_ticket)}</td>
                <td>
                    <span class="badge">${escaparHtml(estadoTexto)}</span>
                </td>
                <td>${accion}</td>
            </tr>
        `;
    });

    $tbody.html(html);
}



        function cargarRecepciones() {
    const $tabla = $('#charges-table');
    const tabla = $tabla[0];

    request({
        url: urls.listado,
        method: 'GET',
        data: { all: 1 }
    })
    .done(function (response) {

        if ($.fn.dataTable.isDataTable(tabla)) {
            $tabla.DataTable().destroy();
        }

        mostrarRecepciones(response.recepciones || []);

        window.Parqueo.initWidgets($tabla.closest('.table-wrap'));
        $tabla.DataTable().order([[2, 'desc']]).draw();

    })
    .fail(mostrarErrores);
}
        function limpiarImportes() {
            $('#charge-duration').text('—');
            $('#charge-subtotal').text(formatoMoneda(0));
            $('#charge-total').text(formatoMoneda(0));
            $('#charge-iva-line').prop('hidden', true);
            $('#charge-net').text(formatoMoneda(0));
            $('#charge-iva').text(formatoMoneda(0));
        }


function prepararBotonSalidaTolerancia() {
    // Evitar botones duplicados.
    $('#charge-exit-tolerance').remove();

    const $boton = $(`
        <button
            type="button"
            id="charge-exit-tolerance"
            class="btn btn-warning"
            style="
                display: none;
                background: #e0a800;
                border: 1px solid #d39e00;
                color: #fff;
                padding: 9px 16px;
                border-radius: 5px;
                font-weight: 600;
                font-size: 14px;
                cursor: pointer;
                margin-right: 8px;
            ">
            <i class="fas fa-sign-out-alt"></i>
            Salir sin cobro
        </button>
    `);

    const $confirmar = $('#charge-submit-button');

    if (!$confirmar.length) {
        console.error('No se encontró #charge-submit-button.');
        return;
    }

    $confirmar.before($boton);
}


        function consultarImporte() {
            if (!recepcionActual) return;

            if (consultaActual) {
                consultaActual.abort();
            }

            calculoValido = false;
            $('#charge-exit-tolerance').prop('hidden', true);
            $('#charge-submit-button').prop('hidden', false);
            const ticketPerdido = $('#charge-ticket-lost').is(':checked');
            const $boton = $form.find('[type="submit"]');
            $boton.prop('disabled', true);
            const formularioConsultado = $form[0];
            consultaActual = request({
                url: urls.calcular(recepcionActual),
                method: 'GET',
               data: {
                    requiere_factura: $('input[name="requiere_factura"]:checked').val() || 1,
                    ticket_perdido: ticketPerdido ? 1 : 0,
                    tipo_facturacion: $('#charge-emission').val() || 'online'
                }
            });

            consultaActual
                .done(function (response) {
                    if (formularioConsultado !== $form[0]) return;
                    if (!response.success) {
                        notify(response.message || 'No se pudo calcular el importe.', 'error');
                        return;
                    }
                    const datos = response.data;
                    const puedeSalirSinCobro =
                        datos.puede_salir_sin_cobro === true ||
                        datos.puede_salir_sin_cobro === 1 ||
                        datos.puede_salir_sin_cobro === '1';

                    const $salida = $('#charge-exit-tolerance');
                    const $confirmar = $('#charge-submit-button');

                    if (puedeSalirSinCobro) {
                        $salida
                            .prop('hidden', false)
                            .prop('disabled', false)
                            .css('display', 'inline-block');

                        $confirmar
                            .prop('hidden', true)
                            .hide();
                    } else {
                        $salida
                            .prop('hidden', true)
                            .hide();

                        $confirmar
                            .prop('hidden', false)
                            .show();
                    }
                    datosFacturacion(datos.facturacion);
                    $('#charge-requires-invoice').closest('.form-group').toggle(!puedeSalirSinCobro);
                    $('#charge-fiscal-fields').toggle(!puedeSalirSinCobro && $('#charge-requires-invoice').val() === '1');
                    $('#payment').closest('.charge-billing-field').toggle(!puedeSalirSinCobro);
                    if (puedeSalirSinCobro) {
                        $('#datos-coneccion').text('Dentro de la tolerancia de ' + datos.minutos_tolerancia + ' min. Selecciona Salir sin cobro.');
                    }
                    $('#charge-duration').text(
                        formatoDuracion(datos.minutos_estancia)
                    );

                    mostrarImportes(datos);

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

if (modoFormulario === 'cobro') {
    consultarImporte();
}
        });
        $(document).on('change', '#payment', function () {
            const tarjeta = $(this).find('option:selected').text().toLocaleUpperCase().includes('TARJETA');
            $('#charge-card-section').prop('hidden', !tarjeta);
            $('#charge-card-number').prop('disabled', !tarjeta).prop('required', tarjeta);
        });
        $(document).on('change', 'input[name="requiere_factura"]', function () {
    const requiereFactura = $(this).val() === '1';

    $('#charge-fiscal-fields').prop('hidden', !requiereFactura);

    // Deshabilitar campos fiscales ocultos para que no bloqueen el formulario.
   $('#charge-fiscal-fields').find(':input').not('#payment').prop('disabled', !requiereFactura);

    if (!requiereFactura) {
    reiniciarVerificacionNit();
    consultarImporte();
    } else {
        actualizarDocumento();

        // Restaurar los estados particulares de los campos.
        $('#charge-emission').trigger('change');
        $('#payment').trigger('change');
        $('#charge-use-cafc').trigger('change');
    }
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

            const automatico = Boolean(facturacion.offlineConfigurado);
            if (automatico) {
                $('#charge-emission').val('offline');
                $('#charge-offline-section').prop('hidden', true).prop('disabled', true);
                $('#charge-use-cafc').val('No');
            }
            $('#charge-emission').prop('disabled', automatico);
            cargarCatalogo('#charge-document-type', facturacion.tipoDocumento, 5);
            if (!$form.data('clienteInicializado') && facturacion.tipoDocumento?.length) {
                $form.data('clienteInicializado', true);
                const anterior = facturacion.clienteAnterior;
                if (anterior && !$('#tax-id').val() && !$('#client').val() &&
                    $('#charge-document-type option').toArray().some(opcion => opcion.value === String(anterior.tipo_documento))) {
                    $('#charge-document-type').val(String(anterior.tipo_documento)).trigger('change');
                    $('#tax-id').val(anterior.nit_cliente);
                    $('#client').val(anterior.razon_social_cliente);
                    if (String(anterior.tipo_documento) === '1' && anterior.complemento !== '0') {
                        $('#charge-complement').val(anterior.complemento || '');
                    }
                }
            }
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

            if (automatico) {
                $estado.append($('<span>').addClass('badge').text('Fuera de línea · Envío desde Eventos significativos'));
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

        $(document).on('click', '[data-charge]', function () {

            recepcionActual = Number($(this).data('charge'));
            modoFormulario = 'cobro';
            facturaPendienteActual = null;

            $('#charge-modal-title').text('Cobrar estacionamiento');
            $('#charge-submit-button').text('Confirmar cobro');
            $('#charge-factura-id').val('');

            $('input[name="requiere_factura"]').prop('disabled', false);
            $('#charge-ticket-lost').prop('disabled', false);
            $('#payment').prop('disabled', false);
            calculoValido = false;
            openModal('charge');
            $form = $('#charge-form');

            if (!$form.length) {
                notify('No se encontró el formulario de cobro.', 'error');
                return;
            }
            prepararBotonSalidaTolerancia();
            $('#charge-exit-tolerance').hide();

            $('#charge-submit-button')
                .prop('hidden', false)
                .show();

            // Inicializar Select2 sin recortar el desplegable dentro del formulario.
            $form.find('.js-select2').each(function () {
                const $select = $(this);

                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }

                $select.select2({
                    width: '100%',
                    dropdownParent: $('body')
                });
            });


            $form[0].reset();
            reiniciarVerificacionNit();
            actualizarDocumento();
            $('#charge-offline-section').prop('hidden', true).prop('disabled', true);
            $('#payment').trigger('change');
            const $fila = $(this).closest('tr');

            // Obtener y mostrar el tipo de vehículo.
            const tipoVehiculo = $(this).data('tipo');

            $('#charge-vehicle-type').text(
                tipoVehiculo === 'motocicleta'
                    ? 'Motocicleta'
                    : tipoVehiculo === 'vehiculo'
                        ? 'Automóvil'
                        : '—'
            );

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
            $('input[name="requiere_factura"][value="1"]')
            .prop('checked', true)
            .trigger('change');

        });
        $(document).on(
            'change input',
            '#charge-ticket-lost',
            consultarImporte
        );


$(document).on('submit', '#charge-form', function (event) {
    $form = $(this);
    event.preventDefault();

    if ($('#charge-exit-tolerance').is(':visible') && modoFormulario === 'cobro') {
        return;
    }
    if (modoFormulario === 'emision') {
        if (!facturaPendienteActual) {
            notify('No se identificó la factura pendiente.', 'error');
            return;
        }

        if (
            $('#charge-emission').val() === 'online' &&
            $('#charge-document-type').val() === '5' &&
            nitVerificado !== $('#tax-id').val().trim() &&
            !$('#charge-exception').is(':checked')
        ) {
            notify('Verifique el NIT antes de emitir la factura.', 'warning');
            return;
        }

        const $boton = $('#charge-submit-button');
        $boton.prop('disabled', true);

        const ventanaFactura = window.open(
            'about:blank',
            '_blank',
            'width=500,height=800,scrollbars=yes,resizable=yes'
        );

        if (ventanaFactura) {
            ventanaFactura.opener = null;
            ventanaFactura.document.title = 'Preparando factura';
            ventanaFactura.document.body.textContent =
                'Emitiendo factura. Espere un momento…';
        }

        const data = {
            nit_cliente: $('#tax-id').val(),
            razon_social_cliente: $('#client').val(),
            correo_cliente: $('#charge-email').val().trim(),
            tipo_documento: $('#charge-document-type').val(),
            tipo_moneda: $('#charge-currency').val(),
            complemento: $('#charge-complement').val() || '',
            excepcion: $('#charge-exception').is(':checked') ? 1 : 0,
            tipo_facturacion: $('#charge-emission').val(),
            fecha_emision_offLine: $('#charge-offline-date').val(),
            hora_emision_offLine: $('#charge-offline-time').val(),
            cufd_offLine: $('#charge-offline-cufd').val(),
            uso_cafc: $('#charge-emission').val() === 'offline'
                ? $('#charge-use-cafc').val()
                : 'No',
            numero_factura_cafc: $('#charge-cafc-number').is(':enabled')
                ? $('#charge-cafc-number').val()
                : '',
            numero_tarjeta: $('#charge-card-number').is(':enabled')
                ? $('#charge-card-number').val()
                : ''
        };

        request({
            url: urls.emitirFactura(facturaPendienteActual),
            method: 'POST',
            data: data
        })
        .done(function (response) {
            if (!response.success) {
                notify(
                    response.message || 'No se pudo emitir la factura.',
                    'error'
                );

                if (ventanaFactura && !ventanaFactura.closed) {
                    ventanaFactura.close();
                }
                return;
            }

            const impresion = response.data?.impresion_rollo;

            if (impresion && ventanaFactura && !ventanaFactura.closed) {
                ventanaFactura.location.replace(impresion);
            } else if (impresion) {
                window.open(impresion, '_blank', 'noopener');
            } else if (ventanaFactura && !ventanaFactura.closed) {
                ventanaFactura.close();
            }

            notify(
                response.message || 'Factura emitida correctamente.',
                'success'
            );

            closeModal('charge');

            modoFormulario = 'cobro';
            facturaPendienteActual = null;
            recepcionActual = null;
            calculoValido = false;

            setTimeout(cargarRecepciones, 800);
        })
        .fail(function (xhr) {
            if (ventanaFactura && !ventanaFactura.closed) {
                ventanaFactura.close();
            }
            mostrarErrores(xhr);
        })
        .always(function () {
            $boton.prop('disabled', false);
        });

        return;
    }


   const requiereFactura =
    $('input[name="requiere_factura"]:checked').val() === '1';

    if (!recepcionActual) {
        notify('No se identificó la recepción que se desea cobrar.', 'error');
        return;
    }

    if (!calculoValido) {
        notify('Espera a que se calcule correctamente el importe.', 'warning');
        return;
    }

    // Verificar NIT únicamente cuando se emitirá factura.
    if (
        requiereFactura &&
        $('#charge-emission').val() === 'online' &&
        $('#charge-document-type').val() === '5' &&
        nitVerificado !== $('#tax-id').val().trim() &&
        !$('#charge-exception').is(':checked')
    ) {
        notify('Verifique el NIT antes de confirmar el cobro.', 'warning');
        return;
    }

    const $boton = $form.find('[type="submit"]');
    $boton.prop('disabled', true);

    // Abrir ventana de impresión únicamente si requiere factura.
    const ventanaFactura = requiereFactura
        ? window.open('about:blank', '_blank', 'width=500,height=800,scrollbars=yes,resizable=yes')
        : null;

    let cobroConfirmado = false;

    if (ventanaFactura) {
        ventanaFactura.opener = null;
        ventanaFactura.document.title = 'Preparando factura';
        ventanaFactura.document.body.textContent =
            'Emitiendo la factura. Esta ventana se actualizará al confirmar el cobro…';
    }

    const data = {
        requiere_factura: requiereFactura ? 1 : 0,
        ticket_perdido: $('#charge-ticket-lost').is(':checked') ? 1 : 0,
        metodo_pago: $('#payment').val()
    };

    // Los datos fiscales solo se envían cuando se requiere factura.
    if (requiereFactura) {
        Object.assign(data, {
            nit_cliente: $('#tax-id').val(),
            razon_social_cliente: $('#client').val(),
            correo_cliente: $('#charge-email').val().trim(),
            tipo_documento: $('#charge-document-type').val(),
            tipo_moneda: $('#charge-currency').val(),
            complemento: $('#charge-complement').val(),
            excepcion: $('#charge-exception').is(':checked') ? 1 : 0,
            tipo_facturacion: $('#charge-emission').val(),
            fecha_emision_offLine: $('#charge-offline-date').val(),
            hora_emision_offLine: $('#charge-offline-time').val(),
            cufd_offLine: $('#charge-offline-cufd').val(),
            uso_cafc: $('#charge-emission').val() === 'offline'
                ? $('#charge-use-cafc').val()
                : 'No',
            numero_factura_cafc: $('#charge-cafc-number').is(':enabled')
                ? $('#charge-cafc-number').val()
                : '',
            numero_tarjeta: $('#charge-card-number').is(':enabled')
                ? $('#charge-card-number').val()
                : ''
        });
    }

    request({
        url: urls.confirmar(recepcionActual),
        method: 'POST',
        data: data
    })
        .done(function (response) {
            if (!response.success) {
                notify(response.message || 'No se pudo confirmar el cobro.', 'error');
                return;
            }

            cobroConfirmado = true;

            const impresion = response.data?.impresion_rollo;
            // Imprimir comprobante cuando el cliente no requiere factura.
if (!requiereFactura) {
    imprimirComprobanteSalida(
        response.data?.comprobante_salida
    );
}

            if (impresion && ventanaFactura && !ventanaFactura.closed) {
                ventanaFactura.location.replace(impresion);
            } else if (impresion) {
                Swal.fire({
                    icon: 'success',
                    title: 'Factura emitida',
                    text: response.message || 'Abre la factura en rollo para imprimirla.',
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
                notify(
                    response.message || 'Cobro registrado correctamente.',
                    'success'
                );
            }

            if (!impresion && ventanaFactura && !ventanaFactura.closed) {
                ventanaFactura.close();
            }

            closeModal('charge');
            recepcionActual = null;
            calculoValido = false;

            setTimeout(function () {
                cargarRecepciones();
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




$(document).on('click', '[data-emit-invoice]', function () {
    const facturaId = Number($(this).data('emit-invoice'));

    if (!facturaId) {
        notify('No se identificó la factura pendiente.', 'error');
        return;
    }

    Swal.fire({
        title: '¿Emitir factura?',
        text: 'Se emitirá la factura del cobro ya registrado. No se realizará otro cobro ni se registrará otra salida.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, emitir factura',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then(function (result) {
        if (!result.isConfirmed) return;

        const $boton = $(`[data-emit-invoice="${facturaId}"]`);
        $boton.prop('disabled', true);

        modoFormulario = 'emision';
        $('#charge-exit-tolerance').hide();

        $('#charge-submit-button')
            .prop('hidden', false)
            .show();
        facturaPendienteActual = facturaId;
        recepcionActual = null;
        calculoValido = false;

       // Primero insertar el contenido del template en el modal.
        openModal('charge');

        // Ahora sí buscar el formulario, porque ya existe en el DOM.
        $form = $('#charge-form');

        if (!$form.length) {
            notify('No se encontró el formulario de cobro.', 'error');
            $boton.prop('disabled', false);
            return;
        }

        // Limpiar el formulario.
        $form[0].reset();

        $('#charge-modal-title').text('Emitir factura');
        $('#charge-submit-button').text('Emitir factura');
        $('#charge-factura-id').val(facturaId);

        $('#charge-requires-invoice').val('1').prop('disabled', true);
        $('#charge-ticket-lost').prop('disabled', true);
        $('#charge-fiscal-fields').prop('hidden', false);

        $form.find('.js-select2').each(function () {
            const $select = $(this);

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            $select.select2({
                width: '100%',
                dropdownParent: $('body')
            });
        });

        reiniciarVerificacionNit();
        limpiarImportes();

        request({
            url: urls.prepararEmision(facturaId),
            method: 'GET'
        })
        .done(function (response) {
            if (!response.success) {
                notify(
                    response.message || 'No se pudieron recuperar los datos de la factura.',
                    'error'
                );
                closeModal('charge');
                return;
            }

            const datos = response.data;

            facturaPendienteActual = facturaId;
            recepcionActual = Number(datos.recepcion_id);

            $('#charge-factura-id').val(facturaId);
            $('#charge-recepcion-id').val(recepcionActual);

            $('#charge-plate').text(datos.placa || '—');

            $('#charge-entry').text(
                datos.fecha_entrada
                    ? new Date(datos.fecha_entrada).toLocaleString('es-BO')
                    : '—'
            );

            $('#charge-ticket').text(datos.ticket || '—');

                        $('#charge-duration').text(
                            formatoDuracion(datos.minutos_estancia)
                        );

                        mostrarImportes(datos);

                        datosFacturacion(datos.facturacion);

                        // Recuperar el método de pago original.
                        const metodoOriginal = String(datos.metodo_pago ?? '').trim();

                        let $metodo = $('#payment option').filter(function () {
                            return String(this.value) === metodoOriginal ||
                                $(this).text().trim().toUpperCase() === metodoOriginal.toUpperCase();
                        }).first();

                        if (!$metodo.length) {
                            $metodo = $('#payment option').filter(function () {
                                return $(this).text().toUpperCase().includes(metodoOriginal.toUpperCase());
                            }).first();
                        }

                        if ($metodo.length) {
                            $('#payment').val($metodo.val()).trigger('change');
                        }

                        // El método original no se modifica ni se vuelve a cobrar.
                        $('#payment').prop('disabled', true);

                        $('#charge-requires-invoice').prop('disabled', true);
                        $('#charge-ticket-lost').prop('disabled', true);

                        $('#charge-fiscal-fields').prop('hidden', false);
                        $('#charge-fiscal-fields').find(':input').prop('disabled', false);

                        if (datos.facturacion?.offlineConfigurado) {
                            $('#charge-emission').val('offline').prop('disabled', true);
                            $('#charge-offline-section').prop('hidden', true).prop('disabled', true);
                        } else {
                            $('#charge-emission').val('online').trigger('change');
                        }

                        // La consulta de importe no se ejecuta en modo emisión.
                        calculoValido = true;
                    })
                    .fail(function (xhr) {
                        mostrarErrores(xhr);
                        closeModal('charge');
                    })
                    .always(function () {
                        $boton.prop('disabled', false);
                    });
                });
            });


            $(document).on('click', '#charge-exit-tolerance', function () {

                if (!recepcionActual) {
                    notify('No se identificó la recepción.', 'error');
                    return;
                }

                if (!calculoValido) {
                    notify('Primero debe calcularse correctamente la estadía.', 'warning');
                    return;
                }

                const recepcionId = recepcionActual;
                const $boton = $(this);

                Swal.fire({
                    title: '¿Registrar salida sin cobro?',
                    text: 'El vehículo está dentro del tiempo de tolerancia. Se cancelará la recepción y se liberará el espacio sin generar cobro ni factura.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, registrar salida',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                }).then(function (result) {

                    if (!result.isConfirmed) return;

                    $boton.prop('disabled', true);

                    request({
                        url: urls.salidaTolerancia(recepcionId),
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

                        imprimirComprobanteSalida(
                            response.data?.comprobante_salida
                        );

                        notify(
                            response.message || 'Salida registrada sin cobro.',
                            'success'
                        );

                        closeModal('charge');

                        recepcionActual = null;
                        calculoValido = false;

                        setTimeout(function () {
                            cargarRecepciones();
                        }, 800);

                    })
                    .fail(function (xhr) {
                        mostrarErrores(xhr);

                        // Volver a calcular por si venció la tolerancia
                        // mientras se confirmaba la operación.
                        consultarImporte();
                    })
                    .always(function () {
                        $boton.prop('disabled', false);
                    });

                });
            });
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

                if ($boton.prop('disabled')) {
                    return;
                }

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
                        imprimirComprobanteSalida(
                            response.data?.comprobante_salida
                        );

                        setTimeout(function () {
                            cargarRecepciones();
                        }, 800);
                    })
                    .fail(mostrarErrores)
                    .always(function () {
                        $boton.prop('disabled', false);
                    });
            });
        });
        cargarRecepciones();
    });
})(jQuery);
