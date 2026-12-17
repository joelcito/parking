<?php

namespace App\Services;

final readonly class ImportesFactura
{
    public float $neto;

    public float $iva;

    public float $total;

    public function __construct(float $importe, string $version)
    {
        $tarifa = (int) round($importe * 100);
        $porcentaje = $version === 'V3' ? 13 : 0;
        $neto = (int) round($tarifa * 100 / (100 + $porcentaje));
        $iva = (int) round($neto * $porcentaje / 100);
        $this->total = ($neto + $iva) / 100;
        $this->neto = $neto / 100;
        $this->iva = $iva / 100;
    }
}
