<?php

namespace App\Services;

final readonly class ImportesFactura
{
    public float $neto;

    public float $iva;

    public float $ivaIncluido;

    public float $total;

    public function __construct(float $importe, string $version)
    {
        $total = (int) round($importe * 100);
        $porcentaje = $version === 'V3' ? 13 : 0;
        $ivaIncluido = (int) round($total * $porcentaje / (100 + $porcentaje));
        $neto = $total - $ivaIncluido;
        $this->total = $total / 100;
        $this->ivaIncluido = $ivaIncluido / 100;
        $this->neto = $neto / 100;
        $this->iva = round($neto * $porcentaje / 100) / 100;
    }
}
