<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ModoCobro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdicionalCompartidoController extends Controller
{
    // Comprueba el esquema pendiente y el permiso antes de tocar el catálogo central.
    public function save(Request $request, PreciosCatalogo $catalogo)
    {
        $this->autorizar($request);
        $data = $request->validate([
            'id' => 'nullable|integer|exists:shared_components,id',
            'name' => 'required|string|max:255', 'description' => 'required|string|max:10000',
            'unit_code' => 'required|string|max:32', 'modo_cobro' => ['required', Rule::enum(ModoCobro::class)],
            'active' => 'required|boolean',
            'modalidad_precio' => ['sometimes', Rule::in(['tarifario', 'cotizacion'])],
            'tipo_importe' => ['sometimes', Rule::in(['importe', 'porcentaje'])],
            'porcentaje' => 'sometimes|nullable|numeric|decimal:0,2|min:0|max:100',
        ]);

        DB::transaction(function () use ($data, $catalogo) {
            $catalogo->bloquearVersiones();
            if ($data['id'] ?? null) {
                DB::table('shared_components')->where('id', $data['id'])->lockForUpdate()->firstOrFail();
                DB::table('shared_components')->where('id', $data['id'])->update([
                    'name' => $data['name'], 'description' => $data['description'], 'unit_code' => $data['unit_code'],
                    'modo_cobro' => $data['modo_cobro'], 'active' => $data['active'], 'updated_at' => now(),
                ]);
                if (isset($data['modalidad_precio'])) $catalogo->guardarModalidad($data['id'], true, $data['modalidad_precio'], $data);
                return;
            }

            $base = Str::slug($data['name']) ?: 'adicional';
            $slug = $base;
            for ($sufijo = 2; DB::table('shared_components')->where('slug', $slug)->exists(); $sufijo++) $slug = $base . '-' . $sufijo;
            $id = DB::table('shared_components')->insertGetId([
                'name' => $data['name'], 'slug' => $slug, 'description' => $data['description'],
                'unit_code' => $data['unit_code'], 'modo_cobro' => $data['modo_cobro'],
                'active' => $data['active'], 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (isset($data['modalidad_precio'])) $catalogo->guardarModalidad($id, true, $data['modalidad_precio'], $data);
        }, 3);

        return redirect('/admin/adicionales-compartidos')->with('notice', 'Adicional compartido guardado.');
    }

    // Guarda la definición central sin reemplazar el identificador estable de conceptos existentes.

    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        abort_unless(Schema::hasTable('shared_components') && Schema::hasColumn('service_components', 'shared_component_id'), 503,
            'La migración de adicionales compartidos todavía está pendiente de aplicación.');
    }

    // El borrado central solo se permite cuando ningún servicio ni versión de precio conserva el concepto.
    public function eliminar(Request $request, int $shared)
    {
        $this->autorizar($request);
        DB::transaction(function () use ($shared) {
            $concepto = DB::table('shared_components')->where('id', $shared)->lockForUpdate()->firstOrFail();
            $vinculos = DB::table('service_components')->where('shared_component_id', $shared)->exists();
            $precios = Schema::hasTable('shared_component_prices') && DB::table('shared_component_prices')->where('shared_component_id', $shared)->exists();
            if ($vinculos || $precios) {
                throw ValidationException::withMessages(['eliminar' => 'No se puede eliminar porque el adicional tiene servicios vinculados o precios históricos.']);
            }
            DB::table('shared_components')->where('id', $concepto->id)->delete();
        }, 3);

        return back()->with('notice', 'Adicional compartido eliminado.');
    }

    // El precio central siempre crea una versión nueva para conservar las referencias económicas anteriores.

    public function savePrice(Request $request, int $shared, PreciosCatalogo $catalogo)
    {
        $this->autorizar($request);
        $data = $request->validate([
            'price_min' => 'nullable|numeric|decimal:0,2|min:0|max:100000000',
            'price_max' => 'nullable|numeric|decimal:0,2|min:0|max:100000000',
        ]);
        if (array_key_exists('price_min', $data) !== array_key_exists('price_max', $data)
            || (($data['price_min'] ?? null) === null) !== (($data['price_max'] ?? null) === null)) {
            throw ValidationException::withMessages(['price_max' => 'Completá los dos importes o dejalos vacíos para quitar el precio vigente.']);
        }

        DB::transaction(function () use ($catalogo, $shared, $data) {
            $catalogo->bloquearVersiones();
            DB::table('shared_components')->where('id', $shared)->lockForUpdate()->firstOrFail();
            $catalogo->guardarPrecioCompartido($shared,
                isset($data['price_min']) ? (float)$data['price_min'] : null,
                isset($data['price_max']) ? (float)$data['price_max'] : null);
        }, 3);

        return redirect('/admin/adicionales-compartidos')->with('notice', 'Precio compartido versionado.');
    }

    // Vincula un adaptador local a la identidad central, sin copiar precios ni convertir conceptos existentes.
    public function link(Request $request, int $service, int $shared)
    {
        $this->autorizar($request);
        DB::transaction(function () use ($service, $shared) {
            $servicio = DB::table('services')->where('id', $service)->lockForUpdate()->firstOrFail();
            $concepto = DB::table('shared_components')->where('id', $shared)->where('active', 1)->lockForUpdate()->firstOrFail();
            $existente = DB::table('service_components')->where('service_id', $servicio->id)
                ->where('shared_component_id', $concepto->id)->first();
            if ($existente) {
                if ($existente->active) throw ValidationException::withMessages(['shared_component_id' => 'Este adicional ya está vinculado al servicio.']);
                DB::table('service_components')->where('id', $existente->id)->update(['active' => true]);
                return;
            }

            $slug = 'compartido-' . $concepto->id . '-' . $concepto->slug;
            DB::table('service_components')->insert([
                'service_id' => $servicio->id, 'shared_component_id' => $concepto->id,
                'name' => $concepto->name, 'slug' => Str::limit($slug, 150, ''), 'description' => $concepto->description,
                'unit_code' => $concepto->unit_code, 'modo_cobro' => $concepto->modo_cobro,
                'active' => true, 'is_default' => false, 'default_quantity' => 1,
            ]);
        }, 3);

        return redirect("/admin/servicios/$service/editar?config=precios")->with('notice', 'Adicional compartido vinculado al servicio.');
    }

    // El vínculo queda inactivo para que los snapshots sigan apuntando a una fila estable.
    public function unlink(Request $request, int $service, int $shared)
    {
        $this->autorizar($request);
        DB::transaction(function () use ($service, $shared) {
            $vinculo = DB::table('service_components')->where('service_id', $service)
                ->where('shared_component_id', $shared)->lockForUpdate()->firstOrFail();
            $reglas = DB::table('estimation_rules')->where('service_component_id', $vinculo->id)->where('active', 1)->count();
            $cantidades = DB::table('estimator_questions')->where('quantity_component_id', $vinculo->id)->where('active', 1)->count();
            $referenciasAlternativas = Schema::hasTable('option_components')
                ? DB::table('option_components')->where('service_component_id', $vinculo->id)->count() : 0;
            $combinadas = Schema::hasTable('reglas_combinadas') ? DB::table('reglas_combinadas')->where('service_component_id', $vinculo->id)->where('active', 1)->count() : 0;
            if ($reglas + $cantidades + $referenciasAlternativas + $combinadas > 0) {
                throw ValidationException::withMessages(['shared_component_id' =>
                    "No se puede desvincular: tiene $combinadas reglas combinadas, $reglas reglas individuales, $cantidades preguntas de cantidad y $referenciasAlternativas asociaciones adicionales. Retirá esas referencias primero."]);
            }
            DB::table('service_components')->where('id', $vinculo->id)->update(['active' => false]);
        }, 3);

        return redirect("/admin/servicios/$service/editar?config=precios")->with('notice', 'Adicional compartido desvinculado de este servicio.');
    }
}
