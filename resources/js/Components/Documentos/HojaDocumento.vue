<script setup>
import BrandLogo from '../Brand/BrandLogo.vue';
import '../../../css/documentos/paleta-documental.css';

// Los documentos comparten el membrete, su identificación y una banda para fechas o referencias.
defineProps({
    tipo: {type: String, required: true},
    identificacion: {type: String, required: true},
    compacto: Boolean,
});
</script>

<template>
    <article :class="{'budget-document-compact': compacto}" class="budget-document">
        <header class="document-heading">
            <BrandLogo :with-slogan="false" variant="white"/>
            <div>
                <p class="document-label">{{ tipo }}</p>
                <p class="document-number">{{ identificacion }}</p>
            </div>
        </header>
        <div v-if="$slots.fechas" class="document-dates"><slot name="fechas"/></div>
        <slot/>
    </article>
</template>

<style scoped>
/* El ancho de la hoja controla la adaptación del membrete, incluso junto a un panel lateral. */
.budget-document {
    container-type: inline-size;
    background: #fff;
    color: #153b64;
    border: 0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: var(--card-shadow-raised);
}

.document-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 24px;
}

.document-heading :deep(.brand-logo) {
    width: 100px;
    height: auto;
    flex-shrink: 0;
}

.document-heading > div {
    text-align: right;
    min-width: 0;
    overflow-wrap: anywhere;
}

.document-label {
    margin: 0 0 8px;
    text-transform: uppercase;
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.45rem;
    font-weight: 700;
}

.document-number {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    background: #ffffff1f;
    margin: 0;
    font-size: .8rem;
}

.document-dates {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 20px;
    justify-content: space-between;
    padding: 12px 24px;
    font-size: .8rem;
}

.document-dates :slotted(span) {
    display: flex;
    align-items: center;
    gap: 6px;
}

.document-dates :deep(.icon) {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

/* La presentación compacta conserva la proporción de la marca en la muestra pública. */
.budget-document-compact .document-heading {
    padding: 14px 16px;
    gap: 12px;
}

.budget-document-compact .document-heading :deep(.brand-logo) {
    width: 64px;
}

.budget-document-compact .document-label {
    font-size: 1.15rem;
    margin-bottom: 4px;
}

.budget-document-compact .document-number {
    font-size: .75rem;
}

.budget-document-compact .document-dates {
    padding: 8px 16px;
    gap: 6px 12px;
    font-size: .75rem;
}

@container (max-width: 420px) {
    .document-heading {
        padding: 18px;
        gap: 12px;
    }

    .document-label {
        font-size: 1.1rem;
    }

    .document-dates {
        padding-inline: 16px;
    }
}
</style>

<style>
/* El contenido y los bloques de datos comparten escala dentro de la hoja. */
@scope (.budget-document) {
    .document-content {
        padding: 24px;
    }

    .document-title {
        margin: 0 0 20px;
        font-size: 1.25rem;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .document-parties {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 28px;
    }

    .document-parties section {
        border: 0;
        border-radius: 10px;
        overflow: hidden;
        overflow-wrap: anywhere;
        background: #fff;
        box-shadow: 0 6px 18px #153b6426;
    }

    .document-parties h3 {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 0;
        padding: 10px 12px;
        background: #1f6f7f;
        color: #fff;
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .document-parties .icon {
        width: 14px;
        height: 14px;
        color: #fff;
    }

    .party-content {
        padding: 12px;
        font-size: .85rem;
        line-height: 1.5;
    }

    .party-content p {
        margin: 4px 0 0;
        color: #35536b;
    }

    .party-content p:empty {
        display: none;
    }

    .document-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 12px;
        font-size: .9rem;
        font-weight: 700;
    }

    .document-section-title .icon {
        width: 18px;
        height: 18px;
    }

    @container (max-width: 420px) {
        .document-content {
            padding: 16px;
        }

        .document-parties {
            gap: 8px;
        }

        :scope:not(.budget-document-compact) .document-parties {
            grid-template-columns: minmax(0, 1fr);
        }

        .party-content {
            padding: 10px;
            font-size: .8rem;
        }
    }

    @container (max-width: 320px) {
        .document-parties {
            grid-template-columns: 1fr;
        }
    }
}
</style>
