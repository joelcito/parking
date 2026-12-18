<?php

use App\Http\Controllers\AsignacionEspacioController;
use App\Http\Controllers\AutoController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CatalogoPuntoVentaController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\ConfiguracionCobroController;
use App\Http\Controllers\ConfiguracionParqueoController;
use App\Http\Controllers\EspacioController;
use App\Http\Controllers\EstadoFacturaController;
use App\Http\Controllers\EventoSignificativoController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\ImpresionFacturaController;
use App\Http\Controllers\ParkingController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\PisoController;
use App\Http\Controllers\QzImpresoraController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\SincronizacionSiatController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\TarifarioController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes([
    'register' => false,
    'reset' => false,
    'verify' => false,
    'confirm' => false,
]);

Route::middleware('auth')->group(function (): void {
    Route::get('/parqueo/facturas/motivos-anulacion', [EstadoFacturaController::class, 'motivos'])->name('facturas.motivos');
    Route::post('/parqueo/facturas/{factura}/anular', [EstadoFacturaController::class, 'anular'])->name('facturas.anular');
    Route::post('/parqueo/facturas/{factura}/revertir', [EstadoFacturaController::class, 'revertir'])->name('facturas.revertir');
    Route::get('/parqueo/facturas/{factura}/verificar', [ImpresionFacturaController::class, 'verificar'])->name('facturas.verificar');
    Route::get('/parqueo/facturas/{factura}/imprimir/{formato}', [ImpresionFacturaController::class, 'mostrar'])->whereIn('formato', ImpresionFacturaController::FORMATOS)->name('facturas.imprimir');
    Route::get('/parqueo/facturas/{factura}/preparar-emision', [CobroController::class, 'prepararEmisionFactura'])->name('facturas.preparar-emision');

    // Facturas pendientes de emisión
    Route::get('/parqueo/facturas/pendientes', [CobroController::class, 'facturasPendientes'])->name('facturas.pendientes');
    Route::post('/parqueo/facturas/{factura}/emitir', [CobroController::class, 'emitirFacturaPendiente'])->name('facturas.emitir-pendiente');

    $redireccionInicio = function () {
        $usuario = auth()->user();

        foreach (config('parqueo.navigation') as $items) {
            foreach ($items as $modulo => $nombre) {
                $permiso = config('parqueo.permissions.'.$modulo);

                if (! $permiso || ! $usuario->tienePermiso($permiso)) {
                    continue;
                }

                $rutasEspeciales = [
                    'sucursal' => 'sucursal.listado',
                    'sincronizacion' => 'sincronizacion.listado',
                    'evento_significativo' => 'evento_significativo.listado',
                    'roles' => 'roles.index',
                    'usuarios' => 'usuarios.index',
                ];

                if (isset($rutasEspeciales[$modulo])) {
                    return redirect()->route($rutasEspeciales[$modulo]);
                }

                return redirect()->route('parking.index', $modulo);
            }
        }

        abort(403, 'No tienes permisos para acceder al sistema.');
    };

    Route::get('/', $redireccionInicio);
    Route::get('/home', $redireccionInicio)->name('home');

    // Configuración de impresora QZ Tray
    Route::get('/parqueo/configuracion-impresora', function () {
        return response()->json([
            'host' => config('qz.host'),
            'port' => config('qz.port'),
            'ssl' => config('qz.ssl'),
            'impresora' => config('qz.printer'),
            'ancho' => config('qz.width'),
            'certificado_url' => route('parqueo.impresora.certificado'),
            'firma_url' => route('parqueo.impresora.firma'),
        ]);
    })->name('parqueo.impresora.configuracion');

    Route::get('/parqueo/impresora/certificado', [QzImpresoraController::class, 'certificado'])
        ->name('parqueo.impresora.certificado');
    Route::post('/parqueo/impresora/firma', [QzImpresoraController::class, 'firmar'])
        ->middleware('throttle:120,1')->name('parqueo.impresora.firma');

    // Usuarios
    Route::middleware('permiso:gestionar_usuarios')->group(function () {
        Route::get('/parqueo/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::resource('usuarios', UsuarioController::class)->except(['index', 'create', 'show', 'edit']);
    });

    // Roles y permisos
    Route::middleware('permiso:gestionar_roles')->group(function () {
        Route::get('/parqueo/roles', [RolController::class, 'index'])->name('roles.index');
        Route::get('/parqueo/roles/{rol}/permisos', [RolController::class, 'permisos'])->name('roles.permisos');
        Route::put('/parqueo/roles/{rol}/permisos', [RolController::class, 'actualizarPermisos'])->name('roles.permisos.actualizar');
    });

    Route::middleware('permiso:gestionar_configuracion')->prefix('parqueo/configuracion-cobro')->name('configuracion-cobro.')->group(function () {
        Route::get('/datos', [ConfiguracionCobroController::class, 'index'])->name('index');
        Route::get('/{tipo}', [ConfiguracionCobroController::class, 'show'])->name('show');
        Route::post('/', [ConfiguracionCobroController::class, 'store'])->name('store');
    });

    // Tarifario
    Route::middleware('permiso:gestionar_tarifas')->prefix('parqueo/tarifario')->name('tarifario.')->group(function () {

        Route::get('/datos', [TarifarioController::class, 'index'])->name('index');
        // Rutas específicas primero
        Route::get('/eliminadas', [TarifarioController::class, 'eliminadas'])->name('eliminadas');
        Route::post('/calcular', [TarifarioController::class, 'calcular'])->name('calcular');
        Route::post('/{id}/restaurar', [TarifarioController::class, 'restaurar'])->name('restaurar');
        // Rutas dinámicas después
        Route::post('/', [TarifarioController::class, 'store'])->name('store');
        Route::get('/{tarifario}', [TarifarioController::class, 'show'])->name('show');
        Route::put('/{tarifario}', [TarifarioController::class, 'update'])->name('update');
        Route::delete('/{tarifario}', [TarifarioController::class, 'destroy'])->name('destroy');
    });

    // Módulos generales
    Route::get('/parqueo/{module?}', [ParkingController::class, 'index'])->name('parking.index');

    Route::prefix('sucursal')->middleware('permiso:gestionar_configuracion')->group(function (): void {
        Route::get('/puntos-venta/{puntoVenta}/catalogos/{catalogo}', [CatalogoPuntoVentaController::class, 'listado'])->name('sucursal.catalogos.listado');
        Route::post('/puntos-venta/{puntoVenta}/catalogos/{catalogo}/sincronizar', [CatalogoPuntoVentaController::class, 'sincronizar'])->name('sucursal.catalogos.sincronizar');
        Route::get('/listado', [SucursalController::class, 'listado'])->name('sucursal.listado');
        Route::post('/guardar', [SucursalController::class, 'guardar'])->name('sucursal.guardar');
        Route::post('/ajaxListado', [SucursalController::class, 'ajaxListado'])->name('sucursal.ajaxListado');
        Route::post('/eliminar', [SucursalController::class, 'eliminar'])->name('sucursal.eliminar');
        Route::post('/ajaxPuntoVentas', [SucursalController::class, 'ajaxPuntoVentas'])->name('sucursal.ajaxPuntoVentas');
        Route::post('/ajaxRegistraPuntoVenta', [SucursalController::class, 'ajaxRegistraPuntoVenta'])->name('sucursal.ajaxRegistraPuntoVenta');
        Route::post('/ajaxGeneraCuis', [SucursalController::class, 'ajaxGeneraCuis'])->name('sucursal.ajaxGeneraCuis');
        Route::post('/ajaxSincronizaPuntoVenta', [SucursalController::class, 'ajaxSincronizaPuntoVenta'])->name('sucursal.ajaxSincronizaPuntoVenta');
    });

    Route::prefix('sincronizacion')->name('sincronizacion.')->middleware('permiso:gestionar_configuracion')
        ->controller(SincronizacionSiatController::class)->group(function (): void {
            Route::get('/listado', 'listado')->name('listado');
            Route::post('/ajaxListado/{catalogo}', 'ajaxListado')->name('ajaxListado');
            Route::post('/sincronizar/{catalogo}', 'sincronizar')->name('sincronizar');
        });

    Route::prefix('evento-significativo')->name('evento_significativo.')->middleware('permiso:gestionar_configuracion')
        ->controller(EventoSignificativoController::class)->group(function (): void {
            Route::get('/listado', 'listado')->name('listado');
            Route::post('/ajaxListado', 'ajaxListado')->name('ajaxListado');
            Route::post('/guardar', 'guardar')->name('guardar');
            Route::post('/registrar/{id}', 'registrar')->whereNumber('id')->name('registrar');
            Route::delete('/eliminar/{id}', 'eliminar')->whereNumber('id')->name('eliminar');
        });

    // Pisos y espacios
    Route::prefix('parqueo')->middleware('permiso:gestionar_pisos')->group(function () {
        Route::prefix('pisos')->name('pisos.')->group(function () {
            Route::get('/datos', [PisoController::class, 'index'])->name('index');
            Route::get('/eliminadas', [PisoController::class, 'eliminadas'])->name('eliminadas');
            Route::post('/{id}/restaurar', [PisoController::class, 'restaurar'])->name('restaurar');
            Route::post('/', [PisoController::class, 'store'])->name('store');
            Route::get('/{piso}', [PisoController::class, 'show'])->name('show');
            Route::put('/{piso}', [PisoController::class, 'update'])->name('update');
            Route::delete('/{piso}', [PisoController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('espacios')->name('espacios.')->group(function () {
            Route::get('/datos', [EspacioController::class, 'index'])->name('index');
            Route::get('/eliminadas', [EspacioController::class, 'eliminadas'])->name('eliminadas');
            Route::post('/{id}/restaurar', [EspacioController::class, 'restaurar'])->name('restaurar');
            Route::post('/', [EspacioController::class, 'store'])->name('store');
            Route::get('/{espacio}', [EspacioController::class, 'show'])->name('show');
            Route::put('/{espacio}', [EspacioController::class, 'update'])->name('update');
            Route::patch('/{espacio}/estado', [EspacioController::class, 'cambiarEstado'])->name('estado');
            Route::delete('/{espacio}', [EspacioController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('parqueo/configuracion')->middleware('permiso:gestionar_configuracion')->name('configuracion.')
        ->controller(ConfiguracionParqueoController::class)
        ->group(function () {
            Route::get('/datos', 'show')->name('show');
            Route::put('/', 'update')->name('update');
        });

    // Recepción de vehículos
    Route::prefix('parqueo/recepcion')
        ->name('recepcion.')
        ->middleware('permiso:ver_panel')
        ->controller(RecepcionController::class)
        ->group(function () {
            Route::get('/datos', 'index')->name('index');
            Route::get('/espacios-disponibles', 'espaciosDisponibles')->name('espacios.disponibles');
            Route::get('/espacios-reservados', 'espaciosReservados')->name('espacios.reservados');
            Route::post('/ingresos', 'store')->name('store');
            Route::get('/vehiculo-por-placa', 'consultarPorPlaca')->name('vehiculo.placa');
        });

    Route::prefix('parqueo/personas')->middleware('permiso:gestionar_personas')->name('personas.')
        ->controller(PersonaController::class)
        ->group(function () {
            Route::get('/datos', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'show')->name('show');
            Route::put('/{id}', 'update')->name('update');
            Route::patch('/{id}/estado', 'cambiarEstado')->name('estado');
        });

    // Vehículos
    Route::prefix('parqueo/autos')->middleware('permiso:gestionar_autos')->name('autos.')->controller(AutoController::class)
        ->group(function () {
            Route::get('/datos', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'show')->name('show');
            Route::put('/{id}', 'update')->name('update');
            Route::patch('/{id}/estado', 'cambiarEstado')->name('estado');
        });

    // Asignaciones permanentes de espacios
    Route::prefix('parqueo/asignaciones')->middleware('permiso:gestionar_asignaciones')->name('asignaciones.')
        ->controller(AsignacionEspacioController::class)
        ->group(function () {
            Route::get('/datos', 'index')->name('index');
            Route::get('/vehiculos-disponibles', 'vehiculosDisponibles')->name('vehiculos.disponibles');
            Route::get('/espacios-disponibles', 'espaciosDisponibles')->name('espacios.disponibles');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'show')->name('show');
            Route::patch('/{id}/finalizar', 'finalizar')->name('finalizar');
            Route::patch('/{id}/espacio', 'cambiarEspacio')->name('cambiar.espacio');
        });

    // Cobros y salidas
    Route::prefix('parqueo/cobros')
        ->name('cobros.')
        ->middleware('permiso:cobrar_servicios')
        ->controller(CobroController::class)
        ->group(function () {
            Route::post('/verificar-nit', 'verificarNit')->name('verificar-nit');
            Route::get('/{recepcion}/calcular', 'calcular')->name('calcular');
            Route::post('/{recepcion}/confirmar', 'confirmar')->name('confirmar');
            Route::patch('/{recepcion}/salida-sin-cobro', 'registrarSalidaSinCobro')->name('salida.sin-cobro');
            Route::patch('/{recepcion}/salir-sin-cobro-tolerancia', 'cancelarDentroTolerancia')->name('salida.sin-cobro-tolerancia');
        });

    Route::middleware('permiso:abrir_caja')->group(function () {
        Route::get('/caja', [CajaController::class, 'index'])->name('caja.index');
        Route::get('/caja/actual', [CajaController::class, 'actual'])->name('caja.actual');
        Route::post('/caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
        Route::post('/caja/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');
        Route::get('/caja/historial', [CajaController::class, 'historial'])->name('caja.historial');
    });

    // Datos del historial de parqueo
    // Route::get('/parqueo/historial/datos', [HistorialController::class, 'index'])->name('parqueo.historial.datos');

    Route::get('/parqueo/historial/datos', [HistorialController::class, 'index'])->middleware('permiso:consultar_historial')->name('parqueo.historial.datos');

});
