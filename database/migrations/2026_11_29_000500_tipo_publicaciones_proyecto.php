<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Los avances anteriores siguen siendo públicos; las notas nuevas se identifican sin mover el historial.
        Schema::table('project_updates', function (Blueprint $tabla) {
            $tabla->string('publication_type', 20)->default('client_update');
            $tabla->index(['project_id', 'publication_type', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('project_updates', function (Blueprint $tabla) {
            $tabla->dropIndex(['project_id', 'publication_type', 'id']);
            $tabla->dropColumn('publication_type');
        });
    }
};
