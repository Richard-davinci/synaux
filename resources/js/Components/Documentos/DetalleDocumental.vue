<template>
    <!-- La hoja y las acciones comparten la misma distribución en los tres recorridos. -->
    <div class="detalle-documental">
        <div class="marco-documento"><slot/></div>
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

.marco-documento {
    padding: clamp(12px, 2vw, 22px);
    border: 1px solid #d4e3e8;
    border-radius: 16px;
    background: #f5f9fa;
}

/* Las clases internas conservan la escala del detalle de presupuesto dentro de cada hoja. */
.marco-documento :deep(.budget-document) {
    box-shadow: 0 5px 16px #153b6410;
}

.marco-documento :deep(.document-heading) {
    padding: 20px 22px;
}

.marco-documento :deep(.document-heading .brand-logo) {
    width: 88px;
}

.marco-documento :deep(.document-label) {
    margin-bottom: 5px;
    font-size: 1.25rem;
}

.marco-documento :deep(.document-content) {
    padding: 20px 22px;
}

.marco-documento :deep(.document-title) {
    margin-bottom: 16px;
    font-size: 1.12rem;
}

.marco-documento :deep(.document-parties) {
    gap: 12px;
    margin-bottom: 20px;
}

.marco-documento :deep(.party-content) {
    padding: 10px 12px;
    font-size: .8rem;
}

.marco-documento :deep(.document-conditions) {
    padding: 16px 22px;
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

@media (max-width: 600px) {
    .marco-documento :deep(.document-heading), .marco-documento :deep(.document-content) {
        padding: 16px;
    }

    .marco-documento :deep(.document-conditions) {
        padding: 14px 16px;
    }
}

/* Las hojas más angostas reservan espacio para el folio y el tipo de documento. */
@container (max-width: 300px) {
    .marco-documento :deep(.document-heading .brand-logo) {
        width: 72px;
    }

    .marco-documento :deep(.document-label) {
        font-size: 1.1rem;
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
