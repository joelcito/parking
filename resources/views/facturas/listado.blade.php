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
                <span id="invoice-summary-count">{{ $resumenFacturas['cantidad'] }}</span>
            </div>
            <div class="stat-note">Facturas registradas</div>
        </div>

        <div class="stat">
            <span class="stat-label">Total facturado</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value">
                <span id="invoice-summary-total">Bs {{ number_format($resumenFacturas['total'], 2, ',', '.') }}</span>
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
            <div class="table-toolbar">
    <input
        type="search"
        id="invoice-search"
        placeholder="Buscar factura, cliente o placa..."
        class="search"
    >

    <select id="invoice-per-page" aria-label="Registros por página">
        <option value="5" selected>5</option>
        <option value="10">10</option>
        <option value="25">25</option>
        <option value="50">50</option>
        <option value="100">100</option>
    </select>
</div>
        </div>

        <div class="table-wrap">
            <table id="invoices-table" data-motivos-url="{{ route('facturas.motivos') }}">
                <thead>
                    <tr>
                        <th>N.º FACTURA</th>
                        <th>CLIENTE</th>
                        <th>PLACA</th>
                        <th>FECHA Y HORA</th>
                        <th>MÉTODO DE PAGO</th>
                        <th>TOTAL</th>
                        <th>ESTADO FISCAL</th>
                        <th>ACCIÓN</th>
                    </tr>
                </thead>

                <tbody id="invoices-tbody">
                    @forelse ($facturas as $factura)
                        <tr>
                            <td class="plate">
                                {{ $factura->numero ?? 'Pendiente' }}
                                @if ($factura->version)<span class="badge">{{ $factura->version }}</span>@endif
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
                                <span class="badge {{ $factura->estadoFiscal() === 'Vigente' ? 'success' : ($factura->estadoFiscal() === 'Anulada' ? 'red' : 'warning') }}">
                                    {{ $factura->estadoFiscal() }}
                                </span>
                            </td>

                            <td>
                                <div class="invoice-actions">
                                    <a class="button invoice-action" href="{{ route('facturas.imprimir', [$factura->id, 'carta']) }}" target="_blank" rel="noopener" title="Imprimir en formato carta" aria-label="Imprimir en formato carta"><i class="fas fa-file-alt" aria-hidden="true"></i></a>
                                    <a class="button invoice-action" href="{{ route('facturas.imprimir', [$factura->id, 'rollo']) }}" target="_blank" rel="noopener" title="Imprimir en formato rollo" aria-label="Imprimir en formato rollo"><i class="fas fa-receipt" aria-hidden="true"></i></a>
                                    @if ($factura->xml_fiscal)
                                        <a class="button invoice-action" href="{{ route('facturas.verificar', $factura->id) }}" target="_blank" rel="noopener" title="Ver factura en SIAT" aria-label="Ver factura en SIAT"><i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
                                    @endif
                                    @if ($factura->puedeAnular())
                                        <button class="button invoice-action danger" type="button" data-anular-factura="{{ route('facturas.anular', $factura->id) }}" data-numero="{{ $factura->numero }}" title="Anular factura" aria-label="Anular factura"><i class="fas fa-ban" aria-hidden="true"></i></button>
                                    @elseif ($factura->puedeRevertirAnulacion())
                                        <button class="button invoice-action" type="button" data-revertir-factura="{{ route('facturas.revertir', $factura->id) }}" data-numero="{{ $factura->numero }}" title="Revertir anulación" aria-label="Revertir anulación"><i class="fas fa-undo" aria-hidden="true"></i></button>
                                    @endif
                                </div>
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

        <div class="table-footer">
        <div id="invoice-record-count">
            Mostrando 0 a 0 de 0 registros
        </div>
    <div id="invoice-pagination"></div>
</div>

    </section>
@endsection

@section('modals')
    @include('facturas.components.modal-invoice')
    @include('facturas.components.modal-fiscal')
@endsection

<style>
#invoice-pagination {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 5px;
}

.pagination-button {
    padding: 5px 9px;
    border: 1px solid #e5e7eb;
    border-radius: 5px;
    background: white;
    font-size: 11px;
    cursor: pointer;
}

.pagination-button.active {
    background: #208468;
    border-color: #208468;
    color: white;
}

.pagination-button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.pagination-dots {
    font-size: 11px;
    color: #9ca3af;
}
</style>
