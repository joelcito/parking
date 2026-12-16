@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button
        class="button primary"
        id="btn-cerrar-caja"
        data-action="cash-close"
        style="display: none;"
    >
        @include('partials.icon', ['name' => 'wallet'])
        Cerrar caja
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Cajas y turnos',
        'description' => 'Control de ingresos y efectivo de tu caja.'
    ])

    {{-- Estado sin caja abierta --}}
    <section class="card" id="panel-sin-caja" style="display: none;">
        <div class="card-header">
            <div class="card-title">Apertura de caja</div>
            <span class="badge">Sin caja abierta</span>
        </div>

        <div class="card-body">
            <p>No existe una caja abierta actualmente. Registra el fondo inicial para comenzar un nuevo turno.</p>

            <form id="form-abrir-caja">
                @csrf

                <div class="form-group">
                    <label for="fondo-inicial">Fondo inicial (Bs)</label>
                    <input
                        class="input"
                        type="number"
                        id="fondo-inicial"
                        name="fondo_inicial"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="observaciones-apertura">Observaciones</label>
                    <textarea
                        class="input"
                        id="observaciones-apertura"
                        name="observaciones_apertura"
                        rows="3"
                        placeholder="Observaciones de apertura..."
                    ></textarea>
                </div>

                <button class="button primary" type="submit" id="btn-abrir-caja">
                    @include('partials.icon', ['name' => 'wallet'])
                    Abrir caja
                </button>
            </form>
        </div>
    </section>

    {{-- Información de caja abierta --}}
    <div id="panel-caja-abierta" style="display: none;">

        <div class="stats">
            <div class="stat">
                <span class="stat-label">Estado de caja</span>
                <div class="stat-icon">
                    @include('partials.icon', ['name' => 'wallet'])
                </div>
                <div class="stat-value" id="caja-estado">Abierta</div>
                <div class="stat-note" id="caja-responsable">Responsable: --</div>
            </div>

            <div class="stat">
                <span class="stat-label">Fondo de apertura</span>
                <div class="stat-icon">
                    @include('partials.icon', ['name' => 'receipt'])
                </div>
                <div class="stat-value" id="caja-fondo">Bs 0,00</div>
                <div class="stat-note" id="caja-fecha-apertura">--</div>
            </div>

            <div class="stat">
                <span class="stat-label">Ingresos en efectivo</span>
                <div class="stat-icon">
                    @include('partials.icon', ['name' => 'plus'])
                </div>
                <div class="stat-value" id="caja-efectivo">Bs 0,00</div>
                <div class="stat-note">Cobros del turno</div>
            </div>

            <div class="stat">
                <span class="stat-label">Saldo esperado</span>
                <div class="stat-icon">
                    @include('partials.icon', ['name' => 'chart'])
                </div>
                <div class="stat-value" id="caja-saldo-esperado">Bs 0,00</div>
                <div class="stat-note">Fondo inicial + efectivo</div>
            </div>
        </div>

        {{-- Resumen de ingresos --}}
        <section class="card">
            <div class="card-header">
                <div class="card-title">Resumen de ingresos</div>
                <span class="card-meta">Cobros del turno actual</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>MÉTODO DE PAGO</th>
                            <th>TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Efectivo</td>
                            <td id="resumen-efectivo">Bs 0,00</td>
                        </tr>
                        <tr>
                            <td>Tarjeta</td>
                            <td id="resumen-tarjeta">Bs 0,00</td>
                        </tr>
                        <tr>
                            <td>Transferencia</td>
                            <td id="resumen-transferencia">Bs 0,00</td>
                        </tr>
                        <tr>
                            <td>Otros métodos</td>
                            <td id="resumen-otros">Bs 0,00</td>
                        </tr>
                        <tr>
                            <th>Total recaudado</th>
                            <th id="resumen-total">Bs 0,00</th>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

    </div>

    {{-- Historial de cajas --}}
<section class="card" id="panel-historial-cajas">
    <div class="card-header">
        <div class="card-title">Historial de cajas</div>
        <span class="card-meta">Últimas 50 jornadas</span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>APERTURA</th>
                    <th>CIERRE</th>
                    <th>RESPONSABLE APERTURA</th>
                    <th>RESPONSABLE CIERRE</th>
                    <th>FONDO INICIAL</th>
                    <th>TOTAL RECAUDADO</th>
                    <th>EFECTIVO CONTADO</th>
                    <th>DIFERENCIA</th>
                    <th>ESTADO</th>
                </tr>
            </thead>
            <tbody id="caja-historial-body">
                <tr>
                    <td colspan="9" class="text-center">
                        Cargando historial...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

   <div class="notice" id="caja-notice" style="display: none;"></div>
@endsection

@section('modals')
    @include('cajas.components.modal-cash-close')
@endsection

@push('scripts')
<script>
    window.CajaConfig = {
        actual: @json(route('caja.actual')),
        abrir: @json(route('caja.abrir')),
        cerrar: @json(route('caja.cerrar')),
        historial: @json(route('caja.historial')),
        csrf: @json(csrf_token())
    };
</script>
@endpush
