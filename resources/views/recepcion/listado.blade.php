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

   <section class="card reception-vehicles-card">
        <div class="card-header">
            <div class="card-title">Vehículos en parqueo</div>

            <div class="table-toolbar">
    <select id="vehicle-per-page" aria-label="Registros por página">
        <option value="5" selected>5</option>
        <option value="10">10</option>
        <option value="25">25</option>
        <option value="50">50</option>
        <option value="100">100</option>
    </select>

    <input
        class="search"
        id="vehicle-search"
        placeholder="Buscar placa o vehículo..."
        aria-label="Buscar placa"
    >

    {{-- <button class="text-button" data-action="history">
        Ver historial
    </button> --}}
</div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>PLACA / VEHÍCULO</th>
                        <th>UBICACIÓN</th>
                        <th>ENTRADA</th>
                        <th>TICKET</th>
                        <th>ESTADO</th>
                        {{-- <th>ACCIÓN</th> --}}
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
    <div id="reception-pagination"></div>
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


.reception-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

@media (max-width: 1400px) {
    .reception-layout {
        grid-template-columns: 1fr;
    }
}

.card-body {
    padding: 1.5rem;
}

.entry-form-layout {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    align-items: stretch;
}

.entry-main {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    min-width: 0;
    width: 100%;
}

.entry-category-options {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.875rem;
    margin: 0.75rem 0 1rem;
}

@media (max-width: 1024px) {
    .entry-category-options {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
}

@media (max-width: 600px) {
    .entry-category-options {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
}

.entry-category-option {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.875rem;
    padding: 1rem;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.2s ease;
    min-height: auto;
}

.entry-category-option:hover {
    border-color: #d1d5db;
    background: #f9fafb;
}

.entry-category-option input[type="radio"] {
    cursor: pointer;
    width: 20px;
    height: 20px;
    min-width: 20px;
    min-height: 20px;
    accent-color: #208468;
    margin-top: 2px;
    flex-shrink: 0;
}

.entry-category-option > span {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    flex: 1;
}

.entry-category-option strong {
    font-size: 15px;
    color: #1f2937;
    font-weight: 600;
    line-height: 1.3;
}

.entry-category-option small {
    color: #6b7280;
    font-size: 13px;
    line-height: 1.4;
}

.entry-category-option:has(input:checked) {
    border-color: #208468;
    background: #f0f7f4;
}

.entry-category-option:has(input:checked) strong {
    color: #208468;
    font-weight: 700;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 0.5rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
}

.form-row > div {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    min-width: 0;
}

.form-row label {
    font-size: 12px;
    font-weight: 600;
    color: #374151;
    margin: 0;
}

.form-row input,
.form-row select {
    font-size: 14px;
    padding: 0.75rem;
    min-height: 44px;
}

.field-hint {
    font-size: 12px;
    color: #9ca3af;
    margin: 0 0 1.25rem;
}

#temporary-space-fields {
    display: block;
}

#temporary-space-fields[hidden] {
    display: none;
}

.assignment {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    margin-bottom: 1.25rem;
    min-height: 70px;
}

.assignment small {
    font-size: 11px;
    color: #6b7280;
    display: block;
}

.assignment strong {
    color: #1f2937;
    font-size: 14px;
}

.assignment .badge {
    margin-left: auto;
}

.owner-reserved-panel {
    padding: 1.25rem;
    background: #fffbeb;
    border: 1px solid #fcd34d;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 100%;
}

.owner-reserved-panel[hidden] {
    display: none;
}

.owner-panel-header {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}

.owner-panel-header strong {
    font-size: 14px;
    color: #1f2937;
}

.owner-panel-header small {
    font-size: 12px;
    color: #6b7280;
}

#owner-reserved-spaces {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

#owner-reserved-spaces .text-muted {
    font-size: 12px;
    color: #9ca3af;
}

#owner-reserved-spaces label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem;
    background: white;
    border: 1px solid #fbbf24;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 13px;
    margin: 0;
}

#owner-reserved-spaces label:hover {
    background: #fffaeb;
    border-color: #f59e0b;
}

#owner-reserved-spaces input[type="radio"] {
    width: 16px;
    height: 16px;
    accent-color: #f59e0b;
    cursor: pointer;
    flex-shrink: 0;
}

#entry-submit {
    min-height: 44px;
    font-size: 14px;
    font-weight: 600;
    margin-top: 0.5rem;
}

.quick-info {
    font-size: 12px;
    color: #9ca3af;
    text-align: center;
    margin: 0.75rem 0 0;
}





.reception-space.reserved {
    background: #fef3c7;
    border: 1px solid #f59e0b;
    color: #92400e;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
}

.reception-space.reserved small {
    font-size: 10px;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.reception-space.reserved.selected {
    outline: 3px solid #d97706;
    outline-offset: 2px;
}


/* ========================================
   DISPONIBILIDAD DEL PARQUEO - COMPACTO
   ======================================== */

.reception-layout > .card {
    min-width: 0;
}

.reception-layout > .card .card-header {
    padding: 11px 14px;
    min-height: 42px;
}

.reception-layout > .card .card-title {
    font-size: 13px;
    gap: 7px;
}

.reception-layout > .card .card-meta {
    font-size: 11px;
}

#reception-parking-map {
    padding: 10px;
    max-height: 480px;
    overflow-y: auto;
}

#reception-parking-map .floor-section {
    padding: 9px;
    margin-bottom: 8px;
    border-radius: 7px;
}

#reception-parking-map .floor-header {
    gap: 8px;
    margin-bottom: 7px;
}

#reception-parking-map .floor-title {
    gap: 2px;
}

#reception-parking-map .floor-title h3 {
    font-size: 14px;
}

#reception-parking-map .floor-title p {
    font-size: 10px;
}

#reception-parking-map .floor-title-with-status {
    gap: 6px;
}

#reception-parking-map .floor-stats {
    gap: 5px;
}

#reception-parking-map .stat-box {
    min-width: 65px;
    padding: 5px 7px;
}

#reception-parking-map .stat-number {
    font-size: 15px;
    margin-bottom: 1px;
}

#reception-parking-map .stat-label {
    font-size: 9px;
}

#reception-parking-map .reception-spaces-grid {
    grid-template-columns: repeat(auto-fill, 75px);
    gap: 7px;
    padding: 5px;
}

#reception-parking-map .reception-space {
    width: 75px;
    min-height: 65px;
    padding: 5px;
    font-size: 11px;
}

#reception-parking-map .reception-space small {
    font-size: 9px;
}

/* Barrera compacta */
.barrier-card {
    padding: 9px 12px;
    gap: 9px;
}

.barrier-icon {
    width: 32px;
    height: 32px;
}

.barrier-text strong {
    font-size: 12px;
}

.barrier-text small {
    font-size: 10px;
}

.barrier-card .button {
    padding: 6px 10px;
    min-height: 32px;
    font-size: 11px;
}


/* ========================================
   LISTADO DE VEHÍCULOS - COMPACTO
   ======================================== */

body .card:has(#reception-vehicles) .card-header {
    padding: 11px 14px;
    min-height: 44px;
    gap: 10px;
}

body .card:has(#reception-vehicles) .card-title {
    font-size: 13px;
}

#vehicle-search {
    height: 32px;
    min-height: 32px;
    padding: 5px 9px;
    font-size: 11px;
    max-width: 210px;
}

body .card:has(#reception-vehicles) .text-button {
    font-size: 11px;
    padding: 5px 8px;
}

body .card:has(#reception-vehicles) table {
    font-size: 11px;
    border-spacing: 0;
}

body .card:has(#reception-vehicles) th {
    padding: 9px 10px;
    font-size: 9px;
    white-space: nowrap;
}

body .card:has(#reception-vehicles) td {
    padding: 8px 10px;
    font-size: 11px;
}

body .card:has(#reception-vehicles) tbody tr {
    height: 38px;
}

body .card:has(#reception-vehicles) .table-footer {
    padding: 9px 14px;
    font-size: 10px;
}

@media (max-width: 768px) {
    body .card:has(#reception-vehicles) .card-header {
        flex-wrap: wrap;
    }

    #vehicle-search {
        max-width: 100%;
        width: 100%;
    }

    #reception-parking-map {
        max-height: 400px;
    }
}

/* Paginación de vehículos */
.table-toolbar {
    display: flex;
    align-items: center;
    gap: 10px;
}

#vehicle-per-page {
    height: 32px;
    min-height: 32px;
    padding: 4px 8px;
    font-size: 11px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
}

#reception-pagination {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 5px;
}

.pagination-button {
    padding: 5px 9px;
    border: 1px solid #e5e7eb;
    border-radius: 5px;
    background: white;
    font-size: 11px;
    cursor: pointer;
}

.pagination-button.active {
    background: #208468;
    border-color: #208468;
    color: white;
}

.pagination-button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.pagination-dots {
    font-size: 11px;
    color: #9ca3af;
}

</style>
