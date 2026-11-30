<?php

namespace App\Services\Projects;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ProjectQueries
{
    // Devuelve los proyectos asociados a versiones de presupuesto que la cuenta puede consultar.
    public function projects(array $quotes, ?int $id = null): array
    {
        $projects = DB::table('projects')->whereIn('accepted_budget_version_id', array_column($quotes, 'id'))
            ->when($id !== null, fn($query) => $query->where('id', $id))->orderByDesc('id')->get();
        // Las listas y la vista del cliente solo reciben publicaciones públicas desde la consulta.
        $updates = $this->consultarPublicaciones($projects->pluck('id')->all(), false);
        return $projects->map(fn($project) => [
            ...Arr::except((array)$project, ['supervisor_id', 'responsable_id']), 'updates' => ($updates[$project->id] ?? collect())->map(fn($update) => (array)$update)->all(),
        ])->all();
    }

    // El detalle autorizado de Gestión o del equipo incluye notas internas; el cliente nunca las recibe.
    public function publicaciones(int $proyectoId, bool $incluirInternas): array
    {
        return $this->consultarPublicaciones([$proyectoId], $incluirInternas)->get($proyectoId, collect())->all();
    }

    private function consultarPublicaciones(array $proyectos, bool $incluirInternas)
    {
        return DB::table('project_updates as actualizacion')
            ->leftJoin('users as autor', 'autor.id', '=', 'actualizacion.user_id')
            ->whereIn('actualizacion.project_id', $proyectos)
            ->when(!$incluirInternas, fn($consulta) => $consulta->where('actualizacion.publication_type', 'client_update'))
            ->orderByDesc('actualizacion.id')
            ->get(['actualizacion.id', 'actualizacion.project_id', 'actualizacion.status',
                'actualizacion.progress', 'actualizacion.start_date', 'actualizacion.end_date',
                'actualizacion.notes', 'actualizacion.next_steps', 'actualizacion.created_at',
                'actualizacion.publication_type', 'autor.name as author_name'])
            ->map(fn($publicacion) => (array)$publicacion)->groupBy('project_id');
    }

    // Una asignación concede la lectura del proyecto, con una selección acotada de sus campos operativos.
    public function asignados(int $usuario, ?int $proyecto = null): array
    {
        // El profesional consulta proyectos donde ejecuta o colabora; el historial no concede acceso.
        return DB::table('projects')->where(fn($consulta) => $consulta->where('responsable_id', $usuario)
            ->orWhereExists(fn($equipo) => $equipo->selectRaw('1')->from('proyecto_colaboradores')
                ->whereColumn('proyecto_colaboradores.project_id', 'projects.id')->where('user_id', $usuario)))
            ->when($proyecto !== null, fn($consulta) => $consulta->where('id', $proyecto))
            ->orderByDesc('id')->get(['id', 'title', 'status', 'progress', 'start_date', 'end_date',
                'next_steps', 'notes', 'created_at', 'accepted_budget_version_id'])
            ->map(fn($registro) => (array)$registro)->all();
    }

    // Relaciona al cliente registrado con proyectos de solicitudes, propuestas o presupuestos directos.
    public function forClient(int $clientId): LengthAwarePaginator
    {
        return DB::table('projects as project')
            ->join('budget_versions as version', 'version.id', '=', 'project.accepted_budget_version_id')
            ->join('budgets as budget', 'budget.id', '=', 'version.budget_id')
            ->leftJoin('proposals as proposal', 'proposal.id', '=', 'budget.proposal_id')
            ->leftJoin('project_requests as request', fn($join) => $join
                ->on('request.id', '=', DB::raw('COALESCE(budget.project_request_id, proposal.project_request_id)')))
            ->where(fn($query) => $query->where('budget.client_user_id', $clientId)->orWhere('request.user_id', $clientId))
            ->orderByDesc('project.id')
            ->paginate(15, ['project.id', 'project.title', 'project.status', 'project.progress']);
    }
}
