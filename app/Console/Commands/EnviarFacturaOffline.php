<?php

namespace App\Console\Commands;

use App\Services\FacturaOfflineService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('facturas:enviar-offline {factura : ID de la factura} {evento : Código de recepción del evento significativo registrado en SIAT} {--recepcion= : Código del paquete para recuperar un envío con respuesta incierta}')]
#[Description('Envía una factura offline y consulta la validación de su paquete en SIAT')]
class EnviarFacturaOffline extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(FacturaOfflineService $servicio): int
    {
        try {
            $factura = $servicio->enviar((int) $this->argument('factura'), (string) $this->argument('evento'), $this->option('recepcion'));
            $this->info('Factura '.$factura->numero_fiscal.': '.$factura->estado_siat);

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
