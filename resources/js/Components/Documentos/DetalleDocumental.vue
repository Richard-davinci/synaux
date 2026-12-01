<script setup>
import MarcoDocumento from './MarcoDocumento.vue';
</script>

<template>
    <!-- La hoja y las acciones comparten la misma distribución en los tres recorridos. -->
    <div class="detalle-documental">
        <MarcoDocumento><slot/></MarcoDocumento>
        <aside v-if="$slots.lateral" class="detalle-documental-lateral"><slot name="lateral"/></aside>
    </div>
</template>

<style scoped>
/* La hoja tiene prioridad en escritorio. El panel se ubica debajo en pantallas angostas. */
.detalle-documental {
    display: grid;
    grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}

.detalle-documental > * {
    min-width: 0;
}

.detalle-documental-lateral {
    display: grid;
    gap: 20px;
    position: sticky;
    top: calc(var(--navbar-height, 76px) + var(--workspace-bar-height, 0px) + 16px);
}

/* Las acciones conservan un ancho cómodo y pueden partir el texto en el lateral angosto. */
.detalle-documental-lateral :deep(.button-stack) {
    justify-items: center;
    margin-top: 16px;
    padding: 10px 8px 0;
}

.detalle-documental-lateral :deep(.button-stack .btn) {
    width: min(100%, 250px);
    min-width: 0;
    height: auto;
    min-height: 44px;
    padding: 8px 14px;
    font-size: .9375rem;
    line-height: 1.2;
}

.detalle-documental-lateral :deep(.button-stack .btn .v-btn__content) {
    white-space: normal;
    overflow-wrap: anywhere;
    text-align: center;
}

@media (max-width: 950px) {
    .detalle-documental {
        grid-template-columns: minmax(0, 1fr);
    }

    .detalle-documental-lateral {
        position: static;
    }
}

</style>

<style>
/* Las tres pantallas conservan la escala del título de presupuesto. */
.page.pagina-documental .page-title h1 {
    font-size: clamp(1.7rem, 2.6vw, 2.15rem);
    line-height: 1.18;
}

.page.pagina-documental .page-title > div > p:last-child {
    margin-top: 6px;
}
</style>
