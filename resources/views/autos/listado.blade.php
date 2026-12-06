@extends('layouts.app')

@section('page-actions')
    <button class="button primary" type="button" onclick="modalNuevoAuto()">
        @include('partials.icon', ['name' => 'plus'])
        Nuevo vehículo
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Vehículos',
        'description' => 'Registro y administración de vehículos de propietarios y personal administrativo. Los vehículos de clientes se registran desde Recepción.'
        
        ])

    <section class="card">
        <div class="card-header">
            <div class="card-title">Vehículos registrados</div>
        </div>

        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>PLACA</th>
                        <th>TIPO</th>
                        <th>CATEGORÍA</th>
                        <th>PERSONA</th>
                        <th>ESTADO</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($autos as $auto)
                        <tr>
                            <td>{{ $auto->placa }}</td>
                            <td>
                                {{ $auto->tipo === 'vehiculo' ? 'Vehículo' : 'Motocicleta' }}
                            </td>
                            <td>
                                {{ ucfirst($auto->categoria_parqueo) }}
                            </td>
                            <td>
                                {{ $auto->persona?->nombre_completo ?? '—' }}
                            </td>
                            <td>
                                @if($auto->estado)
                                    <span class="badge">Activo</span>
                                @else
                                    <span class="badge gray">Inactivo</span>
                                @endif
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="text-button"
                                    onclick="editarAuto(this)"
                                    data-id="{{ $auto->id }}"
                                    data-placa="{{ $auto->placa }}"
                                    data-tipo="{{ $auto->tipo }}"
                                    data-categoria="{{ $auto->categoria_parqueo }}"
                                    data-persona="{{ $auto->persona_id }}"
                                    data-update-url="{{ url('/parqueo/autos/'.$auto->id) }}">
                                    Editar
                                </button>

                                <button
                                    type="button"
                                    class="text-button"
                                    onclick="confirmarCambioEstadoAuto(this, {{ $auto->id }}, {{ $auto->estado ? 'true' : 'false' }})">
                                    {{ $auto->estado ? 'Desactivar' : 'Activar' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">
                                No hay vehículos registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    @include('autos.components.modal-auto')
@endsection


@push('scripts')
<script>
    
    
    function filtrarPersonasAuto() {
        const categoria = $('#auto-categoria').val();
        const select = $('#auto-persona');

        // Guardar las opciones originales una sola vez.
        if (!select.data('opciones-originales')) {
            select.data('opciones-originales', select.html());
        }

        const opcionesOriginales = select.data('opciones-originales');

        // Restaurar todas las personas antes de filtrar.
        select.html(opcionesOriginales);

        if (!categoria) {
            select.val('');
            select.prop('disabled', true);
            return;
        }

        // Conservar únicamente las personas de la categoría seleccionada.
        select.find('option[data-tipo]').each(function () {
            if ($(this).data('tipo') !== categoria) {
                $(this).remove();
            }
        });

        select.prop('disabled', false);
        select.prop('required', true);
    }




    function modalNuevoAuto() {
        const contenido = window.Parqueo.openModal('auto');
        if (!contenido) return;

        const form = contenido.find('#auto-form')[0];
        const select = contenido.find('#auto-persona');

        form.reset();

        // Recuperar todas las personas originales del selector.
        const opcionesOriginales = select.data('opciones-originales');

        if (opcionesOriginales) {
            select.html(opcionesOriginales);
        } else {
            select.data('opciones-originales', select.html());
        }

        form.action = @json(url('/parqueo/autos'));

        contenido.find('#auto-modal-title').text('Nuevo vehículo');
        contenido.find('#auto-method').val('POST');

        select.prop('disabled', true);
        select.html('<option value="">Primero selecciona una categoría</option>');
    }

    function editarAuto(button) {
        const contenido = window.Parqueo.openModal('auto');
        if (!contenido) return;

        const form = contenido.find('#auto-form')[0];
        const datos = button.dataset;
        const select = contenido.find('#auto-persona');

        form.reset();

        // Recuperar todas las personas originales.
        const opcionesOriginales = select.data('opciones-originales');

        if (opcionesOriginales) {
            select.html(opcionesOriginales);
        } else {
            select.data('opciones-originales', select.html());
        }

        form.action = datos.updateUrl;

        contenido.find('#auto-modal-title').text('Editar vehículo');
        contenido.find('#auto-method').val('PUT');

        contenido.find('#auto-placa').val(datos.placa);
        contenido.find('#auto-tipo').val(datos.tipo);
        contenido.find('#auto-categoria').val(datos.categoria);

        // Filtrar personas según la categoría del vehículo.
        filtrarPersonasAuto();

        // Seleccionar la persona responsable.
        select.val(datos.persona || '');
    }

    

    $(document).on('change', '#auto-categoria', filtrarPersonasAuto);

    async function guardarAuto(event) {
    event.preventDefault();

    const form = event.target;

    if (!form.reportValidity()) return;

    const boton = form.querySelector('[type="submit"]');
    const textoOriginal = boton.textContent;

    boton.disabled = true;
    boton.textContent = 'Guardando...';

    try {
        const respuesta = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(form)
        });

        const resultado = await respuesta.json();

        if (respuesta.status === 422) {
            const mensajes = resultado.errors
                ? Object.values(resultado.errors).flat().join('\n')
                : resultado.message;

            Swal.fire('Error de validación', mensajes || 'Revisa los datos ingresados.', 'error');
            return;
        }

        if (!respuesta.ok) {
            throw new Error(resultado.message || 'No se pudo guardar el vehículo.');
        }

        Swal.fire('Éxito', resultado.message, 'success')
            .then(() => window.location.reload());

    } catch (error) {
        Swal.fire('Error', error.message, 'error');
    } finally {
        boton.disabled = false;
        boton.textContent = textoOriginal;
    }
}

async function confirmarCambioEstadoAuto(button, id, estadoActual) {
    const accion = estadoActual ? 'desactivar' : 'activar';

    const confirmacion = await Swal.fire({
        title: `¿Deseas ${accion} este vehículo?`,
        text: estadoActual
            ? 'El vehículo dejará de estar disponible en el sistema.'
            : 'El vehículo volverá a estar disponible en el sistema.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: `Sí, ${accion}`,
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    });

    if (!confirmacion.isConfirmed) return;

    try {
        const respuesta = await fetch(`/parqueo/autos/${id}/estado`, {
            method: 'PATCH',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.message || 'No se pudo cambiar el estado del vehículo.');
        }

        await Swal.fire('Éxito', resultado.message, 'success');
        window.location.reload();

    } catch (error) {
        Swal.fire('Error', error.message, 'error');
    }
}


document.addEventListener('submit', function(event) {
    if (event.target.id === 'auto-form') {
        guardarAuto(event);
    }
});
 
</script>
@endpush