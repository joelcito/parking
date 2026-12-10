@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Tarifario',
        'description' => 'Administración de tarifas por tipo de vehículo y duración de estancia.'
    ])
    <div class="section-grid">

        {{-- Vehículos --}}
        <article class="module-card">
            <div class="module-icon">
                @include('partials.icon', ['name' => 'car'])
            </div>

            <h3>Automóviles</h3>
            <p>Tarifas para vehículos livianos</p>

            {{-- @forelse ($tarifasVehiculos as $tarifa)
                <div class="price">
                    Bs {{ number_format($tarifa->precio, 2) }}
                </div>
                <p>
                    {{ $tarifa->desde_minutos }} a {{ $tarifa->hasta_minutos }} minutos
                </p>
            @empty
                <p>No hay tarifas registradas.</p>
            @endforelse --}}

              <button class="button full" type="button"
               onclick="abrirTarifario('vehiculo')">
                Gestionar tarifas
            </button>
        </article>

        {{-- Motocicletas --}}
        <article class="module-card">
            <div class="module-icon">
                @include('partials.icon', ['name' => 'bike'])
            </div>

            <h3>Motocicletas</h3>
            <p>Tarifas para motocicletas</p>

            {{-- @forelse ($tarifasMotocicletas as $tarifa)
                <div class="price">
                    Bs {{ number_format($tarifa->precio, 2) }}
                </div>

                <p>
                    {{ $tarifa->desde_minutos }} a
                    {{ $tarifa->hasta_minutos }} minutos
                </p>
            @empty
                <p>No hay tarifas registradas.</p>
            @endforelse --}}

            <button class="button full" type="button"
                onclick="abrirTarifario('motocicleta')">
                Gestionar tarifas
            </button>
        </article>

    </div>
    @endsection
    @section('modals')
        @include('tarifario.components.modal-rate')
    @endsection

    @push('scripts')
    <script>

        const URL_TARIFARIO_UPDATE = @json(route('tarifario.update', ['tarifario' => '__ID__']));
    const URL_TARIFARIO_STORE = @json(route('tarifario.store'));
        let tipoTarifarioActual = '';

        function abrirTarifario(tipo) {
            tipoTarifarioActual = tipo;

            const contenido = window.Parqueo.openModal('rate');
            if (!contenido) return;

            contenido.find('#rate-type').val(tipo);
            contenido.find('#rate-list-section').prop('hidden', false);
            contenido.find('#rate-form-section').prop('hidden', true);

            cargarTarifas();
        }

        function cargarTarifas() {
        const contenido = $('#modal-content');

        window.Parqueo.request({
            url: @json(route('tarifario.index')),
            method: 'GET'
        }).done(response => {
            const tarifas = (response.tarifas || [])
                .filter(t => t.tipo_vehiculo === tipoTarifarioActual);

            const tbody = contenido.find('#rate-table-body');
            tbody.empty();

            contenido.find('#rate-empty-message')
                .prop('hidden', tarifas.length > 0);

            tarifas.forEach(tarifa => {
                const fila = $(`
                    <tr>
                        <td>${formatearHora(tarifa.desde_minutos)}</td>
                        <td>${formatearHora(tarifa.hasta_minutos)}</td>
                        <td>Bs ${Number(tarifa.precio).toFixed(2)}</td>
                        <td>${tarifa.estado ? 'Activo' : 'Inactivo'}</td>
                        <td>
                            <button type="button" class="button rate-edit">
                                Editar
                            </button>
                        </td>
                    </tr>
                `);

                fila.find('.rate-edit').on('click', () => {
                    editarTarifa(tarifa);
                });

                tbody.append(fila);
            });
        }).fail(xhr => {
            window.Parqueo.notify(
                xhr.responseJSON?.message || 'No se pudieron cargar las tarifas.',
                'error'
            );
        });
    }

    function formatearHora(minutos) {
        const horas = Math.floor(minutos / 60);
        const resto = minutos % 60;

        return String(horas).padStart(2, '0') + ':' +
            String(resto).padStart(2, '0');
    }

    function convertirMinutos(hora) {
        const [horas, minutos] = hora.split(':').map(Number);
        return horas * 60 + minutos;
    }

    function nuevaTarifa() {
        const contenido = $('#modal-content');
        const form = contenido.find('#rate-form')[0];

        form.reset();
        form.dataset.id = '0';

        contenido.find('#rate-type').val(tipoTarifarioActual);
        contenido.find('#rate-state').val('1');

        contenido.find('#rate-list-section').prop('hidden', true);
        contenido.find('#rate-form-section').prop('hidden', false);
        contenido.find('#rate-modal-title').text('Registrar tarifa');
    }

    function editarTarifa(tarifa) {
        const contenido = $('#modal-content');
        const form = contenido.find('#rate-form')[0];

        form.reset();
        form.dataset.id = tarifa.id;

        contenido.find('#rate-type').val(tarifa.tipo_vehiculo);
        contenido.find('#rate-from').val(formatearHora(tarifa.desde_minutos));
        contenido.find('#rate-to').val(formatearHora(tarifa.hasta_minutos));
        contenido.find('#rate-price').val(tarifa.precio);
        contenido.find('#rate-state').val(tarifa.estado ? '1' : '0');

        contenido.find('#rate-list-section').prop('hidden', true);
        contenido.find('#rate-form-section').prop('hidden', false);
        contenido.find('#rate-modal-title').text('Editar tarifa');
    }

    function guardarTarifa(event) {
        event.preventDefault();

        const contenido = $('#modal-content');
        const form = contenido.find('#rate-form')[0];

        if (!form.reportValidity()) return;

        const datos = Object.fromEntries(new FormData(form).entries());

        datos.desde_minutos = convertirMinutos(datos.desde_hora);
        datos.hasta_minutos = convertirMinutos(datos.hasta_hora);
        datos.estado = datos.estado === '1' ? 1 : 0;

        delete datos.desde_hora;
        delete datos.hasta_hora;

        const id = form.dataset.id;
        const edicion = id !== '0';

        window.Parqueo.request({
    url: edicion
        ? URL_TARIFARIO_UPDATE.replace('__ID__', encodeURIComponent(id))
        : URL_TARIFARIO_STORE,
    method: edicion ? 'PUT' : 'POST',
    data: datos
}).done(response => {
            window.Parqueo.notify(
                response.message || 'Tarifa guardada correctamente.',
                'success'
            );

            contenido.find('#rate-list-section').prop('hidden', false);
            contenido.find('#rate-form-section').prop('hidden', true);

            cargarTarifas();
        }).fail(xhr => {
            window.Parqueo.notify(
                xhr.responseJSON?.message || 'No se pudo guardar la tarifa.',
                'error'
            );
        });
    }

    $(document).on('click', '#rate-new-button', nuevaTarifa);
    $(document).on('click', '#rate-cancel-button', function () {
        $('#modal-content').find('#rate-list-section').prop('hidden', false);
        $('#modal-content').find('#rate-form-section').prop('hidden', true);
        cargarTarifas();
    });
</script>
@endpush