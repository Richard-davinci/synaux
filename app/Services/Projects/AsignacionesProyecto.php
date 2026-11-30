<?php

namespace App\Services\Projects;

use App\Models\Organizacion;
use App\Models\User;
use App\Services\Notifications\NotificationCenter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AsignacionesProyecto
{
    public function __construct(private NotificationCenter $avisos)
    {
    }

    // Solo los proyectos emitidos por Gestión pertenecen al recorrido interno de asignación.

    public function asignarTarea(int $proyectoId, int $tareaId, ?int $anteriorId, ?int $nuevoId, int $actorId): void
    {
        $this->validarIntegrante($proyectoId, $nuevoId);
        if ($anteriorId === $nuevoId) return;
        DB::table('project_tasks')->where('id', $tareaId)->where('project_id', $proyectoId)
            ->update(['assigned_to' => $nuevoId, 'updated_at' => now()]);
        DB::table('project_task_assignments')->insert([
            'project_id' => $proyectoId, 'task_id' => $tareaId,
            'previous_user_id' => $anteriorId, 'assigned_user_id' => $nuevoId,
            'previous_name' => $anteriorId ? DB::table('users')->where('id', $anteriorId)->value('name') : null,
            'assigned_name' => $nuevoId ? DB::table('users')->where('id', $nuevoId)->value('name') : null,
            'changed_by' => $actorId, 'created_at' => now(),
        ]);
    }

    // El formulario lista profesionales activos del equipo actual, sin exponer cuentas de otras organizaciones.

    public function validarIntegrante(int $proyectoId, ?int $usuarioId): void
    {
        if ($usuarioId === null) return;
        if (!collect($this->integrantes($proyectoId))->contains(fn($persona) => (int)$persona['id'] === $usuarioId)) {
            throw ValidationException::withMessages(['assigned_to' => 'Elegí a un integrante activo de este proyecto.']);
        }
    }

    // El seguimiento solo puede pasar a otra cuenta de Gestión activa de la misma organización.

    public function integrantes(int $proyectoId): array
    {
        $principal = DB::table('projects')->where('id', $proyectoId)->value('responsable_id');
        $ids = $this->colaboradores($proyectoId)->pluck('id')->all();
        $validos = $this->profesionales()->whereIn('users.id', $ids)->pluck('users.id')->all();
        if ($principal) {
            $usuario = User::find($principal);
            if ($usuario && !$usuario->activacion_pendiente
                && ($usuario->puedeGestionarSynaux() || $usuario->esProfesionalInterno())) $validos[] = $principal;
        }
        return DB::table('users')->whereIn('id', array_unique($validos))->where('activacion_pendiente', false)
            ->orderBy('name')->get(['id', 'name', 'foto_perfil', 'updated_at'])
            ->map(fn($persona) => [
                'id' => $persona->id, 'name' => $persona->name,
                'foto' => $persona->foto_perfil ? "/proyectos/$proyectoId/integrantes/$persona->id/foto?v=" . strtotime($persona->updated_at) : null,
            ])->all();
    }

    // El equipo activo se lee por proyecto; las bajas y reasignaciones permanecen en el historial existente.

    public function colaboradores(int $proyectoId)
    {
        return DB::table('proyecto_colaboradores as equipo')->join('users', 'users.id', '=', 'equipo.user_id')
            ->where('equipo.project_id', $proyectoId)->orderBy('users.name')->get(['users.id', 'users.name']);
    }

    // La lista de candidatos reúne al ejecutor principal y a los colaboradores activos sin repetir personas.

    public function profesionales()
    {
        return Organizacion::principal()->miembros()->wherePivot('rol', 'profesional')
            ->where('users.activacion_pendiente', false);
    }

    // Un ID enviado directamente solo se acepta si integra ahora el equipo de ese proyecto.

    public function guardar(User $actor, int $proyectoId, int $responsableId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);

        DB::transaction(function () use ($actor, $proyectoId, $responsableId) {
            [$proyecto, $presupuesto] = $this->editable($proyectoId);
            if ($responsableId !== (int)$actor->id
                && !$this->profesionales()->where('users.id', $responsableId)->lockForUpdate()->first(['users.id'])) {
                throw ValidationException::withMessages(['responsable_id' => 'Elegí a un profesional interno con cuenta activa.']);
            }
            if ((int)$proyecto->responsable_id === $responsableId) return;

            if ($proyecto->responsable_id) {
                $this->liberarTareasPendientes($proyectoId, (int)$proyecto->responsable_id, $actor->id);
            }

            // Al promover a un colaborador, se retira su vínculo secundario en la misma transacción.
            if (DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)->where('user_id', $responsableId)->delete()) {
                $this->registrar($proyectoId, $responsableId, $actor->id, 'colaborador', 'desvinculado');
            }

            DB::table('projects')->where('id', $proyectoId)->update([
                'supervisor_id' => $proyecto->supervisor_id ?? $this->supervisor($presupuesto) ?? $actor->id,
                'responsable_id' => $responsableId, 'updated_at' => now(),
            ]);
            $cambio = $this->registrar($proyectoId, $responsableId, $actor->id, 'ejecucion', 'asignado');
            $this->avisos->send('proyecto', $proyectoId, 'proyecto-asignado:' . $cambio,
                'Proyecto asignado', $proyecto->title, [$responsableId], actor: $actor->id);
        }, 3);
    }

    // La asignación actual y su transición histórica se guardan dentro de la transacción de la tarea.

    private function editable(int $proyectoId, string $campo = 'responsable_id'): array
    {
        $proyecto = DB::table('projects')->where('id', $proyectoId)->lockForUpdate()->firstOrFail();
        $presupuesto = $this->presupuestoInterno($proyecto->accepted_budget_version_id);
        abort_unless($presupuesto, 404);
        if (!in_array($proyecto->status, ['pending', 'in_progress'], true)) {
            throw ValidationException::withMessages([$campo => 'El proyecto ya está cerrado.']);
        }
        return [$proyecto, $presupuesto];
    }

    // La baja de un integrante libera solo sus tareas pendientes; las terminadas conservan su autoría.

    public function presupuestoInterno(int $version): ?object
    {
        return DB::table('budget_versions as v')->join('budgets as b', 'b.id', '=', 'v.budget_id')
            ->where('v.id', $version)->whereNull('b.proposal_id')->first(['b.professional_profile_id']);
    }

    // Los proyectos históricos pueden recuperar como supervisor al emisor de su presupuesto.

    private function liberarTareasPendientes(int $proyectoId, int $usuarioId, int $actorId): void
    {
        $ids = DB::table('project_tasks')->where('project_id', $proyectoId)->where('assigned_to', $usuarioId)
            ->where('completed', false)->whereNull('deleted_at')->pluck('id');
        foreach ($ids as $tareaId) {
            DB::table('project_tasks')->where('id', $tareaId)->update(['assigned_to' => null, 'updated_at' => now()]);
            DB::table('project_task_assignments')->insert([
                'project_id' => $proyectoId, 'task_id' => $tareaId,
                'previous_user_id' => $usuarioId, 'assigned_user_id' => null,
                'previous_name' => DB::table('users')->where('id', $usuarioId)->value('name'),
                'assigned_name' => null,
                'changed_by' => $actorId, 'created_at' => now(),
            ]);
        }
    }

    // El bloqueo del proyecto serializa reasignaciones y el aviso se envía una vez por cambio.

    private function registrar(int $proyectoId, int $personaId, int $actorId, string $tipo, string $accion): int
    {
        return DB::table('proyecto_asignaciones')->insertGetId([
            'project_id' => $proyectoId, 'responsable_id' => $personaId, 'asignado_por' => $actorId,
            'tipo' => $tipo, 'accion' => $accion, 'created_at' => now(),
        ]);
    }

    // Reasignar seguimiento no cambia al responsable principal ni la capacidad global de Gestión.

    public function supervisor(?object $presupuesto): ?int
    {
        return $presupuesto?->professional_profile_id
            ? DB::table('professional_profiles')->where('id', $presupuesto->professional_profile_id)->value('user_id')
            : null;
    }

    // Quitar al ejecutor se permite solo antes del inicio; el proyecto iniciado conserva siempre a una persona principal.

    public function guardarSeguimiento(User $actor, int $proyectoId, int $gestorId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId, $gestorId) {
            [$proyecto] = $this->editable($proyectoId, 'supervisor_id');
            if (!$this->gestores()->where('users.id', $gestorId)->first(['users.id'])) {
                throw ValidationException::withMessages(['supervisor_id' => 'Elegí una persona activa de Gestión.']);
            }
            if ((int)$proyecto->supervisor_id === $gestorId) return;
            DB::table('projects')->where('id', $proyectoId)->update(['supervisor_id' => $gestorId, 'updated_at' => now()]);
            $cambio = $this->registrar($proyectoId, $gestorId, $actor->id, 'seguimiento', 'asignado');
            $this->avisos->send('proyecto', $proyectoId, 'seguimiento-asignado:' . $cambio,
                'Seguimiento de proyecto asignado', $proyecto->title, [$gestorId], actor: $actor->id);
        }, 3);
    }

    // Agregar un colaborador exige una cuenta profesional activa y evita repetir al responsable principal.

    public function gestores()
    {
        return Organizacion::principal()->miembros()->wherePivotIn('rol', ['administrador', 'supervisor'])
            ->where('users.activacion_pendiente', false);
    }

    // La sustitución es atómica: una selección inválida deja intacto el colaborador anterior.

    public function quitarResponsable(User $actor, int $proyectoId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId) {
            [$proyecto] = $this->editable($proyectoId);
            if ($proyecto->status !== 'pending') {
                throw ValidationException::withMessages(['responsable_id' => 'Reasigná antes de quitar al responsable de un proyecto iniciado.']);
            }
            if (!$proyecto->responsable_id) return;
            $this->liberarTareasPendientes($proyectoId, (int)$proyecto->responsable_id, $actor->id);
            DB::table('projects')->where('id', $proyectoId)->update(['responsable_id' => null, 'updated_at' => now()]);
            $this->registrar($proyectoId, (int)$proyecto->responsable_id, $actor->id, 'ejecucion', 'desvinculado');
        }, 3);
    }

    // La baja retira el acceso inmediato al proyecto y conserva el evento anterior en el historial.

    public function agregarColaborador(User $actor, int $proyectoId, int $profesionalId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId, $profesionalId) {
            [$proyecto] = $this->editable($proyectoId, 'equipo');
            $this->validarColaborador($proyecto, $profesionalId);
            if (DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)->where('user_id', $profesionalId)->exists()) {
                throw ValidationException::withMessages(['user_id' => 'Este profesional ya integra el proyecto.']);
            }
            DB::table('proyecto_colaboradores')->insert([
                'project_id' => $proyectoId, 'user_id' => $profesionalId, 'asignado_por' => $actor->id, 'created_at' => now(),
            ]);
            $cambio = $this->registrar($proyectoId, $profesionalId, $actor->id, 'colaborador', 'asignado');
            $this->avisos->send('proyecto', $proyectoId, 'colaborador-asignado:' . $cambio,
                'Te sumaron a un proyecto', $proyecto->title, [$profesionalId], actor: $actor->id);
        }, 3);
    }

    private function validarColaborador(object $proyecto, int $profesionalId): void
    {
        if ((int)$proyecto->responsable_id === $profesionalId ||
            !$this->profesionales()->where('users.id', $profesionalId)->first(['users.id'])) {
            throw ValidationException::withMessages(['user_id' => 'Elegí a otro profesional interno con cuenta activa.']);
        }
    }

    public function reemplazarColaborador(User $actor, int $proyectoId, int $anteriorId, int $nuevoId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId, $anteriorId, $nuevoId) {
            [$proyecto] = $this->editable($proyectoId, 'equipo');
            abort_unless(DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)
                ->where('user_id', $anteriorId)->exists(), 404);
            if ($anteriorId === $nuevoId) return;
            $this->validarColaborador($proyecto, $nuevoId);
            if (DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)->where('user_id', $nuevoId)->exists()) {
                throw ValidationException::withMessages(['user_id' => 'Este profesional ya integra el proyecto.']);
            }
            DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)->where('user_id', $anteriorId)->delete();
            $this->liberarTareasPendientes($proyectoId, $anteriorId, $actor->id);
            $this->registrar($proyectoId, $anteriorId, $actor->id, 'colaborador', 'desvinculado');
            DB::table('proyecto_colaboradores')->insert([
                'project_id' => $proyectoId, 'user_id' => $nuevoId, 'asignado_por' => $actor->id, 'created_at' => now(),
            ]);
            $cambio = $this->registrar($proyectoId, $nuevoId, $actor->id, 'colaborador', 'asignado');
            $this->avisos->send('proyecto', $proyectoId, 'colaborador-asignado:' . $cambio,
                'Te sumaron a un proyecto', $proyecto->title, [$nuevoId], actor: $actor->id);
        }, 3);
    }

    public function quitarColaborador(User $actor, int $proyectoId, int $profesionalId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId, $profesionalId) {
            $this->editable($proyectoId, 'equipo');
            abort_unless(DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)
                ->where('user_id', $profesionalId)->delete(), 404);
            $this->liberarTareasPendientes($proyectoId, $profesionalId, $actor->id);
            $this->registrar($proyectoId, $profesionalId, $actor->id, 'colaborador', 'desvinculado');
        }, 3);
    }
}
