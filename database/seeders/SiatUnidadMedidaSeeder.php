<?php

namespace Database\Seeders;

use App\Models\SiatUnidadMedida;
use Illuminate\Database\Seeder;

class SiatUnidadMedidaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatUnidadMedida::withTrashed()->firstOrCreate(
            ['codigo_clasificador' => '38'],
            ['descripcion' => 'MILLARES'],
        );
    }
}
