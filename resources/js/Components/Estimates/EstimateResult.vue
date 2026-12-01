<script setup>
import {computed, ref} from 'vue';
import {date, money} from '../../support/formatters';
import SelectorMonedaEstimacion from './SelectorMonedaEstimacion.vue';
import {convertirRangoEstimado} from '../../support/monedaEstimacion';
import {renglonesEstimacionGuardada} from '../../support/presentacionEstimacion';

const props = defineProps({
    result: {type: Object, required: true},
    showDeliverables: Boolean,
    preview: Boolean,
});

const monedaElegida = ref('');
const monedaVista = computed(() => {
    const origen = props.result.currency;
    const destino = monedaElegida.value || origen;
    return origen === destino || Number(props.result.ccl_rate) > 0 ? destino : origen;
});

function priceRange(min, max, currency) {
    const rango = convertirRangoEstimado(min, max, currency, monedaVista.value, props.result.ccl_rate);
    const destino = rango ? monedaVista.value : currency;
    const desde = money(rango?.min ?? min, destino);
    return Number(min) === Number(max) ? desde : desde + ' – ' + money(rango?.max ?? max, destino);
}

const parcial = computed(() => props.result.pricing_partial ?? null);
const importeParcial = computed(() => parcial.value
    ? priceRange(parcial.value.min, parcial.value.max, parcial.value.currency) : '');
// El desglose conserva conceptos y rangos históricos, expresados en la moneda elegida para verlos.
const renglones = computed(() => renglonesEstimacionGuardada({
    baseMin: convertirRangoEstimado(props.result.base_min, props.result.base_max,
        props.result.currency, monedaVista.value, props.result.ccl_rate)?.min ?? props.result.base_min,
    baseMax: convertirRangoEstimado(props.result.base_min, props.result.base_max,
        props.result.currency, monedaVista.value, props.result.ccl_rate)?.max ?? props.result.base_max,
    items: (props.result.items ?? []).map(item => {
        const rango = convertirRangoEstimado(item.min, item.max, props.result.currency,
            monedaVista.value, props.result.ccl_rate);
        return {...item, min: rango?.min ?? item.min, max: rango?.max ?? item.max};
    }), moneda: monedaVista.value,
}, 'Base del servicio'));
</script>

<template>
    <!-- La vista toma importes, moneda y respuestas del resultado que recibe. -->
    <div class="result-grid">
        <v-card class="card result-card">
            <p class="eyebrow">{{ result.mode === 'manual' ? 'Revisión de alcance' : 'Tu estimación orientativa' }}</p>
            <h2>{{
                    result.mode === 'manual' ? (importeParcial ? 'Subtotal conocido: ' + importeParcial : 'Preparemos una propuesta para tu proyecto') : priceRange(result.min, result.max, result.currency)
                }}</h2>
            <SelectorMonedaEstimacion v-model="monedaElegida" :ccl="result.ccl_rate" :moneda-origen="result.currency"/>
            <p>{{
                    result.mode === 'manual' ? (importeParcial ? 'Este subtotal incluye los importes disponibles. Algunos conceptos requieren revisión profesional; el subtotal no es un total definitivo.' : 'synaux necesita revisar el alcance para definir el importe y los plazos. Podés continuar con la solicitud.') : 'Calculada el ' + date(result.date) + '. El precio y las condiciones finales se confirman en el presupuesto formal.'
                }}</p>
            <p class="estimacion-iva">La estimación no incluye IVA. Se definirá en el presupuesto formal.</p>
            <div v-if="result.mode !== 'manual' || importeParcial || renglones.length > 1" class="estimate-lines">
                <div v-for="(item, index) in renglones" :key="index">
                    <span>{{ item.description.replace('\n', ' · ') }}</span>
                    <strong>{{ item.importe }}</strong>
                </div>
            </div>
            <div class="button-stack">
                <slot/>
            </div>
        </v-card>
        <aside class="result-aside">
            <v-card class="card"><h3>Alcance considerado</h3>
                <p>{{ result.service?.name ?? result.summary }}</p>
                <ul v-if="showDeliverables">
                    <li v-for="deliverable in result.service?.includes ?? []" :key="deliverable">{{ deliverable }}</li>
                </ul>
                <dl class="data-list">
                    <div v-for="answer in result.answers" :key="answer.id">
                        <dt>{{ answer.question }}</dt>
                        <dd>{{ answer.label }}</dd>
                    </div>
                </dl>
            </v-card>
            <v-card class="card soft-panel"><h3>El próximo paso</h3>
                <p>Completá el pedido y tus datos de contacto. synaux revisará el alcance y te enviará un presupuesto
                    formal.</p>
                <p v-if="!$page.props.auth && !preview">Tus respuestas se conservan al ingresar o crear tu cuenta.</p>
            </v-card>
        </aside>
    </div>
</template>

<style scoped>
.result-grid h2, .result-grid h3 {
    font-weight: 700;
}

.result-aside ul {
    padding-left: 1.25rem;
    margin-bottom: 1rem;
}

.result-aside p:last-child {
    margin-bottom: 0;
}

.result-grid .result-card h2 {
    overflow-wrap: anywhere;
}

.estimacion-iva {
    color: #446075;
    font-size: .9rem;
}

.result-grid :deep(button:focus-visible) {
    outline: 3px solid #1f6f7f;
    outline-offset: 3px;
}
</style>
