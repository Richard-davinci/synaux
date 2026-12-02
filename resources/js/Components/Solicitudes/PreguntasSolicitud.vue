<script setup>
import F from '../UI/FormField.vue';
import TarjetasTipoCliente from '../Catalog/TarjetasTipoCliente.vue';
import SelectorSiNo from '../UI/SelectorSiNo.vue';
import {computed, watch} from 'vue';
import {preguntasVisibles as resolverVisibilidad} from '../../support/preguntasVisibles';
import {esSelectorTipoCliente} from '../../support/visualizacionPregunta';

// Las preguntas usan las mismas entradas para el servicio principal y cada adicional.
const props = defineProps({
    questions: Array, errors: Object, prefix: String, referenciaPrecios: Object,
    mostrarIva: Boolean, aplicarIva: Boolean, tipoClienteExterno: Boolean,
});
const answers = defineModel({type: Object, required: true});
// Todas las preguntas de cliente principal y adicionales comparten esta preferencia de visualización.
const monedaVista = defineModel('monedaVista', {type: String, default: ''});
const incluyeIva = defineModel('incluyeIva', {type: Boolean, default: true});
const tasaIva = defineModel('tasaIva', {type: [String, Number], default: 21});
const visibles = computed(() => resolverVisibilidad(props.questions ?? [], answers.value));
// El formulario puede mostrar el tipo de cliente aparte, pero su respuesta sigue guiando las condiciones.
const preguntasParaMostrar = computed(() => props.tipoClienteExterno
    ? visibles.value.filter(pregunta => !esSelectorTipoCliente(pregunta))
    : visibles.value);
// Reúne preguntas con la misma sección y deja juntas, sin título adicional, las que aún no tienen categoría.
const seccionesPreguntas = computed(() => {
    const preguntas = preguntasParaMostrar.value;
    const hayCategorias = preguntas.some(pregunta => String(pregunta.category ?? '').trim());
    const secciones = new Map();
    for (const pregunta of preguntas) {
        const categoria = String(pregunta.category ?? '').trim();
        const clave = categoria || '';
        if (!secciones.has(clave)) {
            secciones.set(clave, {
                clave: clave || 'sin-seccion',
                titulo: categoria || (hayCategorias ? 'Otras preguntas' : ''),
                preguntas: [],
            });
        }
        secciones.get(clave).preguntas.push(pregunta);
    }
    return [...secciones.values()];
});
// Al ocultarse una pregunta, se borra su respuesta para evitar validaciones y cargos residuales.
watch(visibles, lista => {
    const ids = new Set(lista.map(pregunta => String(pregunta.id)));
    for (const id of Object.keys(answers.value)) if (!ids.has(String(id))) delete answers.value[id];
}, {immediate: true});
</script>

<template>
    <div class="request-question-sections">
        <section v-for="seccion in seccionesPreguntas" :key="seccion.clave" class="request-question-section">
            <h3 v-if="seccion.titulo" class="request-question-section-title">{{ seccion.titulo }}</h3>
            <div class="request-questions-grid">
                <div v-for="question in seccion.preguntas" :key="question.id" class="request-question-item"
                     :class="{'request-question-item--wide': question.input_type === 'text' || esSelectorTipoCliente(question)}">
                    <SelectorSiNo v-if="question.is_yes_no" v-model="answers[question.id]" :error="errors[prefix + question.id]"
                                  :question="question" :required="Boolean(question.required ?? true)"/>
                    <template v-else>
                        <fieldset v-if="question.input_type === 'multiple_choice'" class="request-question">
                            <legend>{{ question.question }}{{ Boolean(question.required ?? true) ? ' *' : ' (opcional)' }}</legend>
                            <label v-for="option in question.options" :key="option.id" class="select-row">
                                <input v-model="answers[question.id]" :value="String(option.id)" type="checkbox">{{ option.label }}
                            </label>
                            <small v-if="errors[prefix + question.id]" class="error" role="alert">{{
                                    errors[prefix + question.id]
                                }}</small>
                        </fieldset>
                        <!-- Solo el tipo del servicio principal recibe la referencia publicada; los adicionales heredan su selección. -->
                        <TarjetasTipoCliente v-else-if="esSelectorTipoCliente(question)"
                                             v-model="answers[question.id]" :error="errors[prefix + question.id]" :pregunta="question"
                                             v-model:moneda="monedaVista" v-model:incluye-iva="incluyeIva"
                                             v-model:tasa-iva="tasaIva" :mostrar-iva="mostrarIva" :aplicar-iva="aplicarIva"
                                             :referencia="referenciaPrecios"/>
                        <F v-else v-model="answers[question.id]" :error="errors[prefix + question.id]"
                           :label="question.question"
                           :max="question.input_type === 'number' ? 10000 : undefined"
                           :min="question.input_type === 'number' ? (question.quantity_component_id ? 0 : 1) : undefined"
                           :options="question.options"
                           :placeholder="question.quantity_component_id ? '0' : undefined"
                           :required="Boolean(question.required ?? true)" :type="question.input_type === 'single_choice' ? 'select' : question.input_type === 'number' ? 'number' : 'textarea'" maxlength="5000"/>
                    </template>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
.request-question-sections {
    display: grid;
    gap: 20px;
}

.request-question-section + .request-question-section {
    padding-top: 18px;
    border-top: 1px solid #1f6f7f26;
}

.request-question-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 16px;
    color: #153b64;
    font-size: 1.125rem;
    line-height: 1.3;
}

.request-question-section-title::before {
    width: 4px;
    height: 20px;
    flex: 0 0 4px;
    border-radius: 999px;
    background: #2db3a3;
    content: '';
}

.request-questions-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 18px 24px;
}

.request-question-item {
    grid-column: span 6;
    min-width: 0;
}

.request-question-item--wide {
    grid-column: 1 / -1;
}

/* Reservar dos líneas en todos los rótulos mantiene alineadas las preguntas aunque sus textos midan distinto. */
.request-question-item :deep(.synaux-field > label),
.request-question-item :deep(.selector-si-no legend),
.request-question-item .request-question legend {
    min-height: 2.6em;
    margin-bottom: 8px;
    color: #153b64;
    font-size: .9rem;
    font-weight: 600;
    line-height: 1.3;
}

.request-question {
    width: 100%;
    min-width: 0;
    padding: 16px;
    border: 1px solid #1f6f7f33;
    border-radius: 10px;
    margin: 0;
}

@media (max-width: 767px) {
    .request-questions-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 14px;
    }

    .request-question-item, .request-question-item--wide {
        grid-column: 1;
    }
}
</style>
