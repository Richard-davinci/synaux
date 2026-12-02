<script setup>
import {useForm} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import I from '../UI/AppIcon.vue';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';
import {useSubmit} from '../../support/useSubmit';

// El mismo botón confirma limpieza o reinicio con la alerta institucional y mantiene su destino de retorno.
const props = defineProps({
    deshabilitado: Boolean,
    etiqueta: {type: String, default: 'Empezar de nuevo'},
    destino: {type: String, default: 'estimador'},
});
const submit = useSubmit();
const form = useForm({confirmed: true, destino: props.destino});

async function reiniciar() {
    const limpiarSolicitud = props.destino === 'solicitud';
    const confirmacion = await confirmarAccionConfiguracion({
        titulo: limpiarSolicitud ? '¿Limpiar la solicitud?' : '¿Empezar de nuevo?',
        detalle: limpiarSolicitud
            ? 'Se descartarán las selecciones y respuestas de esta preparación. Vas a volver al primer paso.'
            : 'Se descartará lo que completaste en esta estimación y volverás al primer paso.',
        accion: props.etiqueta,
        ejecutar: () => true,
    });
    if (confirmacion.isConfirmed) {
        submit(form, '/estimador/reiniciar', {
            preserveState: false,
            preserveScroll: false,
            previewTarget: props.destino === 'solicitud' ? 'publicar' : 'estimador-1',
        });
    }
}
</script>

<template>
    <B :disabled="deshabilitado" variant="secondary" @click="reiniciar">
        <I class="reinicio-icono" name="restart"/>{{ etiqueta }}
    </B>
</template>

<style scoped>
/* El control secundario conserva un icono reconocible y se acomoda junto a las acciones del formulario. */
.reinicio-icono {
    width: 18px;
    height: 18px;
    margin-right: 8px;
    flex-shrink: 0;
}
</style>
