<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'body' => fake()->randomElement([
                'Ya empecé con esto, mañana subo avances.',
                '¿Alguien puede revisar mi propuesta?',
                'Encontré un bloqueo, necesito acceso al servidor.',
                'Listo, quedó pendiente solo la revisión.',
                'Buen trabajo, lo apruebo.',
            ]),
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
        ];
    }
}