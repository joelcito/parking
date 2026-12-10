<?php

namespace Database\Factories;

use App\Models\SiatTipoDocumentoSector;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiatTipoDocumentoSector>
 */
class SiatTipoDocumentoSectorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo_clasificador' => (string) fake()->unique()->numberBetween(1, 999999),
            'descripcion' => fake()->words(3, true),
        ];
    }
}
