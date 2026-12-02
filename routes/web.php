<?php

use App\Http\Controllers\ParkingController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RolController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TarifarioController;

Auth::routes([
    'register' => false,
    'reset' => false,
    'verify' => false,
    'confirm' => false,
]);

Route::middleware('auth')->group(function (): void {

    Route::redirect('/', '/parqueo/recepcion');
    Route::redirect('/home', '/parqueo/recepcion')->name('home');

    // Usuarios
    Route::middleware('permiso:gestionar_usuarios')->group(function () {
        Route::get('/parqueo/usuarios', [UsuarioController::class, 'index'])
            ->name('usuarios.index');

        Route::resource('usuarios', UsuarioController::class)
            ->except(['index', 'create', 'show', 'edit']);
    });

    // Roles y permisos
    Route::middleware('permiso:gestionar_roles')->group(function () {
        Route::get('/parqueo/roles', [RolController::class, 'index'])
            ->name('roles.index');

        Route::get('/parqueo/roles/{rol}/permisos', [RolController::class, 'permisos'])
            ->name('roles.permisos');

        Route::put('/parqueo/roles/{rol}/permisos', [RolController::class, 'actualizarPermisos'])
            ->name('roles.permisos.actualizar');
    });

    // Tarifario
        Route::middleware('permiso:gestionar_tarifas')
            ->prefix('parqueo/tarifario')
            ->name('tarifario.')
            ->group(function () {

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
    Route::get('/parqueo/{module?}', [ParkingController::class, 'index'])
        ->name('parking.index');
});