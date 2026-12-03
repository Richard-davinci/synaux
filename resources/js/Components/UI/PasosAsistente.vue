<script setup>
// Los asistentes indican el paso actual y permiten volver a los pasos previos.
defineProps({pasos: {type: Array, required: true}, etiqueta: String, bloqueado: Boolean});
const pasoActual = defineModel({type: Number, required: true});
</script>

<template>
    <ol :aria-label="etiqueta" :style="{'--cantidad-pasos': pasos.length}" class="pasos-asistente">
        <li v-for="(paso, index) in pasos" :key="paso">
            <button :aria-current="pasoActual === index + 1 ? 'step' : undefined"
                    :class="{'paso-completado': index + 1 < pasoActual, 'paso-pendiente': index + 1 > pasoActual}"
                    :disabled="bloqueado || index + 1 > pasoActual"
                    type="button" @click="pasoActual = index + 1">
                <span class="paso-numero">{{ index + 1 }}</span>
                <span>{{ paso }}</span>
            </button>
        </li>
    </ol>
</template>

<style scoped>
/* La fila de pasos ocupa todo el ancho y se mantiene debajo de las barras de navegación. */
.pasos-asistente {
    position: sticky;
    top: calc(var(--navbar-height, 108px) + var(--workspace-bar-height, 0px));
    z-index: 45;
    display: grid;
    grid-template-columns: repeat(var(--cantidad-pasos), minmax(0, 1fr));
    gap: 8px;
    padding: 8px 0;
    margin: 0 0 16px;
    list-style: none;
    background: #fff;
}

.pasos-asistente button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    height: 100%;
    min-height: 44px;
    padding: 4px 6px;
    border: 0;
    border-radius: 8px;
    font: 700 .875rem/1.2 'Nunito', sans-serif;
    color: #153b64;
    background: #fff;
    box-shadow: 0 3px 10px #153b6414;
    cursor: pointer;
}

.paso-numero {
    display: grid;
    place-items: center;
    flex: 0 0 22px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    color: #153b64;
    background: #1f6f7f1a;
}

.pasos-asistente button:disabled {
    color: #446075;
    background: #f5f9fa;
    opacity: 1;
    cursor: default;
}

/* Los pasos anteriores usan el verde azulado institucional y mantienen texto blanco. */
.pasos-asistente button.paso-completado {
    color: #fff;
    background: #1f6f7f;
    box-shadow: 0 5px 14px #1f6f7f35;
}

.pasos-asistente button.paso-completado .paso-numero {
    color: #153b64;
    background: #fff;
}

.pasos-asistente button.paso-pendiente {
    color: #35536b;
    background: #fff;
    box-shadow: 0 4px 12px #153b6424, 0 10px 22px #153b6412;
    outline: 1px solid #1f6f7f20;
    outline-offset: -1px;
}

/* El número del paso pendiente queda en azul con cifra blanca para conservar contraste. */
.pasos-asistente button.paso-pendiente .paso-numero {
    color: #fff;
    background: #153b64;
}

.pasos-asistente button[aria-current='step'] {
    background: #153b64;
    color: #fff;
    box-shadow: 0 5px 15px #153b6438;
}

.pasos-asistente button[aria-current='step'] .paso-numero {
    color: #153b64;
    background: #fff;
}

.pasos-asistente button:focus-visible {
    outline: 2px solid #1f6f7f;
    outline-offset: 2px;
}

/* En celular el número y la etiqueta se apilan en cada botón. */
@media (max-width: 600px) {
    .pasos-asistente {
        gap: 4px;
    }

    .pasos-asistente button {
        flex-direction: column;
        gap: 3px;
        min-height: 52px;
        font-size: .75rem;
    }
}
</style>
