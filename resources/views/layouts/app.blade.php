@extends('layouts.parqueo')

@section('body')
    @include('partials.menu')
    <div class="workspace">
        @include('partials.header')
        <main id="app" @hasSection('demo') data-demo @endif data-module="{{ $module ?? '' }}" data-history-url="{{ route('parqueo.historial.datos') }}">
            @yield('content')
        </main>
        @include('partials.footer')
    </div>
    @include('partials.feedback')
    @yield('modals')
@endsection

@push('scripts')
    @if (!in_array(($module ?? ''), [
        'pisos',
        'recepcion',
        'configuracion',
        'personas',
        'cobros',
        'historial',
        'cajas',
    ]))
        <script src="{{ asset('assets/parqueo/js/demo.js') }}"></script>
    @endif

    @if (($module ?? '') === 'pisos')
        <script src="{{ asset('assets/parqueo/js/pisos.js') }}"></script>
        <script src="{{ asset('assets/parqueo/js/espacios.js') }}?v={{ filemtime(public_path('assets/parqueo/js/espacios.js')) }}"></script>
    @endif

    @if (($module ?? '') === 'configuracion')
    <script src="{{ asset('assets/parqueo/js/configuracion.js') }}?v={{ filemtime(public_path('assets/parqueo/js/configuracion.js')) }}"></script>
    @endif

    @if (($module ?? '') === 'recepcion')
    <script src="{{ asset('assets/parqueo/js/recepcion.js') }}?v={{ filemtime(public_path('assets/parqueo/js/recepcion.js')) }}"></script>
    @endif
    @if (($module ?? '') === 'cobros')
        <script src="{{ asset('assets/parqueo/js/cobros.js') }}?v={{ filemtime(public_path('assets/parqueo/js/cobros.js')) }}"></script>
    @endif
        @if (($module ?? '') === 'facturas')
        <script src="{{ asset('assets/parqueo/js/facturas.js') }}?v={{ filemtime(public_path('assets/parqueo/js/facturas.js')) }}"></script>
    @endif
    @if (($module ?? '') === 'historial')
    <script src="{{ asset('assets/parqueo/js/historial.js') }}?v={{ filemtime(public_path('assets/parqueo/js/historial.js')) }}"></script>
    @endif
    @if (($module ?? '') === 'cajas')
   <script src="{{ asset('assets/parqueo/js/caja.js') }}?v={{ filemtime(public_path('assets/parqueo/js/caja.js')) }}"></script>
    @endif
@endpush

