<script setup>
import {useForm} from '@inertiajs/vue3';
import AuthFrame from '../../Components/Auth/AuthFrame.vue';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import {useSubmit} from '../../support/useSubmit';

const props = defineProps({data: {type: Object, required: true}});

// La recuperación solo envía el correo y Laravel devuelve el aviso correspondiente.
const form = useForm({email: props.data.email ?? ''});
const submit = useSubmit();

function send() {
    submit(form, '/recuperar-acceso', {previewTarget: 'ingreso'});
}
</script>

<template>
    <AuthFrame :alternative="{ prompt: '¿Ya podés ingresar?', label: 'Ingresar', href: '/ingresar' }" description="Ingresá tu correo para recibir las instrucciones de recuperación."
               eyebrow="Bienvenido de nuevo"
               title="Recuperá tu acceso">
        <form @submit.prevent="send">
            <F v-model="form.email" :error="form.errors.email" autocomplete="email" label="Correo electrónico" required
               type="email"/>
            <B :disabled="form.processing" type="submit">Enviar instrucciones</B>
        </form>
    </AuthFrame>
</template>
