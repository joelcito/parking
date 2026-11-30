<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@parqueo.demo'],
            ['name' => 'Joel Flores', 'password' => 'demo123'],
        );
    }
}
