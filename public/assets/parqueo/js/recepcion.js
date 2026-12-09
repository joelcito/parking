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
        let paginaActual = 1;
let ultimaPagina = 1;
let temporizadorBusqueda = null;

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
function sincronizarCategoria(valor) {
    $(`input[name="categoria_parqueo"][value="${valor}"]`)
        .prop('checked', true);

    const propietario = valor === 'propietario';

    $camposTemporales.toggle(!propietario);

    if (propietario) {
        $panelReservados.removeAttr('hidden');
        cargarEspaciosReservados();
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

        function cargarDatos(pagina = 1) {
    request({
        url: urls.datos,
        method: 'GET',
        data: {
            page: pagina,
            search: $('#vehicle-search').val().trim(),
            per_page: $('#vehicle-per-page').val() || 5
        }
    })
    .done(function (response) {
        pisos = response.pisos || [];
actualizarEstadisticas(response.total_vehiculos || 0);
        const paginacion = response.paginacion || {};

        paginaActual = paginacion.pagina_actual || 1;
        ultimaPagina = paginacion.ultima_pagina || 1;

        cargarPisos();

        mostrarRecepciones(response.recepciones || []);

        actualizarPaginacion(paginacion);

        // Conserva aquí la actualización de disponibilidad.
        cargarDisponibilidadGeneral();

        // No cambies todavía actualizarEstadisticas().
        // Necesitamos revisar su implementación para no alterar sus cálculos.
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



function actualizarPaginacion(datos) {
    const $paginacion = $('#reception-pagination');

    const actual = datos.pagina_actual || 1;
    const ultima = datos.ultima_pagina || 1;
    const desde = datos.desde || 0;
    const hasta = datos.hasta || 0;
    const total = datos.total || 0;

    $('#reception-record-count').text(
        total > 0
            ? `Mostrando ${desde} a ${hasta} de ${total} registros`
            : '0 registros'
    );

    if (ultima <= 1) {
        $paginacion.empty();
        return;
    }

    let paginas = [];

    for (let i = 1; i <= ultima; i++) {
        if (
            i === 1 ||
            i === ultima ||
            Math.abs(i - actual) <= 1
        ) {
            paginas.push(i);
        }
    }

    let html = `
        <button type="button"
            class="pagination-button"
            data-page="${actual - 1}"
            ${actual === 1 ? 'disabled' : ''}>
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
                class="pagination-button ${pagina === actual ? 'active' : ''}"
                data-page="${pagina}">
                ${pagina}
            </button>
        `;

        anterior = pagina;
    });

    html += `
        <button type="button"
            class="pagination-button"
            data-page="${actual + 1}"
            ${actual === ultima ? 'disabled' : ''}>
            Siguiente
        </button>
    `;

    $paginacion.html(html);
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


function cargarEspaciosReservados() {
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

        // Al salir del flujo de propietario, habilitar los campos.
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

    $espaciosReservados.find('.reserved-space-option')
        .removeClass('selected');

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
            }

            // Reiniciar únicamente el estado de identificación.
vehiculoIdentificado = false;
placaConsultada = '';
vehiculoBloqueado = false;

// No limpiar piso, espacio ni placa.
// Solo limpiar asignaciones anteriores cuando corresponda.
if (esPermanente()) {
    $piso.prop('disabled', false);
    $espacio.prop('disabled', false);
    $piso.val('').trigger('change.select2');
    $espacio.empty()
        .append('<option value="">Selecciona un espacio</option>');
}

$espaciosReservados.html(`
    <p class="text-muted">
        Consultando asignación del vehículo...
    </p>
`);
           

           // limpiarAsignacion();

            if (placa.length < 3) return;

            $placa.val(placa);

            consultaPlaca = request({
                url: urls.vehiculo,
                method: 'GET',
                data: { placa }
            });

            consultaPlaca
                .done(function (response) {
                    if ($placa.val().trim().toUpperCase().replace(/\s+/g, '') !== placa) {
                        return;
                    }

                    vehiculoIdentificado = true;
                    placaConsultada = placa;

                   if (!response.existe) {
    if (esPermanente()) {
        vehiculoBloqueado = true;

        $espaciosReservados.html(`
            <p class="text-warning">
                Este vehículo todavía no está registrado.
                Regístralo y asígnale un espacio permanente antes de ingresar.
            </p>
        `);

        notify(
            'Los ingresos de propietario y administrativo requieren un vehículo registrado con asignación permanente.',
            'warning'
        );

        return;
    }

    // Cliente nuevo: permitir registrar directamente.
    vehiculoIdentificado = true;
    placaConsultada = placa;
    vehiculoBloqueado = false;

    notify(
        'Vehículo nuevo. Se registrará automáticamente al confirmar el ingreso.',
        'info'
    );

    return;
}


                    const auto = response.auto;

                    $tipo.val(auto.tipo).trigger('change.select2');
sincronizarCategoria(auto.categoria_parqueo);

                    if (response.ya_en_parqueo) {
                        vehiculoBloqueado = true;

                        notify(
                            'Este vehículo ya se encuentra en el parqueo.',
                            'warning'
                        );
                        return;
                    }

                    const asignacion = response.asignacion_permanente;

if (esPermanente()) {
    $tipo.prop('disabled', true);
    $('input[name="categoria_parqueo"]').prop('disabled', true);
    $piso.prop('disabled', true);
    $espacio.prop('disabled', true);

    if (!asignacion) {
        vehiculoBloqueado = true;

        $espaciosReservados.html(`
            <p class="text-warning">
                Este vehículo no tiene una asignación permanente activa.
                Debes asignarle un espacio antes de registrar su ingreso.
            </p>
        `);

        actualizarAsignacion();

        notify(
            'El vehículo no tiene un espacio permanente asignado.',
            'warning'
        );
        return;
    }

    if (asignacion.estado !== 'reservado') {
        vehiculoBloqueado = true;

        $espaciosReservados.html(`
            <p class="text-warning">
                El espacio asignado no se encuentra reservado.
                Verifica su estado antes de registrar el ingreso.
            </p>
        `);

        notify(
            'El espacio permanente de este vehículo no está reservado.',
            'warning'
        );
        return;
    }

    $piso.val(String(asignacion.piso_id)).trigger('change.select2');

    $espacio.empty().append(
        `<option value="${asignacion.espacio_id}">
            ${escapar(asignacion.codigo)}
        </option>`
    );

    $espacio.val(String(asignacion.espacio_id));

    $espacioReservadoId.val(asignacion.espacio_id);

    $espaciosReservados.html(`
        <div class="reserved-space-item">
            <strong>${escapar(asignacion.piso)}</strong>
            <p>Lugar ${escapar(asignacion.codigo)}</p>
            <span class="badge active">Asignación permanente</span>
        </div>
    `);

    $('#assignment-location').text(
        `${asignacion.piso} · Lugar ${asignacion.codigo}`
    );

    $('#assignment-status')
        .text('Reservado')
        .removeClass('inactive')
        .addClass('active');

} else {
    $tipo.prop('disabled', false);
    $('input[name="categoria_parqueo"]').prop('disabled', false);
    $piso.prop('disabled', false);
    $espacio.prop('disabled', false);

    limpiarAsignacion();
}
                    
                })
                .fail(function (xhr, status) {
                    if (status === 'abort') return;

                    vehiculoIdentificado = false;
                    placaConsultada = '';

                    notify(
                        xhr.responseJSON?.message || 'No se pudo consultar el vehículo.',
                        'error'
                    );
                });
        }

        
        let consultaEspacios = null;

        function cargarEspacios(espacioSeleccionado = null) {
            const pisoId = String($piso.val() || '');
            const tipo = String($tipo.val() || '');

            // Cancelar una consulta anterior para evitar respuestas cruzadas.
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
                    // Ignorar respuestas que ya no corresponden a la selección actual.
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
    if (!recepciones.length) {
        $tabla.html(`
            <tr>
                <td colspan="6" class="text-muted">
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
                <td>${formatoFecha(recepcion.fecha_hora_ingreso)}</td>
                <td>${escapar(recepcion.numero_ticket || '—')}</td>
                <td>
                    <span class="badge">En parqueo</span>
                </td>
                
            </tr>
        `;
    });

    $tabla.html(filas.join(''));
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

        // Propietario: solamente puede seleccionar espacios reservados.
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

        // Cliente: solamente puede seleccionar espacios disponibles.
        if (estado !== 'disponible') {
            notify(
                'Este espacio no está disponible. Selecciona uno libre.',
                'warning'
            );
            return;
        }

        if (
            vehiculoIdentificado &&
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
   
        // Cambios en tipo de vehículo y piso.
       // Cambios manuales en tipo de vehículo y piso.
        $tipo.on('change', function () {
            cargarEspacios();
        });

        $piso.on('change', function () {
            cargarEspacios();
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

        
// Buscar en todos los registros del servidor.
$('#vehicle-search').on('input', function () {
    clearTimeout(temporizadorBusqueda);

    temporizadorBusqueda = setTimeout(function () {
        cargarDatos(1);
    }, 350);
});

// Cambiar cantidad de registros.
$('#vehicle-per-page').on('change', function () {
    cargarDatos(1);
});

// Navegar entre páginas.
$(document).on('click', '#reception-pagination [data-page]', function () {
    const pagina = Number($(this).data('page'));

    if (
        !pagina ||
        pagina < 1 ||
        pagina > ultimaPagina ||
        pagina === paginaActual
    ) {
        return;
    }

    cargarDatos(pagina);
});
        
// Registrar ingreso.
$form.on('submit', function (e) {
    e.preventDefault();

    const placaActual = $placa.val()
        .trim()
        .toUpperCase()
        .replace(/\s+/g, '');

    const categoriaActual =
        $('input[name="categoria_parqueo"]:checked').val();

    // Cliente: conserva la consulta previa de matrícula.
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

    // Propietario: no consulta ni compara la placa reservada.
   // Propietario: validar que el espacio seleccionado esté reservado.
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
    })
    .fail(mostrarErrores)
    .always(function () {
        $boton.prop('disabled', false);
    });
});

               // Inicializar la interfaz según la categoría seleccionada.
        const categoriaInicial =
            $('input[name="categoria_parqueo"]:checked').val() || 'cliente';

        sincronizarCategoria(categoriaInicial);

        cargarDatos();
    });
})(jQuery);
