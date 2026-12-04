@extends('layouts.app')

@section('page-actions')
    <button class="button" data-action="barrier">
        @include('partials.icon', ['name' => 'barrier'])
        Abrir brazo
    </button>
    <button class="button" data-action="cash-close">
        @include('partials.icon', ['name' => 'wallet'])
        Cierre de caja
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Recepción',
        'description' => 'Gestiona los ingresos y vehículos que se encuentran en el parqueo.'
    ])

    <div class="stats">
        <div class="stat">
            <span class="stat-label">Espacios disponibles</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'grid'])
            </div>
            <div class="stat-value" id="stat-available">—</div>
            <div class="stat-note" id="stat-capacity">Cargando capacidad...</div>
            <div class="stat-bar">
                <i id="stat-availability-bar" style="width: 0%"></i>
            </div>
        </div>

        <div class="stat">
            <span class="stat-label">Vehículos en parqueo</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'car'])
            </div>
            <div class="stat-value" id="stat-vehicles">—</div>
            <div class="stat-note">Ingresos actualmente activos</div>
        </div>

        <div class="stat">
            <span class="stat-label">Recaudación de hoy</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'wallet'])
            </div>
            <div class="stat-value" id="stat-revenue">—</div>
            <div class="stat-note">Se actualizará al integrar cobros</div>
        </div>

        <div class="stat">
            <span class="stat-label">Caja principal</span>
            <div class="stat-icon">
                @include('partials.icon', ['name' => 'receipt'])
            </div>
            <div class="stat-value" id="stat-cash">—</div>
            <div class="stat-note">Estado de caja</div>
        </div>
    </div>

    <div class="reception-layout">
        <section class="card">
            <div class="card-header">
                <div class="card-title">
                    @include('partials.icon', ['name' => 'car'])
                    Registrar ingreso
                </div>
                <span class="badge">Nuevo vehículo</span>
            </div>

            @include('recepcion.components.formulario-ingreso')
        </section>

        <section class="card">
            <div class="card-header">
                <div class="card-title">
                    @include('partials.icon', ['name' => 'layers'])
                    Disponibilidad del parqueo
                </div>
                <span class="card-meta" id="parking-capacity">Cargando...</span>
            </div>

           <div id="reception-parking-map" class="reception-parking-container">
                <p class="text-muted">Cargando disponibilidad de espacios...</p>
            </div>

            <div class="barrier-card">
                <div class="barrier-icon">
                    @include('partials.icon', ['name' => 'barrier'])
                </div>
                <div class="barrier-text">
                    <strong>Barrera de acceso</strong>
                    <small>
                        <i></i>
                        Control de acceso
                    </small>
                </div>
                <button class="button" data-action="barrier">
                    @include('partials.icon', ['name' => 'barrier'])
                    Abrir brazo
                </button>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card-header">
            <div class="card-title">Vehículos en parqueo</div>

            <div class="table-toolbar">
                <input
                    class="search"
                    id="vehicle-search"
                    placeholder="Buscar placa o vehículo..."
                    aria-label="Buscar placa"
                >
                <button class="text-button" data-action="history">
                    Ver historial
                </button>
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

                <tbody id="reception-vehicles">
                    <tr>
                        <td colspan="6" class="text-muted">
                            Cargando vehículos...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span id="reception-record-count">0 registros</span>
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


<style>
   
/* Encabezado compacto de disponibilidad por piso */
#reception-parking-map .floor-section {
    padding: 14px;
    margin-bottom: 12px;
}

#reception-parking-map .floor-header {
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 12px;
}

#reception-parking-map .floor-title-bar {
    display: flex;
    flex: 1;
    justify-content: flex-start;
    align-items: center;
    margin: 0;
}

#reception-parking-map .floor-title {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-start;
    gap: 5px;
    text-align: left;
}

#reception-parking-map .floor-title-with-status {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;
}

#reception-parking-map .floor-title h3 {
    margin: 0;
    font-size: 18px;
}

#reception-parking-map .floor-title p {
    margin: 0 !important;
    font-size: 13px;
    text-align: left;
}

/* Contador pequeño, junto al encabezado */
#reception-parking-map .floor-stats {
    display: flex;
    flex: 0 0 auto;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
    padding: 0;
    margin: 0;
    border: 0;
}

#reception-parking-map .stat-box {
    min-width: 105px;
    padding: 9px 12px;
}

#reception-parking-map .stat-number {
    font-size: 20px;
    margin-bottom: 3px;
}

#reception-parking-map .stat-label {
    font-size: 10px;
}

/* Lugares en horizontal */
#reception-parking-map .reception-spaces-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, 100px);
    justify-content: start;
    align-items: start;
    gap: 10px;
    min-height: 0;
    padding: 10px;
}

#reception-parking-map .reception-space {
    width: 100px;
    min-height: 80px;
}

@media (max-width: 600px) {
    #reception-parking-map .floor-header {
        align-items: flex-start;
        flex-direction: column;
    }

    #reception-parking-map .floor-stats {
        justify-content: flex-start;
    }
}

</style>
