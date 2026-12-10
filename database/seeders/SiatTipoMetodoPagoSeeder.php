<?php

namespace Database\Seeders;

use App\Models\SiatTipoMetodoPago;
use Illuminate\Database\Seeder;

class SiatTipoMetodoPagoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatTipoMetodoPago::withTrashed()->firstOrCreate(
            ['tipo_clasificador' => '299'],
            ['descripcion' => 'DEBITO AUTOMATICO -  VALE'],
        );
    }
}
