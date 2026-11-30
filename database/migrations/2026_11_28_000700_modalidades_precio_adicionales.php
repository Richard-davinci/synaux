<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // La modalidad es económica y versionada; no se representa con un precio ficticio ni cambia conceptos anteriores.
        // SQLite admite CHECK al crear la tabla: una modalidad pertenece exclusivamente a una identidad local o central.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement(<<<'SQL'
CREATE TABLE modalidades_precio_adicionales (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tariff_version_id INTEGER NOT NULL REFERENCES tariff_versions(id),
    service_component_id INTEGER NULL REFERENCES service_components(id),
    shared_component_id INTEGER NULL REFERENCES shared_components(id),
    modalidad VARCHAR(20) NOT NULL CHECK (modalidad IN ('tarifario', 'cotizacion')),
    CHECK ((service_component_id IS NOT NULL AND shared_component_id IS NULL)
        OR (service_component_id IS NULL AND shared_component_id IS NOT NULL)),
    UNIQUE (tariff_version_id, service_component_id),
    UNIQUE (tariff_version_id, shared_component_id)
)
SQL
            );
            return;
        }
        Schema::create('modalidades_precio_adicionales', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tariff_version_id')->constrained('tariff_versions');
            $tabla->foreignId('service_component_id')->nullable()->constrained('service_components');
            $tabla->foreignId('shared_component_id')->nullable()->constrained('shared_components');
            $tabla->string('modalidad', 20);
            $tabla->unique(['tariff_version_id', 'service_component_id'], 'modalidad_especifica_version_unique');
            $tabla->unique(['tariff_version_id', 'shared_component_id'], 'modalidad_compartida_version_unique');
        });
    }

    public function down(): void
    {
        // Solo retira los metadatos nuevos; no elimina importes ni snapshots.
        Schema::dropIfExists('modalidades_precio_adicionales');
    }
};
