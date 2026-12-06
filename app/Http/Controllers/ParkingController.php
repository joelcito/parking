<?php

namespace App\Http\Controllers;

use App\Models\Piso;
use App\Models\Espacio;
use App\Models\Recepcion;
use App\Models\AsignacionEspacio;
use App\Services\TarifarioService;
use Illuminate\View\View;
use App\Models\Persona;
use App\Models\Auto;
use App\Models\Factura;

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
        if ($module === 'cobros') {
            $datos['recepciones'] = Recepcion::with([
                'auto.persona',
                'espacio.piso',
            ])
                ->where('estado', 'activo')
                ->whereHas('auto', function ($query) {
                    $query->where('categoria_parqueo', 'cliente');
                })
                ->orderBy('fecha_hora_ingreso')
                ->paginate(10);
        }

        if ($module === 'facturas') {
            $datos['facturas'] = Factura::with([
                'recepcion.auto.persona',
            ])
                ->orderByDesc('fecha_emision')
                ->paginate(10);

            $datos['resumenFacturas'] = [
                'cantidad' => Factura::count(),
                'total' => Factura::where('estado', 'pagada')
                    ->sum('monto_total'),
            ];
        }

                
        if ($module === 'pisos') {
            $pisos = Piso::with([
                'espacios' => fn ($query) => $query->orderBy('codigo')
            ])
                ->orderBy('id')
                ->get();

        
            $espaciosOcupadosPorAsignacion = AsignacionEspacio::where('estado', true)
                ->whereNull('fecha_fin')
                ->pluck('espacio_id')
                ->all();

            $espacios = $pisos->flatMap(
                fn ($piso) => $piso->espacios
            );


            $ocupados = $espacios->filter(
                fn ($espacio) =>
                    $espacio->estado === 'ocupado'
                    || in_array($espacio->id, $espaciosOcupadosPorAsignacion)
            )->count();

            $disponibles = $espacios->filter(
                fn ($espacio) =>
                    $espacio->estado === 'disponible'
                    && !in_array($espacio->id, $espaciosOcupadosPorAsignacion)
            )->count();

            $datos['pisos'] = $pisos;

            $datos['espaciosOcupadosPorAsignacion'] = $espaciosOcupadosPorAsignacion;

            $reservados = $espacios->whereIn('estado', [
            'mantenimiento',
            'inactivo',
        ])->count();

        $datos['resumen'] = [
            'capacidad_total' => $pisos->sum('capacidad'),
            'espacios_totales' => $espacios->count(),
            'disponibles' => $disponibles,
            'ocupados' => $ocupados,
            'reservados' => $reservados,
            'vehiculos_estacionados' => Recepcion::where('estado', 'activo')->count(),
        ];
        }


        if ($module === 'personas') {
            $datos['personas'] = Persona::with('autos')
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get();
        }

        if ($module === 'autos') {
            $autos = Auto::with('persona')
                ->orderBy('placa')
                ->paginate(10);

            $datos['autos'] = $autos;

            $datos['personas'] = Persona::where('estado', true)
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get();
        }

        if ($module === 'asignaciones') {
            $asignaciones = AsignacionEspacio::with([
                'auto.persona',
                'espacio.piso',
                'usuarioCreador',
                'usuarioModificador',
            ])
                ->where('estado', true)
                ->whereNull('fecha_fin')
                ->whereHas('auto', function ($query) {
                    $query->whereIn('categoria_parqueo', [
                        'propietario',
                        'administrativo',
                    ]);
                })
                ->orderByDesc('fecha_asignacion')
                ->paginate(10);

            $datos['asignaciones'] = $asignaciones;

            $datos['pisos'] = Piso::where('estado', true)
                ->orderBy('nombre')
                ->get();
        }

        return view($module.'.listado', $datos);
    }
}
