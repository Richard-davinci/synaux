<?php

namespace App\Services\Catalog;

// Operación monetaria pura compartida por el cálculo y la referencia pública; no decide activaciones ni tarifas.
final class Porcentaje
{
    public static function importe(mixed $base, mixed $porcentaje): ?float
    {
        if ($base === null || $porcentaje === null || !is_numeric($porcentaje) || $porcentaje < 0 || $porcentaje > 100) return null;
        // Base en centavos, porcentaje en centésimas; un único redondeo final al centavo, sin capitalización.
        return round((int)round((float)$base * 100) * (int)round((float)$porcentaje * 100) / 10000) / 100;
    }
}
