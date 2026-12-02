<?php

namespace App\Http\Controllers;

use App\Services\TarifarioService;
use Illuminate\View\View;

class ParkingController extends Controller
{
    public function __construct()
    {
        $this->middleware('cache.headers:no_store;private');
    }

    public function index(
        string $module = 'recepcion',
        TarifarioService $tarifarioService
    ): View {
        $modules = collect(config('parqueo.navigation'))->collapse();

        abort_unless($modules->has($module), 404);

        $permiso = config('parqueo.permissions.'.$module);

        abort_unless(
            $permiso && auth()->user()->tienePermiso($permiso),
            403,
            'No tienes autorización para acceder a este módulo.'
        );

        $datos = [
            'module' => $module,
            'title' => $modules->get($module),
        ];

        if ($module === 'tarifario') {
            $datos['tarifasVehiculos'] = $tarifarioService->listarActivosPorTipo('vehiculo');
            $datos['tarifasMotocicletas'] = $tarifarioService->listarActivosPorTipo('motocicleta');
        }

        return view($module.'.listado', $datos);
    }
}
