<script setup>
import DocumentoEstimacion from '../Estimates/DocumentoEstimacion.vue';
// La solicitud delega su hoja al documento de estimación; el simulador presenta un resultado técnico independiente.
const props = defineProps({
    form: Object,
    pricing: Object,
    selectedService: Object,
    issuer: Object,
    estimacionGuardada: Object,
    extraName: Function,
    services: {type: Array, default: () => []},
});
// El resumen recibe la misma moneda seleccionada debajo de las tarjetas de cliente del formulario.
const monedaVista = defineModel('monedaVista', {type: String, default: ''});
const incluyeIva = defineModel('incluyeIva', {type: Boolean, default: true});
const tasaIva = defineModel('tasaIva', {type: [String, Number], default: 21});
</script>
<template>
    <DocumentoEstimacion v-model:moneda-vista="monedaVista" v-model:incluye-iva="incluyeIva"
                         v-model:tasa-iva="tasaIva" v-bind="props"/>
</template>
