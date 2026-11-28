<script setup>
import DocumentoPresupuesto from '../Presupuestos/DocumentoPresupuesto.vue';
// El documento conserva su información, pero se consulta a pedido para no duplicar el desglose económico principal.
defineProps({datos: {type: Object, required: true}});
</script>

<template>
    <details class="documento-estimacion-desplegable">
        <summary>Ver documento de estimación</summary>
        <p>Resumen del pedido y tus datos de contacto. Los importes siguen siendo orientativos.</p>
        <DocumentoPresupuesto v-bind="datos"/>
    </details>
</template>

<style scoped>
.documento-estimacion-desplegable { margin: 12px; border-top: 1px solid #2574a933; padding-top: 12px; min-width: 0; }
.documento-estimacion-desplegable summary { padding: 10px 12px; border: 1px solid #2574a94d; border-radius: 8px; color: #163b65; font-weight: 700; cursor: pointer; background: #f5f9fa; }
.documento-estimacion-desplegable summary:focus-visible { outline: 2px solid #2574a9; outline-offset: 3px; }
.documento-estimacion-desplegable > p { font-size: .875rem; color: #446075; margin: 12px 0; }
</style>
