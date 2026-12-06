@extends('layouts.app')

@section('page-actions')
    <button class="button primary" type="button" onclick="modalNuevaAsignacion()">
        @include('partials.icon', ['name' => 'plus'])
        Nueva asignación
    </button>
@endsection

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Asignaciones permanentes',
        'description' => 'Administración de espacios permanentes asignados a vehículos de propietarios y personal administrativo.'
    ])

    <section class="card">
        <div class="card-header">
            <div class="card-title">Asignaciones registradas</div>
        </div>

        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>VEHÍCULO</th>
                        <th>PERSONA RESPONSABLE</th>
                        <th>ESPACIO</th>
                        <th>PISO</th>
                        <th>FECHA DE ASIGNACIÓN</th>
                        <th>ESTADO</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($asignaciones as $asignacion)
                        <tr>
                            <td>{{ $asignacion->auto->placa }}</td>
                            <td>
                                {{ $asignacion->auto->persona?->nombre_completo ?? '—' }}
                            </td>
                            <td>{{ $asignacion->espacio->codigo }}</td>
                            <td>{{ $asignacion->espacio->piso->nombre }}</td>
                            <td>
                                {{ $asignacion->fecha_asignacion->format('d/m/Y') }}
                            </td>
                            <td><span class="badge">Activa</span></td>
                            <td>
                                <button
                                    type="button"
                                    class="text-button"
                                    onclick="modalCambiarEspacio({{ $asignacion->id }})">
                                    Cambiar espacio
                                </button>
                                <button
                                    class="text-button"
                                    type="button"
                                    onclick="confirmarFinalizacionAsignacion({{ $asignacion->id }})">
                                    Finalizar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                No hay asignaciones permanentes registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

     

    </section>
@endsection

@section('modals')
    <template id="demo-asignacion">
        <div class="modal-header">
            <h2>Nueva asignación permanente</h2>
            <button class="close" data-action="close" aria-label="Cerrar">×</button>
        </div>

        <div class="modal-body">
            <form id="asignacion-form">
                @csrf

                <label for="asignacion-auto">Vehículo *</label>
                <select class="input" id="asignacion-auto" name="auto_id" required>
                    <option value="">Selecciona un vehículo</option>
                </select>

                <label for="asignacion-piso">Piso *</label>
                <select class="input" id="asignacion-piso" required>
                    <option value="">Selecciona un piso</option>
                    @foreach($pisos as $piso)
                        <option value="{{ $piso->id }}">
                            {{ $piso->nombre }}
                        </option>
                    @endforeach
                </select>

                <label for="asignacion-espacio">Espacio disponible *</label>
                <select class="input" id="asignacion-espacio" name="espacio_id" required disabled>
                    <option value="">Primero selecciona un piso</option>
                </select>

                <button class="button primary full" type="submit">
                    Registrar asignación
                </button>
            </form>
        </div>
    </template>

<template id="demo-cambiar-espacio">
    <div class="modal-header">
        <h2>Cambiar espacio permanente</h2>
        <button class="close" data-action="close" aria-label="Cerrar">×</button>
    </div>

    <div class="modal-body">
            <form id="formCambiarEspacio">
            @csrf

            <input type="hidden" id="cambio-asignacion-id">

            <label for="cambio-vehiculo">Vehículo</label>
            <input type="text" id="cambio-vehiculo" class="input" readonly>

            <label for="cambio-piso">Piso *</label>
            <select id="cambio-piso" class="input" required>
                <option value="">Selecciona un piso</option>
                @foreach ($pisos as $piso)
                    <option value="{{ $piso->id }}">
                        {{ $piso->nombre }}
                    </option>
                @endforeach
            </select>

            <label for="cambio-espacio">Nuevo espacio *</label>
            <select id="cambio-espacio" class="input" required disabled>
                <option value="">Primero selecciona un piso</option>
            </select>

            <div class="alert info" style="margin-top: 1rem; margin-bottom: 0;">
                El espacio anterior quedará liberado y se conservará en el historial de asignaciones.
                </div>

            <button class="button primary full" type="submit" style="margin-top: 1rem;">
                Confirmar cambio
            </button>
            </form>
        </div>
</template>
@endsection

@push('scripts')
<script>

    async function modalCambiarEspacio(id) {
        try {
            const respuesta = await fetch(`${urlAsignaciones}/datos`, {
                headers: {
                    'Accept': 'application/json'
                }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                throw new Error('No se pudieron cargar las asignaciones.');
            }

            const asignacion = resultado.data.find(item => item.id === id);

            if (!asignacion) {
                throw new Error('No se encontró la asignación seleccionada.');
            }

            const contenido = window.Parqueo.openModal('cambiar-espacio');
            if (!contenido) return;

            contenido.find('#cambio-asignacion-id').val(asignacion.id);
            contenido.find('#cambio-vehiculo').val(asignacion.auto.placa);
            contenido.find('#cambio-piso').val('');

            const selectEspacio = contenido.find('#cambio-espacio');
            selectEspacio.html('<option value="">Primero selecciona un piso</option>');
            selectEspacio.prop('disabled', true);

        } catch (error) {
            Swal.fire('Error', error.message, 'error');
        }
    }

async function cargarEspaciosParaCambio(pisoId) {
    const selectEspacio = document.getElementById('cambio-espacio');

    selectEspacio.innerHTML =
        '<option value="">Cargando espacios...</option>';

    selectEspacio.disabled = true;

    if (!pisoId) {
        selectEspacio.innerHTML =
            '<option value="">Primero selecciona un piso</option>';
        return;
    }

    try {
        const respuesta = await fetch(
            `${urlAsignaciones}/espacios-disponibles?piso_id=${pisoId}`,
            {
                headers: {
                    'Accept': 'application/json'
                }
            }
        );

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.success) {
            throw new Error('No se pudieron cargar los espacios.');
        }

        selectEspacio.innerHTML =
            '<option value="">Selecciona un espacio</option>';

        resultado.data.forEach(espacio => {
            selectEspacio.innerHTML += `
                <option value="${espacio.id}">
                    ${escaparHTML(espacio.codigo)}
                </option>
            `;
        });

        if (resultado.data.length === 0) {
            selectEspacio.innerHTML =
                '<option value="">No hay espacios disponibles</option>';
            return;
        }

        selectEspacio.disabled = false;

    } catch (error) {
        selectEspacio.innerHTML =
            '<option value="">Error al cargar espacios</option>';

        Swal.fire('Error', error.message, 'error');
    }
}

    $(document).on('change', '#cambio-piso', function() {
        cargarEspaciosParaCambio(this.value);
    });


    $(document).on('submit', '#formCambiarEspacio', async function (e) {
        e.preventDefault();

        const form = this;
        const asignacionId = document.getElementById('cambio-asignacion-id').value;
        const espacioId = document.getElementById('cambio-espacio').value;

        if (!espacioId) {
            Swal.fire('Atención', 'Selecciona un nuevo espacio.', 'warning');
            return;
        }

        const boton = form.querySelector('[type="submit"]');
        const textoOriginal = boton.textContent;

        boton.disabled = true;
        boton.textContent = 'Confirmando...';

        try {
            const respuesta = await fetch(
                `${urlAsignaciones}/${asignacionId}/espacio`,
                {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        espacio_id: espacioId
                    })
                }
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                throw new Error(resultado.message || 'No se pudo cambiar el espacio.');
            }

            await Swal.fire('Éxito', resultado.message, 'success');

            window.Parqueo.closeModal();
            window.location.reload();

        } catch (error) {
            Swal.fire('Error', error.message, 'error');
        } finally {
            boton.disabled = false;
            boton.textContent = textoOriginal;
        }
    });
    const urlAsignaciones = @json(url('/parqueo/asignaciones'));

    function escaparHTML(valor) {
        return String(valor).replace(/[&<>"']/g, caracter => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[caracter]);
    }

    async function modalNuevaAsignacion() {
        const contenido = window.Parqueo.openModal('asignacion');
        if (!contenido) return;

        const form = contenido.find('#asignacion-form')[0];
        const selectAuto = contenido.find('#asignacion-auto');
        const selectPiso = contenido.find('#asignacion-piso');
        const selectEspacio = contenido.find('#asignacion-espacio');

        form.reset();

        selectAuto.html('<option value="">Cargando vehículos...</option>');
        selectEspacio.html('<option value="">Primero selecciona un piso</option>');
        selectEspacio.prop('disabled', true);

        try {
            const respuesta = await fetch(`${urlAsignaciones}/vehiculos-disponibles`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.message || 'No se pudieron cargar los vehículos.');
            }

            selectAuto.html('<option value="">Selecciona un vehículo</option>');

            (resultado.data || []).forEach(auto => {
                const opcion = document.createElement('option');
                opcion.value = auto.id;

                const nombrePersona = [
                    auto.persona?.nombres,
                    auto.persona?.apellidos
                ].filter(Boolean).join(' ');

                opcion.textContent = `${auto.placa} - ${nombrePersona}`;

                selectAuto.append(opcion);
            });

            if (!resultado.data?.length) {
                selectAuto.html('<option value="">No hay vehículos disponibles para asignar</option>');
            }

        } catch (error) {
            Swal.fire('Error', error.message, 'error');
        }
    }

    async function cargarEspaciosDisponibles() {
        const contenido = $('#asignacion-form');
        const pisoId = contenido.find('#asignacion-piso').val();
        const selectEspacio = contenido.find('#asignacion-espacio');

        selectEspacio.prop('disabled', true);

        if (!pisoId) {
            selectEspacio.html('<option value="">Primero selecciona un piso</option>');
            return;
        }

        selectEspacio.html('<option value="">Cargando espacios...</option>');

        try {
            const respuesta = await fetch(
                `${urlAsignaciones}/espacios-disponibles?piso_id=${encodeURIComponent(pisoId)}`,
                {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.message || 'No se pudieron cargar los espacios.');
            }

            selectEspacio.html('<option value="">Selecciona un espacio</option>');

            (resultado.data || []).forEach(espacio => {
                const opcion = document.createElement('option');
                opcion.value = espacio.id;
                opcion.textContent = espacio.codigo;
                selectEspacio.append(opcion);
            });

            if (!resultado.data?.length) {
                selectEspacio.html('<option value="">No hay espacios disponibles en este piso</option>');
            } else {
                selectEspacio.prop('disabled', false);
            }

        } catch (error) {
            selectEspacio.html('<option value="">Error al cargar espacios</option>');
            Swal.fire('Error', error.message, 'error');
        }
    }

    $(document).on('change', '#asignacion-piso', cargarEspaciosDisponibles);

    document.addEventListener('submit', async function(event) {
        if (event.target.id !== 'asignacion-form') return;

        event.preventDefault();

        const form = event.target;

        if (!form.reportValidity()) return;

        const boton = form.querySelector('[type="submit"]');
        const textoOriginal = boton.textContent;

        boton.disabled = true;
        boton.textContent = 'Registrando...';

        try {
            const respuesta = await fetch(urlAsignaciones, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: new FormData(form)
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                const mensajes = resultado.errors
                    ? Object.values(resultado.errors).flat().join('\n')
                    : resultado.message;

                throw new Error(mensajes || 'No se pudo registrar la asignación.');
            }

            await Swal.fire('Éxito', resultado.message, 'success');

            window.Parqueo.closeModal();
            window.location.reload();

        } catch (error) {
            Swal.fire('Error', error.message, 'error');
        } finally {
            boton.disabled = false;
            boton.textContent = textoOriginal;
        }
    });

    async function confirmarFinalizacionAsignacion(id) {
        const confirmacion = await Swal.fire({
            title: '¿Finalizar asignación?',
            text: 'El espacio quedará disponible y la asignación se conservará en el historial.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, finalizar',
            cancelButtonText: 'Cancelar'
        });

        if (!confirmacion.isConfirmed) return;

        try {
            const respuesta = await fetch(`${urlAsignaciones}/${id}/finalizar`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(resultado.message || 'No se pudo finalizar la asignación.');
            }

            await Swal.fire('Éxito', resultado.message, 'success');

            window.location.reload();

        } catch (error) {
            Swal.fire('Error', error.message, 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Inicializar si es necesario
    });
</script>
@endpush
