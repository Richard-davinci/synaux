<?php

namespace App\Services\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Evalúa predicados por identidad; las unidades y el dinero solo se resuelven en ServiceCatalog.
final class ReglasCombinadas
{
    public function __construct(private VisibilidadPreguntas $visibilidad)
    {
    }

    public function activadas(int $servicio, array $preguntas, array $respuestas): array
    {
        if (!Schema::hasTable('reglas_combinadas')) return [];
        $porId = collect($preguntas)->keyBy('id');
        $activadas = [];
        foreach (DB::table('reglas_combinadas')->where('service_id', $servicio)->where('active', 1)->orderBy('id')->get() as $regla) {
            $condiciones = [];
            foreach (DB::table('condiciones_regla')->where('regla_combinada_id', $regla->id)->orderBy('id')->get() as $condicion) {
                $pregunta = $porId->get($condicion->question_id);
                $opcion = $pregunta ? collect($pregunta['options'])->firstWhere('id', $condicion->option_id) : null;
                $valida = $pregunta && $opcion && ($pregunta['service_id'] === null || (int)$pregunta['service_id'] === $servicio);
                $cumplida = $valida && $this->visibilidad->coincide($pregunta, [
                        'visibility_option_id' => $condicion->option_id, 'visibility_operator' => $condicion->operador,
                    ], $respuestas);
                $condiciones[] = ['question_id' => $condicion->question_id, 'option_id' => $condicion->option_id,
                    'operador' => $condicion->operador, 'pregunta' => $pregunta['question'] ?? null,
                    'respuesta' => $opcion->label ?? null, 'cumplida' => (bool)$cumplida];
            }
            // Nunca se considera verdadero un grupo vacío o incompleto, incluso si se manipuló fuera del formulario.
            $cumplidas = count(array_filter($condiciones, fn($c) => $c['cumplida']));
            if (count($condiciones) < 2 || !($regla->combinador === 'and' ? $cumplidas === count($condiciones)
                    : ($regla->combinador === 'or' && $cumplidas > 0))) continue;
            $activadas[] = ['id' => $regla->id, 'nombre' => $regla->nombre, 'component_id' => $regla->service_component_id,
                'combinador' => $regla->combinador, 'quantity' => (float)$regla->quantity, 'condiciones' => $condiciones];
        }
        return $activadas;
    }
}
