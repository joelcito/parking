(function ($) {
    'use strict';
    $(function () {
        const { notify, request } = window.Parqueo;
        const $form = $('#entry-form');
        if (!$form.length) return;
        const urls = {
            datos: '/parqueo/recepcion/datos',
            espacios: '/parqueo/recepcion/espacios-disponibles',
            reservados: '/parqueo/recepcion/espacios-reservados',
            guardar: '/parqueo/recepcion/ingresos',
            vehiculo: '/parqueo/recepcion/vehiculo-por-placa',
        };

        const $tipo = $('#vehicle-type');
        const $placa = $('#plate');
        const $piso = $('#entry-floor');
        const $espacio = $('#entry-space');
        const $tabla = $('#reception-vehicles');
        const $camposTemporales = $('#temporary-space-fields');
        const $panelReservados = $('#owner-reserved-panel');
        const $espaciosReservados = $('#owner-reserved-spaces');
        const $espacioReservadoId = $('#owner-reserved-space-id');

    function esPermanente() {
        return esPropietario();
    }

    function esPropietario() {
        return $('input[name="categoria_parqueo"]:checked').val() === 'propietario';
    }
   function sincronizarCategoria(valor, placaBuscada = '') {
    $(`input[name="categoria_parqueo"][value="${valor}"]`)
        .prop('checked', true);

    const propietario = valor === 'propietario';

    $camposTemporales.toggle(!propietario);

    if (propietario) {
        $panelReservados.removeAttr('hidden');
        cargarEspaciosReservados(placaBuscada);
    } else {
        $panelReservados.attr('hidden', true);
        $espaciosReservados.empty();
        $espacioReservadoId.val('');
    }
}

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
            actualizarEstadisticas(response.total_vehiculos || 0);
            cargarPisos();
            actualizarTablaRecepcion(response.recepciones || []);
            cargarDisponibilidadGeneral();
        })
        .fail(function () {
            notify('No se pudieron cargar los datos de recepción.', 'error');
        });
    }

    function actualizarTablaRecepcion(recepciones) {
        const tabla = inicializarTablaRecepcion();
        const filas = (recepciones || []).map(function (recepcion) {
            const auto = recepcion.auto || {};
            const espacio = recepcion.espacio || {};
            const piso = espacio.piso || {};
            const tipo = auto.tipo === 'motocicleta'
                ? 'Motocicleta'
                : 'Automóvil';

            return [
                `
                    <strong>${escapar(auto.placa || '—')}</strong>
                    <small>${tipo}</small>
                `,
                `
                    ${escapar(piso.nombre || '—')}
                    · ${escapar(espacio.codigo || '—')}
                `,
                `
                    <span data-order="${escapar(recepcion.fecha_hora_ingreso || '')}">
                        ${formatoFecha(recepcion.fecha_hora_ingreso)}
                    </span>
                `,
                escapar(recepcion.numero_ticket || '—'),
                '<span class="badge">En parqueo</span>'
            ];
        });

        tabla.clear();
        tabla.rows.add(filas);
        tabla.draw();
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

        let consultaPlaca = null;
        let vehiculoIdentificado = false;
        let placaConsultada = '';
        let vehiculoBloqueado = false;

        function limpiarAsignacion() {
        $piso.prop('disabled', false);
        $espacio.prop('disabled', false);
        $piso.val('').trigger('change.select2');
        $espacio.empty()
            .append('<option value="">Selecciona primero un piso</option>')
            .prop('disabled', true);
        $espacioReservadoId.val('');
        if (!esPermanente()) {
        $espaciosReservados.html(`
            <p class="text-muted">
                Consulta la placa del vehículo para verificar su asignación.
            </p>
        `);
    }
        actualizarAsignacion();
    }

    function cargarEspaciosReservados(placaBuscada = '') {
    $espaciosReservados.html(`
        <p class="text-muted">
            Consultando espacios reservados...
        </p>
    `);
    $espacioReservadoId.val('');
    request({
        url: urls.reservados,
        method: 'GET'
    })
    .done(function (response) {
        const espacios = response.espacios || [];

        if (!espacios.length) {
            $espaciosReservados.html(`
                <p class="text-muted">
                    No hay espacios reservados disponibles para propietarios
                    o administrativos.
                </p>
            `);
            return;
        }

        const contenido = espacios.map(function (espacio) {
            return `
                <button
                    type="button"
                    class="reserved-space-option"
                    data-id="${espacio.id}"
                    data-piso-id="${espacio.piso_id}"
                    data-codigo="${escapar(espacio.codigo)}"
                    data-tipo="${escapar(espacio.tipo)}"
                >
                    <div>
                        <strong>${escapar(espacio.codigo)}</strong>
                        <span>${escapar(espacio.piso || 'Sin piso')}</span>
                    </div>

                    <div>
                        <span>Propietario: ${escapar(espacio.propietario_nombre)}</span>
                        <small>
                            Placa de referencia:
                            ${escapar(espacio.placa_reservada || 'No registrada')}
                        </small>
                    </div>
                </button>
            `;
        });

        $espaciosReservados.html(contenido.join(''));
        const placa = String(placaBuscada)
            .trim()
            .toUpperCase()
            .replace(/\s+/g, '');

        if (placa) {
            const espacioReservado = espacios.find(function (espacio) {
                const placaReserva = String(espacio.placa_reservada || '')
                    .trim()
                    .toUpperCase()
                    .replace(/\s+/g, '');

                return placaReserva === placa;
            });

            if (espacioReservado) {
                $espaciosReservados
                    .find(`.reserved-space-option[data-id="${espacioReservado.id}"]`)
                    .trigger('click');
            } else {
                notify(
                    'La matrícula tiene una reserva, pero no se encontró su espacio disponible.',
                    'warning'
                );
            }
        }
    })
    .fail(function (xhr) {
        $espaciosReservados.html(`
            <p class="text-danger">
                No se pudieron consultar los espacios reservados.
            </p>
        `);

        notify(
            xhr.responseJSON?.message ||
            'Error al consultar los espacios reservados.',
            'error'
        );
    });
}


$form.on(
    'change',
    'input[name="categoria_parqueo"]',
    function () {
        const categoria = $(this).val();
        sincronizarCategoria(categoria);
        $tipo.prop('disabled', false);
        $('input[name="categoria_parqueo"]').prop('disabled', false);
        $piso.prop('disabled', false);
        $espacio.prop('disabled', false);
        if (categoria === 'propietario') {
            if (consultaPlaca) {
                consultaPlaca.abort();
                consultaPlaca = null;
            }

            vehiculoIdentificado = false;
            placaConsultada = '';
            vehiculoBloqueado = false;
            limpiarAsignacion();
            return;
        }

        if ($placa.val().trim().length >= 3) {
            consultarVehiculoPorPlaca();
        } else {
            limpiarAsignacion();
        }
    }
);


$espaciosReservados.on('click', '.reserved-space-option', function () {
    const $item = $(this);
    const espacioId = String($item.data('id'));
    const pisoId = String($item.data('piso-id'));
    const codigo = $item.data('codigo');
    const tipo = $item.data('tipo');
    $espaciosReservados.find('.reserved-space-option').removeClass('selected');
    $item.addClass('selected');
    $tipo.val(tipo).trigger('change.select2');
    $piso.prop('disabled', false);
    $espacio.prop('disabled', false);
    $piso.val(pisoId).trigger('change.select2');
    $espacio.empty().append(
        `<option value="${espacioId}">
            ${escapar(codigo)}
        </option>`
    );

    $espacio.val(espacioId).trigger('change.select2');
    $espacioReservadoId.val(espacioId);
    console.log('SELECCIÓN DE ESPACIO:', {
    espacioId: espacioId,
    espacioSeleccionado: $espacio.val(),
    espacioReservado: $espacioReservadoId.val()
});
    $('#assignment-location').text(
        `${$piso.find('option:selected').text()} · ${codigo}`
    );
    $('#assignment-status')
        .text('Reservado')
        .removeClass('inactive')
        .addClass('active');
});

    
    function consultarVehiculoPorPlaca() {
        const placa = $placa.val()
            .trim()
            .toUpperCase()
            .replace(/\s+/g, '');

        if (consultaPlaca) {
            consultaPlaca.abort();
            consultaPlaca = null;
        }

        vehiculoIdentificado = false;
        placaConsultada = '';
        vehiculoBloqueado = false;

        if (placa.length < 3) {
            return;
        }
        $placa.val(placa);
        $espaciosReservados.html(`
            <p class="text-muted">
                Consultando matrícula...
            </p>
        `);

        consultaPlaca = request({
            url: urls.vehiculo,
            method: 'GET',
            data: { placa }
        });

        consultaPlaca.done(function (response) {
            if (
                $placa.val().trim().toUpperCase().replace(/\s+/g, '') !== placa
            ) {
                return;
            }

            vehiculoIdentificado = true;
            placaConsultada = placa;
            if (response.ya_en_parqueo || (response.bloqueado && !response.reservado)) {
                vehiculoBloqueado = true;

                notify(
                    response.message || 'Este vehículo ya se encuentra en el parqueo.',
                    'warning'
                );

                return;
            }
            if (response.reservado && response.espacio) {
                vehiculoBloqueado = false;
                sincronizarCategoria('propietario', placa);
                notify(
                    'Matrícula identificada. Se seleccionará su espacio reservado.',
                    'success'
                );

                return;
            }
            vehiculoBloqueado = false;
            if (esPermanente()) {
                sincronizarCategoria('cliente');
            }

        });

        consultaPlaca.fail(function (xhr, status) {
            if (status === 'abort') {
                return;
            }

            vehiculoIdentificado = false;
            placaConsultada = '';
            vehiculoBloqueado = false;

            notify(
                xhr.responseJSON?.message ||
                'No se pudo consultar la matrícula.',
                'error'
            );
        });
    }
        
        let consultaEspacios = null;
        function cargarEspacios(espacioSeleccionado = null) {
            const pisoId = String($piso.val() || '');
            const tipo = String($tipo.val() || '');
            if (consultaEspacios) {
                consultaEspacios.abort();
                consultaEspacios = null;
            }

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

            consultaEspacios = request({
                url: urls.espacios,
                method: 'GET',
                data: {
                    piso_id: pisoId,
                    tipo: tipo
                }
            });

            consultaEspacios
                .done(function (response) {
                    
                    if (
                        String($piso.val() || '') !== pisoId ||
                        String($tipo.val() || '') !== tipo
                    ) {
                        return;
                    }

                    const espacios = response.espacios || [];

                    $espacio.empty();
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

                    $espacio.prop('disabled', espacios.length === 0);
                    if (espacioSeleccionado) {
                        const existe = espacios.some(function (espacio) {
                            return String(espacio.id) === String(espacioSeleccionado);
                        });

                        if (existe) {
                            $espacio.val(String(espacioSeleccionado));
                        }
                    }

                    actualizarAsignacion();
                })
                .fail(function (xhr, status) {
                    if (status === 'abort') return;
                    $espacio
                        .empty()
                        .append('<option value="">No se pudieron cargar los espacios</option>')
                        .prop('disabled', true);

                    notify(
                        xhr.responseJSON?.message || 'Error al consultar los espacios.',
                        'error'
                    );

                    actualizarAsignacion();
                })
                .always(function () {
                    consultaEspacios = null;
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
            if (!recepciones || !recepciones.length) {
                $tabla.html(`
                    <tr>
                        <td colspan="5" class="text-muted">
                            No se encontraron vehículos.
                        </td>
                    </tr>
                `);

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

                <td data-order="${escapar(recepcion.fecha_hora_ingreso || '')}">
                    ${formatoFecha(recepcion.fecha_hora_ingreso)}
                </td>

                <td>${escapar(recepcion.numero_ticket || '—')}</td>

                <td>
                    <span class="badge">En parqueo</span>
                </td>
            </tr>
        `;
    });

    $tabla.html(filas.join(''));
}


    function inicializarTablaRecepcion() {
        const tabla = $('#reception-vehicles-table');

        if ($.fn.DataTable.isDataTable(tabla)) {
            return tabla.DataTable();
        }

        return tabla.DataTable({
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            ordering: true,
            searching: true,
            order: [[2, 'desc']],

            columnDefs: [
                {
                    targets: [4],
                    orderable: false,
                    searchable: false
                }
            ],

            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json'
            }
        });
    }

    function actualizarEstadisticas(totalVehiculos) {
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

        Promise.all([
            Promise.all(consultas),
            request({
                url: urls.reservados,
                method: 'GET'
            })
        ])
        .then(function (resultados) {
            const resultadosDisponibles = resultados[0];
            const espaciosReservados = resultados[1].espacios || [];
            let disponibles = 0;
            let totalReservados = 0;
            const contenido = pisos.map(function (piso) {
                let lugares = '';
                let disponiblesPiso = 0;
                resultadosDisponibles
                    .filter(resultado => String(resultado.piso.id) === String(piso.id))
                    .forEach(function (resultado) {
                        resultado.espacios.forEach(function (espacio) {
                            disponibles++;
                            disponiblesPiso++;
                            lugares += `
                                <button
                                    type="button"
                                    class="space available reception-space"
                                    data-piso-id="${piso.id}"
                                    data-tipo="${resultado.tipo}"
                                    data-espacio-id="${espacio.id}"
                                    data-estado="disponible"
                                    title="${escapar(espacio.codigo)} - Disponible"
                                >
                                    <span>${resultado.tipo === 'vehiculo' ? '🚗' : '🏍️'}</span>
                                    <span class="space-code">${escapar(espacio.codigo)}</span>
                                </button>
                            `;
                        });
                    });

                const reservadosPiso = espaciosReservados.filter(function (espacio) {
                    return String(espacio.piso_id) === String(piso.id);
                });

                reservadosPiso.forEach(function (espacio) {
                    totalReservados++;

                    lugares += `
                        <button
                            type="button"
                            class="space reserved reception-space"
                            data-piso-id="${piso.id}"
                            data-tipo="${escapar(espacio.tipo)}"
                            data-espacio-id="${espacio.id}"
                            data-estado="reservado"
                            data-propietario="${escapar(espacio.propietario_nombre)}"
                            data-placa="${escapar(espacio.placa_reservada || '')}"
                            title="${escapar(espacio.codigo)} - Reservado: ${escapar(espacio.propietario_nombre)}"
                        >
                            <span>🔒</span>
                            <span class="space-code">${escapar(espacio.codigo)}</span>
                            <small>${escapar(espacio.propietario_nombre)}</small>
                        </button>
                    `;
                });

                const cantidadReservados = reservadosPiso.length;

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
                                        ${disponiblesPiso} disponibles ·
                                        ${cantidadReservados} reservados
                                    </p>
                                </div>
                            </div>

                            <div class="floor-stats">
                                <div class="stat-box available">
                                    <span class="stat-number">${disponiblesPiso}</span>
                                    <span class="stat-label">Disponibles</span>
                                </div>
                                <div class="stat-box">
                                    <span class="stat-number">${cantidadReservados}</span>
                                    <span class="stat-label">Reservados</span>
                                </div>
                            </div>
                        </div>

                        <div class="reception-spaces-grid">
                            ${lugares || `
                                <div class="empty-floor">
                                    <p class="mb-0 text-muted">
                                        No hay espacios registrados para mostrar.
                                    </p>
                                </div>
                            `}
                        </div>
                    </section>
                `;
            });

            $('#stat-available').text(disponibles);
            $('#parking-capacity').text(
                `${disponibles} espacios disponibles · ${totalReservados} reservados`
            );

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
        const $item = $(this);

        const pisoId = String($item.data('piso-id'));
        const tipo = $item.data('tipo');
        const espacioId = String($item.data('espacio-id'));
        const estado = $item.data('estado');
        const categoria = $('input[name="categoria_parqueo"]:checked').val();

        if (vehiculoBloqueado) {
            notify(
                'No se puede seleccionar un espacio para este vehículo.',
                'warning'
            );
            return;
        }

        if (categoria === 'propietario') {
            if (estado !== 'reservado') {
                notify(
                    'Debes seleccionar un espacio reservado para propietarios.',
                    'warning'
                );
                return;
            }

            $('.reception-space').removeClass('selected');
            $item.addClass('selected');
            $tipo.val(tipo).trigger('change.select2');
            $piso.val(pisoId).trigger('change.select2');
            $espacio.empty().append(
                `<option value="${espacioId}">
                    ${escapar($item.find('.space-code').text())}
                </option>`
            );

            $espacio.val(espacioId).prop('disabled', false);
            $espacioReservadoId.val(espacioId);
            $('#assignment-location').text(
                `${$piso.find('option:selected').text()} · ${$item.find('.space-code').text()}`
            );

            $('#assignment-status')
                .text('Reservado')
                .removeClass('inactive')
                .addClass('active');
            return;
        }

        if (estado !== 'disponible') {
            notify(
                'Este espacio no está disponible. Selecciona uno libre.',
                'warning'
            );
            return;
        }

        const placaActual = $placa.val()
    .trim()
    .toUpperCase()
    .replace(/\s+/g, '');

const consultaVigente =
    placaActual.length >= 3 &&
    vehiculoIdentificado &&
    placaActual === placaConsultada;

if (
    consultaVigente &&
    $tipo.val() &&
    $tipo.val() !== tipo
) {
    notify(
        'El espacio no corresponde al tipo de vehículo registrado.',
        'warning'
    );
    return;
}

        $('.reception-space').removeClass('selected');
        $item.addClass('selected');
        $espacioReservadoId.val('');
        $tipo.val(tipo).trigger('change.select2');
        $piso.val(pisoId).trigger('change.select2');

        cargarEspacios(espacioId);
        }
    );
    
            $tipo.on('change', function () {
                cargarEspacios();
            });

            $piso.on('change', function () {
                cargarEspacios();
            });

        $placa.on('input', function () {
    const placa = $(this).val()
        .trim()
        .toUpperCase()
        .replace(/\s+/g, '');

    if (placa.length === 0) {
        // Cancelar consulta pendiente.
        if (consultaPlaca) {
            consultaPlaca.abort();
            consultaPlaca = null;
        }

        // Restablecer identificación del vehículo.
        vehiculoIdentificado = false;
        placaConsultada = '';
        vehiculoBloqueado = false;

        // Limpiar también el tipo del vehículo anterior.
        $tipo.val('').trigger('change.select2');

        // Quitar selección anterior del mapa.
        $('.reception-space').removeClass('selected');

        // Limpiar piso y espacio.
        limpiarAsignacion();

        $espaciosReservados.html(`
            <p class="text-muted">
                Ingresa una matrícula para consultar el vehículo.
            </p>
        `);

        return;
    }
});

$placa.on('blur', function () {
    if (esPermanente()) return;

    consultarVehiculoPorPlaca();
});

        $espacio.on('change', function () {
            actualizarAsignacion();
            const espacioId = String($espacio.val() || '');
            $('.reception-space').removeClass('selected');
            if (espacioId) {
                $(`.reception-space[data-espacio-id="${espacioId}"]`)
                    .addClass('selected');
            }
        });

             
    $form.on('submit', function (e) {
        e.preventDefault();
        const placaActual = $placa.val()
            .trim()
            .toUpperCase()
            .replace(/\s+/g, '');
        const categoriaActual = $('input[name="categoria_parqueo"]:checked').val();

    if (['cliente', 'administrativo'].includes(categoriaActual)) {
        if (!placaActual) {
            notify('Ingresa la matrícula del vehículo.', 'warning');
            return;
        }

        if (placaActual !== placaConsultada || !vehiculoIdentificado) {
            notify(
                'Espera a que termine la consulta de la matrícula.',
                'warning'
            );
            return;
        }
    }

    if (categoriaActual === 'propietario') {
        if (!placaActual) {
            notify('Ingresa la matrícula del vehículo.', 'warning');
            return;
        }
        const espacioSeleccionado = String($espacio.val() || '');
        const espacioEnMapa = $('#reception-parking-map')
            .find('.reception-space')
            .filter(function () {
                return String($(this).data('espacio-id')) === espacioSeleccionado;
            });
        const esEspacioReservado =
            espacioSeleccionado !== '' &&
            espacioEnMapa.length > 0 &&
            espacioEnMapa.attr('data-estado') === 'reservado';
        if (!esEspacioReservado) {
            notify(
                'Selecciona un espacio reservado en el mapa.',
                'warning'
            );
            return;
        }
    }
        if (vehiculoBloqueado) {
            notify(
                'No se puede registrar el ingreso. Verifica el estado del vehículo o su espacio.',
                'warning'
            );
            return;
        }
        if (!$espacio.val()) {
            notify('Selecciona un espacio disponible.', 'warning');
            return;
        }

        const $boton = $('#entry-submit');
        $boton.prop('disabled', true);

        request({
            url: urls.guardar,
            method: 'POST',
            data: $form.serialize() +
                `&placa=${encodeURIComponent(placaActual)}` +
                `&tipo=${encodeURIComponent($tipo.val())}` +
                `&categoria_parqueo=${encodeURIComponent(categoriaActual)}` +
                `&piso_id=${encodeURIComponent($piso.val())}` +
                `&espacio_id=${encodeURIComponent($espacio.val())}`
        })
        .done(function (response) {
            const ticket = response.ticket || {};

            const datosTicket = {
                placa: placaActual,
                numero: ticket.numero || '—',
                fecha: formatoFecha(
                    ticket.fecha_hora_ingreso || ticket.fecha || new Date()
                ),
                ubicacion: `${$piso.find('option:selected').text()} · ${$espacio.find('option:selected').text()}`,
                tipo: $tipo.val() === 'motocicleta'
                    ? 'Motocicleta'
                    : 'Automóvil',
                categoria: {
                    cliente: 'Cliente',
                    propietario: 'Propietario',
                    administrativo: 'Administrativo'
                }[categoriaActual] || 'Desconocido'
            };

            notify(
                response.message || 'Ingreso registrado correctamente.',
                'success'
            );

            $form[0].reset();

            vehiculoIdentificado = false;
            placaConsultada = '';
            vehiculoBloqueado = false;

            sincronizarCategoria('cliente');

            $tipo.prop('disabled', false);
            $('input[name="categoria_parqueo"]').prop('disabled', false);
            $piso.prop('disabled', false);
            $espacioReservadoId.val('');
            $panelReservados.prop('hidden', true);

            limpiarAsignacion();
            cargarDatos();

            
const $ticketModal = window.Parqueo.openModal('ticket');

if ($ticketModal) {
    $ticketModal.find('#ticket-placa').text(datosTicket.placa);
    $ticketModal.find('#ticket-numero').text(datosTicket.numero);
    $ticketModal.find('#ticket-fecha').text(datosTicket.fecha);
    $ticketModal.find('#ticket-ubicacion').text(datosTicket.ubicacion);
    $ticketModal.find('#ticket-tipo').text(datosTicket.tipo);
    $ticketModal.find('#ticket-categoria').text(datosTicket.categoria);
}

// Impresión automática mediante QZ Tray.
if (window.Impresora) {
    window.Impresora.imprimirIngreso(datosTicket)
        .then(function () {
            notify('Ticket de ingreso enviado a la impresora.', 'success');
        })
        .catch(function (error) {
            console.error('Error al imprimir ticket de ingreso:', error);

            notify(
                'El ingreso se registró, pero no se pudo imprimir: ' +
                (error.message || 'Error de impresión.'),
                'warning'
            );
        });
} else {
    notify('El ingreso se registró, pero no se cargó el módulo de impresión.', 'warning');
}

        })
        .fail(mostrarErrores)
        .always(function () {
            $boton.prop('disabled', false);
        });
    });

        const categoriaInicial = $('input[name="categoria_parqueo"]:checked').val() || 'cliente';
        sincronizarCategoria(categoriaInicial);
        cargarDatos();



    // Impresión directa del ticket de ingreso con QZ Tray.
$(document).on('click', '#ticket-print-button', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const $boton = $(this);

    if (!window.Impresora) {
        notify('No se cargó el módulo de impresión.', 'error');
        return;
    }

    $boton.prop('disabled', true).text('Imprimiendo...');

    window.Impresora.imprimirElemento('#ticket-print')
        .then(function () {
            notify('Ticket enviado a la impresora.', 'success');
        })
        .catch(function (error) {
            console.error('Error de impresión:', error);
            notify(
                error.message || 'No se pudo imprimir el ticket.',
                'error'
            );
        })
        .finally(function () {
            $boton.prop('disabled', false).text('Imprimir');
        });
});



$(document).on('click', '#ticket-salida-print-button', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const $boton = $(this);

    $boton.prop('disabled', true).text('Imprimiendo...');

    window.Impresora.imprimirElemento('#ticket-salida-print')
        .then(function () {
            notify('Ticket de salida enviado a la impresora.', 'success');
        })
        .catch(function (error) {
            console.error('Error de impresión:', error);
            notify(
                error.message || 'No se pudo imprimir el ticket de salida.',
                'error'
            );
        })
        .finally(function () {
            $boton.prop('disabled', false).text('Imprimir');
        });
});
    
    });

})(jQuery);

