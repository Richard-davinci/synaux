<script setup>
import {useForm} from '@inertiajs/vue3';
import SidePanel from '../UI/SidePanel.vue';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';

// El panel reutiliza los campos existentes; el servidor decide qué tipo puede publicar cada integrante.
const props = defineProps({proyectoId: Number, tipo: String});
const emit = defineEmits(['close']);
const interna = props.tipo === 'internal_note';
const form = useForm({publication_type: props.tipo, notes: '', next_steps: ''});

function guardar() {
    form.post(`/proyectos/${props.proyectoId}/publicaciones`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <SidePanel :model-value="true" :persistent="form.processing" max-width="560"
               :title="interna ? 'Nueva nota interna' : 'Actualización para el cliente'"
               @update:model-value="!$event && emit('close')">
        <div class="synaux-app">
            <v-card class="card modal-card">
                <p>{{ interna ? 'Solo el equipo de este proyecto puede leer esta nota.' : 'El cliente verá esta actualización en el seguimiento de su proyecto.' }}</p>
                <form @submit.prevent="guardar">
                    <F v-model="form.notes" :error="form.errors.notes"
                       :label="interna ? 'Nota interna' : 'Actualización'" maxlength="10000" required type="textarea"/>
                    <F v-if="!interna" v-model="form.next_steps" :error="form.errors.next_steps"
                       label="Próximos pasos (opcional)" maxlength="5000" type="textarea"/>
                    <div class="form-actions">
                        <B variant="secondary" :disabled="form.processing" @click="emit('close')">Cancelar</B>
                        <B type="submit" :disabled="form.processing || !form.notes.trim()">{{ interna ? 'Guardar nota' : 'Publicar actualización' }}</B>
                    </div>
                </form>
            </v-card>
        </div>
    </SidePanel>
</template>
