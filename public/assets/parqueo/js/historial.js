(function ($) {
    'use strict';

    $(function () {
        const app = document.querySelector('#app[data-module="historial"]');

        if (!app) return;

        const urlDatos = app.dataset.historyUrl;
        const tbody = document.getElementById('history-tbody');
        const tabla = document.getElementById('history-table');

        if (!tbody || !tabla || !urlDatos) return;

        const filtros = {
            placa: document.getElementById('history-plate'),
            desde: document.getElementById('history-from'),
            hasta: document.getElementById('history-to'),
            tipo: document.getElementById('history-type'),
            categoria: document.getElementById('history-category'),
            estado: document.getElementById('history-status')
        };

        const botonBuscar = document.getElementById('history-search');
        const botonLimpiar = document.getElementById('history-clear');
        const botonExportar = document.getElementById('btn-export-history');

        let tipoActual = 'cobrados';
        let registros = [];
        let paginaActual = 1;
        let porPagina = 10;
        let textoBusqueda = '';

        const escapar = (valor) => {
            return String(valor ?? '').replace(/[&<>"']/g, caracter => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[caracter]);
        };

        const formatoMoneda = (valor) => {
            const numero = Number(valor || 0);

            return new Intl.NumberFormat('es-BO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(numero) + ' Bs';
        };

        const claseEstado = (estado) => {
            switch (estado) {
                case 'activo':
                    return 'history-status-active';

                case 'pagado':
                    return 'history-status-paid';

                case 'cancelado':
                    return 'history-status-cancelled';

                default:
                    return 'history-status-finished';
            }
        };

        const crearParametros = () => {
            const parametros = new URLSearchParams();

            parametros.set('tipo', tipoActual);

            if (filtros.placa?.value.trim()) {
                parametros.set('placa', filtros.placa.value.trim());
            }

            if (filtros.desde?.value) {
                parametros.set('desde', filtros.desde.value);
            }

            if (filtros.hasta?.value) {
                parametros.set('hasta', filtros.hasta.value);
            }

            if (filtros.tipo?.value) {
                parametros.set('tipo_vehiculo', filtros.tipo.value);
            }

            if (filtros.categoria?.value) {
                parametros.set('categoria', filtros.categoria.value);
            }

            if (tipoActual === 'ingresados' && filtros.estado?.value) {
                parametros.set('estado', filtros.estado.value);
            }

            return parametros;
        };

        const obtenerDatos = async () => {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="history-empty">
                        Cargando registros...
                    </td>
                </tr>
            `;

            try {
                const respuesta = await fetch(
                    `${urlDatos}?${crearParametros().toString()}`,
                    {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!respuesta.ok) {
                    throw new Error(`Error al consultar el historial (${respuesta.status}).`);
                }

                const datos = await respuesta.json();

                if (!datos.success) {
                    throw new Error(datos.message || 'No fue posible consultar el historial.');
                }

                registros = Array.isArray(datos.registros)
                    ? datos.registros
                    : [];

                paginaActual = 1;
                dibujarTabla();

            } catch (error) {
                console.error('Historial:', error);

                registros = [];

                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="history-empty history-error">
                            ${escapar(error.message || 'No se pudieron cargar los registros.')}
                        </td>
                    </tr>
                `;

                actualizarResumen(0);
            }
        };

        const filtrarLocalmente = () => {
            const texto = textoBusqueda.trim().toLowerCase();

            if (!texto) return registros;

            return registros.filter(registro => {
                const contenido = [
                    registro.placa,
                    registro.tipo_vehiculo,
                    registro.categoria,
                    registro.piso,
                    registro.espacio,
                    registro.ticket,
                    registro.estado_texto,
                    registro.metodo_pago
                ].join(' ').toLowerCase();

                return contenido.includes(texto);
            });
        };

        const dibujarTabla = () => {
            const filtrados = filtrarLocalmente();
            const total = filtrados.length;
            const paginas = Math.max(1, Math.ceil(total / porPagina));

            if (paginaActual > paginas) {
                paginaActual = paginas;
            }

            const inicio = (paginaActual - 1) * porPagina;
            const visibles = filtrados.slice(inicio, inicio + porPagina);

            if (!visibles.length) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="history-empty">
                            No hay registros para mostrar.
                        </td>
                    </tr>
                `;

                actualizarResumen(0);
                dibujarPaginacion(paginas);
                return;
            }

            tbody.innerHTML = visibles.map(registro => {
                const estado = registro.estado || '';
                const estadoTexto = registro.estado_texto || 'Sin estado';

                let estadoClase = claseEstado(estado);

                if (estadoTexto === 'Pagado') {
                    estadoClase = 'history-status-paid';
                }

                const ubicacion = [
                    registro.piso !== '—' ? registro.piso : '',
                    registro.espacio !== '—' ? registro.espacio : ''
                ].filter(Boolean).join(' · ') || '—';

                const tipo = registro.tipo_vehiculo === 'vehiculo'
                    ? 'Automóvil'
                    : registro.tipo_vehiculo === 'motocicleta'
                        ? 'Motocicleta'
                        : '—';

                return `
                    <tr>
                        <td>
                            <span class="history-plate">
                                ${escapar(registro.placa || '—')}
                            </span>
                            <span class="history-secondary">
                                ${escapar(tipo)}
                            </span>
                        </td>

                        <td>
                            <span class="history-location">
                                ${escapar(ubicacion)}
                            </span>
                        </td>

                        <td>${escapar(registro.fecha_ingreso || '—')}</td>

                        <td>${escapar(registro.fecha_salida || '—')}</td>

                        <td>${escapar(registro.tiempo || '—')}</td>

                        <td>${escapar(registro.ticket || '—')}</td>

                        <td>
                            <span class="history-status ${estadoClase}">
                                ${escapar(estadoTexto)}
                            </span>
                        </td>

                        <td>
                            <span class="history-total">
                                ${formatoMoneda(registro.total)}
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');

            actualizarResumen(total);
            dibujarPaginacion(paginas);
        };

        const actualizarResumen = (total) => {
            let resumen = document.getElementById('history-summary');

            if (!resumen) {
                resumen = document.createElement('span');
                resumen.id = 'history-summary';

                const footer = document.querySelector(
                    '#app[data-module="historial"] .table-footer'
                );

                if (footer) {
                    footer.prepend(resumen);
                }
            }

            if (resumen) {
                resumen.textContent = `${total} registro${total === 1 ? '' : 's'}`;
            }
        };

        const dibujarPaginacion = (totalPaginas) => {
            let contenedor = document.getElementById('history-pagination');

            if (!contenedor) {
                contenedor = document.createElement('div');
                contenedor.id = 'history-pagination';
                contenedor.className = 'history-pagination';

                const footer = document.querySelector(
                    '#app[data-module="historial"] .table-footer'
                );

                if (footer) {
                    footer.appendChild(contenedor);
                }
            }

            if (!contenedor) return;

            let html = `
                <button type="button"
                    data-page="${paginaActual - 1}"
                    ${paginaActual === 1 ? 'disabled' : ''}>
                    ‹
                </button>
            `;

            for (let pagina = 1; pagina <= totalPaginas; pagina++) {
                html += `
                    <button type="button"
                        data-page="${pagina}"
                        class="${pagina === paginaActual ? 'active' : ''}">
                        ${pagina}
                    </button>
                `;
            }

            html += `
                <button type="button"
                    data-page="${paginaActual + 1}"
                    ${paginaActual === totalPaginas ? 'disabled' : ''}>
                    ›
                </button>
            `;

            contenedor.innerHTML = html;
        };

        const cambiarPestana = (tipo) => {
            tipoActual = tipo;
            paginaActual = 1;

            document.querySelectorAll('[data-history-tab]').forEach(boton => {
                const activa = boton.dataset.historyTab === tipo;

                boton.classList.toggle('active', activa);
                boton.setAttribute('aria-selected', activa ? 'true' : 'false');
            });

            const filtroEstado = filtros.estado?.closest('.history-filter');

            if (filtroEstado) {
                filtroEstado.hidden = tipo !== 'ingresados';
            }

            obtenerDatos();
        };

        const limpiarFiltros = () => {
            Object.values(filtros).forEach(campo => {
                if (campo) campo.value = '';
            });

            textoBusqueda = '';

            const busqueda = document.getElementById('history-table-search');

            if (busqueda) {
                busqueda.value = '';
            }

            obtenerDatos();
        };

        const exportarCSV = () => {
            const datos = filtrarLocalmente();

            if (!datos.length) {
                if (window.Parqueo?.notify) {
                    window.Parqueo.notify(
                        'No existen registros para exportar.',
                        'warning'
                    );
                }

                return;
            }

            const columnas = [
                ['Placa', 'placa'],
                ['Tipo de vehículo', 'tipo_vehiculo'],
                ['Categoría', 'categoria'],
                ['Piso', 'piso'],
                ['Espacio', 'espacio'],
                ['Ingreso', 'fecha_ingreso'],
                ['Salida', 'fecha_salida'],
                ['Tiempo', 'tiempo'],
                ['Ticket', 'ticket'],
                ['Estado', 'estado_texto'],
                ['Total', 'total'],
                ['Método de pago', 'metodo_pago']
            ];

            const filas = [
                columnas.map(columna => columna[0]),
                ...datos.map(registro => columnas.map(columna => {
                    return registro[columna[1]] ?? '';
                }))
            ];

            const contenido = '\uFEFF' + filas.map(fila => {
                return fila.map(valor => {
                    return `"${String(valor).replace(/"/g, '""')}"`;
                }).join(';');
            }).join('\r\n');

            const archivo = new Blob([contenido], {
                type: 'text/csv;charset=utf-8;'
            });

            const enlace = document.createElement('a');
            const url = URL.createObjectURL(archivo);

            enlace.href = url;
            enlace.download = `historial_parqueo_${tipoActual}.csv`;

            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();

            URL.revokeObjectURL(url);
        };

        // Pestañas
        document.querySelectorAll('[data-history-tab]').forEach(boton => {
            boton.addEventListener('click', () => {
                cambiarPestana(boton.dataset.historyTab);
            });
        });

        // Buscar
        botonBuscar?.addEventListener('click', obtenerDatos);

        // Limpiar
        botonLimpiar?.addEventListener('click', limpiarFiltros);

        // Exportar
        botonExportar?.addEventListener('click', exportarCSV);

        // Búsqueda dentro de los resultados cargados
        const footer = document.querySelector(
            '#app[data-module="historial"] .table-footer'
        );

        if (footer && !document.getElementById('history-table-search')) {
            const buscar = document.createElement('input');

            buscar.type = 'search';
            buscar.id = 'history-table-search';
            buscar.placeholder = 'Buscar en resultados...';
            buscar.setAttribute('aria-label', 'Buscar en resultados');
            buscar.style.maxWidth = '220px';

            buscar.addEventListener('input', () => {
                textoBusqueda = buscar.value;
                paginaActual = 1;
                dibujarTabla();
            });

            footer.appendChild(buscar);
        }

        // Cantidad de registros por página
        const selectorCantidad = document.createElement('select');

        selectorCantidad.id = 'history-page-size';
        selectorCantidad.setAttribute('aria-label', 'Registros por página');

        [10, 25, 50, 100].forEach(cantidad => {
            const opcion = document.createElement('option');
            opcion.value = cantidad;
            opcion.textContent = cantidad;
            selectorCantidad.appendChild(opcion);
        });

        selectorCantidad.addEventListener('change', () => {
            porPagina = Number(selectorCantidad.value) || 10;
            paginaActual = 1;
            dibujarTabla();
        });

        if (footer) {
            const etiqueta = document.createElement('label');
            etiqueta.className = 'history-page-size-label';
            etiqueta.textContent = 'Mostrar ';
            etiqueta.appendChild(selectorCantidad);
            etiqueta.append(' registros');

            footer.prepend(etiqueta);
        }

        // Paginación
        document.addEventListener('click', evento => {
            const boton = evento.target.closest(
                '#history-pagination [data-page]'
            );

            if (!boton || boton.disabled) return;

            const pagina = Number(boton.dataset.page);

            if (!pagina || pagina < 1) return;

            paginaActual = pagina;
            dibujarTabla();
        });

        // Ocultar estado inicialmente en las otras pestañas
        const filtroEstado = filtros.estado?.closest('.history-filter');

        if (filtroEstado) {
            filtroEstado.hidden = true;
        }

        // Carga inicial
        cambiarPestana('cobrados');
    });
})(jQuery);