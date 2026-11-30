<script setup>
import {ref} from 'vue';
import {router} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import I from '../UI/AppIcon.vue';
import FormularioEntregaProyecto from './FormularioEntregaProyecto.vue';
import {date} from '../../support/formatters';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';

// El listado usa exclusivamente los registros autorizados que devuelve el servidor.
const props = defineProps({proyectoId: Number, entregas: {type: Array, default: () => []}, editable: Boolean});
const editando = ref(undefined);
const ruta = entrega => `/proyectos/${props.proyectoId}/entregas/${entrega.id}`;
const tieneBorrador = entrega => props.entregas.some(item =>
    (item.root_delivery_id || item.id) === (entrega.root_delivery_id || entrega.id) && item.status === 'draft');
const esUltimaVersion = entrega => !props.entregas.some(item =>
    (item.root_delivery_id || item.id) === (entrega.root_delivery_id || entrega.id) && item.version > entrega.version);

async function presentar(entrega) {
    await confirmarAccionConfiguracion({
        titulo: '¿Presentar esta entrega?',
        detalle: 'La versión quedará visible para el cliente y no se podrá modificar. Los cambios posteriores requerirán una nueva versión.',
        accion: 'Presentar entrega',
        ejecutar: () => new Promise(resolve => router.patch(`${ruta(entrega)}/presentar`, {}, {
            preserveScroll: true, onSuccess: () => resolve(true),
            onError: errores => resolve(Object.values(errores)[0] || 'No se pudo presentar la entrega.'),
        })),
    });
}

function nuevaVersion(entrega) {
    router.post(`${ruta(entrega)}/version`, {}, {preserveScroll: true});
}
</script>

<template>
    <v-card class="card entregas-proyecto">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3">
            <div><h2>Entregas</h2><p class="project-help">Documentos, archivos y enlaces presentados para este proyecto.</p></div>
            <B v-if="editable" compact @click="editando = null">Nueva entrega</B>
        </div>
        <p v-if="!entregas.length">Todavía no hay entregas {{ editable ? 'guardadas' : 'presentadas' }}.</p>
        <ol v-else class="entregas-lista">
            <li v-for="entrega in entregas" :key="entrega.id">
                <div class="d-flex align-center justify-space-between flex-wrap ga-2">
                    <div class="d-flex align-center flex-wrap ga-2">
                        <I name="file"/>
                        <strong>{{ entrega.title }}</strong>
                        <v-chip size="small" :color="entrega.status === 'presented' ? 'success' : 'warning'" variant="tonal">
                            {{ entrega.status === 'presented' ? 'Presentada' : 'Borrador' }}
                        </v-chip>
                    </div>
                    <span>Versión {{ entrega.version }}</span>
                </div>
                <p class="project-help">{{ entrega.status === 'presented' ? 'Presentada' : 'Creada' }} el
                    {{ date(entrega.presented_at || entrega.created_at) }} ·
                    {{ entrega.status === 'presented' ? (entrega.presenter_name || 'Autor anterior') : (entrega.author_name || 'Autor anterior') }}</p>
                <p class="preserve-lines">{{ entrega.description }}</p>
                <div v-if="entrega.files?.length" class="d-flex flex-wrap ga-3 my-2">
                    <a v-for="archivo in entrega.files" :key="archivo.id"
                       :href="`${ruta(entrega)}/archivos/${archivo.id}`">{{ archivo.original_name }}</a>
                </div>
                <div v-if="entrega.links?.length" class="d-flex flex-wrap ga-3 my-2">
                    <a v-for="(enlace, indice) in entrega.links" :key="indice" :href="enlace.url"
                       target="_blank" rel="noopener noreferrer">{{ enlace.label }}</a>
                </div>
                <div v-if="editable" class="d-flex flex-wrap ga-2 mt-3">
                    <template v-if="entrega.status === 'draft'">
                        <B compact variant="secondary" @click="editando = entrega">Editar borrador</B>
                        <B compact @click="presentar(entrega)">Presentar al cliente</B>
                    </template>
                    <B v-else-if="esUltimaVersion(entrega) && !tieneBorrador(entrega)" compact variant="secondary"
                       @click="nuevaVersion(entrega)">Crear nueva versión</B>
                </div>
            </li>
        </ol>
        <FormularioEntregaProyecto v-if="editando !== undefined" :key="editando?.id || 'nueva'"
                                   :proyecto-id="proyectoId" :entrega="editando" @close="editando = undefined"/>
    </v-card>
</template>

<style scoped>
/* Los bordes livianos separan versiones sin añadir columnas estrechas en móvil. */
.entregas-lista {list-style: none; padding: 0; margin: 20px 0 0;}
.entregas-lista li {padding: 18px 0; border-top: 1px solid #d5e5e9; overflow-wrap: anywhere;}
.entregas-lista .icon {width: 18px; height: 18px; color: #1f6f7f;}
.entregas-lista a {color: #1f6f7f; text-decoration: underline; text-underline-offset: 3px;}
</style>
