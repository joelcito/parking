<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

class FacturaPdfService
{
    public function generar(string $html): string
    {
        $opciones = new Options;
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsJavascriptEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $opciones->setDefaultMediaType('print');

        $documento = new Dompdf($opciones);
        $documento->setPaper('letter');
        $documento->loadHtml($html, 'UTF-8');
        $documento->render();
        $pdf = $documento->output();

        if (! str_starts_with($pdf, '%PDF-') || ! str_ends_with(rtrim($pdf), '%%EOF')) {
            throw new RuntimeException('El PDF de la factura está incompleto.');
        }

        return $pdf;
    }
}
