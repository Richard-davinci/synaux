<script setup>
import {computed, ref, watch} from 'vue';
import {useForm} from '@inertiajs/vue3';
import TipoImporteAdicional from '../../Components/Admin/TipoImporteAdicional.vue';
import S from '../../Components/UI/StatusBadge.vue';
import AccionIcono from '../../Components/UI/AccionIcono.vue';
import SelectorFilasPorPagina from '../../Components/UI/SelectorFilasPorPagina.vue';
import {cantidadConNombre, modosCobroAdicionales} from '../../support/presentacionAdicionales';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import SidePanel from '../../Components/UI/SidePanel.vue';
import {useSubmit} from '../../support/useSubmit';
import {ayudaCotizacion, modalidadesPrecio} from '../../support/modalidadesPrecio';
import {money} from '../../support/formatters';
import {mostrarConfirmacionEliminacion} from '../../support/confirmarEliminacion';

const props = defineProps({data: {type: Object, required: true}});
const submit = useSubmit();
const administration = computed(() => props.data.administration);
const components = computed(() => administration.value.sharedComponents ?? []);
const currentTariff = computed(() => administration.value.currentTariff);
const editorOpen = ref(false);
const editingPrice = ref(false);
const selected = ref(null);
const componentForm = useForm({
    id: null,
    name: '',
    description: '',
    unit_code: 'unidad',
    modo_cobro: 'heredado',
    modalidad_precio: 'tarifario',
    tipo_importe: 'importe',
    porcentaje: null,
    active: true
});
const priceForm = useForm({price_min: '', price_max: ''});
const removalForm = useForm({});
const modes = modosCobroAdicionales;

// El panel reutiliza el mismo formulario para altas y ediciones sin alterar la identidad del concepto.
function edit(component = null) {
    selected.value = component;
    editingPrice.value = false;
    componentForm.defaults({
        id: component?.id ?? null, name: component?.name ?? '', description: component?.description ?? '',
        unit_code: component?.unit_code ?? 'unidad', modo_cobro: component?.modo_cobro ?? 'heredado',
        active: component ? Boolean(component.active) : true,
        modalidad_precio: component?.modalidad_precio ?? 'tarifario',
        tipo_importe: component?.tipo_importe ?? 'importe', porcentaje: component?.porcentaje ?? null,
    });
    componentForm.resetAndClearErrors();
    editorOpen.value = true;
}

// Cambiar un precio genera una nueva versión; el formulario muestra el importe que se copiará como base.
function editPrice(component) {
    selected.value = component;
    if (component.tipo_importe === 'porcentaje') {
        edit(component);
        return;
    }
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
    submit(componentForm, '/admin/adicionales-compartidos', {
        onSuccess: () => {
            editorOpen.value = false;
        }
    });
}

function guardarPrecio() {
    priceForm.transform(values => ({
        price_min: values.price_min === '' ? null : values.price_min,
        price_max: values.price_max === '' ? null : values.price_max,
    }));
    submit(priceForm, `/admin/adicionales-compartidos/${selected.value.id}/precio`, {
        onSuccess: () => {
            editorOpen.value = false;
        }
    });
}

const moneda = computed(() => currentTariff.value?.currency_code ?? 'USD');
const labelPrecio = component => component.modalidad_precio === 'cotizacion' ? 'A cotizar' : component.tipo_importe === 'porcentaje' ? (component.porcentaje == null ? 'Porcentaje sin configurar' : Number(component.porcentaje) + ' % sobre precio base') : component.price_min === null || component.price_min === undefined
    ? 'Sin precio configurado'
    : Number(component.price_min) === Number(component.price_max)
        ? money(component.price_min, moneda.value)
        : `${money(component.price_min, moneda.value)} a ${money(component.price_max, moneda.value)}`;
const modo = value => modes.find(item => item.value === value)?.label ?? value;
function remove(component) {
    mostrarConfirmacionEliminacion({
        entidad: 'adicional compartido',
        nombre: component.name,
        eliminar: () => new Promise(resolve => removalForm.delete(`/admin/adicionales-compartidos/${component.id}`, {
            preserveScroll: true,
            onSuccess: () => resolve(true),
            onError: errors => resolve(errors.eliminar ?? 'No se pudo eliminar el adicional.'),
            onCancel: () => resolve('No se pudo completar la eliminación.'),
        })),
    });
}
// Los filtros y la paginación solo organizan la colección autorizada; no cambian precios ni vínculos.
const busqueda = ref('');
const estado = ref('');
const modalidad = ref('');
const pagina = ref(1);
const porPagina = ref('10');
const filtrados = computed(() => components.value.filter(item => item.name.toLocaleLowerCase('es-AR').includes(busqueda.value.trim().toLocaleLowerCase('es-AR'))
    && (!estado.value || Boolean(item.active) === (estado.value === 'activo'))
    && (!modalidad.value || (item.modalidad_precio ?? 'tarifario') === modalidad.value)));
const limite = computed(() => porPagina.value === 'todos' ? Math.max(1, filtrados.value.length) : Number(porPagina.value));
const totalPaginas = computed(() => Math.max(1, Math.ceil(filtrados.value.length / limite.value)));
const inicio = computed(() => (pagina.value - 1) * limite.value);
const visibles = computed(() => filtrados.value.slice(inicio.value, inicio.value + limite.value));
watch([busqueda, estado, modalidad, porPagina], () => {
    pagina.value = 1;
});
watch(totalPaginas, total => {
    pagina.value = Math.min(pagina.value, total);
});
const detalle = ref(null);
const seccionDetalle = ref('servicios');

function abrirDetalle(item, seccion) {
    detalle.value = item;
    seccionDetalle.value = seccion;
}

function limpiar() {
    busqueda.value = '';
    estado.value = '';
    modalidad.value = '';
}
</script>

<template>
    <section class="page shell workspace-view shared-addons">
        <T description="Creá conceptos reutilizables y administrá un único precio versionado para todos sus servicios."
           title="Adicionales compartidos"/>

        <p v-if="!administration.sharedComponentsReady" class="notice" role="status">
            La migración de adicionales compartidos está pendiente de autorización. Los adicionales actuales siguen
            funcionando.
        </p>

        <div class="shared-toolbar">
            <p role="status">{{ cantidadConNombre(filtrados.length, 'resultado') }} de {{ components.length }}
                conceptos</p>
            <B :disabled="!administration.sharedComponentsReady" @click="edit()">Crear adicional compartido</B>
        </div>
        <v-card class="card shared-filters">
            <F v-model="busqueda" label="Buscar concepto" placeholder="Nombre del concepto"/>
            <F v-model="estado" :mostrar-opcion-vacia="false" :options="[{value:'',label:'Todos'},{value:'activo',label:'Activo'},{value:'inactivo',label:'Inactivo'}]"
               label="Estado"
               type="select"/>
            <F v-model="modalidad" :mostrar-opcion-vacia="false" :options="[{value:'',label:'Todas'},...modalidadesPrecio]"
               label="Modalidad de precio" type="select"/>
            <B compact variant="secondary" @click="limpiar">Limpiar filtros</B>
        </v-card>
        <v-card v-if="!filtrados.length" class="card shared-empty">
            <h2>{{ components.length ? 'No hay resultados' : 'Todavía no hay adicionales compartidos' }}</h2>
            <p>{{
                    components.length ? 'Probá con otros filtros.' : 'Creá un concepto y vinculalo desde Precios y adicionales del servicio.'
                }}</p>
        </v-card>
        <div v-else class="table-scroll workspace-table shared-table">
            <table>
                <caption class="shared-caption">Catálogo de adicionales compartidos</caption>
                <thead>
                <tr>
                    <th scope="col">Concepto</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Unidad</th>
                    <th scope="col">Modo de cobro</th>
                    <th scope="col">Precio vigente</th>
                    <th scope="col">Servicios vinculados</th>
                    <th scope="col">Dependencias económicas</th>
                    <th scope="col">Acciones</th>
                </tr>
                </thead>
                <tbody>
                <tr v-for="component in visibles" :key="component.id">
                    <td><strong>{{ component.name }}</strong></td>
                    <td><S :status="component.active ? 'enabled' : 'disabled'"/></td>
                    <td>{{ component.unit_code }}</td>
                    <td>{{
                            component.tipo_importe === 'porcentaje' && component.modalidad_precio !== 'cotizacion' ? 'Una vez por servicio' : modo(component.modo_cobro)
                        }}
                    </td>
                    <td><span
                        :class="{'shared-missing': component.modalidad_precio !== 'cotizacion' && (component.tipo_importe === 'porcentaje' ? component.porcentaje == null : component.price_min == null)}">{{
                            labelPrecio(component)
                        }}</span></td>
                    <td>
                        <button :aria-label="'Ver servicios vinculados de ' + component.name" class="shared-count"
                                type="button"
                                @click="abrirDetalle(component, 'servicios')">
                            {{ cantidadConNombre(component.linked_services?.length ?? 0, 'servicio') }}
                        </button>
                    </td>
                    <td>
                        <button :aria-label="'Ver dependencias de ' + component.name" class="shared-count" type="button"
                                @click="abrirDetalle(component, 'dependencias')">
                            {{ cantidadConNombre(component.dependency_count ?? 0, 'dependencia') }}
                        </button>
                    </td>
                    <td>
                        <div class="shared-actions acciones-tabla">
                            <AccionIcono :etiqueta="'Editar concepto ' + component.name" icono="edit"
                                         texto="Editar concepto" @click="edit(component)"/>
                            <AccionIcono :deshabilitada="component.modalidad_precio === 'cotizacion'" :etiqueta="'Administrar precio de ' + component.name" icono="calculator"
                                         texto="Administrar precio"
                                         variante="consulta"
                                         @click="editPrice(component)"/>
                            <AccionIcono :deshabilitada="Boolean(component.linked_services?.length) || removalForm.processing"
                                         :etiqueta="'Eliminar adicional compartido ' + component.name" icono="trash"
                                         :texto="component.linked_services?.length ? 'Desvinculá los servicios antes de eliminar' : 'Eliminar adicional compartido'"
                                         @click="remove(component)"/>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <div class="shared-mobile-list">
            <v-card v-for="component in visibles" :key="component.id" class="card shared-card">
                <div class="shared-title-line"><h2>{{ component.name }}</h2><S
                    :status="component.active ? 'enabled' : 'disabled'"/></div>
                <p>{{ component.description }}</p>
                <dl class="shared-meta">
                    <div>
                        <dt>Unidad</dt>
                        <dd>{{ component.unit_code }}</dd>
                    </div>
                    <div>
                        <dt>Modo de cobro</dt>
                        <dd>{{ modo(component.modo_cobro) }}</dd>
                    </div>
                    <div>
                        <dt>Precio vigente</dt>
                        <dd>{{ labelPrecio(component) }}</dd>
                    </div>
                </dl>
                <div class="shared-link-actions">
                    <button :aria-label="'Ver servicios vinculados de ' + component.name" class="shared-count"
                            type="button"
                            @click="abrirDetalle(component, 'servicios')">
                        {{ cantidadConNombre(component.linked_services?.length ?? 0, 'servicio') }}
                    </button>
                    <button :aria-label="'Ver dependencias de ' + component.name" class="shared-count" type="button"
                            @click="abrirDetalle(component, 'dependencias')">
                        {{ cantidadConNombre(component.dependency_count ?? 0, 'dependencia') }}
                    </button>
                </div>
                <div class="shared-actions">
                    <B compact variant="secondary" @click="edit(component)">Editar concepto</B>
                    <B :disabled="component.modalidad_precio === 'cotizacion'" compact variant="secondary"
                       @click="editPrice(component)">Administrar precio</B>
                    <B :disabled="Boolean(component.linked_services?.length) || removalForm.processing" compact variant="danger"
                       @click="remove(component)">Eliminar</B>
                </div>
            </v-card>
        </div>
        <div v-if="filtrados.length" class="shared-pagination">
            <p>{{ inicio + 1 }}–{{ inicio + visibles.length }} de {{ filtrados.length }} resultados</p>
            <SelectorFilasPorPagina v-model="porPagina"/>
            <nav v-if="totalPaginas > 1" aria-label="Páginas de adicionales compartidos">
                <B :disabled="pagina === 1" compact variant="secondary" @click="pagina--">Anterior</B>
                <span>Página {{ pagina }} de {{ totalPaginas }}</span>
                <B :disabled="pagina === totalPaginas" compact variant="secondary" @click="pagina++">Siguiente</B>
            </nav>
        </div>
        <SidePanel :model-value="Boolean(detalle)"
                   :title="seccionDetalle === 'servicios' ? 'Servicios vinculados' : 'Dependencias económicas'"
                   @update:model-value="detalle = null">
            <div v-if="detalle" class="shared-form shared-detail">
                <div class="shared-context"><strong>{{ detalle.name }}</strong>
                    <p>{{ detalle.description }}</p></div>
                <template v-if="seccionDetalle === 'servicios'">
                    <p v-if="!detalle.linked_services?.length">No hay servicios vinculados.</p>
                    <ul class="shared-service-links">
                        <li v-for="service in detalle.linked_services" :key="service.service_component_id"><a
                            :href="'/admin/servicios/' + service.service_id + '/editar?config=precios'">{{
                                service.service_name
                            }}</a></li>
                    </ul>
                </template>
                <template v-else>
                    <p v-if="!detalle.dependency_count">No hay dependencias económicas activas.</p>
                    <ul class="shared-service-links">
                        <li v-for="(dependency, index) in detalle.dependencies" :key="'r-' + index"><a
                            :href="'/admin/servicios/' + dependency.service_id + '/editar?config=preguntas'">{{
                                dependency.service_name
                            }}</a>
                            <p>{{ dependency.question }} · {{ dependency.label }} ·
                                {{ cantidadConNombre(dependency.quantity, 'unidad', 'unidades') }}</p></li>
                        <li v-for="(dependency, index) in detalle.quantity_dependencies" :key="'q-' + index"><a
                            :href="'/admin/servicios/' + dependency.service_id + '/editar?config=preguntas'">{{
                                dependency.service_name
                            }}</a>
                            <p>Cantidad definida por {{ dependency.question }}.</p></li>
                        <li v-for="dependency in detalle.combined_dependencies" :key="'c-' + dependency.id"><a
                            :href="'/admin/servicios/' + dependency.service_id + '/editar?config=estimacion'">{{
                                dependency.service_name
                            }}</a>
                            <p>Regla combinada: {{ dependency.nombre }}</p></li>
                        <li v-for="(dependency, index) in detalle.alternative_dependencies" :key="'a-' + index"><a
                            :href="'/admin/servicios/' + dependency.service_id + '/editar?config=preguntas'">{{
                                dependency.service_name
                            }}</a>
                            <p>Asociación heredada: {{ dependency.question }} · {{ dependency.label }}</p></li>
                    </ul>
                </template>
            </div>
            <template #footer><B variant="secondary" @click="detalle = null">Cerrar</B></template>
        </SidePanel>

        <SidePanel
            v-model="editorOpen"
            :persistent="componentForm.processing || priceForm.processing" :title="editingPrice ? 'Precio del adicional compartido' : selected ? 'Editar adicional compartido' : 'Nuevo adicional compartido'">
            <form v-if="editingPrice" id="shared-price-form" class="shared-form" @submit.prevent="guardarPrecio">
                <div class="shared-context"><span>Concepto compartido</span><strong>{{ selected?.name }}</strong></div>
                <p>El importe se guarda una vez en la nueva versión vigente y se utiliza en todos los servicios
                    vinculados.</p>
                <p v-if="currentTariff" class="shared-currency">Moneda {{ currentTariff.currency_code }} · CCL
                    {{ currentTariff.ccl_rate ?? 'sin registrar' }}</p>
                <p v-else class="notice" role="alert">Primero necesitás una versión vigente del tarifario.</p>
                <div class="shared-price-grid">
                    <F v-model="priceForm.price_min" :error="priceForm.errors.price_min" label="Desde" max="100000000" min="0" step="0.01"
                       type="number"/>
                    <F v-model="priceForm.price_max" :error="priceForm.errors.price_max" label="Hasta" max="100000000" min="0" step="0.01"
                       type="number"/>
                </div>
                <p v-if="priceForm.errors.price_max || priceForm.errors.precio" class="notice" role="alert">
                    {{ priceForm.errors.price_max || priceForm.errors.precio }}
                </p>
                <p>Dejá ambos campos vacíos para quitar el precio vigente. Las estimaciones guardadas conservan sus
                    importes.</p>
            </form>
            <form v-else id="shared-component-form" class="shared-form" @submit.prevent="guardarConcepto">
                <F v-model="componentForm.name" :error="componentForm.errors.name" label="Nombre" maxlength="255"
                   required/>
                <F v-model="componentForm.description" :error="componentForm.errors.description" label="Descripción" maxlength="10000" required
                   type="textarea"/>
                <F v-model="componentForm.unit_code" :error="componentForm.errors.unit_code" label="Unidad" maxlength="32"
                   required/>
                <F v-model="componentForm.modalidad_precio" :disabled="!administration.priceModesReady" :error="componentForm.errors.modalidad_precio"
                   :options="modalidadesPrecio" label="Modalidad de precio"
                   required type="select"/>
                <p v-if="componentForm.modalidad_precio === 'cotizacion'" class="notice">{{ ayudaCotizacion }}</p>
                <TipoImporteAdicional v-if="componentForm.modalidad_precio !== 'cotizacion'"
                                      v-model:porcentaje="componentForm.porcentaje"
                                      v-model:tipo="componentForm.tipo_importe"
                                      :disponible="administration.percentagesReady"
                                      :error="componentForm.errors.porcentaje"/>
                <F v-if="componentForm.tipo_importe !== 'porcentaje' || componentForm.modalidad_precio === 'cotizacion'"
                   v-model="componentForm.modo_cobro"
                   :disabled="componentForm.tipo_importe === 'porcentaje' && componentForm.modalidad_precio !== 'cotizacion'"
                   :error="componentForm.errors.modo_cobro" :options="modes" label="Modo de cobro" required
                   type="select"/>
                <label class="select-row"><input v-model="componentForm.active" type="checkbox"> Concepto activo</label>
            </form>
            <template #footer>
                <B :disabled="componentForm.processing || priceForm.processing" variant="secondary"
                   @click="editorOpen = false">Cancelar</B>
                <B v-if="editingPrice" :disabled="priceForm.processing || !currentTariff" form="shared-price-form"
                   type="submit">Guardar precio</B>
                <B v-else :disabled="componentForm.processing" form="shared-component-form" type="submit">Guardar
                    concepto</B>
            </template>
        </SidePanel>
    </section>
</template>

<style scoped>
/* Tabla y tarjetas comparten resultados y acciones; los formularios usan el espaciado habitual del administrador. */
.shared-addons {
    display: grid;
    gap: 16px;
    min-width: 0;
}

.shared-toolbar, .shared-title-line, .shared-actions, .shared-link-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.shared-toolbar {
    justify-content: space-between;
}

.shared-toolbar p, .shared-card p, .shared-empty p {
    margin: 0;
    color: #446075;
}

.shared-toolbar > .btn {
    flex: 0 0 auto;
}

.shared-filters {
    display: grid;
    grid-template-columns:minmax(160px, 1.3fr) minmax(120px, .8fr) minmax(180px, 1fr) auto;
    gap: 12px;
    align-items: end;
    padding: 18px;
}

.shared-filters :deep(.field) {
    margin: 0;
    min-width: 0;
}

.shared-empty, .shared-card {
    padding: 20px;
    min-width: 0;
}

.shared-title-line h2, .shared-empty h2 {
    margin: 0;
    font-size: 1.1rem;
    color: #163b65;
}

.shared-table table {
    width: 100%;
    table-layout: fixed;
    font-size: .82rem;
}

.shared-addons .shared-table td {
    padding: 12px 9px;
    white-space: normal;
    overflow-wrap: anywhere;
}

.shared-table th:first-child {
    width: 20%;
}

.shared-table th:nth-child(2) {
    width: 10%;
}

.shared-table th:nth-child(3) {
    width: 76px;
}

.shared-table th:nth-child(4) {
    width: 12%;
}

.shared-table th:last-child {
    width: 118px;
}

/* El nombre accesible no agrega una fila visual; las acciones conservan sus áreas de clic. */
.shared-caption {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    clip-path: inset(50%);
    white-space: nowrap;
}

.shared-table .shared-actions {
    flex-wrap: nowrap;
}

.shared-actions {
    gap: 8px;
}

.shared-mobile-list {
    display: none;
}

.shared-card {
    display: grid;
    gap: 12px;
}

.shared-meta {
    display: grid;
    gap: 10px;
    margin: 0;
}

.shared-meta > div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
}

.shared-meta dt {
    color: #446075;
}

.shared-meta dd {
    margin: 0;
    color: #163b65;
    text-align: right;
    font-weight: 700;
}

.shared-count {
    font: inherit;
    color: #2574a9;
    text-decoration: underline;
    text-underline-offset: 3px;
    padding: 5px 0;
    text-align: left;
    cursor: pointer;
    min-height: 36px;
}

.shared-count:focus-visible {
    outline: 2px solid #2574a9;
    outline-offset: 3px;
}

.shared-missing {
    color: #87530d;
}

.shared-pagination {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.shared-pagination > p {
    margin: 0 auto 0 0;
    color: #446075;
    font-size: .875rem;
}

.shared-pagination nav {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: .875rem;
}

.shared-form {
    display: grid;
    gap: 16px;
    padding: 20px clamp(16px, 4vw, 24px) 24px;
    min-width: 0;
}

.shared-form :deep(.field) {
    margin: 0;
    min-width: 0;
}

.shared-form > p {
    margin: 0;
    color: #446075;
}

.shared-context {
    display: grid;
    gap: 4px;
    padding: 12px;
    border-left: 3px solid #2574a9;
    background: #f5f9fa;
    color: #446075;
}

.shared-context strong {
    color: #163b65;
}

.shared-context p {
    margin: 0;
}

.shared-currency {
    padding: 10px;
    background: #20b8a60d;
}

.shared-price-grid {
    display: grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.shared-form .select-row {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 8px;
    min-height: 36px;
    margin: 0;
    cursor: pointer;
}

.shared-form .select-row input[type='checkbox'] {
    flex: 0 0 18px;
    width: 18px;
    height: 18px;
    min-height: 18px;
    margin: 0;
    padding: 0;
    accent-color: #2574a9;
}

.shared-service-links {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    gap: 12px;
}

.shared-service-links li {
    padding: 12px;
    border: 1px solid #2574a92b;
    border-radius: 8px;
    background: #f5f9fa;
}

.shared-service-links a {
    color: #2574a9;
    font-weight: 700;
}

.shared-service-links p {
    margin: 6px 0 0;
    color: #446075;
    font-size: .875rem;
}

@media (max-width: 1199px) {
    .shared-table {
        display: none;
    }

    .shared-mobile-list {
        display: grid;
        gap: 12px;
    }

    .shared-filters {
        grid-template-columns:repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 520px) {
    .shared-toolbar {
        display: grid;
        gap: 12px;
    }

    .shared-filters, .shared-price-grid {
        grid-template-columns:minmax(0, 1fr);
    }

    .shared-pagination {
        flex-direction: column;
        align-items: flex-start;
    }

    .shared-pagination nav {
        flex-wrap: wrap;
    }
}
</style>
