<?php

namespace Database\Factories;

use App\Models\Docente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Docente>
 */
class DocenteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dni = (string) fake()->unique()->numerify('########');

        return [
            'user_id' => User::factory()->state(['userName' => $dni]),
            'dni' => $dni,
            'cuil' => '20'.$dni.'9',
            'apellido' => fake()->lastName(),
            'nombre' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->phoneNumber(),
            'estado' => 'activo',
        ];
    }
}
