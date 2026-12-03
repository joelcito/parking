@extends('layouts.app')

@section('page-actions')
    <button class="button primary" data-action="new-floor">
        @include('partials.icon', ['name' => 'plus'])
        Nuevo piso
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Pisos y lugares',
        'description' => 'Explora los espacios del parqueo y selecciona un lugar disponible.'
    ])

    <div class="stats">
        <div class="stat">
            <span class="stat-label">Capacidad total</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'grid'])</div>
            <div class="stat-value">{{ $resumen['capacidad_total'] }}</div>
            <div class="stat-note">{{ $pisos->count() }} pisos habilitados</div>
        </div>

        <div class="stat">
            <span class="stat-label">Espacios disponibles</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'check-circle'])</div>
            <div class="stat-value">{{ $resumen['disponibles'] }}</div>
            <div class="stat-note">Lugares libres</div>
        </div>

        <div class="stat">
            <span class="stat-label">Espacios ocupados</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'car'])</div>
            <div class="stat-value">{{ $resumen['ocupados'] }}</div>
            <div class="stat-note">Lugares ocupados</div>
        </div>

        <div class="stat">
            <span class="stat-label">Vehículos estacionados</span>
            <div class="stat-icon">@include('partials.icon', ['name' => 'car-front'])</div>
            <div class="stat-value">{{ $resumen['vehiculos_estacionados'] }}</div>
            <div class="stat-note">Recepciones activas</div>
        </div>
    </div>

    <section class="card">
        
        <div class="card-header">
            <div class="card-title">Mapa de lugares</div>
            <span class="badge">Disponibilidad por piso</span>
        </div>

        @include('partials.parking-map')
    </section>
@endsection

@section('modals')
    @include('pisos.components.modal-new-floor')
    @include('pisos.components.modal-new-space')
    @include('pisos.components.modal-edit-space')
    @include('pisos.components.modal-edit-floor')
@endsection