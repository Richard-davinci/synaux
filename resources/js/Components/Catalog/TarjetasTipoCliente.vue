<script setup>
import {computed} from 'vue';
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
const opciones = computed(() => props.pregunta.options ?? []);
const definido = valor => valor != null && valor !== '' && Number.isFinite(Number(valor));
const rango = (min, max, moneda) => money(min, moneda) + (Number(min) === Number(max) ? '' : ' – ' + money(max, moneda));
const monedaDisponible = computed(() => ['ARS', 'USD'].includes(props.referencia.currency || 'ARS')
    && Number(props.referencia.ccl_rate) > 0);
const mostrarPreferencias = computed(() => props.mostrarIva || monedaDisponible.value);
const monedaEfectiva = computed(() => {
    const origen = props.referencia.currency;
    const destino = monedaVista.value || origen;
    return origen === destino || Number(props.referencia.ccl_rate) > 0 ? destino : origen;
});

// Lee las preferencias reactivas y aplica la misma alícuota que el documento de estimación.
const factorIva = computed(() => (props.mostrarIva || props.aplicarIva) && incluyeIva.value
    ? 1 + Math.min(100, Math.max(0, Number(tasaIva.value) || 0)) / 100
    : 1);

// Cada tarjeta convierte su segmento con el CCL publicado y conserva la moneda original si no hay conversión válida.
const precios = computed(() => Object.fromEntries(opciones.value.map(opcion => {
    const segmento = props.referencia.segments?.find(item => item.key === opcion.clave_segmento);
    const origen = props.referencia.currency;
    if (!segmento || !origen || !definido(segmento.min) || !definido(segmento.max)) return [opcion.id, {importe: 'A cotizar'}];
    const convertido = convertirRangoEstimado(segmento.min, segmento.max, origen, monedaEfectiva.value,
        props.referencia.ccl_rate);
    const moneda = convertido ? monedaEfectiva.value : origen;
    return [opcion.id, {
        importe: rango(
            (convertido?.min ?? Number(segmento.min)) * factorIva.value,
            (convertido?.max ?? Number(segmento.max)) * factorIva.value,
            moneda,
        ),
    }];
})));
</script>

<template>
    <div class="tipo-cliente-selector">
        <!-- Las tres opciones se dibujan en este componente para que el selector siga visible en ambas rutas públicas. -->
        <fieldset :disabled="disabled" :aria-invalid="!!error" class="tipo-cliente-opciones">
            <legend>{{ pregunta.question }} *</legend>
            <div aria-label="Tipo de cliente" class="tipo-cliente-tarjetas" role="radiogroup">
                <label v-for="opcion in opciones" :key="opcion.id"
                       :class="{'esta-seleccionada': String(seleccion) === String(opcion.id)}"
                       class="tipo-cliente-tarjeta">
                    <input :checked="String(seleccion) === String(opcion.id)" :name="'tipo-cliente-' + pregunta.id"
                           :value="String(opcion.id)" required type="radio"
                           @change="seleccion = String(opcion.id)">
                    <span class="tarjeta-tipo-cliente">
                        <span class="tarjeta-tipo-titulo">{{ opcion.label }}<I
                            v-if="String(seleccion) === String(opcion.id)" aria-hidden="true" name="check"/></span>
                        <strong class="tarjeta-tipo-precio">{{ precios[opcion.id].importe }}</strong>
                        <span v-if="descripciones[opcion.clave_segmento]"
                              class="tarjeta-tipo-nota">{{ descripciones[opcion.clave_segmento] }}</span>
                    </span>
                </label>
            </div>
            <small v-if="error" class="error" role="alert">{{ error }}</small>
        </fieldset>
        <!-- Las preferencias se mantienen junto a las tarifas de cliente y modifican todos los importes del recorrido. -->
        <section v-if="mostrarPreferencias" aria-label="Preferencias de importes" class="preferencias-importes">
            <h3 class="preferencias-importes-titulo">Preferencias de importes</h3>
            <div class="preferencias-importes-controles">
                <SelectorMonedaEstimacion v-model="monedaVista" :ccl="referencia.ccl_rate"
                                          :moneda-origen="referencia.currency || 'ARS'"/>
                <SelectorIvaEstimacion v-if="mostrarIva" v-model="incluyeIva" v-model:tasa-iva="tasaIva"/>
            </div>
        </section>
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

.preferencias-importes {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 16px;
    width: 100%;
    min-width: 0;
    padding: 2px 0;
}

.preferencias-importes-titulo {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 0 0 auto;
    margin: 0;
    color: #153b64;
    font-size: .82rem;
    font-weight: 700;
}

.preferencias-importes-titulo::before {
    width: 3px;
    height: 16px;
    flex: 0 0 3px;
    border-radius: 999px;
    background: #2db3a3;
    content: '';
}

.preferencias-importes-controles {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 14px;
    min-width: 0;
}

.preferencias-importes-controles :deep(.estimate-vat) {
    margin: 0;
}

.tipo-cliente-opciones {
    width: 100%;
    min-width: 0;
    padding: 0;
    border: 0;
    margin: 0;
}

.tipo-cliente-opciones legend {
    margin-bottom: 9px;
    color: #173f68;
    font-size: .95rem;
    font-weight: 600;
}

.tipo-cliente-tarjetas {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    width: 100%;
}

.tipo-cliente-tarjeta {
    position: relative;
    display: flex;
    min-width: 0;
    align-items: flex-start;
    justify-content: flex-start;
    padding: 12px;
    border: 1px solid #1f6f7f33;
    border-radius: 10px;
    color: #153b64;
    cursor: pointer;
    text-align: left;
    transition: box-shadow .18s ease, transform .18s ease, border-color .18s ease, background-color .18s ease;
}

/* Eleva la tarjeta elegida para que Particular, PyME o Empresa se distingan al recorrer los importes. */
.tipo-cliente-tarjeta.esta-seleccionada {
    border-color: #1f6f7f;
    background: #2db3a31a;
    box-shadow: 0 4px 12px #153b6426;
    transform: translateY(-2px);
}

.tipo-cliente-tarjeta:focus-within {
    outline: 2px solid #267a8c;
    outline-offset: 2px;
}

.tipo-cliente-tarjeta:has(input:disabled) {
    cursor: default;
    opacity: .82;
}

.tipo-cliente-tarjeta input {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
}

@media (max-width: 600px) {
    .tipo-cliente-tarjetas {
        grid-template-columns: minmax(0, 1fr);
    }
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
