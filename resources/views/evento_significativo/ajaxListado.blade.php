<template>
    <option value="">{{ $cufds->isEmpty() ? 'No hay CUFD disponibles en el plazo de 72 horas' : 'Selecciona el CUFD utilizado' }}</option>
    @foreach ($cufds as $cufd)
        <option value="{{ $cufd->id }}" data-inicio="{{ $cufd->primera_emision }}">#{{ $cufd->id }} · {{ $cufd->fecha_vigencia }} · {{ $cufd->pendientes }} pendientes</option>
    @endforeach
</template>
<div class="table-wrap">
    @if ($eventos->isEmpty())
        <p class="empty">No hay eventos registrados en este punto de venta.</p>
    @else
        <table data-datatable aria-label="Eventos significativos">
            <thead>
                <tr>
                    <th>Nº</th><th>Motivo</th><th>Descripción</th><th>Inicio</th><th>Fin</th>
                    <th>Vigencia CUFD</th><th>Estado</th><th>Código de recepción</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eventos as $evento)
                    <tr>
                        <td>{{ $evento->id }}</td>
                        <td>{{ $evento->motivo }}</td>
                        <td>{{ $evento->descripcion }}</td>
                        <td>{{ $evento->fecha_ini_evento }}</td>
                        <td>{{ $evento->fecha_fin_evento }}</td>
                        <td>{{ $evento->fecha_vigencia }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $evento->estado)) }}</td>
                        <td>{{ $evento->codigo_recepcion ?? '—' }}</td>
                        <td>
                            @if (in_array($evento->estado, ['pendiente_registro', 'pendiente_envio', 'pendiente_validacion', 'observado'], true))
                                <button type="button" class="button primary" data-metodo="POST"
                                    data-accion="{{ route('evento_significativo.registrar', $evento->id) }}"
                                    data-confirmar="¿Continuar con el procesamiento del evento y consultar sus paquetes?">
                                    {{ match ($evento->estado) {
                                        'pendiente_registro' => 'Reintentar registro',
                                        'pendiente_envio' => 'Continuar envío',
                                        default => 'Consultar validación',
                                    } }}
                                </button>
                            @elseif ($evento->estado === 'borrador')
                                <button type="button" class="button primary" data-metodo="POST"
                                    data-accion="{{ route('evento_significativo.registrar', $evento->id) }}"
                                    data-confirmar="¿Solicitar un nuevo CUFD y registrar este evento en el SIAT?">Registrar en SIAT</button>
                                <button type="button" class="button"
                                    data-editar="{{ json_encode(collect($evento)->only(['id','siat_evento_significativo_id','cufd_evento_id','descripcion','fecha_ini_evento','fecha_fin_evento'])) }}">Editar</button>
                                <button type="button" class="button" data-metodo="DELETE"
                                    data-accion="{{ route('evento_significativo.eliminar', $evento->id) }}"
                                    data-confirmar="¿Eliminar este borrador?">Eliminar</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
