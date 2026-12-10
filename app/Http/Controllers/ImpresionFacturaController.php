<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Services\ImpresionFacturaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class ImpresionFacturaController extends Controller
{
    public function verificar(Factura $factura, ImpresionFacturaService $impresion): RedirectResponse
    {
        $url = $impresion->datos($factura)['verificacion'];
        abort_unless($url, 404, 'Esta factura no tiene un enlace de verificación SIAT disponible.');

        return redirect()->away($url);
    }

    public function mostrar(Factura $factura, string $formato, ImpresionFacturaService $impresion): Response
    {
        abort_unless(in_array($formato, ['carta', 'rollo'], true), 404);

        return response()->view('facturas.impresion', array_merge($impresion->datos($factura), ['formato' => $formato]))
            ->header('Cache-Control', 'private, no-store');
    }
}
