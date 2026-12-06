<div class="card-body parking-container">
    

    @forelse ($pisos as $piso)
        @php
    $ocupadosPorAsignacion = $piso->espacios->filter(
        fn ($espacio) => in_array(
            $espacio->id,
            $espaciosOcupadosPorAsignacion ?? []
        )
    )->pluck('id')->all();

    $disponibles = $piso->espacios->filter(
        fn ($espacio) =>
            $espacio->estado === 'disponible'
            && !in_array($espacio->id, $ocupadosPorAsignacion)
    )->count();

    $ocupados = $piso->espacios->filter(
        fn ($espacio) =>
            $espacio->estado === 'ocupado'
            || in_array($espacio->id, $ocupadosPorAsignacion)
    )->count();

    $registrados = $piso->espacios->count();
    $restantes = max(0, $piso->capacidad - $registrados);
@endphp

        <section class="floor-section mb-4">
            <!-- Floor Header -->
            <div class="floor-header">
                <div class="floor-title-bar">
                <div class="floor-title">
                    <div class="floor-heading">
                        <div class="floor-title-with-status">
                            <h3>{{ $piso->nombre }}</h3>
                            <span class="floor-status-badge {{ $piso->estado ? 'enabled' : 'disabled' }}">
                                <i class="status-indicator"></i>
                                {{ $piso->estado ? 'Habilitado' : 'Deshabilitado' }}
                            </span>
                        </div>
                    </div>

                    <p class="mb-2 text-muted">
                        <strong>{{ $registrados }}</strong> de
                        <strong>{{ $piso->capacidad }}</strong> espacios registrados
                    </p>

                    <button
                        type="button"
                        class="button secondary"
                        data-action="edit-floor"
                        data-piso-id="{{ $piso->id }}"
                        data-piso-nombre="{{ $piso->nombre }}"
                        data-piso-capacidad="{{ $piso->capacidad }}"
                        data-piso-estado="{{ (int) $piso->estado }}"
                    >
                        Editar piso
                    </button>
                </div>

                @if ($piso->estado && $restantes > 0)
                    <button
                        type="button"
                        class="button primary"
                        data-action="new-space"
                        data-piso-id="{{ $piso->id }}"
                        data-piso-nombre="{{ $piso->nombre }}"
                    >
                        + Registrar espacio
                    </button>
                @endif
            </div>

                <!-- Summary Stats -->
                <div class="floor-stats">
                    <div class="stat-box available">
                        <span class="stat-number">{{ $disponibles }}</span>
                        <span class="stat-label">disponibles</span>
                    </div>
                    <div class="stat-box occupied">
                        <span class="stat-number">{{ $ocupados }}</span>
                        <span class="stat-label">ocupados</span>
                    </div>
                    <div class="stat-box pending">
                        <span class="stat-number">{{ $restantes }}</span>
                        <span class="stat-label">por registrar</span>
                    </div>
                    <div class="stat-box reserved">
    <span class="stat-number">
        {{ $piso->espacios->where('estado', 'reservado')->count() }}
    </span>
    <span class="stat-label">reservados</span>
</div>
                </div>
            </div>

            <!-- Parking Spaces Grid -->
            <div class="parking-map">
                @forelse ($piso->espacios as $espacio)
                    @php
                        $tieneAsignacionActiva = in_array(
                            $espacio->id,
                            $espaciosOcupadosPorAsignacion ?? []
                        );

                        $clase = match (true) {
    $espacio->estado === 'reservado' => 'reserved',
    $espacio->estado === 'mantenimiento' => 'maintenance',
    $espacio->estado === 'inactivo' => 'inactive',
    $espacio->estado === 'ocupado' || $tieneAsignacionActiva => 'occupied',
    default => 'available',
};
                    @endphp

                    <button
                    type="button"
                    class="space {{ $clase }}"
                    data-action="edit-space"
                    data-espacio-id="{{ $espacio->id }}"
                    data-espacio-codigo="{{ $espacio->codigo }}"
                    data-espacio-estado="{{ $espacio->estado }}"
                    data-espacio-tipo="{{ $espacio->tipo }}"
                    data-piso-nombre="{{ $piso->nombre }}"
                    title="{{ $espacio->codigo }} - {{ ucfirst($espacio->estado) }}"
                >
                    @include('partials.icon', [
                        'name' => $espacio->tipo === 'motocicleta' ? 'bike' : 'car'
                    ])
                    <span>{{ $espacio->codigo }}</span>
                </button>
                @empty
                    <div class="empty-floor">
                        <p class="mb-0 text-muted">Este piso todavía no tiene espacios registrados.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @empty
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> No hay pisos habilitados registrados.
        </div>
    @endforelse

    <!-- Legend -->
   <div class="parking-legend">
    <span class="legend-item">
        <span class="legend-swatch available"></span>
        Disponible
    </span>

    <span class="legend-item">
        <span class="legend-swatch occupied"></span>
        Ocupado
    </span>

    <span class="legend-item">
        <span class="legend-swatch reserved"></span>
        Reservado
    </span>

    <span class="legend-item">
        <span class="legend-swatch maintenance"></span>
        Mantenimiento
    </span>

    <span class="legend-item">
        <span class="legend-swatch inactive"></span>
        Inactivo
    </span>
</div>
</>

<style>
    .parking-container {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 8px;
    }

    .parking-header {
        text-align: center;
        border-bottom: 2px solid #dee2e6;
        padding-bottom: 1.5rem;
    }

    .parking-header h2 {
        color: #2c3e50;
        font-weight: 700;
        font-size: 1.75rem;
    }

    .floor-section {
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .floor-header {
        margin-bottom: 1.5rem;
    }

    .floor-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .floor-title h3 {
        color: #2c3e50;
        font-weight: 600;
        font-size: 1.5rem;
        margin: 0;
    }

    .floor-title-with-status {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .floor-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    .floor-status-badge.enabled {
        background: #d4edda;
        color: #155724;
        border: 1px solid #28a745;
    }

    .floor-status-badge.disabled {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #dc3545;
    }

    .status-indicator {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        animation: pulse 2s infinite;
    }

    .floor-status-badge.enabled .status-indicator {
        background: #28a745;
        box-shadow: 0 0 10px rgba(40, 167, 69, 0.6);
    }

    .floor-status-badge.disabled .status-indicator {
        background: #dc3545;
        box-shadow: 0 0 10px rgba(220, 53, 69, 0.3);
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.6;
        }
    }

    .floor-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #dee2e6;
    }

    .stat-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 1rem;
        border-radius: 6px;
        text-align: center;
        font-weight: 600;
    }

    .stat-box.available {
        background: #d4edda;
        color: #155724;
    }

    .stat-box.occupied {
        background: #f8d7da;
        color: #721c24;
    }

    .stat-box.pending {
        background: #fff3cd;
        color: #856404;
    }

    .stat-number {
        font-size: 1.75rem;
        font-weight: 700;
        line-height: 1;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.85;
    }

    .parking-map {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 1rem;
        margin-top: 1.5rem;
        min-height: 120px;
        padding: 1rem;
        background: #fafbfc;
        border-radius: 6px;
    }

    .space {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 1rem;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 600;
        font-size: 0.95rem;
    }

    .space.available {
        background: #d4edda;
        border-color: #28a745;
        color: #155724;
    }

    .space.available:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(40, 167, 69, 0.2);
    }

    .space.occupied {
        background: #f8d7da;
        border-color: #dc3545;
        color: #721c24;
        cursor: not-allowed;
    }

    .space.reserved {
        background: #fff3cd;
        border-color: #ffc107;
        color: #856404;
        cursor: not-allowed;
    }

    .space svg {
        width: 24px;
        height: 24px;
        opacity: 0.8;
    }

    .space-code {
        font-size: 0.85rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .empty-floor {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 120px;
        background: #f8f9fa;
        border-radius: 6px;
        border: 2px dashed #dee2e6;
    }

    .parking-legend {
        display: flex;
        justify-content: center;
        gap: 2rem;
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 2px solid #dee2e6;
        flex-wrap: wrap;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 500;
        color: #495057;
    }

    .legend-swatch {
        display: inline-block;
        width: 20px;
        height: 20px;
        border-radius: 4px;
        border: 2px solid #dee2e6;
    }

    .legend-swatch.available {
        background: #28a745;
        border-color: #28a745;
    }

    .legend-swatch.occupied {
        background: #dc3545;
        border-color: #dc3545;
    }

    .legend-swatch.reserved {
        background: #ffc107;
        border-color: #ffc107;
    }

    @media (max-width: 768px) {
        .parking-container {
            padding: 1rem;
        }

        .floor-title-bar {
            flex-direction: column;
        }

        .btn-sm {
            align-self: flex-start;
        }

        .parking-map {
            grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
            gap: 0.75rem;
            padding: 0.75rem;
        }

        .floor-stats {
            grid-template-columns: 1fr 1fr 1fr;
        }

        .stat-number {
            font-size: 1.5rem;
        }

        .parking-legend {
            gap: 1rem;
        }
    }

    @media (max-width: 480px) {
        .parking-map {
            grid-template-columns: repeat(auto-fill, minmax(75px, 1fr));
        }

        .floor-stats {
            grid-template-columns: 1fr;
        }

        .parking-legend {
            flex-direction: column;
            gap: 0.75rem;
        }
    }


/* Diseño compacto de cada piso */
.floor-section {
    width: 100%;
    padding: 1rem;
}

.floor-header {
    display: grid;
    grid-template-columns: minmax(220px, 1fr) minmax(280px, 420px);
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 1rem;
}

.floor-title-bar {
    margin-bottom: 0;
    align-items: flex-start;
    gap: 1rem;
}

.floor-title {
    min-width: 0;
}

.floor-title h3 {
    font-size: 1.25rem;
}

.floor-title-with-status {
    gap: 0.65rem;
}

.floor-status-badge {
    padding: 0.35rem 0.75rem;
    font-size: 0.75rem;
}

.floor-title .button {
    margin-top: 0.5rem;
}

.floor-stats {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.6rem;
    padding-top: 0;
    border-top: 0;
}

.stat-box {
    padding: 0.75rem 0.5rem;
}

.stat-number {
    font-size: 1.4rem;
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.7rem;
}

.parking-map {
    margin-top: 0.75rem;
    min-height: auto;
    padding: 0.75rem;
    grid-template-columns: repeat(auto-fill, minmax(90px, 110px));
    justify-content: start;
    gap: 0.75rem;
}

.space {
    min-height: 80px;
    padding: 0.65rem;
}

@media (max-width: 768px) {
    .floor-header {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }

    .floor-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .floor-title-bar {
        flex-wrap: wrap;
    }
}

@media (max-width: 480px) {
    .floor-section {
        padding: 0.75rem;
    }

    .floor-stats {
        gap: 0.4rem;
    }

    .stat-box {
        padding: 0.6rem 0.3rem;
    }

    .stat-label {
        font-size: 0.65rem;
    }
}


/* Encabezado ordenado de cada piso */
.floor-section {
    padding: 1.25rem;
    margin-bottom: 1rem;
}

.floor-header {
    display: grid;
    grid-template-columns: minmax(250px, 1fr) minmax(340px, 440px);
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 1rem;
}

.floor-title-bar {
    display: grid;
    grid-template-columns: auto auto;
    justify-content: start;
    justify-items: start;
    align-items: center;
    gap: 0.65rem 0.75rem;
    margin: 0;
}

.floor-title {
    display: contents;
}

.floor-title-with-status {
    grid-column: 1 / -1;
    justify-content: flex-start;
    gap: 0.75rem;
}

.floor-title h3 {
    font-size: 1.25rem;
}

.floor-title p {
    grid-column: 1 / -1;
    margin: 0 !important;
}

.floor-title .button,
.floor-title-bar > .button {
    margin: 0;
    min-height: 38px;
    white-space: nowrap;
}

.floor-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.6rem;
    padding: 0;
    border: 0;
    margin: 0;
}

.stat-box {
    min-width: 0;
    padding: 0.85rem 0.4rem;
}

.stat-number {
    font-size: 1.4rem;
    margin-bottom: 0.3rem;
}

.stat-label {
    font-size: 0.7rem;
}

.parking-map {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(95px, 105px));
    justify-content: start;
    align-items: start;
    gap: 0.75rem;
    width: 100%;
    min-height: 0;
    padding: 0.85rem;
    margin-top: 0.75rem;
}

.space {
    width: 100%;
    min-height: 82px;
    padding: 0.65rem;
    box-sizing: border-box;
}

/* Adaptación para pantallas pequeñas */
@media (max-width: 850px) {
    .floor-header {
        grid-template-columns: 1fr;
        gap: 1rem;
    }

    .floor-stats {
        max-width: 500px;
        width: 100%;
    }
}

@media (max-width: 480px) {
    .floor-title-bar {
        grid-template-columns: 1fr;
    }

    .floor-title-with-status,
    .floor-title p {
        grid-column: 1;
    }

    .floor-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.35rem;
    }

    .stat-label {
        font-size: 0.6rem;
    }

    .parking-map {
        grid-template-columns: repeat(auto-fill, minmax(75px, 1fr));
    }
}



/* Mapa de disponibilidad en recepción */
#reception-parking-map {
    display: block;
    width: 100%;
}

#reception-parking-map .floor-section {
    width: 100%;
    padding: 1rem;
    margin-bottom: 1rem;
    background: #fff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
}

#reception-parking-map .floor-header {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) minmax(180px, 300px);
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

#reception-parking-map .floor-title {
    text-align: left;
}

#reception-parking-map .floor-title h3 {
    margin: 0 0 0.5rem;
    font-size: 1.25rem;
}

#reception-parking-map .floor-title-with-status {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

#reception-parking-map .floor-stats {
    display: grid;
    grid-template-columns: 1fr;
    padding: 0;
    border: 0;
}

#reception-parking-map .stat-box {
    padding: 0.65rem;
}

#reception-parking-map .parking-map {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(90px, 105px)) !important;
    justify-content: start !important;
    align-items: start;
    gap: 12px;
    width: 100%;
    min-height: 0;
    padding: 12px;
    background: #fafbfc;
    border-radius: 6px;
}

#reception-parking-map .space {
    display: flex;
    width: 100%;
    min-height: 80px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px;
    box-sizing: border-box;
}

#reception-parking-map .space.selected {
    background: #198754 !important;
    border-color: #146c43 !important;
    color: white !important;
}

@media (max-width: 600px) {
    #reception-parking-map .floor-header {
        grid-template-columns: 1fr;
    }

    #reception-parking-map .floor-stats {
        grid-template-columns: 1fr;
    }

    #reception-parking-map .parking-map {
        grid-template-columns: repeat(auto-fill, minmax(75px, 90px)) !important;
    }
}

/* Espacios reservados */
.space.reserved {
    background: #ffedd5;
    border-color: #f97316;
    color: #9a3412;
}

.legend-swatch.reserved {
    background: #f97316;
    border-color: #f97316;
}

/* Espacios en mantenimiento */
.space.maintenance {
    background: #fef3c7;
    border-color: #eab308;
    color: #854d0e;
    cursor: not-allowed;
}

.legend-swatch.maintenance {
    background: #eab308;
    border-color: #eab308;
}

/* Espacios inactivos */
.space.inactive {
    background: #e5e7eb;
    border-color: #9ca3af;
    color: #374151;
    cursor: not-allowed;
}

.legend-swatch.inactive {
    background: #9ca3af;
    border-color: #9ca3af;
}

/* Contador de reservas */
.stat-box.reserved {
    background: #ffedd5;
    color: #9a3412;
}

</style>
