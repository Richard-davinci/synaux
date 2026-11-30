<script setup>
import {money} from '../../support/formatters';
// El valor original siempre tiene prioridad; un equivalente declarado no se presenta como observación en USD.
defineProps({precio: Object});
const origen = {
    observado: 'Observado',
    convertido: 'Convertido · aproximado',
    confirmado_usuario: 'Confirmado por el usuario'
};
</script>
<template>
    <div v-if="precio" class="valor-referencia">
        <strong>{{ money(precio.importe_original, precio.moneda_original) }} <small>{{ precio.moneda_original }}</small></strong>
        <span v-if="precio.importe_equivalente != null">≈ {{
                money(precio.importe_equivalente, precio.moneda_equivalente)
            }} {{ precio.moneda_equivalente }}</span>
        <small :class="'procedencia-'+(precio.procedencia_tipo ?? precio.procedencia?.tipo)" class="procedencia">{{
                origen[precio.procedencia_tipo ?? precio.procedencia?.tipo]
            }}</small>
    </div>
    <span v-else>Sin referencia</span>
</template>
<style scoped>
/* Los estados describen la procedencia, sin confundirse con precios propios ni con disponibilidad comercial. */
.valor-referencia {
    display: grid;
    gap: 4px;
    min-width: 0;
    color: #153b64;
}

.valor-referencia strong {
    font-size: .9rem;
    font-weight: 700;
}

.valor-referencia span, .valor-referencia small {
    font-size: .75rem;
    color: #446075;
}

.procedencia {
    font-weight: 700;
}

.valor-referencia .procedencia-convertido {
    color: #87530d;
}

.valor-referencia .procedencia-confirmado_usuario {
    color: #17694f;
}
</style>
