<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Estimates\EstimateStore;
use App\Services\Estimates\RevisionPrevisualizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Toda la configuración es ilustrativa y vive exclusivamente en SQLite en memoria.
class ReglasCombinadasTest extends TestCase
{
    use RefreshDatabase;

    protected int $service;
    protected int $other;
    protected int $component;
    protected int $tariff;
    protected int $segmentQuestion;
    protected int $segment;
    protected array $questions = [];
    protected array $options = [];

    public function test_and_requires_all_conditions_once(): void
    {
        $this->group();
        $all = $this->calculate(['tienda' => $this->options['tienda']['Sí'], 'stock' => $this->options['stock']['Sí']]);
        $this->assertEquals(1040, $all['min']);
        $this->assertCount(1, $all['items'][0]['reglas_activadas']);
        $this->assertCount(2, $all['items'][0]['reglas_activadas'][0]['condiciones']);
        $this->assertEquals(800, $this->calculate(['tienda' => $this->options['tienda']['Sí']])['min']);
        $this->assertEquals(800, $this->calculate()['min']);
    }

    protected function group(string $mode = 'and', array $conditions = [], int $quantity = 2): int
    {
        $this->post("/admin/servicios/{$this->service}/reglas-combinadas", [
            'nombre' => 'Integración combinada', 'service_component_id' => $this->component, 'quantity' => $quantity, 'combinador' => $mode, 'active' => true,
            'condiciones' => $conditions ?: [$this->condition('tienda'), $this->condition('stock')],
        ])->assertSessionHasNoErrors();
        return DB::table('reglas_combinadas')->max('id');
    }

    protected function condition(string $name, string $operator = 'equals', string $label = 'Sí'): array
    {
        return ['question_id' => $this->questions[$name], 'option_id' => $this->options[$name][$label], 'operador' => $operator];
    }

    protected function calculate(array $selected = []): array
    {
        $answers = [$this->segmentQuestion => $this->segment];
        foreach ($selected as $name => $value) $answers[$this->questions[$name]] = $value;
        return app(ServiceCatalog::class)->calculate('qa64', $answers);
    }

    public function test_or_adds_units_once_even_when_both_conditions_match(): void
    {
        $this->group('or');
        foreach ([['tienda'], ['stock'], ['tienda', 'stock']] as $names) {
            $answers = [];
            foreach ($names as $name) $answers[$name] = $this->options[$name]['Sí'];
            $this->assertEquals(1040, $this->calculate($answers)['min']);
        }
        $this->assertEquals(800, $this->calculate()['min']);
    }

    public function test_missing_answers_never_satisfy_negative_conditions(): void
    {
        $this->group('and', [$this->condition('tienda', 'not_equals'), $this->condition('stock', 'not_equals')]);
        $this->assertEquals(800, $this->calculate()['min']);
        $this->assertEquals(800, $this->calculate(['tienda' => $this->options['tienda']['No']])['min']);
        $this->assertEquals(1040, $this->calculate(['tienda' => $this->options['tienda']['No'], 'stock' => $this->options['stock']['No']])['min']);
    }

    public function test_hidden_answers_cannot_activate_a_group(): void
    {
        $this->group('and', [$this->condition('tienda', 'not_equals'), $this->condition('stock')]);
        DB::table('estimator_questions')->where('id', $this->questions['stock'])->update(['visibility_question_id' => $this->questions['tienda'], 'visibility_option_id' => $this->options['tienda']['Sí'], 'visibility_operator' => 'equals']);
        $result = $this->calculate(['tienda' => $this->options['tienda']['No'], 'stock' => $this->options['stock']['Sí']]);
        $this->assertEquals(800, $result['min']);
        $this->assertNotContains($this->questions['stock'], array_column($result['answers'], 'id'));
    }

    public function test_multiple_selection_operators_and_binary_answers(): void
    {
        $this->group('and', [$this->condition('multi', 'contains'), $this->condition('tienda')]);
        $this->assertEquals(1040, $this->calculate(['multi' => array_values($this->options['multi']), 'tienda' => $this->options['tienda']['Sí']])['min']);
        $this->assertEquals(800, $this->calculate(['multi' => [$this->options['multi']['No']], 'tienda' => $this->options['tienda']['Sí']])['min']);
    }

    public function test_simple_rules_keep_their_behavior_and_unique_mode_deduplicates(): void
    {
        $this->group('or');
        DB::table('estimation_rules')->insert(['estimator_option_id' => $this->options['tienda']['Sí'], 'service_component_id' => $this->component, 'quantity' => 3]);
        $answers = ['tienda' => $this->options['tienda']['Sí']];
        $this->assertEquals(1400, $this->calculate($answers)['min']);
        DB::table('service_components')->where('id', $this->component)->update(['modo_cobro' => 'unico']);
        $this->assertEquals(920, $this->calculate($answers)['min']);
    }

    public function test_invalid_context_options_operators_and_duplicate_conditions_are_rejected(): void
    {
        $payload = ['nombre' => 'Inválida', 'service_component_id' => $this->component, 'quantity' => 1, 'combinador' => 'and', 'active' => true,
            'condiciones' => [$this->condition('tienda'), $this->condition('stock')]];
        $this->post("/admin/servicios/{$this->other}/reglas-combinadas", $payload)->assertSessionHasErrors('service_component_id');
        foreach ([[$this->condition('tienda'), $this->condition('tienda')], [$this->condition('multi'), $this->condition('stock')],
                     [['question_id' => $this->questions['tienda'], 'option_id' => $this->options['stock']['Sí'], 'operador' => 'equals'], $this->condition('stock')]] as $conditions) {
            $this->post("/admin/servicios/{$this->service}/reglas-combinadas", [...$payload, 'condiciones' => $conditions])->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('reglas_combinadas', 0);
    }

    public function test_reordered_duplicate_rule_is_rejected(): void
    {
        $this->group();
        $this->post("/admin/servicios/{$this->service}/reglas-combinadas", ['nombre' => 'Duplicada', 'service_component_id' => $this->component, 'quantity' => 9,
            'combinador' => 'and', 'active' => true, 'condiciones' => [$this->condition('stock'), $this->condition('tienda')]])->assertSessionHasErrors('condiciones');
        $this->post("/admin/servicios/{$this->service}/reglas-combinadas", ['nombre' => 'Duplicada con IDs de formulario', 'service_component_id' => (string)$this->component, 'quantity' => 1,
            'combinador' => 'and', 'active' => true, 'condiciones' => [$this->condition('stock'), $this->condition('tienda')]])->assertSessionHasErrors('condiciones');
        $this->assertDatabaseCount('reglas_combinadas', 1);
    }

    public function test_changed_rule_changes_revision_but_never_saved_snapshot(): void
    {
        $id = $this->group('or');
        $first = $this->calculate(['tienda' => $this->options['tienda']['Sí']]);
        $user = User::factory()->create();
        $store = app(EstimateStore::class);
        $estimate = $store->save($user->id, $first);
        $before = $store->find($user->id, $estimate);
        DB::table('reglas_combinadas')->where('id', $id)->update(['nombre' => 'Rótulo actualizado']);
        $renamed = $this->calculate(['tienda' => $this->options['tienda']['Sí']]);
        $this->assertSame(RevisionPrevisualizacion::generar($first), RevisionPrevisualizacion::generar($renamed));
        DB::table('reglas_combinadas')->where('id', $id)->update(['quantity' => 4]);
        $second = $this->calculate(['tienda' => $this->options['tienda']['Sí']]);
        $this->assertNotSame(RevisionPrevisualizacion::generar($first), RevisionPrevisualizacion::generar($second));
        $this->assertSame($before, $store->find($user->id, $estimate));
    }

    public function test_general_questions_do_not_leak_rules_to_other_services(): void
    {
        DB::table('estimator_questions')->whereIn('id', [$this->questions['tienda'], $this->questions['stock']])->update(['service_id' => null]);
        $this->group('or');
        $result = app(ServiceCatalog::class)->calculate('qa64-extra', [$this->segmentQuestion => $this->segment, $this->questions['tienda'] => $this->options['tienda']['Sí']]);
        $this->assertEquals(800, $result['min']);
        $this->assertSame([], $result['items']);
    }

    public function test_client_cannot_write_combined_rules(): void
    {
        $this->actingAs(User::factory()->create())->post("/admin/servicios/{$this->service}/reglas-combinadas", [])->assertForbidden();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = DB::table('service_categories')->insertGetId(['name' => 'QA64', 'slug' => 'qa64', 'description' => 'Prueba']);
        foreach (['qa64', 'qa64-extra'] as $slug) $ids[] = DB::table('services')->insertGetId([
            'name' => $slug, 'slug' => $slug, 'service_category_id' => $category, 'description' => 'Prueba', 'active' => true, 'estimation_mode' => 'automatic']);
        [$this->service, $this->other] = $ids;
        $this->tariff = DB::table('tariff_versions')->insertGetId(['name' => 'QA64', 'currency_code' => 'USD', 'effective_from' => now(), 'active' => true, 'ccl_rate' => 1700]);
        $this->segmentQuestion = DB::table('estimator_questions')->where('clave_sistema', 'tipo_cliente')->value('id');
        $this->segment = DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->where('clave_segmento', 'pyme')->value('id');
        foreach ($ids as $id) {
            DB::table('service_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $id, 'price_min' => 0, 'price_max' => 0]);
            foreach (DB::table('estimator_options')->where('question_id', $this->segmentQuestion)->get() as $o) {
                DB::table('service_segment_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $id, 'estimator_option_id' => $o->id, 'price_min' => 800, 'price_max' => 800]);
            }
        }
        $this->component = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => 'Integración avanzada', 'slug' => 'integracion', 'description' => 'QA', 'unit_code' => 'unidad', 'modo_cobro' => 'acumulativo']);
        DB::table('component_prices')->insert(['tariff_version_id' => $this->tariff, 'service_component_id' => $this->component, 'price_min' => 120, 'price_max' => 120]);
        foreach (['tienda' => 'single_choice', 'stock' => 'single_choice', 'multi' => 'multiple_choice'] as $name => $type) {
            $q = DB::table('estimator_questions')->insertGetId(['service_id' => $this->service, 'question' => $name, 'input_type' => $type, 'is_yes_no' => $type === 'single_choice', 'required' => false, 'sort_order' => count($this->questions) + 10]);
            $this->questions[$name] = $q;
            foreach (['Sí', 'No'] as $label) $this->options[$name][$label] = DB::table('estimator_options')->insertGetId(['question_id' => $q, 'label' => $label, 'sort_order' => $label === 'Sí' ? 0 : 1]);
        }
    }
}
