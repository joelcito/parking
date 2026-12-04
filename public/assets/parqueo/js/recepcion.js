(function ($) {
    'use strict';

    $(function () {
        const { notify, request } = window.Parqueo;

        const $form = $('#entry-form');

        if (!$form.length) return;

        const urls = {
            datos: '/parqueo/recepcion/datos',
            espacios: '/parqueo/recepcion/espacios-disponibles',
            guardar: '/parqueo/recepcion/ingresos'
        };

        const $tipo = $('#vehicle-type');
        const $categoria = $('#parking-category');
        const $piso = $('#entry-floor');
        const $espacio = $('#entry-space');
        const $tabla = $('#reception-vehicles');

        let pisos = [];

        function escapar(valor) {
            return $('<div>').text(valor ?? '').html();
        }

        function formatoFecha(fecha) {
            if (!fecha) return '—';

            const date = new Date(fecha);

            if (Number.isNaN(date.getTime())) return '—';

            return date.toLocaleString('es-BO', {
                dateStyle: 'short',
                timeStyle: 'short'
            });
        }

        function cargarDatos() {
            request({
                url: urls.datos,
                method: 'GET'
            })
            .done(function (response) {
                pisos = response.pisos || [];

                cargarPisos();
                mostrarRecepciones(response.recepciones || []);
                actualizarEstadisticas(response.recepciones || []);
                cargarDisponibilidadGeneral();
            })
            .fail(function () {
                notify('No se pudieron cargar los datos de recepción.', 'error');
                $tabla.html(`
                    <tr>
                        <td colspan="6" class="text-muted">
                            No fue posible cargar los vehículos.
                        </td>
                    </tr>
                `);
            });
        }

        function cargarPisos() {
            $piso.empty().append(
                '<option value="">Selecciona un piso</option>'
            );

            pisos.forEach(function (piso) {
                $piso.append(
                    `<option value="${piso.id}">${escapar(piso.nombre)}</option>`
                );
            });

            $piso.trigger('change');
        }

        function cargarEspacios(espacioSeleccionado = null) {
            const pisoId = $piso.val();
            const tipo = $tipo.val();

            $espacio.empty();

            if (!pisoId || !tipo) {
                $espacio
                    .append('<option value="">Selecciona primero un piso</option>')
                    .prop('disabled', true);

                actualizarAsignacion();
                return;
            }

            $espacio
                .append('<option value="">Cargando espacios...</option>')
                .prop('disabled', true);

            request({
                url: urls.espacios,
                method: 'GET',
                data: {
                    piso_id: pisoId,
                    tipo: tipo
                }
            })
            .done(function (response) {
                const espacios = response.espacios || [];

                $espacio.empty();

                if (!espacios.length) {
                    $espacio
                        .append('<option value="">No hay espacios disponibles</option>')
                        .prop('disabled', true);
                        

                    actualizarAsignacion();
                    return;
                }

                $espacio.append(
                    '<option value="">Selecciona un espacio</option>'
                );

                espacios.forEach(function (espacio) {
                    $espacio.append(
                        `<option value="${espacio.id}">
                            ${escapar(espacio.codigo)}
                        </option>`
                    );
                });

                $espacio.prop('disabled', false);
                if (espacioSeleccionado) {
                    $espacio.val(String(espacioSeleccionado));
                }
                actualizarAsignacion();
            })
            .fail(function (xhr) {
                $espacio
                    .empty()
                    .append('<option value="">No se pudieron cargar los espacios</option>')
                    .prop('disabled', true);

                notify(
                    xhr.responseJSON?.message || 'Error al consultar los espacios.',
                    'error'
                );

                actualizarAsignacion();
            });
        }

        function actualizarAsignacion() {
            const pisoNombre = $piso.find('option:selected').text();
            const espacioCodigo = $espacio.find('option:selected').text();

            if ($piso.val() && $espacio.val()) {
                $('#assignment-location').text(
                    `${pisoNombre} · Lugar ${espacioCodigo}`
                );
                $('#assignment-status')
                    .text('Seleccionado')
                    .removeClass('inactive')
                    .addClass('active');
            } else {
                $('#assignment-location').text('Pendiente de selección');
                $('#assignment-status')
                    .text('Sin asignar')
                    .removeClass('active');
            }
        }

        function mostrarRecepciones(recepciones) {
            if (!recepciones.length) {
                $tabla.html(`
                    <tr>
                        <td colspan="6" class="text-muted">
                            No hay vehículos actualmente en el parqueo.
                        </td>
                    </tr>
                `);

                $('#reception-record-count').text('0 registros');
                return;
            }

            const filas = recepciones.map(function (recepcion) {
                const auto = recepcion.auto || {};
                const espacio = recepcion.espacio || {};
                const piso = espacio.piso || {};

                const tipo = auto.tipo === 'motocicleta'
                    ? 'Motocicleta'
                    : 'Automóvil';

                return `
                    <tr>
                        <td>
                            <strong>${escapar(auto.placa)}</strong>
                            <small>${tipo}</small>
                        </td>
                        <td>
                            ${escapar(piso.nombre || '—')}
                            · ${escapar(espacio.codigo || '—')}
                        </td>
                        <td>${formatoFecha(recepcion.fecha_hora_ingreso)}</td>
                        <td>${escapar(recepcion.numero_ticket || '—')}</td>
                        <td><span class="badge">En parqueo</span></td>
                        <td>—</td>
                    </tr>
                `;
            });

            $tabla.html(filas.join(''));
            $('#reception-record-count').text(
                `${recepciones.length} registros`
            );
        }

        function actualizarEstadisticas(recepciones) {
            const totalVehiculos = recepciones.length;
            const capacidad = pisos.reduce(function (total, piso) {
                return total + Number(piso.capacidad || 0);
            }, 0);

            $('#stat-vehicles').text(totalVehiculos);
            $('#stat-capacity').text(
                `${capacidad} espacios registrados en pisos habilitados`
            );
            $('#stat-cash').text('—');
            $('#stat-revenue').text('—');

            const porcentaje = capacidad > 0
                ? Math.min(100, (totalVehiculos / capacidad) * 100)
                : 0;

            $('#stat-availability-bar').css('width', `${porcentaje}%`);
        }

        
function cargarDisponibilidadGeneral() {
    if (!pisos.length) {
        $('#stat-available').text('0');
        $('#parking-capacity').text('Sin pisos habilitados');
        $('#reception-parking-map').html(
            '<p class="text-muted">No hay pisos habilitados.</p>'
        );
        return;
    }

    const consultas = [];

    pisos.forEach(function (piso) {
        ['vehiculo', 'motocicleta'].forEach(function (tipo) {
            consultas.push(
                request({
                    url: urls.espacios,
                    method: 'GET',
                    data: {
                        piso_id: piso.id,
                        tipo: tipo
                    }
                }).then(function (response) {
                    return {
                        piso: piso,
                        tipo: tipo,
                        espacios: response.espacios || []
                    };
                })
            );
        });
    });

    Promise.all(consultas)
        .then(function (resultados) {
            let disponibles = 0;
            const resumen = {};

            pisos.forEach(function (piso) {
                resumen[piso.id] = {
                    vehiculos: 0,
                    motocicletas: 0
                };
            });

            resultados.forEach(function (resultado) {
                const cantidad = resultado.espacios.length;

                disponibles += cantidad;

                if (resultado.tipo === 'vehiculo') {
                    resumen[resultado.piso.id].vehiculos = cantidad;
                } else {
                    resumen[resultado.piso.id].motocicletas = cantidad;
                }
            });

            $('#stat-available').text(disponibles);
            $('#parking-capacity').text(
                `${disponibles} espacios disponibles`
            );

           
const contenido = pisos.map(function (piso) {
    const resultadosPiso = resultados.filter(function (resultado) {
        return resultado.piso.id === piso.id;
    });

    let lugares = '';

    resultadosPiso.forEach(function (resultado) {
        resultado.espacios.forEach(function (espacio) {
            lugares += `
                <button
                    type="button"
                    class="space available reception-space"
                    data-piso-id="${piso.id}"
                    data-tipo="${resultado.tipo}"
                    data-espacio-id="${espacio.id}"
                    title="${escapar(espacio.codigo)} - Disponible"
                >
                    <span>${resultado.tipo === 'vehiculo' ? '🚗' : '🏍️'}</span>
                    <span class="space-code">${escapar(espacio.codigo)}</span>
                </button>
            `;
        });
    });

    const totalPiso =
        resumen[piso.id].vehiculos +
        resumen[piso.id].motocicletas;

    return `
        <section class="floor-section mb-4">
            <div class="floor-header">
                <div class="floor-title-bar">
                    <div class="floor-title">
                        <div class="floor-title-with-status">
                            <h3>${escapar(piso.nombre)}</h3>
                            <span class="floor-status-badge enabled">
                                <i class="status-indicator"></i>
                                Habilitado
                            </span>
                        </div>
                        <p class="mb-2 text-muted">
                            ${totalPiso} espacios disponibles
                        </p>
                    </div>
                </div>

                <div class="floor-stats">
                    <div class="stat-box available">
                        <span class="stat-number">${totalPiso}</span>
                        <span class="stat-label">Disponibles</span>
                    </div>
                </div>
            </div>

           <div class="reception-spaces-grid">
    ${lugares || `
                    <div class="empty-floor">
                        <p class="mb-0 text-muted">
                            No hay espacios disponibles.
                        </p>
                    </div>
                `}
            </div>
        </section>
    `;
});


            $('#reception-parking-map').html(contenido.join(''));
        })
        .catch(function () {
            $('#stat-available').text('—');
            $('#parking-capacity').text('Disponibilidad no disponible');
            $('#reception-parking-map').html(
                '<p class="text-muted">No se pudo consultar la disponibilidad.</p>'
            );
        });
}


        function mostrarErrores(xhr) {
            const response = xhr.responseJSON;

            if (response?.errors) {
                const mensajes = Object.values(response.errors).flat();
                notify(mensajes.join('\n'), 'error');
                return;
            }

            notify(
                response?.message || 'No se pudo registrar el ingreso.',
                'error'
            );
        }

        $('#reception-parking-map').on(
    'click',
    '.reception-space',
    function () {
        const pisoId = $(this).data('piso-id');
        const tipo = $(this).data('tipo');
        const espacioId = $(this).data('espacio-id');

        $('.reception-space').removeClass('selected');
        $(this).addClass('selected');

        $tipo.val(tipo).trigger('change.select2');
        $piso.val(String(pisoId)).trigger('change.select2');

        cargarEspacios(espacioId);
    }
);

        // Cambios en tipo de vehículo y piso.
        $tipo.on('change', cargarEspacios);
        $piso.on('change', cargarEspacios);
        $espacio.on('change', actualizarAsignacion);

        // Buscar vehículos en la tabla.
        $('#vehicle-search').on('input', function () {
            const busqueda = $(this).val().toLowerCase();

            $tabla.find('tr').each(function () {
                const texto = $(this).text().toLowerCase();
                $(this).toggle(texto.includes(busqueda));
            });
        });

        // Registrar ingreso.
        $form.on('submit', function (event) {
            event.preventDefault();

            if (!$espacio.val()) {
                notify('Selecciona un espacio disponible.', 'warning');
                return;
            }

            // La asignación permanente del propietario requiere
            // consultar su espacio asignado; aún no está integrada.
            if ($categoria.val() === 'propietario') {
                notify(
                    'La selección del espacio permanente del propietario aún requiere integración.',
                    'warning'
                );
                return;
            }

            const $boton = $('#entry-submit');

            $boton.prop('disabled', true);

            request({
                url: urls.guardar,
                method: 'POST',
                data: $form.serialize()
            })
            .done(function (response) {
                notify(
                    response.message || 'Ingreso registrado correctamente.',
                    'success'
                );

                if (response.ticket?.numero) {
                    notify(
                        `Ticket generado: ${response.ticket.numero}`,
                        'success'
                    );
                }

                $form[0].reset();
                $espacio
                    .empty()
                    .append('<option value="">Selecciona primero un piso</option>')
                    .prop('disabled', true);

                actualizarAsignacion();
                cargarDatos();
            })
            .fail(mostrarErrores)
            .always(function () {
                $boton.prop('disabled', false);
            });
        });

        cargarDatos();
    });
})(jQuery);
