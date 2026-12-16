
@extends('layouts.app')

@section('css')
    <link rel="stylesheet" href="{{ asset('assets/parqueo/css/historial.css') }}?v={{ time() }}">
@endsection

@section('page-actions')
    <button class="button" id="btn-export-history">
        @include('partials.icon', ['name' => 'exit'])
        Exportar CSV
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Historial de parqueo',
        'description' => 'Consulta los ingresos, cobros y salidas de vehículos.'
    ])

    <section class="card">
        <div class="card-header">
            <div class="card-title">Movimientos del parqueo</div>
        </div>

        {{-- PESTAÑAS --}}
        <div class="history-tabs">
            <button type="button" class="history-tab active"
                    data-history-tab="cobrados">
                <i class="fas fa-wallet"></i>
                Vehículos cobrados
            </button>

            <button type="button" class="history-tab"
                    data-history-tab="ocupados">
                <i class="fas fa-car"></i>
                Vehículos ocupados
            </button>

            <button type="button" class="history-tab"
                    data-history-tab="ingresados">
                <i class="fas fa-history"></i>
                Historial de ingresos
            </button>
        </div>

        {{-- FILTROS --}}
        <div class="history-filters">

            <div class="history-filter">
                <label for="history-plate">Placa</label>
                <input type="text" id="history-plate"
                       placeholder="Buscar por placa">
            </div>

            <div class="history-filter">
                <label for="history-from">Desde</label>
                <input type="date" id="history-from">
            </div>

            <div class="history-filter">
                <label for="history-to">Hasta</label>
                <input type="date" id="history-to">
            </div>

            <div class="history-filter">
                <label for="history-type">Tipo de vehículo</label>
                <select id="history-type">
                    <option value="">Todos</option>
                    <option value="vehiculo">Automóvil</option>
                    <option value="motocicleta">Motocicleta</option>
                </select>
            </div>

            <div class="history-filter">
                <label for="history-category">Categoría</label>
                <select id="history-category">
                    <option value="">Todas</option>
                    <option value="cliente">Cliente</option>
                    <option value="propietario">Propietario</option>
                    <option value="administrativo">Administrativo</option>
                </select>
            </div>

            <div class="history-filter">
                <label for="history-status">Estado</label>
                <select id="history-status">
                    <option value="">Todos</option>
                    <option value="activo">En parqueo</option>
                    <option value="finalizado">Finalizado</option>
                    <option value="cancelado">Salió sin cobro</option>
                </select>
            </div>

            <div class="history-filter history-filter-actions">
                <button type="button" class="history-btn history-btn-primary"
                        id="history-search">
                    <i class="fas fa-search"></i>
                    Buscar
                </button>

                <button type="button" class="history-btn history-btn-secondary"
                        id="history-clear">
                    Limpiar
                </button>
            </div>
        </div>

        {{-- TABLA --}}
        {{-- TABLA --}}
<div class="table-wrap">
    <table id="history-table" data-datatable aria-label="Historial de parqueo">
        <thead>
            <tr>
                <th scope="col">PLACA / VEHÍCULO</th>
                <th scope="col">UBICACIÓN</th>
                <th scope="col">INGRESO</th>
                <th scope="col">SALIDA</th>
                <th scope="col">TIEMPO</th>
                <th scope="col">TICKET</th>
                <th scope="col">ESTADO</th>
                <th scope="col">TOTAL</th>
            </tr>
        </thead>

        <tbody id="history-tbody">
            <tr>
                <td colspan="8" class="empty">
                    Cargando movimientos...
                </td>
            </tr>
        </tbody>
    </table>
</div>
        <div class="table-footer" id="history-footer">
</div>
    </section>
@endsection
