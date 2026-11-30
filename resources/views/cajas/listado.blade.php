@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button primary" data-action="cash-close">@include('partials.icon', ['name' => 'wallet'])Cerrar caja</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Cajas y turnos', 'description' => 'Control visual del efectivo y los movimientos de tu caja.'])
    <div class="stats">
        <div class="stat">
            <span class="stat-label">Estado de caja</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value">Abierta</div>
            <div class="stat-note">Caja principal · Turno mañana</div>
        </div>
        <div class="stat">
            <span class="stat-label">Fondo de apertura</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'receipt'])
            </div>
            <div class="stat-value">USD 50,00</div>
            <div class="stat-note">Registrado a las 08:00</div>
        </div>
        <div class="stat">
            <span class="stat-label">Ingresos en efectivo</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'plus'])
            </div>
            <div class="stat-value">USD 96,00</div>
            <div class="stat-note">Operaciones de muestra</div>
        </div>
        <div class="stat">
            <span class="stat-label">Saldo esperado</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'chart'])
            </div>
            <div class="stat-value">USD 146,00</div>
            <div class="stat-note">Fondo + ingresos − egresos</div>
        </div>
    </div>
    <section class="card">
        <div class="card-header">
            <div class="card-title">Movimientos de caja</div>
            <span class="card-meta">Movimientos de ejemplo</span>
        </div>
        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>HORA</th>
                        <th>CONCEPTO</th>
                        <th>RESPONSABLE</th>
                        <th>TIPO</th>
                        <th>IMPORTE</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>08:00</td>
                        <td>Fondo de apertura</td>
                        <td>Joel Flores</td>
                        <td>
                            <span class="badge">Apertura</span>
                        </td>
                        <td class="plate">USD 50,00</td>
                    </tr>
                    <tr>
                        <td>09:56</td>
                        <td>Cobro de estacionamiento</td>
                        <td>Joel Flores</td>
                        <td>
                            <span class="badge">Ingreso</span>
                        </td>
                        <td class="plate">USD 3,00</td>
                    </tr>
                    <tr>
                        <td>10:18</td>
                        <td>Cobro de estacionamiento</td>
                        <td>Joel Flores</td>
                        <td>
                            <span class="badge">Ingreso</span>
                        </td>
                        <td class="plate">USD 4,50</td>
                    </tr>
                    <tr>
                        <td>10:32</td>
                        <td>Cobro de estacionamiento</td>
                        <td>Joel Flores</td>
                        <td>
                            <span class="badge">Ingreso</span>
                        </td>
                        <td class="plate">USD 6,00</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
    <div class="notice">Los saldos de caja son una vista de ejemplo y no se concilian con los cobros de la sesión.</div>
@endsection

@section('modals')
    @include('cajas.components.modal-cash-close')
@endsection


