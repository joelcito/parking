<div class="card-body parking-container">
    @forelse ($pisos as $piso)
      @php
    $idsOcupadosPorAsignacion = $espaciosOcupadosPorAsignacion ?? [];

    // Espacios ocupados por asignaciones activas
    $ocupadosPorAsignacion = $piso->espacios
        ->filter(fn ($espacio) => in_array(
            $espacio->id,
            $idsOcupadosPorAsignacion
        ))
        ->pluck('id')
        ->all();

    // Espacios disponibles reales
    $disponibles = $piso->espacios->filter(
        fn ($espacio) =>
            $espacio->estado === 'disponible'
            && !in_array($espacio->id, $ocupadosPorAsignacion)
    )->count();

    // Espacios ocupados
    $ocupados = $piso->espacios->filter(
        fn ($espacio) =>
            $espacio->estado === 'ocupado'
            || in_array($espacio->id, $ocupadosPorAsignacion)
    )->count();

    // Espacios reservados
    $reservados = $piso->espacios
        ->where('estado', 'reservado')
        ->count();

    // Espacios en mantenimiento
    $mantenimiento = $piso->espacios
        ->where('estado', 'mantenimiento')
        ->count();

    // Espacios inactivos
    $inactivos = $piso->espacios
        ->where('estado', 'inactivo')
        ->count();

    // Total de espacios registrados
    $registrados = $piso->espacios->count();

    // Espacios pendientes de registrar
    $restantes = max(0, $piso->capacidad - $registrados);
@endphp
        <section class="floor-section mb-4">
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
                <div class="floor-stats">

    <div class="stat-box available">
        <span class="stat-number">{{ $disponibles }}</span>
        <span class="stat-label">Disponibles</span>
    </div>

    <div class="stat-box occupied">
        <span class="stat-number">{{ $ocupados }}</span>
        <span class="stat-label">Ocupados</span>
    </div>

    <div class="stat-box reserved">
        <span class="stat-number">{{ $reservados }}</span>
        <span class="stat-label">Reservados</span>
    </div>

    <div class="stat-box pending">
        <span class="stat-number">{{ $restantes }}</span>
        <span class="stat-label">Por registrar</span>
    </div>

</div>
            </div>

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
        width: 100%;
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .floor-header {
        display: grid;
        grid-template-columns: minmax(250px, 1fr) minmax(340px, 440px);
        align-items: center;
        gap: 1.5rem;
        margin-bottom: 1rem;
    }

    .floor-title {
        min-width: 0;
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

    .floor-title-with-status {
        display: flex;
        grid-column: 1 / -1;
        align-items: center;
        justify-content: flex-start;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .floor-title h3 {
        color: #2c3e50;
        font-weight: 600;
        font-size: 1.25rem;
        margin: 0;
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

    .floor-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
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
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        width: 100%;
        padding: 0;
        margin: 0;
        border: 0;
    }

    .stat-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 0;
        padding: 0.75rem 0.25rem;
        border-radius: 8px;
        text-align: center;
        gap: 4px;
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

    .stat-box.reserved {
        background: #ffedd5;
        color: #9a3412;
    }

    .stat-number {
        font-size: 1.35rem;
        font-weight: 700;
        line-height: 1.2;
        margin: 0;
    }

    .stat-label {
        font-size: 0.68rem;
        font-weight: 600;
        white-space: nowrap;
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
        background: #fafbfc;
        border-radius: 6px;
    }

    .space {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 100%;
        min-height: 82px;
        padding: 0.65rem;
        box-sizing: border-box;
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
        background: #ffedd5;
        border-color: #f97316;
        color: #9a3412;
        cursor: not-allowed;
    }

    .space.maintenance {
        background: #fef3c7;
        border-color: #eab308;
        color: #854d0e;
        cursor: not-allowed;
    }

    .space.inactive {
        background: #e5e7eb;
        border-color: #9ca3af;
        color: #374151;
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
        background: #f97316;
        border-color: #f97316;
    }

    .legend-swatch.maintenance {
        background: #eab308;
        border-color: #eab308;
    }

    .legend-swatch.inactive {
        background: #9ca3af;
        border-color: #9ca3af;
    }


    @media (max-width: 850px) {
        .floor-header {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .floor-stats {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .floor-stats {
            max-width: 100%;
        }
    }


    @media (max-width: 480px) {
        .parking-container {
            padding: 1rem;
        }

        .floor-section {
            padding: 0.75rem;
        }

        .floor-title-bar {
            grid-template-columns: 1fr;
        }

        .floor-title-with-status,
        .floor-title p {
            grid-column: 1;
        }

        .floor-title-bar {
            flex-wrap: wrap;
        }

        .floor-stats {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 4px;
        }

        .stat-box {
            padding: 0.6rem 0.1rem;
        }

        .stat-number {
            font-size: 1.1rem;
        }

        .stat-label {
            font-size: 0.58rem;
        }

        .parking-map {
            grid-template-columns: repeat(auto-fill, minmax(75px, 1fr));
            gap: 0.5rem;
            padding: 0.75rem;
        }

        .space {
            min-height: 75px;
        }

        .parking-legend {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
        }
    }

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

    /* Recepción conserva estadísticas verticales */
    #reception-parking-map .floor-stats {
        display: grid;
        grid-template-columns: 1fr;
        padding: 0;
        margin: 0;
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

    .floor-header > .floor-stats,
    .floor-stats {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 8px;
        width: 100%;
        min-width: 0;
    }

    .floor-stats .stat-box {
        min-width: 0;
        width: 100%;
        box-sizing: border-box;
        padding: 0.75rem 0.2rem;
    }

    .floor-stats .stat-label {
        font-size: 0.68rem;
        white-space: nowrap;
    }

    @media (max-width: 480px) {
        .floor-header > .floor-stats,
        .floor-stats {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 4px;
        }

        .floor-stats .stat-label {
            font-size: 0.55rem;
        }
    }
    .floor-title-bar {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }

    .floor-title-with-status {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .floor-title .button {
        margin: 0;
    }
</style>
