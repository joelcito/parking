(function ($) {
    'use strict';

    $(function () {
        const { notify, request } = window.Parqueo;

        let paginaActual = 1;
        let ultimaPagina = 1;
        let temporizadorBusqueda = null;

        const urls = {
            listado: '/parqueo/facturas'
        };

        function escaparHtml(valor) {
            return $('<div>').text(valor ?? '').html();
        }

        function mostrarFacturas(facturas) {
            const $tbody = $('#invoices-tbody');

            if (!facturas || facturas.length === 0) {
                $tbody.html(`
                    <tr>
                        <td colspan="8" style="text-align:center; padding:24px;">
                            No se encontraron facturas.
                        </td>
                    </tr>
                `);
                return;
            }

            let html = '';

            facturas.forEach(function (factura) {
                const estadoFiscal = factura.estado_fiscal || (String(factura.estado).toLowerCase() === 'anulada' ? 'Anulada' : 'Vigente');
                const clase = estadoFiscal === 'Vigente' ? 'success' : (estadoFiscal === 'Anulada' ? 'red' : 'warning');

                html += `
                    <tr>
                        <td>${escaparHtml(factura.numero)} ${factura.version ? `<span class="badge">${escaparHtml(factura.version)}</span>` : ''}</td>
                        <td>${escaparHtml(factura.razon_social_cliente)}</td>
                        <td>${escaparHtml(factura.placa)}</td>
                        <td>${escaparHtml(factura.fecha_emision)}</td>
                        <td>${escaparHtml(factura.metodo_pago)}</td>
                        <td>Bs ${escaparHtml(factura.monto_total)}</td>
                        <td>
                            <span class="badge ${clase}">
                                ${escaparHtml(estadoFiscal)}
                            </span>
                        </td>
                        <td>
                            <div class="invoice-actions">
                                <a class="button invoice-action" href="${escaparHtml(factura.impresion_carta)}" target="_blank" rel="noopener" title="Imprimir en formato carta" aria-label="Imprimir en formato carta"><i class="fas fa-file-alt" aria-hidden="true"></i></a>
                                <a class="button invoice-action" href="${escaparHtml(factura.impresion_rollo)}" target="_blank" rel="noopener" title="Imprimir en formato rollo" aria-label="Imprimir en formato rollo"><i class="fas fa-receipt" aria-hidden="true"></i></a>
                                ${factura.verificacion_siat ? `<a class="button invoice-action" href="${escaparHtml(factura.verificacion_siat)}" target="_blank" rel="noopener" title="Ver factura en SIAT" aria-label="Ver factura en SIAT"><i class="fas fa-external-link-alt" aria-hidden="true"></i></a>` : ''}
                                ${factura.anular_url ? `<button class="button invoice-action danger" type="button" data-anular-factura="${escaparHtml(factura.anular_url)}" data-numero="${escaparHtml(factura.numero)}" title="Anular factura" aria-label="Anular factura"><i class="fas fa-ban" aria-hidden="true"></i></button>` : ''}
                                ${factura.revertir_url ? `<button class="button invoice-action" type="button" data-revertir-factura="${escaparHtml(factura.revertir_url)}" data-numero="${escaparHtml(factura.numero)}" title="Revertir anulación" aria-label="Revertir anulación"><i class="fas fa-undo" aria-hidden="true"></i></button>` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            });

            $tbody.html(html);
        }

        function actualizarPaginacion(datos) {
            paginaActual = Number(datos.pagina_actual || 1);
            ultimaPagina = Number(datos.ultima_pagina || 1);

            $('#invoice-record-count').text(
                `Mostrando ${datos.desde || 0} a ${datos.hasta || 0} de ${datos.total || 0} registros`
            );

            if (ultimaPagina <= 1) {
    ultimaPagina = 3;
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
                    html += '<span class="pagination-dots">...</span>';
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

            $('#invoice-pagination').html(html);
        }

        function cargarFacturas(pagina = 1) {
            request({
                url: urls.listado,
                method: 'GET',
                data: {
                    page: pagina,
                    search: $('#invoice-search').val().trim(),
                    per_page: $('#invoice-per-page').val() || 5
                }
            })
                .done(function (response) {
                    mostrarFacturas(response.facturas);
                    if (response.resumen) {
                        $('#invoice-summary-count').text(response.resumen.cantidad);
                        $('#invoice-summary-total').text('Bs ' + Number(response.resumen.total).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                    }
                    actualizarPaginacion(response.paginacion);
                })
                .fail(function (xhr) {
                    notify(
                        xhr.responseJSON?.message ||
                        'No se pudieron cargar las facturas.',
                        'error'
                    );
                });
        }

        $('#invoice-search').on('input', function () {
            clearTimeout(temporizadorBusqueda);

            temporizadorBusqueda = setTimeout(function () {
                cargarFacturas(1);
            }, 350);
        });

        $('#invoice-per-page').on('change', function () {
            cargarFacturas(1);
        });

        $(document).on('click', '#invoice-pagination [data-page]', function () {
            const pagina = Number($(this).data('page'));

            if (
                !pagina ||
                pagina < 1 ||
                pagina > ultimaPagina ||
                pagina === paginaActual
            ) {
                return;
            }

            cargarFacturas(pagina);
        });

        $(document).on('click', '[data-anular-factura], [data-revertir-factura]', async function () {
            const $boton = $(this);
            const revertir = $boton.is('[data-revertir-factura]');
            const url = $boton.attr(revertir ? 'data-revertir-factura' : 'data-anular-factura');
            $boton.prop('disabled', true);
            try {
                const opciones = {};
                if (!revertir) {
                    const respuesta = await request({ url: $('#invoices-table').data('motivos-url'), method: 'GET' });
                    (respuesta.motivos || []).forEach(function (motivo) {
                        opciones[motivo.tipo_clasificador] = motivo.descripcion;
                    });
                    if (!Object.keys(opciones).length) {
                        notify('Sincroniza los motivos de anulación desde Sincronización SIAT.', 'warning');
                        return;
                    }
                }
                const confirmacion = await Swal.fire({
                    icon: 'warning',
                    titleText: (revertir ? 'Revertir anulación de factura ' : 'Anular factura ') + $boton.attr('data-numero'),
                    text: revertir ? 'La factura volverá a estar vigente. Esta reversión solo se puede realizar una vez.' : 'Selecciona el motivo para solicitar la anulación en SIAT.',
                    ...(revertir ? {} : { input: 'select', inputOptions: opciones, inputPlaceholder: 'Seleccione un motivo', inputValidator: valor => valor ? undefined : 'Seleccione el motivo de anulación.' }),
                    showCancelButton: true, focusCancel: true,
                    confirmButtonText: revertir ? 'Sí, revertir anulación' : 'Sí, anular factura', cancelButtonText: 'Cancelar',
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    allowEscapeKey: () => !Swal.isLoading(),
                    preConfirm: async motivo => {
                        const cancelar = Swal.getCancelButton();
                        const visibilidadCancelar = cancelar?.style.display;
                        if (cancelar) {
                            cancelar.style.display = 'none';
                        }
                        Swal.getInput()?.setAttribute('disabled', 'disabled');
                        try {
                            return await request({ url, method: 'POST', data: revertir ? {} : { motivo } });
                        } catch (xhr) {
                            if (cancelar) {
                                cancelar.style.display = visibilidadCancelar || '';
                            }
                            Swal.getInput()?.removeAttribute('disabled');
                            Swal.showValidationMessage(xhr.responseJSON?.message || 'SIAT no confirmó la operación. Intenta nuevamente.');
                            return false;
                        }
                    }
                });
                if (confirmacion.isConfirmed && confirmacion.value?.success) {
                    notify(confirmacion.value.message, 'success');
                    cargarFacturas(paginaActual);
                }
            } catch (xhr) {
                notify(xhr.responseJSON?.message || 'No se pudo completar la operación.', 'error');
            } finally {
                $boton.prop('disabled', false);
            }
        });

        cargarFacturas(1);
    });
})(jQuery);
