<script setup>
import DocumentoEstimacion from '../Estimates/DocumentoEstimacion.vue';
// Solo posiciona el documento compartido; conserva los datos y el cálculo del asistente.
const props=defineProps({form:Object,pricing:Object,selectedService:Object,issuer:Object,estimacionGuardada:Object,extraName:Function});
</script>
<template><div class="documento-solicitud"><DocumentoEstimacion v-bind="props"/></div></template>
<style scoped>
.documento-solicitud { grid-column:2; grid-row:2; min-width:0; border-radius:12px; box-shadow:var(--card-shadow); }
@media(max-width:900px){.documento-solicitud{grid-column:1;grid-row:3;}}
</style>
