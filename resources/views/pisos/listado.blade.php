@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button primary" data-action="new-floor">@include('partials.icon', ['name' => 'plus'])Nuevo piso</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Pisos y lugares', 'description' => 'Explora los espacios del parqueo y selecciona un lugar disponible.'])
    <div class="stats">
        <div class="stat">
            <span class="stat-label">Piso 1</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'layers'])
            </div>
            <div class="stat-value">20 libres</div>
            <div class="stat-note">24 espacios totales</div>
        </div>
        <div class="stat">
            <span class="stat-label">Piso 2</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'layers'])
            </div>
            <div class="stat-value">22 libres</div>
            <div class="stat-note">24 espacios totales</div>
        </div>
        <div class="stat">
            <span class="stat-label">Piso 3</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'layers'])
            </div>
            <div class="stat-value">21 libres</div>
            <div class="stat-note">24 espacios totales</div>
        </div>
        <div class="stat">
            <span class="stat-label">Capacidad total</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'grid'])
            </div>
            <div class="stat-value">72</div>
            <div class="stat-note">3 pisos habilitados</div>
        </div>
    </div>
    <section class="card">
        <div class="card-header">
            <div class="card-title">Mapa de lugares</div>
            <span class="badge">Vista de disponibilidad</span>
        </div>
        @include('partials.parking-map')
    </section>
@endsection

@section('modals')
    @include('pisos.components.modal-new-floor')
@endsection

