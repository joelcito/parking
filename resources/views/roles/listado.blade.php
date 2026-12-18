@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Roles y permisos',
        'description' => 'Administra los perfiles de acceso y sus permisos.'
    ])

    <div class="section-grid">
        @forelse($roles as $rol)
            <article class="module-card">
                <div class="module-icon">
                    @include('partials.icon', ['name' => 'shield'])
                </div>

                <h3>{{ $rol->nombre }}</h3>

                <p>
                    @switch($rol->nombre)
                        @case('Administrador')
                            Acceso administrativo del sistema
                            @break
                        @case('Supervisor')
                            Supervisión de operaciones, caja y reportes
                            @break
                        @case('Recepcionista')
                            Ingresos y control del parqueo
                            @break
                        @case('Cajero')
                            Cobros, facturación y caja
                            @break
                        @default
                            Perfil de acceso del sistema
                    @endswitch
                </p>

                <p>
                    <span class="badge">
                        {{ $rol->permisos_count }} permisos
                    </span>
                </p>

                    <button type="button"
                        class="button full"
                        onclick="verPermisos({{ $rol->id }}, @js($rol->nombre), this)"
                        data-permisos-url="{{ route('roles.permisos', $rol) }}"
                        data-update-url="{{ route('roles.permisos.actualizar', $rol) }}">
                        Ver permisos
                    </button>
            </article>
        @empty
            <p>No hay roles registrados.</p>
        @endforelse
    </div>
@endsection

@section('modals')
    @include('roles.components.modal-role')
@endsection

@push('scripts')
<script>
    
async function verPermisos(rolId, nombreRol, boton) {
    const $boton = $(boton);
    const urlConsulta = $boton.data('permisos-url');
    const urlActualizacion = $boton.data('update-url');

    try {
        const respuesta = await fetch(urlConsulta, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!respuesta.ok) {
            throw new Error('No se pudieron consultar los permisos.');
        }

        const resultado = await respuesta.json();

        const $contenido = window.Parqueo.openModal('role');

        if (!$contenido) return;

        // Buscar directamente dentro de #modal-content.
        const $titulo = $contenido.find('.modal-header h2');
        const $formulario = $contenido.find('#permissions-form');
        const $contenedor = $contenido.find('.permissions');

        if (!$titulo.length || !$formulario.length || !$contenedor.length) {
            throw new Error('La plantilla modal-role no contiene los elementos necesarios.');
        }

        $titulo.text('Permisos · ' + nombreRol);
        $formulario.attr('data-update-url', urlActualizacion);
        $contenedor.empty();

        Object.entries(resultado.permisos).forEach(([modulo, permisos]) => {
            const $grupo = $('<div>', { class: 'permission-group' });
            $('<h4>').text(modulo).appendTo($grupo);

            permisos.forEach(permiso => {
                const $label = $('<label>');
                const $checkbox = $('<input>', {
                    type: 'checkbox',
                    name: 'permisos[]',
                    value: permiso.id
                });

                $checkbox.prop(
                    'checked',
                    resultado.asignados.includes(permiso.id)
                );

                $label.append($checkbox).append(
                    document.createTextNode(' ' + permiso.nombre)
                );

                $grupo.append($label);
            });

            $contenedor.append($grupo);
        });

    } catch (error) {
    Swal.fire({
        icon: 'error',
        title: 'Error',
        text: error.message,
        confirmButtonText: 'Aceptar'
    });
}
}
    document.addEventListener('submit', async function(event) {
        if (event.target.id !== 'permissions-form') return;

        event.preventDefault();

        const formulario = event.target;
        const boton = formulario.querySelector('[type="submit"]');

        const permisos = Array.from(
            formulario.querySelectorAll('input[name="permisos[]"]:checked')
        ).map(input => Number(input.value));
console.log('Permisos seleccionados:', permisos);
console.log('¿Se está enviando ver_panel?', permisos.includes(1));
        boton.disabled = true;

        try {
            const respuesta = await fetch(formulario.dataset.updateUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content
                },
                body: JSON.stringify({ permisos })
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(
                    resultado.message || 'No se pudieron guardar los permisos.'
                );
            }

           await Swal.fire({
            icon: 'success',
            title: '¡Permisos actualizados!',
            text: resultado.message,
            confirmButtonText: 'Aceptar'
        });

        window.location.reload();

        } catch (error) {
            Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message,
            confirmButtonText: 'Aceptar'
        });
        } finally {
            boton.disabled = false;
        }
    });
</script>
@endpush
