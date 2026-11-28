<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Rediseño del sitio web',
                'App móvil de clientes',
                'Migración a la nube',
                'Portal de empleados',
                'Sistema de facturación',
            ]),
            'description' => fake()->randomElement([
                'Proyecto para modernizar la plataforma y mejorar la experiencia de usuario.',
                'Desarrollo de una nueva herramienta interna para el equipo.',
                'Iniciativa para reducir costos y mejorar el rendimiento.',
            ]),
            'status' => ProjectStatus::Activo,
            'owner_id' => User::factory(),
        ];
    }

    /** Proyecto archivado. */
    public function archived(): static
    {
        return $this->state(fn () => ['status' => ProjectStatus::Archivado]);
    }
}