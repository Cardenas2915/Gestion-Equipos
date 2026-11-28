<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Tarea afectada. Si se borra físicamente, se borra su historial.
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();

            // Quién hizo el cambio. Nullable para cambios hechos por el sistema
            $table->foreignId('user_id')->nullable()->constrained();

            // Tipo de evento: 'created', 'status_changed'... permite crecer a futuro.
            $table->string('action', 50);

            $table->string('old_status', 20)->nullable(); // null cuando la tarea se crea
            $table->string('new_status', 20);

            // Registro inmutable: solo fecha de creación, sin updated_at.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['task_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};