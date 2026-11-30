@extends('layouts.app')
@section('demo', 'true')

@section('content')
    @include('partials.page-heading', ['heading' => 'Control de barreras', 'description' => 'Control manual de demostración para los accesos al parqueo.'])
    <div class="notice">Simulación visual. Los botones no están conectados a una barrera física.</div>
    <div class="section-grid">
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'barrier'])
            </div>
            <h3>Entrada principal</h3>
            <p>
                <span class="badge">Disponible · Demo</span>
            </p>
            <div class="barrier-visual">
                <div class="barrier-post">
                    <div class="barrier-arm ">
                    </div>
                </div>
            </div>
            <p>Apertura manual con registro del motivo.</p>
            <button class="button primary full" data-barrier="Entrada principal">Abrir brazo</button>
        </article>
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'barrier'])
            </div>
            <h3>Salida principal</h3>
            <p>
                <span class="badge">Disponible · Demo</span>
            </p>
            <div class="barrier-visual">
                <div class="barrier-post">
                    <div class="barrier-arm ">
                    </div>
                </div>
            </div>
            <p>Apertura manual con registro del motivo.</p>
            <button class="button primary full" data-barrier="Salida principal">Abrir brazo</button>
        </article>
    </div>
@endsection

@section('modals')
    @include('barreras.components.modal-barrier')
@endsection

