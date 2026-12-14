<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Acceso' }} · Parqueo</title>
    <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap/modal.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables/dataTables.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/parqueo/css/styles.css') }}?v={{ filemtime(public_path('assets/parqueo/css/styles.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/parqueo/css/plugins.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
    <script src="{{ asset('assets/parqueo/js/qz-tray.js') }}"></script>
<script src="{{ asset('assets/parqueo/js/impresora.js') }}"></script>
    @yield('css')
    @stack('styles')
</head>
<body class="@yield('body-class')">
    @yield('body')
    @include('partials.scripts')
    @stack('scripts')
    @yield('js')
</body>
</html>
