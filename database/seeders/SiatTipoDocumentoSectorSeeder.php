<?php

namespace Database\Seeders;

use App\Models\SiatTipoDocumentoSector;
use Illuminate\Database\Seeder;

class SiatTipoDocumentoSectorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatTipoDocumentoSector::withTrashed()->firstOrCreate(
            ['codigo_clasificador' => '55'],
            ['descripcion' => 'FACTURA COMERCIALIZACIÓN DE COMBUSTIBLE'],
        );
    }
}
