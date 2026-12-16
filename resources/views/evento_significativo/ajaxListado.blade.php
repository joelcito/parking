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
                        <td>
                            {{ ucfirst(str_replace('_', ' ', $evento->estado)) }}
                            @if ($evento->estado === 'observado')
                                <details class="observaciones-siat">
                                    <summary>Ver motivos</summary>
                                    @forelse ($paquetes[$evento->cufd_evento_id][$evento->codigo_recepcion] ?? [] as $facturas)
                                        <strong>Facturas del paquete: {{ $facturas->pluck('numero_fiscal')->join(', ') }}</strong>
                                        @php
                                            $mensajes = data_get($facturas->first()->respuesta_siat, 'resultado.RespuestaServicioFacturacion.mensajesList') ?? [];
                                        @endphp
                                        @forelse (array_is_list($mensajes) ? $mensajes : [$mensajes] as $mensaje)
                                            <p>
                                                @isset($mensaje['numeroArchivo'])Archivo {{ $mensaje['numeroArchivo'] }} ·@endisset
                                                @isset($mensaje['codigo'])Código {{ $mensaje['codigo'] }} ·@endisset
                                                {{ $mensaje['descripcion'] ?? 'Sin descripción del SIAT' }}
                                            </p>
                                        @empty
                                            <p>El SIAT no devolvió motivos detallados.</p>
                                        @endforelse
                                    @empty
                                        <p>No hay detalles guardados. Pulsa Consultar validación.</p>
                                    @endforelse
                                </details>
                            @endif
                        </td>
                        <td>{{ $evento->codigo_recepcion ?? '—' }}</td>
                        <td>
                            @if (in_array($evento->estado, ['pendiente_registro', 'pendiente_envio', 'pendiente_validacion', 'observado'], true))
                                <button type="button" class="button primary" data-metodo="POST"
                                    data-accion="{{ route('evento_significativo.registrar', ['id' => $evento->id, 'reenviar' => $evento->estado === 'observado' ? 1 : null]) }}"
                                    data-confirmar="{{ $evento->estado === 'observado' ? '¿Consultar al SIAT y reenviar los paquetes que sigan observados con los XML actuales de la base de datos, sin modificarlos?' : '¿Continuar con el procesamiento del evento y consultar sus paquetes?' }}">
                                    {{ match ($evento->estado) {
                                        'pendiente_registro' => 'Reintentar registro',
                                        'pendiente_envio' => 'Continuar envío',
                                        'observado' => 'Consultar y reenviar',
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
