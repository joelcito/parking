<?php

namespace Database\Seeders;

use App\Models\SiatTipoMoneda;
use Illuminate\Database\Seeder;

class SiatTipoMonedaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatTipoMoneda::withTrashed()->firstOrCreate(
            ['tipo_clasificador' => '125'],
            ['descripcion' => 'CHELÍN SOMALÍ'],
        );
    }
}
