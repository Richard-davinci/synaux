<script setup>
import B from './AppButton.vue';
import I from './AppIcon.vue';

// Cada flujo entrega su importe ya formateado y el activador de Vuetify restaura el foco al cerrar.
defineProps({activador: Object, etiqueta: String, importe: String, accion: String});
</script>

<template>
    <div class="resumen-documento-movil">
        <div class="resumen-documento-importe" role="status">
            <span>{{ etiqueta }}</span>
            <strong>{{ importe }}</strong>
        </div>
        <B compact v-bind="activador" variant="secondary"><I name="file"/>{{ accion }}</B>
    </div>
</template>

<style scoped>
/* El acceso se muestra al pie del paso cuando el documento deja de caber junto al formulario. */
.resumen-documento-movil {
    display: none;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px 12px;
    margin-top: 16px;
    padding: 12px;
    border: 1px solid #1f6f7f33;
    border-radius: 8px;
    background: #f5f9fa;
}

.resumen-documento-importe {
    display: grid;
    gap: 2px;
    color: #446075;
    font-size: .85rem;
    overflow-wrap: anywhere;
}

.resumen-documento-importe strong {
    color: #153b64;
}

.resumen-documento-movil .icon {
    width: 16px;
    height: 16px;
    margin-right: 6px;
}

@container asistente-economico (max-width: 850px) {
    .resumen-documento-movil {
        display: flex;
    }
}
</style>
