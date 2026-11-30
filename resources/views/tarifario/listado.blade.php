@extends('layouts.app')
@section('demo', 'true')

@section('content')
    @include('partials.page-heading', ['heading' => 'Tarifario', 'description' => 'Tarifas de referencia para vehículos, abonos y tickets extraviados.'])
    <div class="section-grid">
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'car'])
            </div>
            <h3>Automóvil</h3>
            <p>Vehículos livianos</p>
            <div class="price">USD 1,50</div>
            <p>por hora o fracción</p>
            <ul>
                <li>Tolerancia de 10 minutos</li>
                <li>Tarifa diaria: $ 12,00</li>
                <li>Ticket extraviado: $ 5,00</li>
            </ul>
            <button class="button full" data-rate="0">Editar tarifa</button>
        </article>
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'bike'])
            </div>
            <h3>Moto</h3>
            <p>Motocicletas y similares</p>
            <div class="price">USD 0,75</div>
            <p>por hora o fracción</p>
            <ul>
                <li>Tolerancia de 10 minutos</li>
                <li>Tarifa diaria: $ 6,00</li>
                <li>Ticket extraviado: $ 3,00</li>
            </ul>
            <button class="button full" data-rate="1">Editar tarifa</button>
        </article>
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'users'])
            </div>
            <h3>Abono mensual</h3>
            <p>Propietarios y clientes frecuentes</p>
            <div class="price">USD 65,00</div>
            <p>por mes</p>
            <ul>
                <li>Acceso durante horario operativo</li>
                <li>Lugar reservado</li>
                <li>Registro por placa</li>
            </ul>
            <button class="button full" data-rate="2">Editar tarifa</button>
        </article>
    </div>
@endsection

@section('modals')
    @include('tarifario.components.modal-rate')
@endsection

