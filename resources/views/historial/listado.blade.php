@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button " data-action="export">@include('partials.icon', ['name' => 'exit'])Exportar CSV</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Historial de parqueo', 'description' => 'Consulta los ingresos y las salidas de esta sesión.'])
    <section class="card">
        <div class="card-header">
            <div class="card-title">Movimientos del parqueo</div>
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
                        <td colspan="6" class="empty">No hay vehículos para mostrar.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <span>0 registros · Datos de demostración</span>
            <span class="page-number">1</span>
        </div>
    </section>
@endsection


