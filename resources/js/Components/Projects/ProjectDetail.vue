<script setup>
import {computed, ref} from 'vue';
import B from '../UI/AppButton.vue';
import T from '../UI/PageTitle.vue';
import S from '../UI/StatusBadge.vue';
import I from '../UI/AppIcon.vue';
import ProjectUpdate from './ProjectUpdate.vue';
import PublicacionProyecto from './PublicacionProyecto.vue';
import F from '../UI/FormField.vue';
import PagoProyecto from './PagoProyecto.vue';
import AsignacionProyecto from './AsignacionProyecto.vue';
import ListaTareasProyecto from './ListaTareasProyecto.vue';
import EntregasProyecto from './EntregasProyecto.vue';
import HistorialPresupuesto from '../Presupuestos/HistorialPresupuesto.vue';
import {date, money} from '../../support/formatters';

// El presupuesto y el historial llegan filtrados por la cuenta; el cliente consulta el seguimiento.
const props = defineProps({data: Object});
const project = computed(() => props.data.selected ?? {});
const budget = computed(() => props.data.quotes?.find(item => item.id === project.value.accepted_budget_version_id));
// Cada pago recupera el hito y el vencimiento acordados en el presupuesto aceptado.
const cuotasPorConcepto = computed(() => Object.fromEntries((budget.value?.plan_pago?.cuotas ?? []).map(cuota => [cuota.concepto, cuota])));
const listadoProyectos = computed(() => props.data.area === 'profesional' ? '/profesional/proyectos' : '/gestion/proyectos');
// La entrega y los pagos describen etapas distintas y se resumen por separado en el proyecto.
const entregaRealizada = computed(() => project.value.status === 'completed');
const pagosPosteriores = computed(() => props.data.pagos?.filter(pago => pago.concepto !== 'sena') ?? []);
const pagoPosteriorPendiente = computed(() => pagosPosteriores.value.find(pago => pago.estado !== 'confirmado'));
const cantidadPagosPendientes = computed(() => pagosPosteriores.value.filter(pago => pago.estado !== 'confirmado').length);
const estadoPagosPosteriores = computed(() => {
    if (!pagosPosteriores.value.length) return '';
    if (!pagoPosteriorPendiente.value) return 'Pagos confirmados';
    return pagoPosteriorPendiente.value.estado === 'en_revision' ? 'Comprobante en revisión'
        : pagoPosteriorPendiente.value.estado === 'observado' ? 'Requiere corrección'
            : `${cantidadPagosPendientes.value} ${cantidadPagosPendientes.value === 1 ? 'pago pendiente' : 'pagos pendientes'}`;
});
const puedeEditarTareas = computed(() => props.data.area === 'gestion'
    || (props.data.area === 'profesional' && props.data.puedeEditarTareas === true
        && project.value.status !== 'completed' && project.value.status !== 'cancelled'));
// Gestión reutiliza el formulario de seguimiento desde el detalle del proyecto.
const updating = ref(false);
const publicando = ref(null);
const filtroPublicaciones = ref('todas');
// El resumen toma la última comunicación pública; filtrar la lista nunca altera el dato del proyecto.
const ultimaPublica = computed(() => project.value.updates?.find(update => update.publication_type !== 'internal_note' && update.notes));
const publicaciones = computed(() => (project.value.updates ?? []).filter(update => filtroPublicaciones.value === 'todas'
    || update.publication_type === filtroPublicaciones.value));
const puedePublicar = computed(() => !props.data.preview && (props.data.area === 'gestion'
    || (props.data.area === 'profesional' && props.data.puedeEditarTareas === true)));
const puedeAnotar = computed(() => !props.data.preview && ['gestion', 'profesional'].includes(props.data.area));
const guidance = computed(() => ({
    pending: ['Coordinación del inicio', 'El presupuesto fue aceptado. synaux coordinará el inicio y registrará los próximos pasos.'],
    in_progress: ['Proyecto en desarrollo', 'Consultá los avances registrados y las próximas tareas acordadas.'],
    completed: ['Proyecto completado', 'El trabajo figura como completado. Conservás el presupuesto y el historial para consultarlos.'],
    cancelled: ['Proyecto cancelado', 'El proyecto figura como cancelado. Podés consultar el seguimiento y las condiciones del presupuesto aceptado.'],
}[project.value.status] ?? ['Seguimiento del proyecto', 'Consultá el estado y las actualizaciones del proyecto.']));
</script>

<template>
    <!-- Las vistas internas usan la misma escala tipográfica y espaciado del panel. -->
    <section :class="{ 'workspace-view': ['cliente', 'gestion', 'profesional'].includes(data.area) }" class="page shell">
        <div class="project-detail">
            <!-- Gestión entra desde su listado y permanece en el seguimiento; el regreso queda para el área profesional. -->
            <B v-if="data.area === 'profesional'" :href="listadoProyectos"
               variant="ghost">← Volver a proyectos</B>
            <T :eyebrow="data.area === 'cliente' ? undefined : 'PRY-' + project.id + ' · Proyecto'"
               :title="project.title">
                <div class="button-row">
                    <S :status="project.status"/>
                    <B v-if="data.area === 'gestion' && (data.auth?.puede_gestionar ?? data.auth?.is_admin) && !data.preview"
                       @click="updating = true">Actualizar avance</B>
                </div>
            </T>
            <v-card v-if="data.pagos?.length" class="card cierre-proyecto">
                <div><span class="eyebrow">ENTREGA</span><strong>{{
                        entregaRealizada ? 'Trabajo completado' : 'En curso'
                    }}</strong></div>
                <div v-if="estadoPagosPosteriores"><span
                    class="eyebrow">PAGOS RESTANTES</span><strong>{{ estadoPagosPosteriores }}</strong></div>
            </v-card>
            <div class="project-guidance"><I :name="project.status === 'completed' ? 'check' : 'folder'"/>
                <div><strong>{{ guidance[0] }}</strong>
                    <p>{{ guidance[1] }}</p></div>
            </div>
            <div class="project-grid">
                <div class="project-main">
                    <AsignacionProyecto v-if="data.asignacion" :asignacion="data.asignacion" :proyecto-id="project.id"
                                        :usuario-id="data.auth?.id"/>
                    <ListaTareasProyecto :colaborador="data.area === 'profesional' && data.puedeEditarTareas !== true" :editable="puedeEditarTareas && ['pending', 'in_progress'].includes(project.status)" :estado="project.status"
                                         :integrantes="data.integrantesTareas ?? []"
                                         :proyecto-id="project.id" :tareas="data.tareas ?? []"
                                         :usuario-id="data.auth?.id"/>
                    <EntregasProyecto :proyecto-id="project.id" :entregas="data.entregas ?? []"
                                      :editable="data.puedeEditarEntregas === true && !data.preview"/>
                    <v-card class="card">
                        <h2>Avance del proyecto</h2>
                        <div class="section-head"><span>Progreso informado</span><strong
                            class="project-percent">{{ project.progress }}%</strong></div>
                        <progress :value="project.progress" aria-label="Avance del proyecto" max="100"/>
                        <dl class="data-list">
                            <div>
                                <dt>Proyecto creado</dt>
                                <dd>{{ date(project.created_at) }}</dd>
                            </div>
                            <div>
                                <dt>Inicio</dt>
                                <dd>{{ project.start_date ? date(project.start_date) : 'A coordinar' }}</dd>
                            </div>
                            <div>
                                <dt>Fecha de cierre</dt>
                                <dd>{{ project.end_date ? date(project.end_date) : 'Sin registrar' }}</dd>
                            </div>
                        </dl>
                        <h3>Última actualización</h3>
                        <p class="preserve-lines">
                            {{ project.notes || 'Todavía no hay una actualización registrada por synaux.' }}</p>
                        <p v-if="ultimaPublica" class="project-help">Registrada el
                            {{ date(ultimaPublica.created_at) }}</p>
                    </v-card>
                    <v-card v-if="data.pagos?.length" class="card pagos-proyecto">
                        <h2>Pagos del proyecto</h2>
                        <div v-if="budget?.plan_pago?.instrucciones">
                            <h3>Datos para la transferencia</h3>
                            <p class="preserve-lines">{{ budget.plan_pago.instrucciones }}</p>
                        </div>
                        <PagoProyecto v-for="pago in data.pagos" :key="pago.id" :cuota="cuotasPorConcepto[pago.concepto]"
                                      :moneda="budget.currency_code"
                                      :pago="pago" :proyecto-id="project.id"
                                      :puede-presentar="data.puedePresentarComprobante"
                                      :puede-revisar="data.puedeRevisarComprobante"/>
                    </v-card>
                    <v-card class="card next-steps"><p class="eyebrow">Qué sigue</p>
                        <h2>Próximos pasos</h2>
                        <p class="preserve-lines">{{
                                project.next_steps || (project.status === 'completed' ? 'El proyecto está completado. Consultá la última actualización para conocer el cierre.' : project.status === 'cancelled' ? 'No hay próximas tareas registradas para este proyecto.' : 'synaux registrará acá las próximas tareas y lo que necesite de tu parte.')
                            }}</p></v-card>
                    <v-card class="card">
                        <div class="history-heading">
                            <h2>Comunicación del proyecto</h2>
                            <div class="button-row">
                                <B v-if="puedeAnotar" compact variant="secondary" @click="publicando = 'internal_note'">Nueva nota interna</B>
                                <B v-if="puedePublicar" compact @click="publicando = 'client_update'">Actualizar al cliente</B>
                            </div>
                        </div>
                        <p class="project-help">Cada actualización conserva el estado y el avance informado en ese
                            momento.</p>
                        <F v-if="project.updates?.length && data.area !== 'cliente'" v-model="filtroPublicaciones"
                           label="Mostrar" type="select" :mostrar-opcion-vacia="false"
                           :options="[{value:'todas',label:'Todas'}, {value:'client_update',label:'Actualizaciones para el cliente'}, {value:'internal_note',label:'Notas internas'}]"/>
                        <ol v-if="publicaciones.length" class="project-history">
                            <li v-for="update in publicaciones" :key="update.id" :class="{'publicacion-interna': update.publication_type === 'internal_note'}">
                                <div class="history-heading">
                                    <span class="publicacion-tipo"><I :name="update.publication_type === 'internal_note' ? 'edit' : 'share'"/>
                                        {{ update.publication_type === 'internal_note' ? 'Nota interna' : 'Actualización para el cliente' }}
                                    </span>
                                    <small>{{ date(update.created_at) }} · {{ update.author_name || 'Autor anterior' }}</small>
                                </div>
                                <div class="history-heading"><strong>{{
                                        update.progress
                                    }}%</strong><S :status="update.status"/></div>
                                <p v-if="update.notes" class="preserve-lines">{{ update.notes }}</p>
                                <div v-if="update.next_steps"><strong>Próximos pasos</strong>
                                    <p class="preserve-lines">{{ update.next_steps }}</p></div>
                                <p v-if="!update.notes && !update.next_steps">Se actualizaron los datos de seguimiento
                                    del proyecto.</p><small v-if="update.start_date || update.end_date">Inicio:
                                {{ date(update.start_date) }} · Cierre:
                                {{ update.end_date ? date(update.end_date) : 'Sin registrar' }}</small></li>
                        </ol>
                        <p v-else>{{ project.updates?.length ? 'No hay publicaciones de este tipo.' : 'Todavía no hay publicaciones guardadas en el historial.' }}</p>
                    </v-card>
                </div>
                <aside>
                    <v-card v-if="data.alcanceAsignado" class="card project-budget">
                        <h2>Alcance acordado</h2>
                        <p>Entrega estimada: {{ data.alcanceAsignado.entrega }} días desde el inicio acordado.</p>
                        <h3>Entregables</h3>
                        <ul>
                            <li v-for="(item, indice) in data.alcanceAsignado.entregables" :key="indice">
                                {{ item.description }} <strong>× {{ item.quantity }}</strong>
                            </li>
                        </ul>
                    </v-card>
                    <v-card v-else class="card project-budget"><p class="eyebrow">Condiciones acordadas</p>
                        <h2>Presupuesto aceptado</h2>
                        <template v-if="budget"><p>PRE-{{ budget.budget_id }} · Versión {{ budget.version_number }}</p>
                            <strong class="project-total">{{ money(budget.total, budget.currency_code) }}</strong>
                            <p>Entrega estimada: {{ budget.estimated_delivery_days }} días desde el inicio acordado.</p>
                            <h3>Servicios incluidos</h3>
                            <ul>
                                <li v-for="(item, index) in budget.items" :key="index">{{ item.description }} <strong>×
                                    {{ item.quantity }}</strong></li>
                            </ul>
                        </template>
                        <p>El proyecto conserva la versión y las condiciones que aceptaste.</p>
                        <div class="button-stack"><B
                            :href="data.preview ? '/prototipo/presupuesto-aceptado' : '/presupuestos/' + project.accepted_budget_version_id"
                            variant="secondary">Consultar presupuesto</B><B v-if="!data.preview"
                                                                            :href="'/presupuestos/' + project.accepted_budget_version_id + '/pdf'"
                                                                            variant="secondary">Descargar presupuesto
                            PDF</B></div>
                        <HistorialPresupuesto v-if="data.historialPresupuestos?.length" :versiones="data.historialPresupuestos"
                                              class="historial-del-proyecto"
                                              titulo="Historial del presupuesto"/>
                    </v-card>
                </aside>
            </div>
        </div>
        <ProjectUpdate v-if="updating"
                       :project="{...project, pagos: data.pagos, tareas: data.tareas ?? [], responsableAsignado: data.responsableAsignado}"
                       @close="updating = false"/>
        <PublicacionProyecto v-if="publicando" :proyecto-id="project.id" :tipo="publicando"
                             @close="publicando = null"/>
    </section>
</template>

<style scoped>
/* El seguimiento y las condiciones mantienen columnas amplias y la escala tipográfica del panel. */
.historial-del-proyecto {
    margin-top: 16px;
}

.pagos-proyecto {
    display: grid;
    gap: 12px;
}

.cierre-proyecto {
    display: flex;
    flex-wrap: wrap;
    gap: 20px 36px;
}

.cierre-proyecto > div {
    display: grid;
    gap: 4px;
}

.cierre-proyecto strong {
    color: #153b64;
}

.cierre-proyecto .eyebrow {
    margin: 0;
}

.pagos-proyecto h3 {
    font-size: .95rem;
}

.project-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}

.project-grid > *, .project-main {
    min-width: 0;
}

.project-main {
    display: grid;
    gap: 24px;
}

.project-grid aside {
    position: sticky;
    top: calc(var(--navbar-height, 76px) + var(--workspace-bar-height, 0px) + 16px);
}

.project-detail h2 {
    font-size: 1.35rem;
    font-weight: 700;
}

.project-detail h3 {
    font-size: 1rem;
    font-weight: 700;
    margin-top: 22px;
}

.project-guidance {
    display: flex;
    gap: 14px;
    padding: 20px;
    border: 1px solid #1f6f7f33;
    background: #f5f9fa;
    border-radius: 14px;
    margin: 24px 0;
}

.project-guidance .icon {
    width: 26px;
    height: 26px;
    flex: 0 0 26px;
    color: #1f6f7f;
}

.project-guidance strong {
    font-size: 1rem;
}

.project-guidance p {
    margin: 6px 0 0;
}

.project-percent {
    font-size: 1.5rem;
    font-family: 'Space Grotesk', sans-serif;
}

.project-detail progress {
    width: 100%;
    height: 14px;
}

.project-help {
    font-size: .9rem;
    color: #446075;
}

.next-steps {
    background: #f5f9fa;
}

.project-history {
    padding: 0;
    list-style: none;
    margin: 20px 0 0;
}

.project-history li {
    border-left: 3px solid #2db3a3;
    padding: 0 0 22px 18px;
    margin-top: 20px;
    overflow-wrap: anywhere;
}

/* La nota del equipo se reconoce por su etiqueta y el acento azul ya usado en la vista. */
.project-history li.publicacion-interna {
    border-left-color: #153b64;
}

.publicacion-tipo {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #153b64;
    font-weight: 700;
}

.publicacion-tipo .icon {
    width: 17px;
    height: 17px;
}

.history-heading {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.project-history small {
    color: #446075;
}

.project-total {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.5rem;
    overflow-wrap: anywhere;
}

.project-budget ul {
    padding-left: 18px;
    margin-bottom: 20px;
}

.project-budget li {
    margin: 12px 0;
    overflow-wrap: anywhere;
    white-space: pre-line;
}

@media (max-width: 900px) {
    .historial-del-proyecto {
        margin-top: 16px;
    }

    .pagos-proyecto {
        display: grid;
        gap: 12px;
    }

    .cierre-proyecto {
        display: flex;
        flex-wrap: wrap;
        gap: 20px 36px;
    }

    .cierre-proyecto > div {
        display: grid;
        gap: 4px;
    }

    .cierre-proyecto strong {
        color: #153b64;
    }

    .cierre-proyecto .eyebrow {
        margin: 0;
    }

    .pagos-proyecto h3 {
        font-size: .95rem;
    }

    .project-grid {
        grid-template-columns: 1fr;
    }

    .project-grid aside {
        position: static;
    }
}
</style>
