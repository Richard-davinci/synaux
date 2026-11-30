<?php

namespace App\Services\Referencias;

use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ModalidadPrecio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Lee referencias y precios publicados para comparar; nunca escribe valores utilizados por ServiceCatalog.
final class ConsultasReferencias
{
    public function __construct(private PreciosCatalogo $catalogo)
    {
    }

    public function datos(array $filtros): array
    {
        if (!Schema::hasTable('referencias_importaciones')) return ['disponible' => false];
        $versiones = DB::table('referencias_importaciones')->orderByDesc('id')->get(['id', 'fuente_id', 'version_fuente', 'nombre', 'archivo', 'importado_en']);
        $version = (int)($filtros['version'] ?? $versiones->first()?->id ?? 0);
        $consulta = DB::table('referencias_servicios')->where('importacion_id', $version)
            ->when($filtros['buscar'] ?? null, fn($q, $v) => $q->where('nombre', 'like', '%' . $v . '%'))
            ->when($filtros['categoria'] ?? null, fn($q, $v) => $q->where('categoria', $v));
        $segmento = $filtros['segmento'] ?? '';
        if ($segmento) $consulta->whereExists(fn($q) => $q->selectRaw('1')->from('referencias_precios as p')->whereColumn('p.referencia_servicio_id', 'referencias_servicios.id')->where('p.segmento', $segmento));
        $limite = ($filtros['por_pagina'] ?? '10') === 'todos' ? max(1, $consulta->count()) : (int)($filtros['por_pagina'] ?? 10);
        $pagina = $consulta->orderBy('categoria')->orderBy('id')->paginate($limite, ['*'], 'pagina')->withQueryString();
        $pagina->through(fn($r) => [...(array)$r, 'precios' => DB::table('referencias_precios')->where('referencia_servicio_id', $r->id)->when($segmento, fn($q) => $q->where('segmento', $segmento))->get()]);
        $historial = DB::table('referencias_importaciones')->orderByDesc('id')->paginate(5, ['id', 'fuente_id', 'version_fuente', 'nombre', 'archivo', 'importado_en'], 'pagina_historial')->withQueryString();
        $historial->through(fn($i) => [...(array)$i, 'servicios' => DB::table('referencias_servicios')->where('importacion_id', $i->id)->count(),
            'referencias' => DB::table('referencias_precios as p')->join('referencias_servicios as s', 's.id', '=', 'p.referencia_servicio_id')->where('s.importacion_id', $i->id)->count()]);
        return ['disponible' => true, 'versiones' => $versiones, 'version' => $version, 'filtros' => $filtros, 'listado' => $pagina,
            'categorias' => DB::table('referencias_servicios')->where('importacion_id', $version)->distinct()->orderBy('categoria')->pluck('categoria'),
            'historial' => $historial, 'destinos' => $this->destinos()];
    }

    public function destinos(): array
    {
        $servicios = DB::table('services')->where('active', 1)->orderBy('name')->get(['id', 'name', 'description']);
        $especificos = DB::table('service_components as c')->join('services as s', 's.id', '=', 'c.service_id')->where('c.active', 1)->whereNull('c.shared_component_id')
            ->where('c.slug', '!=', 'segmento-tarifario-2026-11')->orderBy('c.name')->get(['c.id', 'c.name', 'c.unit_code', 'c.description', 's.name as service_name']);
        return ['servicios' => $servicios, 'adicionales' => $especificos, 'compartidos' => DB::table('shared_components')->where('active', 1)->orderBy('name')->get(['id', 'name', 'unit_code', 'description'])];
    }

    public function detalle(int $id): array
    {
        $servicio = DB::table('referencias_servicios')->where('id', $id)->firstOrFail();
        $importacion = DB::table('referencias_importaciones')->find($servicio->importacion_id);
        $contenido = json_decode($importacion->contenido_json, true, flags: JSON_THROW_ON_ERROR);
        $precios = DB::table('referencias_precios')->where('referencia_servicio_id', $id)->orderByRaw("CASE segmento WHEN 'particular' THEN 1 WHEN 'pyme' THEN 2 ELSE 3 END")
            ->get()->map(fn($p) => [...(array)$p, 'procedencia' => json_decode($p->procedencia_json, true)]);
        $correspondencias = DB::table('referencias_correspondencias')->where('referencia_servicio_id', $id)->where('active', 1)->get();
        return [...(array)$servicio, 'importacion' => [...(array)$importacion, 'contenido_json' => null, 'fuente' => $contenido['fuente']],
            'precios' => $precios, 'correspondencias' => $correspondencias->map(fn($c) => [...(array)$c, 'comparaciones' => $precios->map(fn($p) => $this->comparar($c, $p))->all()])->all()];
    }

    // Solo las unidades explícitas o declaradas por Administración habilitan una comparación monetaria.

    private function comparar(object $vinculo, array $externo): array
    {
        $tarifa = $this->catalogo->vigente();
        $precio = null;
        $concepto = null;
        $tipo = 'servicio';
        $estado = null;
        if ($vinculo->service_id) {
            $concepto = DB::table('services')->find($vinculo->service_id);
            if ($concepto && $concepto->estimation_mode !== 'automatic') $estado = 'El servicio propio requiere presupuesto personalizado; no se usa un precio anterior.';
            $opcion = $this->catalogo->segmentos()->firstWhere('clave_segmento', $externo['segmento']);
            if ($tarifa && $opcion) $precio = DB::table('service_segment_prices')->where('tariff_version_id', $tarifa->id)->where('service_id', $vinculo->service_id)->where('estimator_option_id', $opcion->id)->first();
        } else {
            $tipo = $vinculo->shared_component_id ? 'compartido' : 'adicional';
            $concepto = DB::table($tipo === 'compartido' ? 'shared_components' : 'service_components')->find($vinculo->shared_component_id ?? $vinculo->service_component_id);
            if ($concepto) {
                $identidad = $tipo === 'compartido' ? (object)['shared_component_id' => $concepto->id] : $concepto;
                $metadatos = ModalidadPrecio::deVersion($tarifa?->id);
                if (ModalidadPrecio::resolver($identidad, $metadatos) === 'cotizacion') $estado = 'El concepto propio está a cotizar.';
                elseif (ModalidadPrecio::configuracion($identidad, $metadatos)['tipo_importe'] === 'porcentaje') $estado = 'El concepto propio es porcentual; no se compara una tasa con un importe.';
                elseif ($tarifa) $precio = DB::table($tipo === 'compartido' ? 'shared_component_prices' : 'component_prices')->where('tariff_version_id', $tarifa->id)
                    ->where($tipo === 'compartido' ? 'shared_component_id' : 'service_component_id', $concepto->id)->first();
            }
        }
        if (!$concepto?->active) $estado = 'El concepto propio está inactivo o no está disponible.';
        if ($concepto && isset($concepto->unit_code) && self::unidad($concepto->unit_code) !== self::unidad($vinculo->unidad_confirmada)) $estado = 'La unidad propia cambió: revisá la correspondencia.';
        $moneda = $tarifa?->currency_code;
        $valor = null;
        $equivalente = false;
        if ($moneda === $externo['moneda_original']) $valor = (float)$externo['importe_original'];
        elseif ($moneda === ($externo['moneda_equivalente'] ?? null) && isset($externo['importe_equivalente'])) {
            $valor = (float)$externo['importe_equivalente'];
            $equivalente = true;
        }
        if (!$precio && !$estado) $estado = 'No hay precio propio por segmento o unidad en la tarifa vigente.';
        if ($valor === null && !$estado) $estado = 'Monedas distintas sin equivalente declarado; no se aplica el CCL actual.';
        $min = $precio?->price_min;
        $max = $precio?->price_max;
        return ['segmento' => $externo['segmento'], 'destino' => $concepto->name ?? 'No disponible', 'tipo' => $tipo, 'descripcion_propia' => $concepto->description ?? null,
            'unidad' => $vinculo->unidad_confirmada, 'moneda' => $moneda, 'precio_externo' => $valor, 'precio_propio_min' => $min, 'precio_propio_max' => $max,
            'diferencia_min' => $estado ? null : round($min - $valor, 2), 'diferencia_max' => $estado ? null : round($max - $valor, 2),
            'porcentaje_min' => !$estado && $valor > 0 ? round(($min - $valor) / $valor * 100, 2) : null, 'porcentaje_max' => !$estado && $valor > 0 ? round(($max - $valor) / $valor * 100, 2) : null,
            'equivalente_declarado' => $equivalente, 'tarifa_id' => $tarifa?->id, 'estado' => $estado ?? 'Comparable con revisión administrativa registrada.'];
    }

    public static function unidad(string $unidad): string
    {
        return match (mb_strtolower(trim($unidad))) {
            'h', 'hora', 'horas' => 'hora',
            'mes', 'meses', 'mensual' => 'mes',
            'unidad', 'unidades' => 'unidad',
            'servicio', 'servicios' => 'servicio',
            default => mb_strtolower(trim($unidad))
        };
    }
}
