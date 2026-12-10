<?php

namespace Database\Seeders;

use App\Models\SiatTipoPuntoVenta;
use Illuminate\Database\Seeder;

class SiatTipoPuntoVentaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatTipoPuntoVenta::withTrashed()->firstOrCreate(
            ['codigo_clasificador' => '1'],
            ['descripcion' => 'PUNTO VENTA COMISIONISTA'],
        );
    }
}
