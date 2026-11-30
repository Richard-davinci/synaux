<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Catalog\ServiceCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Verifica asociaciones y bajas en SQLite aislada; no toca el catálogo comercial local.
class AccionesConfiguracionEconomicaTest extends TestCase
{
    use RefreshDatabase;

    private int $servicio;
    private int $otro;

    public function test_desvincular_una_pregunta_general_no_afecta_al_otro_servicio_y_se_puede_restaurar(): void
    {
        $id = $this->pregunta(null);
        DB::table('estimator_options')->insert(['question_id' => $id, 'label' => 'Sí', 'active' => true]);
        $ruta = "/admin/servicios/{$this->servicio}/preguntas/$id/accion";
        $this->post($ruta, ['accion' => 'desvincular'])->assertSessionHasNoErrors();
        $this->assertNotContains($id, array_column(app(ServiceCatalog::class)->questions($this->servicio), 'id'));
        $this->assertContains($id, array_column(app(ServiceCatalog::class)->questions($this->otro), 'id'));
        $this->post($ruta, ['accion' => 'restaurar'])->assertSessionHasNoErrors();
        $this->assertContains($id, array_column(app(ServiceCatalog::class)->questions($this->servicio), 'id'));
    }

    private function pregunta(?int $servicio): int
    {
        return DB::table('estimator_questions')->insertGetId(['service_id' => $servicio, 'question' => 'Pregunta de prueba',
            'input_type' => 'single_choice', 'active' => true, 'sort_order' => 10]);
    }

    public function test_una_pregunta_local_sin_dependencias_puede_desactivarse_y_eliminarse(): void
    {
        $id = $this->pregunta($this->servicio);
        $this->post("/admin/servicios/{$this->servicio}/preguntas/$id/accion", ['accion' => 'desactivar'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('estimator_questions', ['id' => $id, 'active' => false]);
        $this->post("/admin/servicios/{$this->servicio}/preguntas/$id/accion", ['accion' => 'eliminar'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('estimator_questions', ['id' => $id]);
    }

    public function test_dependencias_impiden_eliminar_preguntas_y_las_reglas_pueden_desactivarse_o_borrarse_si_no_hay_historial(): void
    {
        $id = $this->pregunta($this->servicio);
        DB::table('estimator_questions')->insert(['service_id' => $this->servicio, 'question' => 'Hija', 'input_type' => 'text',
            'sort_order' => 11, 'visibility_question_id' => $id]);
        $this->post("/admin/servicios/{$this->servicio}/preguntas/$id/accion", ['accion' => 'eliminar'])->assertSessionHasErrors('accion');
        $opcion = DB::table('estimator_options')->insertGetId(['question_id' => $id, 'label' => 'Sí']);
        $concepto = DB::table('service_components')->insertGetId(['service_id' => $this->servicio, 'name' => 'QA',
            'slug' => 'concepto-qa', 'description' => 'Prueba', 'unit_code' => 'unidad']);
        $regla = DB::table('estimation_rules')->insertGetId(['estimator_option_id' => $opcion,
            'service_component_id' => $concepto, 'quantity' => 1, 'active' => true]);
        $ruta = "/admin/servicios/{$this->servicio}/reglas/simple/$regla/accion";
        $this->post($ruta, ['accion' => 'desactivar'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('estimation_rules', ['id' => $regla, 'active' => false]);
        $this->post($ruta, ['accion' => 'eliminar'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('estimation_rules', ['id' => $regla]);
    }

    public function test_el_historial_impide_eliminar_una_regla_combinada_pero_permite_desactivarla(): void
    {
        $concepto = DB::table('service_components')->insertGetId(['service_id' => $this->servicio, 'name' => 'QA',
            'slug' => 'historial-qa', 'description' => 'Prueba', 'unit_code' => 'unidad']);
        $regla = DB::table('reglas_combinadas')->insertGetId(['service_id' => $this->servicio,
            'service_component_id' => $concepto, 'nombre' => 'Grupo QA', 'combinador' => 'and', 'quantity' => 1,
            'huella' => hash('sha256', 'grupo-qa'), 'active' => true]);
        DB::table('project_requests')->insert(['user_id' => auth()->id(), 'service_id' => $this->servicio,
            'title' => 'Solicitud guardada', 'description' => 'Historial', 'status' => 'draft', 'visibility' => 'private']);
        $ruta = "/admin/servicios/{$this->servicio}/reglas/combinada/$regla/accion";
        $this->post($ruta, ['accion' => 'eliminar'])->assertSessionHasErrors('accion');
        $this->post($ruta, ['accion' => 'desactivar'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reglas_combinadas', ['id' => $regla, 'active' => false]);
    }

    public function test_una_respuesta_guardada_como_json_impide_eliminar_su_pregunta(): void
    {
        $id = $this->pregunta($this->servicio);
        DB::table('project_requests')->insert(['user_id' => auth()->id(), 'service_id' => $this->servicio,
            'title' => 'Solicitud histórica', 'description' => 'Historial', 'status' => 'draft', 'visibility' => 'private',
            'answers_snapshot' => json_encode([['id' => $id, 'question' => 'Pregunta de prueba', 'value' => 'Sí']])]);
        $this->post("/admin/servicios/{$this->servicio}/preguntas/$id/accion", ['accion' => 'eliminar'])->assertSessionHasErrors('accion');
        $this->assertDatabaseHas('estimator_questions', ['id' => $id]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $categoria = DB::table('service_categories')->insertGetId(['name' => 'QA', 'slug' => 'acciones-qa', 'description' => 'Prueba']);
        $this->servicio = DB::table('services')->insertGetId(['name' => 'Uno', 'slug' => 'acciones-uno', 'service_category_id' => $categoria, 'description' => 'Prueba', 'active' => true, 'estimation_mode' => 'manual']);
        $this->otro = DB::table('services')->insertGetId(['name' => 'Dos', 'slug' => 'acciones-dos', 'service_category_id' => $categoria, 'description' => 'Prueba', 'active' => true, 'estimation_mode' => 'manual']);
    }
}
