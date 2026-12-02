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
// Al ocultarse una pregunta, se borra su respuesta para evitar validaciones y cargos residuales.
watch(visibles, lista => {
    const ids = new Set(lista.map(pregunta => String(pregunta.id)));
    for (const id of Object.keys(answers.value)) if (!ids.has(String(id))) delete answers.value[id];
}, {immediate: true});
</script>

<template>
    <div class="request-questions-grid">
        <div v-for="question in preguntasParaMostrar" :key="question.id" class="request-question-item"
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
</template>

<style scoped>
.request-questions-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 16px 20px;
}

.request-question-item {
    grid-column: span 6;
    min-width: 0;
}

.request-question-item--wide {
    grid-column: 1 / -1;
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
