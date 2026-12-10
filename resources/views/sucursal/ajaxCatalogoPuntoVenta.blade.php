<div class="table-wrap">
    @if ($registros->isEmpty())
        <p class="empty">No hay registros sincronizados para este punto de venta. Usa el botón de arriba para consultar SIAT.</p>
    @else
        <table data-datatable aria-label="{{ $catalogo === 'actividades' ? 'Actividades económicas' : 'Productos y servicios SIAT' }}">
            <thead><tr>
                <th>Actividad económica</th>
                @if ($catalogo === 'productos')<th>Código de producto / servicio</th>@endif
                <th>Descripción</th>
                @if ($catalogo === 'actividades')<th>Tipo de actividad</th>@endif
            </tr></thead>
            <tbody>
                @foreach ($registros as $registro)
                    <tr>
                        <td>{{ $catalogo === 'actividades' ? $registro->codigo_caeb : $registro->codigo_actividad }}</td>
                        @if ($catalogo === 'productos')<td>{{ $registro->codigo_producto }}</td>@endif
                        <td>{{ $catalogo === 'actividades' ? $registro->descripcion : $registro->descripcion_producto }}</td>
                        @if ($catalogo === 'actividades')<td>{{ $registro->tipo_actividad }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
