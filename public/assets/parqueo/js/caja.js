$(document).ready(function () {

    const config = window.CajaConfig;
    let saldoEsperadoCierre = 0;

    if (!config) {
        console.error('No se encontró la configuración del módulo Caja.');
        return;
    }

    const formatoMoneda = (valor) => {
        return 'Bs ' + Number(valor || 0).toLocaleString('es-BO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    function consultarCaja() {

        $('#panel-sin-caja').hide();
        $('#panel-caja-abierta').hide();
        $('#btn-cerrar-caja').hide();

        $('#caja-notice')
            .text('Consultando el estado de caja...')
            .show();

        $.ajax({
            url: config.actual,
            method: 'GET',
            dataType: 'json',

            success: function (respuesta) {

                $('#caja-notice').hide();
                if (!respuesta.caja) {
                    $('#panel-sin-caja').show();
                    return;
                }
                const caja = respuesta.caja;
                const totales = respuesta.totales;
                saldoEsperadoCierre = Number(totales.saldo_esperado || 0);
                $('#panel-sin-caja').hide();
                $('#panel-caja-abierta').show();
                $('#btn-cerrar-caja').show();
                $('#caja-estado').text('Abierta');
                const usuario = caja.usuario_apertura;

                const responsable = usuario
                    ? [
                        usuario.nombres,
                        usuario.ap_paterno,
                        usuario.ap_materno
                    ].filter(Boolean).join(' ')
                    : '--';

                $('#caja-responsable').text(
                    'Responsable: ' + (responsable || '--')
                );

                $('#caja-fondo').text(
                    formatoMoneda(totales.fondo_inicial)
                );

               $('#caja-fecha-apertura').text(
                    caja.fecha_apertura
                        ? new Date(caja.fecha_apertura).toLocaleString('es-BO')
                        : '--'
                );

                $('#caja-efectivo').text(
                    formatoMoneda(totales.efectivo)
                );

                $('#caja-saldo-esperado').text(
                    formatoMoneda(totales.saldo_esperado)
                );

                $('#resumen-efectivo').text(
                    formatoMoneda(totales.efectivo)
                );

                $('#resumen-tarjeta').text(
                    formatoMoneda(totales.tarjeta)
                );

                $('#resumen-transferencia').text(
                    formatoMoneda(totales.transferencia)
                );

                $('#resumen-otros').text(
                    formatoMoneda(totales.otros)
                );

                $('#resumen-total').text(
                    formatoMoneda(totales.total_recaudado)
                );
            },

            error: function (xhr) {

                console.error('Error al consultar caja:', xhr.responseText);

                $('#panel-sin-caja').hide();
                $('#panel-caja-abierta').hide();
                $('#btn-cerrar-caja').hide();

                $('#caja-notice')
                    .text('No se pudo consultar el estado de caja.')
                    .show();
            }
        });
    }


    function cargarHistorialCajas() {

    const $tbody = $('#caja-historial-body');

    $.ajax({
        url: config.historial,
        method: 'GET',
        dataType: 'json',

        success: function (respuesta) {

            $tbody.empty();

            if (!respuesta.cajas || respuesta.cajas.length === 0) {
                $tbody.append(`
                    <tr>
                        <td colspan="9" class="text-center">
                            Todavía no existen cajas registradas.
                        </td>
                    </tr>
                `);
                return;
            }

            respuesta.cajas.forEach(function (caja) {

                function nombreCompleto(usuario) {
                    if (!usuario) return '--';

                    return [
                        usuario.nombres,
                        usuario.ap_paterno,
                        usuario.ap_materno
                    ].filter(Boolean).join(' ') || '--';
                }

                const responsableApertura = nombreCompleto(caja.usuario_apertura);
                const responsableCierre = nombreCompleto(caja.usuario_cierre);

                const fechaApertura = caja.fecha_apertura
                    ? new Date(caja.fecha_apertura).toLocaleString('es-BO')
                    : '--';

                const fechaCierre = caja.fecha_cierre
                    ? new Date(caja.fecha_cierre).toLocaleString('es-BO')
                    : '--';

                const estado = caja.estado === 'abierta'
                    ? 'Abierta'
                    : 'Cerrada';

                const $fila = $('<tr>');

                const columnas = [
                    fechaApertura,
                    fechaCierre,
                    responsableApertura,
                    responsableCierre,
                    formatoMoneda(caja.fondo_inicial),
                    formatoMoneda(caja.total_recaudado),
                    caja.efectivo_contado !== null
                        ? formatoMoneda(caja.efectivo_contado)
                        : '--',
                    caja.diferencia !== null
                        ? formatoMoneda(caja.diferencia)
                        : '--',
                    estado
                ];

                columnas.forEach(function (valor) {
                    $('<td>').text(valor).appendTo($fila);
                });

                $tbody.append($fila);
            });
        },

        error: function (xhr) {
            console.error('Error al cargar historial:', xhr.responseText);

            $tbody.html(`
                <tr>
                    <td colspan="9" class="text-center">
                        No se pudo cargar el historial de cajas.
                    </td>
                </tr>
            `);
        }
    });
}


function actualizarVistaCaja() {
    consultarCaja();
    cargarHistorialCajas();
}



// Abrir modal de cierre.
$(document).on('click.caja', '#btn-cerrar-caja', function (e) {
    e.preventDefault();
    const $modal = window.Parqueo.openModal('cash-close');
    if (!$modal) {
        console.error('No se pudo abrir el modal de cierre.');
        return;
    }
    $.ajax({
        url: config.actual,
        method: 'GET',
        dataType: 'json',
        success: function (respuesta) {
            if (!respuesta.caja) {
                Swal.fire(
                    'Caja no disponible',
                    'No existe una caja abierta.',
                    'warning'
                );

                window.Parqueo.closeModal();
                actualizarVistaCaja();
                return;
            }

            const totales = respuesta.totales;
            saldoEsperadoCierre = Number(
                totales.saldo_esperado || 0
            );
            $modal.find('#cierre-fondo').text(formatoMoneda(totales.fondo_inicial));
            $modal.find('#cierre-total-recaudado').text(formatoMoneda(totales.total_recaudado));
            $modal.find('#cierre-saldo-esperado').text(
                formatoMoneda(totales.saldo_esperado)
            );

            $modal.find('#cash-count').val('');
            $modal.find('#cash-note').val('');
            $modal.find('#cierre-diferencia').text(
                formatoMoneda(0)
            );
        },

        error: function (xhr) {
            console.error(
                'Error al preparar el cierre:',
                xhr.responseText
            );

            Swal.fire(
                'Error',
                'No se pudieron consultar los importes de la caja.',
                'error'
            );

            window.Parqueo.closeModal();
        }
    });
});

$(document).on('input.caja', '#cash-count', function () {
    const efectivoContado = Number($(this).val() || 0);
    const diferencia = efectivoContado - saldoEsperadoCierre;

    $('#cierre-diferencia').text(formatoMoneda(diferencia));
});


$(document).on('submit.caja', '#cash-form', function (e) {
    e.preventDefault();
    const $form = $(this);
    const boton = $form.find('#btn-confirmar-cierre');
    const datos = {
        efectivo_contado: $('#cash-count').val(),
        observaciones_cierre: $('#cash-note').val()
    };

    Swal.fire({
        title: '¿Confirmar cierre de caja?',
        text: 'Una vez cerrada, esta caja no podrá recibir nuevos cobros.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, cerrar caja',
        cancelButtonText: 'Cancelar'
    }).then(function (resultado) {

        if (!resultado.isConfirmed) {
            return;
        }

        boton.prop('disabled', true);

        $.ajax({
            url: config.cerrar,
            method: 'POST',
            data: datos,
            headers: {
                'X-CSRF-TOKEN': config.csrf
            },

            success: function (respuesta) {
                window.Parqueo.closeModal();

                actualizarVistaCaja();

                Swal.fire({
                    icon: 'success',
                    title: 'Caja cerrada',
                    text: respuesta.message
                });
            },

            error: function (xhr) {
                let mensaje = 'No se pudo cerrar la caja.';

                if (xhr.responseJSON?.message) {
                    mensaje = xhr.responseJSON.message;
                }

                if (xhr.responseJSON?.errors) {
                    mensaje = Object.values(xhr.responseJSON.errors)
                        .flat()
                        .join('\n');
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: mensaje
                });
            },

            complete: function () {
                boton.prop('disabled', false);
            }
        });
    });
});
    
    $('#form-abrir-caja').on('submit', function (e) {
        e.preventDefault();
        const boton = $('#btn-abrir-caja');
        const datos = {
            fondo_inicial: $('#fondo-inicial').val(),
            observaciones_apertura: $('#observaciones-apertura').val()
        };

        Swal.fire({
            title: '¿Abrir caja?',
            text: 'Se registrará el fondo inicial del turno.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, abrir caja',
            cancelButtonText: 'Cancelar'
        }).then((resultado) => {

            if (!resultado.isConfirmed) {
                return;
            }
            boton.prop('disabled', true);
            $.ajax({
                url: config.abrir,
                method: 'POST',
                data: datos,
                headers: {
                    'X-CSRF-TOKEN': config.csrf
                },

                success: function (respuesta) {
                    $('#form-abrir-caja')[0].reset();

                    actualizarVistaCaja();

                    Swal.fire({
                        icon: 'success',
                        title: 'Caja abierta',
                        text: respuesta.message
                    });
                },

                error: function (xhr) {
                    let mensaje = 'No se pudo abrir la caja.';
                    if (xhr.responseJSON?.message) {
                        mensaje = xhr.responseJSON.message;
                    }
                    if (xhr.responseJSON?.errors) {
                        mensaje = Object.values(xhr.responseJSON.errors)
                            .flat()
                            .join('\n');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: mensaje
                    });
                },

                complete: function () {
                    boton.prop('disabled', false);
                }
            });
        });
    });

actualizarVistaCaja();

});