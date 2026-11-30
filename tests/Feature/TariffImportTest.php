<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Referencias\ImportadorReferencias;
use Database\Seeders\SynauxCatalogSeeder;
use Database\Seeders\SynauxInstitutionalTariffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TariffImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    public function test_import_creates_a_version_with_provenance_and_is_idempotent(): void
    {
        $before = $this->commercial();
        $import = app(ImportadorReferencias::class);
        $result = $import->importar($this->source(), $this->admin->id);
        $this->assertTrue($result['created']);
        $this->assertFalse($import->importar($this->source(), $this->admin->id)['created']);
        $this->assertDatabaseCount('referencias_importaciones', 1);
        $this->assertDatabaseCount('referencias_servicios', 62);
        $this->assertDatabaseCount('referencias_precios', 186);
        $this->assertSame(182, DB::table('referencias_precios')->where('procedencia_tipo', 'observado')->count());
        $this->assertSame(3, DB::table('referencias_precios')->where('procedencia_tipo', 'convertido')->count());
        $this->assertSame(1, DB::table('referencias_precios')->where('procedencia_tipo', 'confirmado_usuario')->count());
        $this->assertSame($before, $this->commercial());
        Http::assertNothingSent();
    }

    private function commercial(): string
    {
        return json_encode(collect(['tariff_versions', 'service_prices', 'service_segment_prices', 'component_prices', 'shared_component_prices', 'estimates'])
            ->mapWithKeys(fn($table) => [$table => DB::table($table)->orderBy('id')->get()])->all());
    }

    private function source(): string
    {
        return file_get_contents(base_path('docs/referencias/tarifas-referencia.json'));
    }

    // Conserva versionado, procedencia e idempotencia, ahora en el dominio externo y sin publicar precios propios.

    public function test_scope_change_or_network_failure_preserves_the_existing_version(): void
    {
        $import = app(ImportadorReferencias::class);
        $import->importar($this->source(), $this->admin->id);
        $before = $this->commercial();
        $data = json_decode($this->source(), true);
        foreach ($data['registros'] as &$r) if ($r['servicio_id'] === 'web-app-001') $r['descripcion_original'] = 'Un alcance diferente.';
        unset($r);
        try {
            $import->importar(json_encode($data), $this->admin->id);
            $this->fail('La misma versión no puede sobrescribir su alcance.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('archivo', $e->errors());
        }
        $this->assertDatabaseCount('referencias_importaciones', 1);
        $this->assertSame($before, $this->commercial());
    }

    public function test_detail_customer_type_preselects_only_valid_service_options(): void
    {
        $service = DB::table('services')->where('slug', 'sitio-institucional')->value('id');
        $question = DB::table('estimator_questions')->whereNull('service_id')->where('clave_sistema', 'tipo_cliente')->where('active', 1)->value('id');
        foreach (['Particular', 'PyME', 'Empresa'] as $label) {
            $segment = match ($label) {
                'Particular' => 'particular',
                'PyME' => 'pyme',
                default => 'empresa'
            };
            $option = DB::table('estimator_options')->where('question_id', $question)->where('clave_segmento', $segment)->where('active', 1)->value('id');
            $this->get('/estimador?servicio=sitio-institucional&paso=2&cliente=' . urlencode($label))
                ->assertInertia(fn(\Inertia\Testing\AssertableInertia $page) => $page
                    ->where('step', 2)->where('selected.id', 'sitio-institucional')
                    ->where('initialAnswers.' . $question, $option));
        }
        $this->get('/estimador?servicio=sitio-institucional&cliente=Otro')->assertInertia(fn(\Inertia\Testing\AssertableInertia $page) => $page
            ->where('initialAnswers', []));
        $this->assertDatabaseCount('estimates', 0);
    }

    // El paso de detalle a estimación conserva el segmento mediante una opción activa del servidor.

    public function test_network_failure_keeps_the_current_tariff(): void
    {
        app(ImportadorReferencias::class)->importar($this->source(), $this->admin->id);
        $before = $this->commercial();
        Http::fake(['https://tarifario.ar/' => Http::response('', 503)]);
        $this->artisan('synaux:tarifario')->assertExitCode(1);
        $this->artisan('synaux:referencias', ['archivo' => base_path('archivo-que-no-existe.json'), '--confirmar' => true, '--administrador' => $this->admin->id])->assertExitCode(1);
        $this->assertDatabaseCount('referencias_importaciones', 1);
        $this->assertSame($before, $this->commercial());
        Http::assertNothingSent();
    }


    // La descarga remota obsoleta falla cerrada; también una fuente local inaccesible conserva todos los precios.

    public function test_only_admin_can_import_and_invalid_currency_conversion_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/tarifario/importar')->assertForbidden();
        $this->post('/admin/referencias-tarifarias/previsualizar')->assertForbidden();
        $this->actingAs($this->admin)->post('/admin/tarifario/importar')->assertStatus(410);
        $data = json_decode($this->source(), true);
        foreach ($data['registros'] as &$r) if ($r['procedencia']['tipo'] === 'convertido') $r['tipo_cambio'] = 0;
        unset($r);
        $before = $this->commercial();
        $this->post('/admin/referencias-tarifarias/previsualizar', ['archivo' => UploadedFile::fake()->createWithContent('referencias.json', json_encode($data))])
            ->assertOk()->assertJsonPath('valido', false)->assertJsonPath('token', null);
        $this->assertDatabaseCount('referencias_importaciones', 0);
        $this->assertSame($before, $this->commercial());
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        $this->seed(SynauxCatalogSeeder::class);
        $this->seed(SynauxInstitutionalTariffSeeder::class);
        $this->admin = User::factory()->create(['is_admin' => true]);
        Http::preventStrayRequests();
    }
}
