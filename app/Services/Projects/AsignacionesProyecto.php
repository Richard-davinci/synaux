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
    public function presupuestoInterno(int $version): ?object
    {
        return DB::table('budget_versions as v')->join('budgets as b', 'b.id', '=', 'v.budget_id')
            ->where('v.id', $version)->whereNull('b.proposal_id')->first(['b.professional_profile_id']);
    }

    // El formulario lista profesionales activos del equipo actual, sin exponer cuentas de otras organizaciones.
    public function profesionales()
    {
        return Organizacion::principal()->miembros()->wherePivot('rol', 'profesional')
            ->where('users.activacion_pendiente', false);
    }

    // El seguimiento solo puede pasar a otra cuenta de Gestión activa de la misma organización.
    public function gestores()
    {
        return Organizacion::principal()->miembros()->wherePivotIn('rol', ['administrador', 'supervisor'])
            ->where('users.activacion_pendiente', false);
    }

    // El equipo activo se lee por proyecto; las bajas y reasignaciones permanecen en el historial existente.
    public function colaboradores(int $proyectoId)
    {
        return DB::table('proyecto_colaboradores as equipo')->join('users', 'users.id', '=', 'equipo.user_id')
            ->where('equipo.project_id', $proyectoId)->orderBy('users.name')->get(['users.id', 'users.name']);
    }

    // Los proyectos históricos pueden recuperar como supervisor al emisor de su presupuesto.
    public function supervisor(?object $presupuesto): ?int
    {
        return $presupuesto?->professional_profile_id
            ? DB::table('professional_profiles')->where('id', $presupuesto->professional_profile_id)->value('user_id')
            : null;
    }

    // El bloqueo del proyecto serializa reasignaciones y el aviso se envía una vez por cambio.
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

    // Reasignar seguimiento no cambia al responsable principal ni la capacidad global de Gestión.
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

    // Quitar al ejecutor se permite solo antes del inicio; el proyecto iniciado conserva siempre a una persona principal.
    public function quitarResponsable(User $actor, int $proyectoId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId) {
            [$proyecto] = $this->editable($proyectoId);
            if ($proyecto->status !== 'pending') {
                throw ValidationException::withMessages(['responsable_id' => 'Reasigná antes de quitar al responsable de un proyecto iniciado.']);
            }
            if (!$proyecto->responsable_id) return;
            DB::table('projects')->where('id', $proyectoId)->update(['responsable_id' => null, 'updated_at' => now()]);
            $this->registrar($proyectoId, (int)$proyecto->responsable_id, $actor->id, 'ejecucion', 'desvinculado');
        }, 3);
    }

    // Agregar un colaborador exige una cuenta profesional activa y evita repetir al responsable principal.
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

    // La sustitución es atómica: una selección inválida deja intacto el colaborador anterior.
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
            $this->registrar($proyectoId, $anteriorId, $actor->id, 'colaborador', 'desvinculado');
            DB::table('proyecto_colaboradores')->insert([
                'project_id' => $proyectoId, 'user_id' => $nuevoId, 'asignado_por' => $actor->id, 'created_at' => now(),
            ]);
            $cambio = $this->registrar($proyectoId, $nuevoId, $actor->id, 'colaborador', 'asignado');
            $this->avisos->send('proyecto', $proyectoId, 'colaborador-asignado:' . $cambio,
                'Te sumaron a un proyecto', $proyecto->title, [$nuevoId], actor: $actor->id);
        }, 3);
    }

    // La baja retira el acceso inmediato al proyecto y conserva el evento anterior en el historial.
    public function quitarColaborador(User $actor, int $proyectoId, int $profesionalId): void
    {
        abort_unless($actor->puedeGestionarSynaux(), 403);
        DB::transaction(function () use ($actor, $proyectoId, $profesionalId) {
            $this->editable($proyectoId, 'equipo');
            abort_unless(DB::table('proyecto_colaboradores')->where('project_id', $proyectoId)
                ->where('user_id', $profesionalId)->delete(), 404);
            $this->registrar($proyectoId, $profesionalId, $actor->id, 'colaborador', 'desvinculado');
        }, 3);
    }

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

    private function validarColaborador(object $proyecto, int $profesionalId): void
    {
        if ((int)$proyecto->responsable_id === $profesionalId ||
            !$this->profesionales()->where('users.id', $profesionalId)->first(['users.id'])) {
            throw ValidationException::withMessages(['user_id' => 'Elegí a otro profesional interno con cuenta activa.']);
        }
    }

    private function registrar(int $proyectoId, int $personaId, int $actorId, string $tipo, string $accion): int
    {
        return DB::table('proyecto_asignaciones')->insertGetId([
            'project_id' => $proyectoId, 'responsable_id' => $personaId, 'asignado_por' => $actorId,
            'tipo' => $tipo, 'accion' => $accion, 'created_at' => now(),
        ]);
    }
}
