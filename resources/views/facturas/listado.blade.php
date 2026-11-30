@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button " data-action="fiscal">@include('partials.icon', ['name' => 'settings'])Datos fiscales</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Facturación', 'description' => 'Comprobantes de ejemplo emitidos por el parqueo.'])
    <div class="stats">
        <div class="stat">
            <span class="stat-label">Facturas emitidas</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'receipt'])
            </div>
            <div class="stat-value">3</div>
            <div class="stat-note">En esta demostración</div>
        </div>
        <div class="stat">
            <span class="stat-label">Total facturado</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value">USD 13,50</div>
            <div class="stat-note">Comprobantes de muestra</div>
        </div>
        <div class="stat">
            <span class="stat-label">Estado de emisión</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'shield'])
            </div>
            <div class="stat-value">Demo</div>
            <div class="stat-note">Sin conexión fiscal</div>
        </div>
        <div class="stat">
            <span class="stat-label">Serie de facturación</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'layers'])
            </div>
            <div class="stat-value">FAC</div>
            <div class="stat-note">Correlativo de ejemplo</div>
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
                        <th>Nº DE FACTURA</th>
                        <th>CLIENTE</th>
                        <th>PLACA</th>
                        <th>HORA</th>
                        <th>MÉTODO</th>
                        <th>TOTAL</th>
                        <th>ACCIÓN</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="plate">FAC-000842</td>
                        <td>Consumidor final</td>
                        <td>XDE-483</td>
                        <td>10:32</td>
                        <td>Efectivo</td>
                        <td class="plate">USD 6,00</td>
                        <td>
                            <button class="text-button" data-invoice="0">Ver factura</button>
                        </td>
                    </tr>
                    <tr>
                        <td class="plate">FAC-000841</td>
                        <td>María García</td>
                        <td>ABJ-291</td>
                        <td>10:18</td>
                        <td>Tarjeta</td>
                        <td class="plate">USD 4,50</td>
                        <td>
                            <button class="text-button" data-invoice="1">Ver factura</button>
                        </td>
                    </tr>
                    <tr>
                        <td class="plate">FAC-000840</td>
                        <td>Consumidor final</td>
                        <td>BRT-624</td>
                        <td>09:56</td>
                        <td>Transferencia</td>
                        <td class="plate">USD 3,00</td>
                        <td>
                            <button class="text-button" data-invoice="2">Ver factura</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    @include('facturas.components.modal-invoice')
    @include('facturas.components.modal-fiscal')
@endsection


