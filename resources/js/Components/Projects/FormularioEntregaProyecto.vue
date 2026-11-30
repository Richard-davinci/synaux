<script setup>
import {useForm} from '@inertiajs/vue3';
import SidePanel from '../UI/SidePanel.vue';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';

// El mismo panel crea y edita únicamente borradores; los archivos existentes se conservan salvo retiro explícito.
const props = defineProps({proyectoId: Number, entrega: {type: Object, default: null}});
const emit = defineEmits(['close']);
const form = useForm({
    title: props.entrega?.title ?? '', description: props.entrega?.description ?? '',
    links: (props.entrega?.links ?? []).map(enlace => ({...enlace})), files: [], remove_file_ids: [],
});

function guardar() {
    form.transform(datos => ({
        ...datos,
        links: datos.links.filter(enlace => enlace.label.trim() || enlace.url.trim()),
        ...(props.entrega ? {_method: 'put'} : {}),
    }));
    form.post(props.entrega
        ? `/proyectos/${props.proyectoId}/entregas/${props.entrega.id}`
        : `/proyectos/${props.proyectoId}/entregas`, {
        preserveScroll: true, onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <SidePanel :model-value="true" :persistent="form.processing" max-width="640"
               :title="entrega ? `Editar borrador · Versión ${entrega.version}` : 'Nueva entrega'"
               @update:model-value="!$event && emit('close')">
        <div class="synaux-app">
            <v-card class="card modal-card">
                <p>La entrega será visible para el cliente cuando la presentes.</p>
                <form @submit.prevent="guardar">
                    <F v-model="form.title" label="Título" :error="form.errors.title" maxlength="180" required/>
                    <F v-model="form.description" label="Descripción" :error="form.errors.description"
                       maxlength="20000" type="textarea" required/>
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 my-4">
                        <h3>Enlaces</h3>
                        <B compact variant="secondary" :disabled="form.links.length >= 10"
                           @click="form.links.push({label: '', url: ''})">Agregar enlace</B>
                    </div>
                    <div v-for="(enlace, indice) in form.links" :key="indice" class="mb-4">
                        <F v-model="enlace.label" :label="`Nombre del enlace ${indice + 1}`"
                           :error="form.errors[`links.${indice}.label`]" maxlength="120"/>
                        <F v-model="enlace.url" label="Dirección HTTP o HTTPS"
                           :error="form.errors[`links.${indice}.url`]" maxlength="2048"/>
                        <B compact variant="ghost" @click="form.links.splice(indice, 1)">Quitar enlace</B>
                    </div>
                    <p v-if="form.errors.links" class="text-error">{{ form.errors.links }}</p>
                    <v-file-input v-model="form.files" label="Archivos adjuntos" multiple show-size
                                  accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.docx,.xlsx,.txt"
                                  :error-messages="form.errors.files || form.errors['files.0']"/>
                    <p class="text-medium-emphasis">Hasta diez archivos por versión, de 10 MB cada uno.</p>
                    <div v-if="entrega?.files?.length" class="my-4">
                        <h3>Archivos del borrador</h3>
                        <v-checkbox v-for="archivo in entrega.files" :key="archivo.id"
                                    v-model="form.remove_file_ids" :value="archivo.id" density="compact"
                                    :label="`Quitar ${archivo.original_name}`" hide-details/>
                    </div>
                    <div class="form-actions mt-6">
                        <B variant="secondary" :disabled="form.processing" @click="emit('close')">Cancelar</B>
                        <B type="submit" :disabled="form.processing">Guardar borrador</B>
                    </div>
                </form>
            </v-card>
        </div>
    </SidePanel>
</template>
