    <aside class="sidebar">
        <a class="brand" href="{{ route('parking.index', 'recepcion') }}"><span class="brand-icon">P<span>•</span></span><span>parqueo<span class="brand-caption">CENTRO DE OPERACIONES</span></span></a>
        <div class="location"><span class="location-icon">▦</span><div>Parqueo Central<small>Sede principal · Caracas</small></div><span class="online"></span></div>
        <nav id="navigation" aria-label="Navegación principal">
            @foreach ($navigation as $group => $items)
                @php $itemsVisibles = []; @endphp

                @foreach ($items as $id => $label)
                    @php
                        $permiso = config('parqueo.permissions.'.$id);
                    @endphp

                    @if ($permiso && auth()->user()->tienePermiso($permiso))
                        @php $itemsVisibles[$id] = $label; @endphp
                    @endif
                @endforeach

                @if (count($itemsVisibles))
                    <div class="nav-heading">{{ $group }}</div>

                    @foreach ($itemsVisibles as $id => $label)
                        <a class="nav-link {{ $module === $id ? 'active' : '' }}"
                        href="{{ route('parking.index', $id) }}"
                        @if ($module === $id) aria-current="page" @endif>
                            <span class="nav-icon">
                                @include('partials.icon', [
                                    'name' => config('parqueo.icons.'.$id, 'grid')
                                ])
                            </span>
                            {{ $label }}
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="sidebar-bottom">
            <form method="POST" action="{{ route('logout') }}" data-logout data-redirect="{{ route('login') }}">@csrf<button type="submit" class="button full logout-button">Cerrar sesión</button></form>
            <span class="demo-dot"></span> Entorno de demostración<small>Las operaciones se reinician al cambiar de página.</small>
        </div>
    </aside>

