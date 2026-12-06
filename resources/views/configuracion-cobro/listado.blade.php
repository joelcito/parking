@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Configuración de cobro',
        'description' => 'Administra tolerancias, modalidades de cobro, tarifas diarias y recargos.'
    ])

    <div class="section-grid">
        <article class="module-card">
            <div class="module-icon">
                @include('partials.icon', ['name' => 'car'])
            </div>
            <h3>Automóviles</h3>
            <p>Configuración de cobro para vehículos livianos.</p>
            <button class="button full" type="button"
                onclick="abrirConfiguracionCobro('vehiculo')">
                Configurar
            </button>
        </article>

        <article class="module-card">
            <div class="module-icon">
                @include('partials.icon', ['name' => 'bike'])
            </div>
            <h3>Motocicletas</h3>
            <p>Configuración de cobro para motocicletas.</p>
            <button class="button full" type="button"
                onclick="abrirConfiguracionCobro('motocicleta')">
                Configurar
            </button>
        </article>
    </div>
@endsection

@section('modals')
    @include('configuracion-cobro.components.modal-configuracion')
@endsection

@push('scripts')
<script>
   

function abrirConfiguracionCobro(tipo) {
    const contenido = window.Parqueo.openModal('configuracion-cobro');
    if (!contenido) return;

    const form = contenido.find('#configuracion-cobro-form')[0];
    form.reset();

    contenido.find('#configuracion-cobro-tipo').val(tipo);
    contenido.find('#configuracion-cobro-titulo').text(
        tipo === 'vehiculo' ? 'Automóviles' : 'Motocicletas'
    );

    window.Parqueo.request({
        url: `/parqueo/configuracion-cobro/${tipo}`,
        method: 'GET'
    }).done(response => {
        const datos = response.data;

        if (!datos) {
            contenido.find('[name="minutos_tolerancia"]').val(10);
            contenido.find('[name="tarifa_diaria"]').val(0);
            contenido.find('[name="recargo_ticket_extraviado"]').val(0);
            contenido.find('[name="estado"]').val('1');
            return;
        }

        contenido.find('[name="minutos_tolerancia"]').val(datos.minutos_tolerancia);
        contenido.find('[name="tarifa_diaria"]').val(datos.tarifa_diaria);
        contenido.find('[name="recargo_ticket_extraviado"]').val(datos.recargo_ticket_extraviado);
        contenido.find('[name="estado"]').val(datos.estado ? '1' : '0');

    }).fail(xhr => {
        window.Parqueo.notify(
            xhr.responseJSON?.message || 'No se pudo cargar la configuración.',
            'error'
        );
    });
}

function guardarConfiguracionCobro(event) {
    event.preventDefault();

    const form = document.getElementById('configuracion-cobro-form');

    if (!form.reportValidity()) return;

    const datos = Object.fromEntries(new FormData(form).entries());
    datos.estado = datos.estado === '1' ? 1 : 0;

    window.Parqueo.request({
        url: '/parqueo/configuracion-cobro',
        method: 'POST',
        data: datos
    }).done(response => {
        window.Parqueo.notify(
            response.message || 'Configuración guardada correctamente.',
            'success'
        );

        window.Parqueo.closeModal();

    }).fail(xhr => {
        console.error('Error al guardar configuración:', xhr.responseJSON);

        window.Parqueo.notify(
            xhr.responseJSON?.message || 'No se pudo guardar la configuración.',
            'error'
        );
    });
}


function guardarConfiguracionCobro(event) {
    event.preventDefault();

    const form = document.getElementById('configuracion-cobro-form');

    if (!form.reportValidity()) return;

    const datos = Object.fromEntries(new FormData(form).entries());
    datos.estado = (datos.estado === '1' || datos.estado === 'true') ? 1 : 0;

    window.Parqueo.request({
        url: '/parqueo/configuracion-cobro',
        method: 'POST',
        data: datos
    }).done(response => {
        window.Parqueo.notify(
            response.message || 'Configuración guardada correctamente.',
            'success'
        );

        window.Parqueo.closeModal();
    }).fail(xhr => {
        console.error('Error al guardar configuración:', xhr.responseJSON);

        window.Parqueo.notify(
            xhr.responseJSON?.message || 'No se pudo guardar la configuración.',
            'error'
        );
    });
}


</script>
@endpush