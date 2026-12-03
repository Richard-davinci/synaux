<script setup>
import './public-screen.css';
import {computed, ref, useId} from 'vue';
import {VAutocomplete} from 'vuetify/components';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import I from '../../Components/UI/AppIcon.vue';
import Empty from '../../Components/UI/EmptyState.vue';
import TarjetaServicio from '../../Components/Catalog/TarjetaServicio.vue';
import {money} from '../../support/formatters';

// El catálogo filtra los servicios publicados y conserva el segmento seleccionado en cada tarjeta.
const props = defineProps({data: Object});
const query = ref('');
const category = ref('Todos');
const categorySearch = ref('');
const categoryInputId = useId();
const displayCurrency = ref('ARS');
// El selector mantiene altura fija aunque crezca el catálogo; las categorías publicadas se ordenan por nombre.
const categories = computed(() => [{value: 'Todos', label: 'Todas las categorías'},
    ...[...new Set(props.data.services.map(service => service.category))].sort((a, b) => a.localeCompare(b, 'es'))
        .map(name => ({value: name, label: name})),
]);
// La búsqueda admite palabras en cualquier orden, con o sin tildes, y respeta el filtro activo.
const normalizeSearch = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es');
const filterCategory = (value, query) => normalizeSearch(query).trim().split(/\s+/).every(word => normalizeSearch(String(value)).includes(word));
const searchWords = computed(() => normalizeSearch(query.value).trim().split(/\s+/).filter(Boolean));
const services = computed(() => props.data.services.filter(service => {
    if (category.value !== 'Todos' && service.category !== category.value) return false;

    const searchableText = normalizeSearch([service.name, service.category, service.summary].join(' '));
    return searchWords.value.every(word => searchableText.includes(word));
}));
const hasCclReference = computed(() => Object.values(props.data.references ?? {}).some(reference => Number(reference.ccl_rate) > 0));
const cclRates = computed(() => [...new Set(Object.values(props.data.references ?? {})
    .map(reference => Number(reference.ccl_rate)).filter(rate => Number.isFinite(rate) && rate > 0))]);
const cclReferenceLabel = computed(() => cclRates.value.length === 1
    ? `CCL aplicado: ${money(cclRates.value[0], 'ARS')} por USD`
    : 'CCL aplicado según la tarifa de cada servicio');
// La ficha institucional usa un resumen comercial concreto; las demás tarjetas usan el resumen publicado.
const shortDescription = service => service.id === 'sitio-institucional'
    ? 'Sitio institucional en WordPress de hasta 7 secciones, adaptable a celulares y computadoras.'
    : service.summary;
// La selección por servicio se conserva al aplicar los filtros.
const catalogSegments = ref({});

const clear = () => {
    query.value = '';
    category.value = 'Todos';
    categorySearch.value = '';
};
</script>

<template>
    <!-- Los filtros se generan a partir de los servicios publicados y no alteran sus precios. -->
    <section class="page shell catalog-page public-typography" data-public-screen>
        <!-- La introducción orienta sin desplazar los servicios por debajo del primer pantallazo. -->
        <header class="catalog-intro">
            <T class="public-page-heading" description="Encontrá el servicio que necesitás, explorá su alcance y prepará tu solicitud de presupuesto." eyebrow="Catálogo de servicios"
               title="Dale forma a tu próximo proyecto."/>
        </header>
        <div class="catalog-tools">
            <div class="catalog-tools-row">
                <F v-model="query" density="compact" floating-label label="Buscar un servicio" leading-icon="search"
                   placeholder="Ej. tienda online o auditoría SEO" type="search" variant="outlined"/>
                <!-- La lista buscable evita filas de chips cuando hay muchas categorías. -->
                <div class="category-picker">
                    <VAutocomplete :id="categoryInputId" v-model:search="categorySearch" :custom-filter="filterCategory"
                                   :items="categories" :menu-props="{ maxHeight: 260 }" :model-value="category" aria-label="Categoría"
                                   clearable color="primary" density="compact" hide-details item-title="label"
                                   item-value="value" no-data-text="No encontramos esa categoría."
                                   label="Categoría" variant="outlined"
                                   @update:model-value="category = $event ?? 'Todos'">
                        <template #prepend-inner><I class="catalog-filter-icon" name="tag"/></template>
                    </VAutocomplete>
                </div>
                <button :aria-label="!query && category === 'Todos' ? 'No hay filtros para limpiar' : 'Limpiar filtros'"
                        :disabled="!query && category === 'Todos'" class="clear-catalog" type="button" @click="clear">
                    Limpiar
                </button>
            </div>
            <div v-if="hasCclReference" aria-label="Moneda de los precios" class="currency-picker"
                 role="group">
                <span>Mostrar precios en</span>
                <button v-for="currency in [{code: 'ARS', label: 'Pesos'}, {code: 'USD', label: 'Dólares'}]"
                        :key="currency.code" :aria-label="'Mostrar precios en ' + currency.label"
                        :aria-pressed="displayCurrency === currency.code"
                        type="button" @click="displayCurrency = currency.code">{{ currency.label }}
                </button>
                <span class="ccl-rate-reference">{{ cclReferenceLabel }}</span>
            </div>
        </div>
        <div v-if="services.length && data.referenceKey !== 'catalogo-vacio'" class="service-grid">
            <TarjetaServicio v-for="service in services" :key="service.id" v-model="catalogSegments[service.id]"
                             :display-currency="displayCurrency" :reference="data.references?.[service.id]"
                             :service="service" :short-description="shortDescription(service)" :show-includes="false"/>
        </div>
        <Empty v-else text="Probá otra búsqueda o volvé a ver todas las propuestas."
               title="No encontramos servicios con esos filtros."><B @click="clear">Limpiar</B>
        </Empty>
        <div class="notice"><I name="info"/>
            <p>Cada proyecto tiene su propio alcance. Los entregables, el precio y las condiciones se definen en una
                propuesta profesional.</p></div>
    </section>
</template>

<style scoped>
/* La búsqueda, las categorías y la limpieza comparten un panel con estados de foco visibles. */
/* El encabezado queda liviano: la profundidad visual se reserva para las tarjetas de servicio. */
.catalog-page {
    padding-top: 32px;
}

.catalog-intro {
    padding: 0;
    margin-bottom: 20px;
}

.catalog-intro :deep(.page-title) {
    display: block;
    margin-bottom: 0;
}

.catalog-intro :deep(.page-title > div) {
    width: 100%;
}

.catalog-page .catalog-tools {
    position: sticky;
    top: calc(var(--navbar-height, 72px) + 10px);
    z-index: 80;
    background: #fff;
    padding: 14px 18px;
    margin-bottom: 24px;
    border: 0;
    box-shadow: 0 3px 12px #153b6417, 0 12px 26px #153b640c;
}

.catalog-page .catalog-tools-row {
    grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
    align-items: end;
    gap: 1rem;
}

.catalog-page .catalog-tools :deep(.v-field--variant-outlined .v-field__outline) {
    --v-field-border-opacity: .72;
}

.catalog-page .catalog-tools :deep(.v-input--density-compact .v-field__input) {
    min-height: 36px;
    padding-block: 4px;
}

/* El selector cambia la moneda del importe principal usando el CCL guardado en la versión. */
.currency-picker {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 6px;
    margin-top: 12px;
    color: #446075;
    font-size: .8rem;
}

.currency-picker button {
    min-width: 74px;
    min-height: 32px;
    border: 1px solid #1f6f7f44;
    border-radius: 7px;
    background: white;
    color: #153b64;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}

.currency-picker button[aria-pressed='true'] {
    border-color: #1f6f7f;
    background: #1f6f7f;
    color: white;
}

/* El resumen breve evita repetir las prestaciones y limita la altura del texto en cada tarjeta. */
.catalog-page :deep(.service-description) {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 4;
    overflow: hidden;
    margin-bottom: 12px;
}

/* En el catálogo las tarjetas se separan del fondo con elevación, sin marcos decorativos. */
.catalog-page :deep(.service-card.card) {
    border: 0;
    box-shadow: 0 2px 6px #153b6410, 0 10px 24px #153b6412;
    transition: box-shadow .18s ease, transform .18s ease;
}

.catalog-page :deep(.service-card.card:focus-within) {
    border: 0;
    box-shadow: 0 4px 10px #153b6414, 0 14px 28px #153b6418;
}

.catalog-page :deep(.service-category),
.catalog-page :deep(.price-summary) {
    border: 0;
}

@media (hover: hover) {
    .catalog-page :deep(.service-card.card:hover) {
        border: 0;
        box-shadow: 0 4px 10px #153b6414, 0 14px 28px #153b6418;
        transform: translateY(-2px);
    }
}

.ccl-rate-reference {
    margin-left: 6px;
    padding: 5px 8px;
    border: 1px solid #1f6f7f26;
    border-radius: 6px;
    background: #fff;
    color: #446075;
    font-size: .75rem;
}

.catalog-page .price-summary small {
    color: #446075;
    font-size: .78rem;
}

/* El buscador y el autocompletado comparten altura y etiquetas alineadas. */
.category-picker {
    display: grid;
    gap: 5px;
    min-width: 0;
}

.category-picker :deep(.v-field) {
    border-radius: 8px;
    background: white;
}

.category-picker :deep(.v-field input) {
    min-height: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    padding: 0;
    padding-inline: inherit;
    outline: none;
}

.category-picker :deep(.v-field__input) {
    min-height: 36px;
}

.catalog-filter-icon {
    width: 18px;
    height: 18px;
    color: #526b80;
}

.catalog-page .clear-catalog {
    min-height: 40px;
    align-self: end;
    white-space: nowrap;
}

/* El filtro ocupa menos alto; el buscador y las categorías conservan sus etiquetas y foco visible. */
.catalog-page .catalog-tools :deep(.field) {
    gap: 5px;
    font-size: .8rem;
}

.catalog-page .catalog-tools :deep(input[type='search']) {
    min-height: 36px;
    padding: 5px 10px;
    font-size: .875rem;
}

@media (pointer: coarse) {
    .catalog-page .clear-catalog, .catalog-page .catalog-tools :deep(input[type='search']) {
        min-height: 44px;
    }

    .catalog-page .catalog-tools :deep(.v-field__input) {
        min-height: 44px;
    }
}

.clear-catalog {
    min-height: 32px;
    padding: .3rem .65rem;
    border: 1px solid #1f6f7f;
    border-radius: .5rem;
    background: #fff;
    color: #1f6f7f;
    font: inherit;
    font-size: .875rem;
    font-weight: 700;
    cursor: pointer;
}

/* La acción mantiene su lugar para evitar desplazamientos al aplicar o quitar filtros. */
.clear-catalog:hover:not(:disabled) {
    background: #f5f9fa;
}

.clear-catalog:disabled {
    opacity: .5;
    cursor: default;
}

.catalog-page button:focus-visible {
    outline: 2px solid #153b64;
    outline-offset: 3px;
}

@media (max-width: 1000px) {
    .catalog-page .catalog-tools-row {
        grid-template-columns: minmax(0, 1fr);
        gap: 10px;
    }

    .catalog-page .clear-catalog {
        justify-self: end;
    }
}

@media (max-width: 600px) {
    .catalog-page .catalog-tools {
        top: calc(var(--navbar-height, 64px) + 6px);
    }

    .catalog-page .catalog-tools {
        padding: 14px;
    }

    .currency-picker {
        gap: 8px;
    }

    .ccl-rate-reference {
        flex-basis: 100%;
        margin: 2px 0 0;
        padding: 0;
        border: 0;
        background: transparent;
    }
}
</style>
