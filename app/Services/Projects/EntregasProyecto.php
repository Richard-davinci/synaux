<?php

namespace App\Services\Projects;

use App\Models\User;
use App\Services\Presupuestos\ConsultasPresupuestos;
use Illuminate\Support\Facades\DB;

class EntregasProyecto
{
    public function __construct(private ConsultasPresupuestos $presupuestos)
    {
    }

    // El nivel se decide con el equipo vigente o con la titularidad del presupuesto aceptado.
    public function nivel(User $actor, int $proyectoId): string
    {
        $proyecto = DB::table('projects')->where('id', $proyectoId)->firstOrFail();
        if ($actor->puedeGestionarSynaux()) return 'gestion';
        if ((int)$proyecto->responsable_id === (int)$actor->id) return 'principal';
        if ($actor->esProfesionalInterno() && DB::table('proyecto_colaboradores')
                ->where('project_id', $proyectoId)->where('user_id', $actor->id)->exists()) return 'colaborador';

        $presupuesto = $this->presupuestos->quotes($actor->id, false, id: $proyecto->accepted_budget_version_id)[0] ?? null;
        if ($presupuesto && (int)($presupuesto['request_owner'] ?? $presupuesto['client_user_id']) === (int)$actor->id) {
            return 'cliente';
        }
        abort(404);
    }

    public function puedeEditar(string $nivel): bool
    {
        return in_array($nivel, ['gestion', 'principal'], true);
    }

    // El listado no entrega rutas privadas. Cliente y colaborador solo reciben versiones presentadas.
    public function listar(int $proyectoId, string $nivel): array
    {
        $registros = DB::table('project_deliveries as entrega')
            ->leftJoin('users as autor', 'autor.id', '=', 'entrega.created_by')
            ->leftJoin('users as presentador', 'presentador.id', '=', 'entrega.presented_by')
            ->where('entrega.project_id', $proyectoId)
            ->when(!$this->puedeEditar($nivel), fn($consulta) => $consulta->where('entrega.status', 'presented'))
            ->orderByDesc('entrega.id')
            ->get(['entrega.id', 'entrega.project_id', 'entrega.root_delivery_id', 'entrega.previous_delivery_id',
                'entrega.version', 'entrega.title', 'entrega.description', 'entrega.links', 'entrega.status',
                'entrega.created_at', 'entrega.updated_at', 'entrega.presented_at',
                'autor.name as author_name', 'presentador.name as presenter_name']);
        $archivos = DB::table('project_delivery_files')->whereIn('delivery_id', $registros->pluck('id'))
            ->orderBy('id')->get(['id', 'delivery_id', 'original_name', 'mime_type', 'size'])
            ->groupBy('delivery_id');

        return $registros->map(function ($entrega) use ($archivos) {
            $fila = (array)$entrega;
            $fila['links'] = json_decode($entrega->links ?: '[]', true) ?: [];
            $fila['files'] = ($archivos[$entrega->id] ?? collect())->map(fn($archivo) => (array)$archivo)->all();
            return $fila;
        })->all();
    }
}
