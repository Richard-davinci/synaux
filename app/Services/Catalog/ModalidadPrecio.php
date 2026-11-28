<?php

namespace App\Services\Catalog;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Resuelve metadatos económicos de una versión. El cálculo de cantidades e importes sigue en ServiceCatalog.
final class ModalidadPrecio
{
    public const TARIFARIO = 'tarifario';
    public const COTIZACION = 'cotizacion';

    public static function deVersion(?int $version): Collection
    {
        return $version && Schema::hasTable('modalidades_precio_adicionales')
            ? DB::table('modalidades_precio_adicionales')->where('tariff_version_id', $version)->get() : collect();
    }

    public static function resolver(object $concepto, Collection $modalidades): string
    {
        $compartido = $concepto->shared_component_id ?? null;
        $fila = $compartido ? $modalidades->firstWhere('shared_component_id', $compartido)
            : $modalidades->firstWhere('service_component_id', $concepto->id);
        return $fila->modalidad ?? self::TARIFARIO;
    }

    // Tipo de importe y porcentaje viven junto a la modalidad versionada, conservando el fallback del esquema anterior.
    public static function configuracion(object $concepto, Collection $modalidades): array
    {
        $fila = ($concepto->shared_component_id ?? null) ? $modalidades->firstWhere('shared_component_id', $concepto->shared_component_id)
            : $modalidades->firstWhere('service_component_id', $concepto->id);
        return ['tipo_importe' => $fila->tipo_importe ?? 'importe', 'porcentaje' => isset($fila->porcentaje) && is_numeric($fila->porcentaje) && $fila->porcentaje >= 0 && $fila->porcentaje <= 100 ? (float)$fila->porcentaje : null];
    }

    // Distingue una revisión intencional de un precio faltante sin reinterpretar snapshots anteriores.
    public static function motivo(array $item): ?string
    {
        if (array_key_exists('motivo_revision', $item)) return $item['motivo_revision'];
        return ($item['modalidad_precio'] ?? self::TARIFARIO) === self::COTIZACION ? 'a_cotizar'
            : (($item['min'] ?? null) === null ? 'precio_faltante' : null);
    }
}
