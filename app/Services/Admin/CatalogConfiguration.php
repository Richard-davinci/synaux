<?php

namespace App\Services\Admin;

use App\Services\Catalog\ModalidadPrecio;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Tariffs\CotizacionCcl;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogConfiguration
{
    public function __construct(private ServiceCatalog $catalog, private PreciosCatalogo $precios, private CotizacionCcl $cotizacion)
    {
    }

    // Consulta la configuración del catálogo y sus relaciones para las pantallas administrativas.
    public function data(): array
    {
        $vigente = $this->precios->vigente();
        $modalidades = ModalidadPrecio::deVersion($vigente?->id);
        $hayCompartidos = Schema::hasTable('shared_components') && Schema::hasTable('shared_component_prices')
            && Schema::hasColumn('service_components', 'shared_component_id');
        $preciosBaseServicio = $vigente ? DB::table('service_prices')->where('tariff_version_id', $vigente->id)->get()->keyBy('service_id') : collect();
        $preciosSegmentoServicio = $vigente ? DB::table('service_segment_prices')->where('tariff_version_id', $vigente->id)->get()->groupBy('service_id') : collect();

        return [
            'featuredServiceIds' => array_column($this->catalog->featuredServices(), 'database_id'),
            'featuredServiceLimit' => ServiceCatalog::FEATURED_LIMIT,
            'categories' => DB::table('service_categories')->get(),
            // La fecha incluye la zona horaria para verse igual desde distintos navegadores.
            'services' => DB::table('services')->get()->map(fn($s) => [
                ...((array)$s),
                'deliverables' => json_decode($s->deliverables ?? '[]', true),
                'excluded_items' => json_decode($s->excluded_items ?? '[]', true),
                'precio_base_vigente' => $preciosBaseServicio->get($s->id),
                'precios_segmento_vigentes' => $preciosSegmentoServicio->get($s->id, collect())->values(),
                'proyectos_pendientes' => Schema::hasTable('projects') && Schema::hasTable('budget_versions') && Schema::hasTable('budgets')
                    ? DB::table('projects as p')->join('budget_versions as v', 'v.id', '=', 'p.accepted_budget_version_id')
                        ->join('budgets as b', 'b.id', '=', 'v.budget_id')->where('b.direct_service_id', $s->id)
                        ->whereNotIn('p.status', ['completed', 'cancelled'])->count()
                    : 0,
                'updated_at' => $s->updated_at ? Carbon::parse($s->updated_at, 'UTC')->toISOString() : null,
            ]),
            // Los registros locales actúan como vínculos y conservan los IDs que usan las reglas existentes.
            'components' => $hayCompartidos ? DB::table('service_components as c')->leftJoin('shared_components as s', 's.id', '=', 'c.shared_component_id')
                ->select('c.*', 's.name as shared_name', 's.description as shared_description', 's.unit_code as shared_unit_code',
                    's.modo_cobro as shared_modo_cobro', 's.active as shared_active')
                ->get()->map(fn($c) => [...((array)$c), 'component_kind' => $c->shared_component_id ? 'shared' : 'specific',
                    'combined_dependency_count' => Schema::hasTable('reglas_combinadas') ? DB::table('reglas_combinadas')->where('service_component_id', $c->id)->where('active', 1)->count() : 0,
                    'alternative_dependency_count' => DB::table('option_components')->where('service_component_id', $c->id)->count(),
                    ...ModalidadPrecio::configuracion($c, $modalidades),
                    'modalidad_precio' => ModalidadPrecio::resolver($c, $modalidades),
                    'name' => $c->shared_name ?? $c->name, 'description' => $c->shared_description ?? $c->description,
                    'unit_code' => $c->shared_unit_code ?? $c->unit_code, 'modo_cobro' => $c->shared_modo_cobro ?? $c->modo_cobro,
                    'active' => $c->shared_component_id ? (bool)$c->active && (bool)$c->shared_active : (bool)$c->active])
                : DB::table('service_components')->get()->map(fn($c) => [...((array)$c), 'component_kind' => 'specific']),
            'sharedComponents' => $hayCompartidos ? DB::table('shared_components as s')->leftJoin('shared_component_prices as p', function ($join) use ($vigente) {
                $join->on('p.shared_component_id', '=', 's.id')->where('p.tariff_version_id', '=', $vigente?->id ?? 0);
            })->select('s.*', 'p.price_min', 'p.price_max')->orderBy('s.name')->get()->map(fn($c) => [
                ...((array)$c), ...ModalidadPrecio::configuracion((object)['shared_component_id' => $c->id], $modalidades), 'modalidad_precio' => $modalidades->firstWhere('shared_component_id', $c->id)->modalidad ?? ModalidadPrecio::TARIFARIO,
                'linked_services' => DB::table('service_components as c')->join('services as v', 'v.id', '=', 'c.service_id')
                    ->where('c.shared_component_id', $c->id)->where('c.active', 1)
                    ->orderBy('v.name')->get(['c.id as service_component_id', 'c.service_id', 'v.name as service_name']),
                'combined_dependencies' => Schema::hasTable('reglas_combinadas') ? DB::table('reglas_combinadas as r')->join('service_components as c', 'c.id', '=', 'r.service_component_id')->join('services as v', 'v.id', '=', 'c.service_id')->where('c.shared_component_id', $c->id)->where('r.active', 1)->get(['r.id', 'r.nombre', 'c.service_id', 'v.name as service_name']) : collect(),
                'dependency_count' => (Schema::hasTable('reglas_combinadas') ? DB::table('reglas_combinadas as r')->join('service_components as c', 'c.id', '=', 'r.service_component_id')->where('c.shared_component_id', $c->id)->where('r.active', 1)->count() : 0) + DB::table('estimation_rules as r')->join('service_components as c', 'c.id', '=', 'r.service_component_id')
                        ->where('c.shared_component_id', $c->id)->where('r.active', 1)->count()
                    + DB::table('estimator_questions as q')->join('service_components as c', 'c.id', '=', 'q.quantity_component_id')
                        ->where('c.shared_component_id', $c->id)->where('q.active', 1)->count()
                    + DB::table('option_components as o')->join('service_components as c', 'c.id', '=', 'o.service_component_id')
                        ->where('c.shared_component_id', $c->id)->count(),
                // Detalla los usos locales para poder corregir dependencias sin modificar otros servicios.
                'dependencies' => DB::table('estimation_rules as r')
                    ->join('service_components as c', 'c.id', '=', 'r.service_component_id')
                    ->join('services as v', 'v.id', '=', 'c.service_id')
                    ->join('estimator_options as o', 'o.id', '=', 'r.estimator_option_id')
                    ->join('estimator_questions as q', 'q.id', '=', 'o.question_id')
                    ->where('c.shared_component_id', $c->id)->where('r.active', 1)
                    ->get(['c.service_id', 'v.name as service_name', 'q.question', 'o.label', 'r.quantity']),
                'quantity_dependencies' => DB::table('estimator_questions as q')
                    ->join('service_components as c', 'c.id', '=', 'q.quantity_component_id')
                    ->join('services as v', 'v.id', '=', 'c.service_id')
                    ->where('c.shared_component_id', $c->id)->where('q.active', 1)
                    ->get(['c.service_id', 'v.name as service_name', 'q.question']),
                // Expone también las asociaciones heredadas que ya bloquea la desvinculación en el servidor.
                'alternative_dependencies' => DB::table('option_components as x')
                    ->join('service_components as c', 'c.id', '=', 'x.service_component_id')
                    ->join('services as v', 'v.id', '=', 'c.service_id')
                    ->join('estimator_options as o', 'o.id', '=', 'x.estimator_option_id')
                    ->join('estimator_questions as q', 'q.id', '=', 'o.question_id')
                    ->where('c.shared_component_id', $c->id)->get(['c.service_id', 'v.name as service_name', 'q.question', 'o.label']),
            ]) : collect(),
            'sharedComponentsReady' => $hayCompartidos,
            // Los grupos se leen solo cuando el esquema nuevo está disponible; las reglas simples siguen intactas.
            'combinedRulesReady' => Schema::hasTable('reglas_combinadas'),
            'combinedRules' => Schema::hasTable('reglas_combinadas') ? DB::table('reglas_combinadas')->orderBy('id')->get()
                ->map(fn($r) => [...(array)$r, 'condiciones' => DB::table('condiciones_regla')->where('regla_combinada_id', $r->id)->orderBy('id')->get()]) : collect(),
            'percentagesReady' => Schema::hasColumn('modalidades_precio_adicionales', 'tipo_importe'),
            'priceModesReady' => Schema::hasTable('modalidades_precio_adicionales'),
            'questions' => DB::table('estimator_questions')->orderBy('sort_order')->get()->map(fn($q) => [...((array)$q), 'options' => DB::table('estimator_options')->where('question_id', $q->id)->orderBy('sort_order')->get()]),
            'questionExclusions' => Schema::hasTable('preguntas_desvinculadas_servicio')
                ? DB::table('preguntas_desvinculadas_servicio')->get() : collect(),
            // Tarifarios y servicios reutilizan las opciones de la pregunta global de tipo de cliente.
            'clientSegments' => $this->precios->segmentos(),
            'currentCcl' => $this->cotizacion->vigente($vigente),
            'rules' => DB::table('estimation_rules as r')->join('estimator_options as o', 'o.id', '=', 'r.estimator_option_id')
                ->join('service_components as c', 'c.id', '=', 'r.service_component_id')
                ->when($hayCompartidos, fn($query) => $query->leftJoin('shared_components as s', 's.id', '=', 'c.shared_component_id')
                    ->addSelect(DB::raw('COALESCE(s.name, c.name) as name'), 'c.shared_component_id'),
                    fn($query) => $query->addSelect('c.name as name'))
                ->addSelect('r.*', 'o.label')->get(),
            // La ficha recibe los precios publicados para editar; las versiones anteriores quedan en el servidor.
            'currentTariff' => $vigente ? [
                ...((array)$vigente),
                'services' => DB::table('service_prices')->where('tariff_version_id', $vigente->id)->get(),
                'components' => DB::table('component_prices')->where('tariff_version_id', $vigente->id)->get(),
                'sharedComponents' => Schema::hasTable('shared_component_prices')
                    ? DB::table('shared_component_prices')->where('tariff_version_id', $vigente->id)->get() : collect(),
                'segments' => DB::table('service_segment_prices')->where('tariff_version_id', $vigente->id)->get(),
            ] : null,
        ];
    }
}
