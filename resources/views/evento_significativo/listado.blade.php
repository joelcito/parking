@extends('layouts.app')

@section('css')
    <style>
        #mensaje-evento:empty { display: none; }
        #mensaje-evento { padding: 12px 16px; border-radius: 6px; border-left: 4px solid currentColor; font-weight: 600; line-height: 1.5; background: #f1f5f9; color: #475569; }
        #mensaje-evento[data-estado="exito"] { background: #e6f6ed; color: #11643f; }
        #mensaje-evento[data-estado="pendiente_validacion"] { background: #fff7e6; color: #80520a; }
        #mensaje-evento[data-estado="error"], #mensaje-evento[data-estado="observado"], #form-evento .aviso[role="alert"] { background: #ffeded; color: #a61b1b; }
        .observaciones-siat summary { cursor: pointer; color: #985000; font-weight: bold; white-space: nowrap; }
        .observaciones-siat[open] { width: min(320px, 65vw); white-space: normal; overflow-wrap: anywhere; text-align: left; }
        .observaciones-siat p { margin: 6px 0; padding: 8px; background: #fff7e6; color: #80520a; border-radius: 6px; }
        #modal .modal-dialog:has(#form-evento) { max-width: 800px; margin-inline: auto; width: calc(100% - 32px); }
        #form-evento .form-row > div { min-width: 0; }
        #form-evento select { text-overflow: ellipsis; }
        #form-evento .form-row { margin-bottom: 0; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        #form-evento textarea { resize: vertical; font: inherit; margin-bottom: 0; }
        #form-evento .modal-actions { justify-content: flex-end; flex-wrap: wrap; }
        #form-evento .aviso { background: #fff7e6; color: #80520a; padding: 10px 12px; border-radius: 6px; margin: 0 0 16px; }
        #form-evento .detalle { display: flex; justify-content: space-between; align-items: center; }
        #form-evento small { color: var(--muted); }
        @media (max-width: 560px) {
            #form-evento .form-row { grid-template-columns: 1fr; gap: 0; }
        }
    </style>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Eventos significativos',
        'description' => 'Registra las interrupciones del servicio en tu sucursal y punto de venta.',
    ])
    <section class="card" id="eventos">
        <div class="card-body">
            <button type="button" class="button primary" id="nuevo-evento" disabled>Nuevo evento</button>
            <button type="button" class="button" id="actualizar-eventos">Actualizar</button>
            <p role="status" id="mensaje-evento"></p>
            <div id="listado-eventos"></div>
        </div>
    </section>
@endsection

@section('modals')
    <template id="demo-evento">
        <div class="modal-header">
            <h2>Nuevo evento significativo</h2>
            <button class="close" type="button" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <form id="form-evento" class="modal-body" action="{{ route('evento_significativo.guardar') }}" method="post">
            <input type="hidden" name="id">
            <div class="form-row">
                <div>
                    <label for="motivo">Motivo del evento</label>
                    <select id="motivo" name="siat_evento_significativo_id" required>
                        <option value="">Selecciona un motivo</option>
                        @foreach ($motivos as $motivo)
                            <option value="{{ $motivo->id }}">{{ $motivo->codigo_clasificador }} · {{ $motivo->descripcion }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cufd">CUFD del evento</label>
                    <select id="cufd" name="cufd_evento_id" required></select>
                </div>
            </div>
            @if ($motivos->isEmpty())
                <p class="aviso"><a href="{{ route('sincronizacion.listado') }}">Sincroniza los motivos del SIAT</a> para registrar un evento.</p>
            @endif

            <p class="aviso" id="aviso-cufd" hidden>No hay un CUFD disponible para este punto de venta. Verifica su vigencia y actualiza el listado.</p>

            <div class="form-row">
                <div>
                    <label for="inicio">Fecha y hora de inicio</label>
                    <input class="input" id="inicio" name="fecha_ini_evento" type="datetime-local" step="1" required>
                </div>
                <div>
                    <label for="fin">Fecha y hora de fin</label>
                    <input class="input" id="fin" name="fecha_fin_evento" type="datetime-local" step="1" required>
                </div>
            </div>
            <div class="detalle">
                <label for="descripcion">Descripción</label>
                <small id="contador-evento"></small>
            </div>
            <textarea class="input" id="descripcion" name="descripcion" rows="3" maxlength="255"
                placeholder="Describe qué ocurrió y cómo afectó a la facturación." required></textarea>
            <p>Revisa el horario de la jornada. Al registrar se solicitará un nuevo CUFD y se enviarán las facturas pendientes del CUFD y período seleccionados.</p>
            <p class="aviso" role="alert" hidden></p>
            <div class="modal-actions">
                <button class="button" type="button" data-action="close">Cancelar</button>
                <button class="button primary" type="submit">Registrar y enviar</button>
            </div>
        </form>
    </template>
@endsection

@section('js')
    <script>
        $(function () {
            const modulo = $('#eventos');
            const listado = $('#listado-eventos');
            const mensaje = $('#mensaje-evento');
            const headers = {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json'};

            async function ajaxListado() {
                const respuesta = await $.ajax({url: @js(route('evento_significativo.ajaxListado')), method: 'POST', headers});
                const tabla = listado.find('table')[0];
                if (tabla && $.fn.dataTable.isDataTable(tabla)) {
                    $(tabla).DataTable().destroy();
                }
                listado.html(respuesta.listado);
                Parqueo.initWidgets(listado);
            }

            async function ejecutar(url, method, data, formulario) {
                modulo.find('button').prop('disabled', true);
                mensaje.removeAttr('data-estado').text('Procesando…');
                let resultado = '';
                let estado = 'exito';
                try {
                    if (url) {
                        const respuesta = await $.ajax({url, method, data, headers});
                        resultado = respuesta.message;
                        if (['observado', 'pendiente_validacion'].includes(respuesta.estado)) {
                            estado = respuesta.estado;
                        }
                        if (formulario?.isConnected) Parqueo.closeModal();
                    }
                } catch (error) {
                    estado = 'error';
                    resultado = error.responseJSON?.message || 'No se pudo confirmar la operación. Revisa el listado.';
                    if (formulario?.isConnected && error.responseJSON?.evento_id) {
                        Parqueo.closeModal();
                    } else if (formulario?.isConnected) {
                        $(formulario).find('[role="alert"]').text(resultado).prop('hidden', false);
                        $(formulario).find(':submit').prop('disabled', false);
                        modulo.find('button').prop('disabled', false);
                        mensaje.empty();
                        return;
                    }
                }
                try {
                    await ajaxListado();
                    mensaje.attr('data-estado', estado).text(resultado);
                } catch (error) {
                    mensaje.attr('data-estado', 'error').text(resultado + ' ' + (error.responseJSON?.message || 'No se pudo actualizar el listado.'));
                } finally {
                    modulo.find('button').prop('disabled', false);
                    $('#nuevo-evento').prop('disabled', !listado.find('template').length);
                }
            }

            modulo.on('click', '#nuevo-evento, [data-editar]', function () {
                const modal = Parqueo.openModal('evento');
                const formulario = modal.find('#form-evento');
                const datos = $(this).data('editar');
                const cufd = formulario.find('#cufd').html(listado.find('template').html());
                const sinCufd = cufd.find('option').length < 2;
                cufd.prop('disabled', sinCufd);
                formulario.find('#aviso-cufd').prop('hidden', !sinCufd);
                formulario.find(':submit').prop('disabled', sinCufd || formulario.find('#motivo option').length < 2);

                if (datos) {
                    modal.find('h2').text('Editar evento significativo');
                    for (const [campo, valor] of Object.entries(datos)) {
                        formulario.find('[name="' + campo + '"]').val(campo.startsWith('fecha_') ? valor.replace(' ', 'T') : valor);
                    }
                    if (!cufd.val()) cufd.val('');
                } else {
                    const formato = new Intl.DateTimeFormat('sv-SE', {
                        timeZone: @js(config('app.timezone')),
                        year: 'numeric', month: '2-digit', day: '2-digit',
                        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
                    });
                    const ahora = Date.now();
                    const inicio = formulario.find('#inicio');
                    const inicial = formato.format(ahora - 60000).replace(' ', 'T');
                    const conPendientes = cufd.find('option[data-inicio!=""][data-inicio]');
                    if (conPendientes.length === 1) cufd.val(conPendientes.val());
                    cufd.on('change', function () {
                        const primera = this.selectedOptions[0]?.dataset.inicio;
                        inicio.val(primera ? primera.replace(' ', 'T') : inicial).trigger('input');
                    }).trigger('change');
                    formulario.find('#fin').val(formato.format(ahora).replace(' ', 'T'));
                }

                formulario.find('#descripcion').on('input', function () {
                    formulario.find('#contador-evento').text(this.value.length + ' / ' + this.maxLength);
                }).trigger('input');
                const fin = formulario.find('#fin')[0];
                formulario.find('#inicio, #fin').on('input', function () {
                    const inicio = formulario.find('#inicio')[0];
                    fin.setCustomValidity(fin.valueAsNumber <= inicio.valueAsNumber ? 'El fin debe ser posterior al inicio.' : '');
                });
                formulario.on('submit', function (event) {
                    event.preventDefault();
                    formulario.find(':submit').prop('disabled', true);
                    ejecutar(this.action, 'POST', formulario.serialize() + '&registrar=1', this);
                });
            });
            modulo.on('click', '[data-accion]', function () {
                if (confirm(this.dataset.confirmar)) {
                    ejecutar(this.dataset.accion, this.dataset.metodo);
                }
            });
            $('#actualizar-eventos').on('click', () => ejecutar());
            ejecutar();
        });
    </script>
@endsection
