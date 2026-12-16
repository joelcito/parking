<?php

namespace App\Http\Controllers;

use App\Models\Cufd;
use App\Models\Factura;
use App\Models\SiatEventoSignificativo;
use App\Services\EventoSignificativoService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class EventoSignificativoController extends Controller
{
    private function cufds(Request $request): Builder
    {
        $usuario = $request->user();
        abort_unless($usuario->sucursal && $usuario->puntoVenta && (int) $usuario->puntoVenta->sucursal_id === (int) $usuario->sucursal_id, 422, 'Asigna una sucursal y un punto de venta al usuario.');

        return Cufd::where('sucursal_id', $usuario->sucursal_id)
            ->where('punto_venta_id', $usuario->punto_venta_id)
            ->where('codigo_ambiente', config('control.AMBIENTE'))
            ->where('version', config('control.VERSION'));
    }

    private function disponibles(Request $request): Builder
    {
        return $this->cufds($request)->where('fecha_vigencia', '>=', now()->subHours(72))->whereNotNull('codigo');
    }

    private function eventos(Request $request): QueryBuilder
    {
        return DB::table('eventos_significativos as e')->whereNull('e.deleted_at')
            ->whereIn('e.cufd_evento_id', $this->cufds($request)->select('id'));
    }

    public function listado(Request $request): View
    {
        return view('evento_significativo.listado', [
            'module' => 'evento_significativo',
            'title' => 'Eventos significativos',
            'motivos' => SiatEventoSignificativo::orderBy('codigo_clasificador')->get(),
        ]);
    }

    public function ajaxListado(Request $request): JsonResponse
    {
        $eventos = $this->eventos($request)
            ->join('siat_evento_significativos as m', 'm.id', '=', 'e.siat_evento_significativo_id')
            ->join('cufds as c', 'c.id', '=', 'e.cufd_evento_id')
            ->orderByDesc('e.id')->get(['e.*', 'm.descripcion as motivo', 'c.fecha_vigencia']);
        $pendientes = Factura::whereColumn('cufd_id', 'cufds.id')
            ->where('tipo_facturacion', 'offline')->where('estado_siat', 'pendiente_envio')->whereNull('codigo_evento');
        $cufds = $this->disponibles($request)->select('cufds.*')
            ->selectSub((clone $pendientes)->selectRaw('count(*)'), 'pendientes')
            ->selectSub($pendientes->selectRaw('min(fecha_emision)'), 'primera_emision')
            ->orderByDesc('fecha_vigencia')->orderByDesc('id')->get();

        $observados = $eventos->where('estado', 'observado');
        $paquetes = Factura::whereIn('cufd_id', $observados->pluck('cufd_evento_id'))
            ->whereIn('codigo_evento', $observados->pluck('codigo_recepcion'))
            ->where('estado_siat', 'observada')->orderBy('id')
            ->get(['cufd_id', 'codigo_evento', 'codigo_recepcion_paquete', 'numero_fiscal', 'respuesta_siat'])
            ->groupBy(['cufd_id', 'codigo_evento', 'codigo_recepcion_paquete']);

        return response()->json(['listado' => view('evento_significativo.ajaxListado', compact('eventos', 'cufds', 'paquetes'))->render()]);
    }

    public function guardar(Request $request, EventoSignificativoService $servicio): JsonResponse
    {
        $datos = $request->validate([
            'id' => ['nullable', 'integer', 'min:1'],
            'siat_evento_significativo_id' => ['required', 'integer'],
            'cufd_evento_id' => ['required', 'integer'],
            'descripcion' => ['required', 'string', 'max:255'],
            'fecha_ini_evento' => ['required', 'date_format:Y-m-d\TH:i:s.v,Y-m-d\TH:i:s,Y-m-d\TH:i'],
            'fecha_fin_evento' => ['required', 'date_format:Y-m-d\TH:i:s.v,Y-m-d\TH:i:s,Y-m-d\TH:i', 'after:fecha_ini_evento', 'before_or_equal:now'],
        ]);
        abort_unless(SiatEventoSignificativo::whereKey($datos['siat_evento_significativo_id'])->exists(), 422, 'Motivo inválido.');
        abort_unless($this->disponibles($request)->whereKey($datos['cufd_evento_id'])->exists(), 422, 'Selecciona un CUFD disponible.');
        foreach (['fecha_ini_evento', 'fecha_fin_evento'] as $campo) {
            $datos[$campo] = Carbon::parse($datos[$campo])->toDateTimeString();
        }
        $directo = $request->boolean('registrar');
        $id = $datos['id'] ?? null;
        unset($datos['id']);
        $datos['updated_at'] = now();
        if ($id) {
            $borrador = $this->eventos($request)->where('e.id', $id)->where('e.estado', 'borrador');
            abort_unless($borrador->exists(), 409, 'El evento ya no está disponible para edición.');
            $borrador->update($datos + ['usuario_modificador_id' => $request->user()->id]);
        } else {
            $id = DB::table('eventos_significativos')->insertGetId($datos + ['created_at' => now(), 'usuario_creador_id' => $request->user()->id]);
        }

        if ($directo) {
            return $this->registrar($request, $id, $servicio);
        }

        return response()->json(['message' => 'Borrador guardado. Pulsa Registrar en SIAT para enviarlo.']);
    }

    public function eliminar(Request $request, int $id): JsonResponse
    {
        $eliminado = $this->eventos($request)->where('e.id', $id)->where('e.estado', 'borrador')
            ->update(['deleted_at' => now(), 'usuario_eliminador_id' => $request->user()->id]);
        abort_unless($eliminado, 409, 'Solo se pueden eliminar borradores.');

        return response()->json(['message' => 'Borrador eliminado.']);
    }

    public function registrar(Request $request, int $id, EventoSignificativoService $servicio): JsonResponse
    {
        abort_unless($this->eventos($request)->where('e.id', $id)->exists(), 404);
        try {
            return response()->json(['message' => $servicio->procesar($id, $request->boolean('reenviar'))]);
        } catch (\Throwable $error) {
            report($error);
            $mensaje = $error instanceof RuntimeException && ! $error instanceof \PDOException && ! $error instanceof \SoapFault ? $error->getMessage() : 'No se pudo confirmar la operación. Revisa el estado del evento.';

            return response()->json(['message' => $mensaje, 'evento_id' => $id], $error instanceof HttpExceptionInterface ? $error->getStatusCode() : 502);
        }
    }
}
