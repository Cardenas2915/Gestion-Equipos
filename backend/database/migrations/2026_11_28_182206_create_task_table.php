<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');

            $table->enum('status', ['pendiente', 'en_progreso', 'en_revision', 'completada'])
                  ->default('pendiente');
            $table->enum('priority', ['baja', 'media', 'alta', 'critica'])
                  ->default('media');

            // Si se borra el proyecto, se borran sus tareas.
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();

            // Si se borra el usuario, la tarea queda sin asignar.
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Índices para los filtros más frecuentes
            $table->index(['project_id', 'status']);
            $table->index('assigned_to');
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};