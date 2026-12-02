<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('estimator_questions', function (Blueprint $tabla) {
            $tabla->string('category', 100)->nullable();
        });

        // Clasifica por texto y servicio para conservar la actualización en bases existentes sin depender de sus IDs.
        $clasificaciones = [
            ['diseno-y-desarrollo-de-landing-page-optimizada', '¿Cuántas secciones adicionales necesitás, además de las cinco incluidas?', 'Alcance y revisiones'],
            ['diseno-y-desarrollo-de-landing-page-optimizada', '¿Cuántas rondas adicionales de ajustes necesitás además de las dos incluidas?', 'Alcance y revisiones'],
            ['diseno-y-desarrollo-de-landing-page-optimizada', '¿Necesitás el diseño de un logotipo profesional para tu marca?', 'Identidad visual'],
            ['tienda-online-ecommerce-basico', '¿Qué plataforma preferís para tu tienda?', 'Plataforma y catálogo'],
            ['tienda-online-ecommerce-basico', '¿Cuántos productos adicionales a los 30 incluidos necesitás?', 'Plataforma y catálogo'],
            ['tienda-online-ecommerce-basico', '¿Necesitás filtros avanzados de productos?', 'Plataforma y catálogo'],
            ['tienda-online-ecommerce-basico', '¿Necesitás comparación de productos?', 'Plataforma y catálogo'],
            ['tienda-online-ecommerce-basico', '¿Necesitás una lista de favoritos?', 'Plataforma y catálogo'],
            ['tienda-online-ecommerce-basico', '¿Cuántas pasarelas de pago adicionales necesitás?', 'Pagos e integraciones'],
            ['tienda-online-ecommerce-basico', '¿Necesitás integrar un sistema de envíos?', 'Pagos e integraciones'],
            ['tienda-online-ecommerce-basico', '¿Necesitás integrar Google Analytics?', 'Pagos e integraciones'],
            ['tienda-online-ecommerce-basico', '¿Necesitás personalización avanzada del tema?', 'Diseño y marca'],
            ['tienda-online-ecommerce-basico', '¿Necesitás diseño de logotipo profesional?', 'Diseño y marca'],
            ['tienda-online-ecommerce-basico', '¿Cuántas rondas adicionales a las tres incluidas necesitás?', 'Diseño y marca'],
        ];

        foreach ($clasificaciones as [$servicioSlug, $texto, $categoria]) {
            $servicio = DB::table('services')->where('slug', $servicioSlug)->value('id');
            if ($servicio) {
                DB::table('estimator_questions')->where('service_id', $servicio)
                    ->where('question', $texto)->whereNull('category')->update(['category' => $categoria]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('estimator_questions', function (Blueprint $tabla) {
            $tabla->dropColumn('category');
        });
    }
};
