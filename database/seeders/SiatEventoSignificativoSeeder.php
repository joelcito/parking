<?php

namespace Database\Seeders;

use App\Models\SiatEventoSignificativo;
use Illuminate\Database\Seeder;

class SiatEventoSignificativoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatEventoSignificativo::withTrashed()->firstOrCreate(
            ['codigo_clasificador' => '7'],
            ['descripcion' => 'CORTE DE SUMINISTRO DE ENERGIA ELÉCTRICA'],
        );
    }
}
