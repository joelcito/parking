<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionParqueo;
use App\Models\PuntoVenta;
use App\Models\UrlApiServicioSiat;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class CatalogoPuntoVentaController extends Controller
{
    public function listado(PuntoVenta $puntoVenta, string $catalogo): JsonResponse
    {
        $registros = $this->consulta($puntoVenta, $catalogo)->whereNull('deleted_at')
            ->orderBy($catalogo === 'actividades' ? 'codigo_caeb' : 'codigo_producto')->get();

        return response()->json([
            'listado' => view('sucursal.ajaxCatalogoPuntoVenta', compact('registros', 'catalogo'))->render(),
            'titulo' => $catalogo === 'actividades' ? 'Actividades económicas' : 'Productos y servicios SIAT',
            'punto' => $puntoVenta->codigoPuntoVenta.' — '.$puntoVenta->nombrePuntoVenta,
            'sucursal_id' => $puntoVenta->sucursal_id,
        ]);
    }

    public function sincronizar(Request $request, PuntoVenta $puntoVenta, string $catalogo, SiatController $siat): JsonResponse
    {
        $this->consulta($puntoVenta, $catalogo);
        $sucursal = $puntoVenta->sucursal;
        $cuis = $puntoVenta->cuisVigente();
        if (! $sucursal || ! $cuis) {
            return response()->json(['message' => 'Genere un CUIS vigente para este punto de venta antes de sincronizar.'], 422);
        }
        if ((string) $puntoVenta->codigo_ambiente !== (string) config('control.AMBIENTE')) {
            return response()->json(['message' => 'El punto de venta pertenece a otro ambiente.'], 422);
        }
        $configuracion = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));
        $servicio = app(UrlApiServicioSiat::class)->getUrlSincronizacion(config('control.AMBIENTE'), config('control.MODALIDAD'), config('control.VERSION'));
        if (blank($configuracion?->api_token) || blank($configuracion?->codigo_sistema) || blank($configuracion?->nit) || blank($servicio?->url_servicio)) {
            return response()->json(['message' => 'Complete las credenciales y la URL de sincronización SIAT.'], 422);
        }
        try {
            $actividades = $catalogo === 'actividades';
            $respuesta = $siat->sincronizarCatalogoPuntoVenta(
                $actividades ? 'sincronizarActividades' : 'sincronizarListaProductosServicios',
                $configuracion->api_token, $servicio->url_servicio, [
                    'codigoAmbiente' => config('control.AMBIENTE'), 'codigoPuntoVenta' => $puntoVenta->codigoPuntoVenta,
                    'codigoSistema' => $configuracion->codigo_sistema, 'codigoSucursal' => $sucursal->codigo_sucursal,
                    'cuis' => $cuis->codigo, 'nit' => $configuracion->nit,
                ]
            );
            $resultado = $respuesta[$actividades ? 'RespuestaListaActividades' : 'RespuestaListaProductos'] ?? [];
            if (! in_array($resultado['transaccion'] ?? false, [true, 1, '1', 'true'], true)) {
                return response()->json(['message' => 'SIAT no confirmó la sincronización. El listado anterior se conserva.'], 502);
            }
            $campoListado = $actividades ? 'listaActividades' : 'listaCodigos';
            if (! array_key_exists($campoListado, $resultado)) {
                return response()->json(['message' => 'SIAT no devolvió el listado solicitado. El listado anterior se conserva.'], 502);
            }
            $lista = $resultado[$campoListado];
            if (! is_array($lista)) {
                return response()->json(['message' => 'SIAT devolvió un listado inválido.'], 502);
            }
            if (isset($lista[$actividades ? 'codigoCaeb' : 'codigoProducto'])) {
                $lista = [$lista];
            }
            $reglas = $actividades
                ? ['*.codigoCaeb' => ['required', 'regex:/^[0-9]+$/'], '*.descripcion' => ['required', 'string'], '*.tipoActividad' => ['nullable', 'string']]
                : ['*.codigoActividad' => ['required', 'regex:/^[0-9]+$/'], '*.codigoProducto' => ['required', 'regex:/^[0-9]+$/'], '*.descripcionProducto' => ['required', 'string']];
            if (Validator::make($lista, $reglas)->fails()) {
                return response()->json(['message' => 'SIAT devolvió registros incompletos. El listado anterior se conserva.'], 502);
            }
            DB::transaction(function () use ($puntoVenta, $catalogo, $lista, $actividades, $request): void {
                PuntoVenta::whereKey($puntoVenta->id)->lockForUpdate()->firstOrFail();
                $this->consulta($puntoVenta, $catalogo)->whereNull('deleted_at')->update(['deleted_at' => now(), 'usuario_modificador_id' => $request->user()->id, 'updated_at' => now()]);
                foreach ($lista as $registro) {
                    $clave = $actividades ? ['codigo_caeb' => $registro['codigoCaeb']]
                        : ['codigo_actividad' => $registro['codigoActividad'], 'codigo_producto' => $registro['codigoProducto']];
                    $valores = $actividades ? ['descripcion' => $registro['descripcion'], 'tipo_actividad' => $registro['tipoActividad'] ?? null]
                        : ['descripcion_producto' => $registro['descripcionProducto']];
                    $consulta = $this->consulta($puntoVenta, $catalogo)->where($clave);
                    $existente = $consulta->first();
                    $valores = array_merge($valores, ['deleted_at' => null, 'estado' => 'activo', 'usuario_modificador_id' => $request->user()->id, 'updated_at' => now()]);
                    if ($existente) {
                        $this->consulta($puntoVenta, $catalogo)->where('id', $existente->id)->update($valores);
                    } else {
                        DB::table($actividades ? 'depende_actividades' : 'producto_servicios')->insert(array_merge($clave, $valores, [
                            'sucursal_id' => $puntoVenta->sucursal_id, 'punto_venta_id' => $puntoVenta->id,
                            'codigo_ambiente' => config('control.AMBIENTE'), 'usuario_creador_id' => $request->user()->id, 'created_at' => now(),
                        ]));
                    }
                }
            });

            return $this->listado($puntoVenta, $catalogo);
        } catch (Throwable $error) {
            report($error);

            return response()->json(['message' => 'No se pudo sincronizar con SIAT. El listado anterior se conserva.'], 502);
        }
    }

    private function consulta(PuntoVenta $puntoVenta, string $catalogo): Builder
    {
        abort_unless(in_array($catalogo, ['actividades', 'productos'], true), 404);

        return DB::table($catalogo === 'actividades' ? 'depende_actividades' : 'producto_servicios')
            ->where('sucursal_id', $puntoVenta->sucursal_id)->where('punto_venta_id', $puntoVenta->id)
            ->where('codigo_ambiente', config('control.AMBIENTE'));
    }
}
