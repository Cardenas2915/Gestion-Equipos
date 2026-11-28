<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Usuarios (contraseña de todos: "password") ──
        $admin = User::factory()->admin()->create([
            'name' => 'Administrador Demo',
            'email' => 'admin@correo.com',
        ]);

        $eduar = User::factory()->create([
            'name' => 'Usuario Eduar ',
            'email' => 'eduar@correo.com',
        ]);

        $cliente = User::factory()->create([
            'name' => 'Cliente 1',
            'email' => 'cliente@correo.com',
        ]);

        $users = collect([$admin, $eduar, $cliente]);

        // ── 2. Proyectos ──
        $web = Project::factory()->for($admin, 'owner')->create([
            'name' => 'Rediseño del sitio web',
            'description' => 'Renovar el diseño del sitio corporativo y mejorar su velocidad.',
        ]);

        $app = Project::factory()->for($eduar, 'owner')->create([
            'name' => 'App móvil de clientes',
            'description' => 'Aplicación para que los clientes consulten sus pedidos.',
        ]);

        // ── 3. Tareas: 5 por proyecto = 10, asignadas al azar ──
        foreach ([$web, $app] as $project) {
            Task::factory()
                ->count(5)
                ->for($project)
                ->state(fn () => ['assigned_to' => $users->random()->id])
                ->create();
        }

        // ── 4. Comentarios: de 0 a 3 por tarea ──
        Task::all()->each(function (Task $task) use ($users) {
            Comment::factory()
                ->count(rand(0, 3))
                ->for($task)
                ->state(fn () => ['user_id' => $users->random()->id])
                ->create();
        });
    }
}