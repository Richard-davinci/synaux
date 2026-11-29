<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // El vínculo excluido conserva la pregunta y sus respuestas históricas sin afectar otros servicios.
        Schema::create('preguntas_desvinculadas_servicio', function (Blueprint $tabla) {
            $tabla->foreignId('service_id')->constrained('services');
            $tabla->foreignId('question_id')->constrained('estimator_questions');
            $tabla->primary(['service_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preguntas_desvinculadas_servicio');
    }
};
