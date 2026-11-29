<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // El nombre visible permanece en el historial incluso si la cuenta se elimina más adelante.
        Schema::table('project_task_assignments', function (Blueprint $tabla) {
            $tabla->string('previous_name')->nullable();
            $tabla->string('assigned_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_task_assignments', fn(Blueprint $tabla) =>
            $tabla->dropColumn(['previous_name', 'assigned_name']));
    }
};
