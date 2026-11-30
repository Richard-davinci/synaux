<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Las tareas existentes heredan prioridad media y conservan sus asignaciones y fechas de finalización.
        Schema::table('project_tasks', function (Blueprint $tabla) {
            $tabla->string('priority', 10)->default('media');
            $tabla->date('due_date')->nullable();
            $tabla->index(['project_id', 'priority', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::table('project_tasks', function (Blueprint $tabla) {
            $tabla->dropIndex(['project_id', 'priority', 'due_date']);
            $tabla->dropColumn(['priority', 'due_date']);
        });
    }
};
