<script setup>
import {computed, ref, useId, watch} from 'vue';
import {useForm, usePage} from '@inertiajs/vue3';
import {demoNotice} from '../../support/prototype';
import {mostrarConfirmacionEliminacion} from '../../support/confirmarEliminacion';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import S from '../../Components/UI/StatusBadge.vue';
import SidePanel from '../../Components/UI/SidePanel.vue';
import AccionIcono from '../../Components/UI/AccionIcono.vue';
import SelectorFilasPorPagina from '../../Components/UI/SelectorFilasPorPagina.vue';
import ServiciosDestacados from '../../Components/Admin/ServiciosDestacados.vue';
import {useSubmit} from '../../support/useSubmit';
import {date, money} from '../../support/formatters';
import {slugify} from './catalogSlug';

const props = defineProps({data: {type: Object, required: true}});
const submit = useSubmit();
const page = usePage();
const formularioCategoria = useId();

// El mismo listado consulta servicios o categorías según la sección autorizada.
const catalog = computed(() => props.data.administration);
const categoriesView = computed(() => props.data.section === 'categorias');
const search = ref('');
const categoryFilter = ref('');
const stateFilter = ref('');
const pagina = ref(1);
// Cada listado comienza con su cantidad habitual y permite elegir otra o mostrar todas las filas.
const porPagina = ref(categoriesView.value ? '5' : '10');
const columnaOrden = ref('nombre');
const descendente = ref(false);
const entidad = computed(() => categoriesView.value ? 'categoría' : 'servicio');
const categoryOptions = computed(() => catalog.value.categories.map(category => ({
    value: category.id,
    label: category.name + (category.active ? '' : ' (inactiva)')
})));
const categoryName = id => catalog.value.categories.find(category => category.id === Number(id))?.name ?? 'Sin categoría';
const rows = computed(() => (categoriesView.value ? catalog.value.categories : catalog.value.services).filter(row =>
    row.name.toLocaleLowerCase('es').includes(search.value.toLocaleLowerCase('es'))
    && (!categoryFilter.value || categoriesView.value || Number(row.service_category_id) === Number(categoryFilter.value))
    && (stateFilter.value === '' || Boolean(row.active) === (stateFilter.value === 'active'))));

// Ordena el resultado completo con los mismos valores que aparecen en cada columna.
const comparador = new Intl.Collator('es-AR', {sensitivity: 'base', numeric: true});
const cantidadServicios = row => conteos.value.get(Number(row.id)) ?? 0;
// La tabla y la vista previa usan las mismas etiquetas breves que el catálogo público.
const precioEnCatalogo = row => row.estimation_mode === 'automatic' ? 'Precio orientativo' : 'Presupuesto a medida';
const columnas = computed(() => [
    {clave: 'nombre', titulo: categoriesView.value ? 'Categoría' : 'Servicio', valor: row => row.name},
    categoriesView.value
        ? {clave: 'cantidad', titulo: 'Servicios', valor: cantidadServicios}
        : {clave: 'categoria', titulo: 'Categoría', valor: row => categoryName(row.service_category_id)},
    ...(!categoriesView.value ? [{clave: 'modalidad', titulo: 'Precio en el catálogo', valor: precioEnCatalogo}] : []),
    {clave: 'estado', titulo: 'Estado', valor: row => row.active ? 'Activo' : 'Inactivo'},
    ...(!categoriesView.value ? [{
        clave: 'actualizacion',
        titulo: 'Última actualización',
        valor: row => row.updated_at,
        recientePrimero: true
    }] : []),
]);
const filasOrdenadas = computed(() => {
    const columna = columnas.value.find(item => item.clave === columnaOrden.value) ?? columnas.value[0];
    const sentido = descendente.value ? -1 : 1;
    return [...rows.value].sort((a, b) => {
        const primero = columna.valor(a);
        const segundo = columna.valor(b);
        // Los registros sin fecha quedan al final en ambos sentidos.
        if (primero == null && segundo != null) return 1;
        if (primero != null && segundo == null) return -1;
        return sentido * comparador.compare(primero ?? '', segundo ?? '')
            || comparador.compare(a.name, b.name) || a.id - b.id;
    });
});

function ordenarPor(clave) {
    descendente.value = columnaOrden.value === clave
        ? !descendente.value
        : Boolean(columnas.value.find(columna => columna.clave === clave)?.recientePrimero);
    columnaOrden.value = clave;
    pagina.value = 1;
}

// Pagina después de ordenar y ajusta el número de página si desaparece la última fila.
const cantidadPagina = computed(() => porPagina.value === 'todos' ? Math.max(1, rows.value.length) : Number(porPagina.value));
const totalPaginas = computed(() => Math.max(1, Math.ceil(rows.value.length / cantidadPagina.value)));
const inicio = computed(() => (pagina.value - 1) * cantidadPagina.value);
const filasVisibles = computed(() => filasOrdenadas.value.slice(inicio.value, inicio.value + cantidadPagina.value));
watch([search, categoryFilter, stateFilter, porPagina], () => {
    pagina.value = 1;
});
watch(totalPaginas, total => {
    pagina.value = Math.min(pagina.value, total);
});
watch(categoriesView, () => {
    columnaOrden.value = 'nombre';
    descendente.value = false;
    porPagina.value = categoriesView.value ? '5' : '10';
    pagina.value = 1;
});

const conteos = computed(() => {
    const totales = new Map();
    for (const servicio of catalog.value.services) {
        const id = Number(servicio.service_category_id);
        totales.set(id, (totales.get(id) ?? 0) + 1);
    }
    return totales;
});

function clearFilters() {
    search.value = '';
    categoryFilter.value = '';
    stateFilter.value = '';
}

// La vista previa lee los datos guardados y ofrece el detalle público cuando está disponible.
const vistaPrevia = ref(null);
const serviciosVinculados = computed(() => catalog.value.services.filter(s => Number(s.service_category_id) === Number(vistaPrevia.value?.id)));
const preguntasVistaPrevia = computed(() => vistaPrevia.value
    ? catalog.value.questions.filter(question => question.active
        && (question.service_id == null || Number(question.service_id) === Number(vistaPrevia.value.id))
        && !(catalog.value.questionExclusions ?? []).some(exclusion => Number(exclusion.service_id) === Number(vistaPrevia.value.id)
            && Number(exclusion.question_id) === Number(question.id)))
    : []);
const publicado = computed(() => Boolean(vistaPrevia.value?.active && catalog.value.categories.some(c =>
    c.active && Number(c.id) === Number(vistaPrevia.value?.service_category_id))));
const preciosVistaPrevia = computed(() => {
    const servicio = vistaPrevia.value;
    if (!servicio || servicio.estimation_mode !== 'automatic') return [];
    return catalog.value.clientSegments.map(segment => {
        const precio = servicio.precios_segmento_vigentes?.find(row => Number(row.estimator_option_id) === Number(segment.id))
            ?? servicio.precio_base_vigente;
        return {label: segment.label, importe: precio?.price_min == null ? 'Sin precio vigente' : money(precio.price_min, catalog.value.currentTariff?.currency_code ?? 'ARS')};
    });
});

// El diálogo compartido espera la respuesta de Laravel; ambos recursos conservan sus reglas de vínculos.
const eliminacion = useForm({});

function confirmarEliminacion(row) {
    eliminacion.clearErrors();
    const tipo = entidad.value;
    const recurso = categoriesView.value ? 'categorias' : 'servicios';
    mostrarConfirmacionEliminacion({
        entidad: tipo,
        nombre: row.name,
        eliminar: () => eliminarRegistro(recurso, row.id, tipo),
    });
}

// La función devuelve el resultado al diálogo para que muestre allí cualquier relación que bloquee el borrado.
function eliminarRegistro(recurso, id, tipo) {
    if (page.props.preview) {
        demoNotice.value = 'Vista de referencia: no se eliminan registros reales.';
        return Promise.resolve(true);
    }
    return new Promise(resolve => {
        eliminacion.delete(`/admin/catalogo/${recurso}/${id}`, {
            preserveScroll: true,
            onSuccess: () => resolve(true),
            onError: errors => resolve(errors.eliminar_catalogo ?? `No se pudo eliminar ${tipo}. Intentá de nuevo.`),
            onCancel: () => resolve(`No se pudo completar la eliminación de ${tipo}. Intentá de nuevo.`),
        });
    });
}

// Las categorías usan el guardado existente; desactivar conserva sus servicios y el historial asociado.
const categoryDialog = ref(false);
const category = useForm({id: null, name: '', slug: '', description: '', active: true});
const categorySlugEdited = ref(false);
watch(() => category.name, name => {
    if (!categorySlugEdited.value) category.slug = slugify(name);
});

function editCategory(row) {
    categorySlugEdited.value = Boolean(row);
    category.defaults({
        id: row?.id ?? null,
        name: row?.name ?? '',
        slug: row?.slug ?? '',
        description: row?.description ?? '',
        active: row ? Boolean(row.active) : true
    });
    category.resetAndClearErrors();
    categoryDialog.value = true;
}

function saveCategory() {
    submit(category, '/admin/guardar/categorias', {
        onSuccess: () => {
            categoryDialog.value = false;
        }
    });
}
</script>

<template>
    <section class="page shell catalog-admin workspace-view">
        <T :description="categoriesView ? 'Organizá los servicios de synaux por especialidad.' : 'Administrá la publicación, las preguntas y los precios de cada servicio.'" :title="categoriesView ? 'Categorías de servicios' : 'Catálogo de servicios'">
            <div class="button-row">
                <B v-if="categoriesView" compact @click="editCategory()">Nueva categoría</B>
                <B v-else compact href="/admin/servicios/nuevo">Nuevo servicio</B>
            </div>
        </T>
        <ServiciosDestacados
            v-if="!categoriesView && ($page.props.auth?.puede_administrar ?? $page.props.auth?.is_admin) && !$page.props.preview"
            :catalog="catalog"/>
        <div :class="{ 'catalog-category-filters': categoriesView }" class="filters workspace-filters catalog-filters">
            <F v-model="search" label="Buscar por nombre" type="search"/>
            <F v-if="!categoriesView" v-model="categoryFilter" :options="[{ value: '', label: 'Todas' }, ...categoryOptions]" label="Categoría"
               type="select"/>
            <F v-model="stateFilter" :options="[{ value: '', label: 'Todos' }, { value: 'active', label: 'Activos' }, { value: 'inactive', label: 'Inactivos' }]" label="Estado"
               type="select"/>
            <B :disabled="!search && !categoryFilter && !stateFilter" compact variant="secondary" @click="clearFilters">Limpiar
                filtros</B>
        </div>
        <div class="table-scroll workspace-table">
            <table>
                <thead>
                <tr>
                    <th v-for="columna in columnas" :key="columna.clave" :aria-sort="columnaOrden === columna.clave ? (descendente ? 'descending' : 'ascending') : undefined"
                        scope="col">
                        <button class="orden-catalogo" type="button" @click="ordenarPor(columna.clave)">
                            {{ columna.titulo }}
                            <span aria-hidden="true">{{
                                    columnaOrden === columna.clave ? (descendente ? '↓' : '↑') : '↕'
                                }}</span>
                        </button>
                    </th>
                    <th scope="col">Acciones</th>
                </tr>
                </thead>
                <tbody>
                <tr v-for="row in filasVisibles" :key="row.id">
                    <td>{{ row.name }}</td>
                    <td :class="{ 'cantidad-servicios-categoria': categoriesView }">{{
                            categoriesView ? cantidadServicios(row) : categoryName(row.service_category_id)
                        }}
                    </td>
                    <td v-if="!categoriesView">{{ precioEnCatalogo(row) }}</td>
                    <td><S :status="row.active ? 'enabled' : 'disabled'"/></td>
                    <td v-if="!categoriesView" class="fecha-catalogo">
                        <time v-if="row.updated_at" :datetime="row.updated_at">{{ date(row.updated_at) }}</time>
                        <span v-else>Sin registro</span>
                    </td>
                    <td>
                        <div class="acciones-catalogo acciones-tabla">
                            <AccionIcono :etiqueta="'Vista previa de ' + row.name" icono="eye"
                                         texto="Vista previa" @click="vistaPrevia = row"/>
                            <AccionIcono v-if="categoriesView" :etiqueta="'Editar categoría ' + row.name" icono="edit"
                                         texto="Editar categoría" @click="editCategory(row)"/>
                            <AccionIcono v-else :etiqueta="'Editar servicio ' + row.name" :href="'/admin/servicios/' + row.id + '/editar'"
                                         icono="edit"
                                         texto="Editar servicio"/>
                            <AccionIcono :deshabilitada="(categoriesView && cantidadServicios(row) > 0) || (!categoriesView && row.proyectos_pendientes > 0)"
                                 :etiqueta="'Eliminar ' + entidad + ' ' + row.name" :texto="categoriesView && cantidadServicios(row) > 0 ? 'No se puede eliminar mientras tenga servicios' : !categoriesView && row.proyectos_pendientes > 0 ? 'No se puede eliminar mientras tenga proyectos pendientes' : 'Eliminar ' + entidad"
                                         icono="trash"
                                         @click="confirmarEliminacion(row)"/>
                        </div>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td :colspan="columnas.length + 1">No hay resultados para mostrar.</td>
                </tr>
                </tbody>
            </table>
        </div>

        <!-- Los controles recorren la lista filtrada sin salir de la pantalla. -->
        <div class="paginacion-catalogo">
            <p aria-live="polite">{{ rows.length ? `${inicio + 1}–${inicio + filasVisibles.length}` : '0' }} de
                {{ rows.length }}
                {{ categoriesView ? 'categorías' : 'servicios' }}</p>
            <div class="paginacion-catalogo-controles">
                <SelectorFilasPorPagina v-model="porPagina"/>
                <nav v-if="totalPaginas > 1" aria-label="Páginas del catálogo">
                    <B :disabled="pagina <= 1" compact variant="secondary" @click="pagina--">Anterior</B>
                    <span>Página {{ pagina }} de {{ totalPaginas }}</span>
                    <B :disabled="pagina >= totalPaginas" compact variant="secondary" @click="pagina++">Siguiente</B>
                </nav>
            </div>
        </div>

        <!-- Los paneles de edición y vista previa comparten encabezado, área desplazable y pie de acciones. -->
        <SidePanel v-model="categoryDialog" :persistent="category.processing"
                   :title="category.id ? 'Editar categoría' : 'Nueva categoría'">
            <form :id="formularioCategoria" class="contenido-panel-catalogo" @submit.prevent="saveCategory">
                <F v-model="category.name" :error="category.errors.name" label="Nombre" maxlength="255" required/>
                <F :error="category.errors.slug"
                   :model-value="category.slug"
                   label="Identificador (slug)" maxlength="150" required @update:model-value="category.slug = $event; categorySlugEdited = true"/>
                <F v-model="category.description" :error="category.errors.description" label="Descripción" maxlength="10000" required
                   type="textarea"/>
                <fieldset class="estado-panel-catalogo">
                    <legend>Estado</legend>
                    <label class="select-row">
                        <input v-model="category.active" type="checkbox">Categoría activa
                    </label>
                    <p v-if="category.errors.active" class="error" role="alert">{{ category.errors.active }}</p>
                    <p>Desactivar la categoría oculta sus servicios del catálogo público.</p>
                </fieldset>
            </form>
            <template #footer>
                <B :disabled="category.processing" variant="secondary" @click="categoryDialog = false">Cancelar</B>
                <B :disabled="category.processing" :form="formularioCategoria"
                   type="submit">{{ category.processing ? 'Guardando…' : 'Guardar categoría' }}</B>
            </template>
        </SidePanel>

        <SidePanel :model-value="Boolean(vistaPrevia)" :title="'Vista previa de ' + entidad"
                   @update:model-value="vistaPrevia = null">
            <div v-if="vistaPrevia" class="contenido-panel-catalogo">
                <div class="cabecera-panel-catalogo">
                    <S :status="vistaPrevia.active ? 'enabled' : 'disabled'"/>
                    <h2>{{ vistaPrevia.name }}</h2>
                    <p v-if="!categoriesView">{{ categoryName(vistaPrevia.service_category_id) }} ·
                        {{ precioEnCatalogo(vistaPrevia) }}</p>
                    <p v-else>{{ serviciosVinculados.length }}
                        {{ serviciosVinculados.length === 1 ? 'servicio vinculado' : 'servicios vinculados' }}</p>
                </div>
                <p v-if="!categoriesView && vistaPrevia.summary">{{ vistaPrevia.summary }}</p>
                <div>
                    <h3>{{ categoriesView ? 'Descripción' : 'Alcance' }}</h3>
                    <p class="descripcion-catalogo">{{ vistaPrevia.description }}</p>
                </div>
                <div v-if="!categoriesView && vistaPrevia.deliverables?.length">
                    <h3>Entregables</h3>
                    <ul>
                        <li v-for="(entregable, indice) in vistaPrevia.deliverables" :key="indice">{{ entregable }}</li>
                    </ul>
                </div>
                <div v-if="!categoriesView">
                    <h3>Precios vigentes</h3>
                    <p v-if="vistaPrevia.estimation_mode !== 'automatic'">Se define en el presupuesto a medida.</p>
                    <template v-else>
                        <p v-for="precio in preciosVistaPrevia" :key="precio.label">
                            {{ precio.label }} · {{ precio.importe }}
                        </p>
                    </template>
                </div>
                <div v-if="!categoriesView">
                    <h3>Preguntas asociadas</h3>
                    <ul v-if="preguntasVistaPrevia.length">
                        <li v-for="question in preguntasVistaPrevia" :key="question.id">{{ question.question }}</li>
                    </ul>
                    <p v-else>No hay preguntas asociadas.</p>
                </div>
                <div v-if="categoriesView && serviciosVinculados.length">
                    <h3>Servicios vinculados</h3>
                    <ul>
                        <li v-for="servicio in serviciosVinculados" :key="servicio.id">{{ servicio.name }}</li>
                    </ul>
                </div>
            </div>
            <template #footer>
                <B :variant="publicado && !categoriesView ? 'secondary' : 'primary'"
                   @click="vistaPrevia = null">Cerrar</B>
                <B v-if="publicado && !categoriesView" :href="'/servicios/' + encodeURIComponent(vistaPrevia.slug)"
                   arrow>Ver ficha pública</B>
            </template>
        </SidePanel>
    </section>
</template>

<style scoped>
/* Los encabezados ordenables conservan el aspecto de la tabla y muestran el sentido activo. */
.orden-catalogo {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 32px;
    padding: 0;
    border: 0;
    background: transparent;
    color: inherit;
    font: inherit;
    cursor: pointer;
}

.orden-catalogo:hover {
    text-decoration: underline;
}

.orden-catalogo:focus-visible {
    outline: 2px solid #1f6f7f;
    outline-offset: 3px;
}

.orden-catalogo span {
    color: #446075;
}

th[aria-sort] .orden-catalogo, th[aria-sort] .orden-catalogo span {
    color: #153b64;
}

.fecha-catalogo time {
    white-space: nowrap;
}

.fecha-catalogo span {
    color: #446075;
}

.cantidad-servicios-categoria {
    text-align: center;
}

/* La navegación queda debajo de la tabla. */
.acciones-catalogo, .paginacion-catalogo, .paginacion-catalogo-controles, .paginacion-catalogo nav {
    display: flex;
    align-items: center;
    gap: 8px;
}

.paginacion-catalogo, .paginacion-catalogo-controles, .paginacion-catalogo nav {
    flex-wrap: wrap;
    gap: 12px;
}

.paginacion-catalogo {
    justify-content: space-between;
    margin-top: 16px;
    color: #446075;
    font-size: .875rem;
}

.paginacion-catalogo p {
    margin: 0;
}

/* El cuerpo del panel comparte márgenes con su encabezado y agrupa los datos relacionados. */
.contenido-panel-catalogo {
    display: grid;
    gap: 16px;
    padding: 20px clamp(16px, 4vw, 24px) 24px;
    overflow-wrap: anywhere;
}

.contenido-panel-catalogo :deep(.field) {
    margin: 0;
}

.contenido-panel-catalogo :is(h2, h3, p, ul) {
    margin: 0;
}

.contenido-panel-catalogo h2 {
    font-size: 1.25rem;
}

.contenido-panel-catalogo h3 {
    font-size: 1rem;
    margin-bottom: 6px;
}

.contenido-panel-catalogo ul {
    padding-inline-start: 20px;
}

.descripcion-catalogo {
    white-space: pre-line;
}

.cabecera-panel-catalogo, .estado-panel-catalogo {
    padding: 12px 14px;
    border: 1px solid #1f6f7f26;
    border-radius: 10px;
    background: #f5f9fa;
}

.cabecera-panel-catalogo {
    display: grid;
    justify-items: start;
    gap: 6px;
}

.estado-panel-catalogo {
    margin: 0;
    min-width: 0;
}

.estado-panel-catalogo legend {
    padding-inline: 5px;
    font-weight: 700;
}

.estado-panel-catalogo .select-row {
    margin: 0 0 8px;
    cursor: pointer;
}

.estado-panel-catalogo p {
    color: #446075;
    font-size: .875rem;
}

</style>
