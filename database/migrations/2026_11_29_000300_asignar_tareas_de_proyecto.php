<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // La asignación actual es opcional: las tareas anteriores permanecen sin responsable.
        Schema::table('project_tasks', function (Blueprint $tabla) {
            $tabla->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $tabla->softDeletes();
            $tabla->index(['project_id', 'assigned_to', 'completed']);
        });

        // Cada cambio conserva el responsable anterior y el nuevo, incluso cuando se desvincula del proyecto.
        Schema::create('project_task_assignments', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $tabla->foreignId('task_id')->constrained('project_tasks')->cascadeOnDelete();
            $tabla->foreignId('previous_user_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamp('created_at');
            $tabla->index(['task_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_assignments');
        Schema::table('project_tasks', function (Blueprint $tabla) {
            $tabla->dropIndex(['project_id', 'assigned_to', 'completed']);
            $tabla->dropConstrainedForeignId('assigned_to');
            $tabla->dropSoftDeletes();
        });
    }
};
