@extends('layouts.app')

@section('page-actions')
    <button class="button primary" type="button" onclick="modalNuevoUser()">
        @include('partials.icon', ['name' => 'plus'])
        Nuevo usuario
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Usuarios',
        'description' => 'Equipo de trabajo y accesos al sistema.'
    ])

    <section class="card">
        <div class="card-header">
            <div class="card-title">Usuarios del sistema</div>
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
                        <th>NOMBRE</th>
                        <th>CÉDULA</th>
                        <th>CORREO</th>
                        <th>CELULAR</th>
                        <th>ROL</th>
                        <th>ESTADO</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usuarios as $usuario)
                        <tr>
                            <td>
                                {{ trim($usuario->nombres.' '.$usuario->ap_paterno.' '.$usuario->ap_materno) }}
                            </td>
                            <td>{{ $usuario->cedula ?? '—' }}</td>
                            <td>{{ $usuario->email }}</td>
                            <td>{{ $usuario->celular ?? '—' }}</td>
                            <td>{{ $usuario->rol?->nombre ?? 'Sin rol' }}</td>
                            <td>
                                @if($usuario->estado)
                                    <span class="badge">Activo</span>
                                @else
                                    <span class="badge gray">Inactivo</span>
                                @endif
                            </td>
                           <td>
                            <div class="sucursal-acciones">

                                {{-- Editar usuario --}}
                                <button type="button"
                                    class="button sucursal-accion sucursal-accion-editar"
                                    onclick="editarUser(this)"
                                    data-id="{{ $usuario->id }}"
                                    data-nombres="{{ $usuario->nombres }}"
                                    data-ap-paterno="{{ $usuario->ap_paterno }}"
                                    data-ap-materno="{{ $usuario->ap_materno }}"
                                    data-cedula="{{ $usuario->cedula }}"
                                    data-email="{{ $usuario->email }}"
                                    data-celular="{{ $usuario->celular }}"
                                    data-direccion="{{ $usuario->direccion }}"
                                    data-rol-id="{{ $usuario->rol_id }}"
                                    data-sucursal-id="{{ $usuario->sucursal_id }}"
                                    data-punto-venta-id="{{ $usuario->punto_venta_id }}"
                                    data-estado="{{ (int) $usuario->estado }}"
                                    data-update-url="{{ route('usuarios.update', $usuario) }}"
                                    aria-label="Editar usuario"
                                    title="Editar">
                                    @include('partials.icon', ['name' => 'edit'])
                                </button>

                                {{-- Activar / Desactivar usuario --}}
                                @if(auth()->id() !== $usuario->id)
                                    <button type="button"
                                        class="button sucursal-accion {{ $usuario->estado ? 'sucursal-accion-eliminar' : '' }}"
                                        onclick="confirmarCambioEstadoUsuario(
                                            this,
                                            '{{ $usuario->id }}',
                                            {{ $usuario->estado ? 'true' : 'false' }},
                                            '{{ route('usuarios.update', $usuario) }}',
                                            @js(trim($usuario->nombres.' '.$usuario->ap_paterno.' '.$usuario->ap_materno))
                                        )"
                                        aria-label="{{ $usuario->estado ? 'Desactivar usuario' : 'Activar usuario' }}"
                                        title="{{ $usuario->estado ? 'Desactivar' : 'Activar' }}">
                                        @include('partials.icon', [
                                            'name' => $usuario->estado ? 'delete' : 'check'
                                        ])
                                    </button>
                                @endif

                            </div>
                        </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                No hay usuarios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    @include('usuarios.components.modal-user')
@endsection

@push('scripts')
<script>
    const formularioUsuario = () => document.getElementById('user-form');
    const puntosPorSucursal = @js($sucursales->pluck('puntoVentas', 'id'));

    function configurarPuntosUsuario(form, sucursalId = '', puntoVentaId = '') {
        const sucursal = form.elements.sucursal_id;
        const punto = form.elements.punto_venta_id;
        function actualizarPuntos() {
            const puntos = puntosPorSucursal[sucursal.value] || [];
            const mensaje = !sucursal.value ? 'Seleccione primero una sucursal'
                : puntos.length ? 'Seleccione un punto de venta' : 'Esta sucursal no tiene puntos de venta';
            punto.replaceChildren(new Option(mensaje, ''));
            for (const item of puntos) {
                const nombre = item.nombrePuntoVenta || 'Punto de venta';
                punto.add(new Option(item.codigoPuntoVenta + ' · ' + nombre, item.id));
            }
            punto.disabled = !sucursal.value;
            punto.required = Boolean(sucursal.value);
        }
        sucursal.value = sucursalId;
        sucursal.addEventListener('change', actualizarPuntos);
        actualizarPuntos();
        if (puntoVentaId) punto.value = puntoVentaId;
    }
    function modalNuevoUser() {
        const contenido = window.Parqueo.openModal('user');
        if (!contenido) return;
        const form = contenido.find('#user-form')[0];
        form.reset();
        form.action = @json(route('usuarios.store'));
        configurarPuntosUsuario(form);
        contenido.find('#user-modal-title').text('Nuevo usuario');
        contenido.find('#user-method').val('POST');
        contenido.find('#password').prop('required', true);
        contenido.find('#password').val('');
        contenido.find('#estado').val('1');
        limpiarErroresUsuario();
    }

    function editarUser(button) {
        const contenido = window.Parqueo.openModal('user');
        if (!contenido) return;
        const form = contenido.find('#user-form')[0];
        const datos = button.dataset;
        form.reset();
        form.action = datos.updateUrl;
        configurarPuntosUsuario(form, datos.sucursalId, datos.puntoVentaId);
        contenido.find('#user-modal-title').text('Editar usuario');
        contenido.find('#user-method').val('PUT');
        contenido.find('#rol_id').val(datos.rolId);
        contenido.find('#nombres').val(datos.nombres);
        contenido.find('#ap_paterno').val(datos.apPaterno);
        contenido.find('#ap_materno').val(datos.apMaterno);
        contenido.find('#cedula').val(datos.cedula);
        contenido.find('#celular').val(datos.celular);
        contenido.find('#email').val(datos.email);
        contenido.find('#direccion').val(datos.direccion);
        contenido.find('#estado').val(datos.estado);
        contenido.find('#password').val('').prop('required', false);
        limpiarErroresUsuario();
    }

    function confirmarCambioEstadoUsuario(button, usuarioId, estadoActual, updateUrl, nombreUsuario) {
        const nuevoEstado = !estadoActual;
        const accion = nuevoEstado ? 'activar' : 'desactivar';
        const titulo = nuevoEstado ? 'Activar usuario' : 'Desactivar usuario';
        const mensaje = `¿Deseas ${accion} a <strong>${nombreUsuario}</strong>?`;
        const confirmButtonText = nuevoEstado ? 'Activar' : 'Desactivar';

        Swal.fire({
            title: titulo,
            html: mensaje,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmButtonText,
            cancelButtonText: 'Cancelar',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then((result) => {
            if (result.isConfirmed) {
                cambiarEstadoUsuario(updateUrl, nuevoEstado);
            }
        });
    }

    function cambiarEstadoUsuario(updateUrl, nuevoEstado) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = updateUrl;

        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = document.querySelector('meta[name="csrf-token"]').content;

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'PUT';

        const estadoInput = document.createElement('input');
        estadoInput.type = 'hidden';
        estadoInput.name = 'estado';
        estadoInput.value = nuevoEstado ? 1 : 0;

        form.appendChild(tokenInput);
        form.appendChild(methodInput);
        form.appendChild(estadoInput);

        document.body.appendChild(form);
        form.submit();
    }

    function limpiarErroresUsuario() {
        const form = formularioUsuario();

        if (!form) return;

        form.querySelectorAll('.is-invalid').forEach(elemento => {
            elemento.classList.remove('is-invalid');
        });

        form.querySelectorAll('.invalid-feedback').forEach(elemento => {
            elemento.remove();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('modal');
        
        document.addEventListener('submit', async function (event) {
            if (event.target.id !== 'user-form') return;
            event.preventDefault();
            const form = event.target;
            if (!form.reportValidity()) return;
            limpiarErroresUsuario();
            const boton = form.querySelector('[type="submit"]');
            const botonOriginalText = boton.textContent;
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
                    const errores = Object.entries(resultado.errors).map(([campo, mensajes]) => {
                        const input = form.querySelector(`[name="${campo}"]`);
                        if (!input) return null;
                        input.classList.add('is-invalid');
                        const error = document.createElement('div');
                        error.className = 'invalid-feedback';
                        error.textContent = mensajes[0];
                        input.insertAdjacentElement('afterend', error);
                        return `<strong>${campo}:</strong> ${mensajes[0]}`;
                    }).filter(e => e);

                    Swal.fire({
                        title: 'Error en validación',
                        html: '<ul style="text-align: left; display: inline-block;">' +
                              errores.map(e => `<li>${e}</li>`).join('') +
                              '</ul>',
                        icon: 'error',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'Entendido'
                    });

                    return;
                }

                if (!respuesta.ok) {
                    throw new Error(resultado.message || 'No se pudo guardar el usuario.');
                }

                Swal.fire({
                    title: 'Éxito',
                    text: resultado.message || 'El usuario se guardó correctamente.',
                    icon: 'success',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.reload();
                    }
                });

            } catch (error) {
                Swal.fire({
                    title: 'Error',
                    text: error.message || 'Ocurrió un error inesperado.',
                    icon: 'error',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar'
                });
            } finally {
                boton.disabled = false;
                boton.textContent = botonOriginalText;
            }
        });
    });
</script>
@endpush

