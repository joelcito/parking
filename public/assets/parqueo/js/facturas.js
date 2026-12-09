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
                        <td colspan="7" style="text-align:center; padding:24px;">
                            No se encontraron facturas.
                        </td>
                    </tr>
                `);
                return;
            }

            let html = '';

            facturas.forEach(function (factura) {
                const estado = String(factura.estado || '').toLowerCase();
                const clase = estado === 'Pagada'.toLowerCase()
                    ? 'success'
                    : 'warning';

                html += `
                    <tr>
                        <td>${escaparHtml(factura.numero)}</td>
                        <td>${escaparHtml(factura.razon_social_cliente)}</td>
                        <td>${escaparHtml(factura.placa)}</td>
                        <td>${escaparHtml(factura.fecha_emision)}</td>
                        <td>${escaparHtml(factura.metodo_pago)}</td>
                        <td>Bs ${escaparHtml(factura.monto_total)}</td>
                        <td>
                            <span class="badge ${clase}">
                                ${escaparHtml(factura.estado)}
                            </span>
                            <button type="button"
                                class="text-button"
                                data-invoice="${Number(factura.id)}">
                                Ver factura
                            </button>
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

        cargarFacturas(1);
    });
})(jQuery);
