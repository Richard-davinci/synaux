<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\CatalogConfiguration;
use App\Services\Referencias\ConsultasReferencias;
use App\Services\Referencias\ImportadorReferencias;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class ReferenciasTarifariasController extends Controller
{
    // La pantalla puede explicar una migración pendiente; sus lecturas privadas y escrituras siempre exigen Administración.
    public function index(Request $request, ConsultasReferencias $consulta, CatalogConfiguration $catalogo)
    {
        $this->autorizar($request, false);
        $filtros = $request->validate(['buscar' => 'nullable|string|max:255', 'categoria' => 'nullable|string|max:255', 'segmento' => ['nullable', Rule::in(ImportadorReferencias::SEGMENTOS)],
            'version' => 'nullable|integer|min:1', 'pagina' => 'nullable|integer|min:1', 'pagina_historial' => 'nullable|integer|min:1', 'por_pagina' => ['nullable', Rule::in(['5', '10', '15', '20', 'todos'])]], ImportadorReferencias::MENSAJES);
        return Inertia::render('EspacioTrabajo', ['screen' => 'admin', 'area' => 'gestion', 'section' => 'referencias-tarifarias',
            'administration' => $catalogo->data(), 'referencesAdmin' => $consulta->datos($filtros)]);
    }

    private function autorizar(Request $request, bool $esquema = true): void
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        if ($esquema) abort_unless(Schema::hasTable('referencias_importaciones'), 503, 'La migración de referencias tarifarias está pendiente.');
    }

    // Se guarda únicamente una previsualización temporal en la sesión existente, sin persistir referencias.

    public function preview(Request $request, ImportadorReferencias $importador)
    {
        $this->autorizar($request);
        $request->session()->forget('referencias_pendientes');
        $request->validate(['archivo' => 'required|file|max:2048|extensions:json'], ImportadorReferencias::MENSAJES);
        $archivo = $request->file('archivo');
        $contenido = file_get_contents($archivo->getRealPath());
        $p = $importador->previsualizar($contenido);
        $token = null;
        if ($p['valido']) {
            $token = (string)Str::uuid();
            $request->session()->put('referencias_pendientes', ['token' => $token, 'usuario' => $request->user()->id,
                'contenido' => $contenido, 'archivo' => $archivo->getClientOriginalName(), 'expira' => now()->addMinutes(15)->timestamp]);
        }
        return response()->json(['valido' => $p['valido'], 'errores' => $p['errores'], 'resumen' => $p['resumen'], 'fuente' => $p['datos']['fuente'],
            'registros' => $p['datos']['registros'], 'token' => $token])->header('Cache-Control', 'no-store');
    }

    // El token liga la confirmación al archivo ya validado, su cuenta y un vencimiento de quince minutos.
    public function confirm(Request $request, ImportadorReferencias $importador)
    {
        $this->autorizar($request);
        $data = $request->validate(['token' => 'required|uuid', 'confirmar' => 'accepted'], ImportadorReferencias::MENSAJES);
        $p = $request->session()->get('referencias_pendientes');
        if (!$p || $p['usuario'] !== $request->user()->id || $p['expira'] < now()->timestamp || !hash_equals($p['token'], $data['token'])) throw ValidationException::withMessages(['token' => 'La previsualización venció o cambió. Volvé a seleccionar el archivo.']);
        $result = $importador->importar($p['contenido'], $request->user()->id, $p['archivo']);
        $request->session()->forget('referencias_pendientes');
        return redirect('/admin/referencias-tarifarias?version=' . $result['id'])->with('notice', $result['created'] ? 'Referencias importadas. Los precios propios no cambiaron.' : 'Esta versión ya estaba importada; no se duplicaron registros.');
    }

    public function detail(Request $request, int $reference, ConsultasReferencias $consulta)
    {
        $this->autorizar($request);
        return response()->json($consulta->detalle($reference));
    }

    // La relación requiere destino real, unidad compatible y revisión explícita; no se copian importes.
    public function link(Request $request, int $reference)
    {
        $this->autorizar($request);
        $data = $request->validate(['destino_tipo' => ['required', Rule::in(['servicio', 'adicional', 'compartido'])], 'destino_id' => 'required|integer',
            'unidad_confirmada' => 'required|string|max:32', 'justificacion' => 'required|string|min:10|max:3000', 'alcance_confirmado' => 'accepted'], ImportadorReferencias::MENSAJES);
        DB::transaction(function () use ($data, $reference, $request) {
            $externo = DB::table('referencias_servicios')->where('id', $reference)->lockForUpdate()->firstOrFail();
            [$tabla, $columna] = match ($data['destino_tipo']) {
                'servicio' => ['services', 'service_id'],
                'adicional' => ['service_components', 'service_component_id'],
                default => ['shared_components', 'shared_component_id']
            };
            $destino = DB::table($tabla)->where('id', $data['destino_id'])->where('active', 1)->first();
            if (!$destino || ($tabla === 'service_components' && $destino->shared_component_id)) throw ValidationException::withMessages(['destino_id' => 'Elegí un destino activo; los compartidos se relacionan desde su identidad central.']);
            $unidad = ConsultasReferencias::unidad($data['unidad_confirmada']);
            if (($externo->unidad_cobro !== 'no_indicada' && $unidad !== ConsultasReferencias::unidad($externo->unidad_cobro))
                || (isset($destino->unit_code) && $unidad !== ConsultasReferencias::unidad($destino->unit_code))) throw ValidationException::withMessages(['unidad_confirmada' => 'Las unidades no coinciden. No se genera una equivalencia automática.']);
            $identidad = ['referencia_servicio_id' => $reference, 'destino_clave' => $data['destino_tipo'] . ':' . (int)$data['destino_id']];
            $existente = DB::table('referencias_correspondencias')->where($identidad)->first();
            DB::table('referencias_correspondencias')->updateOrInsert($identidad,
                ['service_id' => null, 'service_component_id' => null, 'shared_component_id' => null, $columna => $data['destino_id'], 'unidad_confirmada' => $unidad,
                    'justificacion' => $data['justificacion'], 'user_id' => $request->user()->id, 'active' => true, 'created_at' => $existente?->created_at ?? now(), 'updated_at' => now()]);
        }, 3);
        return back()->with('notice', 'Correspondencia registrada. No se modificaron precios propios.');
    }

    // Desactivar conserva la referencia, su importación y el registro de correspondencia.
    public function unlink(Request $request, int $mapping)
    {
        $this->autorizar($request);
        DB::table('referencias_correspondencias')->where('id', $mapping)->firstOrFail();
        DB::table('referencias_correspondencias')->where('id', $mapping)->update(['active' => false, 'updated_at' => now()]);
        return back()->with('notice', 'Correspondencia desactivada; las referencias se conservaron.');
    }

    // El endpoint comercial antiguo queda cerrado explícitamente; nunca publica una tarifa por compatibilidad.
    public function legacy(Request $request)
    {
        $this->autorizar($request, false);
        return response()->json(['message' => 'La importación comercial anterior fue retirada. Usá Referencias tarifarias y su previsualización de archivo.'], 410);
    }
}
