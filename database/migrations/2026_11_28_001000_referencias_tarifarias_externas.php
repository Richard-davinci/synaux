<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // El historial externo no apunta a tariff_versions: ninguna importación publica precios comerciales.
        Schema::create('referencias_importaciones', function (Blueprint $t) {
            $t->id();
            $t->string('fuente_id', 100);
            $t->string('version_fuente', 100);
            $t->string('nombre');
            $t->string('huella', 64)->unique();
            $t->string('archivo');
            $t->text('contenido_json');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('importado_en');
            $t->unique(['fuente_id', 'version_fuente'], 'referencias_fuente_version_unica');
        });
        Schema::create('referencias_servicios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('importacion_id')->constrained('referencias_importaciones');
            $t->string('clave', 100);
            $t->string('categoria');
            $t->string('nombre');
            $t->text('descripcion_original');
            $t->string('unidad_cobro', 32);
            $t->date('fecha_vigencia')->nullable();
            $t->text('observaciones')->nullable();
            $t->unique(['importacion_id', 'clave']);
        });
        Schema::create('referencias_precios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('referencia_servicio_id')->constrained('referencias_servicios');
            $t->string('clave', 150);
            $t->string('segmento', 20);
            $t->string('moneda_original', 3);
            $t->decimal('importe_original', 18, 2);
            $t->string('texto_importe_original')->nullable();
            $t->string('moneda_equivalente', 3)->nullable();
            $t->decimal('importe_equivalente', 18, 2)->nullable();
            $t->decimal('tipo_cambio', 18, 4)->nullable();
            $t->boolean('tipo_cambio_asumido')->default(false);
            $t->string('procedencia_tipo', 30);
            $t->text('procedencia_json');
            $t->timestamp('fecha_importacion');
            $t->date('fecha_vigencia')->nullable();
            $t->text('observaciones')->nullable();
            $t->unique(['referencia_servicio_id', 'segmento']);
        });
        // La correspondencia guarda una revisión explícita y FK reales, sin depender de coincidencias de nombres.
        Schema::create('referencias_correspondencias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('referencia_servicio_id')->constrained('referencias_servicios');
            // Eliminar un destino propio no elimina referencias externas ni bloquea las bajas existentes.
            $t->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $t->foreignId('service_component_id')->nullable()->constrained('service_components')->nullOnDelete();
            $t->foreignId('shared_component_id')->nullable()->constrained('shared_components')->nullOnDelete();
            $t->string('destino_clave', 64);
            $t->string('unidad_confirmada', 32);
            $t->text('justificacion');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['referencia_servicio_id', 'destino_clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referencias_correspondencias');
        Schema::dropIfExists('referencias_precios');
        Schema::dropIfExists('referencias_servicios');
        Schema::dropIfExists('referencias_importaciones');
    }
};
