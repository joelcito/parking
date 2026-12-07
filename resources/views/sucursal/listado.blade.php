@extends('layouts.app')

@section('content')
    @include('partials.page-heading', [
        'heading' => 'Sucursales',
        'description' => 'Sucursales del parqueo.',
    ])
    <section class="card">
        <div class="card-header">
            <div class="card-title">Sucursales registradas</div>
            <button class="button primary" type="button" onclick="Parqueo.openModal('sucursal')">
                @include('partials.icon', ['name' => 'plus'])
                Nueva sucursal
            </button>
        </div>
        <div id="table_listado"></div>
    </section>
@endsection

@section('modals')
    <template id="demo-sucursal">
        <div class="modal-header">
            <h2>Nueva sucursal</h2>
            <button class="close" type="button" data-action="close" aria-label="Cerrar">×</button>
        </div>

        <form id="form-sucursal" class="modal-body">
            <div class="form-row">
                <div>
                    <label for="sucursal-nombre">Nombre <span class="campo-obligatorio" aria-hidden="true">*</span></label>
                    <input class="input" id="nombre" name="nombre" type="text" required>
                    <input type="hidden" id="sucursal_id" name="sucursal_id" value="0">
                </div>
                <div>
                    <label for="sucursal-codigo">Código de sucursal <span class="campo-obligatorio" aria-hidden="true">*</span></label>
                    <input class="input" id="codigo_sucursal" name="codigo_sucursal" type="text" required>
                </div>
            </div>

            <div class="form-row configuracion-datos-generales">
                <div>
                    <label for="sucursal-direccion">Dirección</label>
                    <input class="input" id="direccion" name="direccion" type="text">
                </div>
                <div>
                    <label for="sucursal-celular">Celular <span class="campo-obligatorio" aria-hidden="true">*</span></label>
                    <input class="input" id="celular" name="celular" type="tel" required>
                </div>
                <div>
                    <label for="sucursal-municipio">Municipio <span class="campo-obligatorio" aria-hidden="true">*</span></label>
                    <input class="input" id="municipio" name="municipio" type="text" required>
                </div>
            </div>

            <div class="modal-actions">
                <button class="button" type="button" data-action="close">Cancelar</button>
                <button class="button primary" type="button" onclick="guardar(this.form)">Guardar</button>
            </div>
        </form>
    </template>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            ajaxListado();
        });

        function guardar(formulario) {
            if (!formulario.reportValidity()) {
                return;
            }

            const datos = Object.fromEntries(new FormData(formulario));

            $.ajax({
                url: "{{ route('sucursal.guardar') }}",
                method: "POST",
                dataType: "json",
                data: datos,
                success: function (respuesta) {
                    if (respuesta.estado) {
                        Swal.fire({
                            icon: "success",
                            title: "Sucursal registrada",
                            text: respuesta.text
                        });

                        Parqueo.closeModal();

                        ajaxListado();
                    } else {
                        Swal.fire({
                            icon: "warning",
                            title: "No se pudo registrar",
                            text: respuesta.text
                        });
                    }
                },
                error: function (xhr) {
                    const respuesta = xhr.responseJSON;
                    const errores = respuesta?.errors
                        ? Object.values(respuesta.errors).flat().join("\n")
                        : respuesta?.message || "No se pudo guardar la sucursal.";

                    Swal.fire({
                        icon: "error",
                        title: "Error al guardar",
                        text: errores
                    });
                }
            });
        }

        function ajaxListado(){
            // Mostrar SweetAlert2 antes de enviar la solicitud
            // Swal.fire({
            //     title: 'Generando Listado...',
            //     text: 'Por favor espera mientras generamos el listado.',
            //     allowOutsideClick: false, // Evitar que se cierre al hacer clic fuera
            //     didOpen: () => {
            //         Swal.showLoading(); // Mostrar el spinner de carga
            //     }
            // });

            let datos = {};
            $.ajax({
                url: "{{ route('sucursal.ajaxListado') }}",
                method: "POST",
                data: datos,
                success: function (resultado) {

                    if(resultado.estado){
                        const $listado = $('#table_listado');
                        const $tablaActual = $listado.find('table[data-datatable]');

                        if ($tablaActual.length && $.fn.dataTable.isDataTable($tablaActual[0])) {
                            $tablaActual.DataTable().destroy();
                        }

                        $listado.html(resultado.data.listado);
                        Parqueo.initWidgets($listado);
                    }else{

                    }
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    // Swal.close();
                }
            })
        }

        function editarSucursal(dato) {
            const $modal = Parqueo.openModal('sucursal');

            $modal.find('#sucursal_id').val(dato.id);
            $modal.find('#nombre').val(dato.nombre);
            $modal.find('#codigo_sucursal').val(dato.codigo_sucursal);
            $modal.find('#direccion').val(dato.direccion);
            $modal.find('#celular').val(dato.celular);
            $modal.find('#municipio').val(dato.municipio);
            $modal.find('.modal-header h2').text('Editar sucursal');
        }

        function eliminar(sucursal, nombre) {
            Swal.fire({
                icon: 'warning',
                title: '¿Estás seguro?',
                text: `¿Quieres eliminar la sucursal "${nombre}"?`,
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#b91c1c',
                focusCancel: true
            }).then(function (resultado) {
                if (resultado.isConfirmed) {
                    $.ajax({
                        url: "{{ route('sucursal.eliminar') }}",
                        method: "POST",
                        dataType: "json",
                        data: {
                            sucursal:sucursal
                        },
                        success: function (respuesta) {
                            if (respuesta.estado) {
                                Swal.fire({
                                    icon: "success",
                                    title: "Se elimino con exito",
                                    text: respuesta.text
                                });

                                Parqueo.closeModal();

                                ajaxListado();
                            } else {
                                Swal.fire({
                                    icon: "warning",
                                    title: "No se pudo registrar",
                                    text: respuesta.text
                                });
                            }
                        },
                        error: function (xhr) {
                            const respuesta = xhr.responseJSON;
                            const errores = respuesta?.errors
                                ? Object.values(respuesta.errors).flat().join("\n")
                                : respuesta?.message || "No se pudo guardar la sucursal.";

                            Swal.fire({
                                icon: "error",
                                title: "Error al guardar",
                                text: errores
                            });
                        }
                    });
                }
            });
        }
    </script>
@endpush
