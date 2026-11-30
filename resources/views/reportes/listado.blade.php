@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button " data-action="export">@include('partials.icon', ['name' => 'exit'])Exportar CSV</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Reportes', 'description' => 'Resumen visual de la operación. Valores ilustrativos.'])
    <div class="stats">
        <div class="stat">
            <span class="stat-label">Ingresos del día</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value">USD 148,50</div>
            <div class="stat-note">
            <strong>+12,5%</strong> frente a ayer</div>
        </div>
        <div class="stat">
            <span class="stat-label">Vehículos atendidos</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'car'])
            </div>
            <div class="stat-value">48</div>
            <div class="stat-note">36 automóviles · 12 motos</div>
        </div>
        <div class="stat">
            <span class="stat-label">Ocupación promedio</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'chart'])
            </div>
            <div class="stat-value">64%</div>
            <div class="stat-note">Mayor afluencia: 10:00</div>
        </div>
        <div class="stat">
            <span class="stat-label">Tiempo promedio</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'clock'])
            </div>
            <div class="stat-value">1 h 42 m</div>
            <div class="stat-note">Por estancia</div>
        </div>
    </div>
    <div class="reception-layout">
        <section class="card">
            <div class="card-header">
                <div class="card-title">Ingresos por día</div>
                <span class="card-meta">Semana de ejemplo</span>
            </div>
            <div class="card-body report-chart">
                <div class="report-bars">
                    <div class="report-bar" style="height:55%" title="Lunes: USD 110,00">
                        <span>Lun</span>
                    </div>
                    <div class="report-bar" style="height:72%" title="Martes: USD 144,00">
                        <span>Mar</span>
                    </div>
                    <div class="report-bar" style="height:49%" title="Miércoles: USD 98,00">
                        <span>Mié</span>
                    </div>
                    <div class="report-bar" style="height:88%" title="Jueves: USD 176,00">
                        <span>Jue</span>
                    </div>
                    <div class="report-bar" style="height:100%" title="Viernes: USD 200,00">
                        <span>Vie</span>
                    </div>
                    <div class="report-bar" style="height:66%" title="Sábado: USD 132,00">
                        <span>Sáb</span>
                    </div>
                    <div class="report-bar" style="height:80%" title="Domingo: USD 160,00">
                        <span>Dom</span>
                    </div>
                </div>
            </div>
        </section>
        <section class="card">
            <div class="card-header">
                <div class="card-title">Métodos de pago</div>
            </div>
            <div class="card-body">
                <div class="receipt-line">
                    <span>Efectivo · 64%</span>
                    <strong>USD 96,00</strong>
                </div>
                <div class="receipt-line">
                    <span>Tarjeta · 24%</span>
                    <strong>USD 36,00</strong>
                </div>
                <div class="receipt-line">
                    <span>Transferencia · 12%</span>
                    <strong>USD 18,00</strong>
                </div>
            </div>
        </section>
    </div>
@endsection

