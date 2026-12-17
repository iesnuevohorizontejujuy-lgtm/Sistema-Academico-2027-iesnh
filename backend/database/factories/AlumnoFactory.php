<?php

namespace Database\Factories;

use App\Models\Alumno;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alumno>
 */
class AlumnoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dni = (string) fake()->unique()->numerify('########');

        return [
            'user_id' => User::factory()->state(['userName' => $dni]),
            'odij_id' => fake()->unique()->numberBetween(10000, 999999),
            'dni' => $dni,
            'cuil' => '20'.$dni.'9',
            'apellido' => strtoupper(fake()->lastName()),
            'nombre' => strtoupper(fake()->firstName()),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->phoneNumber(),
            'estado' => 'activo',
        ];
    }
}
