<?php

namespace Database\Factories;

use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramacionTurno>
 */
class ProgramacionTurnoFactory extends Factory
{
    protected $model = ProgramacionTurno::class;

    public function definition(): array
    {
        return [
            'empleado_id'  => Empleado::factory(),
            'turno_id'     => Turno::factory(),
            'objetivo_id'  => null,
            'fecha'        => Carbon::today()->toDateString(),
            'observacion'  => null,
            'estado'       => 'programado',
            'user_id'      => null,
        ];
    }

    public function paraHoy(): static
    {
        return $this->state(fn (array $attributes) => [
            'fecha' => Carbon::today()->toDateString(),
        ]);
    }
}
