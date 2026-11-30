<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // La identidad compartida vive fuera del servicio; los registros locales siguen siendo vínculos para reglas existentes.
        Schema::create('shared_components', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('name', 255);
            $tabla->string('slug', 150)->unique();
            $tabla->text('description');
            $tabla->string('unit_code', 32);
            $tabla->string('modo_cobro', 16)->default('heredado');
            $tabla->boolean('active')->default(true);
            $tabla->timestamps();
        });

        // Una fila por concepto y versión impide guardar precios compartidos en los vínculos locales.
        Schema::create('shared_component_prices', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tariff_version_id')->constrained('tariff_versions');
            $tabla->foreignId('shared_component_id')->constrained('shared_components');
            $tabla->decimal('price_min', 15, 2);
            $tabla->decimal('price_max', 15, 2);
            $tabla->unique(['tariff_version_id', 'shared_component_id'], 'shared_component_prices_version_component_unique');
        });

        // Cada servicio conserva su clave local para preguntas, opciones, reglas y snapshots históricos.
        // SQLite agrega la FK nullable sin reconstruir la tabla y renombrar sus índices internos.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE service_components ADD COLUMN shared_component_id INTEGER NULL REFERENCES shared_components(id) ON DELETE RESTRICT');
        } else {
            Schema::table('service_components', function (Blueprint $tabla) {
                $tabla->foreignId('shared_component_id')->nullable()->constrained('shared_components')->restrictOnDelete();
            });
        }
        Schema::table('service_components', fn(Blueprint $tabla) => $tabla->index('shared_component_id', 'service_components_shared_component_idx'));
        // La pareja servicio-identidad compartida evita duplicar vínculos, incluso ante altas simultáneas.
        DB::statement('CREATE UNIQUE INDEX service_components_service_shared_unique ON service_components (service_id, shared_component_id)');
    }

    public function down(): void
    {
        // El rollback solo elimina esta asociación nueva; no borra servicios, reglas ni snapshots anteriores.
        DB::statement(DB::getDriverName() === 'sqlite'
            ? 'DROP INDEX service_components_service_shared_unique'
            : 'DROP INDEX service_components_service_shared_unique ON service_components');
        Schema::table('service_components', fn(Blueprint $tabla) => $tabla->dropIndex('service_components_shared_component_idx'));
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE service_components DROP COLUMN shared_component_id');
        } else {
            Schema::table('service_components', fn(Blueprint $tabla) => $tabla->dropConstrainedForeignId('shared_component_id'));
        }
        Schema::dropIfExists('shared_component_prices');
        Schema::dropIfExists('shared_components');
    }
};
