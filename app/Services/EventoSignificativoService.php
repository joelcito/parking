<?php

namespace App\Services;

use App\Http\Controllers\SiatController;
use App\Models\ConfiguracionParqueo;
use App\Models\Cufd;
use App\Models\PuntoVenta;
use App\Models\SiatEventoSignificativo;
use App\Models\UrlApiServicioSiat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class EventoSignificativoService
{
    public function __construct(private SiatController $siat, private FacturaOfflineService $paquetes) {}

    public function cufdActual(): Cufd
    {
        $usuario = auth()->user();
        $cufd = Cufd::where('sucursal_id', $usuario->sucursal_id)->where('punto_venta_id', $usuario->punto_venta_id)
            ->where('version', config('control.VERSION'))->where('codigo_ambiente', config('control.AMBIENTE'))
            ->where('fecha_vigencia', '>', now())->latest('id')->first();
        abort_unless($cufd && $cufd->codigo && $cufd->codigo_control, 422, 'Falta un CUFD vigente para emitir fuera de línea.');

        return $cufd;
    }

    /** @return array{estado: string, message: string} */
    public function procesar(int $id, bool $reenviar = false): array
    {
        $consulta = DB::table('eventos_significativos')->where('id', $id)->whereNull('deleted_at');
        $evento = $consulta->first();
        abort_unless($evento && in_array($evento->estado, ['borrador', 'pendiente_registro', 'pendiente_envio', 'pendiente_validacion', 'observado'], true), 409, 'El evento ya se procesó o está en curso.');
        abort_if($reenviar && ($evento->estado !== 'observado' || ! $evento->codigo_recepcion), 409, 'Actualiza el listado antes de reenviar.');
        $cufd = Cufd::where('version', config('control.VERSION'))->where('codigo_ambiente', config('control.AMBIENTE'))->findOrFail($evento->cufd_evento_id);
        if (! $evento->codigo_recepcion) {
            $this->registrar($evento, $cufd);
            $evento = $consulta->first();
        }
        $estado = $this->paquetes->procesarEvento($evento, $reenviar);
        $consulta->update(['estado' => $estado, 'updated_at' => now()]);
        $mensaje = match ($estado) {
            'pendiente_validacion' => 'Paquete pendiente de validación. Consulta desde Eventos significativos.',
            'observado' => 'El SIAT observó el paquete. Pulsa «Ver motivos» en la columna Estado.',
            default => 'Se procesaron las facturas pendientes del evento.',
        };

        return ['estado' => $estado, 'message' => 'Evento registrado con código '.$evento->codigo_recepcion.'. '.$mensaje];
    }

    private function registrar(object $evento, Cufd $cufd): void
    {
        $id = $evento->id;
        $consulta = DB::table('eventos_significativos')->where('id', $id)->where('estado', $evento->estado)->whereNull('deleted_at');
        $punto = PuntoVenta::where('sucursal_id', $cufd->sucursal_id)->findOrFail($cufd->punto_venta_id);
        $cuis = $punto->cuisVigente();
        $motivo = SiatEventoSignificativo::find($evento->siat_evento_significativo_id);
        abort_unless($cuis && $cufd && $motivo?->codigo_clasificador, 422, 'Verifica el CUIS vigente, el CUFD del evento y el motivo.');
        $config = ConfiguracionParqueo::find(config('control.CONFIGURACION_PARQUEO'));
        $ambiente = config('control.AMBIENTE');
        $urls = new UrlApiServicioSiat;
        $operaciones = $urls->getUrlOperaciones($ambiente, config('control.MODALIDAD'), config('control.VERSION'));
        $codigos = $urls->getUrlCodigos($ambiente, config('control.MODALIDAD'), config('control.VERSION'));
        abort_unless($config?->api_token && $config->codigo_sistema && $config->nit && $operaciones?->url_servicio && $codigos?->url_servicio, 422, 'Revisa las credenciales y las URL de códigos y operaciones del SIAT.');

        $registro = DB::table('eventos_significativos')->where('id', $id);
        abort_unless($consulta->where('updated_at', $evento->updated_at)->update(['estado' => 'enviando', 'updated_at' => now(), 'usuario_modificador_id' => auth()->id()]), 409, 'Actualiza el listado.');
        $enviado = false;
        try {
            $activo = $evento->cufd_activo_id ? Cufd::where('fecha_vigencia', '>', now())->where('cuis_id', $cuis->id)->find($evento->cufd_activo_id) : null;
            $nuevo = $activo ? ['estado' => true, 'cufd' => $activo] : $this->siat->verificarConeccion($punto->sucursal_id, $cuis->id, $punto->id, $ambiente, true);
            if (! $nuevo['estado'] || blank($nuevo['cufd']?->codigo) || $nuevo['cufd']->codigo === $cufd->codigo) {
                throw new RuntimeException('No se obtuvo un nuevo CUFD del SIAT.');
            }
            $registro->update(['cufd_activo_id' => $nuevo['cufd']->id]);
            $enviado = true;
            $respuesta = $this->siat->registroEventoSignificativo($config->api_token, $operaciones->url_servicio, [
                'codigoAmbiente' => $ambiente, 'codigoSistema' => $config->codigo_sistema, 'nit' => $config->nit,
                'codigoSucursal' => $punto->sucursal->codigo_sucursal, 'codigoPuntoVenta' => $punto->codigoPuntoVenta,
                'cuis' => $cuis->codigo, 'cufd' => $nuevo['cufd']->codigo, 'cufdEvento' => $cufd->codigo,
                'codigoMotivoEvento' => $motivo->codigo_clasificador, 'descripcion' => $evento->descripcion,
                'fechaHoraInicioEvento' => Carbon::parse($evento->fecha_ini_evento)->format('Y-m-d\TH:i:s.v'),
                'fechaHoraFinEvento' => Carbon::parse($evento->fecha_fin_evento)->format('Y-m-d\TH:i:s.v'),
            ]);
            if (in_array($respuesta['transaccion'] ?? null, [false, 0, '0', 'false'], true)) {
                $enviado = false;
                throw new RuntimeException(data_get($respuesta, 'mensajesList.0.descripcion') ?? data_get($respuesta, 'mensajesList.descripcion') ?? 'El SIAT rechazó el evento.');
            }
            $codigo = $respuesta['codigoRecepcionEventoSignificativo'] ?? null;
            if (! in_array($respuesta['transaccion'] ?? null, [true, 1, '1', 'true'], true) || blank($codigo)) {
                throw new \UnexpectedValueException('Respuesta incompleta del SIAT.');
            }
            $registro->update(['estado' => 'pendiente_envio', 'codigo_recepcion' => $codigo, 'updated_at' => now()]);
        } catch (Throwable $error) {

            $registro->update(['estado' => $enviado ? 'por verificar' : $evento->estado]);

            if (! $enviado) {
                throw $error;
            }
            throw new RuntimeException('Sin confirmación. Verifica la recepción en SIAT antes de repetir el registro.', 0, $error);
        }

    }
}
