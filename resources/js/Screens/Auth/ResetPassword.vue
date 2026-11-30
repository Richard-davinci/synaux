<script setup>
import {useForm} from '@inertiajs/vue3';
import AuthFrame from '../../Components/Auth/AuthFrame.vue';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import {useSubmit} from '../../support/useSubmit';

const props = defineProps({data: {type: Object, required: true}});

// El token llega desde la ruta de recuperación y Laravel comprueba su vigencia.
const form = useForm({
    token: props.data.token ?? '',
    email: props.data.email ?? '',
    password: '',
    password_confirmation: '',
});
const submit = useSubmit();

function send() {
    submit(form, '/restablecer', {
        onSuccess: () => form.reset('password', 'password_confirmation'),
        previewTarget: 'cliente',
    });
}
</script>

<template>
    <AuthFrame :alternative="{ prompt: '¿Ya podés ingresar?', label: 'Ingresar', href: '/ingresar' }" description="Consultá solicitudes, presupuestos y proyectos."
               eyebrow="Bienvenido de nuevo"
               title="Elegí una contraseña nueva">
        <form @submit.prevent="send">
            <F v-model="form.email" :error="form.errors.email" autocomplete="email" label="Correo electrónico" required
               type="email"/>
            <F v-model="form.password" :error="form.errors.password" autocomplete="new-password" label="Contraseña" required
               type="password"/>
            <F v-model="form.password_confirmation" autocomplete="new-password" hint="Usá al menos 8 caracteres."
               label="Repetí la contraseña"
               required type="password"/>
            <B :disabled="form.processing" type="submit">Actualizar contraseña</B>
        </form>
    </AuthFrame>
</template>
