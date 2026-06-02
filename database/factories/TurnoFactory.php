<?php

namespace Database\Factories;

use App\Models\Turno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Turno>
 */
class TurnoFactory extends Factory
{
    protected $model = Turno::class;

    public function definition(): array
    {
        return [
            'nombre'       => fake()->word() . ' ' . fake()->numerify('T-##'),
            'hora_entrada' => '07:00',
            'hora_salida'  => '15:00',
            'tipo_turno'   => 'diurno',
            'color'        => '#3b82f6',
            'abreviatura'  => fake()->lexify('??'),
        ];
    }

    public function conHorario(string $horaEntrada, string $horaSalida): static
    {
        return $this->state(fn (array $attributes) => [
            'hora_entrada' => $horaEntrada,
            'hora_salida'  => $horaSalida,
        ]);
    }
}
