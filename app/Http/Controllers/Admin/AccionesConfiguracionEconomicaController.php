<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Catalog\TipoCliente;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AccionesConfiguracionEconomicaController extends Controller
{
    // Excluye una pregunta solo del servicio abierto; la pregunta general y su historial permanecen intactos.
    public function pregunta(Request $request, int $service, int $question)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        $accion = $request->validate(['accion' => ['required', Rule::in(['desvincular', 'restaurar', 'activar', 'desactivar', 'eliminar'])]])['accion'];
        $pregunta = DB::table('estimator_questions')->where('id', $question)->firstOrFail();
        abort_unless($pregunta->service_id === null || (int)$pregunta->service_id === $service, 404);
        abort_if($pregunta->clave_sistema === TipoCliente::PREGUNTA, 422, 'La pregunta del tipo de cliente es obligatoria.');
        if (in_array($accion, ['desvincular', 'restaurar'], true)) {
            abort_unless(Schema::hasTable('preguntas_desvinculadas_servicio'), 503, 'Aplicá la migración de desvinculaciones.');
            if ($accion === 'desvincular') $this->protegerDependencias($question, $service);
            DB::transaction(function () use ($service, $question, $accion) {
                DB::table('services')->where('id', $service)->lockForUpdate()->firstOrFail();
                $vinculo = DB::table('preguntas_desvinculadas_servicio')->where('service_id', $service)->where('question_id', $question);
                if ($accion === 'restaurar') $vinculo->delete();
                else DB::table('preguntas_desvinculadas_servicio')->insertOrIgnore(['service_id' => $service, 'question_id' => $question]);
            }, 3);
            return back()->with('notice', $accion === 'restaurar' ? 'Pregunta vinculada nuevamente.' : 'Pregunta desvinculada de este servicio.');
        }
        if (in_array($accion, ['activar', 'desactivar'], true)) {
            if ($accion === 'desactivar') $this->protegerDependencias($question, null);
            DB::table('estimator_questions')->where('id', $question)->update(['active' => $accion === 'activar']);
            return back()->with('notice', $accion === 'activar'
                ? 'Pregunta activada nuevamente.'
                : 'Pregunta desactivada. Las respuestas históricas se conservaron.');
        }
        // La pregunta general puede eliminarse desde cualquier servicio si no conserva usos ni historial.
        abort_unless($pregunta->service_id === null || (int)$pregunta->service_id === $service, 404);
        $this->protegerDependencias($question, null);
        $opciones = DB::table('estimator_options')->where('question_id', $question)->pluck('id');
        foreach ([['estimate_answers', 'question_id'], ['project_request_answers', 'question_id'],
                     ['condiciones_regla', 'question_id'], ['service_segment_prices', 'estimator_option_id'],
                     ['estimation_rules', 'estimator_option_id'], ['option_components', 'estimator_option_id'],
                     ['option_services', 'estimator_option_id'], ['estimate_answers', 'option_id'],
                     ['project_request_answers', 'option_id'], ['condiciones_regla', 'option_id']] as [$tabla, $columna]) {
            if (!Schema::hasTable($tabla)) continue;
            $referencias = DB::table($tabla);
            if (in_array($columna, ['question_id'], true)) $referencias->where($columna, $question);
            else $referencias->whereIn($columna, $opciones);
            if ($referencias->exists()) throw ValidationException::withMessages(['accion' => 'No se puede eliminar: hay respuestas, precios o reglas vinculadas. Desactivá o desvinculá la pregunta.']);
        }
        if (DB::table('estimator_questions')->where('visibility_question_id', $question)->exists()) {
            throw ValidationException::withMessages(['accion' => 'Otra pregunta depende de esta condición. Quitá primero esa dependencia.']);
        }
        // Los recorridos recientes guardan respuestas JSON sin FK: también protegen preguntas de esas instantáneas.
        foreach ([['estimates', 'answers_snapshot'], ['project_requests', 'answers_snapshot'],
                     ['project_requests', 'requested_services']] as [$tabla, $columna]) {
            if (!Schema::hasColumn($tabla, $columna)) continue;
            foreach (DB::table($tabla)->whereNotNull($columna)->select('id', $columna)->lazyById() as $registro) {
                $respuestas = json_decode($registro->$columna, true);
                if (is_array($respuestas) && $this->contienePregunta($respuestas, $question)) {
                    throw ValidationException::withMessages(['accion' => 'La pregunta tiene respuestas históricas. Desactivala o desvinculala.']);
                }
            }
        }
        try {
            DB::transaction(function () use ($service, $question, $pregunta) {
                DB::table('estimator_questions')->where('id', $question)->lockForUpdate()->firstOrFail();
                if (Schema::hasTable('preguntas_desvinculadas_servicio')) {
                    DB::table('preguntas_desvinculadas_servicio')->where('question_id', $question)
                        ->when($pregunta->service_id !== null, fn($query) => $query->where('service_id', $service))->delete();
                }
                DB::table('estimator_options')->where('question_id', $question)->delete();
                DB::table('estimator_questions')->where('id', $question)->delete();
            }, 3);
        } catch (QueryException $error) {
            // La FK protege cualquier relación agregada entre la validación y el borrado.
            if (!$this->esClaveForanea($error)) throw $error;
            throw ValidationException::withMessages(['accion' => 'No se puede eliminar: apareció una relación asociada. Desactivá o desvinculá la pregunta.']);
        }
        return back()->with('notice', 'Pregunta eliminada definitivamente.');
    }

    // Las reglas se desactivan sin perder identidad; el borrado se reserva a servicios sin historial.

    private function protegerDependencias(int $question, ?int $service): void
    {
        $hijas = DB::table('estimator_questions')->where('visibility_question_id', $question)->where('active', true)
            ->when($service, fn($q) => $q->where(fn($hija) => $hija->where('service_id', $service)->orWhereNull('service_id')))->exists();
        $combinadas = Schema::hasTable('condiciones_regla') && DB::table('condiciones_regla as c')
                ->join('reglas_combinadas as r', 'r.id', '=', 'c.regla_combinada_id')->where('c.question_id', $question)
                ->where('r.active', true)->when($service, fn($q) => $q->where('r.service_id', $service))->exists();
        if ($hijas || $combinadas) throw ValidationException::withMessages(['accion' => 'Esta pregunta controla otras preguntas o reglas combinadas activas. Quitá esas dependencias primero.']);
    }

    private function contienePregunta(array $datos, int $question): bool
    {
        if ((int)($datos['id'] ?? $datos['question_id'] ?? 0) === $question
            && (array_key_exists('question', $datos) || array_key_exists('value', $datos))) return true;
        foreach ($datos as $valor) if (is_array($valor) && $this->contienePregunta($valor, $question)) return true;
        return false;
    }

    private function esClaveForanea(QueryException $error): bool
    {
        return (int)($error->errorInfo[1] ?? 0) === 1451
            || str_contains($error->errorInfo[2] ?? '', 'FOREIGN KEY constraint failed');
    }

    public function regla(Request $request, int $service, string $tipo, int $id)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        abort_unless(in_array($tipo, ['simple', 'combinada'], true), 404);
        $accion = $request->validate(['accion' => ['required', Rule::in(['desactivar', 'eliminar'])]])['accion'];
        $tabla = $tipo === 'simple' ? 'estimation_rules' : 'reglas_combinadas';
        abort_unless(Schema::hasTable($tabla), 503);
        try {
            DB::transaction(function () use ($tabla, $tipo, $service, $id, $accion) {
                $regla = DB::table($tabla)->where('id', $id)->lockForUpdate()->firstOrFail();
                $concepto = DB::table('service_components')->where('id', $regla->service_component_id)->firstOrFail();
                abort_unless((int)$concepto->service_id === $service && ($tipo !== 'combinada' || (int)$regla->service_id === $service), 404);
                if ($accion === 'desactivar') {
                    DB::table($tabla)->where('id', $id)->update(['active' => false]);
                    return;
                }
                if (DB::table('estimates')->where('service_id', $service)->exists()
                    || DB::table('project_requests')->where('service_id', $service)->exists()) {
                    throw ValidationException::withMessages(['accion' => 'El servicio tiene estimaciones o solicitudes históricas. Desactivá la regla para conservarlas.']);
                }
                if ($tipo === 'combinada') DB::table('condiciones_regla')->where('regla_combinada_id', $id)->delete();
                DB::table($tabla)->where('id', $id)->delete();
            }, 3);
        } catch (QueryException $error) {
            if (!$this->esClaveForanea($error)) throw $error;
            throw ValidationException::withMessages(['accion' => 'No se puede eliminar la regla: tiene relaciones asociadas. Desactivala para conservar el historial.']);
        }
        return back()->with('notice', $accion === 'desactivar' ? 'Regla desactivada.' : 'Regla eliminada definitivamente.');
    }

    // Los adicionales locales se pueden activar o desactivar sin borrar sus dependencias ni el historial.
    public function componente(Request $request, int $service, int $component)
    {
        abort_unless($request->user()->puedeAdministrarSynaux(), 403);
        $accion = $request->validate(['accion' => ['required', Rule::in(['activar', 'desactivar'])]])['accion'];

        DB::transaction(function () use ($service, $component, $accion) {
            DB::table('services')->where('id', $service)->lockForUpdate()->firstOrFail();
            $concepto = DB::table('service_components')->where('id', $component)
                ->where('service_id', $service)->lockForUpdate()->firstOrFail();
            abort_if($concepto->shared_component_id, 422, 'Los adicionales compartidos se administran desde el catálogo central.');
            DB::table('service_components')->where('id', $concepto->id)->update(['active' => $accion === 'activar']);
        }, 3);

        return back()->with('notice', $accion === 'activar' ? 'Adicional activado nuevamente.' : 'Adicional desactivado.');
    }
}
