<script setup>
import {router, useForm} from '@inertiajs/vue3';
import {computed, onMounted, onUnmounted, ref} from 'vue';
import {VAvatar, VChip, VImg} from 'vuetify/components';
import B from '../UI/AppButton.vue';
import CampoFecha from '../UI/CampoFecha.vue';
import F from '../UI/FormField.vue';
import I from '../UI/AppIcon.vue';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';
import {date} from '../../support/formatters';
import {hoyProyecto, organizarTareas, tareaVencida} from '../../support/organizarTareasProyecto';

// Los permisos visibles se reciben del proyecto y el servidor los comprueba de nuevo en cada acción.
const props = defineProps({
    proyectoId: Number, tareas: Array, editable: Boolean, estado: String,
    integrantes: Array, usuarioId: Number, colaborador: Boolean
});
const etapas = ['Planificación', 'Diseño', 'Desarrollo', 'Revisión', 'Entrega', 'Ejecución', 'Otros'];
const nueva = useForm({title: '', etapa: 'Desarrollo', assigned_to: '', priority: 'media', due_date: ''});
const edicion = useForm({title: '', etapa: 'Desarrollo', assigned_to: '', priority: 'media', due_date: ''});
const editando = ref(null);
const filtroResponsable = ref('todos');
const filtroEstado = ref('todos');
const filtroPrioridad = ref('todas');
const filtroVencimiento = ref('todos');
const orden = ref('original');
const hoy = ref(hoyProyecto());
let reloj;
onMounted(() => {
    reloj = window.setInterval(() => {
        hoy.value = hoyProyecto();
    }, 60_000);
});
onUnmounted(() => window.clearInterval(reloj));
const opcionesEtapas = etapas.map(etapa => ({value: etapa, label: etapa}));
const opcionesPrioridad = [{value: 'baja', label: 'Baja'}, {value: 'media', label: 'Media'}, {
    value: 'alta',
    label: 'Alta'
}];
const opcionesResponsables = computed(() => [{value: '', label: 'Sin asignar'},
    ...(props.integrantes ?? []).map(persona => ({value: persona.id, label: persona.name}))]);
const opcionesFiltro = computed(() => {
    // Las tareas terminadas pueden conservar responsables que ya salieron del equipo activo.
    const personas = new Map((props.tareas ?? []).filter(tarea => tarea.assigned_to)
        .map(tarea => [String(tarea.assigned_to), tarea.responsable_nombre || 'Cuenta anterior']));
    return [{value: 'todos', label: 'Todos'},
        {value: 'sin_asignar', label: 'Sin asignar'},
        ...(props.usuarioId ? [{value: 'propias', label: 'Mis tareas'}] : []),
        ...Array.from(personas, ([value, label]) => ({value, label}))];
});
// Los filtros y órdenes trabajan sobre una copia; el orden original se recupera sin escribir en la base.
const tareasFiltradas = computed(() => organizarTareas(props.tareas ?? [], {
    responsable: filtroResponsable.value, estado: filtroEstado.value,
    prioridad: filtroPrioridad.value, vencimiento: filtroVencimiento.value,
    orden: orden.value, usuarioId: props.usuarioId, hoy: hoy.value,
}));
const tareasPorEtapa = computed(() => orden.value === 'original'
    ? etapas.map(etapa => ({
        etapa,
        tareas: tareasFiltradas.value.filter(tarea => (tarea.etapa || 'Ejecución') === etapa)
    }))
        .filter(grupo => grupo.tareas.length)
    : [{
        etapa: orden.value === 'prioridad' ? 'Ordenadas por prioridad' : 'Ordenadas por fecha límite',
        tareas: tareasFiltradas.value
    }]);
const tareasCompletadas = computed(() => props.tareas.filter(tarea => Boolean(tarea.completed)).length);
const porcentaje = computed(() => props.tareas.length
    ? Math.round(tareasCompletadas.value * 100 / props.tareas.length) : 0);
const tareaEstadoNoIniciado = computed(() => props.estado !== 'in_progress');

// Una tarea nueva puede quedar sin responsable hasta distribuir el trabajo.
function agregar() {
    nueva.post('/proyectos/' + props.proyectoId + '/tareas', {
        preserveScroll: true,
        onSuccess: () => nueva.reset(),
    });
}

function abrirEdicion(tarea) {
    editando.value = tarea.id;
    edicion.clearErrors();
    edicion.title = tarea.title;
    edicion.etapa = tarea.etapa;
    edicion.assigned_to = tarea.assigned_to ?? '';
    edicion.priority = tarea.priority || 'media';
    edicion.due_date = tarea.due_date || '';
}

function guardarEdicion(tarea) {
    edicion.put(`/proyectos/${props.proyectoId}/tareas/${tarea.id}`, {
        preserveScroll: true, onSuccess: () => {
            editando.value = null;
        },
    });
}

// Un colaborador puede marcar solamente sus propias tareas durante la ejecución.
function puedeCambiarEstado(tarea) {
    return props.estado === 'in_progress' && (props.editable
        || (props.colaborador && Number(tarea.assigned_to) === Number(props.usuarioId)));
}

function cambiar(tarea) {
    router.patch('/proyectos/' + props.proyectoId + '/tareas/' + tarea.id, {}, {preserveScroll: true});
}

async function eliminar(tarea) {
    await confirmarAccionConfiguracion({
        titulo: '¿Eliminar esta tarea?',
        detalle: 'Desaparecerá del checklist. Su historial de asignación se conservará.',
        accion: 'Eliminar tarea',
        ejecutar: () => new Promise(resolve => router.delete(`/proyectos/${props.proyectoId}/tareas/${tarea.id}`, {
            preserveScroll: true, onSuccess: () => resolve(true),
            onError: errores => resolve(Object.values(errores)[0] || 'No se pudo eliminar.'),
        })),
    });
}

const iniciales = nombre => String(nombre || '').split(/\s+/).slice(0, 2).map(parte => parte[0] || '').join('').toUpperCase();
</script>

<template>
    <v-card class="card tareas-proyecto">
        <div class="tareas-titulo">
            <div><p class="eyebrow">PLAN DE TRABAJO</p>
                <h2>Checklist del proyecto</h2>
                <p class="ayuda-tareas">El avance se calcula según las tareas completadas.</p></div>
            <strong v-if="tareas.length" class="resumen-checklist">{{ tareasCompletadas }}/{{ tareas.length }} ·
                {{ porcentaje }}%</strong>
        </div>
        <div v-if="tareas.length" :aria-label="`Checklist completado: ${porcentaje}%`" :aria-valuenow="porcentaje" aria-valuemax="100"
             aria-valuemin="0" class="avance-checklist" role="progressbar">
            <span :style="{width: porcentaje + '%'}"></span>
        </div>
        <div v-if="tareas.length" class="filtros-tareas">
            <F v-model="filtroResponsable" :mostrar-opcion-vacia="false" :options="opcionesFiltro" label="Responsable"
               type="select"/>
            <F v-model="filtroEstado" :mostrar-opcion-vacia="false" :options="[{value: 'todos', label: 'Todas'}, {value: 'pendientes', label: 'Pendientes'}, {value: 'completadas', label: 'Completadas'}]" label="Estado"
               type="select"/>
            <F v-model="filtroPrioridad" :mostrar-opcion-vacia="false" :options="[{value: 'todas', label: 'Todas'}, ...opcionesPrioridad]" label="Prioridad"
               type="select"/>
            <F v-model="filtroVencimiento" :mostrar-opcion-vacia="false" :options="[{value: 'todos', label: 'Todos'}, {value: 'vencidas', label: 'Vencidas'},
                 {value: 'hoy', label: 'Vencen hoy'}, {value: 'proximas', label: 'Próximas'},
                 {value: 'con_fecha', label: 'Con fecha'}, {value: 'sin_fecha', label: 'Sin fecha'}]" label="Vencimiento"
               type="select"/>
            <F v-model="orden" :mostrar-opcion-vacia="false" :options="[{value: 'original', label: 'Orden original'}, {value: 'prioridad', label: 'Prioridad alta primero'},
                 {value: 'fecha', label: 'Fecha más próxima'}]" label="Ordenar"
               type="select"/>
        </div>
        <div v-if="tareasFiltradas.length" class="grupos-tareas">
            <section v-for="grupo in tareasPorEtapa" :key="grupo.etapa" class="grupo-tarea">
                <h3>{{ grupo.etapa }} <span>{{
                        grupo.tareas.filter(tarea => tarea.completed).length
                    }}/{{ grupo.tareas.length }}</span></h3>
                <ul class="lista-tareas">
                    <li v-for="tarea in grupo.tareas" :key="tarea.id">
                        <!-- El título y sus datos comparten columna; las acciones bajan juntas cuando falta espacio. -->
                        <div class="fila-tarea">
                            <div class="contenido-tarea">
                                <label class="titulo-tarea">
                                    <input :checked="Boolean(tarea.completed)" :disabled="!puedeCambiarEstado(tarea)"
                                           type="checkbox" @change="cambiar(tarea)"/>
                                    <span :class="{'tarea-completa': tarea.completed}">{{ tarea.title }}</span>
                                </label>
                                <div class="metadatos-tarea">
                                    <div class="responsable-tarea">
                                        <template v-if="tarea.assigned_to">
                                            <v-avatar :aria-label="`Responsable: ${tarea.responsable_nombre}`" color="primary"
                                                      size="28">
                                                <v-img v-if="tarea.responsable_foto" :alt="tarea.responsable_nombre"
                                                       :src="tarea.responsable_foto"/>
                                                <span v-else>{{ iniciales(tarea.responsable_nombre) }}</span>
                                            </v-avatar>
                                            <span>{{ tarea.responsable_nombre || 'Cuenta anterior' }}</span>
                                            <strong v-if="Number(tarea.assigned_to) === Number(usuarioId)">Mi tarea</strong>
                                        </template>
                                        <span v-else class="sin-responsable">Sin asignar</span>
                                        <small v-if="tarea.completed && tarea.completada_por">Completada por {{
                                                tarea.completada_por
                                            }}</small>
                                    </div>
                                    <div class="datos-tarea">
                                        <VChip :color="tarea.priority === 'alta' ? 'error' : tarea.priority === 'baja' ? 'secondary' : 'primary'" size="small"
                                               variant="tonal">
                                            {{
                                                opcionesPrioridad.find(opcion => opcion.value === (tarea.priority || 'media'))?.label || 'Media'
                                            }}
                                        </VChip>
                                        <span v-if="tarea.due_date" :class="{'fecha-vencida': tareaVencida(tarea, hoy)}"
                                              class="fecha-tarea">
                                            <I name="clock"/> {{
                                                tareaVencida(tarea, hoy) ? 'Vencida' : 'Límite'
                                            }}: {{ date(tarea.due_date) }}
                                        </span>
                                        <span v-else class="fecha-tarea">Sin fecha límite</span>
                                        <small v-if="tarea.completed && tarea.completed_at">Finalizada el
                                            {{ date(tarea.completed_at) }}</small>
                                        <small v-if="orden !== 'original'">{{ tarea.etapa || 'Ejecución' }}</small>
                                    </div>
                                </div>
                            </div>
                            <div v-if="editable" class="acciones-tarea">
                                <B compact variant="secondary" @click="abrirEdicion(tarea)">Editar</B>
                                <B compact variant="neutro" @click="eliminar(tarea)">Eliminar</B>
                            </div>
                        </div>
                        <details v-if="tarea.historial_asignaciones?.length > 1" class="historial-tarea">
                            <summary>Historial de responsables</summary>
                            <ul>
                                <li v-for="(cambio, indice) in tarea.historial_asignaciones" :key="indice">
                                    {{ cambio.previous_name || 'Sin asignar' }} →
                                    {{ cambio.assigned_name || 'Sin asignar' }}
                                </li>
                            </ul>
                        </details>
                        <form v-if="editable && editando === tarea.id" class="editar-tarea"
                              @submit.prevent="guardarEdicion(tarea)">
                            <F v-model="edicion.title" :error="edicion.errors.title" :maxlength="180" label="Tarea"
                               required/>
                            <F v-model="edicion.etapa" :error="edicion.errors.etapa" :options="opcionesEtapas" label="Etapa"
                               required type="select"/>
                            <F v-model="edicion.assigned_to" :error="edicion.errors.assigned_to" :mostrar-opcion-vacia="false"
                               :options="opcionesResponsables"
                               label="Responsable" type="select"/>
                            <F v-model="edicion.priority" :error="edicion.errors.priority" :mostrar-opcion-vacia="false" :options="opcionesPrioridad"
                               label="Prioridad" required type="select"/>
                            <CampoFecha v-model="edicion.due_date" :error="edicion.errors.due_date"
                                        label="Fecha límite (opcional)"/>
                            <div class="acciones-tarea"><B compact type="button" variant="secondary"
                                                           @click="editando = null">Cancelar</B>
                                <B :disabled="edicion.processing" compact type="submit">Guardar cambios</B></div>
                        </form>
                    </li>
                </ul>
            </section>
        </div>
        <p v-else class="ayuda-tareas">{{
                tareas.length ? 'No hay tareas para estos filtros.' : 'Todavía no hay tareas. Agregá las etapas y tareas acordadas para este proyecto.'
            }}</p>
        <p v-if="editable && tareaEstadoNoIniciado" class="ayuda-tareas">Podés preparar el checklist antes de iniciar.
            Las tareas se marcan al comenzar el trabajo.</p>
        <p v-else-if="editable" class="ayuda-tareas">El checklist se puede actualizar mientras el proyecto está en
            desarrollo.</p>
        <form v-if="editable" class="agregar-tarea" @submit.prevent="agregar">
            <F v-model="nueva.etapa" :error="nueva.errors.etapa" :options="opcionesEtapas" label="Etapa"
               required type="select"/>
            <F v-model="nueva.title" :error="nueva.errors.title" :maxlength="180"
               label="Nueva tarea" placeholder="Ej.: Aprobar el diseño de inicio" required/>
            <F v-model="nueva.assigned_to" :error="nueva.errors.assigned_to" :mostrar-opcion-vacia="false" :options="opcionesResponsables"
               label="Responsable" type="select"/>
            <F v-model="nueva.priority" :error="nueva.errors.priority" :mostrar-opcion-vacia="false" :options="opcionesPrioridad"
               label="Prioridad" required type="select"/>
            <CampoFecha v-model="nueva.due_date" :error="nueva.errors.due_date" label="Fecha límite (opcional)"/>
            <B :disabled="nueva.processing || !nueva.title.trim()" class="enviar-tarea" type="submit">Agregar tarea</B>
        </form>
    </v-card>
</template>

<style scoped>
/* La lista se ajusta al ancho de la tarjeta, incluso si la vista tiene una columna lateral. */
.tareas-proyecto {
    container: checklist / inline-size;
    display: grid;
    gap: 16px;
}

/* Los filtros ganan columnas cuando hay espacio para las opciones predefinidas de mayor longitud. */
.filtros-tareas {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 10px 12px;
}

/* El espacio entre campos lo define cada cuadrícula para alinear controles y errores por fila. */
.agregar-tarea, .editar-tarea {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    align-items: start;
}

.filtros-tareas > .field, .agregar-tarea > .field, .editar-tarea > .field {
    min-width: 0;
    margin-bottom: 0;
}

/* El botón principal y las acciones de edición quedan al final de sus respectivos formularios. */
.enviar-tarea {
    align-self: end;
}

.editar-tarea > .acciones-tarea {
    align-self: end;
}

/* La columna del título crece y los metadatos pueden pasar a la línea siguiente. */
.fila-tarea {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-items: start;
    gap: 10px 16px;
}

.contenido-tarea {
    display: grid;
    gap: 4px;
    overflow-wrap: anywhere;
}

.metadatos-tarea {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 12px;
}

.metadatos-tarea, .historial-tarea, .fila-tarea > .acciones-tarea {
    margin-inline-start: calc(var(--ancho-casilla-tarea) + var(--separacion-casilla-tarea));
}

.responsable-tarea, .acciones-tarea {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.responsable-tarea {
    color: #446075;
    font-size: .875rem;
}

.responsable-tarea strong {
    color: #1f6f7f;
}

.responsable-tarea :deep(.v-avatar) {
    font-size: .75rem;
    color: white;
}

.datos-tarea {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 12px;
    color: #446075;
    font-size: .875rem;
}

.fecha-tarea {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.fecha-tarea .icon {
    width: 16px;
    height: 16px;
}

.fecha-vencida {
    color: #a13b42;
    font-weight: 700;
}

.sin-responsable {
    font-style: italic;
}

.historial-tarea {
    color: #446075;
    font-size: .875rem;
}

.historial-tarea summary {
    cursor: pointer;
}

.historial-tarea ul {
    margin: 5px 0 0;
    padding-left: 18px;
    overflow-wrap: anywhere;
}

.editar-tarea {
    padding: 12px;
    border: 1px solid #d5e5e9;
    border-radius: 10px;
    background: white;
}

.tareas-titulo {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.tareas-titulo h2, .tareas-titulo p {
    margin: 0;
}

.tareas-titulo .ayuda-tareas {
    margin-top: 4px;
}

.resumen-checklist {
    flex: 0 0 auto;
    color: #153b64;
    font-variant-numeric: tabular-nums;
}

.avance-checklist {
    height: 9px;
    overflow: hidden;
    border-radius: 99px;
    background: #e5eef1;
}

.avance-checklist span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: #2db3a3;
    transition: width 180ms ease;
}

.grupos-tareas {
    display: grid;
    gap: 14px;
}

.grupo-tarea {
    padding: 14px 16px;
    border: 1px solid #d5e5e9;
    border-radius: 12px;
    background: #f5f9fa;
}

.grupo-tarea h3 {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 0 0 10px;
    color: #153b64;
    font-size: 1rem;
}

.grupo-tarea h3 span, .grupo-tarea li small {
    color: #446075;
    font-size: .875rem;
    font-weight: 500;
}

.lista-tareas {
    --ancho-casilla-tarea: 18px;
    --separacion-casilla-tarea: 10px;

    display: grid;
    gap: 10px;
    list-style: none;
    margin: 0;
    padding: 0;
}

/* La casilla nativa conserva su tamaño y deja al título todo el ancho libre de la fila. */
.titulo-tarea {
    display: grid;
    grid-template-columns: var(--ancho-casilla-tarea) minmax(0, 1fr);
    align-items: start;
    gap: var(--separacion-casilla-tarea);
    color: #153b64;
    font-weight: 700;
}

.lista-tareas > li {
    display: grid;
    gap: 8px;
}

.lista-tareas > li + li {
    border-block-start: 1px solid #d5e5e9;
    padding-block-start: 10px;
}

.titulo-tarea input {
    width: var(--ancho-casilla-tarea);
    height: var(--ancho-casilla-tarea);
    min-height: 0;
    margin: .15em 0 0;
    padding: 0;
    accent-color: #1f6f7f;
}

.tarea-completa {
    color: #446075;
    text-decoration: line-through;
}

.ayuda-tareas {
    margin: 0;
    color: #446075;
}

@media (prefers-reduced-motion: reduce) {
    .avance-checklist span {
        transition: none;
    }
}

/* Los filtros de estado y vencimiento reciben más ancho en la segunda columna. */
@container checklist (min-width: 19rem) {
    .filtros-tareas {
        grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
    }

    .filtros-tareas > :where(:last-child) {
        grid-column: 1 / -1;
    }
}

/* En ancho medio entran tres filtros arriba, las acciones junto al título y formularios de dos columnas. */
@container checklist (min-width: 33rem) {
    .filtros-tareas {
        grid-template-columns: repeat(6, minmax(0, 1fr));
    }

    .filtros-tareas > * {
        grid-column: span 2;
    }

    .filtros-tareas > :where(:nth-last-child(-n + 2)) {
        grid-column: span 3;
    }

    .fila-tarea {
        grid-template-columns: minmax(0, 1fr) auto;
    }

    .fila-tarea > .acciones-tarea {
        margin-inline-start: 0;
    }

    .agregar-tarea, .editar-tarea {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .enviar-tarea, .editar-tarea > .acciones-tarea {
        justify-self: end;
    }
}

/* En una fila, los filtros con opciones largas conservan un ancho mínimo para que se lean completas. */
@container checklist (min-width: 53rem) {
    .filtros-tareas {
        grid-template-columns: minmax(0, 1.3fr) minmax(10rem, 1fr) minmax(0, 1fr)
            minmax(9.25rem, 1.2fr) minmax(14rem, 1.5fr);
    }

    .filtros-tareas > * {
        grid-column: auto;
    }
}
</style>
