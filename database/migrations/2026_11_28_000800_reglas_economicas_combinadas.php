<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Las reglas simples conservan su opción obligatoria. Los grupos nuevos tienen contexto local explícito.
        Schema::create('reglas_combinadas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('service_id')->constrained('services');
            $tabla->foreignId('service_component_id')->constrained('service_components');
            $tabla->string('nombre', 255);
            $tabla->string('combinador', 3);
            $tabla->decimal('quantity', 12, 4);
            $tabla->boolean('active')->default(true);
            $tabla->string('huella', 64);
            $tabla->unique(['service_id', 'huella']);
            $tabla->timestamps();
        });
        Schema::create('condiciones_regla', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('regla_combinada_id')->constrained('reglas_combinadas');
            $tabla->foreignId('question_id')->constrained('estimator_questions');
            $tabla->foreignId('option_id')->constrained('estimator_options');
            $tabla->string('operador', 20);
            $tabla->unique(['regla_combinada_id', 'question_id', 'option_id', 'operador'], 'condicion_regla_unica');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('condiciones_regla');
        Schema::dropIfExists('reglas_combinadas');
    }
};
