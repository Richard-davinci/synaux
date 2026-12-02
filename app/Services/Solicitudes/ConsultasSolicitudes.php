<?php

namespace App\Services\Solicitudes;

use App\Services\Catalog\EconomiaEstimada;
use Illuminate\Support\Facades\DB;

class ConsultasSolicitudes
{
    // Filtra solicitudes por propiedad, publicación o permisos internos antes de preparar sus datos.
    public function requests(?int $owner, bool $management = false, bool $public = false, ?array $only = null): array
    {
        $solicitudes = DB::table('project_requests as r')->leftJoin('services as s', 's.id', '=', 'r.service_id')
            ->leftJoin('estimates as e', fn($join) => $join->on('e.id', '=', 'r.estimate_id')
                ->on('e.user_id', '=', 'r.user_id')->on('e.service_id', '=', 'r.service_id'))
            ->join('users as contact_owner', 'contact_owner.id', '=', 'r.user_id')
            ->when($only !== null, fn($q) => $q->whereIn('r.id', $only))
            ->when($public, fn($q) => $q->where('r.visibility', 'public')->where('r.status', 'open'))
            ->when(!$public && !$management, fn($q) => $q->where('r.user_id', $owner))
            // Los borradores pertenecen al cliente hasta que se envía el pedido.
            ->when($management, fn($q) => $q->where(fn($drafts) => $drafts->where('r.status', '!=', 'draft')->orWhere('r.user_id', $owner)))
            ->orderByDesc('r.created_at')->select('r.*', DB::raw('COALESCE(s.name, r.service_name_snapshot) as service_name'),
                DB::raw("COALESCE(NULLIF(s.summary, ''), s.description) as service_description"),
                DB::raw('COALESCE(s.slug, r.service_slug_snapshot) as service_slug'), 'contact_owner.name as contact_name', 'contact_owner.email as contact_email',
                'e.price_min as estimate_min', 'e.price_max as estimate_max', 'e.currency_snapshot as estimate_currency', 'e.tariff_version_id',
                'e.base_min_snapshot', 'e.base_max_snapshot', 'e.items_snapshot as estimate_items')->get();
        $idsAdicionales = $solicitudes->flatMap(fn($r) => array_column(json_decode($r->requested_services ?? '[]', true) ?: [], 'service_id'))
            ->unique()->values();
        $descripcionesAdicionales = $idsAdicionales->isEmpty() ? collect() : DB::table('services')->whereIn('id', $idsAdicionales)
            ->get(['id', 'summary', 'description'])->keyBy('id');

        return $solicitudes->map(function ($r) use ($public, $descripcionesAdicionales) {
                $base = ['id' => $r->id, 'title' => $r->title, 'description' => $r->description,
                    'service_id' => $r->service_id, 'service_name' => $r->service_name, 'service_slug' => $r->service_slug,
                    'service_description' => $r->service_description,
                    'visibility' => $r->visibility, 'status' => $r->status, 'category' => $r->category,
                    'skills' => json_decode($r->skills ?? '[]', true), 'budget_reference' => $r->budget_reference,
                    'desired_deadline' => $r->desired_deadline, 'published_at' => $r->published_at, 'created_at' => $r->created_at,
                    'proposal_count' => DB::table('proposals')->where('project_request_id', $r->id)->count()];

                $estimateSnapshot = json_decode($r->estimate_snapshot ?? 'null', true) ?? [];
                $estimateMin = $r->estimate_min ?? ($estimateSnapshot['price_min'] ?? null);
                $estimateMax = $r->estimate_max ?? ($estimateSnapshot['price_max'] ?? null);
                $baseMin = $r->base_min_snapshot ?? ($estimateSnapshot['base_min'] ?? null);
                $baseMax = $r->base_max_snapshot ?? ($estimateSnapshot['base_max'] ?? null);
                $estimateItems = $r->estimate_items ? json_decode($r->estimate_items, true) : ($estimateSnapshot['items'] ?? []);
                $moneda = $r->estimate_currency ?? ($estimateSnapshot['currency'] ?? null);
                $additional = array_map(function ($item) use ($descripcionesAdicionales) {
                    $service = $descripcionesAdicionales->get($item['service_id'] ?? null);
                    return [...$item, 'service_description' => trim((string)($service?->summary ?: $service?->description ?: ''))];
                }, json_decode($r->requested_services ?? '[]', true) ?: []);

                return $public ? $base : [...$base, 'user_id' => $r->user_id, 'estimate_id' => $r->estimate_id,
                    'pricing_reference' => $estimateMin === null ? null : [
                        'min' => $estimateMin, 'max' => $estimateMax ?? $estimateMin,
                        'currency' => $moneda,
                    ],
                    'pricing_partial' => $estimateMin === null ? EconomiaEstimada::referenciaParcial($baseMin, $baseMax, $estimateItems, $moneda) : null,
                    'tariff_version_id' => $r->tariff_version_id ?? ($estimateSnapshot['tariff_version_id'] ?? null),
                    'pricing_breakdown' => $baseMin === null && !$estimateItems ? null : [
                        'base_min' => $baseMin, 'base_max' => $baseMax,
                        'items' => $estimateItems,
                        'currency' => $moneda,
                        'tariff_version_id' => $r->tariff_version_id ?? ($estimateSnapshot['tariff_version_id'] ?? null),
                        'ccl_rate' => $estimateSnapshot['ccl_rate'] ?? null,
                        'ccl_source' => $estimateSnapshot['ccl_source'] ?? null,
                    ],
                    // Las solicitudes antiguas sin instantánea usan el mismo contacto que el documento formal.
                    'contact' => json_decode($r->contact_snapshot ?? 'null', true) ?? ['name' => $r->contact_name, 'email' => $r->contact_email], 'additional_services' => $additional,
                    'reviewed_at' => $r->reviewed_at, 'answers' => json_decode($r->answers_snapshot ?? '[]', true)];
            })->all();
    }
}
