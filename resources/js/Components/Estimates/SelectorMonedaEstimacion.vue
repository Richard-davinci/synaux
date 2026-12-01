<script setup>
import {computed} from 'vue';

const props = defineProps({
    monedaOrigen: {type: String, required: true},
    ccl: {type: [String, Number], default: null},
});
const moneda = defineModel({type: String});
const disponible = computed(() => ['ARS', 'USD'].includes(props.monedaOrigen) && Number(props.ccl) > 0);
</script>

<template>
    <div v-if="disponible" aria-label="Moneda para mostrar los importes" class="estimate-currency" role="group">
        <span>Ver en</span>
        <button :aria-pressed="(moneda || monedaOrigen) === 'ARS'" :class="{'is-selected': (moneda || monedaOrigen) === 'ARS'}"
                type="button" @click="moneda = 'ARS'">Pesos</button>
        <button :aria-pressed="(moneda || monedaOrigen) === 'USD'" :class="{'is-selected': (moneda || monedaOrigen) === 'USD'}"
                type="button" @click="moneda = 'USD'">Dólares</button>
    </div>
</template>

<style scoped>
/* El selector conserva el tamaño de un chip y queda compacto junto al resumen del importe. */
.estimate-currency {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    width: fit-content;
    padding: 3px;
    border: 1px solid #1f6f7f26;
    border-radius: 999px;
    background: #fff;
    color: #58748a;
    font-size: .76rem;
}

.estimate-currency span {
    padding-inline: 7px 3px;
    white-space: nowrap;
}

.estimate-currency button {
    min-height: 28px;
    padding: 4px 10px;
    border: 1px solid transparent;
    border-radius: 999px;
    background: transparent;
    color: #446075;
    font: 700 .78rem/1.2 'Nunito', sans-serif;
    white-space: nowrap;
    cursor: pointer;
}

.estimate-currency button.is-selected {
    border-color: #2db3a3;
    background: #2db3a326;
    color: #153b64;
}

.estimate-currency button:focus-visible {
    outline: 2px solid #153b64;
    outline-offset: 2px;
}
</style>
