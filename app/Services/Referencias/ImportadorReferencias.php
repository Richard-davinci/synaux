<?php

namespace App\Services\Referencias;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Valida e importa documentos locales versionados. No conoce ni escribe el tarifario comercial ni consulta Internet.
final class ImportadorReferencias
{
    public const SEGMENTOS = ['particular', 'pyme', 'empresa'];
    public const TIPOS = ['observado', 'convertido', 'confirmado_usuario'];
    // Los errores del archivo y de sus formularios se explican en español, sin cambiar validaciones globales.
    public const MENSAJES = [
        'required' => 'Completá el campo :attribute.', 'in' => 'El campo :attribute contiene un valor no admitido.',
        'string' => 'El campo :attribute debe ser texto.', 'array' => 'El campo :attribute debe ser una lista o un objeto.',
        'list' => 'El campo :attribute debe ser una lista consecutiva.', 'numeric' => 'El campo :attribute debe ser numérico.',
        'integer' => 'El campo :attribute debe ser un número entero.', 'decimal' => 'El campo :attribute tiene una precisión decimal no admitida.',
        'min' => 'El campo :attribute no cumple el mínimo permitido (:min).', 'max' => 'El campo :attribute supera el máximo permitido (:max).',
        'gt' => 'El campo :attribute debe ser mayor que :value.', 'boolean' => 'El campo :attribute debe ser verdadero o falso.',
        'date' => 'El campo :attribute debe ser una fecha válida.', 'date_format' => 'El campo :attribute debe tener formato :format.',
        'url' => 'El campo :attribute debe ser una URL HTTP o HTTPS válida.', 'alpha_dash' => 'El campo :attribute solo admite letras, números, guiones y guiones bajos.',
        'regex' => 'El campo :attribute tiene un formato inválido.', 'accepted' => 'Confirmá el campo :attribute para continuar.',
        'uuid' => 'La previsualización no es válida. Seleccioná el archivo nuevamente.', 'file' => 'Seleccioná un archivo válido.',
        'extensions' => 'El archivo debe tener extensión JSON.',
    ];

    public function importar(string $contenido, int $usuario, string $archivo = 'referencias.json'): array
    {
        abort_unless(\App\Models\User::find($usuario)?->puedeAdministrarSynaux(), 403);
        abort_unless(Schema::hasTable('referencias_importaciones'), 503, 'La migración de referencias tarifarias está pendiente.');
        $preview = $this->previsualizar($contenido);
        if (!$preview['valido']) throw ValidationException::withMessages(['archivo' => 'El archivo contiene registros inválidos. Revisá la previsualización.']);
        $datos = $preview['datos'];
        return DB::transaction(function () use ($datos, $preview, $usuario, $archivo, $contenido) {
            $fuente = $datos['fuente'];
            // La unicidad de la versión serializa confirmaciones concurrentes; cualquier fallo posterior revierte todo.
            $creado = DB::table('referencias_importaciones')->insertOrIgnore([
                'fuente_id' => $fuente['id'], 'version_fuente' => $fuente['version'], 'nombre' => $fuente['nombre'], 'huella' => $preview['huella'],
                'archivo' => basename($archivo), 'contenido_json' => $contenido, 'user_id' => $usuario, 'importado_en' => now(),
            ]);
            $version = DB::table('referencias_importaciones')->where('fuente_id', $fuente['id'])->where('version_fuente', $fuente['version'])->firstOrFail();
            if (!hash_equals($version->huella, $preview['huella'])) throw ValidationException::withMessages(['archivo' => 'Esta versión de la fuente ya existe con otro contenido. Usá una nueva versión; no se sobrescribe la anterior.']);
            if (!$creado) return ['created' => false, 'id' => $version->id, ...$preview['resumen']];
            $servicios = [];
            foreach ($datos['registros'] as $r) {
                if (!isset($servicios[$r['servicio_id']])) $servicios[$r['servicio_id']] = DB::table('referencias_servicios')->insertGetId([
                    'importacion_id' => $version->id, 'clave' => $r['servicio_id'], 'categoria' => $r['categoria'], 'nombre' => $r['nombre'],
                    'descripcion_original' => $r['descripcion_original'], 'unidad_cobro' => $r['unidad_cobro'], 'fecha_vigencia' => $r['fecha_vigencia'] ?? null, 'observaciones' => $r['observaciones'] ?? null,
                ]);
                DB::table('referencias_precios')->insert([
                    'referencia_servicio_id' => $servicios[$r['servicio_id']], 'clave' => $r['id'], 'segmento' => $r['segmento'], 'moneda_original' => $r['moneda_original'],
                    'importe_original' => $r['importe_original'], 'texto_importe_original' => $r['texto_importe_original'] ?? null, 'moneda_equivalente' => $r['moneda_equivalente'] ?? null,
                    'importe_equivalente' => $r['importe_equivalente'] ?? null, 'tipo_cambio' => $r['tipo_cambio'] ?? null, 'tipo_cambio_asumido' => $r['tipo_cambio_asumido'],
                    'procedencia_tipo' => $r['procedencia']['tipo'], 'procedencia_json' => json_encode($r['procedencia'], JSON_THROW_ON_ERROR),
                    'fecha_importacion' => now(), 'fecha_vigencia' => $r['fecha_vigencia'] ?? null, 'observaciones' => $r['observaciones'] ?? null,
                ]);
            }
            return ['created' => true, 'id' => $version->id, ...$preview['resumen']];
        }, 3);
    }

    // Ordenar claves evita duplicar una misma versión por espacios, formato JSON u orden de registros.

    public function previsualizar(string $contenido): array
    {
        if (strlen($contenido) > 2 * 1024 * 1024) throw ValidationException::withMessages(['archivo' => 'El archivo supera 2 MB.']);
        try {
            $datos = json_decode(str_starts_with($contenido, "\xEF\xBB\xBF") ? substr($contenido, 3) : $contenido, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['archivo' => 'El archivo debe contener JSON válido.']);
        }
        $raiz = Validator::make(is_array($datos) ? $datos : [], [
            'formato' => 'required|in:synaux.referencias.v1', 'fuente' => 'required|array',
            'fuente.id' => 'required|string|alpha_dash:ascii|max:100', 'fuente.version' => 'required|string|alpha_dash:ascii|max:100',
            'fuente.nombre' => 'required|string|max:255', 'fuente.url' => 'nullable|url:http,https|max:2048',
            'fuente.documento' => 'nullable|string|max:255', 'fuente.documento_sha256' => 'nullable|regex:/^[a-f0-9]{64}$/',
            'fuente.fecha_vigencia' => 'nullable|date_format:Y-m-d', 'fuente.observaciones' => 'nullable|string|max:10000',
            'registros' => 'required|array|list|min:1|max:3000',
            'totales' => 'sometimes|array', 'totales.*' => 'integer|min:0',
        ], self::MENSAJES);
        if ($raiz->fails()) throw ValidationException::withMessages($raiz->errors()->toArray());
        $errores = [];
        $filas = [];
        $servicios = [];
        $ids = [];
        $pares = [];
        foreach ($datos['registros'] as $i => $r) {
            $v = Validator::make(is_array($r) ? $r : [], [
                'id' => 'required|string|alpha_dash:ascii|max:150', 'servicio_id' => 'required|string|alpha_dash:ascii|max:100',
                'categoria' => 'required|string|max:255', 'nombre' => 'required|string|max:255', 'descripcion_original' => 'required|string|max:10000',
                'unidad_cobro' => ['required', Rule::in(['hora', 'mes', 'servicio', 'unidad', 'no_indicada'])],
                'segmento' => ['required', Rule::in(self::SEGMENTOS)], 'moneda_original' => ['required', Rule::in(['USD', 'ARS', 'EUR'])],
                'importe_original' => 'required|numeric|decimal:0,2|min:0|max:1000000000', 'texto_importe_original' => 'nullable|string|max:255',
                'moneda_equivalente' => ['nullable', Rule::in(['USD', 'ARS', 'EUR'])], 'importe_equivalente' => 'nullable|numeric|decimal:0,2|min:0|max:1000000000',
                'tipo_cambio' => 'nullable|numeric|decimal:0,4|gt:0|max:1000000', 'tipo_cambio_asumido' => 'required|boolean',
                'procedencia' => 'required|array', 'procedencia.tipo' => ['required', Rule::in(self::TIPOS)],
                'procedencia.fuente_url' => 'nullable|url:http,https|max:2048', 'procedencia.evidencia' => 'required|string|max:3000',
                'procedencia.observaciones' => 'nullable|string|max:10000', 'fecha_importacion' => 'nullable|date',
                'fecha_vigencia' => 'nullable|date_format:Y-m-d', 'observaciones' => 'nullable|string|max:10000',
            ], self::MENSAJES);
            $problemas = $v->errors()->all();
            if (!$problemas) {
                if (isset($ids[$r['id']])) $problemas[] = 'El identificador de la referencia está repetido.';
                $par = $r['servicio_id'] . ':' . $r['segmento'];
                if (isset($pares[$par])) $problemas[] = 'El servicio y segmento están repetidos.';
                $ids[$r['id']] = true;
                $pares[$par] = true;
                $ficha = [];
                foreach (['servicio_id', 'categoria', 'nombre', 'descripcion_original', 'unidad_cobro'] as $campo) $ficha[$campo] = $r[$campo];
                if (isset($servicios[$r['servicio_id']]) && $servicios[$r['servicio_id']] !== $ficha) $problemas[] = 'La ficha original del servicio difiere entre segmentos.';
                $servicios[$r['servicio_id']] = $ficha;
                $convertido = $r['procedencia']['tipo'] === 'convertido';
                $equivalente = isset($r['importe_equivalente'], $r['moneda_equivalente'], $r['tipo_cambio']);
                if ($convertido) {
                    // La primera conversión admitida es ARS→USD declarada; nunca se toma el CCL vigente de synaux.
                    if (!$equivalente || $r['moneda_original'] !== 'ARS' || $r['moneda_equivalente'] !== 'USD'
                        || empty($r['procedencia']['observaciones'])) $problemas[] = 'La conversión exige original ARS, equivalente USD, tipo de cambio y explicación de procedencia.';
                    elseif (abs(round((float)$r['importe_original'] / (float)$r['tipo_cambio'], 2) - (float)$r['importe_equivalente']) > 0.001) $problemas[] = 'El equivalente no coincide con la conversión declarada, redondeada a dos decimales.';
                } elseif (isset($r['importe_equivalente']) || isset($r['moneda_equivalente']) || isset($r['tipo_cambio']) || $r['tipo_cambio_asumido']) {
                    $problemas[] = 'Una referencia sin conversión no debe declarar equivalentes ni tipos de cambio.';
                }
                $r['importe_original'] = number_format((float)$r['importe_original'], 2, '.', '');
                if ($equivalente) {
                    $r['importe_equivalente'] = number_format((float)$r['importe_equivalente'], 2, '.', '');
                    $r['tipo_cambio'] = number_format((float)$r['tipo_cambio'], 4, '.', '');
                }
                // La fecha real de importación la fija la confirmación, no el archivo ni una fecha de vigencia inferida.
                $r['fecha_importacion'] = null;
                $filas[] = $r;
            }
            if ($problemas) $errores[] = ['fila' => $i + 1, 'id' => $r['id'] ?? null, 'errores' => $problemas];
        }
        foreach ($servicios as $id => $ficha) if (count(array_filter(self::SEGMENTOS, fn($s) => isset($pares[$id . ':' . $s]))) !== 3) $errores[] = ['fila' => null, 'id' => $id, 'errores' => ['El servicio necesita sus tres segmentos explícitos, sin completar precios ausentes.']];
        $resumen = ['servicios' => count($servicios), 'referencias' => count($datos['registros'])];
        foreach (self::TIPOS as $tipo) $resumen[$tipo] = count(array_filter($filas, fn($r) => $r['procedencia']['tipo'] === $tipo));
        foreach ($datos['totales'] ?? [] as $clave => $valor) if (isset($resumen[$clave]) && $resumen[$clave] !== (int)$valor) $errores[] = ['fila' => null, 'id' => null, 'errores' => ['El total declarado de ' . $clave . ' no coincide con los registros.']];
        $datos['registros'] = $filas;
        usort($datos['registros'], fn($a, $b) => strcmp($a['id'], $b['id']));
        return ['valido' => !$errores, 'errores' => $errores, 'resumen' => $resumen, 'datos' => $datos, 'huella' => hash('sha256', json_encode($this->ordenar($datos), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))];
    }

    private function ordenar(mixed $valor): mixed
    {
        if (!is_array($valor)) return $valor;
        if (!array_is_list($valor)) ksort($valor);
        return array_map($this->ordenar(...), $valor);
    }
}
