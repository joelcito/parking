<div class="table-wrap">
    <table data-datatable aria-label="Listado de puntos de venta">
        <thead>
            <tr>
                <th>Código Punto venta</th>
                <th>Nombre Punto venta</th>
                <th>Tipo Punto venta</th>
                <th>Ambiente</th>
                <th>Cuis</th>
                <th>Version</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($puntoVentas as $puntoVenta)
                <tr>
                    <td>{{ $puntoVenta->codigoPuntoVenta }}</td>
                    <td>{{ $puntoVenta->nombrePuntoVenta }}</td>
                    <td>{{ $puntoVenta->tipoPuntoVenta }}</td>
                    <td>
                        @if ($puntoVenta->codigo_ambiente == 2)
                            <span class="badge yellow">DESARROLLO</span>
                        @else
                            <span class="badge">PRODUCCIÓN</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $cuis = $puntoVenta->cuisVigente();
                        @endphp
                        @if($cuis)
                            <div class="row">
                                <div class="col-md-6">
                                    Codigo:
                                </div>
                                <div class="col-md-6">
                                    {{ $cuis->codigo }}
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    Vigencia:
                                </div>
                                <div class="col-md-6">
                                    {{ $cuis->fechaVigencia }}
                                </div>
                            </div>
                        @endif
                    </td>
                    <td>
                        {{ config('control.VERSION') }}
                    </td>
                    <td>
                        <div class="sucursal-acciones">
                            <button class="button sucursal-accion" type="button" onclick="cuis({{ $puntoVenta->id }})" aria-label="CUIS" title="CUIS">@include('partials.icon', ['name' => 'profile'])</button>
                            <button class="button sucursal-accion" type="button" onclick="actividadesEconomicas({{ $puntoVenta->id }})" aria-label="Actividades económicas" title="Actividades económicas">@include('partials.icon', ['name' => 'list'])</button>
                            <button class="button sucursal-accion" type="button" onclick="productosServicios({{ $puntoVenta->id }})" aria-label="Productos y servicios" title="Productos y servicios">@include('partials.icon', ['name' => 'boxes'])</button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
