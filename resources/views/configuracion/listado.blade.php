@extends('layouts.app')
@section('demo', 'true')

@section('content')
    @include('partials.page-heading', ['heading' => 'Configuración', 'description' => 'Información del establecimiento y preferencias de la demostración.'])
    <section class="card">
        <div class="card-header">
            <div class="card-title">Datos del parqueo</div>
        </div>
        <form id="config-form" class="card-body">
            <div class="form-row">
                <div>
                    <label for="business-name">Nombre comercial</label>
                    <input id="business-name" class="input" value="Parqueo Central" required>
                </div>
                <div>
                    <label for="business-tax">Identificación fiscal</label>
                    <input id="business-tax" class="input" value="J-00000000-0 (ejemplo)">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label for="business-address">Dirección</label>
                    <input id="business-address" class="input" value="Sede principal · Caracas">
                </div>
                <div>
                    <label for="business-currency">Moneda</label>
                    <select class="js-select2" id="business-currency">
                        <option>USD · Dólar estadounidense</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label for="business-hours">Horario</label>
                    <input id="business-hours" class="input" value="08:00 a 22:00">
                </div>
                <div>
                    <label for="business-grace">Minutos de tolerancia</label>
                    <input id="business-grace" class="input" type="number" min="0" value="10">
                </div>
            </div>
            <p class="notice">Formulario de muestra. Las preferencias no modifican otros módulos ni se guardan al recargar.</p>
            <button class="button primary" type="submit">Guardar demostración</button>
        </form>
    </section>
@endsection



