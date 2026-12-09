<div class="card-header">
    <h2 class="card-title">{{ $titulo }}</h2>
    <button class="button primary" type="button" data-sincronizar="{{ route('sincronizacion.sincronizar', $catalogo) }}">
        Sincronizar
    </button>
</div>
<div class="table-wrap">
    @if ($registros->isEmpty())
        <p class="empty">No hay registros sincronizados.</p>
    @else
        <table data-datatable aria-label="{{ $titulo }}">
            <thead>
                <tr>
                    <th scope="col">Código clasificador</th>
                    <th scope="col">Descripción</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($registros as $registro)
                    <tr>
                        <td>{{ $registro->codigo_clasificador }}</td>
                        <td>{{ $registro->descripcion }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
