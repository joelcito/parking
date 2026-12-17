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
       
let dataTable = null;
let totalGeneral = 0;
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

                totalGeneral = Number(datos.total_general || 0);

                dibujarTabla();

            } catch (error) {
                console.error('Historial:', error);

                registros = [];
                totalGeneral = 0;

                if (dataTable) {
                    dataTable.clear().draw();
                }

                actualizarResumen();
            }
        };

       
const dibujarTabla = () => {
    if (!dataTable) {
        dataTable = $(tabla).DataTable();
    }

    dataTable.clear();

    registros.forEach(registro => {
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

        dataTable.row.add([
            `<span class="history-plate">${escapar(registro.placa || '—')}</span>
             <span class="history-secondary">${escapar(tipo)}</span>`,

            `<span class="history-location">${escapar(ubicacion)}</span>`,

            escapar(registro.fecha_ingreso || '—'),
            escapar(registro.fecha_salida || '—'),
            escapar(registro.tiempo || '—'),
            escapar(registro.ticket || '—'),

            `<span class="history-status ${estadoClase}">
                ${escapar(estadoTexto)}
            </span>`,

            `<span class="history-total">
                ${formatoMoneda(registro.total)}
            </span>`
        ]);
    });

    dataTable.draw();

    actualizarResumen();
};


const actualizarResumen = () => {
    let resumen = document.getElementById('history-summary');

    if (!resumen) {
        resumen = document.createElement('div');
        resumen.id = 'history-summary';
        resumen.className = 'history-summary';

        tabla.closest('.card').appendChild(resumen);
    }

   
};

        const cambiarPestana = (tipo) => {
            tipoActual = tipo;
          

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

    obtenerDatos();
};

        const exportarCSV = () => {
          const datos = registros;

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

        // Ocultar estado inicialmente en las otras pestañas
        const filtroEstado = filtros.estado?.closest('.history-filter');

        if (filtroEstado) {
            filtroEstado.hidden = true;
        }

        // Carga inicial
        cambiarPestana('cobrados');
    });
})(jQuery);