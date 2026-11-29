<script setup>
import {computed, ref, useId, watch} from 'vue';
import {VNavigationDrawer, VTab, VTabs} from 'vuetify/components';
import {useDisplay} from 'vuetify';
import MigasNavegacion from '../../Components/Navigation/MigasNavegacion.vue';
import {useForm, usePage} from '@inertiajs/vue3';
import ServiceConfiguration from '../../Components/Admin/ServiceConfiguration.vue';
import SimuladorEstimacion from '../../Components/Admin/SimuladorEstimacion.vue';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import {useSubmit} from '../../support/useSubmit';
import {slugify} from './catalogSlug';

const props = defineProps({data: {type: Object, required: true}});
const page = usePage();
const submit = useSubmit();
const catalog = computed(() => props.data.administration);
const tabs = [
    ['informacion', 'Información y alcance'],
    ['precios', 'Precios y adicionales'],
    ['preguntas', 'Preguntas'],
    ['estimacion', 'Estimación'],
];
const configurationTab = ref('informacion');
const simuladorAbierto = ref(false);
const {xs} = useDisplay();
// El panel se conserva montado al cerrarlo para mantener las respuestas hasta abandonar el servicio.
const preguntasSimulador = computed(() => {
    const excluidas = new Set((catalog.value.questionExclusions ?? [])
        .filter(v => Number(v.service_id) === serviceId.value).map(v => Number(v.question_id)));
    return catalog.value.questions.filter(q => (q.service_id == null || Number(q.service_id) === serviceId.value)
        && !excluidas.has(Number(q.id)));
});
// Los identificadores relacionan cada pestaña con su región de contenido.
const editorId = useId();
const idFormularioServicio = editorId + '-formulario-servicio';
const idPestana = seccion => editorId + '-pestana-' + seccion;
const idContenido = seccion => editorId + '-contenido-' + seccion;
const serviceId = computed(() => Number(props.data.preview
    ? props.data.catalogServiceId
    : page.url.split('?')[0].match(/\/servicios\/(\d+)\/editar$/)?.[1]));
const selected = computed(() => catalog.value.services.find(service => service.id === serviceId.value));
const migas = computed(() => [
    ['Servicios', '/admin/servicios'],
    [selected.value ? 'Editar servicio' : 'Nuevo servicio'],
]);
const categoryOptions = computed(() => catalog.value.categories.map(category => ({
    value: category.id,
    label: category.name + (category.active ? '' : ' (inactiva)'),
})));
// Las opciones describen lo que verá el cliente y usan los valores que espera el servidor.
const modalidades = [
    {value: 'manual', label: 'Solicitar presupuesto a medida'},
    {value: 'automatic', label: 'Mostrar precio orientativo'},
];

// La ficha reúne la información, el alcance y la publicación en un único guardado.
const slugEdited = ref(false);
const service = useForm({
    id: null, name: '', slug: '', service_category_id: '', summary: '', description: '',
    deliverables: '', excluded_items: '', conditions: '', estimation_mode: 'manual', active: false,
});
watch(() => service.name, name => {
    if (!slugEdited.value) service.slug = slugify(name);
});
watch(() => page.url, () => {
    const row = selected.value;
    const tab = new URLSearchParams(page.url.split('?')[1] ?? '').get('config');
    configurationTab.value = tabs.some(([id]) => id === tab) ? tab : 'informacion';
    slugEdited.value = Boolean(row);
    service.defaults({
        id: row?.id ?? null,
        name: row?.name ?? '',
        slug: row?.slug ?? '',
        service_category_id: row?.service_category_id ?? '',
        summary: row?.summary ?? '',
        description: row?.description ?? '',
        deliverables: Array.isArray(row?.deliverables) ? row.deliverables.join('\n') : '',
        excluded_items: Array.isArray(row?.excluded_items) ? row.excluded_items.join('\n') : '',
        conditions: row?.conditions ?? '',
        estimation_mode: row?.estimation_mode ?? 'manual',
        active: Boolean(row?.active),
    });
    service.resetAndClearErrors();
}, {immediate: true});

function guardar() {
    service.transform(values => ({...values, configure_after_save: values.id == null}));
    submit(service, '/admin/guardar/servicios');
}
</script>

<template>
    <section class="page shell catalog-admin workspace-view catalog-editor">
        <MigasNavegacion class="editor-migas" :niveles="migas" dentro-de-contenedor/>
        <T :title="selected ? selected.name : 'Nuevo servicio'"
           :description="selected ? 'Editá la ficha pública, las preguntas y los precios de este servicio.' : 'Definí el alcance del servicio y cómo se va a cotizar.'"/>
        <!-- La publicación permanece visible antes de las pestañas y conserva el guardado del formulario de la ficha. -->
        <v-card tag="section" class="card catalog-section catalog-publicacion" aria-label="Visibilidad en el catálogo">
            <label class="select-row"><input v-model="service.active" type="checkbox" :form="idFormularioServicio"
                :disabled="service.estimation_mode === 'automatic' && !selected">Mostrar en el catálogo</label>
            <p v-if="service.errors.active" role="alert">{{ service.errors.active }}</p>
            <p>Los cambios se aplican al guardar el servicio.</p>
            <p v-if="service.estimation_mode === 'automatic'">Completá los precios orientativos antes de publicar. Guardá primero la ficha, cargá los importes y después activá la publicación.</p>
        </v-card>
        <div v-if="selected" class="acciones-simulador">
            <B variant="secondary" @click="simuladorAbierto = true">Simular estimación</B>
        </div>
        <!-- Vuetify gestiona el teclado y el desplazamiento de la barra en pantallas angostas. -->
        <VTabs v-if="selected" v-model="configurationTab" class="service-tabs" color="primary"
               slider-color="#1f6f7f" show-arrows aria-label="Configuración del servicio">
            <VTab v-for="[key, label] in tabs" :id="idPestana(key)" :key="key" :value="key"
                  :aria-controls="idContenido(key)">{{ label }}
            </VTab>
        </VTabs>
        <template v-if="selected">
            <div v-for="[key] in tabs.slice(1)" v-show="configurationTab === key" :id="idContenido(key)"
                 :key="key" role="tabpanel" :aria-labelledby="idPestana(key)">
                <ServiceConfiguration v-if="configurationTab === key" :key="selected.id" :service="selected"
                                      :administration="catalog" :section="key"/>
            </div>
        </template>
        <div v-show="!selected || configurationTab === 'informacion'"
             :id="selected ? idContenido('informacion') : undefined" :role="selected ? 'tabpanel' : undefined"
             :aria-labelledby="selected ? idPestana('informacion') : undefined">
            <form :id="idFormularioServicio" class="catalog-form" @submit.prevent="guardar">
                <v-card tag="section" class="card catalog-section" aria-labelledby="ficha-general">
                    <h2 id="ficha-general">Información general</h2>
                    <div class="catalog-fields">
                        <F v-model="service.name" label="Nombre del servicio" required :error="service.errors.name"
                           maxlength="255"/>
                        <F v-model="service.service_category_id" label="Categoría" type="select"
                           :options="categoryOptions" required :error="service.errors.service_category_id"/>
                        <p v-if="!categoryOptions.length" class="catalog-wide">Primero creá una categoría desde <a
                            href="/admin/categorias">Catálogo → Categorías</a>.</p>
                        <F v-model="service.summary" class="catalog-wide" label="Descripción breve" type="textarea"
                           required maxlength="1000" :error="service.errors.summary"/>
                        <F :model-value="service.slug" @update:model-value="service.slug = $event; slugEdited = true"
                           class="catalog-wide" label="Dirección del servicio (slug)" required maxlength="150"
                           hint="Se genera desde el nombre. Podés ajustarla con letras, números y guiones."
                           :error="service.errors.slug"/>
                    </div>
                </v-card>
                <v-card tag="section" class="card catalog-section" aria-labelledby="ficha-alcance">
                    <h2 id="ficha-alcance">Alcance del servicio</h2>
                    <div class="catalog-fields">
                        <F v-model="service.description" label="Descripción completa" type="textarea" altura-ajustable
                           hint="Explicá el objetivo del servicio." required maxlength="10000"
                           :error="service.errors.description"/>
                        <F v-model="service.deliverables" label="Prestaciones incluidas (una por línea)" type="textarea" altura-ajustable
                           hint="Lo que recibe el cliente por el precio base." required maxlength="10000"
                           :error="service.errors.deliverables"/>
                        <F v-model="service.excluded_items" label="Prestaciones no incluidas (una por línea)" type="textarea" altura-ajustable
                           hint="Aclaraciones comerciales; no hace falta convertir cada una en un adicional." maxlength="10000"
                           :error="service.errors.excluded_items"/>
                        <F v-model="service.conditions" class="catalog-wide" label="Condiciones y limitaciones" type="textarea" altura-ajustable
                           hint="Plazos, supuestos, dependencias del cliente y límites del servicio." maxlength="10000"
                           :error="service.errors.conditions"/>
                    </div>
                </v-card>
                <v-card tag="section" class="card catalog-section" aria-labelledby="ficha-modalidad">
                    <h2 id="ficha-modalidad">Precio en el catálogo</h2>
                    <F v-model="service.estimation_mode" label="¿Qué verá el cliente en el catálogo?" type="select"
                       :options="modalidades" required :error="service.errors.estimation_mode"
                       :hint="service.estimation_mode === 'manual'
                           ? 'El cliente envía su pedido y Gestión define el precio al revisar el alcance.'
                           : 'El cliente ve una referencia según su tipo de cliente. Gestión confirma el importe en el presupuesto formal.'"/>
                </v-card>
                <div class="form-actions">
                    <B type="submit"
                       :disabled="service.processing">{{ service.processing ? 'Guardando…' : 'Guardar servicio' }}</B>
                </div>
            </form>
        </div>
        <VNavigationDrawer v-if="selected" v-model="simuladorAbierto" temporary location="right"
                           :width="xs ? '100vw' : 600" class="panel-simulador" aria-label="Simulador de estimación">
            <div class="panel-simulador-cabecera">
                <strong>Prueba interna del servicio</strong>
                <B compact variant="secondary" @click="simuladorAbierto = false">Cerrar</B>
            </div>
            <SimuladorEstimacion :key="selected.id" :service="selected" :questions="preguntasSimulador"/>
        </VNavigationDrawer>
    </section>
</template>

<style scoped>
/* El acceso permanece junto a las pestañas y el drawer desplaza solo su propio contenido. */
.acciones-simulador { display:flex; justify-content:flex-end; margin:8px 0 14px; }
.panel-simulador { padding:0 16px 24px; }
.panel-simulador-cabecera { position:sticky; top:0; z-index:2; display:flex; align-items:center;
    justify-content:space-between; gap:12px; padding:12px 0; background:#fff; border-bottom:1px solid #1f6f7f26; }
.panel-simulador :deep(.simulador-estimacion) { margin-top:16px; box-shadow:none; }
@media (max-width:599px) { .panel-simulador { padding-inline:16px; } }
/* La ficha usa una columna amplia con grupos de campos que se apilan en móvil. */
.catalog-admin.catalog-editor { min-width: 0; }

.catalog-editor .editor-migas {
    width: 100%;
    padding: 0;
    margin: 0 0 16px;
}

/* La línea inferior une las pestañas y el indicador marca la sección activa. */
.service-tabs {
    margin-bottom: 24px;
    border-bottom: 1px solid #1f6f7f26;
}

.service-tabs :deep(.v-tab) {
    padding-inline: clamp(10px, 2vw, 20px);
    text-transform: none;
    letter-spacing: normal;
    font-weight: 600;
    border-radius: 0;
}

.service-tabs :deep(.v-tab--selected) {
    font-weight: 700;
}

.service-tabs :deep(.v-tab__slider) {
    height: 3px;
}

/* Cada tarjeta separa una sección dentro del mismo formulario. */
.catalog-form {
    display: grid;
    gap: 16px;
}

.catalog-section {
    width: 100%;
    min-width: 0;
    padding: clamp(18px, 3vw, 28px);
}

.catalog-section h2 {
    margin-bottom: 14px;
}

.catalog-section p {
    margin: 8px 0 0;
}

/* La misma visibilidad queda disponible en todas las pestañas, sin duplicar el control. */
.catalog-publicacion {
    margin-bottom: 24px;
}

.catalog-price-fields { margin-top: 16px; max-width: 640px; }

.catalog-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
    gap: 16px 20px;
}

.catalog-fields > :deep(.field), .catalog-section > :deep(.field) {
    margin-bottom: 0;
}

.catalog-wide {
    grid-column: 1 / -1;
}

.catalog-form .form-actions {
    justify-content: flex-end;
    margin: 4px 0 0;
}

.catalog-form a {
    color: #1f6f7f;
    text-decoration: underline;
}

@media (max-width: 680px) {
    .catalog-fields {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
