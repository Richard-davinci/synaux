<script setup>
import B from '../UI/AppButton.vue';
// Usa las URLs del paginador del servidor para conservar los filtros y el historial de la pantalla.
defineProps({pagina:Object,etiqueta:{type:String,default:'referencias'}});
const emit=defineEmits(['navigate']);
</script>
<template>
    <nav v-if="pagina" class="paginacion-referencias" :aria-label="'Páginas de '+etiqueta">
        <span>{{ pagina.from ?? 0 }}–{{ pagina.to ?? 0 }} de {{ pagina.total }} {{ etiqueta }}</span>
        <div v-if="pagina.last_page>1"><B compact variant="secondary" :disabled="!pagina.prev_page_url" @click="emit('navigate',pagina.prev_page_url)">Anterior</B>
            <span>{{ pagina.current_page }} / {{ pagina.last_page }}</span>
            <B compact variant="secondary" :disabled="!pagina.next_page_url" @click="emit('navigate',pagina.next_page_url)">Siguiente</B></div>
    </nav>
</template>
<style scoped>
/* Contadores y acciones se apilan antes de comprimir el texto en una pantalla pequeña. */
.paginacion-referencias,.paginacion-referencias>div { display:flex; flex-wrap:wrap; align-items:center; gap:12px; color:#446075; font-size:.875rem; }
.paginacion-referencias { justify-content:space-between; padding:16px 0; }
</style>
