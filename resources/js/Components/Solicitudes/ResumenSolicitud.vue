<script setup>
import DocumentoEstimacion from '../Estimates/DocumentoEstimacion.vue';
// La solicitud delega su hoja al documento de estimación; el simulador presenta un resultado técnico independiente.
const props = defineProps({
    form: Object,
    pricing: Object,
    selectedService: Object,
    issuer: Object,
    estimacionGuardada: Object,
    extraName: Function
});
</script>
<template>
    <DocumentoEstimacion v-bind="props"/>
</template>
