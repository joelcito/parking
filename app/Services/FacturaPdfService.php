<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

class FacturaPdfService
{
    public function generar(string $html): string
    {
        $directorio = sys_get_temp_dir().DIRECTORY_SEPARATOR.'factura-'.bin2hex(random_bytes(16));
        File::makeDirectory($directorio, 0700);
        try {
            $archivo = $directorio.DIRECTORY_SEPARATOR.'factura.html';
            $salida = $directorio.DIRECTORY_SEPARATOR.'factura.pdf';
            File::put($archivo, $html);
            $ruta = str_replace(['\\', ' ', '#'], ['/', '%20', '%23'], $archivo);
            $proceso = new Process([
                $this->navegador(), '--headless', '--disable-gpu', '--no-first-run',
                '--disable-background-networking', '--no-pdf-header-footer',
                '--user-data-dir='.$directorio.DIRECTORY_SEPARATOR.'perfil',
                '--print-to-pdf='.$salida, 'file:///'.ltrim($ruta, '/'),
            ]);
            $proceso->setTimeout(20)->mustRun();
            $pdf = File::get($salida);
            if (! str_starts_with($pdf, '%PDF-') || ! str_ends_with(rtrim($pdf), '%%EOF')) {
                throw new RuntimeException('El PDF de la factura está incompleto.');
            }

            return $pdf;
        } finally {
            File::deleteDirectory($directorio);
        }
    }

    private function navegador(): string
    {
        foreach ([
            config('facturacion.navegador_pdf'),
            'C:/Program Files/Google/Chrome/Application/chrome.exe',
            'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
            '/usr/bin/google-chrome', '/usr/bin/chromium',
        ] as $ruta) {
            if ($ruta && is_file($ruta)) {
                return $ruta;
            }
        }

        throw new RuntimeException('Configure FACTURA_PDF_BROWSER con la ruta de Chrome o Chromium.');
    }
}
