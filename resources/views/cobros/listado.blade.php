@extends('layouts.app')

@section('page-actions')
    {{-- <button class="button" data-action="lost">
        @include('partials.icon', ['name' => 'receipt'])
        Ticket extraviado
    </button> --}}
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Cobros y salidas',
        'description' => 'Selecciona un vehículo para consultar el cobro y emitir su factura.'
    ])

    <section class="card">
        

        <div class="table-wrap">
           <table id="charges-table" data-datatable aria-label="Vehículos pendientes de salida">
                <thead>
                    <tr>
                        <th>PLACA / VEHÍCULO</th>
                        <th>UBICACIÓN</th>
                        <th>ENTRADA</th>
                        <th>TICKET</th>
                        <th>ESTADO</th>
                        <th>ACCIÓN</th>
                    </tr>
                </thead>

                <tbody id="charges-tbody">
                    @forelse ($recepciones as $recepcion)
                        <tr>
                            <td>
                                <span class="vehicle-cell">
                                    @include('partials.icon', [
                                        'name' => $recepcion->auto->tipo === 'motocicleta' ? 'bike' : 'car'
                                    ])
                                    <span class="plate">
                                        {{ $recepcion->auto->placa }}
                                    </span>
                                </span>
                            </td>

                            <td>
                                {{ $recepcion->espacio->piso->nombre }}
                                <span style="color:#b7bec8"> / </span>
                                {{ $recepcion->espacio->codigo }}
                            </td>

                            <td>
                                {{ $recepcion->fecha_hora_ingreso->format('d/m/Y H:i') }}
                            </td>

                            <td>
                                TK-{{ str_pad((string) $recepcion->numero_ticket, 6, '0', STR_PAD_LEFT) }}
                            </td>

                            <td>
                                <span class="badge">En parqueo</span>
                            </td>

                           <td>
                                @if ($recepcion->auto->categoria_parqueo === 'cliente')
                                    <button
                                        class="text-button"
                                        data-charge="{{ $recepcion->id }}">
                                        Cobrar
                                    </button>
                                @else
                                    <button
                                        class="text-button"
                                        data-exit-no-charge="{{ $recepcion->id }}">
                                        Registrar salida
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center; padding:24px;">
                                No hay vehículos de clientes pendientes de cobro.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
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