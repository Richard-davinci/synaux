<?php

namespace Tests\Feature;

use App\Models\Organizacion;
use App\Models\User;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Estimates\EstimateStore;
use App\Services\Referencias\ImportadorReferencias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Los archivos aportados se prueban íntegros en SQLite en memoria, sin tocar el catálogo local del usuario.
class ReferenciasTarifariasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private int $service;
    private int $tariff;
    private int $question;
    private array $segments = [];

    public function test_source_contains_all_records_segments_units_and_original_truncation(): void
    {
        $this->imported();
        $this->assertDatabaseCount('referencias_servicios', 62);
        $this->assertDatabaseCount('referencias_precios', 186);
        $this->assertSame(18, DB::table('referencias_servicios')->where('unidad_cobro', 'hora')->count());
        $this->assertSame(1, DB::table('referencias_servicios')->where('unidad_cobro', 'mes')->count());
        $this->assertSame(43, DB::table('referencias_servicios')->where('unidad_cobro', 'no_indicada')->count());
        foreach (ImportadorReferencias::SEGMENTOS as $s) $this->assertSame(62, DB::table('referencias_precios')->where('segmento', $s)->count());
        $data = json_decode($this->source(), true);
        foreach ($data['registros'] as $r) {
            $this->assertDatabaseHas('referencias_servicios', ['clave' => $r['servicio_id'], 'descripcion_original' => $r['descripcion_original']]);
        }
        $this->assertStringEndsWith('Privacidad by...', DB::table('referencias_servicios')->where('clave', 'web-app-033')->value('descripcion_original'));
    }

    private function imported(): int
    {
        return app(ImportadorReferencias::class)->importar($this->source(), $this->admin->id)['id'];
    }

    private function source(): string
    {
        return file_get_contents(base_path('docs/referencias/tarifas-referencia.json'));
    }

    public function test_provenance_preserves_original_ars_assumed_rate_and_user_confirmation(): void
    {
        $this->imported();
        $r = DB::table('referencias_precios')->where('clave', 'web-app-009-particular')->first();
        $this->assertSame('ARS', $r->moneda_original);
        $this->assertEquals(1021884, $r->importe_original);
        $this->assertEquals(583.50, $r->importe_equivalente);
        $this->assertEquals(1751.30, $r->tipo_cambio);
        $this->assertEquals(1, $r->tipo_cambio_asumido);
        $this->assertDatabaseHas('referencias_precios', ['clave' => 'por-hora-007-particular', 'importe_original' => 8, 'procedencia_tipo' => 'confirmado_usuario']);
        $this->assertSame(182, DB::table('referencias_precios')->where('procedencia_tipo', 'observado')->where('moneda_original', 'USD')->count());
    }

    public function test_import_date_is_recorded_and_unknown_effective_dates_stay_null(): void
    {
        $this->imported();
        $this->assertSame(0, DB::table('referencias_precios')->whereNull('fecha_importacion')->count());
        $this->assertSame(186, DB::table('referencias_precios')->whereNull('fecha_vigencia')->count());
    }

    public function test_personalized_service_does_not_compare_stale_segment_prices(): void
    {
        $id = $this->reference();
        $this->post('/admin/referencias-tarifarias/' . $id . '/correspondencias', $this->mapping())->assertRedirect();
        DB::table('services')->where('id', $this->service)->update(['estimation_mode' => 'manual']);
        $rows = $this->getJson('/admin/referencias-tarifarias/' . $id)->assertOk()->json('correspondencias.0.comparaciones');
        foreach ($rows as $r) {
            $this->assertNull($r['diferencia_min']);
            $this->assertStringContainsString('presupuesto personalizado', $r['estado']);
        }
    }

    private function reference(string $key = 'web-app-003'): int
    {
        $this->imported();
        return DB::table('referencias_servicios')->where('clave', $key)->value('id');
    }

    private function mapping(array $extra = []): array
    {
        return [...['destino_tipo' => 'servicio', 'destino_id' => $this->service, 'unidad_confirmada' => 'servicio', 'justificacion' => 'Revisé el alcance y la unidad de ambos conceptos para esta comparación.', 'alcance_confirmado' => true], ...$extra];
    }

    public function test_zero_reference_does_not_produce_a_percentage_division(): void
    {
        $data = json_decode($this->source(), true);
        foreach ($data['registros'] as &$r) if ($r['servicio_id'] === 'web-app-003') $r['importe_original'] = '0.00';
        unset($r);
        app(ImportadorReferencias::class)->importar(json_encode($data), $this->admin->id);
        $id = DB::table('referencias_servicios')->where('clave', 'web-app-003')->value('id');
        $this->post('/admin/referencias-tarifarias/' . $id . '/correspondencias', $this->mapping())->assertRedirect();
        $rows = $this->getJson('/admin/referencias-tarifarias/' . $id)->assertOk()->json('correspondencias.0.comparaciones');
        $row = collect($rows)->firstWhere('segmento', 'pyme');
        $this->assertEquals(820, $row['diferencia_min']);
        $this->assertNull($row['porcentaje_min']);
    }

    public function test_deleted_own_concept_preserves_external_references_and_reports_unavailability(): void
    {
        $id = $this->reference('por-hora-007');
        $component = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => 'Soporte propio', 'slug' => 'soporte-propio', 'description' => 'QA', 'unit_code' => 'hora']);
        $this->post('/admin/referencias-tarifarias/' . $id . '/correspondencias', $this->mapping(['destino_tipo' => 'adicional', 'destino_id' => $component, 'unidad_confirmada' => 'hora']))->assertRedirect();
        DB::table('service_components')->where('id', $component)->delete();
        $r = $this->getJson('/admin/referencias-tarifarias/' . $id)->assertOk()->json('correspondencias.0.comparaciones.0');
        $this->assertNull($r['diferencia_min']);
        $this->assertStringContainsString('no está disponible', $r['estado']);
        $this->assertDatabaseCount('referencias_precios', 186);
    }

    public function test_reordering_records_and_json_format_does_not_duplicate_version(): void
    {
        $id = $this->imported();
        $before = DB::table('referencias_importaciones')->find($id)->contenido_json;
        $data = json_decode($this->source(), true);
        $data['registros'] = array_reverse($data['registros']);
        $r = app(ImportadorReferencias::class)->importar(json_encode($data), $this->admin->id, 'otro-nombre.json');
        $this->assertFalse($r['created']);
        $this->assertSame($id, $r['id']);
        $this->assertDatabaseCount('referencias_precios', 186);
        $this->assertSame($before, DB::table('referencias_importaciones')->find($id)->contenido_json);
    }

    public function test_new_versions_preserve_previous_references(): void
    {
        $first = $this->imported();
        $rows = DB::table('referencias_precios')->orderBy('id')->get()->toJson();
        $data = json_decode($this->source(), true);
        $data['fuente']['version'] = 'v2';
        app(ImportadorReferencias::class)->importar(json_encode($data), $this->admin->id);
        $this->assertDatabaseCount('referencias_importaciones', 2);
        $this->assertDatabaseCount('referencias_precios', 372);
        $this->assertSame($rows, DB::table('referencias_precios')->join('referencias_servicios', 'referencias_servicios.id', '=', 'referencias_precios.referencia_servicio_id')->where('importacion_id', $first)->orderBy('referencias_precios.id')->select('referencias_precios.*')->get()->toJson());
    }

    public function test_preview_does_not_persist_references_or_commercial_prices(): void
    {
        $before = $this->snapshot();
        $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => $this->upload()])->assertOk()->assertJsonPath('valido', true)->assertJsonPath('resumen.servicios', 62)->assertJsonPath('resumen.referencias', 186)->assertJsonStructure(['token']);
        $this->assertDatabaseCount('referencias_importaciones', 0);
        $this->assertSame($before, $this->snapshot());
        Http::assertNothingSent();
    }

    private function snapshot(): string
    {
        return json_encode(collect(['services', 'service_components', 'tariff_versions', 'service_prices', 'service_segment_prices', 'component_prices', 'shared_component_prices', 'modalidades_precio_adicionales', 'estimates'])->mapWithKeys(fn($t) => [$t => DB::table($t)->orderBy('id')->get()])->all());
    }

    private function upload(?string $content = null, string $name = 'referencias.json'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content ?? $this->source());
    }

    public function test_confirmation_requires_preview_and_explicit_acceptance(): void
    {
        $this->post('/admin/referencias-tarifarias/confirmar', ['token' => (string)Str::uuid(), 'confirmar' => true])->assertSessionHasErrors('token');
        $token = $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => $this->upload()])->json('token');
        $this->post('/admin/referencias-tarifarias/confirmar', ['token' => $token, 'confirmar' => false])->assertSessionHasErrors('confirmar');
        $this->assertDatabaseCount('referencias_importaciones', 0);
    }

    public function test_confirmation_is_idempotent_with_a_new_valid_preview(): void
    {
        for ($i = 0; $i < 2; $i++) {
            $token = $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => $this->upload()])->json('token');
            $this->post('/admin/referencias-tarifarias/confirmar', ['token' => $token, 'confirmar' => true])->assertRedirect();
        }
        $this->assertDatabaseCount('referencias_importaciones', 1);
        $this->assertDatabaseCount('referencias_precios', 186);
    }

    public function test_expired_token_and_another_administrator_cannot_confirm(): void
    {
        $token = $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => $this->upload()])->json('token');
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post('/admin/referencias-tarifarias/confirmar', ['token' => $token, 'confirmar' => true])->assertSessionHasErrors('token');
        $this->actingAs($this->admin);
        $this->travel(16)->minutes();
        $this->post('/admin/referencias-tarifarias/confirmar', ['token' => $token, 'confirmar' => true])->assertSessionHasErrors('token');
        $this->assertDatabaseCount('referencias_importaciones', 0);
    }

    public function test_invalid_json_extension_and_size_are_rejected(): void
    {
        $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => $this->upload('{')])->assertSessionHasErrors('archivo');
        $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => $this->upload(null, 'datos.csv')])->assertSessionHasErrors('archivo');
        $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => UploadedFile::fake()->create('demasiado.json', 2049)])->assertSessionHasErrors('archivo');
        $this->assertDatabaseCount('referencias_importaciones', 0);
    }

    public function test_invalid_currency_money_segments_and_missing_fields_are_identified(): void
    {
        $import = app(ImportadorReferencias::class);
        foreach ([['moneda_original' => 'BTC'], ['importe_original' => -1], ['importe_original' => '1.333'], ['segmento' => 'otro'], ['descripcion_original' => '']] as $change) {
            $data = json_decode($this->source(), true);
            $data['registros'][0] = array_replace($data['registros'][0], $change);
            $r = $import->previsualizar(json_encode($data));
            $this->assertFalse($r['valido']);
            $this->assertNotEmpty($r['errores']);
        }
        $this->assertDatabaseCount('referencias_importaciones', 0);
    }

    public function test_duplicate_ids_and_inconsistent_conversion_are_invalid(): void
    {
        $data = json_decode($this->source(), true);
        $data['registros'][1]['id'] = $data['registros'][0]['id'];
        $this->assertFalse(app(ImportadorReferencias::class)->previsualizar(json_encode($data))['valido']);
        $data = json_decode($this->source(), true);
        foreach ($data['registros'] as &$r) if ($r['procedencia']['tipo'] === 'convertido') $r['importe_equivalente'] = '1.00';
        unset($r);
        $this->assertFalse(app(ImportadorReferencias::class)->previsualizar(json_encode($data))['valido']);
    }

    public function test_transaction_failure_keeps_previous_reference_and_commercial_data(): void
    {
        $this->imported();
        $before = $this->snapshot();
        $data = json_decode($this->source(), true);
        $data['fuente']['version'] = 'fallo-transaccion';
        DB::statement("CREATE TRIGGER fallo_referencia_qa BEFORE INSERT ON referencias_precios WHEN NEW.segmento='empresa' BEGIN SELECT RAISE(ABORT, 'Fallo de escritura QA'); END");
        try {
            app(ImportadorReferencias::class)->importar(json_encode($data), $this->admin->id);
            $this->fail('Debe revertir toda la nueva importación.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertDatabaseCount('referencias_importaciones', 1);
        }
        $this->assertDatabaseCount('referencias_servicios', 62);
        $this->assertDatabaseCount('referencias_precios', 186);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_permissions_for_clients_and_supervisors(): void
    {
        $id = $this->reference();
        foreach (['cliente', 'supervisor'] as $role) {
            $user = User::factory()->create();
            if ($role === 'supervisor') Organizacion::principal()->miembros()->attach($user->id, ['rol' => 'supervisor']);
            $this->actingAs($user);
            $this->get('/admin/referencias-tarifarias')->assertForbidden();
            $this->get('/admin/referencias-tarifarias/' . $id)->assertForbidden();
            $this->post('/admin/referencias-tarifarias/' . $id . '/correspondencias', $this->mapping())->assertForbidden();
        }
        $this->assertDatabaseCount('referencias_correspondencias', 0);
    }

    public function test_listing_search_category_segment_pagination_and_history(): void
    {
        $first = $this->imported();
        $this->get('/admin/referencias-tarifarias?por_pagina=5')->assertInertia(fn(Assert $p) => $p->where('referencesAdmin.listado.total', 62)->has('referencesAdmin.listado.data', 5));
        $this->get('/admin/referencias-tarifarias?buscar=Logotipo&segmento=pyme')->assertInertia(fn(Assert $p) => $p->where('referencesAdmin.listado.total', 1)->has('referencesAdmin.listado.data.0.precios', 1)->where('referencesAdmin.listado.data.0.precios.0.segmento', 'pyme'));
        $this->get('/admin/referencias-tarifarias?categoria=' . urlencode('Servicios por Hora | Freelance') . '&por_pagina=todos')->assertInertia(fn(Assert $p) => $p->where('referencesAdmin.listado.total', 18)->has('referencesAdmin.listado.data', 18));
        $data = json_decode($this->source(), true);
        $data['fuente']['version'] = 'historial-v2';
        app(ImportadorReferencias::class)->importar(json_encode($data), $this->admin->id);
        $this->get('/admin/referencias-tarifarias?version=' . $first)->assertInertia(fn(Assert $p) => $p->where('referencesAdmin.version', $first)->where('referencesAdmin.historial.total', 2));
    }

    public function test_explicit_mapping_compares_prices_without_changing_catalogue(): void
    {
        $ref = $this->reference();
        $before = $this->snapshot();
        $this->assertDatabaseCount('referencias_correspondencias', 0);
        $this->post('/admin/referencias-tarifarias/' . $ref . '/correspondencias', $this->mapping())->assertSessionHasNoErrors();
        $data = $this->getJson('/admin/referencias-tarifarias/' . $ref)->assertOk()->json();
        $pyme = collect($data['correspondencias'][0]['comparaciones'])->firstWhere('segmento', 'pyme');
        $this->assertEquals(800, $pyme['precio_externo']);
        $this->assertEquals(820, $pyme['precio_propio_min']);
        $this->assertEquals(20, $pyme['diferencia_min']);
        $this->assertEquals(2.5, $pyme['porcentaje_min']);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_mapping_requires_review_and_matching_units(): void
    {
        $ref = $this->reference('por-hora-007');
        $component = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => 'Mensual QA', 'slug' => 'mensual-qa', 'description' => 'QA', 'unit_code' => 'mes']);
        $this->post('/admin/referencias-tarifarias/' . $ref . '/correspondencias', $this->mapping(['alcance_confirmado' => false]))->assertSessionHasErrors('alcance_confirmado');
        foreach (['hora', 'mes'] as $unit) $this->post('/admin/referencias-tarifarias/' . $ref . '/correspondencias', $this->mapping(['destino_tipo' => 'adicional', 'destino_id' => $component, 'unidad_confirmada' => $unit]))->assertSessionHasErrors('unidad_confirmada');
        $this->assertDatabaseCount('referencias_correspondencias', 0);
    }

    public function test_declared_historical_equivalent_does_not_use_current_ccl(): void
    {
        $ref = $this->reference('web-app-009');
        DB::table('service_segment_prices')->where('estimator_option_id', $this->segments['particular'])->update(['price_min' => 600, 'price_max' => 600]);
        $this->post('/admin/referencias-tarifarias/' . $ref . '/correspondencias', $this->mapping())->assertSessionHasNoErrors();
        $data = $this->getJson('/admin/referencias-tarifarias/' . $ref)->json();
        $c = collect($data['correspondencias'][0]['comparaciones'])->firstWhere('segmento', 'particular');
        $this->assertTrue($c['equivalente_declarado']);
        $this->assertEquals(583.50, $c['precio_externo']);
        $this->assertEquals(16.5, $c['diferencia_min']);
    }

    public function test_percentage_target_is_not_compared_to_monetary_amount(): void
    {
        $ref = $this->reference();
        $component = DB::table('service_components')->insertGetId(['service_id' => $this->service, 'name' => 'Tasa QA', 'slug' => 'tasa-qa', 'description' => 'QA', 'unit_code' => 'unidad']);
        DB::transaction(fn() => app(PreciosCatalogo::class)->guardarModalidad($component, false, 'tarifario', ['tipo_importe' => 'porcentaje', 'porcentaje' => 20]));
        $this->post('/admin/referencias-tarifarias/' . $ref . '/correspondencias', $this->mapping(['destino_tipo' => 'adicional', 'destino_id' => $component, 'unidad_confirmada' => 'unidad']))->assertSessionHasNoErrors();
        $data = $this->getJson('/admin/referencias-tarifarias/' . $ref)->json();
        $this->assertNull($data['correspondencias'][0]['comparaciones'][0]['diferencia_min']);
        $this->assertStringContainsString('porcentual', $data['correspondencias'][0]['comparaciones'][0]['estado']);
    }

    public function test_import_does_not_change_calculation_or_historical_estimate(): void
    {
        $catalog = app(ServiceCatalog::class);
        $first = $catalog->calculate('propia-qa', [$this->question => $this->segments['pyme']]);
        $client = User::factory()->create();
        $store = app(EstimateStore::class);
        $id = $store->save($client->id, $first);
        $snapshot = $store->find($client->id, $id);
        $before = $this->snapshot();
        $this->imported();
        $second = $catalog->calculate('propia-qa', [$this->question => $this->segments['pyme']]);
        $this->assertEquals(820, $second['min']);
        $this->assertSame($first['tariff_id'], $second['tariff_id']);
        $this->assertSame($snapshot, $store->find($client->id, $id));
        $this->assertSame($before, $this->snapshot());
    }

    public function test_command_previews_by_default_and_requires_an_administrator_for_confirmation(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'synaux-ref-');
        file_put_contents($file, $this->source());
        try {
            $this->artisan('synaux:referencias', ['archivo' => $file])->assertExitCode(0);
            $this->assertDatabaseCount('referencias_importaciones', 0);
            $this->artisan('synaux:referencias', ['archivo' => $file, '--confirmar' => true, '--administrador' => User::factory()->create()->id])->assertExitCode(1);
            $this->artisan('synaux:referencias', ['archivo' => $file, '--confirmar' => true, '--administrador' => $this->admin->id])->assertExitCode(0);
            $this->assertDatabaseCount('referencias_precios', 186);
        } finally {
            unlink($file);
        }
    }

    public function test_deactivating_mapping_preserves_reference_and_prices(): void
    {
        $ref = $this->reference();
        $this->post('/admin/referencias-tarifarias/' . $ref . '/correspondencias', $this->mapping());
        $id = DB::table('referencias_correspondencias')->value('id');
        $this->post('/admin/referencias-tarifarias/correspondencias/' . $id . '/desactivar')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('referencias_correspondencias', ['id' => $id, 'active' => 0]);
        $this->assertDatabaseCount('referencias_precios', 186);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->admin);
        $category = DB::table('service_categories')->insertGetId(['name' => 'Propia QA', 'slug' => 'propia-qa', 'description' => 'QA']);
        $this->service = DB::table('services')->insertGetId(['name' => 'Soluciones web propias', 'slug' => 'propia-qa', 'description' => 'Sitio de siete secciones, alcance revisado por Administración.', 'service_category_id' => $category, 'estimation_mode' => 'automatic', 'active' => true]);
        $this->tariff = DB::table('tariff_versions')->insertGetId(['name' => 'Tarifa propia QA', 'currency_code' => 'USD', 'effective_from' => now(), 'active' => true, 'ccl_rate' => 9999]);
        DB::table('service_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $this->service, 'price_min' => 0, 'price_max' => 0]);
        $this->question = DB::table('estimator_questions')->where('clave_sistema', 'tipo_cliente')->value('id');
        foreach (DB::table('estimator_options')->where('question_id', $this->question)->get() as $o) {
            $this->segments[$o->clave_segmento] = $o->id;
            $amount = ['particular' => 410, 'pyme' => 820, 'empresa' => 1230][$o->clave_segmento];
            DB::table('service_segment_prices')->insert(['tariff_version_id' => $this->tariff, 'service_id' => $this->service, 'estimator_option_id' => $o->id, 'price_min' => $amount, 'price_max' => $amount]);
        }
    }
}
