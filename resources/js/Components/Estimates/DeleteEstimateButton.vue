<script setup>
import SidePanel from '../UI/SidePanel.vue';
import {ref, useId} from 'vue';
import {useForm, usePage} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import {demoNotice} from '../../support/prototype';

// La confirmación identifica el registro y solo envía el borrado cuando el cliente lo acepta explícitamente.
const props = defineProps({estimate: Object, compact: Boolean});
const page = usePage();
const open = ref(false);
const titleId = useId();
const form = useForm({confirmed: false});
// La acción elimina una estimación guardada, sin confundirla con una preparación de solicitud.
const accion = 'Eliminar estimación';

function ask() {
    form.reset();
    form.clearErrors();
    open.value = true;
}

function close() {
    if (!form.processing) open.value = false;
}

function remove() {
    if (page.props.preview) {
        demoNotice.value = 'Vista de referencia: no se eliminan estimaciones reales.';
        close();
        return;
    }
    form.confirmed = true;
    form.delete(`/estimaciones/${props.estimate.id}`, {
        preserveScroll: true, onSuccess: () => {
            open.value = false;
        }
    });
}
</script>
<template>
    <B :aria-label="accion + ' EST-' + estimate.id" :compact="compact" variant="ghost" @click="ask">{{ accion }}</B>
    <SidePanel :aria-labelledby="titleId" :model-value="open" :persistent="form.processing" max-width="440"
               title="Eliminar estimación" @update:model-value="value => { if (!value) close(); }">
        <div class="synaux-app">
            <v-card class="card modal-card">
                <h2 :id="titleId">¿Eliminar esta estimación?</h2>
                <p><strong>EST-{{ estimate.id }} · {{ estimate.summary }}</strong></p>
                <p>Se quitará de Mis estimaciones. Las solicitudes y los presupuestos vinculados conservarán su
                    información.</p>
                <p v-for="(error, field) in form.errors" :key="field" class="error" role="alert">{{ error }}</p>
                <div class="form-actions"><B :disabled="form.processing" variant="secondary" @click="close">Cancelar</B><B
                    :disabled="form.processing"
                    @click="remove">{{ form.processing ? 'Eliminando…' : 'Eliminar estimación' }}</B></div>
            </v-card>
        </div>
    </SidePanel>
</template>
