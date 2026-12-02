<script setup>
import {computed, ref, useId, watch} from 'vue';
import {VAutocomplete, VListItem} from 'vuetify/components';
import F from '../UI/FormField.vue';

// Clasifica el catálogo y comunica solo un identificador; los precios siempre se resuelven en Laravel.
const props = defineProps({
    modelValue: [Number, String],
    services: {type: Array, required: true},
    label: {type: String, default: 'Servicio principal'},
    valueKey: {type: String, default: 'database_id'},
    // Permite personalizar la opción inicial de categoría en los servicios adicionales.
    categoryPlaceholder: String,
    error: String,
    disabled: Boolean,
});
const emit = defineEmits(['update:modelValue']);
// Usa el identificador de categoría cuando está disponible y conserva los datos de ejemplos antiguos.
const categoryKey = item => item.service_category_id ?? item.category;
const selected = computed(() => props.services.find(item => item[props.valueKey] == props.modelValue));
const serviceDescription = computed(() => String(selected.value?.summary || selected.value?.description || '').trim());
const categories = computed(() => [...new Map(props.services.map(item => [
    categoryKey(item), {value: categoryKey(item), label: item.category},
])).values()]);
const category = ref(selected.value ? categoryKey(selected.value) : '');
const search = ref('');
const selectionInvalid = ref(false);
const serviceControl = ref(null);
const serviceInputId = useId();
const available = computed(() => props.services.filter(item => categoryKey(item) === category.value)
    .sort((a, b) => a.name.localeCompare(b.name, 'es')));
const selectionError = computed(() => props.error || (selectionInvalid.value ? 'Elegí un servicio.' : ''));
const normalize = value => String(value ?? '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es');
const filter = (value, query) => normalize(query).trim().split(/\s+/).every(word => normalize(value).includes(word));
watch(selected, item => {
    selectionInvalid.value = false;
    if (item) category.value = categoryKey(item);
});

function changeCategory(value) {
    category.value = value;
    search.value = '';
    selectionInvalid.value = false;
    if (selected.value && categoryKey(selected.value) !== value) emit('update:modelValue', null);
}

// El navegador valida que haya un servicio seleccionado, incluso si se escribió una búsqueda.
function invalidSelection() {
    selectionInvalid.value = true;
    serviceControl.value?.focus();
}
</script>
<template>
    <div class="service-picker">
        <!-- Categoría y servicio comparten una fila; en móvil se apilan para conservar espacio de escritura. -->
        <F :disabled="disabled" :model-value="category" :options="categories" :placeholder="categoryPlaceholder"
           label="Categoría"
           required type="select"
           @update:model-value="changeCategory"/>
        <div class="service-picker-main"><label :for="serviceInputId">{{ label }} <span
            aria-hidden="true">*</span></label>
            <!-- La búsqueda consulta el catálogo y evita que el navegador sugiera búsquedas guardadas. -->
            <VAutocomplete :id="serviceInputId" ref="serviceControl" v-model:search="search"
                           :aria-label="label" :custom-filter="filter" :disabled="disabled || !available.length" :error-messages="selectionError"
                           :item-value="valueKey" :items="available" :menu-props="{maxHeight:280}" :model-value="modelValue"
                           aria-required="true"
                           autocomplete="suppress" clearable color="primary" density="compact"
                           hide-details="auto" item-title="name"
                           name="buscar-servicio-catalogo"
                           no-data-text="No encontramos servicios con esa búsqueda." placeholder="Buscá o elegí un servicio"
                           variant="outlined"
                           @update:model-value="emit('update:modelValue', $event)">
                <template #item="{props: itemProps, item}">
                    <VListItem :subtitle="item.raw.mode" v-bind="itemProps"/>
                </template>
            </VAutocomplete>
            <input :disabled="disabled || !available.length" :value="selected ? 'selected' : ''" aria-hidden="true" class="service-validity" required
                   tabindex="-1" type="text"
                   @invalid.prevent="invalidSelection">
        </div>
        <div v-if="serviceDescription" class="service-picker-summary">
            <strong>Descripción del servicio</strong>
            <p>{{ serviceDescription }}</p>
        </div>
    </div>
</template>
<style scoped>
/* La lista tiene altura limitada para que el formulario no crezca con el catálogo. */
.service-picker {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 16px;
    align-items: start;
    margin: 16px 0;
}

.service-picker :deep(.field) {
    margin-bottom: 0;
}

.service-picker-main {
    min-width: 0;
    display: grid;
    gap: 8px;
}

/* El campo de validación no altera el diseño ni recibe foco. */
.service-picker-main .service-validity {
    position: absolute;
    width: 1px;
    height: 1px;
    min-height: 0;
    padding: 0;
    border: 0;
    opacity: 0;
    pointer-events: none;
}

.service-picker-main > label {
    color: #153b64;
    font-size: .9rem;
    font-weight: 600;
}

.service-picker-summary {
    grid-column: 1 / -1;
    font-size: .85rem;
    line-height: 1.5;
    color: #35536b;
    overflow-wrap: anywhere;
}

.service-picker-summary strong {
    display: block;
    margin-bottom: 2px;
    color: #153b64;
    font-size: .82rem;
}

.service-picker-summary p {
    margin: 0;
}

@media (max-width: 600px) {
    .service-picker {
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
    }
}

.service-picker :deep(.v-field) {
    border-radius: 10px;
    background: white;
}

/* Vuetify posiciona la búsqueda sobre el valor elegido: debe heredar el margen interno para no tocar el borde. */
.service-picker :deep(.v-field input) {
    min-height: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    padding: 0;
    padding-inline: inherit;
    outline: none;
}

.service-picker :deep(.v-messages) {
    font-size: .875rem;
    line-height: 1.45;
    color: #446075;
    opacity: 1;
}
</style>
