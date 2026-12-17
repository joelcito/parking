@extends('layouts.app')

@section('page-actions')
    {{--
    <button class="button" data-action="lost">
        @include('partials.icon', ['name' => 'receipt'])
        Ticket extraviado
    </button>
    --}}
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Cobros y salidas',
        'description' => 'Selecciona un vehículo para consultar el cobro y emitir su factura.'
    ])

    <section class="card">
        <div class="table-wrap">
            <table
                id="charges-table"
                data-datatable
                aria-label="Vehículos pendientes de salida"
            >
                <thead>
                    <tr>
                        <th scope="col">PLACA / VEHÍCULO</th>
                        <th scope="col">UBICACIÓN</th>
                        <th scope="col">ENTRADA</th>
                        <th scope="col">TICKET</th>
                        <th scope="col">ESTADO</th>
                        <th scope="col">ACCIÓN</th>
                    </tr>
                </thead>

                <tbody id="charges-tbody"></tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    @include('cobros.components.modal-charge')
    @include('cobros.components.modal-ticket')
    @include('cobros.components.modal-invoice')
    @include('cobros.components.modal-lost')
@endsection


<script>
    window.urlFacturaCarta = @json(route('facturas.imprimir', ['__ID__', 'carta']));
    window.urlFacturaRollo = @json(route('facturas.imprimir', ['__ID__', 'rollo']));
</script>
