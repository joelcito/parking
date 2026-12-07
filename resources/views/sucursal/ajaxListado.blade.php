<div class="table-wrap">
    <table data-datatable aria-label="Listado de sucursales">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Dirección</th>
                <th>Celular</th>
                <th>Municipio</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sucursales as $sucursal)
                <tr>
                    <td>{{ $sucursal->codigo_sucursal }}</td>
                    <td>{{ $sucursal['nombre'] }}</td>
                    <td>{{ $sucursal['direccion'] }}</td>
                    <td>{{ $sucursal['celular'] }}</td>
                    <td>{{ $sucursal['municipio'] }}</td>
                    <td>{{ $sucursal['estado'] }}</td>
                    <td>
                        <div class="sucursal-acciones">
                            <button class="button sucursal-accion" type="button" onclick="modalPuntoVentas('{{ $sucursal->id }}')" aria-label="Ver puntos de venta" title="Ver puntos de venta">@include('partials.icon', ['name' => 'home'])</button>
                            <button class="button sucursal-accion sucursal-accion-editar" type="button" onclick='editarSucursal(@json($sucursal))' aria-label="Editar sucursal" title="Editar">@include('partials.icon', ['name' => 'edit'])</button>
                            <button class="button sucursal-accion sucursal-accion-eliminar" type="button" aria-label="Eliminar sucursal" title="Eliminar" data-sucursal-id="{{ $sucursal->id }}" data-sucursal-nombre="{{ $sucursal->nombre }}" onclick="eliminar(this.dataset.sucursalId, this.dataset.sucursalNombre)">@include('partials.icon', ['name' => 'delete'])</button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
