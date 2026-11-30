<script setup>
import {computed, ref, useId} from 'vue';
import {router, useForm} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import SidePanel from '../UI/SidePanel.vue';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';

const props = defineProps({proyectoId: Number, asignacion: Object, usuarioId: Number});
const abierto = ref(false);
const modo = ref('ejecucion');
const origen = ref(null);
const seleccion = ref('');
const formularioId = useId();
const form = useForm({responsable_id: null, supervisor_id: null, user_id: null});

// Un panel reutiliza la validación de cada función y excluye integrantes activos duplicados.
const campo = computed(() => modo.value === 'seguimiento' ? 'supervisor_id'
    : modo.value === 'ejecucion' ? 'responsable_id' : 'user_id');
const opciones = computed(() => modo.value === 'seguimiento' ? props.asignacion.gestores
    : modo.value === 'ejecucion' ? props.asignacion.profesionales
        : props.asignacion.profesionales.filter(persona => persona.id !== props.asignacion.responsable?.id
            && !props.asignacion.colaboradores.some(miembro => miembro.id === persona.id)));
const tituloPanel = computed(() => ({
    seguimiento: 'Asignar seguimiento', ejecucion: 'Asignar responsable de ejecución',
    agregar: 'Agregar colaborador', reemplazar: 'Reasignar colaborador'
})[modo.value]);

function abrir(nuevoModo, profesional = null) {
    modo.value = nuevoModo;
    origen.value = profesional;
    seleccion.value = '';
    form.resetAndClearErrors();
    abierto.value = true;
}

// El servidor conserva el historial y solo cierra el panel cuando la asignación fue aceptada.
function guardar() {
    form[campo.value] = Number(seleccion.value);
    const ruta = `/proyectos/${props.proyectoId}`;
    const destino = modo.value === 'seguimiento' ? `${ruta}/seguimiento`
        : modo.value === 'ejecucion' ? `${ruta}/responsable`
            : modo.value === 'agregar' ? `${ruta}/colaboradores`
                : `${ruta}/colaboradores/${origen.value.id}`;
    const opcionesEnvio = {
        preserveScroll: true, onSuccess: () => {
            abierto.value = false;
        }
    };
    if (modo.value === 'agregar') form.post(destino, opcionesEnvio);
    else form.patch(destino, opcionesEnvio);
}

function asignarme() {
    abrir('ejecucion');
    seleccion.value = props.usuarioId;
    guardar();
}

// La confirmación evita bajas accidentales; la desvinculación retira el acceso de inmediato.
async function desvincular(persona = null) {
    const ruta = persona ? `/proyectos/${props.proyectoId}/colaboradores/${persona.id}`
        : `/proyectos/${props.proyectoId}/responsable`;
    await confirmarAccionConfiguracion({
        titulo: '¿Desvincular del proyecto?',
        detalle: persona ? `${persona.name} dejará de tener acceso a este proyecto.`
            : 'El proyecto pendiente quedará sin responsable principal hasta que asignes otro.',
        accion: 'Desvincular',
        ejecutar: () => new Promise(resolve => router.delete(ruta, {
            preserveScroll: true, onSuccess: () => resolve(true),
            onError: errores => resolve(Object.values(errores)[0] || 'No se pudo desvincular.'),
        })),
    });
}
</script>

<template>
    <v-card class="card asignacion-proyecto">
        <h2>Equipo del proyecto</h2>
        <section aria-label="Responsable de seguimiento" class="bloque-equipo">
            <div><h3>Responsable de seguimiento</h3>
                <p>{{ asignacion.supervisor || 'Por definir' }}</p></div>
            <B v-if="asignacion.editable" compact variant="secondary" @click="abrir('seguimiento')">Reasignar</B>
        </section>
        <section aria-label="Responsable de ejecución" class="bloque-equipo">
            <div><h3>Responsable de ejecución</h3>
                <p>{{ asignacion.responsable?.name || 'Sin asignar' }}</p></div>
            <div v-if="asignacion.editable" class="acciones-equipo">
                <B v-if="asignacion.profesionales.length" compact variant="secondary" @click="abrir('ejecucion')">
                    {{ asignacion.responsable ? 'Reasignar' : 'Asignar' }}</B>
                <B v-if="asignacion.responsable?.id !== usuarioId" compact variant="secondary" @click="asignarme">Asignármelo</B>
                <B v-if="asignacion.responsable && asignacion.estado === 'pending'" compact variant="neutro"
                   @click="desvincular()">Desvincular</B>
            </div>
        </section>
        <section aria-label="Colaboradores" class="bloque-colaboradores">
            <div class="cabecera-colaboradores">
                <div><h3>Colaboradores</h3>
                    <p class="ayuda">Profesionales internos que participan en este proyecto.</p></div>
                <B v-if="asignacion.editable" compact variant="secondary" @click="abrir('agregar')">Agregar
                    colaborador</B>
            </div>
            <p v-if="!asignacion.colaboradores.length" class="ayuda">Todavía no hay colaboradores asignados.</p>
            <div v-for="persona in asignacion.colaboradores" :key="persona.id" class="fila-colaborador">
                <strong>{{ persona.name }}</strong>
                <div v-if="asignacion.editable" class="acciones-equipo">
                    <B compact variant="secondary" @click="abrir('reemplazar', persona)">Reasignar</B>
                    <B compact variant="neutro" @click="desvincular(persona)">Desvincular</B>
                </div>
            </div>
        </section>
        <p v-if="form.errors.equipo" class="error" role="alert">{{ form.errors.equipo }}</p>
        <details v-if="asignacion.historial.length" class="historial-equipo">
            <summary>Historial de asignaciones</summary>
            <ul>
                <li v-for="cambio in asignacion.historial" :key="cambio.id">
                    {{ cambio.name || 'Cuenta eliminada' }} · {{ cambio.tipo }} · {{ cambio.accion }}
                </li>
            </ul>
        </details>
    </v-card>

    <SidePanel v-model="abierto" :persistent="form.processing" :title="tituloPanel" max-width="480">
        <form :id="formularioId" class="formulario-asignacion" @submit.prevent="guardar">
            <p>Elegí una persona del equipo de synaux. Su rol global no cambia.</p>
            <F v-model="seleccion" :error="form.errors[campo]"
               :label="modo === 'seguimiento' ? 'Persona de Gestión' : 'Profesional interno'" :options="opciones" required type="select"/>
            <p v-if="!opciones.length" class="ayuda">No hay profesionales disponibles para esta asignación.</p>
        </form>
        <template #footer>
            <B :disabled="form.processing" variant="secondary" @click="abierto = false">Cancelar</B>
            <B :disabled="form.processing || !seleccion" :form="formularioId" type="submit">
                {{ form.processing ? 'Guardando…' : 'Guardar asignación' }}
            </B>
        </template>
    </SidePanel>
</template>

<style scoped>
/* Los tres bloques comparten jerarquía y acciones compactas sin fondos decorativos. */
.asignacion-proyecto {
    display: grid;
    gap: 16px;
    min-width: 0;
}

.asignacion-proyecto h2, .asignacion-proyecto h3, .asignacion-proyecto p {
    margin: 0;
}

.asignacion-proyecto h3 {
    font-size: 1rem;
}

.bloque-equipo, .cabecera-colaboradores, .fila-colaborador {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-width: 0;
}

.bloque-equipo, .bloque-colaboradores {
    border-top: 1px solid #d6e3e8;
    padding-top: 14px;
}

.bloque-colaboradores {
    display: grid;
    gap: 10px;
}

.fila-colaborador {
    padding: 10px 0;
    border-top: 1px solid #e5eef1;
}

.acciones-equipo {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.ayuda {
    color: #446075;
}

.historial-equipo summary {
    cursor: pointer;
    color: #153b64;
}

.historial-equipo ul {
    margin: 8px 0 0;
    padding-left: 20px;
}

.formulario-asignacion {
    display: grid;
    gap: 16px;
    padding: 20px clamp(16px, 4vw, 24px);
}

@media (max-width: 600px) {
    .bloque-equipo, .cabecera-colaboradores, .fila-colaborador {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
