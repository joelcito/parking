@extends('layouts.app')

@section('page-actions')
    <button class="button" data-action="fiscal">
        @include('partials.icon', ['name' => 'settings'])
        Datos fiscales
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Facturación',
        'description' => 'Consulta y administra las facturas emitidas por el parqueo.'
    ])

    <div class="stats">
        <div class="stat">
            <span class="stat-label">Facturas emitidas</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'receipt'])
            </div>
            <div class="stat-value">
                {{ $resumenFacturas['cantidad'] }}
            </div>
            <div class="stat-note">Facturas registradas</div>
        </div>

        <div class="stat">
            <span class="stat-label">Total facturado</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value">
                Bs {{ number_format($resumenFacturas['total'], 2, ',', '.') }}
            </div>
            <div class="stat-note">Facturas pagadas</div>
        </div>

        <div class="stat">
            <span class="stat-label">Estado de emisión</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'shield'])
            </div>
            <div class="stat-value">Registrada</div>
            <div class="stat-note">Comprobantes internos</div>
        </div>

        <div class="stat">
            <span class="stat-label">Moneda</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'layers'])
            </div>
            <div class="stat-value">BOB</div>
            <div class="stat-note">Bolivianos</div>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <div class="card-title">Facturas emitidas</div>
        </div>

        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>N.º FACTURA</th>
                        <th>CLIENTE</th>
                        <th>PLACA</th>
                        <th>FECHA Y HORA</th>
                        <th>MÉTODO DE PAGO</th>
                        <th>TOTAL</th>
                        <th>ESTADO</th>
                        <th>ACCIÓN</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($facturas as $factura)
                        <tr>
                            <td class="plate">
                                {{ $factura->numero ?? 'Pendiente' }}
                            </td>

                            <td>
                                {{ $factura->razon_social_cliente ?: 'Consumidor final' }}
                            </td>

                            <td class="plate">
                                {{ $factura->recepcion?->auto?->placa ?? '—' }}
                            </td>

                            <td>
                                {{ $factura->fecha_emision?->format('d/m/Y H:i') ?? '—' }}
                            </td>

                            <td>
                                {{ ucfirst(str_replace('_', ' ', $factura->metodo_pago)) }}
                            </td>

                            <td class="plate">
                                Bs {{ number_format($factura->monto_total, 2, ',', '.') }}
                            </td>

                            <td>
                                <span class="badge {{ $factura->estado === 'pagada' ? 'success' : 'warning' }}">
                                    {{ ucfirst($factura->estado) }}
                                </span>
                            </td>

                            <td>
                                <button
                                    class="text-button"
                                    data-invoice="{{ $factura->id }}"
                                >
                                    Ver factura
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">
                                No hay facturas registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($facturas->hasPages())
            <div class="card-footer">
                {{ $facturas->links() }}
            </div>
        @endif
    </section>
@endsection

@section('modals')
    @include('facturas.components.modal-invoice')
    @include('facturas.components.modal-fiscal')
@endsection
