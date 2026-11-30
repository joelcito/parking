@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button " data-action="lost">@include('partials.icon', ['name' => 'receipt'])Ticket extraviado</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Cobros y salidas', 'description' => 'Selecciona un vehículo para consultar el cobro y emitir su factura.'])
    <div class="notice">Los importes y tiempos son de ejemplo. Puedes revisar el formulario de cobro; no se guardan operaciones.</div>
    <section class="card">
        <div class="card-header">
            <div class="card-title">Vehículos pendientes de salida</div>
        </div>
        <div class="table-wrap">
            <table data-datatable>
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
                <tbody>
                    <tr>
                        <td>
                            <span class="vehicle-cell">@include('partials.icon', ['name' => 'car'])
                                <span class="plate">ABC-123</span>
                            </span>
                        </td>
                        <td>Piso 1 <span style="color:#b7bec8"> / </span> 03</td>
                        <td>08:42</td>
                        <td>TK-001284</td>
                        <td>
                            <span class="badge ">En parqueo</span>
                        </td>
                        <td>
                            <button class="text-button" data-charge="TK-001284">Cobrar</button>
                            <button class="text-button" style="color:#98a1ae" data-ticket="TK-001284" aria-label="Ver ticket de ABC-123">···</button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="vehicle-cell">@include('partials.icon', ['name' => 'car'])
                                <span class="plate">BDE-456</span>
                            </span>
                        </td>
                        <td>Piso 1 <span style="color:#b7bec8"> / </span> 04</td>
                        <td>09:15</td>
                        <td>TK-001285</td>
                        <td>
                            <span class="badge ">En parqueo</span>
                        </td>
                        <td>
                            <button class="text-button" data-charge="TK-001285">Cobrar</button>
                            <button class="text-button" style="color:#98a1ae" data-ticket="TK-001285" aria-label="Ver ticket de BDE-456">···</button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="vehicle-cell">@include('partials.icon', ['name' => 'bike'])
                                <span class="plate">MTR-789</span>
                            </span>
                        </td>
                        <td>Piso 2 <span style="color:#b7bec8"> / </span> 07</td>
                        <td>09:38</td>
                        <td>TK-001286</td>
                        <td>
                            <span class="badge ">En parqueo</span>
                        </td>
                        <td>
                            <button class="text-button" data-charge="TK-001286">Cobrar</button>
                            <button class="text-button" style="color:#98a1ae" data-ticket="TK-001286" aria-label="Ver ticket de MTR-789">···</button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="vehicle-cell">@include('partials.icon', ['name' => 'car'])
                                <span class="plate">JKL-012</span>
                            </span>
                        </td>
                        <td>Piso 1 <span style="color:#b7bec8"> / </span> 10</td>
                        <td>10:05</td>
                        <td>TK-001287</td>
                        <td>
                            <span class="badge ">En parqueo</span>
                        </td>
                        <td>
                            <button class="text-button" data-charge="TK-001287">Cobrar</button>
                            <button class="text-button" style="color:#98a1ae" data-ticket="TK-001287" aria-label="Ver ticket de JKL-012">···</button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="vehicle-cell">@include('partials.icon', ['name' => 'car'])
                                <span class="plate">PQR-345</span>
                            </span>
                        </td>
                        <td>Piso 3 <span style="color:#b7bec8"> / </span> 02</td>
                        <td>10:21</td>
                        <td>TK-001288</td>
                        <td>
                            <span class="badge blue">Abonado</span>
                        </td>
                        <td>
                            <button class="text-button" data-charge="TK-001288">Cobrar</button>
                            <button class="text-button" style="color:#98a1ae" data-ticket="TK-001288" aria-label="Ver ticket de PQR-345">···</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <span>5 registros · Datos de demostración</span>
            <span class="page-number">1</span>
        </div>
    </section>
@endsection

@section('modals')
    @include('cobros.components.modal-charge')
    @include('cobros.components.modal-ticket')
    @include('cobros.components.modal-invoice')
    @include('cobros.components.modal-lost')
@endsection



