<template>
    <!-- El marco conserva la misma escala en el detalle y en la vista previa del editor. -->
    <div class="marco-documento"><slot/></div>
</template>

<style scoped>
.marco-documento {
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
}

/* Las clases internas conservan la escala del detalle de presupuesto dentro de cada hoja. */
.marco-documento :deep(.budget-document) {
    box-shadow: var(--card-shadow-raised);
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

@container (max-width: 420px) {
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
