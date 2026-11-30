<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ReglaCombinadaController extends Controller
{
    // Guarda exclusivamente grupos locales; no convierte ni sincroniza las reglas individuales de Preguntas.
    public function save(Request $request, int $service)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        abort_unless(Schema::hasTable('reglas_combinadas'), 503, 'La migración de reglas combinadas está pendiente.');
        $data = $request->validate([
            'id' => 'nullable|integer', 'nombre' => 'required|string|max:255',
            'service_component_id' => 'required|integer', 'quantity' => 'required|numeric|decimal:0,4|gt:0|max:10000',
            'combinador' => ['required', Rule::in(['and', 'or'])], 'active' => 'required|boolean',
            'condiciones' => 'required|array|list|min:2|max:20',
            'condiciones.*' => 'required|array:question_id,option_id,operador',
            'condiciones.*.question_id' => 'required|integer', 'condiciones.*.option_id' => 'required|integer',
            'condiciones.*.operador' => ['required', Rule::in(['equals', 'not_equals', 'contains', 'not_contains'])],
        ]);
        DB::transaction(function () use ($data, $service) {
            DB::table('services')->where('id', $service)->lockForUpdate()->firstOrFail();
            if ($data['id'] ?? null) DB::table('reglas_combinadas')->where('service_id', $service)->where('id', $data['id'])->lockForUpdate()->firstOrFail();
            // Siempre se puede retirar una regla existente, aunque una dependencia ya esté inactiva.
            if (($data['id'] ?? null) && !$data['active']) {
                DB::table('reglas_combinadas')->where('id', $data['id'])->update(['active' => false, 'updated_at' => now()]);
                return;
            }
            $concepto = DB::table('service_components')->where('service_id', $service)->where('id', $data['service_component_id'])->where('active', 1)->first();
            if (!$concepto || (($concepto->shared_component_id ?? null) && !DB::table('shared_components')->where('id', $concepto->shared_component_id)->where('active', 1)->exists())) {
                throw ValidationException::withMessages(['service_component_id' => 'Elegí un concepto activo de este servicio.']);
            }
            $claves = [];
            foreach ($data['condiciones'] as $i => $condicion) {
                $pregunta = DB::table('estimator_questions')->where('id', $condicion['question_id'])->where('active', 1)
                    ->where(fn($q) => $q->where('service_id', $service)->orWhereNull('service_id'))->first();
                $operadores = $pregunta?->input_type === 'single_choice' ? ['equals', 'not_equals']
                    : ($pregunta?->input_type === 'multiple_choice' ? ['contains', 'not_contains'] : []);
                if (!$pregunta || !in_array($condicion['operador'], $operadores, true)
                    || !DB::table('estimator_options')->where('id', $condicion['option_id'])->where('question_id', $pregunta->id)->where('active', 1)->exists()) {
                    throw ValidationException::withMessages(["condiciones.$i.question_id" => 'Revisá la pregunta, su operador y una respuesta activa de esa pregunta.']);
                }
                if (Schema::hasTable('preguntas_desvinculadas_servicio') && DB::table('preguntas_desvinculadas_servicio')
                        ->where('service_id', $service)->where('question_id', $pregunta->id)->exists()) {
                    throw ValidationException::withMessages(["condiciones.$i.question_id" => 'La pregunta está desvinculada de este servicio.']);
                }
                $clave = implode(':', [$condicion['question_id'], $condicion['option_id'], $condicion['operador']]);
                if (in_array($clave, $claves, true)) throw ValidationException::withMessages(['condiciones' => 'No repitas la misma condición.']);
                $claves[] = $clave;
            }
            // La huella canónica reconoce la misma regla aunque se reordenen sus condiciones.
            sort($claves);
            $huella = hash('sha256', json_encode([(int)$data['service_component_id'], $data['combinador'], $claves]));
            if (DB::table('reglas_combinadas')->where('service_id', $service)->where('huella', $huella)
                ->when($data['id'] ?? null, fn($q, $id) => $q->where('id', '!=', $id))->exists()) {
                throw ValidationException::withMessages(['condiciones' => 'Ya existe una regla con este concepto y estas condiciones.']);
            }
            $fila = ['service_id' => $service, 'nombre' => $data['nombre'], 'service_component_id' => $data['service_component_id'],
                'quantity' => $data['quantity'], 'combinador' => $data['combinador'], 'active' => $data['active'], 'huella' => $huella, 'updated_at' => now()];
            $id = $data['id'] ?? null;
            if ($id) DB::table('reglas_combinadas')->where('id', $id)->update($fila);
            else $id = DB::table('reglas_combinadas')->insertGetId([...$fila, 'created_at' => now()]);
            DB::table('condiciones_regla')->where('regla_combinada_id', $id)->delete();
            foreach ($data['condiciones'] as $condicion) DB::table('condiciones_regla')->insert([...$condicion, 'regla_combinada_id' => $id]);
        }, 3);
        return back()->with('notice', 'Regla combinada guardada.');
    }
}
