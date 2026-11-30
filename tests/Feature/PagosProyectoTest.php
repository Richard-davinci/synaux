<?php

namespace Tests\Feature;

use App\Models\Organizacion;
use App\Models\User;
use Database\Seeders\SynauxCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagosProyectoTest extends TestCase
{
    use RefreshDatabase;

    // El presupuesto aceptado crea cuotas exactas y la revisión está limitada a las partes correspondientes.
    public function test_seña_y_saldo_se_registran_con_comprobantes_privados(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        Storage::fake('local');
        $this->actingAs($supervisor)->post('/acciones/presupuesto', [
            ...$datos, 'modalidad_pago' => 'sena_saldo', 'porcentaje_sena' => 50,
        ])->assertSessionHasErrors('instrucciones_transferencia');

        $version = $this->emitir([...$datos, 'modalidad_pago' => 'sena_saldo', 'porcentaje_sena' => 50,
            'instrucciones_transferencia' => 'Titular de prueba. Alias: prueba.synaux']);
        $this->actingAs($cliente)->get('/presupuestos/' . $version)->assertInertia(fn(Assert $pagina) => $pagina
            ->where('selected.plan_pago.porcentaje_sena', 50)
            ->where('selected.plan_pago.cuotas.0.importe_centavos', 606)
            ->where('selected.plan_pago.cuotas.1.importe_centavos', 605));
        $this->get('/presupuestos/' . $version . '/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $proyecto = $this->aceptar($version);
        $this->actingAs($supervisor)->patch("/proyectos/$proyecto/responsable", ['responsable_id' => $supervisor->id])
            ->assertSessionHasNoErrors();
        $sena = DB::table('proyecto_pagos')->where('project_id', $proyecto)->where('concepto', 'sena')->firstOrFail();
        $this->assertDatabaseHas('proyecto_pagos', ['project_id' => $proyecto, 'concepto' => 'saldo', 'importe_centavos' => 605]);
        $ruta = "/proyectos/$proyecto/pagos/$sena->id";
        $comprobante = fn() => UploadedFile::fake()->createWithContent('transferencia.pdf', "%PDF-1.4\n%%EOF");
        $otroCliente = User::factory()->create();
        $this->actingAs($otroCliente)->post("$ruta/comprobante", ['comprobante' => $comprobante()])->assertNotFound();
        $this->get("$ruta/comprobante")->assertNotFound();
        $this->actingAs($supervisor)->post("$ruta/comprobante", ['comprobante' => $comprobante()])->assertForbidden();
        $this->actingAs($cliente)->patch("$ruta/revision", ['decision' => 'confirmado', 'intento' => 1])->assertForbidden();
        $this->post("$ruta/comprobante", ['comprobante' => UploadedFile::fake()->create('otro.txt')])->assertSessionHasErrors('comprobante');
        $this->post("$ruta/comprobante", ['comprobante' => $comprobante()])->assertSessionHasNoErrors();
        $primero = DB::table('proyecto_pagos')->where('id', $sena->id)->value('comprobante');
        Storage::disk('local')->assertExists($primero);
        $this->get("$ruta/comprobante")->assertOk()->assertDownload("comprobante-$sena->id.pdf");
        $this->get("/proyectos/$proyecto")->assertInertia(fn(Assert $pagina) => $pagina
            ->where('pagos.0.estado', 'en_revision')->where('pagos.0.tiene_comprobante', true)->missing('pagos.0.comprobante'));
        $this->post("$ruta/comprobante", ['comprobante' => $comprobante()])->assertSessionHasErrors('comprobante');

        $this->actingAs($supervisor)->get("$ruta/comprobante")->assertOk();
        $this->patch("$ruta/revision", ['decision' => 'observado', 'intento' => 1])->assertSessionHasErrors('observacion');
        $this->patch("$ruta/revision", ['decision' => 'observado', 'intento' => 1, 'observacion' => 'El importe no coincide.'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('proyecto_pagos', ['id' => $sena->id, 'estado' => 'observado', 'observacion' => 'El importe no coincide.']);

        $this->actingAs($cliente)->post("$ruta/comprobante", ['comprobante' => $comprobante()])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($primero);
        $this->actingAs($supervisor)->patch("$ruta/revision", ['decision' => 'confirmado', 'intento' => 1])->assertSessionHasErrors('decision');
        $this->patch("$ruta/revision", ['decision' => 'confirmado', 'intento' => 2])->assertSessionHasNoErrors();
        $this->actingAs($supervisor)->post('/acciones/proyecto', ['id' => $proyecto, 'status' => 'in_progress', 'progress' => 10])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('proyecto_pagos', ['id' => $sena->id, 'estado' => 'confirmado', 'revisado_por' => $supervisor->id]);
        $this->assertDatabaseHas('synaux_notifications', ['user_id' => $cliente->id, 'title' => 'Pago confirmado', 'entity_id' => $proyecto]);
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'status' => 'in_progress']);
    }

    // Una versión sin anticipo genera un solo pago. Un presupuesto anterior conserva sus condiciones.

    private function prepararPedido(): array
    {
        $this->seed(SynauxCatalogSeeder::class);
        $cliente = User::factory()->create();
        $supervisor = User::factory()->create();
        $organizacion = Organizacion::principal();
        $organizacion->forceFill(['razon_social' => 'synaux', 'correo' => 'empresa@example.test'])->save();
        $organizacion->miembros()->attach($supervisor->id, ['rol' => 'supervisor']);
        $solicitud = DB::table('project_requests')->insertGetId([
            'user_id' => $cliente->id, 'service_id' => DB::table('services')->value('id'),
            'title' => 'Proyecto de prueba', 'description' => 'Un pedido para verificar los pagos.', 'status' => 'open',
        ]);

        return [$cliente, $supervisor, [
            'request_id' => $solicitud, 'title' => 'Presupuesto de prueba', 'currency_code' => 'ARS', 'tax_rate' => 21,
            'valid_until' => today()->addDays(14)->toDateString(), 'estimated_delivery_days' => 30, 'terms' => 'Incluye revisión.',
            'items' => [['description' => 'Servicio digital', 'quantity' => 1, 'unit_price' => 10.01]], 'send' => true,
        ]];
    }

    // El responsable interno puede consultar el alcance acordado mientras conserva la asignación.

    private function emitir(array $datos): int
    {
        $this->post('/acciones/presupuesto', $datos)->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('budget_versions')->max('id');
    }

    // La colaboración concede lectura privada y deja intactos el ejecutor, la seña y los permisos comerciales.

    private function aceptar(int $version): int
    {
        $this->post('/acciones/decidir-presupuesto', ['id' => $version, 'decision' => 'accepted', 'confirmed' => true])
            ->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('projects')->where('accepted_budget_version_id', $version)->value('id');
    }

    // El seguimiento puede pasar a otro gestor; desvincular al ejecutor pendiente no inicia el proyecto por accidente.

    public function test_pago_total_al_finalizar_y_compatibilidad_con_versiones_anteriores(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $this->actingAs($supervisor);
        $anterior = $this->emitir($datos);
        $proyectoAnterior = $this->actingAs($cliente)->aceptar($anterior);
        $this->assertDatabaseMissing('proyecto_pagos', ['project_id' => $proyectoAnterior]);

        $solicitud = DB::table('project_requests')->insertGetId([
            'user_id' => $cliente->id, 'service_id' => DB::table('services')->value('id'),
            'title' => 'Otro proyecto', 'description' => 'Un pedido para el segundo escenario.', 'status' => 'open',
        ]);
        $this->actingAs($supervisor);
        $version = $this->emitir([...$datos, 'request_id' => $solicitud, 'modalidad_pago' => 'al_finalizar',
            'instrucciones_transferencia' => 'Titular y alias de prueba']);
        $this->actingAs($cliente)->post('/acciones/decidir-presupuesto', [
            'id' => $version, 'decision' => 'accepted', 'confirmed' => true,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('proyecto_pagos', 1);
        $this->assertDatabaseHas('proyecto_pagos', ['concepto' => 'pago_total', 'importe_centavos' => 1211, 'estado' => 'pendiente']);
        $proyecto = DB::table('projects')->where('accepted_budget_version_id', $version)->firstOrFail();
        $this->actingAs($supervisor)->patch("/proyectos/$proyecto->id/responsable", ['responsable_id' => $supervisor->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($supervisor)->post('/acciones/proyecto', ['id' => $proyecto->id, 'status' => 'in_progress', 'progress' => 10])->assertSessionHasNoErrors();
        $this->post('/acciones/proyecto', ['id' => $proyecto->id, 'status' => 'completed', 'progress' => 100])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projects', ['id' => $proyecto->id, 'status' => 'completed']);
        $this->assertDatabaseHas('proyecto_pagos', ['project_id' => $proyecto->id, 'concepto' => 'pago_total', 'estado' => 'pendiente']);
    }

    // El colaborador modifica solo el estado de sus tareas; Gestión conserva edición, baja e historial.

    public function test_gestion_asigna_proyectos_y_limita_el_acceso_interno_al_alcance(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $profesional = User::factory()->create();
        $pendiente = User::factory()->create(['activacion_pendiente' => true]);
        $organizacion = Organizacion::principal();
        $organizacion->miembros()->attach([$profesional->id, $pendiente->id], ['rol' => 'profesional']);

        $this->actingAs($supervisor);
        $version = $this->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'supervisor_id' => $supervisor->id, 'responsable_id' => null]);
        $this->patch("$ruta/responsable", ['responsable_id' => $cliente->id])->assertForbidden();
        $this->actingAs($profesional)->get($ruta)->assertNotFound();

        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $pendiente->id])
            ->assertSessionHasErrors('responsable_id');
        $this->patch("$ruta/responsable", ['responsable_id' => $supervisor->id])->assertSessionHasNoErrors();
        $this->patch("$ruta/responsable", ['responsable_id' => $profesional->id])->assertSessionHasNoErrors();
        $this->patch("$ruta/responsable", ['responsable_id' => $profesional->id])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('proyecto_asignaciones', 2);
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'supervisor_id' => $supervisor->id, 'responsable_id' => $profesional->id]);
        $this->assertDatabaseHas('synaux_notifications', ['user_id' => $profesional->id, 'title' => 'Proyecto asignado', 'entity_id' => $proyecto]);

        $this->actingAs($profesional)->get('/profesional/proyectos')->assertInertia(fn(Assert $pagina) => $pagina
            ->has('projects', 1)->where('projects.0.id', $proyecto));
        $this->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina->where('area', 'profesional')
            ->where('alcanceAsignado.entrega', 30)->where('alcanceAsignado.entregables.0.description', 'Servicio digital')
            ->missing('alcanceAsignado.entregables.0.unit_price')->missing('quotes')->missing('pagos')->missing('asignacion'));
        $this->post('/acciones/proyecto', ['id' => $proyecto, 'status' => 'in_progress', 'progress' => 10])->assertSessionHasNoErrors();
        $this->post('/acciones/proyecto')->assertForbidden();

        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $supervisor->id])->assertSessionHasNoErrors();
        $this->actingAs($profesional)->get($ruta)->assertNotFound();
        $this->get('/profesional/proyectos')->assertInertia(fn(Assert $pagina) => $pagina->has('projects', 0));
    }

    // Desvincular o sustituir a una persona libera sus tareas abiertas y conserva el cambio anterior.

    public function test_equipo_colaboradores_reasignaciones_y_permisos(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $principal = User::factory()->create();
        $primero = User::factory()->create();
        $segundo = User::factory()->create();
        $organizacion = Organizacion::principal();
        $organizacion->miembros()->attach([$principal->id, $primero->id, $segundo->id], ['rol' => 'profesional']);

        $this->actingAs($supervisor);
        $version = $this->emitir([...$datos, 'modalidad_pago' => 'sena_saldo', 'porcentaje_sena' => 50,
            'instrucciones_transferencia' => 'Titular de prueba. Alias: prueba.synaux']);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $principal->id])->assertSessionHasNoErrors();

        $this->actingAs($cliente)->post("$ruta/colaboradores", ['user_id' => $primero->id])->assertForbidden();
        $this->actingAs($supervisor)->post("$ruta/colaboradores", ['user_id' => $principal->id])
            ->assertSessionHasErrors('user_id');
        $this->post("$ruta/colaboradores", ['user_id' => $primero->id])->assertSessionHasNoErrors();
        $this->post("$ruta/colaboradores", ['user_id' => $primero->id])->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('proyecto_colaboradores', 1);
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'responsable_id' => $principal->id,
            'supervisor_id' => $supervisor->id, 'status' => 'pending']);

        $this->actingAs($primero)->get('/profesional/proyectos')->assertInertia(fn(Assert $pagina) => $pagina
            ->has('projects', 1)->where('projects.0.id', $proyecto));
        $this->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina->where('area', 'profesional')
            ->where('puedeEditarTareas', false)->missing('quotes')->missing('pagos')->missing('asignacion'));
        $this->post("$ruta/tareas", ['title' => 'Tarea privada', 'etapa' => 'Diseño'])->assertForbidden();
        $this->post('/acciones/proyecto', ['id' => $proyecto, 'status' => 'in_progress', 'progress' => 0])->assertForbidden();
        $this->patch("$ruta/seguimiento", ['supervisor_id' => $primero->id])->assertForbidden();

        $this->actingAs($supervisor)->patch("$ruta/colaboradores/$primero->id", ['user_id' => $segundo->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('proyecto_colaboradores', ['project_id' => $proyecto, 'user_id' => $primero->id]);
        $this->assertDatabaseHas('proyecto_colaboradores', ['project_id' => $proyecto, 'user_id' => $segundo->id]);
        $this->actingAs($primero)->get($ruta)->assertNotFound();
        $this->actingAs($segundo)->get($ruta)->assertOk();

        $this->actingAs($supervisor)->delete("$ruta/colaboradores/$segundo->id")->assertSessionHasNoErrors();
        $this->actingAs($segundo)->get($ruta)->assertNotFound();
        $this->assertDatabaseHas('proyecto_asignaciones', ['project_id' => $proyecto,
            'responsable_id' => $segundo->id, 'tipo' => 'colaborador', 'accion' => 'desvinculado']);
        $this->assertDatabaseHas('organizacion_miembros', ['user_id' => $segundo->id, 'rol' => 'profesional']);
        $this->assertDatabaseHas('proyecto_pagos', ['project_id' => $proyecto, 'estado' => 'pendiente']);
    }

    // Prioridad y plazo no cambian permisos, inicio, avance ni el registro automático de finalización.

    public function test_seguimiento_y_ejecucion_conservan_sus_restricciones(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $otroGestor = User::factory()->create();
        $profesional = User::factory()->create();
        Organizacion::principal()->miembros()->attach($otroGestor->id, ['rol' => 'supervisor']);
        Organizacion::principal()->miembros()->attach($profesional->id, ['rol' => 'profesional']);

        $this->actingAs($supervisor);
        $version = $this->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $this->actingAs($supervisor)->patch("$ruta/seguimiento", ['supervisor_id' => $profesional->id])
            ->assertSessionHasErrors('supervisor_id');
        $this->patch("$ruta/seguimiento", ['supervisor_id' => $otroGestor->id])->assertSessionHasNoErrors();
        $this->patch("$ruta/responsable", ['responsable_id' => $profesional->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'supervisor_id' => $otroGestor->id,
            'responsable_id' => $profesional->id]);
        $this->delete("$ruta/responsable")->assertSessionHasNoErrors();
        $this->actingAs($profesional)->get($ruta)->assertNotFound();
        $this->actingAs($supervisor)->post('/acciones/proyecto', [
            'id' => $proyecto, 'status' => 'in_progress', 'progress' => 0,
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('proyecto_asignaciones', ['project_id' => $proyecto,
            'responsable_id' => $profesional->id, 'tipo' => 'ejecucion', 'accion' => 'desvinculado']);
    }

    // La consulta filtra notas antes de serializar HTML o JSON y la escritura comprueba el vínculo activo.
    public function test_notas_internas_y_actualizaciones_publicas_respetan_permisos_y_privacidad(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $principal = User::factory()->create();
        $colaborador = User::factory()->create();
        $ajeno = User::factory()->create();
        Organizacion::principal()->miembros()->attach([$principal->id, $colaborador->id, $ajeno->id], ['rol' => 'profesional']);
        $version = $this->actingAs($supervisor)->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $principal->id])
            ->assertSessionHasNoErrors();
        $this->post("$ruta/colaboradores", ['user_id' => $colaborador->id])->assertSessionHasNoErrors();

        // La actualización anterior no tiene tipo explícito en su inserción y hereda visibilidad pública.
        $this->post('/acciones/proyecto', ['id' => $proyecto, 'status' => 'pending',
            'progress' => 0, 'notes' => 'Primer avance visible'])->assertSessionHasNoErrors();
        $avisosCliente = DB::table('synaux_notifications')->where('user_id', $cliente->id)->count();
        $this->actingAs($colaborador)->post("$ruta/publicaciones", [
            'publication_type' => 'internal_note', 'notes' => 'Secreto del equipo',
        ])->assertSessionHasNoErrors();
        $this->assertSame($avisosCliente, DB::table('synaux_notifications')->where('user_id', $cliente->id)->count());
        $this->assertDatabaseHas('project_updates', ['project_id' => $proyecto,
            'user_id' => $colaborador->id, 'publication_type' => 'internal_note', 'notes' => 'Secreto del equipo']);
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'notes' => 'Primer avance visible']);

        $respuestaCliente = $this->actingAs($cliente)->get($ruta);
        $respuestaCliente->assertOk()->assertDontSee('Secreto del equipo', false)
            ->assertInertia(fn(Assert $pagina) => $pagina->has('selected.updates', 1)
                ->where('selected.updates.0.notes', 'Primer avance visible')
                ->where('selected.updates.0.publication_type', 'client_update'));
        $this->get($ruta, ['X-Inertia' => 'true', 'X-Inertia-Version' => $respuestaCliente->viewData('page')['version']])
            ->assertOk()->assertDontSee('Secreto del equipo', false);
        $this->get('/cliente/proyectos')->assertOk()->assertDontSee('Secreto del equipo', false);
        $this->actingAs($colaborador)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('selected.updates', 2)->where('selected.updates.0.notes', 'Secreto del equipo')
            ->where('selected.updates.0.author_name', $colaborador->name));
        $this->post("$ruta/publicaciones", ['publication_type' => 'client_update',
            'notes' => 'Filtración prohibida'])->assertForbidden();
        $this->actingAs($ajeno)->get($ruta)->assertNotFound();
        $this->post("$ruta/publicaciones", ['publication_type' => 'internal_note', 'notes' => 'Intrusión'])
            ->assertForbidden();
        $this->actingAs($cliente)->post("$ruta/publicaciones", ['publication_type' => 'internal_note',
            'notes' => 'Nota del cliente'])->assertForbidden();
        $this->actingAs($principal)->post("$ruta/publicaciones", [
            'publication_type' => 'client_update', 'notes' => 'Avance del responsable',
            'next_steps' => 'Revisión del cliente',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'notes' => 'Avance del responsable',
            'next_steps' => 'Revisión del cliente']);
        $this->actingAs($cliente)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('selected.updates', 2)->where('selected.updates.0.notes', 'Avance del responsable')
            ->missing('selected.updates.2'));
        $this->actingAs($supervisor)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('selected.updates', 3)->where('selected.updates.1.publication_type', 'internal_note'));
        $this->delete("$ruta/colaboradores/$colaborador->id")->assertSessionHasNoErrors();
        $this->actingAs($colaborador)->get($ruta)->assertNotFound();
        $this->post("$ruta/publicaciones", ['publication_type' => 'internal_note',
            'notes' => 'Ya no pertenece al equipo'])->assertForbidden();
        // El emisor del presupuesto sin permiso de Gestión ni responsabilidad vigente no puede publicar por la ruta anterior.
        Organizacion::principal()->miembros()->detach($supervisor->id);
        $this->actingAs($supervisor)->post('/acciones/proyecto', [
            'id' => $proyecto, 'status' => 'pending', 'progress' => 0, 'notes' => 'Mensaje indebido',
        ])->assertForbidden();
    }

    // Las versiones presentadas y sus archivos privados permanecen intactos al crear una revisión.
    public function test_entregas_formales_versiones_y_descargas_privadas(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        Storage::fake('local');
        $principal = User::factory()->create();
        $colaborador = User::factory()->create();
        $ajeno = User::factory()->create();
        Organizacion::principal()->miembros()->attach([$principal->id, $colaborador->id, $ajeno->id], ['rol' => 'profesional']);
        $versionPresupuesto = $this->actingAs($supervisor)->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($versionPresupuesto);
        $ruta = "/proyectos/$proyecto";
        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $principal->id])
            ->assertSessionHasNoErrors();
        $this->post("$ruta/colaboradores", ['user_id' => $colaborador->id])->assertSessionHasNoErrors();
        $archivo = fn() => UploadedFile::fake()->createWithContent('entrega.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $datosEntrega = ['title' => 'Primera entrega', 'description' => 'Diseño y archivos iniciales.',
            'links' => [['label' => 'Prototipo', 'url' => 'https://example.test/prototipo']]];

        $this->actingAs($cliente)->post("$ruta/entregas", $datosEntrega)->assertForbidden();
        $this->actingAs($colaborador)->post("$ruta/entregas", $datosEntrega)->assertForbidden();
        $this->actingAs($ajeno)->post("$ruta/entregas", $datosEntrega)->assertNotFound();
        $this->actingAs($supervisor)->post("$ruta/entregas", [
            ...$datosEntrega, 'links' => [['label' => 'Falso', 'url' => 'javascript:alert(1)']],
        ])->assertSessionHasErrors('links.0.url');
        $this->post("$ruta/entregas", [...$datosEntrega, 'files' => [UploadedFile::fake()->create('mal.exe')]])
            ->assertSessionHasErrors('files.0');
        $this->post("$ruta/entregas", [...$datosEntrega, 'files' => [UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf')]])
            ->assertSessionHasErrors('files.0');
        $this->post("$ruta/entregas", [...$datosEntrega, 'files' => [$archivo()]])->assertSessionHasNoErrors();
        $entrega = DB::table('project_deliveries')->where('project_id', $proyecto)->value('id');
        $adjunto = DB::table('project_delivery_files')->where('delivery_id', $entrega)->firstOrFail();
        Storage::disk('local')->assertExists($adjunto->stored_path);
        $this->assertStringStartsWith("entregas-proyectos/$proyecto/", $adjunto->stored_path);
        $respuestaCliente = $this->actingAs($cliente)->get($ruta);
        $respuestaCliente->assertInertia(fn(Assert $pagina) => $pagina->has('entregas', 0));
        $this->get($ruta, ['X-Inertia' => 'true', 'X-Inertia-Version' => $respuestaCliente->viewData('page')['version']])
            ->assertJsonCount(0, 'props.entregas')->assertDontSee('Primera entrega', false);
        $this->get("$ruta/entregas/$entrega/archivos/$adjunto->id")->assertNotFound();
        $this->actingAs($colaborador)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina->has('entregas', 0));
        $this->get("$ruta/entregas/$entrega/archivos/$adjunto->id")->assertNotFound();
        $this->actingAs($principal)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('entregas', 1)->where('entregas.0.status', 'draft')->where('puedeEditarEntregas', true)
            ->missing('entregas.0.files.0.stored_path'));
        $this->get("$ruta/entregas/$entrega/archivos/$adjunto->id")->assertOk()->assertDownload('entrega.pdf');

        $this->actingAs($supervisor)->patch("$ruta/entregas/$entrega/presentar")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_deliveries', ['id' => $entrega, 'status' => 'presented', 'version' => 1]);
        $this->put("$ruta/entregas/$entrega", [...$datosEntrega, 'title' => 'Cambio indebido'])->assertStatus(409);
        $this->patch("$ruta/entregas/$entrega/presentar")->assertStatus(409);
        $this->actingAs($cliente)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('entregas', 1)->where('entregas.0.title', 'Primera entrega'));
        $this->actingAs($colaborador)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('entregas', 1)->where('puedeEditarEntregas', false));
        $this->put("$ruta/entregas/$entrega", [...$datosEntrega, 'title' => 'Cambio del colaborador'])->assertForbidden();
        $this->get("$ruta/entregas/$entrega/archivos/$adjunto->id")->assertOk()->assertDownload('entrega.pdf');
        $this->actingAs($ajeno)->get("$ruta/entregas/$entrega/archivos/$adjunto->id")->assertNotFound();

        $this->actingAs($principal)->post("$ruta/entregas/$entrega/version")->assertSessionHasNoErrors();
        $nueva = DB::table('project_deliveries')->where('root_delivery_id', $entrega)->firstOrFail();
        $this->assertSame(2, $nueva->version);
        $this->assertSame('draft', $nueva->status);
        $this->post("$ruta/entregas/$entrega/version")->assertStatus(409);
        $this->put("$ruta/entregas/$nueva->id", [
            'title' => 'Entrega revisada', 'description' => 'Archivos revisados.',
            'links' => [['label' => 'Versión nueva', 'url' => 'https://example.test/nueva']],
            'remove_file_ids' => [DB::table('project_delivery_files')->where('delivery_id', $nueva->id)->value('id')],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_deliveries', ['id' => $entrega, 'title' => 'Primera entrega', 'status' => 'presented']);
        $this->assertDatabaseHas('project_delivery_files', ['delivery_id' => $entrega, 'stored_path' => $adjunto->stored_path]);
        Storage::disk('local')->assertExists($adjunto->stored_path);
        $this->actingAs($cliente)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('entregas', 1)->where('entregas.0.version', 1));
        $this->actingAs($principal)->patch("$ruta/entregas/$nueva->id/presentar")->assertSessionHasNoErrors();
        $this->actingAs($cliente)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->has('entregas', 2)->where('entregas.0.version', 2)->where('entregas.1.version', 1));
        $this->actingAs($principal)->post("$ruta/entregas/$entrega/version")->assertStatus(409);
        $this->actingAs($supervisor)->post("$ruta/entregas", [
            'title' => 'Segunda entrega', 'description' => 'Paquete independiente.',
        ])->assertSessionHasNoErrors();
        $segunda = DB::table('project_deliveries')->where('title', 'Segunda entrega')->firstOrFail();
        $this->assertSame(1, $segunda->version);
        $this->actingAs($cliente)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina->has('entregas', 2));
        $this->actingAs($supervisor)->patch("$ruta/entregas/$segunda->id/presentar")->assertSessionHasNoErrors();
        $this->actingAs($cliente)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina->has('entregas', 3));
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'status' => 'pending', 'progress' => 0]);
        $this->assertDatabaseCount('project_deliveries', 3);
    }

    // Los datos de prueba representan una organización, un supervisor y una solicitud enviada.

    public function test_tareas_individuales_permisos_e_historial(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $principal = User::factory()->create();
        $colaborador = User::factory()->create();
        $ajeno = User::factory()->create();
        Organizacion::principal()->miembros()->attach([$principal->id, $colaborador->id, $ajeno->id], ['rol' => 'profesional']);
        $version = $this->actingAs($supervisor)->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $principal->id])->assertSessionHasNoErrors();
        $this->post("$ruta/colaboradores", ['user_id' => $colaborador->id])->assertSessionHasNoErrors();
        $this->post("$ruta/tareas", ['title' => 'Tarea propia', 'etapa' => 'Diseño', 'assigned_to' => $ajeno->id])
            ->assertSessionHasErrors('assigned_to');
        $colaborador->forceFill(['activacion_pendiente' => true])->save();
        $this->post("$ruta/tareas", ['title' => 'Tarea propia', 'etapa' => 'Diseño', 'assigned_to' => $colaborador->id])
            ->assertSessionHasErrors('assigned_to');
        $colaborador->forceFill(['activacion_pendiente' => false])->save();
        $this->post("$ruta/tareas", ['title' => 'Tarea propia', 'etapa' => 'Diseño', 'assigned_to' => $colaborador->id])
            ->assertSessionHasNoErrors();
        $tarea = DB::table('project_tasks')->where('project_id', $proyecto)->value('id');
        $this->post("$ruta/tareas", ['title' => 'Sin responsable', 'etapa' => 'Desarrollo'])->assertSessionHasNoErrors();
        $libre = DB::table('project_tasks')->where('project_id', $proyecto)->max('id');
        $this->assertDatabaseHas('project_tasks', ['id' => $libre, 'assigned_to' => null]);
        $this->assertDatabaseHas('project_task_assignments', ['task_id' => $tarea,
            'previous_user_id' => null, 'assigned_user_id' => $colaborador->id]);

        // La foto privada se entrega solo a quienes pueden consultar el proyecto.
        Storage::fake('local');
        Storage::disk('local')->put('fotos-perfil/colaborador.png', 'imagen de prueba');
        $colaborador->forceFill(['foto_perfil' => 'fotos-perfil/colaborador.png'])->save();
        $foto = "$ruta/integrantes/$colaborador->id/foto";
        $this->actingAs($ajeno)->get($foto)->assertNotFound();
        $this->actingAs($supervisor)->get($foto)->assertOk();
        $this->actingAs($cliente)->get($foto)->assertOk();

        $this->actingAs($ajeno)->get($ruta)->assertNotFound();
        $this->patch("$ruta/tareas/$tarea")->assertForbidden();
        $this->actingAs($cliente)->patch("$ruta/tareas/$tarea")->assertForbidden();
        $this->actingAs($supervisor)->post('/acciones/proyecto', [
            'id' => $proyecto, 'status' => 'in_progress', 'progress' => 0,
        ])->assertSessionHasNoErrors();
        $this->actingAs($colaborador)->get($ruta)->assertInertia(fn(Assert $pagina) => $pagina
            ->where('tareas.0.assigned_to', $colaborador->id)->where('tareas.1.assigned_to', null));
        $this->patch("$ruta/tareas/$tarea")->assertSessionHasNoErrors();
        $this->patch("$ruta/tareas/$libre")->assertForbidden();
        $this->put("$ruta/tareas/$tarea", [
            'title' => 'Cambio indebido', 'etapa' => 'Diseño', 'assigned_to' => $colaborador->id,
        ])->assertForbidden();
        $this->delete("$ruta/tareas/$tarea")->assertForbidden();
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'progress' => 50]);

        $this->actingAs($principal)->put("$ruta/tareas/$libre", [
            'title' => 'Tarea reasignada', 'etapa' => 'Revisión', 'assigned_to' => $principal->id,
        ])->assertSessionHasNoErrors();
        $this->actingAs($supervisor)->put("$ruta/tareas/$tarea", [
            'title' => 'Tarea editada', 'etapa' => 'Diseño', 'assigned_to' => $principal->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_task_assignments', ['task_id' => $tarea,
            'previous_user_id' => $colaborador->id, 'assigned_user_id' => $principal->id,
            'previous_name' => $colaborador->name, 'assigned_name' => $principal->name]);
        $this->actingAs($colaborador)->patch("$ruta/tareas/$tarea")->assertForbidden();
        $this->actingAs($supervisor)->delete("$ruta/tareas/$tarea")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_tasks', ['id' => $tarea, 'title' => 'Tarea editada']);
        $this->assertNotNull(DB::table('project_tasks')->where('id', $tarea)->value('deleted_at'));
        $this->assertDatabaseCount('project_task_assignments', 3);
        $this->patch("$ruta/tareas/$tarea")->assertNotFound();
        $this->put("$ruta/tareas/999999", [
            'title' => 'No pertenece', 'etapa' => 'Diseño', 'assigned_to' => null,
        ])->assertNotFound();
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'progress' => 0]);
    }

    public function test_desvincular_colaborador_libera_tareas_pendientes(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $principal = User::factory()->create();
        $colaborador = User::factory()->create();
        Organizacion::principal()->miembros()->attach([$principal->id, $colaborador->id], ['rol' => 'profesional']);
        $version = $this->actingAs($supervisor)->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $principal->id])->assertSessionHasNoErrors();
        $this->post("$ruta/colaboradores", ['user_id' => $colaborador->id])->assertSessionHasNoErrors();
        $this->post("$ruta/tareas", ['title' => 'Abierta', 'etapa' => 'Diseño', 'assigned_to' => $colaborador->id])
            ->assertSessionHasNoErrors();
        $tarea = DB::table('project_tasks')->where('project_id', $proyecto)->value('id');
        $this->delete("$ruta/colaboradores/$colaborador->id")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_tasks', ['id' => $tarea, 'assigned_to' => null]);
        $this->assertDatabaseHas('project_task_assignments', ['task_id' => $tarea,
            'previous_user_id' => $colaborador->id, 'assigned_user_id' => null]);
        $this->actingAs($colaborador)->get($ruta)->assertNotFound();
    }

    public function test_prioridades_vencimientos_y_finalizacion_de_tareas(): void
    {
        [$cliente, $supervisor, $datos] = $this->prepararPedido();
        $principal = User::factory()->create();
        $colaborador = User::factory()->create();
        Organizacion::principal()->miembros()->attach([$principal->id, $colaborador->id], ['rol' => 'profesional']);
        $version = $this->actingAs($supervisor)->emitir($datos);
        $proyecto = $this->actingAs($cliente)->aceptar($version);
        $ruta = "/proyectos/$proyecto";
        $ayer = today()->subDay()->toDateString();
        $manana = today()->addDay()->toDateString();
        $this->actingAs($supervisor)->patch("$ruta/responsable", ['responsable_id' => $principal->id])->assertSessionHasNoErrors();
        $this->post("$ruta/colaboradores", ['user_id' => $colaborador->id])->assertSessionHasNoErrors();

        $this->post("$ruta/tareas", ['title' => 'Sin fecha', 'etapa' => 'Diseño'])->assertSessionHasNoErrors();
        $sinFecha = DB::table('project_tasks')->where('project_id', $proyecto)->value('id');
        $this->assertDatabaseHas('project_tasks', ['id' => $sinFecha, 'priority' => 'media', 'due_date' => null]);
        $this->post("$ruta/tareas", ['title' => 'Vencida', 'etapa' => 'Desarrollo',
            'assigned_to' => $colaborador->id, 'priority' => 'alta', 'due_date' => $ayer])->assertSessionHasNoErrors();
        $vencida = DB::table('project_tasks')->where('project_id', $proyecto)->max('id');
        $this->assertDatabaseHas('project_tasks', ['id' => $vencida, 'priority' => 'alta', 'due_date' => $ayer]);
        $this->post("$ruta/tareas", ['title' => 'Inválida', 'etapa' => 'Diseño', 'priority' => 'urgente'])
            ->assertSessionHasErrors('priority');
        $this->post("$ruta/tareas", ['title' => 'Inválida', 'etapa' => 'Diseño', 'due_date' => 'mañana'])
            ->assertSessionHasErrors('due_date');
        $this->assertDatabaseCount('project_tasks', 2);

        $this->actingAs($principal)->put("$ruta/tareas/$sinFecha", [
            'title' => 'Con fecha', 'etapa' => 'Diseño', 'assigned_to' => $principal->id,
            'priority' => 'baja', 'due_date' => $manana,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_tasks', ['id' => $sinFecha, 'priority' => 'baja',
            'due_date' => $manana, 'assigned_to' => $principal->id]);
        $this->actingAs($colaborador)->put("$ruta/tareas/$vencida", [
            'title' => 'Cambio indebido', 'etapa' => 'Desarrollo', 'assigned_to' => $colaborador->id,
            'priority' => 'baja', 'due_date' => $manana,
        ])->assertForbidden();
        $this->assertDatabaseHas('project_tasks', ['id' => $vencida, 'priority' => 'alta', 'due_date' => $ayer]);

        $this->actingAs($supervisor)->post('/acciones/proyecto', [
            'id' => $proyecto, 'status' => 'in_progress', 'progress' => 0,
        ])->assertSessionHasNoErrors();
        $this->actingAs($colaborador)->patch("$ruta/tareas/$vencida")->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('project_tasks')->where('id', $vencida)->value('completed_at'));
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'progress' => 50]);
        $this->patch("$ruta/tareas/$vencida")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_tasks', ['id' => $vencida, 'completed' => false,
            'completed_at' => null, 'priority' => 'alta', 'due_date' => $ayer]);
        $this->assertDatabaseHas('projects', ['id' => $proyecto, 'progress' => 0]);
        $this->assertGreaterThanOrEqual(2, DB::table('project_updates')->where('project_id', $proyecto)->count());
    }
}
