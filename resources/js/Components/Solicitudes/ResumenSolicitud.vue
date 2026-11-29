<script setup>
import DocumentoEstimacion from '../Estimates/DocumentoEstimacion.vue';
// La solicitud delega la hoja al documento compartido con el simulador.
const props=defineProps({form:Object,pricing:Object,selectedService:Object,issuer:Object,estimacionGuardada:Object,extraName:Function});
</script>
<template><DocumentoEstimacion v-bind="props"/></template>
