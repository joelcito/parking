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

    <template id="demo-catalogo-punto-venta">
        <div class="modal-header">
            <h2 id="catalogo-punto-titulo">Catálogo SIAT</h2>
            <button class="close" type="button" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body" id="catalogo-punto-panel">
            <div class="notice" id="catalogo-punto-contexto"></div>
            <div class="heading-actions" style="justify-content: space-between; margin-bottom: 1rem;">
                <button class="button" type="button" id="catalogo-punto-volver">← Puntos de venta</button>
                <button class="button primary" type="button" id="catalogo-punto-sincronizar">
                    @include('partials.icon', ['name' => 'refresh'])
                    <span>Sincronizar</span>
                </button>
            </div>
            <p id="catalogo-punto-estado" role="status" aria-live="polite"></p>
            <div id="catalogo-punto-listado"></div>
        </div>
    </template>

    <template id="demo-puntos-venta">
        <div class="modal-header">
            <h2>Puntos de venta</h2>
            <button class="close" type="button" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="modal-body">
            <div class="heading-actions" style="justify-content: flex-end; margin-bottom: 1rem;">
                <button id="btn-sincronizar-puntos" class="button" type="button"
                        onclick="sincronizarPuntoVenta(this.dataset.sucursal)">
                    @include('partials.icon', ['name' => 'refresh'])
                    Sincronizar puntos de venta
                </button>
                <button class="button primary" type="button" aria-expanded="false" aria-controls="form-punto-venta"
                        onclick="mostrarFormularioPuntoVenta(this)">
                    @include('partials.icon', ['name' => 'plus'])
                    Agregar
                </button>
            </div>
            <form id="form-punto-venta" hidden onsubmit="event.preventDefault(); registrarPuntoVenta(this)">
                <input type="hidden" name="sucursal">
                <div class="form-row">
                    <div>
                        <label for="punto-venta-nombre">Nombre</label>
                        <input class="input" id="punto-venta-nombre" name="nombre" maxlength="255" required>
                    </div>
                    <div>
                        <label for="punto-venta-tipo">Tipo de punto de venta</label>
                        <select id="punto-venta-tipo" name="tipo" required></select>
                    </div>
                </div>
                <label for="punto-venta-descripcion">Descripción</label>
                <input class="input" id="punto-venta-descripcion" name="descripcion" maxlength="255" required>
                <p id="punto-venta-estado" role="status" hidden></p>
                <div class="heading-actions">
                    <button class="button primary" type="submit">Registrar en el SIAT</button>
                </div>
            </form>
            <div id="listado-puntos-venta"></div>
        </div>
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

        function modalPuntoVentas(sucursal) {
            $.ajax({
                url: "{{ route('sucursal.ajaxPuntoVentas') }}",
                method: "POST",
                dataType: "json",
                data: { sucursal },
                success: function (resultado) {
                    if (!resultado.estado) {
                        Parqueo.notify(resultado.mensaje || 'No se pudieron cargar los puntos de venta.', 'error');
                        return;
                    }

                    const $contenido = Parqueo.openModal('puntos-venta');
                    $contenido.find('#btn-sincronizar-puntos').attr('data-sucursal', sucursal);
                    const $formulario = $contenido.find('#form-punto-venta');
                    $formulario.find('[name="sucursal"]').val(sucursal);
                    const tipos = resultado.data.tiposPuntoVenta;
                    const $tipos = $formulario.find('[name="tipo"]');
                    $tipos.append(new Option('Seleccione un tipo', ''));
                    tipos.forEach(tipo => $tipos.append(new Option(tipo.descripcion, tipo.codigo_clasificador)));

                    if (!tipos.length) {
                        $formulario.find('[type="submit"]').prop('disabled', true);
                        $formulario.find('[role="status"]').text('Sincroniza el catálogo de tipos de punto de venta desde Sincronización SIAT.').prop('hidden', false);
                    }

                    const $listado = $contenido.find('#listado-puntos-venta');
                    $listado.html(resultado.data.listado);
                    Parqueo.initWidgets($listado);

                    $contenido.closest('.modal').one('hide.bs.modal', function () {
                        const tabla = $listado.find('table[data-datatable]')[0];
                        if (tabla && $.fn.dataTable.isDataTable(tabla)) {
                            $(tabla).DataTable().destroy();
                        }
                    });
                },
                error: function (xhr) {
                    Parqueo.notify(xhr.responseJSON?.message || 'No se pudieron cargar los puntos de venta.', 'error');
                }
            });
        }

        function mostrarFormularioPuntoVenta(boton) {
            const formulario = document.getElementById(boton.getAttribute('aria-controls'));
            formulario.hidden = !formulario.hidden;
            boton.setAttribute('aria-expanded', String(!formulario.hidden));

            if (!formulario.hidden) {
                formulario.elements.nombre.focus();
            }
        }

        function registrarPuntoVenta(formulario) {
            const $formulario = $(formulario);
            const $boton = $formulario.find('[type="submit"]');
            const $estado = $formulario.find('[role="status"]');
            const $modal = $formulario.closest('.modal');
            const $sincronizar = $modal.find('#btn-sincronizar-puntos');
            const datos = Object.fromEntries(new FormData(formulario));

            if ($boton.prop('disabled')) {
                return;
            }

            $boton.add($sincronizar).prop('disabled', true);
            $estado.text('Registrando punto de venta…').prop('hidden', false);

            $.ajax({
                url: "{{ route('sucursal.ajaxRegistraPuntoVenta') }}",
                method: 'POST',
                dataType: 'json',
                data: datos,
                success: function (respuesta) {
                    const $listado = $modal.find('#listado-puntos-venta');
                    const tabla = $listado.find('table[data-datatable]')[0];
                    if (tabla && $.fn.dataTable.isDataTable(tabla)) {
                        $(tabla).DataTable().destroy();
                    }

                    $listado.html(respuesta.listado);
                    Parqueo.initWidgets($listado);
                    formulario.reset();
                    $formulario.find('[name="sucursal"]').val(datos.sucursal);
                    $estado.prop('hidden', true).text('');
                    formulario.hidden = true;
                    $modal.find('[aria-controls="form-punto-venta"]').attr('aria-expanded', 'false');
                    Parqueo.notify(respuesta.message, 'success');
                },
                error: function (xhr) {
                    const respuesta = xhr.responseJSON;
                    const errores = respuesta?.errors
                        ? Object.values(respuesta.errors).flat().join(' ')
                        : respuesta?.message || 'No se pudo confirmar el registro. Sincroniza los puntos de venta antes de reintentar.';
                    $estado.text(errores);
                },
                complete: function () {
                    $boton.add($sincronizar).prop('disabled', false);
                }
            });
        }

        function cuis(punto){
            Swal.fire({
                icon: 'warning',
                title: '¿Estás seguro de generar el CUIS?',
                text: `Ya no podra revertir eso`,
                showCancelButton: true,
                confirmButtonText: 'Sí, generar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#b91c1c',
                focusCancel: true
            }).then(function (resultado) {
                if (resultado.isConfirmed) {
                    $.ajax({
                        url: "{{ route('sucursal.ajaxGeneraCuis') }}",
                        method: "POST",
                        dataType: "json",
                        data: {
                            punto:punto
                        },
                        success: function (respuesta) {
                            if (respuesta.estado == 'success') {
                                Swal.fire({
                                    icon: "success",
                                    title: "Se se genero con exito",
                                    text: respuesta.text
                                });

                                Parqueo.closeModal();

                                ajaxListado();
                            } else {
                                Swal.fire({
                                    icon: "warning",
                                    title: "No se pudo registrar",
                                    text: JSON.stringify(respuesta)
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

        function actividadesEconomicas(punto){
            abrirCatalogoPuntoVenta(punto, 'actividades');
        }

        function productosServicios(punto){
            abrirCatalogoPuntoVenta(punto, 'productos');
        }

        function abrirCatalogoPuntoVenta(punto, catalogo) {
            const sucursal = $('#btn-sincronizar-puntos').attr('data-sucursal');
            const tablaAnterior = $('#listado-puntos-venta table[data-datatable]')[0];
            if (tablaAnterior && $.fn.dataTable.isDataTable(tablaAnterior)) {
                $(tablaAnterior).DataTable().destroy();
            }
            const $contenido = Parqueo.openModal('catalogo-punto-venta');
            const $panel = $contenido.find('#catalogo-punto-panel');
            const $boton = $panel.find('#catalogo-punto-sincronizar');
            const $estado = $panel.find('#catalogo-punto-estado');
            const $listado = $panel.find('#catalogo-punto-listado');
            const titulo = catalogo === 'actividades' ? 'Actividades económicas' : 'Productos y servicios SIAT';
            $contenido.find('.modal-header h2').text(titulo);
            $boton.find('span').text(catalogo === 'actividades' ? 'Sincronizar actividades económicas' : 'Sincronizar productos y servicios');
            $panel.find('#catalogo-punto-volver').on('click', function () {
                destruirTabla();
                modalPuntoVentas(sucursal);
            });

            function destruirTabla() {
                const tabla = $listado.find('table[data-datatable]')[0];
                if (tabla && $.fn.dataTable.isDataTable(tabla)) {
                    $(tabla).DataTable().destroy();
                }
            }

            function cargarCatalogo(sincronizar = false) {
                $boton.prop('disabled', true);
                $estado.text(sincronizar ? 'Sincronizando con SIAT…' : 'Cargando listado…');
                const plantilla = sincronizar
                    ? @json(route('sucursal.catalogos.sincronizar', ['puntoVenta' => '__PUNTO__', 'catalogo' => '__CATALOGO__']))
                    : @json(route('sucursal.catalogos.listado', ['puntoVenta' => '__PUNTO__', 'catalogo' => '__CATALOGO__']));
                Parqueo.request({
                    url: plantilla.replace('__PUNTO__', encodeURIComponent(punto)).replace('__CATALOGO__', catalogo),
                    method: sincronizar ? 'POST' : 'GET'
                }).done(function (respuesta) {
                    if (!document.body.contains($panel[0])) return;
                    destruirTabla();
                    $listado.html(respuesta.listado);
                    $panel.find('#catalogo-punto-contexto').text('Punto de venta: ' + respuesta.punto);
                    Parqueo.initWidgets($listado);
                    $estado.text(sincronizar ? 'Sincronización completada. Listado actualizado.' : '');
                }).fail(function (xhr) {
                    if (!document.body.contains($panel[0])) return;
                    $estado.text(xhr.responseJSON?.message || 'No se pudo cargar el catálogo. Intenta nuevamente.');
                    Parqueo.notify($estado.text(), 'error');
                }).always(function () {
                    $boton.prop('disabled', false);
                });
            }

            $boton.on('click', function () { cargarCatalogo(true); });
            $contenido.closest('.modal').one('hide.bs.modal', destruirTabla);
            cargarCatalogo();
        }

        function sincronizarPuntoVenta(sucursal){
            Swal.fire({
                icon: 'warning',
                title: '¿Estás seguro de sincronizar punto de ventas?',
                text: `Ya no podra revertir eso`,
                showCancelButton: true,
                confirmButtonText: 'Sí, generar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#b91c1c',
                focusCancel: true
            }).then(function (resultado) {
                if (resultado.isConfirmed) {
                    $.ajax({
                        url: "{{ route('sucursal.ajaxSincronizaPuntoVenta') }}",
                        method: "POST",
                        dataType: "json",
                        data: {
                            sucursal:sucursal
                        },
                        success: function (respuesta) {
                            if (respuesta.estado == 'success') {
                                Swal.fire({
                                    icon: "success",
                                    title: "Se se genero con exito",
                                    text: respuesta.text
                                });

                                Parqueo.closeModal();

                                ajaxListado();
                            } else {
                                Swal.fire({
                                    icon: "warning",
                                    title: "No se pudo registrar",
                                    text: JSON.stringify(respuesta)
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
