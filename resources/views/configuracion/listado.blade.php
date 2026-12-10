@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Configuración',
        'description' => 'Administra la información general y los horarios de atención del parqueo.'
    ])

    <section class="card">
        <div class="card-header">
            <div class="card-title">Datos del establecimiento</div>
        </div>

        <form id="config-form" class="card-body" data-url-datos="{{ route('configuracion.show') }}" data-url-guardar="{{ route('configuracion.update') }}">
            <h3>Homologación del servicio de parqueo</h3>
            <div class="form-row configuracion-datos-generales">
                <div><label for="actividad_economica_siat">Actividad económica SIAT</label><select id="actividad_economica_siat" name="actividad_economica_siat" class="js-select2"><option value="">Cargando actividades…</option></select></div>
                <div><label for="producto_siat">Servicio SIAT</label><select id="producto_siat" name="producto_siat" class="js-select2"><option value="">Seleccione una actividad</option></select></div>
                <div><label for="unidad_medida_siat">Unidad de medida SIAT</label><select id="unidad_medida_siat" name="unidad_medida_siat" class="js-select2"><option value="">Cargando unidades…</option></select></div>
            </div>
            <p class="notice">Cada factura incluirá una leyenda elegida aleatoriamente de las ocho leyendas de servicios de la Ley N° 453.</p>

            @csrf

            <div class="form-row configuracion-datos-generales">
                <div>
                    <label for="nombre-comercial">Nombre comercial *</label>
                    <input
                        id="nombre-comercial"
                        name="nombre_comercial"
                        class="input"
                        maxlength="150"
                        placeholder="Ej. Parqueo Central"
                        required
                    >
                </div>

                <div>
                    <label for="razon_social">Razón social</label>
                    <input
                        id="razon_social"
                        name="razon_social"
                        class="input"
                        maxlength="50"
                        placeholder="Ingrese la razón social"
                    >
                </div>
                <div>
                    <label for="nit">Identificación fiscal (NIT)</label>
                    <input
                        id="nit"
                        name="nit"
                        class="input"
                        maxlength="50"
                        placeholder="Ingrese el NIT"
                    >
                </div>
            </div>
            <div class="form-row configuracion-datos-generales">
                <div>
                    <label for="codigo_sistema">Codigo de Sistema</label>
                    <input id="codigo_sistema" name="codigo_sistema" class="input" maxlength="50" placeholder="Ingrese el Codigo de sistema" >
                </div>
                <div>
                    <label for="codigo_cafc">Codigo de Cafc</label>
                    <input id="codigo_cafc" name="codigo_cafc" class="input" maxlength="50" placeholder="Ingrese el codigo Cafc" >
                </div>
                <div>
                    <label for="modalidad">Modalidad</label>
                    <select name="modalidad" id="modalidad" class="input">
                        <option value="ONLINE">En linea</option>
                        <option value="OFFLINE">Fuera de Linea</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label for="api_token">Api Key</label>
                    <input id="api_token" name="api_token" class="input" placeholder="Ingrese el Api Key" >
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label for="direccion">Dirección</label>
                    <input
                        id="direccion"
                        name="direccion"
                        class="input"
                        maxlength="255"
                        placeholder="Dirección del establecimiento"
                    >
                </div>

                <div>
                    <label for="moneda">Moneda *</label>
                    <select id="moneda" name="moneda" class="input" required>
                        <option value="BOB">BOB - Boliviano (Bs)</option>
                        <option value="USD">USD - Dólar estadounidense ($)</option>
                        <option value="EUR">EUR - Euro (€)</option>
                    </select>
                    <input type="hidden" id="simbolo-moneda" name="simbolo_moneda" value="Bs">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label for="hora-apertura">Hora de apertura</label>
                    <input
                        type="time"
                        id="hora-apertura"
                        name="hora_apertura"
                        class="input"
                    >
                </div>

                <div>
                    <label for="hora-cierre">Hora de cierre</label>
                    <input
                        type="time"
                        id="hora-cierre"
                        name="hora_cierre"
                        class="input"
                    >
                </div>
            </div>

            <div class="mb-4">
                <label for="estado">Estado del establecimiento</label>
                <select id="estado" name="estado" class="input" required>
                    <option value="1">Habilitado</option>
                    <option value="0">Deshabilitado</option>
                </select>
            </div>

            <div class="form-actions" style="display: flex; justify-content: flex-end; align-items: center; margin-top: 28px;">
                <button class="button primary" type="submit">
                    <i class="fas fa-save"></i>
                    Guardar configuración
                </button>
            </div>
        </form>
    </section>
@endsection
