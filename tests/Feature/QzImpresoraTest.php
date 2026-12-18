<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Tests\TestCase;

class QzImpresoraTest extends TestCase
{
    public function test_signing_endpoints_require_authentication(): void
    {
        $this->getJson(route('parqueo.impresora.certificado'))->assertUnauthorized();
        $this->postJson(route('parqueo.impresora.firma'), ['request' => str_repeat('a', 64)])->assertUnauthorized();
    }

    public function test_invalid_signing_requests_are_rejected(): void
    {
        $this->actingAs(new Usuario);
        $this->postJson(route('parqueo.impresora.firma'), ['request' => 'arbitrary message'])
            ->assertUnprocessable()->assertJsonValidationErrors('request');
    }

    public function test_missing_signing_files_return_service_unavailable(): void
    {
        $this->actingAs(new Usuario);
        config(['qz.certificate' => storage_path('missing-qz-certificate.txt'), 'qz.private_key' => storage_path('missing-qz-key.pem')]);
        $this->getJson(route('parqueo.impresora.certificado'))->assertStatus(503);
        $this->postJson(route('parqueo.impresora.firma'), ['request' => str_repeat('a', 64)])->assertStatus(503);
    }

    public function test_signatures_can_be_verified_with_the_public_certificate(): void
    {
        $clave = openssl_pkey_new(['private_key_bits' => 2048]);
        $this->assertNotFalse($clave);
        $solicitudCertificado = openssl_csr_new(['commonName' => 'QZ Test'], $clave);
        $this->assertNotFalse($solicitudCertificado);
        $certificado = openssl_csr_sign($solicitudCertificado, null, $clave, 1);
        $this->assertNotFalse($certificado);
        openssl_pkey_export($clave, $clavePem);
        openssl_x509_export($certificado, $certificadoPem);
        $rutaClave = tempnam(sys_get_temp_dir(), 'qz-key-');
        $rutaCertificado = tempnam(sys_get_temp_dir(), 'qz-cert-');

        try {
            file_put_contents($rutaClave, $clavePem);
            file_put_contents($rutaCertificado, $certificadoPem);
            config(['qz.private_key' => $rutaClave, 'qz.certificate' => $rutaCertificado]);
            $this->actingAs(new Usuario);
            $this->get(route('parqueo.impresora.certificado'))->assertOk()
                ->assertContent($certificadoPem)->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
            $mensaje = hash('sha256', '{"call":"printers.find"}');
            $respuesta = $this->postJson(route('parqueo.impresora.firma'), ['request' => $mensaje]);
            $respuesta->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
            $this->assertSame(1, openssl_verify($mensaje, base64_decode($respuesta->getContent(), true), $certificadoPem, OPENSSL_ALGO_SHA512));
            $this->assertStringNotContainsString('PRIVATE KEY', $respuesta->getContent());
            $otraClave = openssl_pkey_new(['private_key_bits' => 2048]);
            openssl_pkey_export($otraClave, $otraClavePem);
            file_put_contents($rutaClave, $otraClavePem);
            $this->postJson(route('parqueo.impresora.firma'), ['request' => $mensaje])->assertStatus(503);
        } finally {
            unlink($rutaClave);
            unlink($rutaCertificado);
        }
    }
}
