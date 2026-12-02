<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Administrador',
            'Supervisor',
            'Recepcionista',
            'Cajero',
        ];

        foreach ($roles as $nombre) {
            Rol::withTrashed()->updateOrCreate(
                ['nombre' => $nombre],
                [
                    'estado' => true,
                    'deleted_at' => null,
                ]
            );
        }
    }
}
