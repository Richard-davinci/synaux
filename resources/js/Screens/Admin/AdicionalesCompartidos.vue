<script setup>
import {computed, ref} from 'vue';
import {useForm} from '@inertiajs/vue3';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import SidePanel from '../../Components/UI/SidePanel.vue';
import {useSubmit} from '../../support/useSubmit';
import {modalidadesPrecio, ayudaCotizacion} from '../../support/modalidadesPrecio';
import {money} from '../../support/formatters';

const props = defineProps({data: {type: Object, required: true}});
const submit = useSubmit();
const administration = computed(() => props.data.administration);
const components = computed(() => administration.value.sharedComponents ?? []);
const currentTariff = computed(() => administration.value.currentTariff);
const editorOpen = ref(false);
const editingPrice = ref(false);
const selected = ref(null);
const componentForm = useForm({id: null, name: '', description: '', unit_code: 'unidad', modo_cobro: 'heredado', modalidad_precio: 'tarifario', active: true});
const priceForm = useForm({price_min: '', price_max: ''});
const modes = [
    {value: 'heredado', label: 'Comportamiento heredado'},
    {value: 'unico', label: 'Cargo único por servicio'},
    {value: 'acumulativo', label: 'Cargo acumulativo'},
    {value: 'cantidad', label: 'Por cantidad'},
];

// El panel reutiliza el mismo formulario para altas y ediciones sin alterar la identidad del concepto.
function edit(component = null) {
    selected.value = component;
    editingPrice.value = false;
    componentForm.defaults({
        id: component?.id ?? null, name: component?.name ?? '', description: component?.description ?? '',
        unit_code: component?.unit_code ?? 'unidad', modo_cobro: component?.modo_cobro ?? 'heredado',
        active: component ? Boolean(component.active) : true,
        modalidad_precio: component?.modalidad_precio ?? 'tarifario',
    });
    componentForm.resetAndClearErrors();
    editorOpen.value = true;
}

// Cambiar un precio genera una nueva versión; el formulario muestra el importe que se copiará como base.
function editPrice(component) {
    selected.value = component;
    editingPrice.value = true;
    const tienePrecio = component.price_min !== null && component.price_min !== undefined;
    priceForm.defaults({
        price_min: tienePrecio ? String(component.price_min) : '',
        price_max: tienePrecio ? String(component.price_max) : '',
    });
    priceForm.resetAndClearErrors();
    editorOpen.value = true;
}

function guardarConcepto() {
    submit(componentForm, '/admin/adicionales-compartidos', {onSuccess: () => { editorOpen.value = false; }});
}

function guardarPrecio() {
    priceForm.transform(values => ({
        price_min: values.price_min === '' ? null : values.price_min,
        price_max: values.price_max === '' ? null : values.price_max,
    }));
    submit(priceForm, `/admin/adicionales-compartidos/${selected.value.id}/precio`, {onSuccess: () => { editorOpen.value = false; }});
}

const moneda = computed(() => currentTariff.value?.currency_code ?? 'USD');
const labelPrecio = component => component.modalidad_precio === 'cotizacion' ? 'A cotizar' : component.price_min === null || component.price_min === undefined
    ? 'Sin precio vigente'
    : Number(component.price_min) === Number(component.price_max)
        ? money(component.price_min, moneda.value)
        : `${money(component.price_min, moneda.value)} a ${money(component.price_max, moneda.value)}`;
const modo = value => modes.find(item => item.value === value)?.label ?? value;
</script>

<template>
    <section class="page shell workspace-view shared-addons">
        <T eyebrow="Administración · Precios" title="Adicionales compartidos"
           description="Creá conceptos reutilizables y administrá un único precio versionado para todos sus servicios."/>

        <p v-if="!administration.sharedComponentsReady" class="notice" role="status">
            La migración de adicionales compartidos está pendiente de autorización. Los adicionales actuales siguen funcionando.
        </p>

        <div class="shared-toolbar">
            <p>{{ components.length }} conceptos compartidos</p>
            <B :disabled="!administration.sharedComponentsReady" @click="edit()">Crear adicional compartido</B>
        </div>

        <v-card v-if="!components.length" class="card shared-empty">
            <h2>Todavía no hay adicionales compartidos</h2>
            <p>Podés crear un concepto acá y vincularlo a uno o varios servicios desde Precios y adicionales.</p>
        </v-card>

        <v-card v-for="component in components" :key="component.id" class="card shared-card">
            <div class="shared-heading">
                <div>
                    <div class="shared-title-line"><h2>{{ component.name }}</h2><span :class="component.active ? 'shared-active' : 'shared-inactive'">
                        {{ component.active ? 'Activo' : 'Inactivo' }}</span></div>
                    <p>{{ component.description }}</p>
                </div>
                <div class="shared-actions">
                    <B compact variant="secondary" :disabled="component.modalidad_precio === 'cotizacion'" @click="editPrice(component)">Administrar precio</B>
                    <B compact variant="secondary" @click="edit(component)">Editar concepto</B>
                </div>
            </div>
            <dl class="shared-meta">
                <div><dt>Unidad</dt><dd>{{ component.unit_code }}</dd></div>
                <div><dt>Modo de cobro</dt><dd>{{ modo(component.modo_cobro) }}</dd></div>
                <div><dt>Precio vigente · {{ moneda }}</dt><dd>{{ labelPrecio(component) }}</dd></div>
                <div><dt>Dependencias económicas</dt><dd>{{ component.dependency_count ?? 0 }}</dd></div>
            </dl>
            <section class="shared-links" :aria-label="'Servicios vinculados a ' + component.name">
                <h3>Servicios vinculados <span>{{ component.linked_services?.length ?? 0 }}</span></h3>
                <p v-if="!component.linked_services?.length">Este adicional todavía no se usa en servicios.</p>
                <ul v-else><li v-for="service in component.linked_services" :key="service.service_component_id">
                    <a :href="`/admin/servicios/${service.service_id}/editar?config=precios`">{{ service.service_name }}</a>
                </li></ul>
            </section>
            <details v-if="component.dependencies?.length || component.quantity_dependencies?.length" class="shared-dependencies">
                <summary>Ver dependencias económicas</summary>
                <ul>
                    <li v-for="(dependency, index) in component.dependencies" :key="'r-' + index">
                        <a :href="`/admin/servicios/${dependency.service_id}/editar?config=preguntas`">{{ dependency.service_name }}</a>:
                        {{ dependency.question }} · {{ dependency.label }} · {{ dependency.quantity }} unidades.
                    </li>
                    <li v-for="(dependency, index) in component.quantity_dependencies" :key="'q-' + index">
                        <a :href="`/admin/servicios/${dependency.service_id}/editar?config=preguntas`">{{ dependency.service_name }}</a>:
                        cantidad definida por {{ dependency.question }}.
                    </li>
                </ul>
            </details>
        </v-card>

        <SidePanel :title="editingPrice ? 'Precio del adicional compartido' : selected ? 'Editar adicional compartido' : 'Nuevo adicional compartido'"
                   v-model="editorOpen" :persistent="componentForm.processing || priceForm.processing">
            <form v-if="editingPrice" id="shared-price-form" class="shared-form" @submit.prevent="guardarPrecio">
                <div class="shared-context"><span>Concepto compartido</span><strong>{{ selected?.name }}</strong></div>
                <p>El importe se guarda una vez en la nueva versión vigente y se utiliza en todos los servicios vinculados.</p>
                <p v-if="currentTariff" class="shared-currency">Moneda {{ currentTariff.currency_code }} · CCL {{ currentTariff.ccl_rate ?? 'sin registrar' }}</p>
                <p v-else class="notice" role="alert">Primero necesitás una versión vigente del tarifario.</p>
                <div class="shared-price-grid">
                    <F v-model="priceForm.price_min" label="Desde" type="number" min="0" max="100000000" step="0.01"
                       :error="priceForm.errors.price_min"/>
                    <F v-model="priceForm.price_max" label="Hasta" type="number" min="0" max="100000000" step="0.01"
                       :error="priceForm.errors.price_max"/>
                </div>
                <p v-if="priceForm.errors.price_max || priceForm.errors.precio" class="notice" role="alert">
                    {{ priceForm.errors.price_max || priceForm.errors.precio }}
                </p>
                <p>Dejá ambos campos vacíos para quitar el precio vigente. Las estimaciones guardadas conservan sus importes.</p>
            </form>
            <form v-else id="shared-component-form" class="shared-form" @submit.prevent="guardarConcepto">
                <F v-model="componentForm.name" label="Nombre" required maxlength="255" :error="componentForm.errors.name"/>
                <F v-model="componentForm.description" label="Descripción" type="textarea" required maxlength="10000"
                   :error="componentForm.errors.description"/>
                <F v-model="componentForm.unit_code" label="Unidad" required maxlength="32" :error="componentForm.errors.unit_code"/>
                <F v-model="componentForm.modalidad_precio" label="Modalidad de precio" type="select" :options="modalidadesPrecio" required
                   :disabled="!administration.priceModesReady" :error="componentForm.errors.modalidad_precio"/>
                <p v-if="componentForm.modalidad_precio === 'cotizacion'" class="notice">{{ ayudaCotizacion }}</p>
                <F v-model="componentForm.modo_cobro" label="Modo de cobro" type="select" :options="modes" required
                   :error="componentForm.errors.modo_cobro"/>
                <label class="shared-toggle"><input v-model="componentForm.active" type="checkbox"> Concepto activo</label>
            </form>
            <template #footer>
                <B variant="secondary" :disabled="componentForm.processing || priceForm.processing" @click="editorOpen = false">Cancelar</B>
                <B v-if="editingPrice" type="submit" form="shared-price-form"
                   :disabled="priceForm.processing || !currentTariff">Guardar precio</B>
                <B v-else type="submit" form="shared-component-form" :disabled="componentForm.processing">Guardar concepto</B>
            </template>
        </SidePanel>
    </section>
</template>

<style scoped>
/* La pantalla organiza la identidad central, su vigencia y sus referencias sin copiar precios por servicio. */
.shared-addons { display: grid; gap: 16px; }
.shared-toolbar, .shared-heading, .shared-title-line, .shared-actions { display: flex; align-items: center; gap: 10px; }
.shared-toolbar, .shared-heading { justify-content: space-between; }
.shared-toolbar p, .shared-heading p, .shared-empty p, .shared-links p, .shared-form > p { color: #446075; }
.shared-card, .shared-empty { padding: clamp(16px, 2vw, 24px); }
.shared-heading { align-items: flex-start; }
.shared-title-line h2, .shared-empty h2 { margin: 0; color: #153b64; font-size: 1.15rem; }
.shared-title-line span { padding: 3px 8px; border-radius: 999px; font-size: .78rem; font-weight: 700; }
.shared-active { color: #1d7653; background: #e8f5ef; }
.shared-inactive { color: #7a5660; background: #f6ebed; }
.shared-actions { flex-wrap: wrap; justify-content: flex-end; }
.shared-meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 14px 0; }
.shared-meta > div { padding: 10px 12px; border: 1px solid #1f6f7f26; border-radius: 8px; background: #f5f9fa; }
.shared-meta dt { color: #446075; font-size: .82rem; }
.shared-meta dd { margin: 4px 0 0; color: #153b64; font-weight: 700; overflow-wrap: anywhere; }
.shared-links { padding-top: 12px; border-top: 1px solid #1f6f7f26; }
.shared-links h3 { margin: 0 0 6px; color: #153b64; font-size: .95rem; }
.shared-links h3 span { color: #446075; font-weight: 500; }
.shared-links ul { display: flex; flex-wrap: wrap; gap: 8px 18px; margin: 0; padding-left: 18px; }
.shared-links a { color: #1f6f7f; }
.shared-dependencies { margin-top: 12px; color: #446075; font-size: .9rem; }
.shared-dependencies summary { color: #153b64; cursor: pointer; font-weight: 700; }
.shared-dependencies a { color: #1f6f7f; }
.shared-form { display: grid; gap: 14px; }
.shared-form :deep(.field) { margin: 0; min-width: 0; }
.shared-context { display: grid; gap: 4px; padding: 12px; border-left: 3px solid #1f6f7f; background: #f5f9fa; color: #446075; }
.shared-context strong { color: #153b64; }
.shared-currency { padding: 10px; background: #eef8f8; color: #153b64 !important; }
.shared-price-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.shared-toggle { display: flex; align-items: center; gap: 9px; color: #153b64; font-weight: 600; }
@media (max-width: 720px) {
    .shared-heading { display: grid; }
    .shared-actions { justify-content: flex-start; }
    .shared-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 420px) {
    .shared-meta, .shared-price-grid { grid-template-columns: minmax(0, 1fr); }
}
</style>
