<script setup>
import {computed} from 'vue';

// Conserva los IDs de opciones de la pregunta aunque las dos alternativas se presenten como selector binario.
const props = defineProps({question: {type: Object, required: true}, required: Boolean, error: String});
const value = defineModel();
const choices = computed(() => [...(props.question.options ?? [])].sort((a, b) => Number(a.sort_order) - Number(b.sort_order)));
</script>

<template>
    <fieldset :aria-describedby="error ? `error-si-no-${question.id}` : undefined" class="selector-si-no">
        <legend>{{ question.question }}{{ required ? ' *' : ' (opcional)' }}</legend>
        <div class="selector-si-no-opciones">
            <label v-for="option in choices" :key="option.id"
                   :class="{seleccionada: String(value) === String(option.id)}">
                <input v-model="value" :name="`pregunta-${question.id}`" :required="required" :value="String(option.id)"
                       type="radio">
                <span>{{ option.label }}</span>
            </label>
        </div>
        <small v-if="error" :id="`error-si-no-${question.id}`" class="error" role="alert">{{ error }}</small>
    </fieldset>
</template>

<style scoped>
/* Las dos opciones usan radios nativos compactos; estas medidas prevalecen sobre los inputs globales del formulario. */
.selector-si-no {
    min-width: 0;
    margin: 0 0 20px;
    padding: 0;
    border: 0;
}

.selector-si-no legend {
    margin-bottom: 8px;
    color: #153b64;
    font-weight: 600;
}

.selector-si-no-opciones {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.selector-si-no-opciones label {
    display: flex;
    align-items: center;
    gap: 6px;
    min-height: 40px;
    padding: 6px 10px;
    border: 1px solid #c5d6df;
    border-radius: 8px;
    color: #153b64;
    cursor: pointer;
}

.selector-si-no-opciones label.seleccionada {
    border-color: #1f6f7f;
    background: #eaf7f6;
}

.selector-si-no-opciones label:focus-within {
    outline: 2px solid #1f6f7f;
    outline-offset: 2px;
}

.selector-si-no-opciones input[type="radio"] {
    width: 16px;
    min-width: 16px;
    height: 16px;
    min-height: 16px;
    margin: 0;
    padding: 0;
    flex: 0 0 16px;
    accent-color: #1f6f7f;
}

.error {
    display: block;
    margin-top: 5px;
    color: #9b3039;
}
</style>
