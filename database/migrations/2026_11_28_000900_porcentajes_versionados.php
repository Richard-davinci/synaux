<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Se amplía la única fila económica por concepto y versión; no se reconstruyen tablas de precios.
        Schema::table('modalidades_precio_adicionales', function (Blueprint $tabla) {
            $tabla->string('tipo_importe', 20)->default('importe');
            $tabla->decimal('porcentaje', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('modalidades_precio_adicionales', fn(Blueprint $tabla) => $tabla->dropColumn(['tipo_importe', 'porcentaje']));
    }
};
