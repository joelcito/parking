@extends('layouts.app')

@section('page-actions')
    <button class="button primary" type="button" onclick="modalNuevaPersona()">
        @include('partials.icon', ['name' => 'plus'])
        Nueva persona
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Personas',
        'description' => 'Registro de propietarios y personal administrativo.'
    ])

    <section class="card">
        <div class="card-header">
            <div class="card-title">Personas registradas</div>
        </div>

        @if(session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>NOMBRE COMPLETO</th>
                        <th>DOCUMENTO</th>
                        <th>TELÉFONO</th>
                        <th>TIPO</th>
                        <th>VEHÍCULOS</th>
                        <th>ESTADO</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($personas as $persona)
                        <tr>
                            <td>{{ $persona->nombre_completo }}</td>
                            <td>{{ $persona->documento_identidad }}</td>
                            <td>{{ $persona->telefono ?? '—' }}</td>
                            <td>
                                {{ $persona->tipo_persona === 'propietario' ? 'Propietario' : 'Administrativo' }}
                            </td>
                            <td>{{ $persona->autos->count() }}</td>
                            <td>
                                @if($persona->estado)
                                    <span class="badge">Activa</span>
                                @else
                                    <span class="badge gray">Inactiva</span>
                                @endif
                            </td>
                            <td>
                                <button type="button"
                                    class="text-button"
                                    onclick="editarPersona(this)"
                                    data-id="{{ $persona->id }}"
                                    data-nombres="{{ $persona->nombres }}"
                                    data-apellidos="{{ $persona->apellidos }}"
                                    data-documento="{{ $persona->documento_identidad }}"
                                    data-telefono="{{ $persona->telefono }}"
                                    data-tipo="{{ $persona->tipo_persona }}"
                                    data-estado="{{ (int) $persona->estado }}"
                                    data-update-url="{{ route('personas.update', $persona) }}">
                                    Editar
                                </button>

                                <button type="button"
                                    class="text-button"
                                    onclick="confirmarCambioEstadoPersona(this, {{ $persona->id }}, {{ $persona->estado ? 'true' : 'false' }}, '{{ route('personas.update', $persona) }}', '{{ $persona->nombre_completo }}')">
                                    {{ $persona->estado ? 'Desactivar' : 'Activar' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                No hay personas registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    @include('personas.components.modal-persona')
@endsection

@push('scripts')
<script>
    function modalNuevaPersona() {
        const contenido = window.Parqueo.openModal('persona');
        if (!contenido) return;

        const form = contenido.find('#persona-form')[0];

        form.reset();
        form.action = @json(url('/parqueo/personas'));

        contenido.find('#persona-modal-title').text('Nueva persona');
        contenido.find('#persona-method').val('POST');
        contenido.find('#tipo_persona').val('propietario');

        limpiarErroresPersona();
    }

    function editarPersona(button) {
    const contenido = window.Parqueo.openModal('persona');
    if (!contenido) return;

    const form = contenido.find('#persona-form')[0];
    const datos = button.dataset;

    form.reset();
    form.action = datos.updateUrl;

    contenido.find('#persona-modal-title').text('Editar persona');
    contenido.find('#persona-method').val('PUT');
    contenido.find('#nombres').val(datos.nombres);
    contenido.find('#apellidos').val(datos.apellidos);
    contenido.find('#documento_identidad').val(datos.documento);
    contenido.find('#telefono').val(datos.telefono);
    contenido.find('#tipo_persona').val(datos.tipo);

    limpiarErroresPersona();
}

   function confirmarCambioEstadoPersona(button, id, estadoActual, updateUrl, nombre) {
    const nuevoEstado = !estadoActual;

    Swal.fire({
        title: nuevoEstado ? 'Activar persona' : 'Desactivar persona',
        html: `¿Deseas ${nuevoEstado ? 'activar' : 'desactivar'} a <strong>${nombre}</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: nuevoEstado ? 'Activar' : 'Desactivar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: nuevoEstado ? '#28a745' : '#dc3545'
    }).then(async (result) => {
        if (!result.isConfirmed) return;

        button.disabled = true;

        try {
            const respuesta = await fetch(`/parqueo/personas/${id}/estado`, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.message || 'No se pudo cambiar el estado.');
            }

            Swal.fire('Éxito', resultado.message, 'success')
                .then(() => window.location.reload());

        } catch (error) {
            Swal.fire('Error', error.message, 'error');
            button.disabled = false;
        }
    });
}

    function limpiarErroresPersona() {
        const form = document.getElementById('persona-form');
        if (!form) return;

        form.querySelectorAll('.is-invalid').forEach(elemento => {
            elemento.classList.remove('is-invalid');
        });

        form.querySelectorAll('.invalid-feedback').forEach(elemento => {
            elemento.remove();
        });
    }

    document.addEventListener('submit', async function(event) {
    if (event.target.id !== 'persona-form') return;

    event.preventDefault();

    const form = event.target;

    if (!form.reportValidity()) return;

    limpiarErroresPersona();

    const boton = form.querySelector('[type="submit"]');
    const textoOriginal = boton.textContent;

    boton.disabled = true;
    boton.textContent = 'Guardando...';

    try {
        const datos = new FormData(form);

        const respuesta = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: datos
        });

        const resultado = await respuesta.json();

        if (respuesta.status === 422) {
            Object.entries(resultado.errors).forEach(([campo, mensajes]) => {
                const input = form.querySelector(`[name="${campo}"]`);
                if (!input) return;

                input.classList.add('is-invalid');

                const error = document.createElement('div');
                error.className = 'invalid-feedback';
                error.textContent = mensajes[0];

                input.insertAdjacentElement('afterend', error);
            });

            Swal.fire('Error de validación', 'Revisa los datos ingresados.', 'error');
            return;
        }

        if (!respuesta.ok) {
            throw new Error(resultado.message || 'No se pudo guardar la persona.');
        }

        Swal.fire('Éxito', resultado.message, 'success')
            .then(() => window.location.reload());

    } catch (error) {
        Swal.fire('Error', error.message, 'error');
    } finally {
        boton.disabled = false;
        boton.textContent = textoOriginal;
    }
});
</script>
@endpush
