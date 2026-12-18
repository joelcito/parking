<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QzImpresoraController extends Controller
{
    public function certificado(): Response
    {
        $ruta = config('qz.certificate');
        abort_unless(is_string($ruta) && is_readable($ruta), 503, 'No está disponible el certificado de QZ Tray.');

        return response(file_get_contents($ruta), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function firmar(Request $request): Response
    {
        $datos = $request->validate([
            'request' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/i'],
        ]);

        $rutaClave = config('qz.private_key');
        $rutaCertificado = config('qz.certificate');
        abort_unless(is_string($rutaClave) && is_readable($rutaClave)
            && is_string($rutaCertificado) && is_readable($rutaCertificado), 503, 'No está disponible la firma de QZ Tray.');

        $clave = openssl_pkey_get_private(file_get_contents($rutaClave));
        $certificado = openssl_x509_read(file_get_contents($rutaCertificado));
        abort_unless($clave !== false && $certificado !== false
            && openssl_x509_check_private_key($certificado, $clave), 503, 'La configuración de firma de QZ Tray no es válida.');

        $firma = '';
        abort_unless(openssl_sign($datos['request'], $firma, $clave, OPENSSL_ALGO_SHA512), 503, 'No se pudo firmar la solicitud de QZ Tray.');

        return response(base64_encode($firma), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
