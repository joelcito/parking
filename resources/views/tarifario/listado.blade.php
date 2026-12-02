@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Tarifario',
        'description' => 'Administración de tarifas por tipo de vehículo y duración de estancia.'
    ])
s
    <div class="section-grid">

        {{-- Vehículos --}}
        <article class="module-card">
            <div class="module-icon">
                @include('partials.icon', ['name' => 'car'])
            </div>

            <h3>Automóviles</h3>
            <p>Tarifas para vehículos livianos</p>

            @forelse ($tarifasVehiculos as $tarifa)
                <div class="price">
                    Bs {{ number_format($tarifa->precio, 2) }}
                </div>

                <p>
                    {{ $tarifa->desde_minutos }} a
                    {{ $tarifa->hasta_minutos }} minutos
                </p>
            @empty
                <p>No hay tarifas registradas.</p>
            @endforelse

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

            @forelse ($tarifasMotocicletas as $tarifa)
                <div class="price">
                    Bs {{ number_format($tarifa->precio, 2) }}
                </div>

                <p>
                    {{ $tarifa->desde_minutos }} a
                    {{ $tarifa->hasta_minutos }} minutos
                </p>
            @empty
                <p>No hay tarifas registradas.</p>
            @endforelse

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
    function abrirTarifario(tipo) {
        const contenido = window.Parqueo.openModal('rate');

        if (!contenido) return;

        const form = contenido.find('#rate-form')[0];

        form.reset();
        form.dataset.id = '0';

        contenido.find('#rate-modal-title').text('Registrar tarifa');
        contenido.find('#rate-type').val(tipo);
        contenido.find('#rate-state').val('1');
    }
</script>
@endpush