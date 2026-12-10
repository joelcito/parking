<?php

namespace Database\Seeders;

use App\Models\SiatTipoDocumentoIdentidad;
use Illuminate\Database\Seeder;

class SiatTipoDocumentoIdentidadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatTipoDocumentoIdentidad::withTrashed()->firstOrCreate(
            ['tipo_clasificador' => '1'],
            ['descripcion' => 'CI - CEDULA DE IDENTIDAD'],
        );
    }
}
