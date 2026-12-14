<?php

namespace App\Http\Controllers;

use App\Models\AsignacionEspacio;
use App\Models\Auto;
use App\Models\Factura;
use App\Models\Persona;
use App\Models\Piso;
use App\Models\Recepcion;
use App\Services\TarifarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParkingController extends Controller
{
    public function __construct()
    {
        $this->middleware('cache.headers:no_store;private');
    }

    public function index(
        Request $request,
        string $module,
        TarifarioService $tarifarioService
    ): View|JsonResponse {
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
            $busqueda = trim($request->query('search', ''));

            $porPagina = (int) $request->query('per_page', 5);
            $porPagina = in_array($porPagina, [5, 10, 25, 50, 100], true)
                ? $porPagina
                : 5;

            $query = Recepcion::with([
            'auto.persona',
            'espacio.piso',
        ])
            ->whereHas('auto', function ($query) use ($busqueda) {
                    $query->whereIn('categoria_parqueo', [
                        'cliente',
                        'propietario',
                        'administrativo',
                    ]);

                    if ($busqueda !== '') {
                        $query->where('placa', 'ILIKE', "%{$busqueda}%");
                    }
                })
                ->orderBy('fecha_hora_ingreso');

        $formatearRecepciones = function ($coleccion) {
            $facturas = Factura::whereIn(
                'recepcion_id',
                $coleccion->pluck('id')
            )->get()->keyBy('recepcion_id');

            return $coleccion->map(function ($recepcion) use ($facturas) {
                $factura = $facturas->get($recepcion->id);

        return [
            'id' => $recepcion->id,
            'placa' => $recepcion->auto?->placa,
            'tipo' => $recepcion->auto?->tipo,
            'categoria_parqueo' => $recepcion->auto?->categoria_parqueo,
            'piso' => $recepcion->espacio?->piso?->nombre,
            'espacio' => $recepcion->espacio?->codigo,
            'fecha_hora_ingreso' => $recepcion->fecha_hora_ingreso->format('d/m/Y H:i'),
            'numero_ticket' => str_pad(
                (string) $recepcion->numero_ticket,
                6,
                '0',
                STR_PAD_LEFT
            ),

            // Estado de la recepción.
            'estado' => $recepcion->estado,

            // Información de cobro y facturación.
            'factura' => $factura ? [
                'id' => $factura->id,
                'estado' => $factura->estado,
                'estado_facturacion' => $factura->estado_facturacion,
                'monto_total' => $factura->monto_total,
                'fecha_pago' => $factura->fecha_pago,
                'numero' => $factura->numero,
            ] : null,
        ];
    })->values();
};


    // AJAX: devolver todos los vehículos activos.
    if ($request->ajax() && $request->boolean('all')) {
    $recepciones = $query->get();

    return response()->json([
        'recepciones' => $formatearRecepciones($recepciones),
    ]);
}

    // Carga normal: paginación Laravel.
    $paginador = $query->paginate($porPagina);

    $datos['recepciones'] = $paginador;

   if ($request->ajax()) {
    return response()->json([
        'recepciones' => $formatearRecepciones(
            $paginador->getCollection()
        ),

        'paginacion' => [
            'pagina_actual' => $paginador->currentPage(),
            'ultima_pagina' => $paginador->lastPage(),
            'por_pagina' => $paginador->perPage(),
            'total' => $paginador->total(),
            'desde' => $paginador->firstItem(),
            'hasta' => $paginador->lastItem(),
        ],
    ]);
}
}


        if ($module === 'facturas') {
            $busqueda = trim($request->query('search', ''));

            $porPagina = (int) $request->query('per_page', 5);
            $porPagina = in_array($porPagina, [5, 10, 25, 50, 100], true)
                ? $porPagina
                : 5;

            $paginador = Factura::with([
                'recepcion.auto.persona',
            ])
                ->when($busqueda !== '', function ($query) use ($busqueda) {
                    $query->where(function ($filtro) use ($busqueda) {
                        $filtro->where('numero', 'ILIKE', "%{$busqueda}%")
                            ->orWhere('razon_social_cliente', 'ILIKE', "%{$busqueda}%")
                            ->orWhereHas('recepcion.auto', function ($q) use ($busqueda) {
                                $q->where('placa', 'ILIKE', "%{$busqueda}%");
                            });
                    });
                })
                ->orderByDesc('fecha_emision')
                ->paginate($porPagina);

            $datos['facturas'] = $paginador;

            if ($request->ajax()) {
                $facturas = $paginador->getCollection()->map(function ($factura) {
                    return [
                        'id' => $factura->id,
                        'numero' => $factura->numero ?? 'Pendiente',
                        'razon_social_cliente' => $factura->razon_social_cliente ?: 'Consumidor final',
                        'placa' => $factura->recepcion?->auto?->placa ?? '—',
                        'fecha_emision' => $factura->fecha_emision?->format('d/m/Y H:i') ?? '—',
                        'metodo_pago' => ucfirst(str_replace('_', ' ', $factura->metodo_pago)),
                        'monto_total' => number_format($factura->monto_total, 2, ',', '.'),
                        'estado' => ucfirst($factura->estado),
                        'estado_fiscal' => $factura->estadoFiscal(),
                        'version' => $factura->version,
                        'impresion_rollo' => route('facturas.imprimir', [$factura->id, 'rollo']),
                        'impresion_carta' => route('facturas.imprimir', [$factura->id, 'carta']),
                        'verificacion_siat' => $factura->xml_fiscal ? route('facturas.verificar', $factura->id) : null,
                        'anular_url' => $factura->puedeAnular() ? route('facturas.anular', $factura->id) : null,
                        'revertir_url' => $factura->puedeRevertirAnulacion() ? route('facturas.revertir', $factura->id) : null,
                    ];
                });

                return response()->json([
                    'facturas' => $facturas,
                    'resumen' => [
                        'cantidad' => Factura::count(),
                        'total' => (float) Factura::where('estado', 'pagada')->sum('monto_total'),
                    ],
                    'paginacion' => [
                        'pagina_actual' => $paginador->currentPage(),
                        'ultima_pagina' => $paginador->lastPage(),
                        'por_pagina' => $paginador->perPage(),
                        'total' => $paginador->total(),
                        'desde' => $paginador->firstItem(),
                        'hasta' => $paginador->lastItem(),
                    ],
                ]);
            }

            $datos['resumenFacturas'] = [
                'cantidad' => Factura::count(),
                'total' => Factura::where('estado', 'pagada')
                    ->sum('monto_total'),
            ];
        }

        
if ($module === 'pisos') {
    $pisos = Piso::with([
        'espacios' => fn ($query) => $query->orderBy('codigo'),
    ])
        ->orderBy('id')
        ->get();

    // Asignaciones permanentes activas
    $espaciosOcupadosPorAsignacion = AsignacionEspacio::where('estado', true)
        ->whereNull('fecha_fin')
        ->pluck('espacio_id')
        ->unique()
        ->all();

    // Todos los espacios registrados
    $espacios = $pisos->flatMap(
        fn ($piso) => $piso->espacios
    );

    // IDs ocupados por asignaciones activas
    $idsOcupados = $espaciosOcupadosPorAsignacion;

    // Disponibles: estado disponible y sin asignación activa
    $disponibles = $espacios->filter(
        fn ($espacio) =>
            $espacio->estado === 'disponible'
            && !in_array($espacio->id, $idsOcupados)
    )->count();

    // Ocupados: estado ocupado o asignación activa
    $ocupados = $espacios->filter(
        fn ($espacio) =>
            $espacio->estado === 'ocupado'
            || in_array($espacio->id, $idsOcupados)
    )->count();

    // Reservados: exclusivamente estado reservado
    $reservados = $espacios
        ->where('estado', 'reservado')
        ->count();

    // Mantenimiento
    $mantenimiento = $espacios
        ->where('estado', 'mantenimiento')
        ->count();

    // Inactivos
    $inactivos = $espacios
        ->where('estado', 'inactivo')
        ->count();

    // Recepciones activas
    $vehiculosEstacionados = Recepcion::where('estado', 'activo')
        ->count();

    $datos['pisos'] = $pisos;

    $datos['espaciosOcupadosPorAsignacion'] = $idsOcupados;

    $datos['resumen'] = [
        'capacidad_total' => $pisos->sum('capacidad'),
        'espacios_totales' => $espacios->count(),
        'disponibles' => $disponibles,
        'ocupados' => $ocupados,
        'reservados' => $reservados,
        'mantenimiento' => $mantenimiento,
        'inactivos' => $inactivos,
        'vehiculos_estacionados' => $vehiculosEstacionados,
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
