<script setup>
import {useForm} from '@inertiajs/vue3';
import AuthFrame from '../../Components/Auth/AuthFrame.vue';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import {useSubmit} from '../../support/useSubmit';

const props = defineProps({data: {type: Object, required: true}});

// El alta envía los datos de la cuenta nueva a Laravel.
const form = useForm({name: '', email: props.data.email ?? '', password: '', password_confirmation: ''});
const submit = useSubmit();

function send() {
    submit(form, '/crear-cuenta', {
        onSuccess: () => form.reset('password', 'password_confirmation'),
        previewTarget: 'cliente',
    });
}
</script>

<template>
    <AuthFrame :alternative="{ prompt: '¿Ya tenés una cuenta?', label: 'Ingresar', href: '/ingresar' }" description="Guardá estimaciones y seguí todo el proceso."
               eyebrow="Creá tu espacio"
               title="Creá una cuenta">
        <form @submit.prevent="send">
            <F v-model="form.name" :error="form.errors.name" autocomplete="name" label="Nombre y apellido" required/>
            <F v-model="form.email" :error="form.errors.email" autocomplete="email" label="Correo electrónico" required
               type="email"/>
            <F v-model="form.password" :error="form.errors.password" autocomplete="new-password" label="Contraseña" required
               type="password"/>
            <F v-model="form.password_confirmation" autocomplete="new-password" hint="Usá al menos 8 caracteres."
               label="Repetí la contraseña"
               required type="password"/>
            <B :disabled="form.processing" type="submit">Crear cuenta</B>
        </form>
    </AuthFrame>
</template>
