<?php

namespace App\Services\Admin;

use App\Services\Catalog\ModalidadPrecio;
use App\Services\Catalog\TipoCliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PreciosCatalogo
{
    // El catálogo y la administración consultan el mismo tarifario publicado.
    public static function reglas(): array
    {
        $importe = 'required|numeric|decimal:0,2|min:0|max:100000000';

        return [
            'precios' => 'required|array:segmentos,conceptos',
            'precios.segmentos' => 'required|array|max:100',
            'precios.conceptos' => 'present|array|max:1000',
            'precios.segmentos.*.id' => 'required|integer|distinct',
            'precios.segmentos.*.min' => $importe,
            'precios.segmentos.*.max' => $importe,
            'precios.conceptos.*.id' => 'required|integer|distinct',
            'precios.conceptos.*.min' => 'nullable|numeric|decimal:0,2|min:0|max:100000000',
            'precios.conceptos.*.max' => 'nullable|numeric|decimal:0,2|min:0|max:100000000',
        ];
    }

    public function guardarModalidad(int $id, bool $compartido, string $modalidad, array $configuracion = []): void
    {
        if (!in_array($modalidad, [ModalidadPrecio::TARIFARIO, ModalidadPrecio::COTIZACION], true)) {
            throw ValidationException::withMessages(['modalidad_precio' => 'Elegí una modalidad válida.']);
        }
        if (!Schema::hasTable('modalidades_precio_adicionales')) {
            if ($modalidad === ModalidadPrecio::COTIZACION || ($configuracion['tipo_importe'] ?? 'importe') === 'porcentaje') throw ValidationException::withMessages(['modalidad_precio' => 'La migración de modalidades de precio está pendiente de aplicación.']);
            return;
        }
        $clave = $compartido ? 'shared_component_id' : 'service_component_id';
        $tabla = $compartido ? 'shared_components' : 'service_components';
        $concepto = DB::table($tabla)->find($id) ?? abort(404);
        if (!$compartido && $concepto->shared_component_id) throw ValidationException::withMessages(['modalidad_precio' => 'Editá la modalidad desde el concepto compartido central.']);
        $vigente = $this->vigente();
        $filaAnterior = ModalidadPrecio::deVersion($vigente?->id)->firstWhere($clave, $id);
        $anterior = $filaAnterior->modalidad ?? ModalidadPrecio::TARIFARIO;
        $tipo = $configuracion['tipo_importe'] ?? $filaAnterior->tipo_importe ?? 'importe';
        $porcentaje = array_key_exists('porcentaje', $configuracion) ? $configuracion['porcentaje'] : ($filaAnterior->porcentaje ?? null);
        if (!in_array($tipo, ['importe', 'porcentaje'], true) || ($porcentaje !== null && (!is_numeric($porcentaje) || $porcentaje < 0 || $porcentaje > 100 || round($porcentaje, 2) != $porcentaje))) {
            throw ValidationException::withMessages(['porcentaje' => 'Usá un porcentaje entre 0 y 100 con hasta dos decimales.']);
        }
        $tieneEsquema = Schema::hasColumn('modalidades_precio_adicionales', 'tipo_importe');
        if (!$tieneEsquema && $tipo === 'porcentaje') throw ValidationException::withMessages(['tipo_importe' => 'La migración de porcentajes está pendiente.']);
        if ($anterior === $modalidad && $tipo === ($filaAnterior->tipo_importe ?? 'importe')
            && (($porcentaje === null && ($filaAnterior->porcentaje ?? null) === null) || ($porcentaje !== null && ($filaAnterior->porcentaje ?? null) !== null && (float)$porcentaje === (float)$filaAnterior->porcentaje))) return;
        $version = $this->copiarVersion($vigente);
        DB::table('modalidades_precio_adicionales')->updateOrInsert(['tariff_version_id' => $version, $clave => $id], ['modalidad' => $modalidad, ...($tieneEsquema ? ['tipo_importe' => $tipo, 'porcentaje' => $porcentaje] : [])]);
    }

    public function vigente()
    {
        return DB::table('tariff_versions')->where('active', 1)->where('effective_from', '<=', now())
            ->orderByDesc('effective_from')->orderByDesc('id')->first();
    }

    // Cambiar modalidad publica otra tarifa y conserva todos los precios, incluso cuando temporalmente no se usan.

    private function copiarVersion($vigente, ?int $servicio = null): int
    {
        $ahora = now();
        DB::table('tariff_versions')->where('active', 1)->where('effective_from', '<=', $ahora)->update(['active' => false]);
        // La versión nueva hereda moneda, CCL y procedencia, pero recibe una fecha y vigencia propias.
        $datosVersion = $vigente ? (array)$vigente : [];
        unset($datosVersion['id'], $datosVersion['source_fingerprint']);
        $datosVersion = array_intersect_key($datosVersion, array_flip(Schema::getColumnListing('tariff_versions')));
        $datosVersion = [...$datosVersion, 'name' => $vigente->name ?? 'Precios del catálogo',
            'currency_code' => $vigente->currency_code ?? 'USD', 'effective_from' => $ahora,
            'active' => true, 'created_at' => $ahora];
        $version = DB::table('tariff_versions')->insertGetId($datosVersion);
        if (!$vigente) return $version;

        $columnas = ['price_min', 'price_max'];
        foreach ([
                     'service_prices' => ['service_id'],
                     'service_segment_prices' => ['service_id', 'estimator_option_id'],
                     'component_prices' => ['service_component_id'],
                 ] as $tabla => $claves) {
            $origen = DB::table($tabla)->where('tariff_version_id', $vigente->id)
                ->selectRaw('? as tariff_version_id', [$version])->addSelect([...$claves, ...$columnas]);
            if ($servicio !== null && $tabla === 'component_prices') {
                $cotizables = ModalidadPrecio::deVersion($vigente->id)->filter(fn($m) => $m->modalidad === ModalidadPrecio::COTIZACION || ($m->tipo_importe ?? 'importe') === 'porcentaje')->pluck('service_component_id')->filter();
                $origen->where(fn($q) => $q->whereNotIn('service_component_id', DB::table('service_components')->where('service_id', $servicio)->select('id'))
                    ->orWhereIn('service_component_id', $cotizables));
            } elseif ($servicio !== null) {
                $origen->where('service_id', '!=', $servicio);
            }
            DB::table($tabla)->insertUsing(['tariff_version_id', ...$claves, ...$columnas], $origen);
        }
        // Los precios de conceptos compartidos se copian una sola vez, no por cada servicio vinculado.
        if (Schema::hasTable('shared_component_prices')) {
            $compartidos = DB::table('shared_component_prices')->where('tariff_version_id', $vigente->id)
                ->selectRaw('? as tariff_version_id', [$version])->addSelect(['shared_component_id', ...$columnas]);
            DB::table('shared_component_prices')->insertUsing(['tariff_version_id', 'shared_component_id', ...$columnas], $compartidos);
        }
        $this->copiarModalidades($vigente->id, $version);
        return $version;
    }

    // Todas las publicaciones reutilizan el mismo copiado de metadatos, manteniendo una fuente central por identidad.

    public function copiarModalidades(?int $origen, int $destino): void
    {
        if (!$origen || !Schema::hasTable('modalidades_precio_adicionales')) return;
        $columnas = ['service_component_id', 'shared_component_id', 'modalidad'];
        if (Schema::hasColumn('modalidades_precio_adicionales', 'tipo_importe')) $columnas = [...$columnas, 'tipo_importe', 'porcentaje'];
        $filas = DB::table('modalidades_precio_adicionales')->where('tariff_version_id', $origen)
            ->selectRaw('? as tariff_version_id', [$destino])->addSelect($columnas);
        DB::table('modalidades_precio_adicionales')->insertUsing(['tariff_version_id', ...$columnas], $filas);
    }

    // Publica una versión nueva copiando los importes vigentes y cambiando solo el precio central elegido.
    public function guardarPrecioCompartido(int $componente, ?float $minimo, ?float $maximo): int
    {
        if (!Schema::hasTable('shared_component_prices')) {
            throw ValidationException::withMessages(['precio' => 'La migración de adicionales compartidos todavía está pendiente de aplicación.']);
        }
        DB::table('shared_components')->where('id', $componente)->firstOrFail();
        $vigente = $this->vigente();
        if (!$vigente) {
            throw ValidationException::withMessages(['precio' => 'Primero necesitás una versión vigente del tarifario.']);
        }
        if (($config = ModalidadPrecio::deVersion($vigente->id)->firstWhere('shared_component_id', $componente)) && ($config->modalidad === ModalidadPrecio::COTIZACION || ($config->tipo_importe ?? 'importe') === 'porcentaje')) {
            throw ValidationException::withMessages(['precio' => 'Este concepto no utiliza un precio monetario por unidad. Revisá su modalidad económica en Editar concepto.']);
        }
        if (($minimo === null) !== ($maximo === null) || ($minimo !== null && $maximo < $minimo)) {
            throw ValidationException::withMessages(['price_max' => 'Completá ambos importes y verificá que el máximo no sea menor al mínimo.']);
        }

        $version = $this->copiarVersion($vigente);
        DB::table('shared_component_prices')->where('tariff_version_id', $version)
            ->where('shared_component_id', $componente)->delete();
        if ($minimo !== null && $maximo !== null) {
            DB::table('shared_component_prices')->insert([
                'tariff_version_id' => $version, 'shared_component_id' => $componente,
                'price_min' => $minimo, 'price_max' => $maximo,
            ]);
        }

        return $version;
    }

    public function bloquearVersiones(): void
    {
        DB::table('tariff_versions')->orderBy('id')->lockForUpdate()->first();
    }

    // Las operaciones comparten el bloqueo de la primera versión para copiar siempre la última publicada.

    public function guardarServicio(int $servicio, array $precios): void
    {
        $vigente = $this->vigente();
        $segmentos = $this->segmentos()->pluck('id');
        $conceptos = $this->conceptos($servicio);
        if ($segmentos->count() !== count(TipoCliente::ETIQUETAS) || $segmentos->diff(array_column($precios['segmentos'], 'id'))->isNotEmpty()
            || count($precios['segmentos']) !== $segmentos->count()
            || $conceptos->diff(array_column($precios['conceptos'], 'id'))->isNotEmpty()
            || count($precios['conceptos']) !== $conceptos->count()) {
            throw ValidationException::withMessages(['precios' => 'Completá los tipos de cliente y los adicionales activos de este servicio.']);
        }
        // Los opcionales pueden quedar a cotizar. Los incluidos necesitan un importe explícito, incluso si es cero.
        $incluidos = $this->conceptos($servicio, soloIncluidos: true);
        foreach ($precios as $grupo => $filas) {
            foreach ($filas as $i => $precio) {
                $min = $precio['min'] ?? null;
                $max = $precio['max'] ?? null;
                if (($min === null) !== ($max === null) || ($min === null && $incluidos->contains($precio['id']) && $grupo === 'conceptos')) {
                    throw ValidationException::withMessages(["precios.$grupo.$i." . ($min === null ? 'min' : 'max') => 'Completá el importe del adicional.']);
                }
                if ($min !== null && $max < $min) {
                    throw ValidationException::withMessages(["precios.$grupo.$i.max" => 'El máximo debe ser mayor o igual al mínimo.']);
                }
            }
        }
        if ($vigente && $vigente->currency_code !== 'USD'
            && DB::table('service_prices')->where('tariff_version_id', $vigente->id)->exists()) {
            throw ValidationException::withMessages(['precios' => 'La tarifa vigente contiene precios en otra moneda. Para operar en USD primero hay que migrar esa tarifa con una cotización acordada.']);
        }

        $version = $this->copiarVersion($vigente, $servicio);
        // La variante ya representa el importe inicial; la fila base es un respaldo técnico sin cargo.
        DB::table('service_prices')->insert([
            'tariff_version_id' => $version, 'service_id' => $servicio, 'price_min' => 0, 'price_max' => 0,
        ]);
        foreach (['segmentos' => ['service_segment_prices', 'estimator_option_id'], 'conceptos' => ['component_prices', 'service_component_id']] as $grupo => [$tabla, $columna]) {
            foreach ($precios[$grupo] as $precio) {
                if (!isset($precio['min'], $precio['max'])) continue;
                $fila = [
                    'tariff_version_id' => $version, $columna => $precio['id'],
                    'price_min' => $precio['min'], 'price_max' => $precio['max'],
                ];
                if ($grupo === 'segmentos') $fila['service_id'] = $servicio;
                DB::table($tabla)->insert($fila);
            }
        }
    }

    // Una edición de importes crea una versión de precios para conservar el cálculo histórico.

    public function segmentos()
    {
        return TipoCliente::opcionesActivas();
    }

    private function conceptos(int $servicio, bool $soloIncluidos = false)
    {
        $modalidades = ModalidadPrecio::deVersion($this->vigente()?->id);
        return DB::table('service_components')->where('service_id', $servicio)->where('active', 1)
            ->when(Schema::hasColumn('service_components', 'shared_component_id'), fn($query) => $query->whereNull('shared_component_id'))
            ->where('slug', '!=', TipoCliente::CONCEPTO_HEREDADO)
            ->when($soloIncluidos, fn($consulta) => $consulta->where('is_default', 1))->get()
            ->reject(fn($concepto) => ModalidadPrecio::resolver($concepto, $modalidades) === ModalidadPrecio::COTIZACION || ModalidadPrecio::configuracion($concepto, $modalidades)['tipo_importe'] === 'porcentaje')
            ->pluck('id');
    }

    public function tieneCobertura(int $servicio): bool
    {
        $version = $this->vigente()?->id;
        if (!$version) return false;

        $segmentos = $this->segmentos()->pluck('id');
        $cargados = DB::table('service_segment_prices')->where('tariff_version_id', $version)
            ->where('service_id', $servicio)->pluck('estimator_option_id');
        $conceptos = DB::table('component_prices')->where('tariff_version_id', $version)->pluck('service_component_id');
        $compartidos = Schema::hasTable('shared_component_prices')
            ? DB::table('shared_component_prices')->where('tariff_version_id', $version)->pluck('shared_component_id') : collect();
        $requeridos = Schema::hasColumn('service_components', 'shared_component_id')
            ? DB::table('service_components')->where('service_id', $servicio)->where('active', 1)->where('is_default', 1)
                ->whereNotNull('shared_component_id')->pluck('shared_component_id') : collect();
        $cotizables = ModalidadPrecio::deVersion($version)->where('modalidad', ModalidadPrecio::COTIZACION)->pluck('shared_component_id')->filter();
        $metadatos = ModalidadPrecio::deVersion($version);
        $requeridos = $requeridos->diff($cotizables)->diff($metadatos->where('tipo_importe', 'porcentaje')->pluck('shared_component_id')->filter());
        // Un porcentual incluido exige porcentaje configurado (cero es válido), además de la base del segmento.
        $incluidos = DB::table('service_components')->where('service_id', $servicio)->where('active', 1)->where('is_default', 1)->get();
        foreach ($incluidos as $incluido) {
            $config = ModalidadPrecio::configuracion($incluido, $metadatos);
            if (ModalidadPrecio::resolver($incluido, $metadatos) !== ModalidadPrecio::COTIZACION && $config['tipo_importe'] === 'porcentaje' && $config['porcentaje'] === null) return false;
        }

        return DB::table('service_prices')->where('tariff_version_id', $version)->where('service_id', $servicio)->exists()
            && $segmentos->count() === count(TipoCliente::ETIQUETAS) && $segmentos->diff($cargados)->isEmpty()
            && $this->conceptos($servicio, soloIncluidos: true)->diff($conceptos)->isEmpty()
            && $requeridos->diff($compartidos)->isEmpty();
    }
}
