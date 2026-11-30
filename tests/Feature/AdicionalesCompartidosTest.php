<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Estimates\EstimateStore;
use App\Services\Solicitudes\RecorridoSolicitud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Todos los importes y servicios son fixtures aisladas de SQLite en memoria.
class AdicionalesCompartidosTest extends TestCase
{
    use RefreshDatabase;

    private int $service;
    private int $second;
    private int $shared;
    private int $link;
    private int $tariff;

    public function test_creation_linking_and_central_price_have_one_source(): void
    {
        $this->assertDatabaseCount('shared_components', 1);
        $this->assertDatabaseCount('shared_component_prices', 1);
        $this->post('/admin/guardar/preguntas', ['catalog_service_id' => $this->service, 'service_id' => $this->service,
            'question' => 'Duplicado inválido', 'input_type' => 'single_choice', 'sort_order' => 50,
            'active' => true, 'options' => [['label' => 'A', 'component_ids' => [$this->link, $this->link]]]])
            ->assertSessionHasErrors('options.0.component_ids');
        $this->assertDatabaseCount('component_prices', 0);
        $this->assertDatabaseCount('service_components', 2);
        $this->get('/admin/adicionales-compartidos')->assertOk();
    }

    public function test_shared_response_and_specific_component_coexist(): void
    {
        [$q, $yes, $no] = $this->question($this->service, $this->link);
        $specific = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => 'Específico',
            'slug' => 'specific', 'description' => 'QA', 'unit_code' => 'unidad', 'is_default' => 1]);
        DB::table('component_prices')->insert(['tariff_version_id' => $this->tariff, 'service_component_id' => $specific, 'price_min' => 80, 'price_max' => 80]);
        $catalog = app(ServiceCatalog::class);
        $this->assertEquals(1000, $catalog->calculate('qa-main', [$q => $yes])['min']);
        $this->assertEquals(880, $catalog->calculate('qa-main', [$q => $no])['min']);
        $this->assertEquals(880, $catalog->calculate('qa-main', [])['min']);
    }

    // Crea dos respuestas propias y reglas locales para comprobar que compartir precio no comparte activaciones.

    private function question(int $service, int $link): array
    {
        $q = DB::table('estimator_questions')->insertGetId(['service_id' => $service, 'question' => '¿Necesitás diseño?',
            'input_type' => 'single_choice', 'required' => false, 'active' => 1, 'is_yes_no' => true, 'sort_order' => 10]);
        foreach (['Sí', 'No'] as $i => $label) $options[] = DB::table('estimator_options')->insertGetId([
            'question_id' => $q, 'label' => $label, 'sort_order' => $i, 'active' => 1]);
        DB::table('estimation_rules')->insert(['estimator_option_id' => $options[0], 'service_component_id' => $link, 'quantity' => 1]);
        return [$q, ...$options];
    }

    public function test_price_version_preserves_snapshots_and_all_linked_services(): void
    {
        DB::table('service_components')->update(['is_default' => 1]);
        $catalog = app(ServiceCatalog::class);
        $original = $catalog->calculate('qa-main', []);
        $client = User::factory()->create();
        $id = app(EstimateStore::class)->save($client->id, $original);
        $this->post("/admin/adicionales-compartidos/{$this->shared}/precio", ['price_min' => 150, 'price_max' => 150])->assertSessionHasNoErrors();
        $this->assertEquals(950, $catalog->calculate('qa-main', [])['min']);
        $this->assertEquals(950, $catalog->calculate('qa-extra', [])['min']);
        $saved = app(EstimateStore::class)->find($client->id, $id);
        $this->assertEquals(920, $saved['price_min']);
        $this->assertEquals(120, $saved['items'][0]['min']);
        $this->assertEquals(1700, $saved['ccl_rate_snapshot']);
        $this->assertDatabaseHas('shared_component_prices', ['tariff_version_id' => $this->tariff, 'price_min' => 120]);
        $this->assertDatabaseCount('component_prices', 0);
    }

    public function test_conditional_yes_no_ignores_hidden_answers(): void
    {
        [$parent, $yes, $no] = $this->question($this->service, $this->link);
        [$child, $childYes] = $this->question($this->service, $this->link);
        DB::table('estimator_questions')->where('id', $child)->update(['sort_order' => 20,
            'visibility_question_id' => $parent, 'visibility_operator' => 'equals', 'visibility_option_id' => $yes]);
        $catalog = app(ServiceCatalog::class);
        $this->assertEquals(920, $catalog->calculate('qa-main', [$parent => $yes, $child => $childYes])['min']);
        $this->assertEquals(800, $catalog->calculate('qa-main', [$parent => $no, $child => $childYes])['min']);
    }

    public function test_existing_modes_keep_their_units(): void
    {
        [$q, $yes] = $this->question($this->service, $this->link);
        [$q2, $yes2] = $this->question($this->service, $this->link);
        $number = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service, 'question' => 'Cantidad',
            'input_type' => 'number', 'required' => false, 'quantity_component_id' => $this->link, 'sort_order' => 30]);
        foreach (['unico' => 1, 'acumulativo' => 5, 'cantidad' => 3, 'heredado' => 5] as $mode => $units) {
            DB::table('shared_components')->where('id', $this->shared)->update(['modo_cobro' => $mode]);
            $result = app(ServiceCatalog::class)->calculate('qa-main', [$q => $yes, $q2 => $yes2, $number => 3]);
            $this->assertEquals($units, $result['items'][0]['quantity'], $mode);
        }
    }

    public function test_missing_price_keeps_base_and_explicit_zero_is_free(): void
    {
        [$q, $yes] = $this->question($this->service, $this->link);
        DB::table('shared_component_prices')->delete();
        $catalog = app(ServiceCatalog::class);
        $this->assertEquals(800, $catalog->references()['qa-main']['min']);
        $result = $catalog->calculate('qa-main', [$q => $yes]);
        $this->assertNull($result['min']);
        $this->assertEquals(800, $result['subtotal_min']);
        DB::table('shared_component_prices')->insert(['tariff_version_id' => $this->tariff, 'shared_component_id' => $this->shared, 'price_min' => 0, 'price_max' => 0]);
        $this->assertEquals(800, $catalog->calculate('qa-main', [$q => $yes])['min']);
    }

    public function test_unlink_blocks_dependencies_then_preserves_identity(): void
    {
        $this->question($this->service, $this->link);
        $url = "/admin/servicios/{$this->service}/adicionales-compartidos/{$this->shared}";
        $this->delete($url)->assertSessionHasErrors('shared_component_id');
        DB::table('estimation_rules')->where('service_component_id', $this->link)->update(['active' => 0]);
        $this->delete($url)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_components', ['id' => $this->link, 'active' => 0]);
        $this->assertDatabaseHas('shared_components', ['id' => $this->shared]);
        $this->assertDatabaseHas('service_components', ['service_id' => $this->second, 'active' => 1]);
        $this->post($url)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('service_components', 2);
    }

    public function test_deactivation_and_invalid_references_are_protected(): void
    {
        DB::table('service_components')->update(['is_default' => 1]);
        $this->post('/admin/adicionales-compartidos', [...$this->definition(), 'id' => $this->shared, 'active' => false])->assertSessionHasNoErrors();
        $this->assertEquals(800, app(ServiceCatalog::class)->calculate('qa-main', [])['min']);
        $this->post("/admin/servicios/{$this->service}/adicionales-compartidos/99999")->assertNotFound();
        $this->post("/admin/servicios/99999/adicionales-compartidos/{$this->shared}")->assertNotFound();
        $this->actingAs(User::factory()->create())->post('/admin/adicionales-compartidos', $this->definition())->assertForbidden();
    }

    public function test_shared_unique_charge_remains_per_service_and_extra_snapshots_survive(): void
    {
        DB::table('service_components')->update(['is_default' => 1]);
        $main = app(ServiceCatalog::class)->calculate('qa-main', []);
        $input = [['service_id' => $this->second, 'quantity' => 1, 'answers' => []]];
        $flow = app(RecorridoSolicitud::class);
        $extra = $flow->calculateAdditionalServices($this->service, $input, $main['answers'], 'USD');
        $this->assertEquals(920, $extra[0]['pricing_reference']['min']);
        $this->assertEquals(1, $extra[0]['pricing_breakdown']['items'][0]['quantity']);
        $this->post("/admin/adicionales-compartidos/{$this->shared}/precio", ['price_min' => 200, 'price_max' => 200])->assertSessionHasNoErrors();
        $again = $flow->calculateAdditionalServices($this->service, $input, $main['answers'], 'USD', $extra);
        $this->assertSame($extra[0]['pricing_breakdown'], $again[0]['pricing_breakdown']);
    }

    public function test_simulator_matches_definitive_calculation_and_client_preview(): void
    {
        [$q, $yes] = $this->question($this->service, $this->link);
        $answers = [$q => $yes];
        $system = DB::table('estimator_questions')->where('clave_sistema', 'tipo_cliente')->first();
        $answers[$system->id] = DB::table('estimator_options')->where('question_id', $system->id)->value('id');
        $result = app(ServiceCatalog::class)->calculate('qa-main', $answers);
        $this->postJson("/admin/servicios/{$this->service}/simular", ['answers' => $answers])
            ->assertOk()->assertJsonPath('total_estimado.minimo', $result['min']);
        $this->actingAs(User::factory()->create())->postJson('/estimador/previsualizar', ['service' => 'qa-main', 'answers' => $answers])->assertOk();
    }

    public function test_service_rules_and_local_edits_cannot_change_another_service_or_shared_definition(): void
    {
        [$q, $yes] = $this->question($this->service, $this->link);
        $other = DB::table('service_components')->where('service_id', $this->second)->value('id');
        $this->post('/admin/guardar/reglas', ['catalog_service_id' => $this->service, 'estimator_option_id' => $yes,
            'service_component_id' => $other, 'quantity' => 1, 'active' => true])->assertStatus(422);
        $this->post('/admin/guardar/componentes', ['id' => $this->link, 'catalog_service_id' => $this->service,
            'service_id' => $this->service, 'name' => 'Cambio local', 'slug' => 'qa-local', 'description' => 'QA',
            'unit_code' => 'unidad', 'modo_cobro' => 'cantidad', 'is_default' => false, 'default_quantity' => 1, 'active' => true])
            ->assertSessionHasErrors('name');
        $this->assertDatabaseHas('shared_components', ['id' => $this->shared, 'name' => 'Logotipo QA']);
        $this->assertEquals(800, app(ServiceCatalog::class)->calculate('qa-extra', [])['min']);
    }

    public function test_version_changes_preview_revision_and_missing_price_is_partial(): void
    {
        [$q, $yes] = $this->question($this->service, $this->link);
        $before = app(ServiceCatalog::class)->calculate('qa-main', [$q => $yes]);
        $this->post("/admin/adicionales-compartidos/{$this->shared}/precio", ['price_min' => null, 'price_max' => null])
            ->assertSessionHasNoErrors();
        $after = app(ServiceCatalog::class)->calculate('qa-main', [$q => $yes]);
        $this->assertNull($after['min']);
        $this->assertEquals(800, $after['subtotal_min']);
        $this->assertNotEquals(\App\Services\Estimates\RevisionPrevisualizacion::generar($before),
            \App\Services\Estimates\RevisionPrevisualizacion::generar($after));
    }

    public function test_multiple_choice_question_links_shared_components_without_changing_other_service(): void
    {
        $this->post('/admin/guardar/preguntas', ['catalog_service_id' => $this->service, 'service_id' => $this->service,
            'question' => 'Elegí extras', 'input_type' => 'multiple_choice', 'sort_order' => 40, 'required' => false,
            'active' => true, 'options' => [
                ['label' => 'Opción A', 'component_ids' => [$this->link]],
                ['label' => 'Opción B', 'component_ids' => [$this->link]],
            ]])->assertSessionHasNoErrors();
        $q = DB::table('estimator_questions')->where('question', 'Elegí extras')->value('id');
        $options = DB::table('estimator_options')->where('question_id', $q)->pluck('id')->all();
        $this->assertEquals(920, app(ServiceCatalog::class)->calculate('qa-main', [$q => $options])['min']);
        $this->assertEquals(800, app(ServiceCatalog::class)->calculate('qa-extra', [])['min']);
        $this->assertDatabaseCount('shared_component_prices', 1);
    }

    public function test_editing_service_base_preserves_shared_prices_without_local_price_copies(): void
    {
        $segments = DB::table('estimator_options as o')->join('estimator_questions as q', 'q.id', '=', 'o.question_id')
            ->where('q.clave_sistema', 'tipo_cliente')->get(['o.id']);
        $this->post("/admin/servicios/{$this->service}/precios", ['precios' => [
            'segmentos' => $segments->map(fn($s) => ['id' => $s->id, 'min' => 900, 'max' => 900])->all(),
            'conceptos' => [],
        ]])->assertSessionHasNoErrors();
        $version = app(PreciosCatalogo::class)->vigente()->id;
        $this->assertDatabaseHas('shared_component_prices', ['tariff_version_id' => $version, 'shared_component_id' => $this->shared, 'price_min' => 120]);
        $this->assertDatabaseCount('component_prices', 0);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = DB::table('service_categories')->insertGetId(['name' => 'QA', 'slug' => 'qa', 'description' => 'Pruebas']);
        foreach (['qa-main', 'qa-extra'] as $slug) {
            $ids[] = DB::table('services')->insertGetId(['name' => $slug, 'slug' => $slug, 'description' => 'Pruebas',
                'service_category_id' => $category, 'active' => 1, 'estimation_mode' => 'automatic']);
        }
        [$this->service, $this->second] = $ids;
        $this->tariff = DB::table('tariff_versions')->insertGetId(['name' => 'QA USD', 'currency_code' => 'USD',
            'effective_from' => now(), 'active' => 1, 'ccl_rate' => 1700]);
        foreach ($ids as $id) DB::table('service_prices')->insert(['tariff_version_id' => $this->tariff,
            'service_id' => $id, 'price_min' => 800, 'price_max' => 800]);
        $this->post('/admin/adicionales-compartidos', $this->definition())->assertSessionHasNoErrors();
        $this->shared = DB::table('shared_components')->value('id');
        foreach ($ids as $id) $this->post("/admin/servicios/$id/adicionales-compartidos/{$this->shared}")->assertSessionHasNoErrors();
        $this->link = DB::table('service_components')->where('service_id', $this->service)->value('id');
        DB::table('shared_component_prices')->insert(['tariff_version_id' => $this->tariff,
            'shared_component_id' => $this->shared, 'price_min' => 120, 'price_max' => 120]);
    }

    private function definition(): array
    {
        return ['name' => 'Logotipo QA', 'description' => 'Ilustrativo', 'unit_code' => 'unidad', 'modo_cobro' => 'unico', 'active' => true];
    }
}
