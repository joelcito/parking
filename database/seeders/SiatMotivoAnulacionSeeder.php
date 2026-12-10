<?php

namespace Database\Seeders;

use App\Models\SiatMotivoAnulacion;
use Illuminate\Database\Seeder;

class SiatMotivoAnulacionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiatMotivoAnulacion::withTrashed()->firstOrCreate(
            ['tipo_clasificador' => '1'],
            ['descripcion' => 'FACTURA MAL EMITIDA'],
        );
    }
}
