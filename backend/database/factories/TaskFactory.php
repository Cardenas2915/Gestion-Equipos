<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement([
                'Diseñar la pantalla de inicio de sesión',
                'Configurar la base de datos de producción',
                'Corregir error al guardar el formulario',
                'Escribir pruebas del módulo de pagos',
                'Revisar accesibilidad del menú principal',
                'Optimizar consultas del reporte mensual',
                'Documentar los endpoints de la API',
                'Implementar filtros en el listado',
                'Actualizar dependencias del proyecto',
                'Preparar la demo para el cliente',
            ]),
            'description' => fake()->randomElement([
                'Revisar los requisitos con el equipo antes de empezar.',
                'Validar el resultado con el líder técnico al terminar.',
                'Tener en cuenta los comentarios de la última reunión.',
                'Priorizar la versión de escritorio y luego la móvil.',
            ]),
            'status' => fake()->randomElement(TaskStatus::cases()),
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'project_id' => Project::factory(),
            'assigned_to' => null,
            'due_date' => fake()->optional(0.8)->dateTimeBetween('-1 week', '+1 month'),
            // Solo las tareas completadas tienen fecha de completado
            'completed_at' => fn (array $attrs) => $attrs['status'] === TaskStatus::Completada
                ? fake()->dateTimeBetween('-10 days', 'now')
                : null,
        ];
    }

    /** Tarea completada. */
    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::Completada,
            'completed_at' => now(),
        ]);
    }
}