@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button " data-action="barrier">@include('partials.icon', ['name' => 'barrier'])Abrir brazo</button>
    <button class="button " data-action="cash-close">@include('partials.icon', ['name' => 'wallet'])Cierre de caja</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Recepción', 'description' => 'Todo listo para una nueva jornada. Gestiona tu parqueo desde aquí.'])
    <div class="stats">
        <div class="stat">
            <span class="stat-label">Espacios disponibles</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'grid'])
            </div>
            <div class="stat-value">63</div>
            <div class="stat-note">De 72 lugares en 3 pisos</div>
            <div class="stat-bar">
                <i style="width:85%">
                </i>
            </div>
        </div>
        <div class="stat">
            <span class="stat-label">Vehículos en parqueo</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'car'])
            </div>
            <div class="stat-value">5</div>
            <div class="stat-note">
            <strong>Operación en tiempo real</strong> · Simulada</div>
        </div>
        <div class="stat">
            <span class="stat-label">Recaudación de hoy</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value">USD 148,50</div>
            <div class="stat-note">
            <strong>+12,5%</strong> frente a ayer</div>
        </div>
        <div class="stat">
            <span class="stat-label">Caja principal</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'receipt'])
            </div>
            <div class="stat-value">Abierta</div>
            <div class="stat-note">Turno mañana · Joel Flores</div>
        </div>
    </div>
    <div class="reception-layout">
        <section class="card">
            <div class="card-header">
                <div class="card-title">@include('partials.icon', ['name' => 'car'])Registrar ingreso</div>
                <span class="badge">Nuevo vehículo</span>
            </div>
            @include('recepcion.components.formulario-ingreso')
        </section>
        <section class="card">
            <div class="card-header">
                <div class="card-title">@include('partials.icon', ['name' => 'layers'])Disponibilidad del parqueo</div>
                <span class="card-meta">72 lugares totales</span>
            </div>
            @include('partials.parking-map')
            <div class="barrier-card">
                <div class="barrier-icon">@include('partials.icon', ['name' => 'barrier'])
                </div>
                <div class="barrier-text">
                    <strong>Barrera de acceso</strong>
                    <small>
                        <i>
                    </i>Conectada · Simulación</small>
                </div>
                <button class="button " data-action="barrier">@include('partials.icon', ['name' => 'barrier'])Abrir brazo</button>
            </div>
        </section>
    </div>
    <section class="card">
        <div class="card-header">
            <div class="card-title">Vehículos en parqueo</div>
            <div class="table-toolbar">
                <input class="search" id="vehicle-search" placeholder="Buscar placa o vehículo…" aria-label="Buscar placa" value="">
                <button class="text-button" data-action="history">Ver historial</button>
            </div>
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
    @include('recepcion.components.modal-ticket')
    @include('recepcion.components.modal-barrier')
    @include('recepcion.components.modal-cash-close')
@endsection


