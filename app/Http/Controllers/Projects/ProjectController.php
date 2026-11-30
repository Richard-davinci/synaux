<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Services\Notifications\NotificationCenter;
use App\Services\Presupuestos\ConsultasPresupuestos;
use App\Services\Projects\AsignacionesProyecto;
use App\Services\Projects\EntregasProyecto;
use App\Services\Projects\ProjectQueries;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProjectController extends Controller
{
    // Comprueba el presupuesto del proyecto antes de cargar su historial y marcar sus avisos.
    public function show(Request $request, ConsultasPresupuestos $budgetQueries, ProjectQueries $projectQueries, NotificationCenter $notifications, AsignacionesProyecto $asignaciones, EntregasProyecto $entregas, int $id)
    {
        $user = $request->user();
        $gestion = $user->puedeGestionarSynaux();
        if (!$gestion && ($user->esProfesionalInterno()
                || DB::table('projects')->where('id', $id)->where('responsable_id', $user->id)->exists())) {
            // El equipo vigente recibe el alcance y las publicaciones internas sin importes ni pagos del cliente.
            $proyecto = $projectQueries->asignados($user->id, $id)[0] ?? abort(404);
            $proyecto['updates'] = $projectQueries->publicaciones($id, true);
            $nivelEntregas = $entregas->nivel($user, $id);
            $version = $proyecto['accepted_budget_version_id'];
            $notifications->readEntity($user, 'proyecto', $id);

            return Inertia::render('EspacioTrabajo', [
                'screen' => 'proyecto', 'area' => 'profesional', 'selected' => $proyecto,
                // Colaborar concede lectura del alcance y del checklist; solo el responsable principal modifica tareas.
                'puedeEditarTareas' => DB::table('projects')->where('id', $id)->where('responsable_id', $user->id)->exists(),
                'tareas' => $this->tareasProyecto($id),
                'entregas' => $entregas->listar($id, $nivelEntregas),
                'puedeEditarEntregas' => $entregas->puedeEditar($nivelEntregas),
                'integrantesTareas' => $asignaciones->integrantes($id),
                'alcanceAsignado' => [
                    'entrega' => DB::table('budget_versions')->where('id', $version)->value('estimated_delivery_days'),
                    'entregables' => DB::table('budget_items')->where('budget_version_id', $version)
                        ->get(['description', 'quantity']),
                ],
            ]);
        }

        $proyecto = DB::table('projects')->where('id', $id)->firstOrFail();
        $versionId = $proyecto->accepted_budget_version_id;
        $quotes = $budgetQueries->quotes($user->id, $gestion, id: $versionId);
        $selected = $projectQueries->projects($quotes, id: $id)[0] ?? abort(404);
        if ($gestion) $selected['updates'] = $projectQueries->publicaciones($id, true);
        $nivelEntregas = $entregas->nivel($user, $id);
        // La vista informa si hay un archivo y conserva su ubicación privada en el servidor.
        $presupuesto = $quotes[0];
        $esTitular = (int)($presupuesto['request_owner'] ?? $presupuesto['client_user_id']) === (int)$user->id;
        $pagos = $gestion || $esTitular ? DB::table('proyecto_pagos')->where('project_id', $id)->orderBy('id')
            ->get(['id', 'concepto', 'importe_centavos', 'estado', 'intento', 'observacion', 'comprobante', 'revisado_at'])
            ->map(fn($pago) => [
                'id' => $pago->id, 'concepto' => $pago->concepto, 'importe_centavos' => $pago->importe_centavos,
                'estado' => $pago->estado, 'intento' => $pago->intento, 'observacion' => $pago->observacion,
                'tiene_comprobante' => filled($pago->comprobante), 'revisado_at' => $pago->revisado_at,
            ]) : [];
        $historialPresupuestos = [];
        if ($gestion || $esTitular) {
            // Gestión conserva también los borradores previos. El titular consulta las versiones enviadas.
            $versiones = $presupuesto['request_id'] !== null
                ? $budgetQueries->quotes($user->id, $gestion, requestId: (int)$presupuesto['request_id'])
                : $budgetQueries->quotes($user->id, $gestion, budgetId: (int)$presupuesto['budget_id']);
            foreach ($versiones as $version) {
                if ((int)$version['id'] === (int)$versionId || (!$gestion && $version['status'] === 'draft')) continue;

                $historialPresupuestos[] = Arr::only($version, [
                    'id', 'budget_id', 'version_number', 'status', 'display_status', 'sent_at', 'created_at', 'total', 'currency_code',
                ]);
            }
        }
        $asignacion = null;
        if ($gestion && ($interno = $asignaciones->presupuestoInterno($versionId))) {
            // El seguimiento conserva a quien emitió el presupuesto, incluso en proyectos anteriores.
            $supervisor = $proyecto->supervisor_id ?? $asignaciones->supervisor($interno);
            $editable = in_array($proyecto->status, ['pending', 'in_progress'], true);
            $asignacion = [
                'editable' => $editable,
                'estado' => $proyecto->status,
                'supervisor' => $supervisor ? DB::table('users')->where('id', $supervisor)->value('name') : null,
                'responsable' => $proyecto->responsable_id
                    ? DB::table('users')->where('id', $proyecto->responsable_id)->first(['id', 'name']) : null,
                'colaboradores' => $asignaciones->colaboradores($id),
                'gestores' => $editable ? $asignaciones->gestores()->orderBy('users.name')
                    ->get(['users.id', 'users.name'])->map(fn($persona) => $persona->only('id', 'name')) : [],
                'profesionales' => $editable ? $asignaciones->profesionales()->orderBy('users.name')
                    ->get(['users.id', 'users.name'])->map(fn($persona) => $persona->only('id', 'name')) : [],
                'historial' => DB::table('proyecto_asignaciones as cambio')->leftJoin('users as persona', 'persona.id', '=', 'cambio.responsable_id')
                    ->where('cambio.project_id', $id)->orderByDesc('cambio.id')->limit(20)
                    ->get(['cambio.id', 'cambio.tipo', 'cambio.accion', 'cambio.created_at', 'persona.name']),
            ];
        }
        $notifications->readEntity($user, 'proyecto', $id);

        return Inertia::render('EspacioTrabajo', [
            'screen' => 'proyecto',
            'area' => $gestion ? 'gestion' : 'cliente',
            'selected' => $selected,
            'tareas' => $this->tareasProyecto($id),
            'entregas' => $entregas->listar($id, $nivelEntregas),
            'puedeEditarEntregas' => $entregas->puedeEditar($nivelEntregas),
            'integrantesTareas' => $gestion ? $asignaciones->integrantes($id) : [],
            'pagos' => $pagos,
            'puedePresentarComprobante' => $esTitular,
            'puedeRevisarComprobante' => $gestion,
            'quotes' => $quotes,
            'historialPresupuestos' => $historialPresupuestos,
            'asignacion' => $asignacion,
            'responsableAsignado' => $gestion ? $proyecto->responsable_id !== null : true,
        ]);
    }

    // Solo Gestión puede elegir al responsable de ejecución.

    private function tareasProyecto(int $id)
    {
        $historial = DB::table('project_task_assignments')->where('project_id', $id)->orderBy('id')
            ->get(['task_id', 'previous_name', 'assigned_name', 'created_at'])->groupBy('task_id');
        return DB::table('project_tasks as tarea')->leftJoin('users as alta', 'alta.id', '=', 'tarea.created_by')
            ->leftJoin('users as cierre', 'cierre.id', '=', 'tarea.completed_by')
            ->leftJoin('users as asignado', 'asignado.id', '=', 'tarea.assigned_to')
            ->where('tarea.project_id', $id)->whereNull('tarea.deleted_at')->orderBy('tarea.id')
            ->get(['tarea.id', 'tarea.title', 'tarea.etapa', 'tarea.priority', 'tarea.due_date',
                'tarea.completed', 'tarea.completed_at',
                'tarea.assigned_to', 'alta.name as agregada_por', 'cierre.name as completada_por',
                'asignado.name as responsable_nombre', 'asignado.foto_perfil as responsable_foto',
                'asignado.updated_at as responsable_actualizado'])
            ->map(function ($tarea) use ($id, $historial) {
                $tarea->responsable_foto = $tarea->responsable_foto
                    ? "/proyectos/$id/integrantes/$tarea->assigned_to/foto?v=" . strtotime($tarea->responsable_actualizado) : null;
                $tarea->historial_asignaciones = $historial->get($tarea->id, []);
                unset($tarea->responsable_actualizado);
                return $tarea;
            });
    }

    // Solo Gestión modifica el equipo; cada operación valida pertenencia y estado en el servicio transaccional.

    public function asignar(Request $request, AsignacionesProyecto $asignaciones, int $id)
    {
        abort_unless($request->user()->puedeGestionarSynaux(), 403);
        $datos = $request->validate(['responsable_id' => 'required|integer|min:1']);
        $asignaciones->guardar($request->user(), $id, (int)$datos['responsable_id']);

        return back()->with('notice', 'Responsable del proyecto actualizado.');
    }

    public function asignarSeguimiento(Request $request, AsignacionesProyecto $asignaciones, int $id)
    {
        abort_unless($request->user()->puedeGestionarSynaux(), 403);
        $datos = $request->validate(['supervisor_id' => 'required|integer|min:1']);
        $asignaciones->guardarSeguimiento($request->user(), $id, (int)$datos['supervisor_id']);
        return back()->with('notice', 'Responsable de seguimiento actualizado.');
    }

    public function quitarResponsable(Request $request, AsignacionesProyecto $asignaciones, int $id)
    {
        $asignaciones->quitarResponsable($request->user(), $id);
        return back()->with('notice', 'Responsable de ejecución desvinculado.');
    }

    public function agregarColaborador(Request $request, AsignacionesProyecto $asignaciones, int $id)
    {
        abort_unless($request->user()->puedeGestionarSynaux(), 403);
        $datos = $request->validate(['user_id' => 'required|integer|min:1']);
        $asignaciones->agregarColaborador($request->user(), $id, (int)$datos['user_id']);
        return back()->with('notice', 'Colaborador agregado al proyecto.');
    }

    public function reemplazarColaborador(Request $request, AsignacionesProyecto $asignaciones, int $id, int $profesional)
    {
        abort_unless($request->user()->puedeGestionarSynaux(), 403);
        $datos = $request->validate(['user_id' => 'required|integer|min:1']);
        $asignaciones->reemplazarColaborador($request->user(), $id, $profesional, (int)$datos['user_id']);
        return back()->with('notice', 'Colaborador reasignado.');
    }

    // El checklist activo incluye el responsable vigente; las tareas retiradas permanecen solo en el historial.

    public function quitarColaborador(Request $request, AsignacionesProyecto $asignaciones, int $id, int $profesional)
    {
        $asignaciones->quitarColaborador($request->user(), $id, $profesional);
        return back()->with('notice', 'Colaborador desvinculado.');
    }

    // La foto privada solo se entrega a quien puede consultar el proyecto y a integrantes visibles de su checklist.

    public function fotoIntegrante(Request $request, ConsultasPresupuestos $presupuestos, ProjectQueries $proyectos, int $id, int $usuario)
    {
        $proyecto = DB::table('projects')->where('id', $id)->firstOrFail();
        $actor = $request->user();
        $permitido = $actor->puedeGestionarSynaux()
            || ($actor->esProfesionalInterno() && count($proyectos->asignados($actor->id, $id)) > 0)
            || count($proyectos->projects($presupuestos->quotes($actor->id, false, id: $proyecto->accepted_budget_version_id), id: $id)) > 0;
        abort_unless($permitido, 404);
        abort_unless(DB::table('project_tasks')->where('project_id', $id)->whereNull('deleted_at')
            ->where('assigned_to', $usuario)->exists(), 404);
        $foto = DB::table('users')->where('id', $usuario)->value('foto_perfil');
        abort_unless($foto && Storage::disk('local')->exists($foto), 404);
        return Storage::disk('local')->response($foto, null, [
            'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Gestión y el ejecutor pueden crear tareas sin responsable o asignarlas a integrantes activos.
    public function agregarTarea(Request $request, NotificationCenter $notifications, AsignacionesProyecto $asignaciones, int $id)
    {
        abort_unless($request->user()->puedeGestionarSynaux() || $request->user()->esProfesionalInterno(), 403);
        $datos = $request->validate([
            'title' => 'required|string|max:180',
            'etapa' => ['required', 'string', Rule::in(['Planificación', 'Diseño', 'Desarrollo', 'Revisión', 'Entrega', 'Ejecución', 'Otros'])],
            'assigned_to' => 'nullable|integer|min:1',
            'priority' => ['sometimes', Rule::in(['baja', 'media', 'alta'])],
            'due_date' => 'nullable|date_format:Y-m-d',
        ]);
        DB::transaction(function () use ($request, $notifications, $asignaciones, $id, $datos) {
            $proyecto = DB::table('projects')->where('id', $id)->lockForUpdate()->firstOrFail();
            $this->autorizarEdicion($request, $proyecto);
            abort_unless(in_array($proyecto->status, ['pending', 'in_progress'], true), 409);
            $asignaciones->validarIntegrante($id, isset($datos['assigned_to']) ? (int)$datos['assigned_to'] : null);
            $tareaId = DB::table('project_tasks')->insertGetId([
                'project_id' => $id, 'created_by' => $request->user()->id, 'title' => $datos['title'],
                'etapa' => $datos['etapa'], 'completed' => false, 'assigned_to' => null,
                'priority' => $datos['priority'] ?? 'media', 'due_date' => $datos['due_date'] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $asignaciones->asignarTarea($id, $tareaId, null,
                isset($datos['assigned_to']) ? (int)$datos['assigned_to'] : null, $request->user()->id);
            $this->sincronizarAvanceChecklist($proyecto, $request, $notifications);
        });
        return back()->with('notice', 'Tarea agregada al proyecto.');
    }

    // Cada marca conserva quién la hizo y cuándo; el plazo vencido no bloquea la finalización.

    private function autorizarEdicion(Request $request, object $proyecto): void
    {
        abort_unless($request->user()->puedeGestionarSynaux()
            || ($request->user()->esProfesionalInterno() && (int)$proyecto->responsable_id === (int)$request->user()->id), 403);
    }

    // Editar alcance, prioridad, fecha o responsable no altera el estado ni el avance de la tarea.

    private function sincronizarAvanceChecklist(object $proyecto, Request $request, NotificationCenter $notifications): void
    {
        $tareas = DB::table('project_tasks')->where('project_id', $proyecto->id)->whereNull('deleted_at');
        $total = (clone $tareas)->count();
        $completadas = (clone $tareas)->where('completed', true)->count();
        $avance = match ($proyecto->status) {
            'in_progress' => $total ? (int)round($completadas * 100 / $total) : 0,
            'completed' => 100,
            'cancelled' => (int)$proyecto->progress,
            default => 0,
        };
        if ((int)$proyecto->progress === $avance) return;

        DB::table('projects')->where('id', $proyecto->id)->update(['progress' => $avance, 'updated_at' => now()]);
        $updateId = DB::table('project_updates')->insertGetId([
            'project_id' => $proyecto->id, 'user_id' => $request->user()->id, 'status' => $proyecto->status,
            'progress' => $avance, 'start_date' => $proyecto->start_date, 'end_date' => $proyecto->end_date,
            'notes' => null, 'next_steps' => $proyecto->next_steps, 'created_at' => now(),
        ]);
        $notifications->send('proyecto', $proyecto->id, 'proyecto-actualizado:' . $updateId,
            'Avance del proyecto actualizado', $proyecto->title,
            $notifications->projectRecipients($proyecto->id), management: true, actor: $request->user()->id);
    }

    // La baja lógica conserva el historial de responsables y actualiza el denominador del avance.

    public function update(Request $request, ConsultasPresupuestos $budgetQueries, NotificationCenter $notifications)
    {
        abort_if($request->user()->esProfesionalInterno() && !$request->user()->puedeGestionarSynaux(), 403);
        $d = $request->validate([
            'id' => 'required|integer', 'status' => ['required', Rule::in(['pending', 'in_progress', 'completed', 'cancelled'])],
            'progress' => 'nullable|integer|min:0|max:100',
            'start_date' => 'nullable|required_with:end_date|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:10000', 'next_steps' => 'nullable|string|max:5000',
        ]);
        DB::transaction(function () use ($request, $d, $budgetQueries, $notifications) {
            $project = DB::table('projects')->where('id', $d['id'])->lockForUpdate()->firstOrFail();
            $gestion = $request->user()->puedeGestionarSynaux();
            $responsable = (int)$project->responsable_id === (int)$request->user()->id;
            $version = $gestion
                ? ['issuer_id' => null]
                : ($budgetQueries->quotes($request->user()->id, false, id: $project->accepted_budget_version_id)[0] ?? null);
            // El emisor conserva su facultad anterior solo mientras siga siendo el ejecutor principal.
            abort_unless($version && ($gestion || ($responsable && $version['issuer_id'] === $request->user()->id)), 403);
            // Con tareas, el avance sale del checklist; el campo manual sigue para proyectos anteriores sin tareas.
            $totalTareas = DB::table('project_tasks')->where('project_id', $project->id)->whereNull('deleted_at')->count();
            $tareasCompletadas = DB::table('project_tasks')->where('project_id', $project->id)
                ->whereNull('deleted_at')->where('completed', true)->count();
            if ($totalTareas > 0 && $d['status'] === 'completed' && $tareasCompletadas < $totalTareas) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => 'Completá todas las tareas del checklist antes de marcar el proyecto como completado.',
                ]);
            }
            if ($totalTareas === 0 && (($d['status'] === 'completed' && (int)($d['progress'] ?? 0) !== 100)
                    || ($d['status'] === 'pending' && (int)($d['progress'] ?? 0) !== 0))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'progress' => 'Usá 0% para pendiente y 100% para un proyecto completado.',
                ]);
            }
            if ($d['status'] === 'in_progress' && $project->status !== 'in_progress') {
                if (!$project->responsable_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'status' => 'Asigná a una persona responsable antes de iniciar el proyecto.',
                    ]);
                }
                $senaPendiente = DB::table('proyecto_pagos')->where('project_id', $project->id)
                    ->where('concepto', 'sena')->where('estado', '!=', 'confirmado')->exists();
                if ($senaPendiente) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'status' => 'Confirmá el pago del anticipo antes de iniciar el proyecto.',
                    ]);
                }
            }
            $avance = $totalTareas > 0
                ? match ($d['status']) {
                    'in_progress' => (int)round($tareasCompletadas * 100 / $totalTareas),
                    'completed' => 100,
                    'cancelled' => (int)$project->progress,
                    default => 0,
                }
                : (int)($d['progress'] ?? $project->progress);
            $values = [
                'start_date' => $project->start_date, 'end_date' => $project->end_date,
                'notes' => $project->notes, 'next_steps' => $project->next_steps,
                ...collect($d)->except('id')->all(),
            ];
            $values['progress'] = $avance;
            // Reenviar los mismos datos no duplica el historial.
            $changed = collect($values)->contains(fn($value, $key) => (string)$value !== (string)$project->$key);
            if ($changed) {
                DB::table('projects')->where('id', $project->id)->update([...$values, 'updated_at' => now()]);
                $updateId = DB::table('project_updates')->insertGetId([
                    ...$values, 'project_id' => $project->id, 'user_id' => $request->user()->id, 'created_at' => now(),
                ]);
                // Un cambio real genera un aviso a las otras partes; reenviar los mismos datos no lo duplica.
                $notifications->send('proyecto', $project->id, 'proyecto-actualizado:' . $updateId, 'Proyecto actualizado', $project->title,
                    $notifications->projectRecipients($project->id), management: true, actor: $request->user()->id);
            }
        });

        return back()->with('notice', 'Avance del proyecto actualizado.');
    }

    // El tipo se comprueba dentro de la transacción: colaborar habilita notas, pero nunca publicar al cliente.
    public function publicar(Request $request, NotificationCenter $notifications, int $id)
    {
        $datos = $request->validate([
            'publication_type' => ['required', Rule::in(['internal_note', 'client_update'])],
            'notes' => 'required|string|max:10000',
            'next_steps' => 'nullable|string|max:5000',
        ]);
        DB::transaction(function () use ($request, $notifications, $id, $datos) {
            $proyecto = DB::table('projects')->where('id', $id)->lockForUpdate()->firstOrFail();
            $actor = $request->user();
            $gestion = $actor->puedeGestionarSynaux();
            $principal = (int)$proyecto->responsable_id === (int)$actor->id;
            $colaborador = $actor->esProfesionalInterno() && DB::table('proyecto_colaboradores')
                ->where('project_id', $id)->where('user_id', $actor->id)->exists();
            abort_unless($gestion || $principal || ($colaborador && $datos['publication_type'] === 'internal_note'), 403);

            $publica = $datos['publication_type'] === 'client_update';
            $nota = trim($datos['notes']);
            $pasos = $publica ? ($datos['next_steps'] ?? $proyecto->next_steps) : null;
            $publicacionId = DB::table('project_updates')->insertGetId([
                'project_id' => $id, 'user_id' => $actor->id, 'publication_type' => $datos['publication_type'],
                'status' => $proyecto->status, 'progress' => $proyecto->progress,
                'start_date' => $proyecto->start_date, 'end_date' => $proyecto->end_date,
                'notes' => $nota, 'next_steps' => $pasos, 'created_at' => now(),
            ]);
            // Solo una comunicación pública actualiza el resumen que consulta el cliente.
            if ($publica) {
                DB::table('projects')->where('id', $id)->update([
                    'notes' => $nota, 'next_steps' => $pasos, 'updated_at' => now(),
                ]);
                $notifications->send('proyecto', $id, 'proyecto-actualizado:' . $publicacionId,
                    'Proyecto actualizado', $proyecto->title,
                    $notifications->projectRecipients($id), management: true, actor: $actor->id);
            }
        });
        return back()->with('notice', $datos['publication_type'] === 'internal_note'
            ? 'Nota interna guardada.' : 'Actualización publicada para el cliente.');
    }

    // Si hay checklist activo, su proporción completada es la fuente del avance visible del proyecto.

    public function completarTarea(Request $request, NotificationCenter $notifications, int $id, int $tarea)
    {
        $completada = false;
        DB::transaction(function () use ($request, $notifications, $id, $tarea, &$completada) {
            $proyecto = DB::table('projects')->where('id', $id)->lockForUpdate()->firstOrFail();
            $registro = DB::table('project_tasks')->where('project_id', $id)->where('id', $tarea)
                ->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
            $colaborador = $request->user()->esProfesionalInterno()
                && DB::table('proyecto_colaboradores')->where('project_id', $id)
                    ->where('user_id', $request->user()->id)->exists()
                && (int)$registro->assigned_to === (int)$request->user()->id;
            $principal = $request->user()->esProfesionalInterno()
                && (int)$proyecto->responsable_id === (int)$request->user()->id;
            abort_unless($request->user()->puedeGestionarSynaux()
                || $principal || $colaborador, 403);
            abort_unless($proyecto->status === 'in_progress', 409);
            $completada = !$registro->completed;
            DB::table('project_tasks')->where('id', $tarea)->update([
                'completed' => $completada, 'completed_by' => $completada ? $request->user()->id : null,
                'completed_at' => $completada ? now() : null, 'updated_at' => now(),
            ]);
            $this->sincronizarAvanceChecklist($proyecto, $request, $notifications);
        });
        return back()->with('notice', $completada ? 'Tarea completada.' : 'Tarea reabierta.');
    }

    // La misma regla autoriza a Gestión y al profesional responsable vigente.

    public function editarTarea(Request $request, AsignacionesProyecto $asignaciones, int $id, int $tarea)
    {
        abort_unless($request->user()->puedeGestionarSynaux() || $request->user()->esProfesionalInterno(), 403);
        $datos = $request->validate([
            'title' => 'required|string|max:180',
            'etapa' => ['required', 'string', Rule::in(['Planificación', 'Diseño', 'Desarrollo', 'Revisión', 'Entrega', 'Ejecución', 'Otros'])],
            'assigned_to' => 'present|nullable|integer|min:1',
            'priority' => ['sometimes', Rule::in(['baja', 'media', 'alta'])],
            'due_date' => 'sometimes|nullable|date_format:Y-m-d',
        ]);
        DB::transaction(function () use ($request, $asignaciones, $id, $tarea, $datos) {
            $proyecto = DB::table('projects')->where('id', $id)->lockForUpdate()->firstOrFail();
            $this->autorizarEdicion($request, $proyecto);
            abort_unless(in_array($proyecto->status, ['pending', 'in_progress'], true), 409);
            $registro = DB::table('project_tasks')->where('project_id', $id)->where('id', $tarea)
                ->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
            DB::table('project_tasks')->where('id', $tarea)->update([
                'title' => $datos['title'], 'etapa' => $datos['etapa'],
                ...array_intersect_key($datos, array_flip(['priority', 'due_date'])),
                'updated_at' => now(),
            ]);
            $asignaciones->asignarTarea($id, $tarea, $registro->assigned_to,
                $datos['assigned_to'] === null ? null : (int)$datos['assigned_to'], $request->user()->id);
        }, 3);
        return back()->with('notice', 'Tarea actualizada.');
    }

    // Cada avance se valida y conserva en una transacción; el cliente solo puede consultarlo.

    public function eliminarTarea(Request $request, NotificationCenter $notifications, int $id, int $tarea)
    {
        DB::transaction(function () use ($request, $notifications, $id, $tarea) {
            $proyecto = DB::table('projects')->where('id', $id)->lockForUpdate()->firstOrFail();
            $this->autorizarEdicion($request, $proyecto);
            abort_unless(in_array($proyecto->status, ['pending', 'in_progress'], true), 409);
            abort_unless(DB::table('project_tasks')->where('project_id', $id)->where('id', $tarea)
                ->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]), 404);
            $this->sincronizarAvanceChecklist($proyecto, $request, $notifications);
        }, 3);
        return back()->with('notice', 'Tarea eliminada del checklist.');
    }
}
