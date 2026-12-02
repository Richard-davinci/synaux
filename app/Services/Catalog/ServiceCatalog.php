<?php

namespace App\Services\Catalog;

use App\Services\Tariffs\CotizacionCcl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Centraliza catálogo, preguntas y cálculo para que el resultado público y el historial coincidan.
class ServiceCatalog
{
    public const FEATURED_LIMIT = 3;

    public function __construct(private CotizacionCcl $cotizacion, private VisibilidadPreguntas $visibilidad, private ReglasCombinadas $combinadas)
    {
    }

    // Conserva la selección automática hasta el primer guardado y excluye servicios despublicados.
    public function featuredServices(): array
    {
        $services = collect($this->services())->keyBy('database_id');
        $saved = DB::table('site_home_settings')->where('id', 1)->value('featured_service_ids');

        if ($saved === null) {
            return $services->unique('service_category_id')->take(self::FEATURED_LIMIT)->values()->all();
        }

        return collect(json_decode($saved, true, flags: JSON_THROW_ON_ERROR))
            ->map(fn(int $id) => $services->get($id))->filter()->values()->all();
    }

    // Valida contra la oferta pública y guarda toda la selección en una sola escritura.

    public function services(bool $all = false): array
    {
        return DB::table('services as s')->join('service_categories as c', 'c.id', '=', 's.service_category_id')
            ->when(!$all, fn($q) => $q->where('s.active', 1)->where('c.active', 1))
            ->orderBy('s.id')->select('s.*', 'c.name as category')->get()->map(fn($s) => [
                ...((array)$s), 'database_id' => $s->id, 'id' => $s->slug,
                'summary' => $s->summary ?? $s->description,
                'includes' => json_decode($s->deliverables ?? '[]', true),
                'excluded_items' => json_decode($s->excluded_items ?? '[]', true),
                'conditions' => $s->conditions ?? null,
                'mode' => $s->estimation_mode === 'automatic' ? 'Estimación automática' : 'Presupuesto profesional',
            ])->all();
    }

    // Une servicios y categorías y prepara los campos compartidos por catálogo, formularios y detalles.

    public function saveFeaturedServices(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            // Comparte el bloqueo con el borrado porque los destacados guardan identificadores en JSON.
            DB::table('services')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->pluck('id');
            $activeIds = array_column($this->services(), 'database_id');

            if (array_diff($ids, $activeIds)) {
                throw ValidationException::withMessages([
                    'service_ids' => 'Solo podés destacar servicios activos de categorías activas.',
                ]);
            }

            DB::table('site_home_settings')->upsert([
                ['id' => 1, 'featured_service_ids' => json_encode($ids, JSON_THROW_ON_ERROR)],
            ], ['id'], ['featured_service_ids']);
        }, 3);
    }

    // Prepara referencias vigentes para todos los servicios activos o para una selección del catálogo.

    public function references(?int $tariffId = null, ?array $services = null): array
    {
        // Para pedidos anteriores se consulta su versión publicada, aunque ya no esté vigente.
        $tariff = $tariffId !== null
            ? DB::table('tariff_versions')->find($tariffId)
            : DB::table('tariff_versions')->where('active', 1)->where('effective_from', '<=', now())
                ->orderByDesc('effective_from')->orderByDesc('id')->first();
        if (!$tariff) {
            return [];
        }
        // Una referencia histórica conserva el valor de su versión y nunca toma el CCL actual.
        $ccl = in_array($tariff->currency_code, ['USD', 'ARS'], true)
            ? ($tariffId === null ? $this->cotizacion->vigente($tariff) : ['valor' => $tariff->ccl_rate ?? $tariff->source_rate])
            : null;
        $bases = DB::table('service_prices')->where('tariff_version_id', $tariff->id)->get()->keyBy('service_id');
        $modalidades = ModalidadPrecio::deVersion($tariff->id);
        $prices = DB::table('component_prices')->where('tariff_version_id', $tariff->id)->get()->keyBy('service_component_id');
        $sharedPrices = Schema::hasTable('shared_component_prices')
            ? DB::table('shared_component_prices')->where('tariff_version_id', $tariff->id)->get()->keyBy('shared_component_id') : collect();
        $segmentPrices = DB::table('service_segment_prices as p')
            ->join('estimator_options as o', 'o.id', '=', 'p.estimator_option_id')
            ->join('estimator_questions as q', 'q.id', '=', 'o.question_id')
            ->where('p.tariff_version_id', $tariff->id)->orderBy('o.sort_order')
            ->select('p.*', 'o.label', 'o.clave_segmento', 'o.active as opcion_activa', 'q.active as pregunta_activa', 'q.clave_sistema')
            ->get()->groupBy('service_id');
        $components = Schema::hasColumn('service_components', 'shared_component_id')
            ? DB::table('service_components as c')->leftJoin('shared_components as s', 's.id', '=', 'c.shared_component_id')
                ->where('c.active', 1)->where(fn($query) => $query->whereNull('c.shared_component_id')->orWhere('s.active', 1))
                ->select('c.*', 's.name as shared_name', 's.unit_code as shared_unit_code', 's.modo_cobro as shared_modo_cobro')
                ->get()->groupBy('service_id')
            : DB::table('service_components')->where('active', 1)->get()->groupBy('service_id');
        $references = [];
        foreach (($services ?? $this->services()) as $service) {
            // Un servicio que hoy se cotiza a medida conserva sus versiones para pedidos previos.
            if ($tariffId === null && $service['estimation_mode'] !== 'automatic') continue;

            $base = $bases->get($service['database_id']);
            $parts = $components->get($service['database_id'], collect());
            $segmentRows = $segmentPrices->get($service['database_id'], collect());
            $configuredSegments = $segmentRows->filter(fn($row) => $row->clave_sistema === TipoCliente::PREGUNTA
                && isset(TipoCliente::ETIQUETAS[$row->clave_segmento]) && ($tariffId !== null || ($row->opcion_activa && $row->pregunta_activa)));
            $partsForPrice = $segmentRows->isNotEmpty()
                ? $parts->reject(fn($part) => $part->slug === TipoCliente::CONCEPTO_HEREDADO)
                : $parts;
            // Un adicional opcional sin importe se cotiza si se elige. Los incluidos sí afectan la referencia pública.
            $incluidos = $partsForPrice->where('is_default', 1);
            $aCotizar = $incluidos->contains(fn($part) => ModalidadPrecio::resolver($part, $modalidades) === ModalidadPrecio::COTIZACION);
            $incluidos = $incluidos->reject(fn($part) => ModalidadPrecio::resolver($part, $modalidades) === ModalidadPrecio::COTIZACION);
            $porcentuales = $incluidos->filter(fn($part) => ModalidadPrecio::configuracion($part, $modalidades)['tipo_importe'] === 'porcentaje');
            if ($porcentuales->contains(fn($part) => ModalidadPrecio::configuracion($part, $modalidades)['porcentaje'] === null)) continue;
            $incluidos = $incluidos->diffKeys($porcentuales);
            if (!$base || $incluidos->contains(fn($part) => ($part->shared_component_id ?? null)
                    ? !$sharedPrices->has($part->shared_component_id) : !$prices->has($part->id))) {
                continue;
            }
            // Un precio base técnico o variantes deshabilitadas no se publican como una oferta de cero.
            if ($configuredSegments->isEmpty() && ($segmentRows->isNotEmpty() || $this->baseTecnica($base))) continue;
            // Si hay variantes, el importe del segmento reemplaza la base. Los adicionales siguen sumándose.
            $min = $configuredSegments->isEmpty() ? (float)$base->price_min : 0.0;
            $max = $configuredSegments->isEmpty() ? (float)$base->price_max : 0.0;
            foreach ($incluidos as $part) {
                $cantidad = $this->modoCobro($this->componenteEfectivo($part))->unidades((float)$part->default_quantity, [], 0);
                $precio = ($part->shared_component_id ?? null) ? $sharedPrices[$part->shared_component_id] : $prices[$part->id];
                $min += round($precio->price_min * $cantidad, 2);
                $max += round($precio->price_max * $cantidad, 2);
            }
            // Cada variante tiene su propio importe; las reglas antiguas solo sirven como respaldo histórico.
            $segments = $configuredSegments->map(fn($price) => [
                'key' => $price->clave_segmento,
                'label' => $price->label,
                'min' => round((float)$price->price_min + $min, 2),
                'max' => round((float)$price->price_max + $max, 2),
            ])->values()->all();
            if (!$segments) {
                $segmentPart = $parts->firstWhere('slug', TipoCliente::CONCEPTO_HEREDADO);
                if ($segmentPart && !$prices->has($segmentPart->id)) continue;
                if ($segmentPart && $prices->has($segmentPart->id)) {
                    $options = DB::table('estimator_options as o')
                        ->join('estimator_questions as q', 'q.id', '=', 'o.question_id')
                        ->join('estimation_rules as r', 'r.estimator_option_id', '=', 'o.id')
                        ->where('q.active', 1)->whereIn('o.clave_segmento', array_keys(TipoCliente::ETIQUETAS))
                        ->where('o.active', 1)->where('r.active', 1)->where('r.service_component_id', $segmentPart->id)
                        ->orderByDesc('q.clave_sistema')->orderBy('o.sort_order')->select('o.clave_segmento', 'o.label', 'r.quantity')
                        ->get()->unique('clave_segmento');
                    foreach ($options as $option) {
                        $segments[] = [
                            'key' => $option->clave_segmento,
                            'label' => $option->label,
                            'min' => round($min + $prices[$segmentPart->id]->price_min * $option->quantity, 2),
                            'max' => round($max + $prices[$segmentPart->id]->price_max * $option->quantity, 2),
                        ];
                    }
                    if (!$segments) continue;
                }
            }
            // Cada porcentaje incluido toma exclusivamente la base del segmento, sin los otros adicionales.
            if ($segments) {
                foreach ($segments as &$segmento) {
                    $baseSegmentoMin = $segmento['min'] - $min;
                    $baseSegmentoMax = $segmento['max'] - $max;
                    foreach ($porcentuales as $part) {
                        $porcentaje = ModalidadPrecio::configuracion($part, $modalidades)['porcentaje'];
                        $segmento['min'] += Porcentaje::importe($baseSegmentoMin, $porcentaje);
                        $segmento['max'] += Porcentaje::importe($baseSegmentoMax, $porcentaje);
                    }
                }
                unset($segmento);
            } else {
                foreach ($porcentuales as $part) {
                    $porcentaje = ModalidadPrecio::configuracion($part, $modalidades)['porcentaje'];
                    $min += Porcentaje::importe($base->price_min, $porcentaje);
                    $max += Porcentaje::importe($base->price_max, $porcentaje);
                }
            }
            $referencia = collect($segments)->firstWhere('key', 'particular') ?? ($segments[0] ?? null);
            $references[$service['id']] = [
                'partial' => $aCotizar,
                'min' => $referencia['min'] ?? round($min, 2), 'max' => $referencia['max'] ?? round($max, 2), 'currency' => $tariff->currency_code,
                'ccl_rate' => $ccl['valor'] ?? null, 'ccl_source' => $ccl['fuente'] ?? null,
                'date' => $tariff->effective_from, 'segments' => $segments,
                'segment' => $referencia['label'] ?? null,
                'segmentos_heredados' => $segmentRows->isEmpty() && $referencia !== null,
            ];
        }

        return $references;
    }

    // Resuelve un servicio activo por su identificador público; devuelve 404 si no existe.

    private function baseTecnica(object $precio): bool
    {
        return (float)$precio->price_min === 0.0 && (float)$precio->price_max === 0.0;
    }

    // Carga preguntas y opciones activas del servicio en el orden configurado.

    private function modoCobro(object $concepto): ModoCobro
    {
        return $concepto->slug === TipoCliente::CONCEPTO_HEREDADO
            ? ModoCobro::Heredado : (ModoCobro::tryFrom($concepto->modo_cobro ?? '') ?? ModoCobro::Heredado);
    }

    // Valida las respuestas, calcula en el servidor y conserva el resultado en la sesión para continuar.

    private function componenteEfectivo(object $componente): object
    {
        if (!($componente->shared_component_id ?? null)) return $componente;

        $componente->name = $componente->shared_name ?? $componente->name;
        $componente->unit_code = $componente->shared_unit_code ?? $componente->unit_code;
        $componente->modo_cobro = $componente->shared_modo_cobro ?? $componente->modo_cobro;
        return $componente;
    }

    public function calculate(string $slug, array $answers, ?array $questions = null, bool $allowIncomplete = false, bool $includeInactiveService = false): array
    {
        // La opción administrativa permite probar fichas todavía no publicadas sin cambiar el acceso comercial.
        $service = $this->service($slug, $includeInactiveService);
        $questions ??= $this->questions($service['database_id']);
        // Las respuestas ocultas se quitan antes de validar requisitos y activar reglas económicas.
        $questions = $this->visibleQuestions($questions, $answers);
        $idsVisibles = array_fill_keys(array_map(fn($pregunta) => (string)((array)$pregunta)['id'], $questions), true);
        $answers = array_intersect_key($answers, $idsVisibles);
        $snapshot = [];
        $selected = [];
        $opcionGlobal = null;
        $opcionHeredada = null;
        $cantidadesIngresadas = [];
        $incomplete = false;
        // Revalida todas las respuestas en el servidor; no confía en rótulos ni importes del navegador.
        foreach ($questions as $q) {
            $value = $answers[$q['id']] ?? null;
            $values = $q['input_type'] === 'multiple_choice' ? (array)$value : [$value];
            if ($value === null || $value === '' || $values === []) {
                // La vista previa puede quedar incompleta; los cálculos confirmados exigen elegir el segmento.
                if (($q['clave_sistema'] ?? null) === TipoCliente::PREGUNTA) {
                    if ($allowIncomplete) {
                        $incomplete = true;
                        continue;
                    }
                    throw ValidationException::withMessages(["answers.{$q['id']}" => 'Elegí Particular, PyME o Empresa.']);
                }
                // Una respuesta opcional vacía no agrega componentes ni altera el importe.
                if (!($q['required'] ?? true)) continue;
                if ($allowIncomplete) {
                    $incomplete = true;
                    continue;
                }
                throw ValidationException::withMessages(["answers.{$q['id']}" => 'Completá esta respuesta.']);
            }
            if (collect($values)->contains(fn($answer) => !is_int($answer) && !is_float($answer) && !is_string($answer))) {
                throw ValidationException::withMessages(["answers.{$q['id']}" => 'Revisá el formato de esta respuesta.']);
            }
            // Repetir el mismo ID en una selección múltiple no representa una segunda elección.
            if ($q['input_type'] === 'multiple_choice') $value = $values = array_values(array_unique($values, SORT_STRING));
            $labels = [];
            foreach ($values as $v) {
                if (in_array($q['input_type'], ['single_choice', 'multiple_choice'], true)) {
                    $option = collect($q['options'])->first(fn($o) => (string)$o->id === (string)$v);
                    if (!$option) {
                        throw ValidationException::withMessages(["answers.{$q['id']}" => 'Elegí una opción válida.']);
                    }
                    $selected[] = $option->id;
                    $labels[] = $option->label;
                    if (isset(TipoCliente::ETIQUETAS[$option->clave_segmento ?? ''])) {
                        if (($q['clave_sistema'] ?? null) === TipoCliente::PREGUNTA) $opcionGlobal = $option->id;
                        else $opcionHeredada = $option->id;
                    }
                } elseif ($q['input_type'] === 'number') {
                    // Cero expresa que no hacen falta unidades del adicional vinculado; las demás cantidades empiezan en uno.
                    $cantidadMinima = !empty($q['quantity_component_id']) ? 0 : 1;
                    if (!is_numeric($v) || $v < $cantidadMinima || $v > 10000) {
                        throw ValidationException::withMessages(["answers.{$q['id']}" => "Ingresá una cantidad entre {$cantidadMinima} y 10000."]);
                    }
                    if ($q['quantity_component_id']) {
                        $cantidadesIngresadas[$q['quantity_component_id']][] = (float)$v;
                    }
                    $labels[] = (string)$v;
                } else {
                    if (!is_string($v) || mb_strlen(trim($v)) > 5000 || trim($v) === '') {
                        throw ValidationException::withMessages(["answers.{$q['id']}" => 'Escribí una respuesta de hasta 5000 caracteres.']);
                    }
                    $labels[] = trim($v);
                }
            }
            $snapshot[] = ['id' => $q['id'], 'question' => $q['question'], 'value' => $value, 'label' => implode(', ', $labels)];
        }
        $tariff = DB::table('tariff_versions')->where('active', 1)->where('effective_from', '<=', now())->orderByDesc('effective_from')->orderByDesc('id')->first();
        $base = $tariff ? DB::table('service_prices')->where('tariff_version_id', $tariff->id)->where('service_id', $service['database_id'])->first() : null;
        // La presencia de variantes obliga a usar el ID de la opción del sistema, incluso si falta su precio.
        $preciosSegmento = $tariff ? DB::table('service_segment_prices')->where('tariff_version_id', $tariff->id)
            ->where('service_id', $service['database_id'])->get()->keyBy('estimator_option_id') : collect();
        $segmentPrice = $preciosSegmento->get($opcionGlobal);

        $components = Schema::hasColumn('service_components', 'shared_component_id')
            ? DB::table('service_components as c')->leftJoin('shared_components as s', 's.id', '=', 'c.shared_component_id')
                ->where('c.service_id', $service['database_id'])->where('c.active', 1)
                ->where(fn($query) => $query->whereNull('c.shared_component_id')->orWhere('s.active', 1))
                // El concepto de segmentos solo se usa para tarifarios heredados; las nuevas versiones guardan importes directos.
                ->when($preciosSegmento->isNotEmpty(), fn($query) => $query->where('c.slug', '!=', TipoCliente::CONCEPTO_HEREDADO))
                ->select('c.*', 's.name as shared_name', 's.unit_code as shared_unit_code', 's.modo_cobro as shared_modo_cobro')
                ->orderBy('c.id')->get()->keyBy('id')
            : DB::table('service_components')->where('service_id', $service['database_id'])->where('active', 1)
                ->when($preciosSegmento->isNotEmpty(), fn($query) => $query->where('slug', '!=', TipoCliente::CONCEPTO_HEREDADO))
                ->orderBy('id')->get()->keyBy('id');
        $rules = DB::table('estimation_rules')->whereIn('estimator_option_id', $selected)->where('active', 1)->orderBy('id')->get();
        // Una tarifa antigua puede tener reglas locales y generales. Solo se aplica una al concepto de segmento.
        $componenteHeredado = $components->firstWhere('slug', TipoCliente::CONCEPTO_HEREDADO);
        $reglaHeredada = $componenteHeredado ? $rules->where('service_component_id', $componenteHeredado->id)
            ->firstWhere('estimator_option_id', $opcionHeredada ?? $opcionGlobal) : null;
        // Agrupa unidades aportadas por respuestas distintas. El modo del concepto decide cómo se combinan.
        $unidadesPorRegla = [];
        foreach ($rules as $rule) {
            if ($rule->service_component_id === $componenteHeredado?->id && $rule->id !== $reglaHeredada?->id) continue;
            if ($components->has($rule->service_component_id)) {
                $unidadesPorRegla[$rule->service_component_id] = ($unidadesPorRegla[$rule->service_component_id] ?? 0) + (float)$rule->quantity;
            }
        }
        // Cada grupo satisfecho aporta sus unidades una sola vez, cualquiera sea la cantidad de condiciones verdaderas.
        $gruposActivados = $this->combinadas->activadas($service['database_id'], $questions, $answers);
        foreach ($gruposActivados as $grupo) {
            $id = $grupo['component_id'];
            if ($components->has($id)) $unidadesPorRegla[$id] = ($unidadesPorRegla[$id] ?? 0) + $grupo['quantity'];
        }
        $tarifaAplicada = $service['estimation_mode'] === 'automatic' ? $tariff : null;
        $baseDisponible = $tarifaAplicada !== null && $base !== null;
        if ($preciosSegmento->isNotEmpty() || ($base && $this->baseTecnica($base))) {
            $baseDisponible = $baseDisponible && $segmentPrice !== null;
        }
        if ($componenteHeredado) $baseDisponible = $baseDisponible && $reglaHeredada !== null;
        $baseMin = $baseDisponible ? ($segmentPrice?->price_min ?? $base->price_min) : null;
        $baseMax = $baseDisponible ? ($segmentPrice?->price_max ?? $base->price_max) : null;
        $precios = $tarifaAplicada ? DB::table('component_prices')->where('tariff_version_id', $tarifaAplicada->id)
            ->whereIn('service_component_id', $components->filter(fn($component) => !($component->shared_component_id ?? null))->keys())
            ->get()->keyBy('service_component_id') : collect();
        $preciosCompartidos = $tarifaAplicada && Schema::hasTable('shared_component_prices') ? DB::table('shared_component_prices')->where('tariff_version_id', $tarifaAplicada->id)
            ->whereIn('shared_component_id', $components->pluck('shared_component_id')->filter()->unique())
            ->get()->keyBy('shared_component_id') : collect();
        // En tarifas heredadas, el concepto de segmento aportaba la base económica en lugar de una fila por variante.
        $basePorcentualMin = $baseMin;
        $basePorcentualMax = $baseMax;
        if ($baseDisponible && $componenteHeredado && $reglaHeredada) {
            $heredado = $precios->get($componenteHeredado->id);
            $basePorcentualMin = $heredado ? $baseMin + round($heredado->price_min * $reglaHeredada->quantity, 2) : null;
            $basePorcentualMax = $heredado ? $baseMax + round($heredado->price_max * $reglaHeredada->quantity, 2) : null;
        }
        $available = !$incomplete && $baseDisponible;
        $modalidades = ModalidadPrecio::deVersion($tarifaAplicada?->id);
        $items = [];
        foreach ($components as $id => $concepto) {
            $conceptoEfectivo = $this->componenteEfectivo($concepto);
            $modo = $this->modoCobro($conceptoEfectivo);
            $quantity = $modo->unidades($concepto->is_default ? (float)$concepto->default_quantity : 0,
                $cantidadesIngresadas[$id] ?? [], $unidadesPorRegla[$id] ?? 0);
            if ($quantity <= 0) continue;

            $modalidad = ModalidadPrecio::resolver($concepto, $modalidades);
            $configuracion = ModalidadPrecio::configuracion($concepto, $modalidades);
            $porcentual = $configuracion['tipo_importe'] === 'porcentaje' && $modalidad !== ModalidadPrecio::COTIZACION;
            $price = $modalidad === ModalidadPrecio::COTIZACION || $porcentual ? null : (($concepto->shared_component_id ?? null)
                ? $preciosCompartidos->get($concepto->shared_component_id)
                : $precios->get($id));
            // El porcentual se activa una vez por servicio: las cantidades no multiplican su tasa ni su resultado.
            if ($porcentual) $quantity = 1;
            $unitMin = $porcentual ? Porcentaje::importe($basePorcentualMin, $configuracion['porcentaje']) : $price?->price_min;
            $unitMax = $porcentual ? Porcentaje::importe($basePorcentualMax, $configuracion['porcentaje']) : $price?->price_max;
            $available = $available && $unitMin !== null && $unitMax !== null;
            $items[] = ['component_id' => $id, 'shared_component_id' => $concepto->shared_component_id ?? null,
                // La instantánea explica la activación sin releer reglas mutables al consultar el historial.
                'reglas_activadas' => array_values(array_filter($gruposActivados, fn($g) => (int)$g['component_id'] === (int)$id)),
                'reglas_individuales' => $rules->where('service_component_id', $id)->filter(fn($r) => $id !== $componenteHeredado?->id || $r->id === $reglaHeredada?->id)->map(fn($r) => ['id' => $r->id, 'option_id' => $r->estimator_option_id, 'quantity' => (float)$r->quantity])->values()->all(),
                'modalidad_precio' => $modalidad,
                ...$configuracion,
                'base_porcentual' => $porcentual ? ['min' => $basePorcentualMin, 'max' => $basePorcentualMax, 'ambito' => 'precio_base', 'segment_option_id' => $opcionGlobal] : null,
                'motivo_revision' => $modalidad === ModalidadPrecio::COTIZACION ? 'a_cotizar' : ($unitMin === null
                    ? ($porcentual ? ($configuracion['porcentaje'] === null ? 'porcentaje_faltante' : 'base_porcentual_faltante') : 'precio_faltante') : null),
                'component_kind' => ($concepto->shared_component_id ?? null) ? 'shared' : 'specific',
                'name' => $conceptoEfectivo->name, 'slug' => $concepto->slug,
                'unit' => $conceptoEfectivo->unit_code, 'modo_cobro' => $modo->value, 'quantity' => $quantity,
                'min' => $unitMin, 'max' => $unitMax,
                'subtotal_min' => $unitMin !== null ? round($unitMin * $quantity, 2) : null,
                'subtotal_max' => $unitMax !== null ? round($unitMax * $quantity, 2) : null];
        }

        // Una revisión conserva lo conocido y su procedencia, aunque todavía no exista un total estimable.
        $subtotal = EconomiaEstimada::subtotal($baseMin, $baseMax, $items);
        // Los consumidores pueden explicar la revisión sin inferir que todos los importes nulos son el mismo caso.
        $motivos = collect($items)->pluck('motivo_revision')->filter()->all();
        if ($incomplete) $motivos[] = 'respuestas_pendientes';
        if (!$tarifaAplicada) $motivos[] = $service['estimation_mode'] === 'automatic' ? 'tarifario_no_disponible' : 'servicio_profesional';
        elseif (!$baseDisponible) $motivos[] = 'segmento_sin_precio';
        $ccl = in_array($tarifaAplicada?->currency_code, ['USD', 'ARS'], true) ? $this->cotizacion->vigente($tarifaAplicada) : null;
        return ['key' => (string)Str::uuid(), 'service' => $service, 'answers' => $snapshot, 'items' => $items,
            'motivos_revision' => array_values(array_unique($motivos)),
            'mode' => $available ? 'automatic' : 'manual', 'tariff_id' => $tarifaAplicada?->id, 'incomplete' => $incomplete,
            'currency' => $tariff?->currency_code ?? 'ARS', 'ccl_rate' => $ccl['valor'] ?? null,
            'ccl_source' => $ccl['fuente'] ?? null,
            'base_min' => $baseMin, 'base_max' => $baseMax, ...$subtotal,
            'min' => $available ? $subtotal['subtotal_min'] : null, 'max' => $available ? $subtotal['subtotal_max'] : null,
            'date' => now()->toDateTimeString()];
    }

    // El concepto tarifario antiguo y las configuraciones sin modalidad conservan la suma anterior.

    public function service(string $slug, bool $includeInactive = false): array
    {
        return collect($this->services($includeInactive))->firstWhere('id', $slug) ?? abort(404);
    }

    // Las reglas siguen apuntando al vínculo local; la identidad central aporta nombre, unidad y modo de cobro.

    public function questions(int $serviceId, bool $specificOnly = false): array
    {
        // Una exclusión local no altera el ID, los demás servicios ni las respuestas guardadas.
        return DB::table('estimator_questions')->where('active', 1)
            ->when(\Illuminate\Support\Facades\Schema::hasTable('preguntas_desvinculadas_servicio'),
                fn($consulta) => $consulta->whereNotIn('id', DB::table('preguntas_desvinculadas_servicio')
                    ->where('service_id', $serviceId)->select('question_id')))
            ->where(fn($q) => $q->where('service_id', $serviceId)->when(!$specificOnly, fn($query) => $query->orWhereNull('service_id')))
            ->orderBy('sort_order')->orderBy('id')->get()->map(fn($q) => [
                ...((array)$q),
                'options' => DB::table('estimator_options')->where('question_id', $q->id)->where('active', 1)->orderBy('sort_order')->get(),
            ])->all();
    }

    // Los importes comerciales de las variantes viven en su tabla. Esta fila común es solo un respaldo técnico.

    /** Devuelve la misma lista visible que utilizan la interfaz y la validación final. */
    public function visibleQuestions(array $questions, array $answers): array
    {
        return $this->visibilidad->filtrar($questions, $answers);
    }
}
