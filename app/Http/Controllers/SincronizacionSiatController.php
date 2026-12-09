<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionParqueo;
use App\Models\Sucursal;
use App\Models\UrlApiServicioSiat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SincronizacionSiatController extends Controller
{
    private const CATALOGOS = [
        'documento-sector' => ['Tipos de documento sector', 'sincronizarParametricaTipoDocumentoSector', 'siat_tipo_documento_sectores', 'codigo_clasificador'],
        'punto-venta' => ['Tipos de punto de venta', 'sincronizarParametricaTipoPuntoVenta', 'siat_tipo_punto_ventas', 'codigo_clasificador'],
        'unidad-medida' => ['Unidades de medida', 'sincronizarParametricaUnidadMedida', 'siat_unidad_medidas', 'codigo_clasificador'],
        'documento-identidad' => ['Tipos de documento de identidad', 'sincronizarParametricaTipoDocumentoIdentidad', 'siat_tipo_documento_identidades', 'tipo_clasificador'],
        'metodo-pago' => ['Métodos de pago', 'sincronizarParametricaTipoMetodoPago', 'siat_tipo_metodo_pagos', 'tipo_clasificador'],
        'moneda' => ['Tipos de moneda', 'sincronizarParametricaTipoMoneda', 'siat_tipo_monedas', 'tipo_clasificador'],
        'motivo-anulacion' => ['Motivos de anulación', 'sincronizarParametricaMotivoAnulacion', 'siat_motivo_anulaciones', 'tipo_clasificador'],
        'evento-significativo' => ['Eventos significativos', 'sincronizarParametricaEventosSignificativos', 'siat_evento_significativos', 'codigo_clasificador'],
    ];

    public function listado(): View
    {
        return view('siat.listado', [
            'module' => 'sincronizacion',
            'title' => 'Sincronización SIAT',
            'catalogos' => self::CATALOGOS,
            'sucursales' => Sucursal::orderBy('codigo_sucursal')->get(),
        ]);
    }

    public function ajaxListado(string $catalogo): JsonResponse
    {
        abort_unless(isset(self::CATALOGOS[$catalogo]), 404);

        [$titulo, , $tabla, $clasificador] = self::CATALOGOS[$catalogo];
        $registros = DB::table($tabla)
            ->whereNull('deleted_at')
            ->orderBy($clasificador)
            ->get([$clasificador.' as codigo_clasificador', 'descripcion']);

        return response()->json([
            'listado' => view('siat.ajaxListado', [
                'catalogo' => $catalogo,
                'titulo' => $titulo,
                'registros' => $registros,
            ])->render(),
        ]);
    }

    public function sincronizar(Request $request, string $catalogo, SiatController $siat): JsonResponse
    {
        abort_unless(isset(self::CATALOGOS[$catalogo]), 404);

        $datos = $request->validate(['sucursal' => ['required', 'integer']]);
        $sucursal = Sucursal::findOrFail($datos['sucursal']);
        [, $operacion, $tabla, $clasificador] = self::CATALOGOS[$catalogo];
        $ambiente = config('control.AMBIENTE');
        $configuracion = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));
        $servicio = (new UrlApiServicioSiat)->getUrlSincronizacion(
            $ambiente, config('control.MODALIDAD'), config('control.VERSION'),
        );

        if (blank($configuracion?->api_token) || blank($configuracion?->codigo_sistema) || blank($configuracion?->nit) || blank($servicio?->url_servicio)) {
            return response()->json(['message' => 'Falta configurar las credenciales o la URL de sincronización del SIAT.'], 422);
        }

        $puntoVenta = $sucursal->puntoVentas()->where('codigoPuntoVenta', '0')->first();
        $cuis = $puntoVenta?->cuisVigente();

        if (! $cuis) {
            return response()->json(['message' => 'Genera un CUIS vigente para el punto de venta 0 de esta sucursal.'], 422);
        }

        $resultado = json_decode($siat->{$operacion}(
            $configuracion->api_token,
            $servicio->url_servicio,
            $ambiente,
            $puntoVenta->codigoPuntoVenta,
            $configuracion->codigo_sistema,
            $sucursal->codigo_sucursal,
            $cuis->codigo,
            $configuracion->nit,
        ));
        $respuesta = $resultado->resultado->RespuestaListaParametricas ?? null;

        if (($resultado->estado ?? null) !== 'success' || ! in_array($respuesta->transaccion ?? null, [true, 1, '1', 'true'], true)) {
            return response()->json(['message' => 'El SIAT no confirmó la sincronización del catálogo.'], 502);
        }

        $codigos = $respuesta->listaCodigos ?? [];
        $codigos = is_object($codigos) ? [$codigos] : $codigos;

        if (! is_array($codigos)) {
            return response()->json(['message' => 'El SIAT devolvió un listado de catálogo inválido.'], 502);
        }

        $registros = [];
        $usuario = $request->user()->getAuthIdentifier();
        $fecha = now();

        foreach ($codigos as $codigo) {
            if (! isset($codigo->codigoClasificador, $codigo->descripcion)
                || ! is_numeric($codigo->codigoClasificador) || ! is_string($codigo->descripcion)) {
                return response()->json(['message' => 'El SIAT devolvió un registro de catálogo inválido.'], 502);
            }

            $registros[$codigo->codigoClasificador] = [
                $clasificador => $codigo->codigoClasificador,
                'descripcion' => $codigo->descripcion,
                'usuario_creador_id' => $usuario,
                'usuario_modificador_id' => $usuario,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ];
        }

        if ($registros !== []) {
            DB::table($tabla)->upsert(
                array_values($registros),
                [$clasificador],
                ['descripcion', 'usuario_modificador_id', 'updated_at'],
            );
        }

        return response()->json(['message' => 'Catálogo sincronizado.']);
    }
}
