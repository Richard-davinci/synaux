<script setup>
import {money} from '../../support/formatters';
// Lee solo el snapshot del pedido para mostrar a Gestión cantidades e importes originales, sin consultar tarifas actuales.
defineProps({breakdown: Object});
</script>

<template>
    <section v-if="breakdown?.items?.length" aria-label="Conceptos económicos solicitados" class="desglose-pedido">
        <h4>Conceptos económicos solicitados</h4>
        <article v-for="(item, index) in breakdown.items" :key="item.component_id ?? index">
            <strong>{{ item.name }}</strong>
            <span v-if="item.tipo_importe === 'porcentaje' && item.modalidad_precio !== 'cotizacion'">{{
                    item.porcentaje == null ? 'Porcentaje sin configurar' : item.porcentaje + ' % sobre el precio base'
                }} · {{
                    item.min == null ? 'Pendiente de valoración' : money(item.min, breakdown.currency) + (Number(item.max) !== Number(item.min) ? ' a ' + money(item.max, breakdown.currency) : '')
                }}</span>
            <span v-else>{{ item.quantity }} {{ item.unit }} ·
                {{
                    item.modalidad_precio === 'cotizacion' ? 'A cotizar por un profesional' : item.min == null ? 'Precio sin configurar' : money(item.min, breakdown.currency) + (Number(item.max) !== Number(item.min) ? ' a ' + money(item.max, breakdown.currency) : '') + ' por unidad'
                }}
            </span>
            <small v-for="regla in item.reglas_activadas ?? []" :key="regla.id">Regla aplicada: {{ regla.nombre }} ·
                {{ regla.combinador.toUpperCase() }}</small>
            <small v-if="item.modalidad_precio === 'cotizacion'">Valorar este concepto al preparar el presupuesto. No
                está incluido en el subtotal orientativo.</small>
        </article>
    </section>
</template>

<style scoped>
/* El desglose conserva la escala de las respuestas y se apila dentro del ancho disponible. */
.desglose-pedido {
    margin-top: 14px;
    padding: 12px;
    border: 1px solid #1f6f7f30;
    border-radius: 8px;
    background: #f5f9fa;
}

.desglose-pedido h4 {
    margin: 0 0 8px;
    color: #153b64;
    font-size: .95rem;
}

.desglose-pedido article {
    display: grid;
    gap: 4px;
    padding: 8px 0;
    overflow-wrap: anywhere;
}

.desglose-pedido article + article {
    border-top: 1px solid #1f6f7f26;
}

.desglose-pedido span, .desglose-pedido small {
    color: #446075;
}
</style>
