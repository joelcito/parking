@extends('layouts.parqueo')

@section('body-class', 'signed-out')

@section('body')
  <section class="login-screen" id="login-screen" aria-label="Inicio de sesión">
    <div class="login-story">
      <div class="brand"><span class="brand-icon">P<span>•</span></span><span>parqueo<span class="brand-caption">CENTRO DE OPERACIONES</span></span></div>
      <div class="login-story-content"><div class="login-kicker">TU PARQUEO, BAJO CONTROL</div><h2>Una entrada.<br>Todo en orden.</h2><p>Recepción, espacios y cobros.<br>Todo lo que necesitas, en un solo lugar.</p><div class="login-illustration" aria-hidden="true"><div class="login-parking">P</div><div class="login-road"></div><div class="login-car"><span></span><i></i><b></b></div><div class="login-gate"><span></span></div><div class="login-status">✓ &nbsp; Acceso autorizado</div></div></div>
      <div class="login-story-footer">Parqueo Central <span>Sede principal · Caracas</span></div>
    </div>
    <div class="login-panel"><div class="login-box"><span class="badge">Prototipo de demostración</span><h1>Bienvenido de nuevo</h1><p class="login-description">Ingresa para comenzar tu jornada.</p>
      <form id="login-form" method="POST" action="{{ route('login') }}" data-redirect="{{ route('home') }}">
        @csrf
        <label for="login-user">Usuario o correo electrónico</label><input id="login-user" autofocus class="input" name="username" value="{{ old('username') }}" autocomplete="username" placeholder="Ej. admin" required>
        <div class="login-password-label"><label for="login-password">Contraseña</label></div>
        <div class="password-field"><input id="login-password" class="input" type="password" name="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required><button type="button" id="toggle-password" aria-label="Mostrar contraseña" aria-pressed="false">Ver</button></div>
        <p id="login-error" class="login-error" role="alert" @if (! $errors->any()) hidden @endif>No se pudo iniciar sesión. Verifica el usuario y la contraseña o espera un momento si realizaste varios intentos.</p>
        <button class="button primary full login-submit" type="submit">Iniciar sesión</button>
      </form>
      <div class="login-demo"><strong>Prueba el sistema</strong><p>Usuario: <b>admin</b> &nbsp;·&nbsp; Contraseña: <b>demo123</b></p><button type="button" class="text-button" id="fill-demo">Completar datos de prueba</button></div>
      <p class="login-footnote">Acceso protegido con autenticación de Laravel.<br>Las operaciones de parqueo son de demostración.</p>
    </div><div class="login-panel-footer">Parqueo · Centro de operaciones</div></div>
  </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/parqueo/js/login.js') }}"></script>
@endpush

