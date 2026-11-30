<script setup>
import {computed, ref} from 'vue';
import {router, useForm} from '@inertiajs/vue3';
import axios from 'axios';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import SidePanel from '../../Components/UI/SidePanel.vue';
import AccionIcono from '../../Components/UI/AccionIcono.vue';
import SelectorFilasPorPagina from '../../Components/UI/SelectorFilasPorPagina.vue';
import ValorReferencia from '../../Components/Admin/ValorReferencia.vue';
import PaginacionReferencias from '../../Components/Admin/PaginacionReferencias.vue';
import {date, money} from '../../support/formatters';

// La página recibe lecturas paginadas del servidor; los importes mostrados nunca se envían como precios propios.
const props = defineProps({data: Object});
const datos = computed(() => props.data.referencesAdmin ?? {disponible: false});
const filtros = ref({
    buscar: datos.value.filtros?.buscar ?? '',
    categoria: datos.value.filtros?.categoria ?? '',
    segmento: datos.value.filtros?.segmento ?? '',
    version: String(datos.value.version || ''),
    por_pagina: datos.value.filtros?.por_pagina ?? '10'
});
const segmentos = [{value: 'particular', label: 'Particular'}, {value: 'pyme', label: 'PyME'}, {
    value: 'empresa',
    label: 'Empresa'
}];
const columnas = computed(() => segmentos.filter(s => !filtros.value.segmento || s.value === filtros.value.segmento));
const versiones = computed(() => (datos.value.versiones ?? []).map(v => ({
    value: String(v.id),
    label: v.nombre + ' · ' + v.version_fuente
})));
const categorias = computed(() => [{value: '', label: 'Todas'}, ...(datos.value.categorias ?? []).map(c => ({
    value: c,
    label: c
}))]);
const filas = computed(() => datos.value.listado?.data ?? []);
const importando = ref(false), historial = ref(false), archivo = ref(null), preview = ref(null), cargando = ref(false),
    error = ref(''), aceptado = ref(false), paginaPreview = ref(1);
const detalle = ref(null), leyendo = ref(false), detalleAbierto = ref(false), enviando = ref(false);
const formulario = useForm({
    destino_tipo: 'servicio',
    destino_id: '',
    unidad_confirmada: '',
    justificacion: '',
    alcance_confirmado: false
});
const destinos = computed(() => {
    const grupo = {servicio: 'servicios', adicional: 'adicionales', compartido: 'compartidos'}[formulario.destino_tipo];
    return (datos.value.destinos?.[grupo] ?? []).map(d => ({
        value: d.id,
        label: d.name + (d.service_name ? ' · ' + d.service_name : '')
    }));
});
const previewFilas = computed(() => preview.value?.registros?.slice((paginaPreview.value - 1) * 10, paginaPreview.value * 10) ?? []);
const unidad = u => ({
    hora: 'Por hora',
    mes: 'Por mes',
    servicio: 'Por servicio',
    unidad: 'Por unidad',
    no_indicada: 'No indicada'
}[u] ?? u);
const porcentaje = valor => new Intl.NumberFormat('es-AR', {maximumFractionDigits: 2}).format(valor);

// Filtros e historial conservan su consulta y usan la paginación real de Laravel.
function navegar(url) {
    if (url) router.visit(url, {preserveState: true, preserveScroll: true});
}

function filtrar() {
    const query = Object.fromEntries(Object.entries(filtros.value).filter(([, v]) => v !== ''));
    router.get('/admin/referencias-tarifarias', query, {preserveState: true, preserveScroll: true});
}

function limpiar() {
    filtros.value = {
        buscar: '',
        categoria: '',
        segmento: '',
        version: String(datos.value.version || ''),
        por_pagina: '10'
    };
    filtrar();
}

function mensaje(e) {
    return Object.values(e.response?.data?.errors ?? {}).flat().join(' ') || e.response?.data?.message || 'No se pudo completar la operación.';
}

// Cambiar el archivo invalida la confirmación visible; el servidor también controla cuenta, token y vencimiento.
function elegirArchivo(e) {
    archivo.value = e.target.files?.[0] ?? null;
    preview.value = null;
    error.value = '';
    aceptado.value = false;
    paginaPreview.value = 1;
}

async function previsualizar() {
    cargando.value = true;
    error.value = '';
    preview.value = null;
    aceptado.value = false;
    try {
        const form = new FormData();
        form.append('archivo', archivo.value);
        preview.value = (await axios.post('/admin/referencias-tarifarias/previsualizar', form)).data;
        paginaPreview.value = 1;
    } catch (e) {
        error.value = mensaje(e);
    } finally {
        cargando.value = false;
    }
}

function confirmar() {
    enviando.value = true;
    router.post('/admin/referencias-tarifarias/confirmar', {token: preview.value.token, confirmar: aceptado.value},
        {
            onSuccess: () => {
                importando.value = false;
                preview.value = null;
                archivo.value = null;
                filtros.value.version = String(datos.value.version);
            }, onError: e => {
                error.value = Object.values(e).flat().join(' ');
            }, onFinish: () => {
                enviando.value = false;
            }
        });
}

// Cada detalle se lee nuevamente; un fallo no debe dejar visible otra referencia ni arrastrar su formulario.
async function abrir(id) {
    if (detalle.value?.id !== id) {
        formulario.reset();
        formulario.clearErrors();
    }
    detalle.value = null;
    detalleAbierto.value = true;
    leyendo.value = true;
    error.value = '';
    try {
        detalle.value = (await axios.get('/admin/referencias-tarifarias/' + id)).data;
    } catch (e) {
        error.value = mensaje(e);
    } finally {
        leyendo.value = false;
    }
}

function vincular() {
    formulario.post('/admin/referencias-tarifarias/' + detalle.value.id + '/correspondencias', {
        preserveScroll: true,
        onSuccess: () => {
            formulario.reset();
            abrir(detalle.value.id);
        }
    });
}

function desvincular(id) {
    router.post('/admin/referencias-tarifarias/correspondencias/' + id + '/desactivar', {}, {
        preserveScroll: true,
        onSuccess: () => abrir(detalle.value.id)
    });
}

function rango(min, max, moneda) {
    if (min == null || max == null) return 'Sin precio comparable';
    return Number(min) === Number(max) ? money(min, moneda) : money(min, moneda) + ' a ' + money(max, moneda);
}
</script>

<template>
    <section class="page shell workspace-view referencias-view">
        <T description="Consultá fuentes externas y comparalas con tu catálogo. Importar referencias no modifica los precios de synaux." eyebrow="Administración · Precios"
           title="Referencias tarifarias"/>
        <p v-if="!datos.disponible" class="notice" role="status">La migración de referencias tarifarias está pendiente
            de autorización. Todavía no se cargaron referencias en esta base.</p>
        <div class="referencias-toolbar"><p>Fuentes externas · consulta administrativa</p>
            <div><B :disabled="!datos.disponible" compact variant="secondary" @click="historial=true">Historial de
                importaciones</B><B :disabled="!datos.disponible" compact @click="importando=true;error=''">Importar
                archivo</B></div>
        </div>
        <form v-if="datos.disponible" class="card referencias-filtros" @submit.prevent="filtrar">
            <F v-model="filtros.buscar" label="Buscar servicio" placeholder="Nombre del servicio de referencia"/>
            <F v-model="filtros.version" :mostrar-opcion-vacia="false" :options="versiones" label="Importación"
               type="select"/>
            <F v-model="filtros.categoria" :mostrar-opcion-vacia="false" :options="categorias" label="Categoría"
               type="select"/>
            <F v-model="filtros.segmento" :mostrar-opcion-vacia="false" :options="[{value:'',label:'Todos'},...segmentos]"
               label="Segmento" type="select"/>
            <div class="referencias-acciones"><B compact type="submit">Filtrar</B><B compact variant="secondary"
                                                                                     @click="limpiar">Limpiar
                filtros</B></div>
        </form>
        <p v-if="datos.disponible&&!filas.length" class="notice" role="status">{{
                datos.versiones?.length ? 'No hay resultados para estos filtros.' : 'Todavía no hay referencias. Seleccioná un archivo JSON y revisá su previsualización antes de confirmar.'
            }}</p>
        <div v-if="filas.length" class="table-scroll workspace-table referencias-tabla">
            <table>
                <thead>
                <tr>
                    <th>Concepto</th>
                    <th>Categoría / unidad</th>
                    <th v-for="s in columnas" :key="s.value">{{ s.label }}</th>
                    <th>Acción</th>
                </tr>
                </thead>
                <tbody>
                <tr v-for="r in filas" :key="r.id">
                    <td>
                        <button class="referencia-nombre" @click="abrir(r.id)">{{ r.nombre }}</button>
                    </td>
                    <td>{{ r.categoria }}<small>{{ unidad(r.unidad_cobro) }}</small></td>
                    <td v-for="s in columnas" :key="s.value">
                        <ValorReferencia :precio="r.precios.find(p=>p.segmento===s.value)"/>
                    </td>
                    <td>
                        <AccionIcono :etiqueta="'Ver referencia '+r.nombre" icono="eye"
                                     texto="Ver referencia y comparación" @click="abrir(r.id)"/>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <div class="referencias-tarjetas">
            <v-card v-for="r in filas" :key="r.id" class="card referencia-tarjeta"><h2>{{ r.nombre }}</h2>
                <p>{{ r.categoria }} · {{ unidad(r.unidad_cobro) }}</p>
                <dl>
                    <div v-for="s in columnas" :key="s.value">
                        <dt>{{ s.label }}</dt>
                        <dd>
                            <ValorReferencia :precio="r.precios.find(p=>p.segmento===s.value)"/>
                        </dd>
                    </div>
                </dl>
                <B compact variant="secondary" @click="abrir(r.id)">Ver referencia y comparación</B></v-card>
        </div>
        <div v-if="datos.disponible" class="referencias-pie">
            <PaginacionReferencias :pagina="datos.listado" etiqueta="servicios" @navigate="navegar"/>
            <SelectorFilasPorPagina v-model="filtros.por_pagina" @update:model-value="filtrar"/>
        </div>

        <SidePanel v-model="importando" :persistent="cargando||enviando" title="Importar referencias tarifarias">
            <div class="referencias-panel">
                <p>Seleccioná un JSON del formato synaux.referencias.v1. La importación conserva la fuente y su versión;
                    no publica servicios ni cambia precios propios.</p>
                <label class="archivo-label" for="archivo-referencias">Archivo JSON · hasta 2 MB</label><input
                id="archivo-referencias" :disabled="cargando||enviando" accept=".json,application/json" class="archivo-referencias"
                type="file" @change="elegirArchivo">
                <B :disabled="!archivo||cargando||enviando" compact variant="secondary"
                   @click="previsualizar">{{ cargando ? 'Validando archivo…' : 'Previsualizar archivo' }}</B>
                <p v-if="error" class="notice error-referencias" role="alert">{{ error }}</p>
                <template v-if="preview">
                    <div class="referencias-contexto"><h3>{{ preview.fuente.nombre }}</h3>
                        <p>{{ preview.fuente.version }}</p><strong>{{ preview.resumen.servicios }} servicios ·
                            {{ preview.resumen.referencias }} referencias</strong>
                        <p>{{ preview.resumen.observado }} observadas · {{ preview.resumen.convertido }} convertidas ·
                            {{ preview.resumen.confirmado_usuario }} confirmadas por el usuario</p></div>
                    <p :class="['notice',{'error-referencias':!preview.valido}]" role="status">{{
                            preview.valido ? 'Archivo válido. Revisá los datos antes de confirmar.' : 'Hay registros inválidos. No se importará ningún dato.'
                        }}</p>
                    <ul v-if="preview.errores.length" class="referencias-errores">
                        <li v-for="(e,i) in preview.errores" :key="i">
                            <strong>{{ e.fila ? 'Fila ' + e.fila : 'Control general' }} {{ e.id }}</strong>
                            <p v-for="(texto,j) in e.errores" :key="j">{{ texto }}</p></li>
                    </ul>
                    <article v-for="r in previewFilas" :key="r.id" class="referencia-preview"><strong>{{
                            r.nombre
                        }}</strong>
                        <p>{{ r.segmento }} · {{ unidad(r.unidad_cobro) }}</p>
                        <ValorReferencia :precio="r"/>
                        <p v-if="r.tipo_cambio_asumido" class="referencia-ayuda">CCL histórico supuesto:
                            {{ money(r.tipo_cambio, 'ARS') }} por USD. No es una cotización actual ni un dato visible en
                            la captura complementaria.</p></article>
                    <div v-if="preview.registros.length>10" class="referencias-acciones"><B :disabled="paginaPreview===1" compact
                                                                                            variant="secondary"
                                                                                            @click="paginaPreview--">Anterior</B><span>{{
                            paginaPreview
                        }} / {{ Math.ceil(preview.registros.length / 10) }}</span><B :disabled="paginaPreview*10>=preview.registros.length" compact
                                                                                     variant="secondary"
                                                                                     @click="paginaPreview++">Siguiente</B>
                    </div>
                    <label v-if="preview.valido" class="referencias-checkbox"><input v-model="aceptado" type="checkbox">Confirmo
                        que revisé la fuente, los importes y las conversiones declaradas.</label>
                </template>
            </div>
            <template #footer><B :disabled="cargando||enviando" variant="secondary"
                                 @click="importando=false">Cancelar</B><B
                :disabled="!preview?.valido||!aceptado||enviando" @click="confirmar">Confirmar importación</B>
            </template>
        </SidePanel>

        <SidePanel v-model="historial" title="Historial de importaciones">
            <div class="referencias-panel"><p>Cada importación conserva su versión y referencias. Seleccionar una
                anterior no cambia el tarifario comercial.</p>
                <article v-for="v in datos.historial?.data??[]" :key="v.id" class="referencia-preview"><h3>{{
                        v.nombre
                    }}</h3>
                    <p>{{ v.fuente_id }} · {{ v.version_fuente }}</p>
                    <p>{{ date(v.importado_en) }} · {{ v.servicios }} servicios · {{ v.referencias }} referencias</p>
                    <p>Archivo: {{ v.archivo }}</p><B compact variant="secondary"
                                                      @click="filtros.version=String(v.id);filtrar();historial=false">Consultar
                        esta versión</B></article>
                <PaginacionReferencias :pagina="datos.historial" etiqueta="importaciones" @navigate="navegar"/>
            </div>
            <template #footer><B variant="secondary" @click="historial=false">Cerrar</B></template>
        </SidePanel>

        <SidePanel v-model="detalleAbierto" title="Referencia y comparación">
            <div class="referencias-panel">
                <p v-if="leyendo" role="status">Cargando referencia…</p>
                <p v-if="error" class="notice error-referencias" role="alert">{{ error }}</p>
                <template v-if="detalle&&!leyendo"><h2>{{ detalle.nombre }}</h2>
                    <p>{{ detalle.categoria }} · {{ unidad(detalle.unidad_cobro) }}</p>
                    <section class="referencias-contexto"><h3>Descripción original</h3>
                        <p class="texto-original">{{ detalle.descripcion_original }}</p>
                        <p v-if="detalle.observaciones">{{ detalle.observaciones }}</p></section>
                    <section v-for="p in detalle.precios" :key="p.id" class="referencia-preview"><h3>
                        {{ segmentos.find(s => s.value === p.segmento)?.label }}</h3>
                        <ValorReferencia :precio="p"/>
                        <p>{{ p.procedencia.evidencia }}</p>
                        <p v-if="p.tipo_cambio">Tipo de cambio
                            {{ p.tipo_cambio_asumido ? 'histórico supuesto' : 'declarado' }}:
                            {{ money(p.tipo_cambio, 'ARS') }} por USD.</p>
                        <p v-if="p.procedencia.observaciones">{{ p.procedencia.observaciones }}</p>
                        <a v-if="p.procedencia.fuente_url" :href="p.procedencia.fuente_url" rel="noopener noreferrer"
                           target="_blank">Fuente aportada</a>
                        <p>Vigencia: {{ p.fecha_vigencia ? date(p.fecha_vigencia) : 'No informada' }}</p></section>
                    <section class="referencias-contexto"><h3>Procedencia de la importación</h3>
                        <p>{{ detalle.importacion.fuente.nombre }} · {{ detalle.importacion.version_fuente }}</p>
                        <p>Importada el {{ date(detalle.importacion.importado_en) }}</p>
                        <p>{{ detalle.importacion.fuente.observaciones }}</p></section>
                    <h3>Comparación con el catálogo propio</h3>
                    <p>Se comparan únicamente correspondencias revisadas. La referencia y sus precios originales se
                        conservan.</p>
                    <article v-for="m in detalle.correspondencias" :key="m.id" class="referencia-preview"><p>
                        {{ m.justificacion }}</p>
                        <p>Unidad confirmada: {{
                                m.unidad_confirmada
                            }}{{
                                detalle.unidad_cobro === 'no_indicada' ? ' · declarada por Administración; no indicada en la fuente' : ''
                            }}</p>
                        <section v-for="c in m.comparaciones" :key="c.segmento" class="referencia-comparacion"><h4>
                            {{ c.destino }} · {{
                                segmentos.find(s => s.value === c.segmento)?.label ?? c.segmento
                            }}</h4>
                            <p>{{ c.descripcion_propia }}</p>
                            <p>{{ c.estado }}</p>
                            <dl>
                                <div>
                                    <dt>Referencia
                                        {{ c.equivalente_declarado ? '(equivalente aproximado declarado)' : '' }}
                                    </dt>
                                    <dd>{{
                                            c.precio_externo == null ? 'Sin equivalente comparable' : money(c.precio_externo, c.moneda)
                                        }}
                                    </dd>
                                </div>
                                <div>
                                    <dt>Precio propio</dt>
                                    <dd>{{ rango(c.precio_propio_min, c.precio_propio_max, c.moneda) }}</dd>
                                </div>
                                <div v-if="c.diferencia_min!=null">
                                    <dt>Diferencia monetaria</dt>
                                    <dd>{{ rango(c.diferencia_min, c.diferencia_max, c.moneda) }}</dd>
                                </div>
                                <div v-if="c.porcentaje_min!=null">
                                    <dt>Diferencia porcentual</dt>
                                    <dd>{{
                                            porcentaje(c.porcentaje_min)
                                        }}{{
                                            c.porcentaje_max !== c.porcentaje_min ? ' a ' + porcentaje(c.porcentaje_max) : ''
                                        }} %
                                    </dd>
                                </div>
                            </dl>
                        </section>
                        <B compact variant="secondary" @click="desvincular(m.id)">Desactivar correspondencia</B>
                    </article>
                    <form class="referencias-correspondencia" @submit.prevent="vincular"><h3>Registrar
                        correspondencia</h3>
                        <p>No se proponen vínculos por coincidencia de nombres.</p>
                        <p v-for="(e,key) in formulario.errors" :key="key" class="notice error-referencias"
                           role="alert">{{ e }}</p>
                        <F v-model="formulario.destino_tipo" :options="[{value:'servicio',label:'Servicio'},{value:'adicional',label:'Adicional específico'},{value:'compartido',label:'Adicional compartido'}]" label="Tipo de concepto propio"
                           type="select"
                           @update:model-value="formulario.destino_id=''"/>
                        <F v-model="formulario.destino_id" :options="destinos" label="Concepto propio" required
                           type="select"/>
                        <F v-model="formulario.unidad_confirmada" hint="Si la fuente no indica unidad, la declaración es tuya y no modifica el dato original." label="Unidad revisada" maxlength="32"
                           placeholder="Por ejemplo: hora, mes o servicio"
                           required/>
                        <F v-model="formulario.justificacion" label="Justificación de alcance y unidad" maxlength="3000"
                           minlength="10" required type="textarea"/>
                        <label class="referencias-checkbox"><input v-model="formulario.alcance_confirmado"
                                                                   required type="checkbox">Revisé y confirmé que el
                            alcance y la unidad permiten esta comparación.</label>
                        <B :disabled="formulario.processing" compact type="submit">Guardar correspondencia</B>
                    </form>
                </template>
            </div>
            <template #footer><B variant="secondary" @click="detalleAbierto=false">Cerrar</B></template>
        </SidePanel>
    </section>
</template>

<style scoped>
/* La tabla usa el patrón administrativo; en anchos intermedios y móviles se muestran tarjetas sin comprimir precios. */
.referencias-view {
    display: grid;
    gap: 18px;
    min-width: 0;
}

.referencias-toolbar, .referencias-toolbar > div, .referencias-acciones {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.referencias-toolbar {
    justify-content: space-between;
}

.referencias-toolbar p {
    margin: 0;
    color: #446075;
}

.referencias-filtros {
    display: grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap: 14px;
    padding: 18px;
}

.referencias-filtros :deep(.field) {
    min-width: 0;
    margin: 0;
}

.referencias-filtros .referencias-acciones {
    grid-column: 1/-1;
}

.referencias-tabla table {
    width: 100%;
    table-layout: fixed;
    font-size: .82rem;
}

.referencias-view .referencias-tabla td, .referencias-view .referencias-tabla th {
    padding: 14px 10px;
    white-space: normal;
    overflow-wrap: anywhere;
}

.referencias-tabla th:first-child {
    width: 28%;
}

.referencias-tabla th:nth-child(2) {
    width: 18%;
}

.referencias-tabla th:last-child {
    width: 66px;
}

.referencias-tabla td > small {
    display: block;
    color: #446075;
    margin-top: 6px;
}

.referencia-nombre {
    font: inherit;
    text-align: left;
    color: #153b64;
    font-weight: 700;
    cursor: pointer;
}

.referencia-nombre:focus-visible {
    outline: 2px solid #1f6f7f;
    outline-offset: 4px;
}

.referencias-tarjetas {
    display: none;
}

.referencia-tarjeta {
    display: grid;
    gap: 12px;
    padding: 20px;
    min-width: 0;
}

.referencia-tarjeta h2 {
    margin: 0;
}

.referencia-tarjeta p {
    color: #446075;
    margin: 0;
}

.referencia-tarjeta dl {
    margin: 0;
    display: grid;
    gap: 12px;
}

.referencia-tarjeta dl > div {
    display: grid;
    grid-template-columns:90px minmax(0, 1fr);
    gap: 12px;
}

.referencia-tarjeta dd {
    margin: 0;
}

.referencias-pie {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}

/* Los paneles comparten encabezado y pie fijos; el cuerpo tiene una sola columna y scroll independiente. */
.referencias-panel {
    display: grid;
    gap: 16px;
    min-width: 0;
    padding: 20px 24px;
}

.referencias-panel h2, .referencias-panel h3, .referencias-panel h4 {
    color: #153b64;
    margin: 0;
}

.referencias-panel h2 {
    font-size: 1.3rem;
}

.referencias-panel h3 {
    font-size: 1.05rem;
}

.referencias-panel p {
    color: #446075;
    margin: 0;
    overflow-wrap: anywhere;
}

.referencias-panel a {
    color: #1f6f7f;
    text-decoration: underline;
}

.referencias-contexto {
    display: grid;
    gap: 8px;
    background: #f5f9fa;
    padding: 14px;
    border-left: 3px solid #2db3a3;
    border-radius: 8px;
    min-width: 0;
}

.referencia-preview {
    display: grid;
    gap: 8px;
    padding: 14px;
    border: 1px solid #1f6f7f30;
    border-radius: 10px;
    min-width: 0;
    overflow-wrap: anywhere;
}

.referencia-ayuda {
    font-size: .8rem;
}

.archivo-label {
    font-size: .875rem;
    font-weight: 700;
    color: #153b64;
}

.archivo-referencias {
    width: 100%;
    min-width: 0;
    padding: 10px;
    font: inherit;
    font-size: .875rem;
}

.referencias-checkbox {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    color: #153b64;
    font-size: .875rem;
}

.referencias-checkbox input {
    width: 18px;
    height: 18px;
    min-height: 18px;
    flex: 0 0 18px;
    margin: 3px 0 0;
}

.referencias-errores {
    list-style: none;
    padding: 0;
    display: grid;
    gap: 12px;
    margin: 0;
}

.referencias-errores li {
    border-left: 3px solid #a13b42;
    padding: 10px;
    background: #fff5f5;
    color: #a13b42;
}

.error-referencias {
    border-left-color: #a13b42;
    color: #a13b42 !important;
}

.texto-original {
    white-space: pre-wrap;
}

.referencias-correspondencia {
    display: grid;
    gap: 14px;
    border-top: 1px solid #1f6f7f30;
    padding-top: 16px;
}

.referencias-correspondencia :deep(.field) {
    margin: 0;
    min-width: 0;
}

.referencia-comparacion {
    display: grid;
    gap: 8px;
    padding: 12px 0;
    border-bottom: 1px solid #1f6f7f30;
}

.referencia-comparacion dl {
    margin: 0;
    display: grid;
    gap: 8px;
}

.referencia-comparacion dl > div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    color: #446075;
}

.referencia-comparacion dd {
    margin: 0;
    font-weight: 700;
}

@media (max-width: 1199px) {
    .referencias-tabla {
        display: none;
    }

    .referencias-tarjetas {
        display: grid;
        gap: 14px;
    }
}

@media (max-width: 560px) {
    .referencias-filtros {
        grid-template-columns:minmax(0, 1fr);
    }

    .referencias-panel {
        padding: 16px;
    }

    .referencias-toolbar > div {
        width: 100%;
    }

    .referencias-toolbar > div > * {
        flex: 1 1 auto;
    }

    .referencia-tarjeta dl > div {
        grid-template-columns:75px minmax(0, 1fr);
    }
}
</style>
