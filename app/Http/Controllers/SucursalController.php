<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Utils\Respuesta;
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
}
