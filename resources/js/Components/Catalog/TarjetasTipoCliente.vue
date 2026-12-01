<script setup>
import {computed} from 'vue';
import SelectorSegmentado from '../UI/SelectorSegmentado.vue';
import SelectorMonedaEstimacion from '../Estimates/SelectorMonedaEstimacion.vue';
import SelectorIvaEstimacion from '../Estimates/SelectorIvaEstimacion.vue';
import I from '../UI/AppIcon.vue';
import {money} from '../../support/formatters';
import {convertirRangoEstimado} from '../../support/monedaEstimacion';

// Las tarjetas presentan referencias ya publicadas; el formulario sigue enviando el ID original de la opción.
const props = defineProps({
    pregunta: {type: Object, required: true},
    referencia: {type: Object, default: () => ({})},
    error: String,
    mostrarIva: Boolean,
    aplicarIva: Boolean,
    disabled: Boolean,
});
const seleccion = defineModel({type: [String, Number], default: ''});
const monedaVista = defineModel('moneda', {type: String, default: ''});
const incluyeIva = defineModel('incluyeIva', {type: Boolean, default: true});
const tasaIva = defineModel('tasaIva', {type: [String, Number], default: 21});
const descripciones = {
    particular: 'Personas y entidades sin fines de lucro',
    pyme: 'PyMEs e instituciones',
    empresa: 'Grandes empresas'
};
const definido = valor => valor != null && valor !== '' && Number.isFinite(Number(valor));
const rango = (min, max, moneda) => money(min, moneda) + (Number(min) === Number(max) ? '' : ' – ' + money(max, moneda));
const monedaEfectiva = computed(() => {
    const origen = props.referencia.currency;
    const destino = monedaVista.value || origen;
    return origen === destino || Number(props.referencia.ccl_rate) > 0 ? destino : origen;
});

// Cada tarjeta convierte su segmento con el CCL publicado y conserva la moneda original si no hay conversión válida.
const precios = computed(() => Object.fromEntries(props.pregunta.options.map(opcion => {
    const segmento = props.referencia.segments?.find(item => item.key === opcion.clave_segmento);
    const origen = props.referencia.currency;
    if (!segmento || !origen || !definido(segmento.min) || !definido(segmento.max)) return [opcion.id, {importe: 'A cotizar'}];
    const convertido = convertirRangoEstimado(segmento.min, segmento.max, origen, monedaEfectiva.value,
        props.referencia.ccl_rate);
    const moneda = convertido ? monedaEfectiva.value : origen;
    return [opcion.id, {
        importe: rango(
            (convertido?.min ?? Number(segmento.min)) * ((mostrarIva || aplicarIva) && incluyeIva.value ? 1 + Number(tasaIva.value || 0) / 100 : 1),
            (convertido?.max ?? Number(segmento.max)) * ((mostrarIva || aplicarIva) && incluyeIva.value ? 1 + Number(tasaIva.value || 0) / 100 : 1),
            moneda,
        ),
    }];
})));
</script>

<template>
    <div class="tipo-cliente-selector">
        <SelectorSegmentado v-model="seleccion" :error="error" :label="pregunta.question"
                            :options="pregunta.options" :required="true" :disabled="disabled" tarjetas>
            <template #opcion="{opcion, seleccionada}">
                <span class="tarjeta-tipo-cliente">
                    <span class="tarjeta-tipo-titulo">{{ opcion.label }}<I v-if="seleccionada" aria-hidden="true"
                                                                           name="check"/></span>
                    <strong class="tarjeta-tipo-precio">{{ precios[opcion.id].importe }}</strong>
                    <span v-if="descripciones[opcion.clave_segmento]"
                          class="tarjeta-tipo-nota">{{ descripciones[opcion.clave_segmento] }}</span>
                </span>
            </template>
        </SelectorSegmentado>
        <!-- La moneda queda inmediatamente debajo de Particular, PyME y Empresa y modifica sus importes. -->
        <SelectorMonedaEstimacion v-model="monedaVista" :ccl="referencia.ccl_rate"
                                  :moneda-origen="referencia.currency || 'ARS'"/>
        <SelectorIvaEstimacion v-if="mostrarIva" v-model="incluyeIva" v-model:tasa-iva="tasaIva"/>
    </div>
    <p v-if="referencia.partial" class="tarjeta-tipo-nota">Precios orientativos con conceptos pendientes de
        cotización.</p>
</template>

<style scoped>
/* La jerarquía replica las tarjetas de la ficha pública, con importes legibles y un único indicador de selección. */
.tarjeta-tipo-cliente {
    display: grid;
    gap: 6px;
    width: 100%;
    min-width: 0;
}

.tipo-cliente-selector {
    display: grid;
    width: 100%;
    min-width: 0;
    justify-items: stretch;
    gap: 10px;
}

.tipo-cliente-selector :deep(.estimate-currency) {
    justify-self: start;
}

.tipo-cliente-selector :deep(.selector-segmentado) {
    width: 100%;
}

.tarjeta-tipo-titulo {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    font-weight: 700;
}

.tarjeta-tipo-titulo .icon {
    width: 16px;
    height: 16px;
    color: #1f6f7f;
    flex-shrink: 0;
}

.tarjeta-tipo-precio {
    font: 700 1.15rem/1.3 'Space Grotesk', sans-serif;
    overflow-wrap: anywhere;
}

.tarjeta-tipo-nota {
    color: #446075;
    font-size: .8rem;
    line-height: 1.4;
    font-weight: 400;
    overflow-wrap: anywhere;
}
</style>
