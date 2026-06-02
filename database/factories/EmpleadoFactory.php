<?php

namespace Database\Factories;

use App\Models\Empleado;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Empleado>
 */
class EmpleadoFactory extends Factory
{
    protected $model = Empleado::class;

    public function definition(): array
    {
        return [
            'legajo'   => fake()->unique()->numerify('####'),
            'nombre'   => fake()->firstName(),
            'apellido' => fake()->lastName(),
            'dni'      => fake()->unique()->numerify('########'),
            'activo'   => true,
            // pin se pasa sin hashear — el modelo lo hashea vía Attribute mutator
            'pin'      => '1234',
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => ['activo' => false]);
    }
}
