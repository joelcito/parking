@extends('layouts.app')
@section('page-actions')
   <button class="button primary" type="button" data-action="new-floor">
    @include('partials.icon', ['name' => 'plus'])
    Nuevo piso
</button>
@endsection
@section('content')
    @include('partials.page-heading', [
        'heading' => 'Pisos y lugares',
        'description' => 'Administra los pisos y espacios de estacionamiento del parqueo.'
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
            <span class="stat-label">Espacios inactivos/mantenimiento</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'lock'])
            </div>
            <div class="stat-value">
                {{ $resumen['mantenimiento'] + $resumen['inactivos'] }}
            </div>
            <div class="stat-note">Mantenimiento e inactivos</div>
        </div>
        <div class="stat">
            <span class="stat-label">Espacios reservados</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'car-front'])
            </div>
            <div class="stat-value">
                {{ $resumen['reservados'] }}
            </div>
            <div class="stat-note">Reservas de espacios</div>
        </div>
    </div>
    <section class="card">
        <div class="card-header">
            <div class="card-title">Mapa de lugares</div>
            <span class="badge">Disponibilidad por piso</span>
        </div>

        @include('partials.parking-map')
    </section>
    <section class="card mt-4">
        <div class="card-header">
            <div class="card-title">Gestión de pisos</div>
        </div>
        @if(session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>NOMBRE</th>
                        <th>CAPACIDAD</th>
                        <th>REGISTRADOS</th>
                        <th>DISPONIBLES</th>
                        <th>OCUPADOS</th>
                        <th>ESTADO</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pisos as $piso)
                        @php
                            $disponibles = $piso->espacios->where('estado', 'disponible')->count();
                            $ocupados = $piso->espacios->where('estado', 'ocupado')->count();
                            $registrados = $piso->espacios->count();
                            $restantes = max(0, $piso->capacidad - $registrados);
                        @endphp
                        <tr>
                            <td>{{ $piso->nombre }}</td>
                            <td>{{ $piso->capacidad }}</td>
                            <td>{{ $registrados }}</td>
                            <td>{{ $disponibles }}</td>
                            <td>{{ $ocupados }}</td>
                            <td>
                                @if($piso->estado)
                                    <span class="badge">Habilitado</span>
                                @else
                                    <span class="badge gray">Deshabilitado</span>
                                @endif
                            </td>
                            <td>
                                <div class="sucursal-acciones">
                                    <button type="button"
                                        class="button sucursal-accion sucursal-accion-editar"
                                        data-action="edit-floor"
                                        data-piso-id="{{ $piso->id }}"
                                        data-piso-nombre="{{ $piso->nombre }}"
                                        data-piso-capacidad="{{ $piso->capacidad }}"
                                        data-piso-estado="{{ (int) $piso->estado }}"
                                        aria-label="Editar piso"
                                        title="Editar piso">
                                        @include('partials.icon', ['name' => 'edit'])
                                    </button>
                                    @if($restantes > 0)
                                        <button type="button"
                                            class="button sucursal-accion"
                                            data-action="new-space"
                                            data-piso-id="{{ $piso->id }}"
                                            data-piso-nombre="{{ $piso->nombre }}"
                                            aria-label="Registrar espacio"
                                            title="Registrar espacio">
                                            @include('partials.icon', ['name' => 'plus'])
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                No hay pisos registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
@section('modals')
    @include('pisos.components.modal-new-floor')
    @include('pisos.components.modal-new-space')
    @include('pisos.components.modal-edit-space')
    @include('pisos.components.modal-edit-floor')
@endsection