<?php

namespace Database\Factories;

use App\Models\Empleado;
use App\Models\Fichada;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fichada>
 */
class FichadaFactory extends Factory
{
    protected $model = Fichada::class;

    public function definition(): array
    {
        return [
            'empleado_id'      => Empleado::factory(),
            'fecha'            => Carbon::today()->toDateString(),
            'hora_entrada'     => null,
            'hora_salida'      => null,
            'estado'           => 'normal',
            'minutos_tardanza' => 0,
            'justificado'      => false,
            'observacion'      => null,
            'estado_registro'  => 'activo',
        ];
    }

    public function conEntrada(string $horaEntrada = '07:05'): static
    {
        return $this->state(fn (array $attributes) => [
            'hora_entrada' => $horaEntrada,
        ]);
    }

    public function conEntradaYSalida(string $horaEntrada = '07:05', string $horaSalida = '15:10'): static
    {
        return $this->state(fn (array $attributes) => [
            'hora_entrada' => $horaEntrada,
            'hora_salida'  => $horaSalida,
        ]);
    }
}
