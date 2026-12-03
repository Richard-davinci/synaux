<script setup>
import {computed, ref, watch} from 'vue';
import {useForm} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import SidePanel from '../UI/SidePanel.vue';
import {useSubmit} from '../../support/useSubmit';

const props = defineProps({catalog: {type: Object, required: true}});
const submit = useSubmit();

// El panel guarda la selección por orden y solo ofrece servicios activos de categorías activas.
const featuredOpen = ref(false);
const featuredCategory = ref('');
const featuredForm = useForm({service_ids: []});
const featuredLimit = computed(() => props.catalog.featuredServiceLimit ?? 3);
const activeCategories = computed(() => new Map(props.catalog.categories.filter(row => row.active).map(row => [Number(row.id), row.name])));
const featuredOptions = computed(() => props.catalog.services
    .filter(row => row.active && activeCategories.value.has(Number(row.service_category_id)))
    .sort((a, b) => a.name.localeCompare(b.name, 'es')));
const featuredIds = computed(() => (props.catalog.featuredServiceIds ?? []).map(Number));
const featuredNames = computed(() => [...new Set(featuredIds.value)]
    .map(id => props.catalog.services.find(row => Number(row.id) === id)?.name).filter(Boolean));
const featuredSummary = computed(() => featuredNames.value.length === 0
    ? 'No hay servicios destacados'
    : `${featuredNames.value.length} ${featuredNames.value.length === 1 ? 'servicio destacado' : 'servicios destacados'}`);
const featuredError = computed(() => featuredForm.errors.service_ids ?? Object.values(featuredForm.errors)[0]);

// El filtro acota la lista sin perder selecciones de otras categorías.
const featuredCategories = computed(() => {
    const ids = new Set(featuredOptions.value.map(row => Number(row.service_category_id)));
    return [...activeCategories.value].filter(([id]) => ids.has(id)).map(([value, label]) => ({value, label}));
});
const visibleFeaturedOptions = computed(() => featuredOptions.value.filter(service =>
    !featuredCategory.value || Number(service.service_category_id) === Number(featuredCategory.value)));

watch(featuredOpen, open => {
    if (!open) return;
    featuredForm.defaults({service_ids: [...featuredIds.value]});
    featuredForm.reset();
    featuredForm.clearErrors();
    featuredCategory.value = '';
});

function saveFeatured() {
    submit(featuredForm, '/admin/guardar/servicios-destacados', {
        onSuccess: () => {
            featuredOpen.value = false;
        },
    });
}
</script>

<template>
    <section aria-labelledby="featured-overview-title" class="featured-overview">
        <div class="featured-summary">
            <h2 id="featured-overview-title">Destacados en el inicio</h2>
            <p aria-live="polite">{{ featuredSummary }}</p>
        </div>
        <!-- El contador y los límites se aplican al conjunto, incluso si cambia el filtro de la tabla. -->
        <SidePanel v-model="featuredOpen" :persistent="featuredForm.processing" max-width="520"
                   title="Servicios destacados">
            <template #activator="{ props: activatorProps }">
                <B compact v-bind="activatorProps" variant="secondary">Administrar destacados</B>
            </template>
            <form class="featured-form" @submit.prevent="saveFeatured">
                <p>Elegí hasta {{ featuredLimit }} servicios activos. Se muestran en el Inicio en el orden de
                    selección.</p>
                <p aria-live="polite" class="featured-count">{{ featuredForm.service_ids.length }} de {{
                        featuredLimit
                    }} seleccionados</p>
                <F v-if="featuredCategories.length" v-model="featuredCategory" :disabled="featuredForm.processing" :options="[{ value: '', label: 'Todas las categorías' }, ...featuredCategories]"
                   label="Categoría"
                   type="select"/>
                <fieldset v-if="visibleFeaturedOptions.length" class="featured-options">
                    <legend>Servicios disponibles</legend>
                    <label v-for="service in visibleFeaturedOptions" :key="service.id">
                        <input v-model="featuredForm.service_ids" :disabled="featuredForm.processing || (featuredForm.service_ids.length >= featuredLimit && !featuredForm.service_ids.includes(Number(service.id)))" :value="Number(service.id)"
                               type="checkbox">
                        <span>{{ service.name }}<small>{{
                                activeCategories.get(Number(service.service_category_id))
                            }}</small></span>
                        <span v-if="featuredForm.service_ids.includes(Number(service.id))" class="featured-position">
                            {{ featuredForm.service_ids.indexOf(Number(service.id)) + 1 }}
                        </span>
                    </label>
                </fieldset>
                <p v-else>No hay servicios activos disponibles.</p>
                <p v-if="featuredError" role="alert">{{ featuredError }}</p>
                <div class="form-actions">
                    <B :disabled="featuredForm.processing" variant="secondary"
                       @click="featuredOpen = false">Cancelar</B>
                    <B :disabled="featuredForm.processing || !featuredForm.isDirty" type="submit">
                        {{ featuredForm.processing ? 'Guardando…' : 'Guardar destacados' }}
                    </B>
                </div>
            </form>
        </SidePanel>
    </section>
</template>

<style scoped>
/* La selección se destaca dentro de Administración y mantiene controles nativos accesibles. */
.featured-overview {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px 24px;
    margin-bottom: 16px;
    padding: 12px 16px;
    border-radius: 10px;
    background: #fff;
    box-shadow: var(--card-shadow);
}

.featured-summary {
    display: grid;
    gap: 2px;
}

.featured-summary h2, .featured-summary p {
    margin: 0;
    overflow-wrap: anywhere;
}

.featured-summary h2 {
    color: #153b64;
    font-size: 1rem;
    font-weight: 700;
}

.featured-summary p {
    color: #446075;
    font-size: .875rem;
}

.featured-overview :deep(.btn) {
    flex: 0 0 auto;
}

.featured-form {
    padding: 24px;
}

.featured-count {
    margin-bottom: 12px;
    font-weight: 700;
}

.featured-options {
    padding: 0;
    border: 0;
    min-width: 0;
}

.featured-options legend {
    margin-bottom: 8px;
    font-weight: 700;
}

.featured-options label {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 48px;
    padding: 8px 0;
}

.featured-options label small {
    display: block;
    color: #446075;
}

/* El control conserva su tamaño y toda la etiqueta sigue siendo pulsable. */
.featured-options label {
    cursor: pointer;
}

.featured-options input[type='checkbox'] {
    flex: 0 0 18px;
    width: 18px;
    height: 18px;
    min-height: 0;
    margin: 0;
    padding: 0;
}

.featured-position {
    margin-inline-start: auto;
    color: #1f6f7f;
    font-weight: 700;
}

@media (max-width: 600px) {
    .featured-overview {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
