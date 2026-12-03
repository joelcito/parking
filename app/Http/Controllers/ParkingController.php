<?php

namespace App\Http\Controllers;

use App\Models\Piso;
use App\Models\Espacio;
use App\Models\Recepcion;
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

        if ($module === 'pisos') {
           $pisos = Piso::with(['espacios' => fn($query) => $query->orderBy('codigo')])
            ->orderBy('id')
            ->get();

            $datos['pisos'] = $pisos;

            $datos['resumen'] = [
                'capacidad_total' => $pisos->sum('capacidad'),
                'espacios_totales' => $pisos->sum(fn ($piso) => $piso->espacios->count()),
                'disponibles' => Espacio::whereIn('piso_id', $pisos->pluck('id'))
                    ->where('estado', 'disponible')->count(),
                'ocupados' => Espacio::whereIn('piso_id', $pisos->pluck('id'))
                    ->where('estado', 'ocupado')->count(),
                'reservados' => 0,
                'vehiculos_estacionados' => Recepcion::where('estado', 'activo')->count(),
            ];
        }

        return view($module.'.listado', $datos);
    }
}
