<?php

namespace App\Services;

final readonly class ImportesFactura
{
    public float $subtotalNeto;

    public float $neto;

    public float $iva;

    public float $total;

    public float $multaNeta;

    public float $descuentoNeto;

    public function __construct(float $subtotal, float $multa, float $descuento, string $version)
    {
        $porcentaje = $version === 'V3' ? 13 : 0;
        $base = (int) round(($subtotal + $multa) * 100);
        $total = $base - (int) round($descuento * 100);
        $neto = (int) round($total * 100 / (100 + $porcentaje));
        $iva = (int) round($neto * $porcentaje / 100);
        $this->total = $total / 100;
        $this->neto = $neto / 100;
        $this->iva = $iva / 100;
        $this->subtotalNeto = round($base / (100 + $porcentaje), 2);
        $this->multaNeta = round($multa * 100 / (100 + $porcentaje), 2);
        $this->descuentoNeto = round($this->subtotalNeto - $this->neto, 2);
    }

    public function avisoEmision(): ?string
    {
        $suma = round($this->neto + $this->iva, 2);
        if ($suma === $this->total) {
            return null;
        }

        return sprintf('Los importes de V3 no cuadran. Neto Bs %.2f + IVA Bs %.2f = Bs %.2f. La tarifa se mantiene en Bs %.2f.', $this->neto, $this->iva, $suma, $this->total);
    }
}
