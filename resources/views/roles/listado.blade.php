@extends('layouts.app')
@section('demo', 'true')

@section('content')
    @include('partials.page-heading', ['heading' => 'Roles y permisos', 'description' => 'Perfiles de acceso de ejemplo. No aplican restricciones reales en este piloto.'])
    <div class="section-grid">
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'shield'])
            </div>
            <h3>Administrador</h3>
            <p>Acceso a todos los módulos</p>
            <p>
                <span class="badge">12 permisos</span>
            </p>
            <button class="button full" data-role="Administrador">Ver permisos</button>
        </article>
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'shield'])
            </div>
            <h3>Supervisor</h3>
            <p>Operaciones, caja y reportes</p>
            <p>
                <span class="badge">8 permisos</span>
            </p>
            <button class="button full" data-role="Supervisor">Ver permisos</button>
        </article>
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'shield'])
            </div>
            <h3>Recepcionista</h3>
            <p>Ingresos y control del parqueo</p>
            <p>
                <span class="badge">4 permisos</span>
            </p>
            <button class="button full" data-role="Recepcionista">Ver permisos</button>
        </article>
        <article class="module-card">
            <div class="module-icon">@include('partials.icon', ['name' => 'shield'])
            </div>
            <h3>Cajero</h3>
            <p>Cobros, facturas y cierre de caja</p>
            <p>
                <span class="badge">4 permisos</span>
            </p>
            <button class="button full" data-role="Cajero">Ver permisos</button>
        </article>
    </div>
@endsection

@section('modals')
    @include('roles.components.modal-role')
@endsection

