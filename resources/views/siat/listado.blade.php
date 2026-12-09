@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Sincronización SIAT',
        'description' => 'Catálogos para la facturación electrónica.',
    ])

    <section class="card" id="catalogos-siat">
        <div class="card-body">
            <div class="form-row">
                <div>
                    <label for="siat-sucursal">Sucursal para sincronizar</label>
                    <select id="siat-sucursal">
                        @forelse ($sucursales as $sucursal)
                            <option value="{{ $sucursal->id }}">{{ $sucursal->codigo_sucursal }} · {{ $sucursal->nombre }}</option>
                        @empty
                            <option value="">No hay sucursales registradas</option>
                        @endforelse
                    </select>
                </div>
            </div>
            <div class="tabs table-wrap" role="group" aria-label="Catálogos SIAT">
                @foreach ($catalogos as $clave => [$nombre])
                    <button type="button" class="tab" aria-pressed="false"
                            data-listado="{{ route('sincronizacion.ajaxListado', $clave) }}">
                        {{ $nombre }}
                    </button>
                @endforeach
            </div>
            <p id="siat-estado" role="status" hidden></p>
            <div id="siat-listado" aria-busy="false"></div>
        </div>
    </section>
@endsection

@section('js')
    <script>
        $(function () {
            const $modulo = $('#catalogos-siat');
            const $catalogos = $modulo.find('[data-listado]');
            const $listado = $('#siat-listado');
            const $sucursal = $('#siat-sucursal');
            const $estado = $('#siat-estado');
            const headers = {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            };

            function mostrarEstado(mensaje) {
                $estado.text(mensaje).prop('hidden', !mensaje);
            }

            function bloquear(ocupado) {
                $catalogos.prop('disabled', ocupado);
                $sucursal.prop('disabled', ocupado || !$sucursal.val());
                $listado.attr('aria-busy', ocupado).find('[data-sincronizar]')
                    .prop('disabled', ocupado || !$sucursal.val());
            }

            async function cargarListado(catalogo) {
                const respuesta = await $.post({
                    url: catalogo.dataset.listado,
                    headers
                });
                const tabla = $listado.find('table')[0];

                if (tabla && $.fn.dataTable.isDataTable(tabla)) {
                    $(tabla).DataTable().destroy();
                }

                $listado.html(respuesta.listado);
                Parqueo.initWidgets($listado);
            }

            $catalogos.on('click', async function () {
                bloquear(true);
                mostrarEstado('Cargando catálogo…');

                try {
                    await cargarListado(this);
                    $catalogos.removeClass('active').attr('aria-pressed', 'false');
                    $(this).addClass('active').attr('aria-pressed', 'true');
                    mostrarEstado('');
                } catch {
                    mostrarEstado('No se pudo cargar el catálogo.');
                } finally {
                    bloquear(false);
                }
            });

            $listado.on('click', '[data-sincronizar]', async function () {
                const sucursal = $sucursal.val();
                bloquear(true);
                mostrarEstado('Sincronizando catálogo…');

                try {
                    const respuesta = await $.post({
                        url: this.dataset.sincronizar,
                        data: { sucursal },
                        headers
                    });
                    mostrarEstado(respuesta.message);

                    try {
                        await cargarListado($catalogos.filter('.active')[0]);
                    } catch {
                        mostrarEstado('Catálogo sincronizado. Vuelve a abrir la pestaña para actualizar el listado.');
                    }
                } catch (error) {
                    mostrarEstado(error.responseJSON?.message || 'No se pudo sincronizar el catálogo.');
                } finally {
                    bloquear(false);
                }
            });

            $catalogos.first().trigger('click');
        });
    </script>
@endsection
