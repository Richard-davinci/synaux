<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // La tabla nueva representa solo colaboradores activos; la clave compuesta impide duplicarlos.
        Schema::create('proyecto_colaboradores', function (Blueprint $tabla) {
            $tabla->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $tabla->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $tabla->foreignId('asignado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamp('created_at');
            $tabla->primary(['project_id', 'user_id']);
        });

        // Las filas anteriores siguen siendo asignaciones del responsable principal; las nuevas registran también altas y bajas del equipo.
        Schema::table('proyecto_asignaciones', function (Blueprint $tabla) {
            $tabla->string('tipo', 20)->default('ejecucion');
            $tabla->string('accion', 20)->default('asignado');
        });
    }

    public function down(): void
    {
        Schema::table('proyecto_asignaciones', fn(Blueprint $tabla) => $tabla->dropColumn(['tipo', 'accion']));
        Schema::dropIfExists('proyecto_colaboradores');
    }
};
