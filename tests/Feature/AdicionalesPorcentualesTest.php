<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Estimates\EstimateStore;
use App\Services\Estimates\RevisionPrevisualizacion;
use App\Services\Solicitudes\RecorridoSolicitud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Los importes del ejemplo son fixtures aisladas: nunca se publican en el catálogo comercial de trabajo.
class AdicionalesPorcentualesTest extends TestCase
{
    use RefreshDatabase;

    private int $service;
    private int $extra;
    private int $tariff;
    private int $question;
    private int $segmentQuestion;
    private int $segment;
    private int $percent;
    private int $fixed;
    private array $options = [];

    public function test_percentage_uses_base_and_never_fixed_extra(): void
    {
        $result = $this->calculate(true);
        $item = collect($result['items'])->firstWhere('component_id', $this->percent);
        $this->assertEquals(1080, $result['min']);
        $this->assertEquals(160, $item['subtotal_min']);
        $this->assertEquals(800, $item['base_porcentual']['min']);
        $this->assertEquals(20, $item['porcentaje']);
        $this->assertDatabaseMissing('component_prices', ['service_component_id' => $this->percent]);
    }

    private function calculate(bool $fixed = false): array
    {
        return app(ServiceCatalog::class)->calculate('qa-percent', $this->answers($fixed));
    }

    private function answers(bool $fixed = false): array
    {
        return [$this->segmentQuestion => $this->segment, $this->question => $fixed ? array_values($this->options) : [$this->options['porcentual']]];
    }

    public function test_percentage_follows_all_three_segments(): void
    {
        foreach (DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->get() as $o) {
            $amount = ['particular' => 400, 'pyme' => 800, 'empresa' => 1200][$o->clave_segmento];
            $result = app(ServiceCatalog::class)->calculate('qa-percent', array_replace($this->answers(), [$this->segmentQuestion => $o->id]));
            $this->assertEquals($amount * 1.2, $result['min']);
        }
    }

    public function test_range_base_is_computed_per_extreme(): void
    {
        DB::table('service_segment_prices')->where('estimator_option_id', $this->segment)->update(['price_max' => 1000]);
        $result = $this->calculate();
        $this->assertEquals(960, $result['min']);
        $this->assertEquals(1200, $result['max']);
        $this->assertEquals(160, $result['items'][0]['subtotal_min']);
        $this->assertEquals(200, $result['items'][0]['subtotal_max']);
    }

    public function test_zero_is_valid_and_absent_percentage_requires_review(): void
    {
        $this->configure($this->percent, 0);
        $free = $this->calculate();
        $this->assertEquals(800, $free['min']);
        $this->assertEquals(0, $free['items'][0]['subtotal_min']);
        $this->configure($this->percent, null);
        $pending = $this->calculate();
        $this->assertNull($pending['min']);
        $this->assertEquals(800, $pending['subtotal_min']);
        $this->assertSame('porcentaje_faltante', $pending['items'][0]['motivo_revision']);
    }

    public function test_missing_base_preserves_fixed_subtotal_without_free_percentage(): void
    {
        DB::table('service_segment_prices')->where('estimator_option_id', $this->segment)->delete();
        $result = $this->calculate(true);
        $item = collect($result['items'])->firstWhere('component_id', $this->percent);
        $this->assertNull($result['min']);
        $this->assertEquals(120, $result['subtotal_min']);
        $this->assertNull($item['subtotal_min']);
        $this->assertSame('base_porcentual_faltante', $item['motivo_revision']);
    }

    public function test_multiple_percentages_do_not_capitalize(): void
    {
        $this->configure($this->fixed, 10);
        $result = $this->calculate(true);
        $this->assertEquals(1040, $result['min']);
        $this->assertEquals([160, 80], array_column($result['items'], 'subtotal_min'));
    }

    public function test_repeated_activations_and_numeric_quantity_do_not_multiply_percentage(): void
    {
        DB::table('estimation_rules')->insert(['service_component_id' => $this->percent, 'estimator_option_id' => $this->options['fijo'], 'quantity' => 5]);
        $q = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service, 'question' => 'Cantidad', 'input_type' => 'number', 'required' => false, 'sort_order' => 20, 'quantity_component_id' => $this->percent]);
        $result = app(ServiceCatalog::class)->calculate('qa-percent', $this->answers(true) + [$q => 3]);
        $item = collect($result['items'])->firstWhere('component_id', $this->percent);
        $this->assertEquals(1, $item['quantity']);
        $this->assertEquals(1080, $result['min']);
    }

    public function test_quote_mode_preserves_its_quantities(): void
    {
        $this->configure($this->percent, 20, false, 'cotizacion');
        DB::table('estimation_rules')->where('service_component_id', $this->percent)->update(['quantity' => 3]);
        $item = $this->calculate()['items'][0];
        $this->assertEquals(3, $item['quantity']);
        $this->assertNull($item['subtotal_min']);
        $this->assertSame('a_cotizar', $item['motivo_revision']);
    }

    public function test_shared_percentage_has_one_source_for_multiple_services(): void
    {
        $id = DB::table('shared_components')->insertGetId(['name' => 'Prioridad', 'slug' => 'prioridad', 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'cantidad']);
        foreach ([$this->service, $this->extra] as $service) {
            $this->post("/admin/servicios/$service/adicionales-compartidos/$id")->assertSessionHasNoErrors();
            DB::table('service_components')->where('service_id', $service)->where('shared_component_id', $id)->update(['is_default' => true, 'default_quantity' => 8]);
        }
        $this->configure($id, 20, true);
        $catalog = app(ServiceCatalog::class);
        $extra = $catalog->calculate('qa-percent-extra', [$this->segmentQuestion => $this->segment]);
        $this->assertEquals(960, $extra['min']);
        $this->assertEquals(1, $extra['items'][0]['quantity']);
        $this->assertEquals(20, $extra['items'][0]['porcentaje']);
        $version = app(PreciosCatalogo::class)->vigente()->id;
        $this->assertSame(1, DB::table('modalidades_precio_adicionales')->where('tariff_version_id', $version)->where('shared_component_id', $id)->count());
        $this->assertDatabaseCount('shared_component_prices', 0);
    }

    public function test_reference_and_coverage_for_default_percentage(): void
    {
        DB::table('service_components')->where('id', $this->percent)->update(['is_default' => true, 'default_quantity' => 5]);
        DB::table('service_components')->where('id', $this->fixed)->update(['is_default' => true]);
        $reference = app(ServiceCatalog::class)->references()['qa-percent'];
        $this->assertEquals(1080, collect($reference['segments'])->firstWhere('key', 'pyme')['min']);
        $this->assertTrue(app(PreciosCatalogo::class)->tieneCobertura($this->service));
        $this->configure($this->percent, null);
        $this->assertFalse(app(PreciosCatalogo::class)->tieneCobertura($this->service));
    }

    public function test_percentage_change_versions_and_preserves_snapshot_and_revision(): void
    {
        $first = $this->calculate();
        $store = app(EstimateStore::class);
        $user = User::factory()->create();
        $id = $store->save($user->id, $first);
        $before = $store->find($user->id, $id);
        $this->configure($this->percent, 25);
        $second = $this->calculate();
        $this->assertNotSame($first['tariff_id'], $second['tariff_id']);
        $this->assertEquals(1000, $second['min']);
        $this->assertSame($before, $store->find($user->id, $id));
        $this->assertNotSame(RevisionPrevisualizacion::generar($first), RevisionPrevisualizacion::generar($second));
        $this->assertDatabaseHas('modalidades_precio_adicionales', ['tariff_version_id' => $first['tariff_id'], 'service_component_id' => $this->percent, 'porcentaje' => 20]);
    }

    public function test_simulator_preview_and_definitive_results_agree(): void
    {
        $this->postJson("/admin/servicios/{$this->service}/simular", ['answers' => $this->answers(true)])->assertOk()->assertJsonPath('total_estimado.minimo', 1080);
        $this->actingAs(User::factory()->create())->postJson('/estimador/previsualizar', ['service' => 'qa-percent', 'answers' => $this->answers(true)])
            ->assertOk()->assertJsonPath('total_estimado.minimo', 1080)->assertJsonFragment(['porcentaje' => 20]);
        $this->assertEquals(1080, $this->calculate(true)['min']);
    }

    public function test_invalid_percentages_are_rejected_in_administration(): void
    {
        $payload = ['id' => $this->percent, 'service_id' => $this->service, 'catalog_service_id' => $this->service, 'name' => 'Porcentual', 'slug' => 'porcentual', 'description' => 'QA', 'unit_code' => 'unidad',
            'modo_cobro' => 'unico', 'is_default' => false, 'default_quantity' => 1, 'active' => true, 'tipo_importe' => 'porcentaje', 'modalidad_precio' => 'tarifario'];
        foreach ([-1, 101, 20.001, 'inválido'] as $rate) $this->post('/admin/guardar/componentes', [...$payload, 'porcentaje' => $rate])->assertSessionHasErrors('porcentaje');
        $this->post('/admin/guardar/componentes', [...$payload, 'porcentaje' => 100])->assertSessionHasNoErrors();
        $this->assertEquals(1600, $this->calculate()['min']);
    }

    public function test_percentage_rounds_once_to_cents(): void
    {
        DB::table('service_segment_prices')->where('estimator_option_id', $this->segment)->update(['price_min' => 800.01, 'price_max' => 800.01]);
        $this->configure($this->percent, 12.34);
        $result = $this->calculate();
        $this->assertEquals(98.72, $result['items'][0]['min']);
        $this->assertEquals(898.73, $result['min']);
    }

    public function test_additional_service_keeps_percentage_base_and_client_type(): void
    {
        $id = DB::table('service_components')->insertGetId(['service_id' => $this->extra, 'name' => 'Prioridad extra', 'slug' => 'prioridad-extra', 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'unico', 'is_default' => true]);
        $this->configure($id, 20);
        $main = $this->calculate();
        $extras = app(RecorridoSolicitud::class)->calculateAdditionalServices($this->service, [['service_id' => $this->extra, 'quantity' => 2, 'answers' => []]], $main['answers'], 'USD');
        $this->assertEquals(960, $extras[0]['pricing_reference']['min']);
        $this->assertEquals(20, $extras[0]['pricing_breakdown']['items'][0]['porcentaje']);
        $this->assertEquals(800, $extras[0]['pricing_breakdown']['items'][0]['base_porcentual']['min']);
    }

    public function test_service_price_publication_copies_percentage_metadata(): void
    {
        $catalog = app(PreciosCatalogo::class);
        $segments = $catalog->segmentos()->map(fn($o) => ['id' => $o->id, 'min' => 900, 'max' => 900])->all();
        DB::transaction(fn() => $catalog->guardarServicio($this->service, ['segmentos' => $segments, 'conceptos' => [['id' => $this->fixed, 'min' => 120, 'max' => 120]]]));
        $this->assertEquals(1080, $this->calculate()['min']);
        $this->assertEquals(20, $this->calculate()['items'][0]['porcentaje']);
    }

    public function test_combined_and_simple_activations_do_not_repeat_percentage(): void
    {
        $this->post("/admin/servicios/{$this->service}/reglas-combinadas", ['nombre' => 'Prioridad combinada', 'service_component_id' => $this->percent,
            'quantity' => 9, 'combinador' => 'and', 'active' => true, 'condiciones' => array_map(fn($id) => ['question_id' => $this->question, 'option_id' => $id, 'operador' => 'contains'], array_values($this->options))])->assertSessionHasNoErrors();
        $result = $this->calculate(true);
        $item = collect($result['items'])->firstWhere('component_id', $this->percent);
        $this->assertEquals(1080, $result['min']);
        $this->assertEquals(1, $item['quantity']);
        $this->assertCount(1, $item['reglas_activadas']);
        $this->assertEquals(960, $this->calculate()['min']);
    }

    public function test_fixed_percentage_and_quote_concepts_preserve_partial_sum(): void
    {
        $id = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => 'A valorar', 'slug' => 'cotizar', 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'cantidad', 'is_default' => true, 'default_quantity' => 3]);
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($id, false, 'cotizacion'));
        $result = $this->calculate(true);
        $this->assertNull($result['min']);
        $this->assertEquals(1080, $result['subtotal_min']);
        $this->assertEquals(3, collect($result['items'])->firstWhere('component_id', $id)['quantity']);
    }

    public function test_shared_configuration_rejects_invalid_rate_and_clients(): void
    {
        $payload = ['name' => 'Porcentual compartido', 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'unico', 'active' => true, 'modalidad_precio' => 'tarifario', 'tipo_importe' => 'porcentaje', 'porcentaje' => 101];
        $this->post('/admin/adicionales-compartidos', $payload)->assertSessionHasErrors('porcentaje');
        $this->actingAs(User::factory()->create())->post('/admin/adicionales-compartidos', [...$payload, 'porcentaje' => 20])->assertForbidden();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = DB::table('service_categories')->insertGetId(['name' => 'QA porcentajes', 'slug' => 'qa-percent', 'description' => 'Prueba']);
        foreach (['qa-percent', 'qa-percent-extra'] as $slug) $ids[] = DB::table('services')->insertGetId(['name' => $slug, 'slug' => $slug, 'service_category_id' => $category, 'description' => 'QA', 'estimation_mode' => 'automatic', 'active' => true]);
        [$this->service, $this->extra] = $ids;
        $this->tariff = DB::table('tariff_versions')->insertGetId(['name' => 'QA', 'currency_code' => 'USD', 'effective_from' => now(), 'active' => true, 'ccl_rate' => 1700]);
        $this->segmentQuestion = DB::table('estimator_questions')->where('clave_sistema', 'tipo_cliente')->value('id');
        foreach ($ids as $service) {
            DB::table('service_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $service, 'price_min' => 0, 'price_max' => 0]);
            foreach (DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->get() as $o) {
                $amount = ['particular' => 400, 'pyme' => 800, 'empresa' => 1200][$o->clave_segmento];
                if ($o->clave_segmento === 'pyme') $this->segment = $o->id;
                DB::table('service_segment_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $service, 'estimator_option_id' => $o->id, 'price_min' => $amount, 'price_max' => $amount]);
            }
        }
        $this->question = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service, 'question' => 'Elegí prestaciones', 'input_type' => 'multiple_choice', 'required' => false, 'sort_order' => 10]);
        foreach (['porcentual', 'fijo'] as $key) {
            $id = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => $key, 'slug' => $key, 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'acumulativo']);
            if ($key === 'porcentual') $this->percent = $id; else {
                $this->fixed = $id;
                DB::table('component_prices')->insert(['tariff_version_id' => $this->tariff, 'service_component_id' => $id, 'price_min' => 120, 'price_max' => 120]);
            }
            $this->options[$key] = DB::table('estimator_options')->insertGetId(['question_id' => $this->question, 'label' => $key]);
            DB::table('estimation_rules')->insert(['service_component_id' => $id, 'estimator_option_id' => $this->options[$key], 'quantity' => 1]);
        }
        $this->configure($this->percent, 20);
    }

    private function configure(int $id, mixed $rate, bool $shared = false, string $mode = 'tarifario'): void
    {
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($id, $shared, $mode, ['tipo_importe' => 'porcentaje', 'porcentaje' => $rate]));
    }
}
