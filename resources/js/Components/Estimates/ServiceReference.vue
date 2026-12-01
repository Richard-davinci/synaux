<script setup>
import {computed, ref} from 'vue';
import {date, money} from '../../support/formatters';
import SelectorMonedaEstimacion from './SelectorMonedaEstimacion.vue';
import {convertirRangoEstimado} from '../../support/monedaEstimacion';

// Muestra los datos del servicio seleccionado y la referencia inicial publicada por el servidor.
const props = defineProps({service: Object, reference: Object, saved: Boolean});
const monedaElegida = ref('');
const monedaVista = computed(() => {
    const origen = props.reference?.currency || 'ARS';
    const destino = monedaElegida.value || origen;
    return origen === destino || Number(props.reference?.ccl_rate) > 0 ? destino : origen;
});
const importe = computed(() => {
    const reference = props.reference;
    if (!reference) return null;
    return convertirRangoEstimado(reference.min, reference.max, reference.currency,
        monedaVista.value, reference.ccl_rate) ?? reference;
});
</script>
<template>
    <section v-if="service" aria-label="Referencia inicial del servicio" class="service-reference">
        <div class="reference-heading">
            <div><p class="eyebrow">{{ saved ? 'Estimación guardada' : 'Referencia inicial' }}</p>
                <h3>{{ service.name }}</h3></div>
            <div v-if="reference" class="reference-price">
                <SelectorMonedaEstimacion v-model="monedaElegida" :ccl="reference.ccl_rate"
                                          :moneda-origen="reference.currency"/>
                <strong>{{ money(importe.min, monedaVista) }}
                    <template v-if="importe.max !== importe.min"> – {{
                            money(importe.max, monedaVista)
                        }}
                    </template>
                </strong>
                <span v-if="!saved">{{ reference.segment ? 'Base para ' + reference.segment : 'Base del servicio' }} · {{
                        monedaVista
                    }}</span>
            </div>
            <strong v-else>Precio a definir al revisar el alcance</strong>
        </div>
        <p>{{ service.summary }}</p>
        <ul v-if="service.includes?.length">
            <li v-for="item in service.includes" :key="item">{{ item }}</li>
        </ul>
        <p v-if="reference" class="reference-note">{{ saved ? 'Calculada el' : 'Referencia vigente desde' }}
            {{ date(reference.date) }}. {{
                saved ? 'Conservamos el importe y las respuestas de tu estimación.' : 'Las respuestas pueden ajustar el importe.'
            }} La estimación no incluye IVA; se define en el presupuesto formal.</p>
        <p v-else class="reference-note">Contanos qué necesitás para que synaux prepare una propuesta.</p>
    </section>
</template>
<style scoped>
/* La ficha usa las superficies y los colores de synaux y se adapta al ancho disponible. */
.service-reference {
    padding: 1.5rem;
    margin-block: 1.5rem;
    background: #f5f9fa;
    border: 1px solid rgb(31 111 127 / 18%);
    border-radius: .875rem;
    color: #153b64;
}

.reference-heading {
    display: flex;
    justify-content: space-between;
    align-items: start;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: .75rem;
}

.reference-heading .eyebrow {
    margin: 0 0 .35rem;
}

.reference-heading h3 {
    margin: 0;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
}

.reference-price {
    display: grid;
    gap: .25rem;
}

.reference-price strong {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.5rem;
}

.reference-price span, .reference-note, small {
    color: #446075;
}

.service-reference ul {
    padding-left: 1.25rem;
    margin-bottom: 1rem;
}

.service-reference a {
    color: #1f6f7f;
    text-decoration: underline;
}

.service-reference .reference-note {
    margin-bottom: .5rem;
}
</style>
