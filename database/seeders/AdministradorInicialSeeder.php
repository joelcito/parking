<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdministradorInicialSeeder extends Seeder
{
    public function run(): void
    {
        $rol = Rol::firstOrCreate(
            ['nombre' => 'Administrador'],
            ['estado' => true]
        );

        Usuario::firstOrCreate(
            ['email' => 'admin@parqueo.demo'],
            [
                'rol_id' => $rol->id,
                'nombres' => 'Administrador',
                'ap_paterno' => 'Sistema',
                'password' => Hash::make('Admin12345*'),
                'estado' => true,
            ]
        );
    }
}
