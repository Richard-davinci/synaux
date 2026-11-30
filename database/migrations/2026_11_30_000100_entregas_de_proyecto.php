<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Cada fila es una versión independiente; la raíz identifica una secuencia sin alterar entregas previas.
        Schema::create('project_deliveries', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $tabla->foreignId('root_delivery_id')->nullable()->constrained('project_deliveries')->restrictOnDelete();
            $tabla->foreignId('previous_delivery_id')->nullable()->constrained('project_deliveries')->restrictOnDelete();
            $tabla->unsignedInteger('version')->default(1);
            $tabla->string('title', 180);
            $tabla->text('description');
            $tabla->json('links')->nullable();
            $tabla->string('status', 20)->default('draft');
            $tabla->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $tabla->foreignId('presented_by')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamp('presented_at')->nullable();
            $tabla->timestamps();
            $tabla->index(['project_id', 'status', 'id']);
            $tabla->unique(['root_delivery_id', 'version']);
        });

        // Los archivos se guardan en el disco privado; una nueva versión puede referenciar el mismo archivo sin moverlo.
        Schema::create('project_delivery_files', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('delivery_id')->constrained('project_deliveries')->cascadeOnDelete();
            $tabla->string('stored_path');
            $tabla->string('original_name', 180);
            $tabla->string('mime_type', 120);
            $tabla->unsignedBigInteger('size');
            $tabla->timestamp('created_at');
            $tabla->index(['delivery_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_delivery_files');
        Schema::dropIfExists('project_deliveries');
    }
};
