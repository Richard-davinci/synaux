<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Estimates\EstimateStore;
use App\Services\Solicitudes\RecorridoSolicitud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Fixtures propias en SQLite en memoria: no se ejecutan cargas sobre el catálogo comercial.
class ConceptosCotizacionTest extends TestCase
{
    use RefreshDatabase;

    private int $service;
    private int $extra;
    private int $tariff;
    private int $question;
    private int $segmentQuestion;
    private int $segment;
    private array $components = [];
    private array $options = [];
    private int $shared;
    private User $admin;

    public function test_explicit_quote_preserves_base_quantity_and_old_price(): void
    {
        $result = $this->calculate(['cotizar']);
        $this->assertNull($result['min']);
        $this->assertEquals(800, $result['subtotal_min']);
        $this->assertEquals(1, $result['items'][0]['quantity']);
        $this->assertSame('a_cotizar', $result['items'][0]['motivo_revision']);
        $this->assertNull($result['items'][0]['min']);
        $this->assertDatabaseHas('component_prices', ['tariff_version_id' => $this->tariff, 'service_component_id' => $this->components['cotizar'], 'price_min' => 100]);
    }

    private function calculate(array $keys = []): array
    {
        return app(ServiceCatalog::class)->calculate('qa63', $this->answers($keys));
    }

    private function answers(array $keys = []): array
    {
        return [$this->segmentQuestion => $this->segment, $this->question => array_map(fn($key) => $this->options[$key], $keys)];
    }

    public function test_zero_and_missing_price_remain_distinct(): void
    {
        $free = $this->calculate(['gratis']);
        $this->assertEquals(800, $free['min']);
        $this->assertEquals(0, $free['items'][0]['min']);
        $missing = $this->calculate(['faltante']);
        $this->assertNull($missing['min']);
        $this->assertSame('precio_faltante', $missing['items'][0]['motivo_revision']);
        $this->assertSame('tarifario', $missing['items'][0]['modalidad_precio']);
    }

    public function test_mixed_selection_and_deselection_restore_complete_total(): void
    {
        $mixed = $this->calculate(['cotizar', 'calculable']);
        $this->assertEquals(820, $mixed['subtotal_min']);
        $this->assertNull($mixed['min']);
        $this->assertEquals(820, $this->calculate(['calculable'])['min']);
        $this->assertEquals(800, $this->calculate()['min']);
    }

    public function test_numeric_quote_keeps_units_without_price(): void
    {
        $q = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service, 'question' => 'Cantidad a valorar',
            'input_type' => 'number', 'required' => false, 'quantity_component_id' => $this->components['cotizar'], 'sort_order' => 20]);
        $result = app(ServiceCatalog::class)->calculate('qa63', $this->answers() + [$q => 3]);
        $this->assertEquals(3, $result['items'][0]['quantity']);
        $this->assertNull($result['items'][0]['subtotal_min']);
    }

    public function test_conditional_hidden_quote_has_no_review_impact(): void
    {
        $parent = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service, 'question' => '¿Agregar?',
            'input_type' => 'single_choice', 'is_yes_no' => true, 'required' => false, 'sort_order' => 5]);
        foreach (['Sí', 'No'] as $label) $ids[] = DB::table('estimator_options')->insertGetId(['question_id' => $parent, 'label' => $label]);
        DB::table('estimator_questions')->where('id', $this->question)->update(['visibility_question_id' => $parent,
            'visibility_operator' => 'equals', 'visibility_option_id' => $ids[0]]);
        $catalog = app(ServiceCatalog::class);
        $this->assertNull($catalog->calculate('qa63', $this->answers(['cotizar']) + [$parent => $ids[0]])['min']);
        $this->assertEquals(800, $catalog->calculate('qa63', $this->answers(['cotizar']) + [$parent => $ids[1]])['min']);
    }

    public function test_shared_quote_has_single_versioned_source_and_covers_defaults(): void
    {
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($this->shared, true, 'cotizacion'));
        DB::table('service_components')->where('shared_component_id', $this->shared)->update(['is_default' => true]);
        $catalog = app(ServiceCatalog::class);
        $this->assertNull($this->calculate()['min']);
        $extra = $catalog->calculate('qa63-extra', [$this->segmentQuestion => $this->segment]);
        $this->assertSame('cotizacion', $extra['items'][0]['modalidad_precio']);
        $this->assertTrue(app(PreciosCatalogo::class)->tieneCobertura($this->extra));
        $this->assertTrue($catalog->references()['qa63-extra']['partial']);
        $this->assertDatabaseCount('shared_component_prices', 0);
    }

    public function test_simulator_preview_and_definitive_agree_with_distinct_review_reasons(): void
    {
        $answers = $this->answers(['cotizar', 'calculable']);
        $this->postJson("/admin/servicios/{$this->service}/simular", ['answers' => $answers])
            ->assertOk()->assertJsonPath('subtotal_conocido.minimo', 820)->assertJsonPath('total_estimado', null)
            ->assertJsonPath('estado.0', 'conceptos_a_cotizar');
        $this->actingAs(User::factory()->create())->postJson('/estimador/previsualizar', ['service' => 'qa63', 'answers' => $answers])
            ->assertOk()->assertJsonPath('subtotal_conocido.minimo', 820)->assertJsonPath('total_estimado', null)
            ->assertJsonFragment(['conceptos_a_cotizar']);
        $this->assertEquals(820, $this->calculate(['cotizar', 'calculable'])['subtotal_min']);
    }

    public function test_quote_in_additional_services_keeps_breakdown_and_main_segment(): void
    {
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($this->shared, true, 'cotizacion'));
        DB::table('service_components')->where('shared_component_id', $this->shared)->update(['is_default' => true]);
        $main = $this->calculate();
        $extra = app(RecorridoSolicitud::class)->calculateAdditionalServices($this->service,
            [['service_id' => $this->extra, 'quantity' => 2, 'answers' => []]], $main['answers'], 'USD');
        $this->assertSame('pyme', $extra[0]['segmento_cliente']);
        $this->assertSame('cotizacion', $extra[0]['pricing_breakdown']['items'][0]['modalidad_precio']);
        $this->assertEquals(1600, $extra[0]['pricing_breakdown']['subtotal_total_min']);
        $this->assertNull($extra[0]['pricing_reference']);
    }

    public function test_snapshot_survives_mode_changes_and_previous_version_can_still_be_read(): void
    {
        $client = User::factory()->create();
        $pending = $this->calculate(['cotizar']);
        $id = app(EstimateStore::class)->save($client->id, $pending);
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($this->components['cotizar'], false, 'tarifario'));
        $this->assertEquals(900, $this->calculate(['cotizar'])['min']);
        $saved = app(EstimateStore::class)->find($client->id, $id);
        $this->assertNull($saved['price_min']);
        $this->assertSame('cotizacion', $saved['items'][0]['modalidad_precio']);
        $this->assertSame('cotizacion', DB::table('modalidades_precio_adicionales')->where('tariff_version_id', $pending['tariff_id'])
            ->where('service_component_id', $this->components['cotizar'])->value('modalidad'));
    }

    public function test_request_persists_quote_and_management_receives_it(): void
    {
        $client = User::factory()->create();
        $this->actingAs($client)->post('/acciones/solicitud', ['service_id' => $this->service, 'answers' => $this->answers(['cotizar', 'calculable']),
            'title' => 'Pedido con valoración profesional', 'description' => 'Necesito desarrollar el proyecto de prueba.',
            'visibility' => 'private', 'publish' => true, 'additional_services' => []])->assertSessionHasNoErrors();
        $request = DB::table('project_requests')->firstOrFail();
        $this->actingAs($this->admin)->get('/solicitudes/' . $request->id)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->where('selected.pricing_partial.min', 820)
            ->where('selected.pricing_breakdown.items.0.modalidad_precio', 'cotizacion'));
        $this->get('/editor/presupuesto?solicitud=' . $request->id)->assertOk();
    }

    public function test_administration_validates_modes_and_permissions(): void
    {
        $data = ['id' => $this->components['cotizar'], 'service_id' => $this->service, 'catalog_service_id' => $this->service,
            'name' => 'Cotizable', 'slug' => 'cotizar', 'description' => 'QA', 'unit_code' => 'unidad', 'is_default' => false,
            'default_quantity' => 1, 'modo_cobro' => 'cantidad', 'active' => true, 'modalidad_precio' => 'invalida'];
        $this->post('/admin/guardar/componentes', $data)->assertSessionHasErrors('modalidad_precio');
        $data['modalidad_precio'] = 'tarifario';
        $this->post('/admin/guardar/componentes', $data)->assertSessionHasNoErrors();
        $this->assertEquals(900, $this->calculate(['cotizar'])['min']);
        $this->actingAs(User::factory()->create())->post('/admin/guardar/componentes', $data)->assertForbidden();
    }

    public function test_shared_form_versions_mode_and_blocks_price_edit_until_mode_changes(): void
    {
        $data = ['id' => $this->shared, 'name' => 'Compartido QA', 'description' => 'QA', 'unit_code' => 'unidad',
            'modo_cobro' => 'unico', 'active' => true, 'modalidad_precio' => 'cotizacion'];
        $this->post('/admin/adicionales-compartidos', $data)->assertSessionHasNoErrors();
        $this->post("/admin/adicionales-compartidos/{$this->shared}/precio", ['price_min' => 50, 'price_max' => 50])->assertSessionHasErrors('precio');
        $data['modalidad_precio'] = 'tarifario';
        $this->post('/admin/adicionales-compartidos', $data)->assertSessionHasNoErrors();
        $this->post("/admin/adicionales-compartidos/{$this->shared}/precio", ['price_min' => 50, 'price_max' => 50])->assertSessionHasNoErrors();
        $this->assertFalse(DB::table('component_prices')->whereIn('service_component_id',
            DB::table('service_components')->where('shared_component_id', $this->shared)->select('id'))->exists());
    }

    public function test_quoted_specific_default_does_not_require_a_price_or_hide_base_reference(): void
    {
        DB::table('service_components')->where('id', $this->components['cotizar'])->update(['is_default' => true]);
        $this->assertTrue(app(PreciosCatalogo::class)->tieneCobertura($this->service));
        $this->assertTrue(app(ServiceCatalog::class)->references()['qa63']['partial']);
        $segments = DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->pluck('id');
        $this->post("/admin/servicios/{$this->service}/precios", ['precios' => [
            'segmentos' => $segments->map(fn($id) => ['id' => $id, 'min' => 800, 'max' => 800])->all(),
            'conceptos' => collect($this->components)->except('cotizar')->map(fn($id, $key) => [
                'id' => $id, 'min' => $key === 'faltante' ? null : 0, 'max' => $key === 'faltante' ? null : 0,
            ])->values()->all(),
        ]])->assertSessionHasNoErrors();
        $this->assertSame('cotizacion', $this->calculate()['items'][0]['modalidad_precio']);
    }

    public function test_new_specific_and_shared_quotes_need_no_fictitious_prices(): void
    {
        $this->post('/admin/guardar/componentes', ['service_id' => $this->service, 'catalog_service_id' => $this->service,
            'name' => 'Nuevo a valorar', 'slug' => 'nuevo-a-valorar', 'description' => 'QA', 'unit_code' => 'unidad',
            'is_default' => true, 'default_quantity' => 2, 'modo_cobro' => 'cantidad', 'active' => true,
            'modalidad_precio' => 'cotizacion'])->assertSessionHasNoErrors();
        $id = DB::table('service_components')->where('slug', 'nuevo-a-valorar')->value('id');
        $this->assertFalse(DB::table('component_prices')->where('service_component_id', $id)->exists());
        $this->post('/admin/adicionales-compartidos', ['name' => 'Nuevo central a valorar', 'description' => 'QA',
            'unit_code' => 'unidad', 'modo_cobro' => 'unico', 'active' => true, 'modalidad_precio' => 'cotizacion'])
            ->assertSessionHasNoErrors();
        $shared = DB::table('shared_components')->where('name', 'Nuevo central a valorar')->value('id');
        $version = app(PreciosCatalogo::class)->vigente()->id;
        $this->assertDatabaseHas('modalidades_precio_adicionales', ['tariff_version_id' => $version,
            'shared_component_id' => $shared, 'service_component_id' => null, 'modalidad' => 'cotizacion']);
        $this->assertFalse(DB::table('shared_component_prices')->where('shared_component_id', $shared)->exists());
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->admin);
        $category = DB::table('service_categories')->insertGetId(['name' => 'QA 6.3', 'slug' => 'qa63', 'description' => 'Pruebas']);
        foreach (['qa63', 'qa63-extra'] as $slug) $ids[] = DB::table('services')->insertGetId([
            'name' => $slug, 'slug' => $slug, 'description' => 'Prueba aislada', 'service_category_id' => $category,
            'active' => true, 'estimation_mode' => 'automatic',
        ]);
        [$this->service, $this->extra] = $ids;
        $this->tariff = DB::table('tariff_versions')->insertGetId(['name' => 'QA', 'currency_code' => 'USD',
            'active' => true, 'effective_from' => now(), 'ccl_rate' => 1700]);
        $this->segmentQuestion = DB::table('estimator_questions')->where('clave_sistema', 'tipo_cliente')->value('id');
        $this->segment = DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->where('clave_segmento', 'pyme')->value('id');
        foreach ($ids as $id) {
            DB::table('service_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $id, 'price_min' => 0, 'price_max' => 0]);
            foreach (DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->get() as $o) {
                DB::table('service_segment_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $id,
                    'estimator_option_id' => $o->id, 'price_min' => 800, 'price_max' => 800]);
            }
        }
        $this->question = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service,
            'question' => 'Elegí adicionales', 'input_type' => 'multiple_choice', 'required' => false, 'sort_order' => 10]);
        foreach (['cotizar' => 100, 'calculable' => 20, 'gratis' => 0, 'faltante' => null] as $key => $price) {
            $id = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => $key,
                'slug' => $key, 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'cantidad']);
            $this->components[$key] = $id;
            if ($price !== null) DB::table('component_prices')->insert(['tariff_version_id' => $this->tariff,
                'service_component_id' => $id, 'price_min' => $price, 'price_max' => $price]);
            $o = DB::table('estimator_options')->insertGetId(['question_id' => $this->question, 'label' => $key]);
            $this->options[$key] = $o;
            DB::table('estimation_rules')->insert(['estimator_option_id' => $o, 'service_component_id' => $id, 'quantity' => 1]);
        }
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($this->components['cotizar'], false, 'cotizacion'));
        $this->shared = DB::table('shared_components')->insertGetId(['name' => 'Compartido QA', 'slug' => 'qa',
            'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'unico']);
        foreach ($ids as $id) $this->post("/admin/servicios/$id/adicionales-compartidos/{$this->shared}")->assertSessionHasNoErrors();
    }
}
