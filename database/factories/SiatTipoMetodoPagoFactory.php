<?php

namespace Database\Factories;

use App\Models\SiatTipoMetodoPago;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiatTipoMetodoPago>
 */
class SiatTipoMetodoPagoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo_clasificador' => (string) fake()->unique()->numberBetween(1, 999999),
            'descripcion' => fake()->words(3, true),
        ];
    }
}
