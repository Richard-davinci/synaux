<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ModoCobro;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Catalog\TipoCliente;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Guarda servicios, categorías y las preguntas, componentes y reglas vinculados al catálogo.
class CatalogConfigurationController extends Controller
{
    // Solo Administración puede sustituir la selección completa que se muestra en Inicio.
    public function saveFeatured(Request $request, ServiceCatalog $catalog)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);

        $data = $request->validate([
            'service_ids' => ['present', 'array', 'list', 'max:' . ServiceCatalog::FEATURED_LIMIT],
            'service_ids.*' => ['integer', 'distinct'],
        ], [
            'service_ids.max' => 'Podés destacar hasta tres servicios.',
            'service_ids.*.distinct' => 'Elegí servicios distintos.',
        ]);

        $catalog->saveFeaturedServices(array_map('intval', $data['service_ids']));

        return back()->with('notice', 'Servicios destacados del Inicio actualizados.');
    }

    // Los vínculos históricos y de configuración impiden el borrado, incluso si están inactivos.
    public function eliminar(Request $request, string $resource, int $id)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);

        $esServicio = $resource === 'servicios';
        $esConcepto = $resource === 'componentes';
        $tabla = $esServicio ? 'services' : ($esConcepto ? 'service_components' : 'service_categories');
        $relaciones = $esServicio ? [
            ['service_components', 'service_id', 'conceptos de estimación'],
            ['estimator_questions', 'service_id', 'preguntas'],
            ['preguntas_desvinculadas_servicio', 'service_id', 'preguntas desvinculadas'],
            ['option_services', 'service_id', 'opciones de estimación'],
            ['service_prices', 'service_id', 'tarifarios'],
            ['professional_services', 'service_id', 'perfiles profesionales'],
            ['portfolio_projects', 'service_id', 'trabajos de portfolio'],
            ['estimates', 'service_id', 'estimaciones'],
            ['project_requests', 'service_id', 'solicitudes'],
            ['budgets', 'direct_service_id', 'presupuestos'],
        ] : ($esConcepto ? [
            ['component_prices', 'service_component_id', 'precios históricos'],
            ['estimate_items', 'service_component_id', 'estimaciones históricas'],
            ['estimation_rules', 'service_component_id', 'reglas de respuestas'],
            ['option_components', 'service_component_id', 'opciones'],
            ['estimator_questions', 'quantity_component_id', 'preguntas de cantidad'],
            ['professional_capabilities', 'service_component_id', 'perfiles profesionales'],
            ['reglas_combinadas', 'service_component_id', 'reglas combinadas'],
        ] : [['services', 'service_category_id', 'servicios']]);

        try {
            DB::transaction(function () use ($tabla, $id, $relaciones, $esServicio, $esConcepto, $request) {
                $registro = DB::table($tabla)->where('id', $id);
                $fila = $registro->lockForUpdate()->firstOrFail();
                if ($esServicio && Schema::hasTable('projects') && Schema::hasTable('budget_versions') && Schema::hasTable('budgets')
                    && DB::table('projects as p')->join('budget_versions as v', 'v.id', '=', 'p.accepted_budget_version_id')
                        ->join('budgets as b', 'b.id', '=', 'v.budget_id')->where('b.direct_service_id', $id)
                        ->whereNotIn('p.status', ['completed', 'cancelled'])->exists()) {
                    throw ValidationException::withMessages(['eliminar_catalogo' => 'El servicio tiene proyectos pendientes.']);
                }
                if ($esConcepto) {
                    $contexto = $request->validate(['service_id' => 'required|integer'])['service_id'];
                    abort_unless((int)$fila->service_id === (int)$contexto, 404);
                    if ($fila->shared_component_id ?? null) throw ValidationException::withMessages(['eliminar_catalogo' => 'Los compartidos se desvinculan del servicio; no se eliminan desde aquí.']);
                }
                $vinculos = [];
                foreach ($relaciones as [$relacion, $columna, $nombre]) {
                    if (Schema::hasTable($relacion) && DB::table($relacion)->where($columna, $id)->exists()) {
                        $vinculos[] = $nombre;
                    }
                }
                if ($esConcepto) {
                    // Las instantáneas JSON también protegen conceptos a cotizar o sin precio, incluso estimaciones eliminadas de la lista.
                    $contiene = function (array $datos) use (&$contiene, $id): bool {
                        foreach ($datos as $clave => $valor) {
                            if (in_array($clave, ['component_id', 'service_component_id'], true) && is_numeric($valor) && (int)$valor === $id) return true;
                            if (is_array($valor) && $contiene($valor)) return true;
                        }
                        return false;
                    };
                    foreach (['estimates' => 'items_snapshot', 'project_requests' => 'requested_services'] as $origen => $columna) {
                        foreach (DB::table($origen)->whereNotNull($columna)->select('id', $columna)->lazyById() as $historico) {
                            $datos = json_decode($historico->$columna, true);
                            if (is_array($datos) && $contiene($datos)) {
                                $vinculos[] = 'instantáneas históricas';
                                break 2;
                            }
                        }
                    }
                    if (Schema::hasColumn('modalidades_precio_adicionales', 'porcentaje') && DB::table('modalidades_precio_adicionales')->where('service_component_id', $id)->whereNotNull('porcentaje')->exists()) $vinculos[] = 'porcentajes versionados';
                }
                if ($esServicio) {
                    // Estas dos listas guardan identificadores dentro de JSON y carecen de clave foránea.
                    $destacados = DB::table('site_home_settings')->where('id', 1)->value('featured_service_ids');
                    if (in_array($id, json_decode($destacados ?? '[]', true), true)) {
                        $vinculos[] = 'servicios destacados';
                    }
                    $solicitudes = DB::table('project_requests')->select('id', 'requested_services')
                        ->whereNotNull('requested_services')->where('requested_services', '!=', '[]')->lazyById();
                    foreach ($solicitudes as $solicitud) {
                        $idsAdicionales = array_column(json_decode($solicitud->requested_services, true) ?? [], 'service_id');
                        if (in_array($id, array_map('intval', $idsAdicionales), true)) {
                            $vinculos[] = 'solicitudes con este servicio adicional';
                            break;
                        }
                    }
                }
                if ($vinculos) {
                    throw ValidationException::withMessages([
                        'eliminar_catalogo' => 'El registro está vinculado a ' . implode(', ', $vinculos) . '.',
                    ]);
                }
                // Solo un concepto sin uso ni precios puede retirar sus metadatos vacíos; nunca se borran importes o snapshots.
                if ($esConcepto && Schema::hasTable('modalidades_precio_adicionales')) DB::table('modalidades_precio_adicionales')->where('service_component_id', $id)->delete();
                $registro->delete();
            }, 3);
        } catch (QueryException $error) {
            // La clave foránea es la última defensa ante un vínculo agregado durante el borrado.
            if ((int)($error->errorInfo[1] ?? 0) !== 1451
                && !str_contains($error->errorInfo[2] ?? '', 'FOREIGN KEY constraint failed')) {
                throw $error;
            }
            throw ValidationException::withMessages(['eliminar_catalogo' => 'El registro tiene datos asociados.']);
        }

        return back()->with('notice', $esServicio ? 'Servicio eliminado.' : ($esConcepto ? 'Concepto eliminado.' : 'Categoría eliminada.'));
    }

    // Valida el recurso permitido y guarda sus cambios solo para una cuenta administrativa.
    public function save(Request $request, string $resource, PreciosCatalogo $catalogoPrecios)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        $table = match ($resource) {
            'servicios' => 'services',
            'preguntas' => 'estimator_questions',
            'componentes' => 'service_components',
            'reglas' => 'estimation_rules',
            'categorias' => 'service_categories',
            default => abort(404),
        };
        $id = $request->validate(['id' => 'nullable|integer'])['id'] ?? null;
        $common = ['active' => 'required|boolean'];
        $rules = match ($resource) {
            'servicios' => [...$common, 'name' => 'required|string|max:255', 'service_category_id' => 'required|integer|exists:service_categories,id',
                'slug' => ['required', 'alpha_dash', 'max:150', Rule::unique('services', 'slug')->ignore($id)], 'description' => 'required|string|max:10000', 'summary' => 'required|string|max:1000',
                'estimation_mode' => ['required', Rule::in(['manual', 'automatic'])], 'deliverables' => 'required|string|max:10000',
                'excluded_items' => 'nullable|string|max:10000', 'conditions' => 'nullable|string|max:10000'],
            'preguntas' => [...$common, 'service_id' => 'nullable|integer|exists:services,id', 'question' => 'required|string|max:1000',
                'category' => 'nullable|string|max:100',
                'input_type' => ['required', Rule::in(['single_choice', 'multiple_choice', 'number', 'text'])], 'sort_order' => 'required|integer|min:0|max:1000', 'options_text' => 'nullable|string|max:5000',
                'quantity_component_id' => 'nullable|integer|exists:service_components,id', 'required' => 'sometimes|boolean',
                'is_yes_no' => 'sometimes|boolean', 'visibility_question_id' => 'nullable|integer|exists:estimator_questions,id',
                'visibility_operator' => ['nullable', Rule::in(['equals', 'not_equals', 'contains', 'not_contains'])],
                'visibility_option_id' => 'nullable|integer|exists:estimator_options,id'],
            'componentes' => [...$common, 'service_id' => 'required|integer|exists:services,id', 'name' => 'required|string|max:255', 'slug' => 'required|alpha_dash|max:150',
                'description' => 'required|string|max:10000', 'unit_code' => 'required|string|max:32', 'is_default' => 'required|boolean', 'default_quantity' => 'required|numeric|gt:0|max:10000',
                'modo_cobro' => ['sometimes', Rule::enum(ModoCobro::class)]],
            'reglas' => [...$common, 'estimator_option_id' => 'required|integer|exists:estimator_options,id', 'service_component_id' => 'required|integer|exists:service_components,id', 'quantity' => 'required|numeric|min:0|max:10000'],
            'categorias' => [...$common, 'name' => 'required|string|max:255', 'slug' => ['required', 'alpha_dash', Rule::unique('service_categories', 'slug')->ignore($id)], 'description' => 'required|string|max:10000'],
        };
        $data = $request->validate($rules);
        // Normaliza el nombre para que preguntas con la misma sección se agrupen bajo un único título.
        if ($resource === 'preguntas' && array_key_exists('category', $data)) {
            $data['category'] = trim((string)($data['category'] ?? '')) ?: null;
        }
        // La modalidad se valida aparte porque pertenece a la versión económica, no a la definición local.
        $configuracionEconomica = $resource === 'componentes' ? $request->validate([
            'modalidad_precio' => ['sometimes', Rule::in(['tarifario', 'cotizacion'])],
            'tipo_importe' => ['sometimes', Rule::in(['importe', 'porcentaje'])],
            'porcentaje' => 'sometimes|nullable|numeric|decimal:0,2|min:0|max:100',
        ]) : [];
        $modalidadPrecio = $configuracionEconomica['modalidad_precio'] ?? ($configuracionEconomica ? 'tarifario' : null);
        $opcionesEditadas = null;
        if ($resource === 'preguntas' && $request->has('options')) {
            $opcionesEditadas = $request->validate([
                'options' => 'array|min:1|max:100', 'options.*.id' => 'nullable|integer',
                'options.*.label' => 'required|string|max:255|distinct:ignore_case',
                'options.*.component_ids' => 'present|array|max:100',
                'options.*.component_ids.*' => 'required|integer|exists:service_components,id',
            ])['options'];
            // El mismo concepto puede aparecer en respuestas diferentes; solo se prohíbe repetirlo dentro de una respuesta.
            foreach ($opcionesEditadas as $indice => $opcion) {
                if (count($opcion['component_ids']) !== count(array_unique(array_map('intval', $opcion['component_ids'])))) {
                    throw ValidationException::withMessages(["options.$indice.component_ids" => 'No repitas un adicional dentro de la misma respuesta.']);
                }
            }
        }
        // Cada rótulo de sistema viaja con su ID actual, independientemente de su posición o del texto anterior.
        $etiquetasSegmentos = $resource === 'preguntas' ? $request->validate([
            'etiquetas_segmentos' => 'sometimes|array|size:3',
            'etiquetas_segmentos.*' => 'required|string|max:255|distinct:ignore_case',
        ])['etiquetas_segmentos'] ?? null : null;
        // El alta puede guardar la ficha y sus precios juntos, o dejar la ficha sin publicar.
        $precios = $resource === 'servicios' && $data['estimation_mode'] === 'automatic' && $request->has('precios')
            ? $request->validate(PreciosCatalogo::reglas())['precios']
            : null;
        // El contexto del editor impide modificar por accidente registros de otro servicio.
        $context = $request->validate(['catalog_service_id' => 'nullable|integer|exists:services,id'])['catalog_service_id'] ?? null;
        if ($opcionesEditadas !== null && !$context) {
            throw ValidationException::withMessages(['catalog_service_id' => 'Elegí el servicio antes de vincular sus adicionales.']);
        }
        if ($context && in_array($resource, ['preguntas', 'componentes'], true)) {
            $old = $id ? DB::table($table)->where('id', $id)->firstOrFail() : null;
            abort_if($old && $old->service_id !== null && (int)$old->service_id !== (int)$context, 422, 'El registro pertenece a otro servicio.');
            abort_if(($data['service_id'] ?? null) !== null && (int)$data['service_id'] !== (int)$context, 422, 'Elegí el servicio de este editor.');
        }
        if ($context && $resource === 'reglas') {
            $component = DB::table('service_components')->where('id', $data['service_component_id'])->firstOrFail();
            abort_unless((int)$component->service_id === (int)$context, 422, 'El componente pertenece a otro servicio.');
            if ($id) {
                $old = DB::table('estimation_rules as r')->join('service_components as c', 'c.id', '=', 'r.service_component_id')->where('r.id', $id)->select('c.service_id')->firstOrFail();
                abort_unless((int)$old->service_id === (int)$context, 422);
            }
        }
        $savedId = DB::transaction(function () use ($resource, $table, $id, $data, $precios, $catalogoPrecios, $etiquetasSegmentos, $opcionesEditadas, $context, $modalidadPrecio, $configuracionEconomica) {
            if ($resource === 'componentes' && $modalidadPrecio !== null) $catalogoPrecios->bloquearVersiones();
            if ($resource === 'servicios') $catalogoPrecios->bloquearVersiones();
            $anterior = null;
            if ($id) {
                $anterior = DB::table($table)->where('id', $id)->lockForUpdate()->firstOrFail();
                // Cambiar el alcance no debe romper cantidades ni retirar una pregunta de otros servicios.
                if ($resource === 'preguntas' && array_key_exists('service_id', $data)) {
                    if ($anterior->service_id === null && $data['service_id'] !== null) {
                        throw ValidationException::withMessages(['service_id' => 'Una pregunta general debe conservar su alcance.']);
                    }
                    if ($anterior->quantity_component_id !== null && $data['service_id'] === null) {
                        throw ValidationException::withMessages(['service_id' => 'Desvinculá el concepto de cantidad antes de convertirla en pregunta general.']);
                    }
                }
            }
            if ($resource === 'servicios') {
                // Registra la edición de la ficha comercial con la hora del servidor.
                $data['updated_at'] = now();
                $data['deliverables'] = json_encode(array_values(array_filter(array_map('trim', explode("\n", $data['deliverables'])))));
                $data['excluded_items'] = json_encode(array_values(array_filter(array_map('trim', explode("\n", $data['excluded_items'] ?? '')))));
                // El alta automática queda sin publicar hasta completar su precio desde la pestaña de importes.
                if (!$id && $data['estimation_mode'] === 'automatic') $data['active'] = false;
            }
            if ($resource === 'componentes') {
                // Un vínculo compartido se administra desde su identidad central; este formulario solo edita específicos.
                if ($anterior && ($anterior->shared_component_id ?? null)) {
                    throw ValidationException::withMessages(['name' => 'Editá este adicional desde Adicionales compartidos.']);
                }
                $duplicate = DB::table($table)->where('service_id', $data['service_id'])->where('slug', $data['slug'])->when($id, fn($q) => $q->where('id', '!=', $id))->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages(['slug' => 'Este identificador ya existe para el servicio.']);
                }
            }
            if ($resource === 'reglas') {
                $option = DB::table('estimator_options as o')->join('estimator_questions as q', 'q.id', '=', 'o.question_id')->where('o.id', $data['estimator_option_id'])->select('q.id as question_id', 'q.service_id')->firstOrFail();
                $component = DB::table('service_components')->where('id', $data['service_component_id'])->firstOrFail();
                abort_if($option->service_id && $option->service_id !== $component->service_id, 422, 'La opción y el componente deben pertenecer al mismo servicio.');
                if (Schema::hasTable('preguntas_desvinculadas_servicio') && DB::table('preguntas_desvinculadas_servicio')
                        ->where('service_id', $component->service_id)->where('question_id', $option->question_id)->exists()) {
                    throw ValidationException::withMessages(['estimator_option_id' => 'La pregunta está desvinculada de este servicio. Volvé a vincularla antes de crear una regla.']);
                }
                $duplicate = DB::table($table)->where('estimator_option_id', $data['estimator_option_id'])->where('service_component_id', $data['service_component_id'])->when($id, fn($q) => $q->where('id', '!=', $id))->exists();
                abort_if($duplicate, 422, 'Esta relación ya existe.');
            }
            $options = null;
            if ($resource === 'preguntas') {
                if ($anterior?->clave_sistema === TipoCliente::PREGUNTA) {
                    return $this->guardarPreguntaTipoCliente($anterior, $data, $etiquetasSegmentos);
                }
                if ($anterior) $this->validarPreguntaReferenciada($anterior, $data, $opcionesEditadas);
                $this->validarCondicionPregunta($data, $anterior, $context);
                if (!empty($data['required']) || !array_key_exists('required', $data)) $data['required'] = true;
                // Una binaria existente conserva su estructura aunque el navegador omita o manipule el indicador.
                $data['is_yes_no'] = (bool)($data['is_yes_no'] ?? $anterior?->is_yes_no ?? false);
                if ($anterior?->is_yes_no && !$data['is_yes_no']) {
                    throw ValidationException::withMessages(['input_type' => 'La pregunta Sí/No debe conservar sus dos respuestas estructurales.']);
                }
                if ($data['is_yes_no'] && $data['input_type'] !== 'single_choice') {
                    throw ValidationException::withMessages(['input_type' => 'Sí/No utiliza el tipo de respuesta de una opción.']);
                }
                if ($data['is_yes_no'] && $anterior && !$anterior->is_yes_no) {
                    throw ValidationException::withMessages(['input_type' => 'Para conservar las opciones y reglas actuales, una pregunta existente no se puede convertir a Sí/No. Creá una nueva pregunta binaria.']);
                }
                $options = $data['options_text'] ?? '';
                unset($data['options_text']);
                if ($data['is_yes_no'] && (!$opcionesEditadas || count($opcionesEditadas) !== 2
                        || array_map(fn($opcion) => mb_strtolower(trim($opcion['label'])), $opcionesEditadas) !== ['sí', 'no'])) {
                    throw ValidationException::withMessages(['options' => 'Una pregunta Sí/No debe conservar exactamente las respuestas Sí y No.']);
                }
                if ($anterior?->is_yes_no) {
                    $idsBinarios = DB::table('estimator_options')->where('question_id', $anterior->id)->where('active', 1)
                        ->orderBy('sort_order')->pluck('id')->map(fn($id) => (int)$id)->all();
                    if ($idsBinarios !== array_map(fn($opcion) => (int)($opcion['id'] ?? 0), $opcionesEditadas ?? [])) {
                        throw ValidationException::withMessages(['options' => 'Conservá las opciones Sí y No existentes y sus identificadores.']);
                    }
                }
                if (!empty($data['quantity_component_id'])) {
                    $component = DB::table('service_components')->where('id', $data['quantity_component_id'])->firstOrFail();
                    abort_unless($data['input_type'] === 'number' && $component->service_id === $data['service_id'], 422);
                }
                if (in_array($data['input_type'], ['single_choice', 'multiple_choice'], true) && trim($options) === '') {
                    if ($opcionesEditadas === null) throw ValidationException::withMessages(['options_text' => 'Agregá por lo menos una opción por línea.']);
                }
                if ($opcionesEditadas) {
                    abort_unless(in_array($data['input_type'], ['single_choice', 'multiple_choice'], true), 422, 'Las preguntas numéricas o de texto no llevan opciones.');
                    $existentes = $id ? DB::table('estimator_options')->where('question_id', $id)->get()->keyBy('id') : collect();
                    $idsPresentados = array_values(array_filter(array_map(fn($opcion) => $opcion['id'] ?? null, $opcionesEditadas)));
                    if (count($idsPresentados) !== count(array_unique(array_map('intval', $idsPresentados)))) {
                        throw ValidationException::withMessages(['options' => 'Cada respuesta debe conservar un identificador distinto.']);
                    }
                    foreach ($opcionesEditadas as $opcion) {
                        if (!empty($opcion['id'])) abort_unless($existentes->has($opcion['id']), 422, 'La opción pertenece a otra pregunta.');
                        foreach ($opcion['component_ids'] as $componenteId) {
                            $componente = DB::table('service_components')->find($componenteId);
                            abort_unless($componente && (int)$componente->service_id === (int)$context, 422, 'El adicional debe pertenecer a este servicio.');
                        }
                    }
                }
            }
            if ($id) {
                DB::table($table)->where('id', $id)->update($data);
            } else {
                $id = DB::table($table)->insertGetId($data);
            }
            if ($resource === 'servicios' && $data['estimation_mode'] === 'automatic') {
                if ($precios !== null) $catalogoPrecios->guardarServicio($id, $precios);
                $publicacionNueva = $data['active'] && (!$anterior?->active || $anterior->estimation_mode !== 'automatic');
                if ($publicacionNueva && !$catalogoPrecios->tieneCobertura($id)) {
                    throw ValidationException::withMessages(['active' => 'Completá los precios del servicio antes de publicarlo. Podés guardar la ficha sin publicar.']);
                }
            }
            if ($options !== null && $opcionesEditadas === null) {
                // Desactiva opciones anteriores y reutiliza sus identificadores; no borra respuestas históricas.
                DB::table('estimator_options')->where('question_id', $id)->update(['active' => 0]);
                foreach (array_filter(array_map('trim', explode("\n", $options))) as $order => $label) {
                    $old = DB::table('estimator_options')->where('question_id', $id)->where('label', $label)->first();
                    if ($old) {
                        DB::table('estimator_options')->where('id', $old->id)->update(['active' => 1, 'sort_order' => $order]);
                    } else {
                        DB::table('estimator_options')->insert(['question_id' => $id, 'label' => $label, 'sort_order' => $order, 'active' => 1]);
                    }
                }
            }
            if ($opcionesEditadas !== null) {
                $existentes = DB::table('estimator_options')->where('question_id', $id)->get()->keyBy('id');
                $idsEditados = collect($opcionesEditadas)->pluck('id')->filter()->map(fn($valor) => (int)$valor)->all();
                $opcionesRetiradas = $existentes->keys()->diff($idsEditados);
                // Los vínculos retirados se desactivan solo para este servicio y quedan recuperables.
                if ($opcionesRetiradas->isNotEmpty()) {
                    DB::table('estimation_rules')->whereIn('estimator_option_id', $opcionesRetiradas)
                        ->whereIn('service_component_id', DB::table('service_components')->where('service_id', $context)->select('id'))
                        ->update(['active' => false]);
                }
                foreach ($opcionesEditadas as $orden => $opcion) {
                    if (!empty($opcion['id'])) {
                        $opcionId = (int)$opcion['id'];
                        DB::table('estimator_options')->where('id', $opcionId)->where('question_id', $id)
                            ->update(['label' => trim($opcion['label']), 'active' => true, 'sort_order' => $orden]);
                    } else {
                        $opcionId = DB::table('estimator_options')->insertGetId([
                            'question_id' => $id, 'label' => trim($opcion['label']), 'sort_order' => $orden, 'active' => true,
                        ]);
                    }
                    $this->sincronizarVinculos($opcionId, $opcion['component_ids'], (int)$context);
                }
            }
            if ($resource === 'componentes' && $modalidadPrecio !== null) $catalogoPrecios->guardarModalidad($id, false, $modalidadPrecio, $configuracionEconomica);
            return $id;
        }, 3);

        $mensaje = 'Configuración guardada.';
        // El alta de un específico no carga importes: orienta hacia el editor existente sin cambiar la notificación global.
        if ($resource === 'componentes' && !$id && $data['active']
            && ($configuracionEconomica['modalidad_precio'] ?? 'tarifario') !== 'cotizacion'
            && (($configuracionEconomica['tipo_importe'] ?? 'importe') !== 'porcentaje' || ($configuracionEconomica['porcentaje'] ?? null) === null)) {
            $mensaje = 'Concepto creado sin precio vigente. Configurá su precio en Servicios → Precios y adicionales → Editar precios.';
        }
        if ($resource === 'servicios' && $request->boolean('configure_after_save')) {
            $seccion = $data['estimation_mode'] === 'automatic' ? 'precios' : 'preguntas';
            $mensaje = $data['estimation_mode'] === 'automatic'
                ? 'Servicio guardado como borrador. Configurá sus precios antes de publicarlo.'
                : 'Servicio guardado. Ahora podés completar sus preguntas y adicionales.';
            return redirect("/admin/servicios/$savedId/editar?config=$seccion")->with('notice', $mensaje);
        }
        return back()->with('notice', $mensaje);
    }

    // Valida la visibilidad por pregunta y opción estable; una dependencia solo puede apuntar hacia atrás.

    private function guardarPreguntaTipoCliente(object $pregunta, array $datos, ?array $etiquetas): int
    {
        if (!$datos['active'] || !($datos['required'] ?? true) || $datos['input_type'] !== 'single_choice'
            || ($datos['service_id'] ?? null) !== null || ($datos['quantity_component_id'] ?? null) !== null) {
            throw ValidationException::withMessages(['question' => 'La pregunta de tipo de cliente debe seguir activa, obligatoria y disponible para todos los servicios.']);
        }

        $opciones = DB::table('estimator_options')->where('question_id', $pregunta->id)
            ->whereIn('clave_segmento', array_keys(TipoCliente::ETIQUETAS))->orderBy('sort_order')->lockForUpdate()->get();
        if ($etiquetas === null && array_key_exists('options_text', $datos)) {
            $textoActual = $opciones->pluck('label')->implode("\n");
            if (str_replace("\r\n", "\n", $datos['options_text'] ?? '') !== $textoActual) {
                throw ValidationException::withMessages(['options_text' => 'Editá cada rótulo desde su campo de tipo de cliente.']);
            }
        }
        if ($etiquetas !== null && (count($etiquetas) !== $opciones->count() || $opciones->pluck('id')->diff(array_keys($etiquetas))->isNotEmpty())) {
            throw ValidationException::withMessages(['etiquetas_segmentos' => 'Los textos deben corresponder a las opciones existentes de tipo de cliente.']);
        }
        DB::table('estimator_questions')->where('id', $pregunta->id)->update([
            'question' => $datos['question'], 'sort_order' => $datos['sort_order'],
        ]);
        foreach ($etiquetas ?? [] as $id => $texto) {
            DB::table('estimator_options')->where('question_id', $pregunta->id)->where('id', $id)->update(['label' => trim($texto)]);
        }

        return (int)$pregunta->id;
    }

    // Evita que una edición deje referencias activas hacia opciones, tipos u órdenes que ya no existen.

    private function validarPreguntaReferenciada(object $anterior, array $datos, ?array $opcionesEditadas): void
    {
        // Las referencias económicas activas también conservan preguntas, tipos y opciones; sus snapshots son independientes.
        if (Schema::hasTable('condiciones_regla')) {
            $economicas = DB::table('condiciones_regla as c')->join('reglas_combinadas as r', 'r.id', '=', 'c.regla_combinada_id')
                ->where('c.question_id', $anterior->id)->where('r.active', 1)->get();
            foreach ($economicas as $condicion) {
                $compatible = $datos['input_type'] === 'single_choice' ? in_array($condicion->operador, ['equals', 'not_equals'], true)
                    : ($datos['input_type'] === 'multiple_choice' && in_array($condicion->operador, ['contains', 'not_contains'], true));
                $opcion = DB::table('estimator_options')->find($condicion->option_id);
                $conserva = $opcionesEditadas !== null ? collect($opcionesEditadas)->contains(fn($o) => (int)($o['id'] ?? 0) === (int)$condicion->option_id)
                    : ($opcion && in_array($opcion->label, array_map('trim', explode("\n", $datos['options_text'] ?? '')), true));
                if (!$datos['active'] || !$compatible || !$conserva) throw ValidationException::withMessages(['options' => 'Esta pregunta participa en reglas combinadas activas. Conservá su tipo y respuestas o desactivá primero esas reglas.']);
            }
        }
        $dependientes = DB::table('estimator_questions')->where('visibility_question_id', $anterior->id)->get();
        if ($dependientes->isEmpty()) return;
        if (empty($datos['active'])) {
            throw ValidationException::withMessages(['active' => 'Esta pregunta controla otras preguntas. Quitá primero sus condiciones para poder desactivarla.']);
        }
        $tipoNuevo = $datos['input_type'];
        foreach ($dependientes as $dependiente) {
            $operador = $dependiente->visibility_operator;
            $tipoCompatible = $tipoNuevo === 'multiple_choice'
                ? in_array($operador, ['contains', 'not_contains'], true)
                : ($tipoNuevo === 'single_choice' && in_array($operador, ['equals', 'not_equals'], true));
            if (!$tipoCompatible || (int)$datos['sort_order'] > (int)$dependiente->sort_order
                || ((int)$datos['sort_order'] === (int)$dependiente->sort_order && (int)$anterior->id >= (int)$dependiente->id)) {
                throw ValidationException::withMessages(['input_type' => 'Esta pregunta controla otras. Conservá su tipo compatible y su orden anterior, o quitá primero las condiciones vinculadas.']);
            }
            if ($opcionesEditadas === null) {
                $opcionOrigen = DB::table('estimator_options')->where('id', $dependiente->visibility_option_id)
                    ->where('question_id', $anterior->id)->first();
                $etiquetas = array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $datos['options_text'] ?? ''))));
                $opcionActiva = $opcionOrigen && in_array($opcionOrigen->label, $etiquetas, true);
            } else {
                $opcionActiva = collect($opcionesEditadas)->contains(fn($opcion) => (int)($opcion['id'] ?? 0) === (int)$dependiente->visibility_option_id);
            }
            if (!$opcionActiva) {
                throw ValidationException::withMessages(['options' => 'Una respuesta de esta pregunta controla otras. Quitá primero sus condiciones antes de retirarla.']);
            }
        }
    }

    // Sincroniza las reglas económicas de esta pregunta sin tocar vínculos globales pertenecientes a otros servicios.

    private function validarCondicionPregunta(array $datos, ?object $anterior, ?int $contexto): void
    {
        $origenId = $datos['visibility_question_id'] ?? null;
        $operador = $datos['visibility_operator'] ?? null;
        $opcionId = $datos['visibility_option_id'] ?? null;
        $camposVacios = $origenId === null && $operador === null && $opcionId === null;
        if ($camposVacios) return;
        if (!$origenId || !$operador || !$opcionId || !$contexto
            || (array_key_exists('service_id', $datos) && $datos['service_id'] === null)) {
            throw ValidationException::withMessages(['visibility_question_id' => 'Completá la pregunta, la condición y la respuesta que la muestra.']);
        }
        if (($datos['clave_sistema'] ?? null) === TipoCliente::PREGUNTA || $anterior?->clave_sistema === TipoCliente::PREGUNTA) {
            throw ValidationException::withMessages(['visibility_question_id' => 'La pregunta del tipo de cliente siempre debe estar visible.']);
        }
        $origen = DB::table('estimator_questions')->where('id', $origenId)->first();
        if (!$origen || !$origen->active || ($origen->service_id !== null && (int)$origen->service_id !== $contexto)
            || (int)$origen->id === (int)($anterior->id ?? 0)) {
            throw ValidationException::withMessages(['visibility_question_id' => 'Elegí una pregunta activa, general o de este servicio, distinta de la actual.']);
        }
        // La referencia debe preceder a la pregunta dependiente para que no se formen ciclos.
        if ($anterior && ((int)$origen->sort_order > (int)$datos['sort_order']
                || ((int)$origen->sort_order === (int)$datos['sort_order'] && (int)$origen->id >= (int)$anterior->id))) {
            throw ValidationException::withMessages(['visibility_question_id' => 'La pregunta que controla la visibilidad debe aparecer antes.']);
        }
        if (!$anterior && (int)$origen->sort_order >= (int)$datos['sort_order']) {
            throw ValidationException::withMessages(['visibility_question_id' => 'La pregunta que controla la visibilidad debe tener un orden anterior.']);
        }
        $opcion = DB::table('estimator_options')->where('id', $opcionId)->where('question_id', $origenId)->where('active', true)->first();
        if (!$opcion) throw ValidationException::withMessages(['visibility_option_id' => 'Elegí una respuesta activa de la pregunta seleccionada.']);
        $esMulti = $origen->input_type === 'multiple_choice';
        $esSimple = $origen->input_type === 'single_choice';
        $operadorValido = $esMulti ? in_array($operador, ['contains', 'not_contains'], true)
            : ($esSimple && in_array($operador, ['equals', 'not_equals'], true));
        if (!$operadorValido) throw ValidationException::withMessages(['visibility_operator' => 'El operador no corresponde al tipo de respuesta de la pregunta.']);

    }

    // La pregunta del sistema conserva su alcance, tipo, estado y opciones. Solo se editan los rótulos y el orden de la pregunta.

    private function sincronizarVinculos(int $opcionId, array $componentesElegidos, int $servicio): void
    {
        $idsServicio = DB::table('service_components')->where('service_id', $servicio)->pluck('id');
        DB::table('estimation_rules')->where('estimator_option_id', $opcionId)->whereIn('service_component_id', $idsServicio)
            ->whereNotIn('service_component_id', $componentesElegidos ?: [0])->update(['active' => false]);
        foreach ($componentesElegidos as $componenteId) {
            $regla = DB::table('estimation_rules')->where('estimator_option_id', $opcionId)
                ->where('service_component_id', $componenteId)->first();
            if ($regla) {
                DB::table('estimation_rules')->where('id', $regla->id)->update(['active' => true]);
            } else {
                DB::table('estimation_rules')->insert([
                    'estimator_option_id' => $opcionId, 'service_component_id' => $componenteId,
                    'quantity' => 1, 'active' => true,
                ]);
            }
        }
    }
}
