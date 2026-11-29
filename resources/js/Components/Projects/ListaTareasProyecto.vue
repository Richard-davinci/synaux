<script setup>
import {router, useForm} from '@inertiajs/vue3';
import {computed, ref} from 'vue';
import {VAvatar, VImg} from 'vuetify/components';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';

// Los permisos visibles se reciben del proyecto y el servidor los comprueba de nuevo en cada acción.
const props = defineProps({proyectoId: Number, tareas: Array, editable: Boolean, estado: String,
    integrantes: Array, usuarioId: Number, colaborador: Boolean});
const etapas = ['Planificación', 'Diseño', 'Desarrollo', 'Revisión', 'Entrega', 'Ejecución', 'Otros'];
const nueva = useForm({title: '', etapa: 'Desarrollo', assigned_to: ''});
const edicion = useForm({title: '', etapa: 'Desarrollo', assigned_to: ''});
const editando = ref(null);
const filtroResponsable = ref('todos');
const filtroEstado = ref('todos');
const opcionesEtapas = etapas.map(etapa => ({value: etapa, label: etapa}));
const opcionesResponsables = computed(() => [{value: '', label: 'Sin asignar'},
    ...(props.integrantes ?? []).map(persona => ({value: persona.id, label: persona.name}))]);
const opcionesFiltro = computed(() => {
    // Las tareas terminadas pueden conservar responsables que ya salieron del equipo activo.
    const personas = new Map((props.tareas ?? []).filter(tarea => tarea.assigned_to)
        .map(tarea => [String(tarea.assigned_to), tarea.responsable_nombre || 'Cuenta anterior']));
    return [{value: 'todos', label: 'Todos los responsables'},
        {value: 'sin_asignar', label: 'Sin asignar'},
        ...(props.usuarioId ? [{value: 'propias', label: 'Mis tareas'}] : []),
        ...Array.from(personas, ([value, label]) => ({value, label}))];
});
const tareasFiltradas = computed(() => (props.tareas ?? []).filter(tarea => {
    const responsable = filtroResponsable.value === 'todos'
        || (filtroResponsable.value === 'sin_asignar' && !tarea.assigned_to)
        || (filtroResponsable.value === 'propias' && Number(tarea.assigned_to) === Number(props.usuarioId))
        || String(tarea.assigned_to) === filtroResponsable.value;
    return responsable && (filtroEstado.value === 'todos'
        || Boolean(tarea.completed) === (filtroEstado.value === 'completadas'));
}));
const tareasPorEtapa = computed(() => etapas
    .map(etapa => ({etapa, tareas: tareasFiltradas.value.filter(tarea => (tarea.etapa || 'Ejecución') === etapa)}))
    .filter(grupo => grupo.tareas.length));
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
}

function guardarEdicion(tarea) {
    edicion.put(`/proyectos/${props.proyectoId}/tareas/${tarea.id}`, {
        preserveScroll: true, onSuccess: () => { editando.value = null; },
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
        titulo: '¿Eliminar esta tarea?', detalle: 'Desaparecerá del checklist. Su historial de asignación se conservará.',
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
            <strong v-if="tareas.length" class="resumen-checklist">{{ tareasCompletadas }}/{{ tareas.length }} · {{ porcentaje }}%</strong>
        </div>
        <div v-if="tareas.length" class="avance-checklist" role="progressbar" :aria-valuenow="porcentaje" aria-valuemin="0" aria-valuemax="100" :aria-label="`Checklist completado: ${porcentaje}%`">
            <span :style="{width: porcentaje + '%'}"></span>
        </div>
        <div v-if="tareas.length" class="filtros-tareas">
            <F v-model="filtroResponsable" label="Responsable" type="select" :options="opcionesFiltro" :mostrar-opcion-vacia="false"/>
            <F v-model="filtroEstado" label="Estado" type="select" :mostrar-opcion-vacia="false"
               :options="[{value: 'todos', label: 'Todas'}, {value: 'pendientes', label: 'Pendientes'}, {value: 'completadas', label: 'Completadas'}]"/>
        </div>
        <div v-if="tareasFiltradas.length" class="grupos-tareas">
            <section v-for="grupo in tareasPorEtapa" :key="grupo.etapa" class="grupo-tarea">
                <h3>{{ grupo.etapa }} <span>{{ grupo.tareas.filter(tarea => tarea.completed).length }}/{{ grupo.tareas.length }}</span></h3>
                <ul class="lista-tareas">
                    <li v-for="tarea in grupo.tareas" :key="tarea.id">
                        <div class="fila-tarea">
                            <label><input type="checkbox" :checked="Boolean(tarea.completed)" :disabled="!puedeCambiarEstado(tarea)"
                                          @change="cambiar(tarea)"/>
                                <span :class="{'tarea-completa': tarea.completed}">{{ tarea.title }}</span></label>
                            <div v-if="editable" class="acciones-tarea">
                                <B compact variant="secondary" @click="abrirEdicion(tarea)">Editar</B>
                                <B compact variant="neutro" @click="eliminar(tarea)">Eliminar</B>
                            </div>
                        </div>
                        <div class="responsable-tarea">
                            <template v-if="tarea.assigned_to">
                                <v-avatar size="28" color="primary" :aria-label="`Responsable: ${tarea.responsable_nombre}`">
                                    <v-img v-if="tarea.responsable_foto" :src="tarea.responsable_foto" :alt="tarea.responsable_nombre"/>
                                    <span v-else>{{ iniciales(tarea.responsable_nombre) }}</span>
                                </v-avatar>
                                <span>{{ tarea.responsable_nombre || 'Cuenta anterior' }}</span>
                                <strong v-if="Number(tarea.assigned_to) === Number(usuarioId)">Mi tarea</strong>
                            </template>
                            <span v-else class="sin-responsable">Sin asignar</span>
                            <small v-if="tarea.completed && tarea.completada_por">Completada por {{ tarea.completada_por }}</small>
                        </div>
                        <details v-if="tarea.historial_asignaciones?.length > 1" class="historial-tarea">
                            <summary>Historial de responsables</summary>
                            <ul><li v-for="(cambio, indice) in tarea.historial_asignaciones" :key="indice">
                                {{ cambio.previous_name || 'Sin asignar' }} → {{ cambio.assigned_name || 'Sin asignar' }}
                            </li></ul>
                        </details>
                        <form v-if="editable && editando === tarea.id" class="editar-tarea" @submit.prevent="guardarEdicion(tarea)">
                            <F v-model="edicion.title" label="Tarea" :maxlength="180" :error="edicion.errors.title" required/>
                            <F v-model="edicion.etapa" label="Etapa" type="select" :options="opcionesEtapas"
                               :error="edicion.errors.etapa" required/>
                            <F v-model="edicion.assigned_to" label="Responsable" type="select" :options="opcionesResponsables"
                               :mostrar-opcion-vacia="false" :error="edicion.errors.assigned_to"/>
                            <div class="acciones-tarea"><B compact variant="secondary" type="button" @click="editando = null">Cancelar</B>
                                <B compact type="submit" :disabled="edicion.processing">Guardar cambios</B></div>
                        </form>
                    </li>
                </ul>
            </section>
        </div>
        <p v-else class="ayuda-tareas">{{ tareas.length ? 'No hay tareas para estos filtros.' : 'Todavía no hay tareas. Agregá las etapas y tareas acordadas para este proyecto.' }}</p>
        <p v-if="editable && tareaEstadoNoIniciado" class="ayuda-tareas">Podés preparar el checklist antes de iniciar. Las tareas se marcan al comenzar el trabajo.</p>
        <p v-else-if="editable" class="ayuda-tareas">El checklist se puede actualizar mientras el proyecto está en desarrollo.</p>
        <form v-if="editable" class="agregar-tarea" @submit.prevent="agregar">
            <F v-model="nueva.etapa" label="Etapa" type="select" :options="opcionesEtapas"
               :error="nueva.errors.etapa" required/>
            <F v-model="nueva.title" label="Nueva tarea" placeholder="Ej.: Aprobar el diseño de inicio"
               :maxlength="180" :error="nueva.errors.title" required/>
            <F v-model="nueva.assigned_to" label="Responsable" type="select" :options="opcionesResponsables"
               :mostrar-opcion-vacia="false" :error="nueva.errors.assigned_to"/>
            <B compact type="submit" :disabled="nueva.processing || !nueva.title.trim()">Agregar tarea</B>
        </form>
    </v-card>
</template>

<style scoped>
/* Las tareas se leen como una lista breve y los cambios conservan el color accesible del sitio. */
.tareas-proyecto {
    display: grid;
    gap: 16px;
}

/* Los filtros y los responsables utilizan controles nativos y conservan espacio para nombres largos. */
.filtros-tareas, .editar-tarea {display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; align-items: end;}
.fila-tarea, .responsable-tarea, .acciones-tarea {display: flex; align-items: center; gap: 10px;}
.fila-tarea {justify-content: space-between;}
.responsable-tarea {padding-left: 25px; flex-wrap: wrap; color: #446075; font-size: .875rem;}
.responsable-tarea strong {color: #1f6f7f;}
.responsable-tarea :deep(.v-avatar) {font-size: .75rem; color: white;}
.sin-responsable {font-style: italic;}
.historial-tarea {padding-left: 25px; color: #446075; font-size: .875rem;}
.historial-tarea summary {cursor: pointer;}
.historial-tarea ul {margin: 5px 0 0; padding-left: 18px;}
.editar-tarea {padding: 12px; border: 1px solid #d5e5e9; border-radius: 10px; background: white;}

.tareas-titulo {
    display: flex;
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
    display: grid;
    gap: 8px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.lista-tareas label {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.lista-tareas li {
    display: grid;
    gap: 3px;
}

.lista-tareas input {
    accent-color: #1f6f7f;
    margin-top: 5px;
}

.tarea-completa {
    color: #446075;
    text-decoration: line-through;
}

.ayuda-tareas {
    margin: 0;
    color: #446075;
}

.agregar-tarea {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: end;
    gap: 12px;
}

@media (prefers-reduced-motion: reduce) {
    .avance-checklist span { transition: none; }
}

@media (max-width: 600px) {
    .agregar-tarea, .filtros-tareas, .editar-tarea {
        grid-template-columns: 1fr;
    }

    .fila-tarea {align-items: flex-start; flex-direction: column;}

    .agregar-tarea :deep(.btn) {
        width: 100%;
    }
}
</style>
