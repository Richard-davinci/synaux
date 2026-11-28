<script setup>
import F from '../UI/FormField.vue';
// Los dos formularios editan la misma configuración versionada; el navegador no calcula dinero.
defineProps({tipo: {type:String,default:'importe'}, porcentaje:[String,Number], disponible:Boolean, error:String});
const emit=defineEmits(['update:tipo','update:porcentaje']);
</script>
<template>
    <section class="tipo-importe-adicional">
        <F :model-value="tipo" label="Modalidad económica" type="select" :disabled="!disponible"
           :options="[{value:'importe',label:'Importe por unidad'},{value:'porcentaje',label:'Porcentaje sobre el precio base'}]" required
           @update:model-value="emit('update:tipo',$event)"/>
        <template v-if="tipo === 'porcentaje'">
            <F :model-value="porcentaje" label="Porcentaje" type="number" min="0" max="100" step="0.01" :error="error"
               hint="Entre 0 y 100. Vacío significa sin configurar; 0 es un porcentaje explícito."
               @update:model-value="emit('update:porcentaje',$event === '' ? null : $event)"/>
            <p>Se aplica una sola vez por servicio sobre el precio base del tipo de cliente. No incluye otros adicionales ni se multiplica por unidades. El importe se comprueba en el simulador.</p>
        </template>
        <p v-if="!disponible">La migración de porcentajes está pendiente de aplicación.</p>
    </section>
</template>
<style scoped>
/* La sección cabe en el panel existente sin fijar alturas ni comprimir etiquetas y ayudas. */
.tipo-importe-adicional { display:grid; gap:14px; min-width:0; }
.tipo-importe-adicional :deep(.field) { margin:0; min-width:0; }
.tipo-importe-adicional p { margin:0; color:#446075; font-size:.875rem; }
</style>
