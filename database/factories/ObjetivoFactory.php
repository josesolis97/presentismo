<?php

namespace Database\Factories;

use App\Models\Objetivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Objetivo>
 */
class ObjetivoFactory extends Factory
{
    protected $model = Objetivo::class;

    public function definition(): array
    {
        return [
            'nombre'          => fake()->company(),
            'codigoObjetivo'  => fake()->unique()->numerify('OBJ-###'),
            'empresa'         => fake()->company(),
        ];
    }
}
