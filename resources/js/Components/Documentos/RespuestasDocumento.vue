<script setup>
import I from '../UI/AppIcon.vue';

// Las respuestas guardadas se muestran con las etiquetas que acompañaron a cada registro.
defineProps({
    respuestas: Array,
    titulo: {type: String, default: 'Respuestas de la estimación'},
});
</script>

<template>
    <section v-if="respuestas?.length" class="respuestas-documento">
        <h3 v-if="titulo" class="document-section-title"><I name="file"/>{{ titulo }}</h3>
        <dl>
            <div v-for="respuesta in respuestas" :key="respuesta.id">
                <dt>{{ respuesta.question }}</dt>
                <dd>{{ respuesta.label }}</dd>
            </div>
        </dl>
    </section>
</template>

<style scoped>
/* La lista conserva la lectura de cada par en una hoja de ancho variable. */
.respuestas-documento {
    margin-top: 16px;
}

.respuestas-documento dl {
    margin: 0;
    border: 1px solid #1f6f7f26;
    border-radius: 8px;
    font-size: .875rem;
}

.respuestas-documento dl > div {
    padding: 10px 12px;
    overflow-wrap: anywhere;
}

.respuestas-documento dl > div + div {
    border-top: 1px solid #1f6f7f26;
}

.respuestas-documento dd {
    margin: 4px 0 0;
    color: #446075;
}
</style>
