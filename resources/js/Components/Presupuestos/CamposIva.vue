<script setup>
import F from '../UI/FormField.vue';

defineProps({quote: {type: Object, required: true}});
const includeVat = defineModel({type: Boolean});
</script>

<template>
    <section aria-label="IVA del presupuesto" class="vat-settings">
        <!-- Las dos opciones compactas aplican la misma tasa a todo el documento y exponen el estado al lector de pantalla. -->
        <div aria-label="Incluir IVA en el presupuesto" class="vat-choice" role="group">
            <button :aria-pressed="includeVat" :disabled="quote.processing" :class="{ 'is-selected': includeVat }"
                    type="button" @click="includeVat = true">Con IVA</button>
            <button :aria-pressed="!includeVat" :disabled="quote.processing" :class="{ 'is-selected': !includeVat }"
                    type="button" @click="includeVat = false">Sin IVA</button>
        </div>
        <F v-if="includeVat" v-model="quote.tax_rate" :error="quote.errors.tax_rate" label="IVA (%)" max="100" min="0.01" required
           step="0.01" type="number"/>
        <p v-else-if="quote.errors.tax_rate" class="error" role="alert">{{ quote.errors.tax_rate }}</p>
        <p class="editor-hint">{{
                includeVat ? 'Se aplica al subtotal de todos los conceptos.' : 'El total se muestra sin IVA agregado.'
            }}</p>
    </section>
</template>

<style scoped>
.vat-settings {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 140px;
    align-items: start;
    gap: 8px 16px;
    margin: 20px 0;
    padding: 16px;
    background: #f5f9fa;
    border: 1px solid #1f6f7f22;
    border-radius: 10px;
}

.vat-settings :deep(.field) {
    grid-column: 2;
    grid-row: 1;
    width: 140px;
    max-width: 100%;
    margin: 0;
}

.vat-choice {
    display: inline-flex;
    align-items: center;
    justify-self: start;
    gap: 4px;
    padding: 3px;
    border: 1px solid #1f6f7f26;
    border-radius: 999px;
    background: #fff;
}

.vat-choice button {
    min-height: 32px;
    padding: 5px 12px;
    border: 1px solid transparent;
    border-radius: 999px;
    color: #446075;
    background: transparent;
    font: 700 .82rem/1.2 'Nunito', sans-serif;
    white-space: nowrap;
    cursor: pointer;
}

.vat-choice button.is-selected {
    border-color: #2db3a3;
    color: #153b64;
    background: #2db3a326;
}

.vat-choice button:disabled {
    cursor: default;
    opacity: .65;
}

.vat-choice button:focus-visible {
    outline: 2px solid #153b64;
    outline-offset: 2px;
}

.vat-settings p {
    grid-column: 1 / -1;
    margin-bottom: 0;
}

.editor-hint {
    font-size: .9rem;
    color: #446075;
}

@media (max-width: 420px) {
    .vat-settings {
        grid-template-columns: minmax(0, 1fr) 112px;
        gap: 8px;
        padding: 12px;
    }

    .vat-settings :deep(.field) {
        width: 112px;
    }
}
</style>
