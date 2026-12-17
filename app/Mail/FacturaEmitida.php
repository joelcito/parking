<?php

namespace App\Mail;

use App\Models\Factura;
use App\Services\FacturaPdfService;
use App\Services\ImpresionFacturaService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class FacturaEmitida extends Mailable
{
    public function __construct(private readonly Factura $factura) {}

    /** @return array<string, mixed> */
    private function datos(): array
    {
        return once(fn (): array => app(ImpresionFacturaService::class)->datos($this->factura) + ['formato' => 'carta']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Factura de parqueo N.º '.$this->factura->numero_fiscal);
    }

    public function content(): Content
    {
        return new Content(
            view: 'facturas.correo',
            with: $this->datos(),
        );
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => app(FacturaPdfService::class)->generar(
                view('facturas.impresion', $this->datos() + ['pdfCorreo' => true])->render()
            ), 'factura-'.$this->factura->numero_fiscal.'.pdf')->withMime('application/pdf'),
            Attachment::fromData(fn (): string => $this->factura->xml_fiscal, 'factura-'.$this->factura->numero_fiscal.'.xml')
                ->withMime('application/xml'),
        ];
    }
}
