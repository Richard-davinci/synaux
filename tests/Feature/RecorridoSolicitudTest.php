<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SynauxCatalogSeeder;
use Database\Seeders\SynauxInstitutionalTariffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// El recorrido público guarda solo un borrador de sesión; la creación de registros requiere una cuenta.
class RecorridoSolicitudTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_editor_uses_saved_prices_without_inventing_missing_legacy_additional_references(): void
    {
        $client = User::factory()->create();
        $manager = User::factory()->create(['is_admin' => true]);
        $principal = DB::table('services')->where('slug', 'sitio-institucional')->first();
        $conHistorial = DB::table('services')->where('slug', 'identidad-visual')->first();
        $sinHistorial = DB::table('services')->where('slug', 'landing-page')->first();
        $adicionales = [
            ['service_id' => $conHistorial->id, 'name' => $conHistorial->name, 'quantity' => 1, 'answers' => [],
                'pricing_reference' => ['min' => 123, 'max' => 123, 'currency' => 'ARS']],
            ['service_id' => $sinHistorial->id, 'name' => $sinHistorial->name, 'quantity' => 2, 'answers' => []],
        ];
        $snapshot = ['price_min' => 1352480, 'price_max' => 1352480, 'base_min' => 1352480, 'base_max' => 1352480,
            'currency' => 'ARS', 'tariff_version_id' => null, 'items' => []];
        $requestId = DB::table('project_requests')->insertGetId([
            'user_id' => $client->id, 'service_id' => $principal->id, 'title' => 'Solicitud histórica',
            'description' => 'Pedido de prueba', 'visibility' => 'private', 'status' => 'open',
            'service_name_snapshot' => $principal->name, 'service_slug_snapshot' => $principal->slug,
            'estimate_snapshot' => json_encode($snapshot), 'contact_snapshot' => json_encode(['name' => $client->name, 'email' => $client->email]),
            'requested_services' => json_encode($adicionales), 'skills' => json_encode([]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($manager)->get('/editor/presupuesto?solicitud=' . $requestId)->assertInertia(fn(Assert $page) => $page
            ->where('budgetRequests.0.pricing_reference.min', 1352480)
            ->where('budgetRequests.0.additional_services.0.pricing_reference.min', 123)
            ->where('budgetRequests.0.additional_services.1.quantity', 2)
            ->missing('budgetRequests.0.additional_services.1.pricing_reference'));
    }

    public function test_additional_service_questions_calculate_and_keep_independent_prices(): void
    {
        $this->seed(\Database\Seeders\SynauxLandingTariffSeeder::class);
        $client = User::factory()->create();
        $manager = User::factory()->create(['is_admin' => true]);
        $data = $this->project();
        $landing = DB::table('services')->where('slug', 'landing-page')->value('id');
        $question = DB::table('estimator_questions')->where('service_id', $landing)->where('active', 1)->value('id');
        $enterprise = DB::table('estimator_options')->where('question_id', $question)->where('label', 'Empresa')->value('id');
        $data['additional_services'] = [['service_id' => $landing, 'quantity' => 2, 'answers' => []]];
        DB::table('estimator_questions')->where('id', $question)->update(['required' => true]);

        $field = 'additional_services.0.answers.' . $question;
        $this->post('/solicitudes/preparar', $data)->assertSessionHasNoErrors();
        $this->assertSame('pyme', session('pending_request.additional_services.0.segmento_cliente'));
        $this->assertEquals(509160, session('pending_request.additional_services.0.pricing_reference.min'));
        $data['additional_services'][0]['answers'] = [$question => 999999];
        $this->post('/solicitudes/preparar', $data)->assertSessionHasErrors($field);
        $data['additional_services'][0]['answers'] = [$question => $enterprise];
        $data['destination'] = 'review';
        $this->post('/solicitudes/preparar', $data)->assertSessionHasNoErrors();
        $this->post('/ingresar', ['email' => $client->email, 'password' => 'password'])->assertRedirect('/solicitudes/nueva?continuar=1');
        $this->get('/solicitudes/nueva?continuar=1')->assertInertia(fn(Assert $page) => $page
            ->where('requestAdditionalPricing.0.answers.0.label', 'Empresa')
            ->where('requestAdditionalPricing.0.pricing_reference.min', 763740));

        $payload = [...$data, 'visibility' => 'private', 'publish' => false];
        $this->post('/acciones/solicitud', $payload)->assertSessionHasNoErrors();
        $draft = DB::table('project_requests')->firstOrFail();
        $id = $draft->id;
        $this->get('/solicitudes/' . $id)->assertInertia(fn(Assert $page) => $page
            ->where('selected.additional_services.0.answers.0.label', 'Empresa')
            ->has('requestQuestions.' . $landing, 2));
        $payload = [...$payload, 'id' => $id, 'estimate_id' => $draft->estimate_id];
        $this->post('/solicitudes/preparar', $payload)->assertRedirect('/solicitudes/' . $id);
        $this->get('/solicitudes/' . $id)->assertInertia(fn(Assert $page) => $page
            ->where('requestStep', 3)->where('requestAdditionalPricing.0.pricing_reference.min', 763740));

        // Un cambio tarifario después de revisar no reemplaza la instantánea de la misma respuesta.
        $activeVersion = DB::table('tariff_versions')->where('active', 1)->max('id');
        DB::table('service_prices')->where('tariff_version_id', $activeVersion)->where('service_id', $landing)
            ->update(['price_min' => 300000, 'price_max' => 300000]);
        $this->post('/acciones/solicitud', [...$payload, 'publish' => true])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('project_requests', 1);
        $this->actingAs($manager)->get('/editor/presupuesto?solicitud=' . $id)->assertInertia(fn(Assert $page) => $page
            ->where('budgetRequests.0.answers.0.label', 'PyME')
            ->has('budgetRequests.0.pricing_breakdown.items')
            ->where('budgetRequests.0.additional_services.0.answers.0.label', 'Empresa')
            ->where('budgetRequests.0.additional_services.0.pricing_reference.min', 763740)
            ->where('budgetRequests.0.additional_services.0.pricing_breakdown.base_min', 254580)
            ->where('budgetRequests.0.additional_services.0.quantity', 2));
    }

    // El editor recibe el precio unitario histórico de cada servicio, aun con cantidades distintas.

    private function project(string $slug = 'sitio-institucional'): array
    {
        $service = DB::table('services')->where('slug', $slug)->value('id');
        // La fixture responde el catálogo vigente; las pruebas pueden reemplazar luego la respuesta que quieran invalidar.
        $answers = $this->respuestasValidas($slug, 'pyme');
        return ['service_id' => $service, 'answers' => $answers, 'title' => 'Sitio para mi organización',
            'description' => 'Queremos presentar nuestros servicios y recibir consultas.',
            'skills' => '', 'budget_reference' => '', 'desired_deadline' => 'Durante el próximo mes',
            'additional_services' => [['service_id' => DB::table('services')->where('slug', 'identidad-visual')->value('id'), 'quantity' => 1, 'notes' => 'Necesitamos una guía de marca.']],
            'destination' => 'login'];
    }

    // Un adicional se calcula con sus respuestas y su importe llega a Gestión junto con el desglose histórico.

    public function test_admin_uses_management_without_submitting_a_client_request(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $data = $this->project();
        $this->post('/solicitudes/preparar', [...$data, 'destination' => 'review'])
            ->assertRedirect('/solicitudes/nueva?continuar=1');
        $this->post('/ingresar', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/gestion');
        foreach (['/cliente', '/cliente/solicitudes', '/estimador', '/solicitudes/nueva'] as $path) {
            $this->get($path)->assertForbidden();
        }
        foreach (['/solicitudes/preparar', '/estimador/calcular', '/acciones/guardar-estimacion', '/acciones/solicitud'] as $path) {
            $this->post($path, [...$data, 'visibility' => 'private', 'publish' => true])->assertForbidden();
        }
        $this->get('/gestion')->assertInertia(fn(Assert $page) => $page->where('area', 'gestion'));
        $this->get('/editor/presupuesto')->assertOk();
        $this->assertDatabaseCount('project_requests', 0);
        $this->assertDatabaseCount('estimates', 0);
    }

    // El rol de Gestión conserva su panel y no puede crear pedidos ni retomar un borrador de cliente.

    public function test_public_entry_points_share_one_form_without_exposing_private_records(): void
    {
        foreach (['/estimador', '/solicitudes/nueva'] as $url) {
            $this->get($url)->assertOk()->assertInertia(fn(Assert $page) => $page
                ->where('screen', 'publicar')->where('area', 'public')->where('auth', null)
                ->has('requestQuestions')->missing('requests')->missing('estimates')->missing('quotes'));
        }
        $this->get('/solicitudes/nueva?estimacion=5')->assertRedirect('/ingresar')
            ->assertSessionHas('url.intended', url('/solicitudes/nueva?estimacion=5'));
        $this->post('/acciones/solicitud', $this->project())->assertRedirect('/ingresar');
        $this->assertDatabaseCount('project_requests', 0);
    }

    public function test_request_document_receives_the_organization_issuer_details(): void
    {
        DB::table('organizaciones')->where('slug', 'synaux')->update(['razon_social' => 'Proveedor QA', 'cuit' => '30-00000000-0',
            'correo' => 'comercial@example.test', 'telefono' => 'Teléfono QA', 'domicilio' => 'Domicilio QA']);
        $this->get('/solicitudes/nueva')->assertOk()->assertInertia(fn(Assert $page) => $page
            ->where('requestIssuer', ['name' => 'Proveedor QA', 'cuit' => '30-00000000-0', 'email' => 'comercial@example.test', 'phone' => 'Teléfono QA', 'address' => 'Domicilio QA']));
    }

    // El documento recibe únicamente la identidad comercial de la organización, sin datos personales del equipo.

    public function test_guest_project_survives_login_and_only_creates_records_after_confirmation(): void
    {
        $client = User::factory()->create();
        $client->phone = '1122334455';
        $client->company = 'Organización de prueba';
        $client->save();
        $data = $this->project();
        $this->get('/solicitudes/nueva');
        $this->post('/solicitudes/preparar', [...$data, 'destination' => 'review'])
            ->assertRedirect('/solicitudes/nueva?continuar=1')->assertSessionHasNoErrors();
        $preparedKey = session('pending_request.calculation.key');
        $this->get('/solicitudes/nueva?continuar=1')->assertInertia(fn(Assert $page) => $page
            ->where('requestStep', 3)->where('requestDraft.title', $data['title']));
        $this->post('/solicitudes/preparar', [...$data, 'price_min' => 1, 'estimate_id' => 999,
            'contact' => ['name' => 'No guardar', 'email' => 'no-guardar@example.test'],
        ])->assertRedirect('/ingresar')->assertSessionHasNoErrors()
            ->assertSessionHas('pending_request.calculation.key', $preparedKey)
            ->assertSessionMissing('pending_request.form.contact')->assertSessionMissing('pending_request.form.estimate_id');
        $this->assertNull(session('pending_request.calculation.min'));
        $this->assertDatabaseCount('project_requests', 0);
        $this->assertDatabaseCount('estimates', 0);
        $this->post('/ingresar', ['email' => $client->email, 'password' => 'incorrecta'])->assertSessionHasErrors('email');
        $this->assertNotNull(session('pending_request'));
        $this->post('/ingresar', ['email' => $client->email, 'password' => 'password'])->assertRedirect('/solicitudes/nueva?continuar=1');
        $this->get('/solicitudes/nueva?continuar=1')->assertInertia(fn(Assert $page) => $page
            ->where('requestStep', 3)->where('requestDraft.title', $data['title'])
            ->where('accountContact.phone', $client->phone)->where('accountContact.email', $client->email)
            ->where('requestDraft.additional_services.0.notes', $data['additional_services'][0]['notes']));
        $this->post('/acciones/solicitud', [...$data, 'visibility' => 'private', 'publish' => true, 'contact' => $client->contactDetails()])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('project_requests', 1);
        $this->assertDatabaseCount('estimates', 1);
        $estimate = DB::table('estimates')->first();
        $this->assertNull($estimate->price_min);
        $this->assertDatabaseHas('project_requests', ['estimate_id' => $estimate->id, 'status' => 'open', 'user_id' => $client->id]);
        $this->assertNull(session('pending_request'));
    }

    public function test_registration_resumes_a_manual_project_without_asking_the_description_twice(): void
    {
        $data = $this->project('landing-page');
        $this->post('/solicitudes/preparar', [...$data, 'destination' => 'register'])
            ->assertRedirect('/crear-cuenta')->assertSessionHasNoErrors()
            ->assertSessionHas('pending_request.calculation.mode', 'manual');
        $this->post('/crear-cuenta', ['name' => 'Cuenta nueva', 'email' => 'nueva@example.test',
            'password' => 'NuevaClave123!', 'password_confirmation' => 'NuevaClave123!', 'is_admin' => true,
        ])->assertRedirect('/solicitudes/nueva?continuar=1');
        $this->get('/solicitudes/nueva')->assertInertia(fn(Assert $page) => $page
            ->where('requestStep', 3)->where('requestDraft.description', $data['description'])
            ->where('accountContact.name', 'Cuenta nueva'));
        $this->post('/acciones/solicitud', [...$data, 'visibility' => 'private', 'publish' => true,
            'contact' => ['name' => 'Cuenta nueva', 'email' => 'nueva@example.test'],
        ])->assertSessionHasNoErrors();
        $estimate = DB::table('estimates')->first();
        $this->assertSame('manual', $estimate->status);
        $this->assertNull($estimate->price_min);
        $this->assertTrue(collect(json_decode($estimate->answers_snapshot, true))->contains(fn($answer) => $answer['value'] === $data['description']));
        $this->assertDatabaseHas('users', ['email' => 'nueva@example.test', 'is_admin' => 0]);
    }

    public function test_invalid_answers_do_not_replace_a_prepared_project_and_expired_drafts_are_discarded(): void
    {
        $data = $this->project();
        $this->post('/solicitudes/preparar', $data)->assertSessionHasNoErrors();
        $key = session('pending_request.calculation.key');
        $question = array_key_first($data['answers']);
        $this->from('/solicitudes/nueva')->post('/solicitudes/preparar', [...$data, 'answers' => [$question => 999999]])
            ->assertSessionHasErrors('answers.' . $question);
        $this->assertSame($key, session('pending_request.calculation.key'));
        $this->travel(3)->hours();
        $this->get('/solicitudes/nueva')->assertInertia(fn(Assert $page) => $page
            ->where('requestDraft', null)->where('requestStep', 1));
        $this->assertNull(session('pending_request'));
        $this->assertDatabaseCount('project_requests', 0);
        $this->travelBack();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['synaux.stage_two_enabled' => false]);
        $this->seed([SynauxCatalogSeeder::class, SynauxInstitutionalTariffSeeder::class]);
    }
}
