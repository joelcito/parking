<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionParqueo;
use App\Models\Cuis;
use App\Models\PuntoVenta;
use App\Models\Sucursal;
use App\Models\UrlApiServicioSiat;
use App\Utils\Respuesta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SucursalController extends Controller
{
    public function listado(): View
    {
        $sucursales = Sucursal::all();

        return view('sucursal.listado', [
            'sucursales' => $sucursales,
            'module' => 'sucursal',
            'title' => 'Sucursales',
        ]);
    }

    public function guardar(Request $request){

        if($request->ajax()){

            $nombre          = $request->input('nombre');
            $codigo_sucursal = $request->input('codigo_sucursal');
            $direccion       = $request->input('direccion');
            $celular         = $request->input('celular');
            $municipio       = $request->input('municipio');
            $sucursal_id     = $request->input('sucursal_id');
            $usuario         = Auth::user();

            if($sucursal_id == 0){
                $sucursal = new Sucursal();
                $sucursal->usuario_creador_id = $usuario->id;
            }else{
                $sucursal = Sucursal::find($sucursal_id);
                $sucursal->usuario_modificador_id = $usuario->id;
            }

            $sucursal->nombre          = $nombre;
            $sucursal->codigo_sucursal = $codigo_sucursal;
            $sucursal->direccion       = $direccion;
            $sucursal->celular         = $celular;
            $sucursal->municipio       = $municipio;
            $sucursal->save();

            if($sucursal_id == 0){
                // CREAMOS LE PUNTO DE VENTA
                $puntoVenta                     = new PuntoVenta();
                $puntoVenta->usuario_creador_id = $usuario->id;
                $puntoVenta->sucursal_id        = $sucursal->id;
                $puntoVenta->codigoPuntoVenta   = 0;
                $puntoVenta->nombrePuntoVenta   = 'PRIMER PUNTO VENTA POR DEFECTO';
                $puntoVenta->tipoPuntoVenta     = 'VENTANILLA INICIAL POR DEFECTO';
                $puntoVenta->codigo_ambiente    = config('control.AMBIENTE');
                $puntoVenta->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;

    }

    public function ajaxListado(Request $request){

        if($request->ajax()){
            $sucursales = Sucursal::all();
            $valores = [
                'listado' => view('sucursal.ajaxListado')->with(compact('sucursales'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function eliminar(Request $request){
        if($request->ajax()){
            $sucursal_id = $request->input('sucursal');
            $usuario     = Auth::user();

            $sucursal                        = Sucursal::find($sucursal_id);
            $sucursal->usuario_eliminador_id = $usuario->id;
            $sucursal->save();

            Sucursal::destroy($sucursal_id);

            $data = Respuesta::success(null, "Se elimino con exito");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxPuntoVentas(Request $request){

        if($request->ajax()){
            $sucursal_id = $request->input('sucursal');

            $puntoVentas = PuntoVenta::where('sucursal_id',$sucursal_id)->get();

            $valores = [
                'listado' => view('sucursal.ajaxPuntoVentas')->with(compact('puntoVentas'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxGeneraCuis(Request $request){
        if($request->ajax()){

            $punto_venta_id = $request->input('punto');
            $punto_venta    = PuntoVenta::find($punto_venta_id);
            $sucursal       = $punto_venta->sucursal;
            $sucursal_id    = $sucursal->id;

             // Obtener la instancia del modelo
            $urlApiServicioSiat = new UrlApiServicioSiat();
            $UrlCodigos         = $urlApiServicioSiat->getUrlCodigos(config('control.AMBIENTE'), config('control.MODALIDAD'), config('control.VERSION'));
            $configuracion = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));

            if($UrlCodigos){

                $siat = app(SiatController::class);

                $codigoCuis = json_decode($siat->cuis(
                    $configuracion->api_token,
                    $UrlCodigos->url_servicio,
                    config('control.AMBIENTE'),
                    config('control.MODALIDAD'),
                    $punto_venta->codigoPuntoVenta,
                    $configuracion->codigo_sistema,
                    $sucursal->codigo_sucursal,
                    $configuracion->nit
                ));

                if($codigoCuis->estado === "success"){
                    // dd($codigoCuis);
                    // session(['scuis'                => $codigoCuis->resultado->RespuestaCuis->codigo]);
                    // session(['sfechaVigenciaCuis'   => $codigoCuis->resultado->RespuestaCuis->fechaVigencia]);

                    if($codigoCuis->resultado->RespuestaCuis->transaccion){
                        $codigoCuisGenerado    = $codigoCuis->resultado->RespuestaCuis->codigo;
                        $fechaVigenciaGenerado = $codigoCuis->resultado->RespuestaCuis->fechaVigencia;

                        $cuisSacado = Cuis::where('punto_venta_id', $punto_venta->id)
                                            ->where('sucursal_id', $sucursal->id)
                                            ->where('codigo', $codigoCuisGenerado)
                                            ->where('version', config('control.VERSION'))
                                            ->first();

                        if(is_null($cuisSacado)){
                            $cuis                     = new Cuis();
                            $cuis->usuario_creador_id = Auth::user()->id;
                            $cuis->punto_venta_id     = $punto_venta->id;
                            $cuis->sucursal_id        = $sucursal->id;
                            $cuis->codigo             = $codigoCuisGenerado;
                            $cuis->fechaVigencia      = Carbon::parse($fechaVigenciaGenerado)->format('Y-m-d H:i:s');
                            $cuis->version            = config('control.VERSION');
                            $cuis->codigo_ambiente    = config('control.AMBIENTE');
                            if($cuis->save()){
                                $data['text']   = 'Se creo el CUIS con exito';
                                $data['estado'] = 'success';
                            }else{
                                $data['text']   = 'Error al crear el CUIS';
                                $data['estado'] = 'error';
                            }
                        }else{
                            $data['text']   = 'Ya existe un CUIS del punto de Venta y Sucursal';
                            $data['estado'] = 'warnig';
                        }
                    }else{
                        if(isset($codigoCuis->resultado->RespuestaCuis->codigo)){
                            if($codigoCuis->resultado->RespuestaCuis->mensajesList->codigo == 980){
                                $codigoCuisGenerado    = $codigoCuis->resultado->RespuestaCuis->codigo;
                                $fechaVigenciaGenerado = $codigoCuis->resultado->RespuestaCuis->fechaVigencia;

                                $cuisSacado = Cuis::where('punto_venta_id', $punto_venta->id)
                                                    ->where('sucursal_id', $sucursal->id)
                                                    ->where('codigo', $codigoCuisGenerado)
                                                    ->where('version', config('control.VERSION'))
                                                    ->first();

                                if(is_null($cuisSacado)){
                                    $cuis                     = new Cuis();
                                    $cuis->usuario_creador_id = Auth::user()->id;
                                    $cuis->punto_venta_id     = $punto_venta->id;
                                    $cuis->sucursal_id        = $sucursal->id;
                                    $cuis->codigo             = $codigoCuisGenerado;
                                    $cuis->fechaVigencia     = Carbon::parse($fechaVigenciaGenerado)->format('Y-m-d H:i:s');
                                    $cuis->codigo_ambiente    = config('control.AMBIENTE');
                                    $cuis->version            = config('control.VERSION');
                                    if($cuis->save()){
                                        $data['text']   = 'Se creo el CUIS con exito';
                                        $data['estado'] = 'success';
                                    }else{
                                        $data['text']   = 'Error al crear el CUIS';
                                        $data['estado'] = 'error';
                                    }
                                }else{
                                    $data['text']   = 'Ya existe un CUIS del punto de Venta y Sucursal';
                                    $data['estado'] = 'warnig';
                                }
                            }else{
                                $data['text']   = 'Error al crear el CUIS';
                                $data['msg']    = $codigoCuis->resultado->RespuestaCuis;
                                $data['estado'] = 'error';
                            }
                        }else{
                            $data['text']   = 'Error al crear el CUIS';
                            $data['msg']    = $codigoCuis->resultado->RespuestaCuis;
                            $data['estado'] = 'error';
                        }
                    }
                }else{
                    $data['text']   = 'Error en la consulta';
                    $data['msg']    = $codigoCuis;
                    $data['estado'] = 'error';
                }
            }else{
                $data['msg']   = 'No existe el servico para la generacion el CUIS';
                $data['estado'] = 'error';
            }

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function ajaxSincronizaPuntoVenta(Request $request){
        if($request->ajax()){

            $sucursal_id = $request->input('sucursal');
            $sucursal    = Sucursal::find($sucursal_id);
            $punto_venta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                        ->where('codigoPuntoVenta',0)
                                        ->first();

            $urlApiServicioSiat = new UrlApiServicioSiat();
            $UrlSincronizacion  = $urlApiServicioSiat->getUrlOperaciones(config('control.AMBIENTE'), config('control.MODALIDAD'), config('control.VERSION'));
            $configuracion = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));

            $header         = $configuracion->api_token;
            $url4           = $UrlSincronizacion->url_servicio;
            $codigoAmbiente = config('control.AMBIENTE');
            $codigoSistema  = $configuracion->codigo_sistema;
            $codigoSucursal = $sucursal->codigo_sucursal;

            $cuis  = $punto_venta->cuisVigente();

            if($cuis){
                $scuis = $cuis->codigo;
                $nit   = $configuracion->nit;
                $siat = app(SiatController::class);
                $consultaPuntoVenta = json_decode($siat->consultaPuntoVenta(
                    $header,
                    $url4,
                    $codigoAmbiente,
                    $codigoSistema,
                    $codigoSucursal,
                    $scuis,
                    $nit
                ));
                if($consultaPuntoVenta->estado === "success"){
                    if($consultaPuntoVenta->resultado->RespuestaConsultaPuntoVenta->transaccion){
                        $listaPuntosVentas = $consultaPuntoVenta->resultado->RespuestaConsultaPuntoVenta->listaPuntosVentas;
                        if(is_array($listaPuntosVentas)){
                            foreach ($listaPuntosVentas as $key => $value) {

                                $puntoVenta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                                        ->where('codigoPuntoVenta', $value->codigoPuntoVenta)
                                                        ->where('codigo_ambiente', config('control.AMBIENTE'))
                                                        ->first();

                                if(is_null($puntoVenta)){
                                    $puntoVenta                     = new PuntoVenta();
                                    $puntoVenta->usuario_creador_id = Auth::user()->id;
                                    $puntoVenta->sucursal_id        = $sucursal->id;
                                    $puntoVenta->codigoPuntoVenta   = $value->codigoPuntoVenta;
                                    $puntoVenta->nombrePuntoVenta   = $value->nombrePuntoVenta;
                                    $puntoVenta->tipoPuntoVenta     = $value->tipoPuntoVenta;
                                    $puntoVenta->codigo_ambiente    = config('control.AMBIENTE');
                                    $puntoVenta->save();
                                }
                            }
                        }else{

                            $puntoVenta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                                    ->where('codigoPuntoVenta', $listaPuntosVentas->codigoPuntoVenta)
                                                    ->where('codigo_ambiente', config('control.AMBIENTE'))
                                                    ->first();

                            if(is_null($puntoVenta)){
                                $puntoVenta                     = new PuntoVenta();
                                $puntoVenta->usuario_creador_id = Auth::user()->id;
                                $puntoVenta->sucursal_id        = $sucursal->id;
                                $puntoVenta->codigoPuntoVenta   = $listaPuntosVentas->codigoPuntoVenta;
                                $puntoVenta->nombrePuntoVenta   = $listaPuntosVentas->nombrePuntoVenta;
                                $puntoVenta->tipoPuntoVenta     = $listaPuntosVentas->tipoPuntoVenta;
                                $puntoVenta->codigo_ambiente    = config('control.AMBIENTE');
                                $puntoVenta->save();
                            }
                        }

                        $data['estado']  = 'success';
                        $sucursal_id     = $sucursal->id;
                        $puntoVentas     = PuntoVenta::where('sucursal_id', $sucursal->id)->get();
                        $data['listado'] = view('sucursal.ajaxPuntoVentas')->with(compact('puntoVentas'))->render();
                    }else{
                        $data['text']    = $consultaPuntoVenta->resultado;
                        $data['estado'] = 'error';
                    }
                }else{
                    $data['text']   = $consultaPuntoVenta;
                    $data['estado'] = 'error';
                }
            }else{
                $data['text']   = "Cuis no encontrado.";
                $data['estado'] = 'error';
            }
        }else{
            $data['text']   = 'No existe';
            $data['estado'] = 'error';
        }
        return $data;
    }
}
