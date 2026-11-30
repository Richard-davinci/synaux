<script setup>
import {computed, ref} from 'vue';
import AsistenteEconomico from '../UI/AsistenteEconomico.vue';
import SidePanel from '../UI/SidePanel.vue';
import B from '../UI/AppButton.vue';
import BudgetDocument from './DocumentoPresupuesto.vue';
import {money} from '../../support/formatters';

// La vista recibe la versión en edición y deja las operaciones comerciales en manos del editor.
const props = defineProps({
    budget: {type: Object, required: true},
    client: Object,
    issuer: Object,
    direct: Boolean,
    disabled: Boolean,
    persistent: Boolean,
});
const emit = defineEmits(['send']);
const confirmarEnvio = ref(false);

// El resumen muestra el total disponible, incluido el cero explícito y los precios pendientes.
const resumen = computed(() => {
    const items = props.budget.items;
    const pendiente = item => item.unit_price === '' || item.unit_price == null;
    const hayImportes = items.some(item => !pendiente(item) && Number.isFinite(Number(item.unit_price)));
    return {
        etiqueta: !hayImportes ? 'Total por definir' : items.some(pendiente) ? 'Subtotal valorado' : 'Total',
        importe: hayImportes ? money(props.budget.total, props.budget.currency_code) : 'Sin importes definidos',
    };
});

function solicitarEnvio() {
    if (props.disabled || props.persistent) return;
    confirmarEnvio.value = true;
}

function confirmarEnvioPresupuesto() {
    if (props.disabled || props.persistent) return;
    confirmarEnvio.value = false;
    emit('send');
}

</script>

<template>
    <AsistenteEconomico titulo="Vista previa del presupuesto">
        <template #formulario="{activador}">
            <slot name="formulario" v-bind="{activador, resumen, solicitarEnvio}"/>
        </template>
        <template #documento>
            <BudgetDocument :budget="budget" :client="client" :issuer="issuer" vista-asistente/>
        </template>
    </AsistenteEconomico>
    <SidePanel :max-width="480" :model-value="confirmarEnvio"
               :persistent="persistent" :title="direct ? 'Confirmar emisión' : 'Confirmar envío'" @update:model-value="confirmarEnvio = $event">
        <v-card class="card modal-card send-confirmation">
            <p class="eyebrow">Presupuesto · Versión {{ budget.version_number }}</p>
            <h2>{{ direct ? '¿Querés emitir este presupuesto?' : '¿Querés enviar este presupuesto al cliente?' }}</h2>
            <p>{{
                    direct
                        ? 'Se guardará como presupuesto emitido y podrás descargar el PDF para compartirlo.'
                        : 'El cliente recibirá esta versión y podrá revisarla, aceptarla o rechazarla.'
                }}</p>
            <div class="send-confirmation-summary">
                <strong>{{ budget.title }}</strong>
                <span>Total · {{ money(budget.total, budget.currency_code) }}</span>
            </div>
            <div class="send-confirmation-actions">
                <B :disabled="persistent" compact variant="secondary" @click="confirmarEnvio = false">Volver</B>
                <B :disabled="disabled || persistent" compact @click="confirmarEnvioPresupuesto">
                    {{ direct ? 'Confirmar emisión' : 'Confirmar envío' }}
                </B>
            </div>
        </v-card>
    </SidePanel>
</template>

<style scoped>
/* La confirmación conserva el resumen de la versión antes de emitir o enviar. */
.send-confirmation {
    padding: 24px;
}

.send-confirmation h2 {
    margin: 4px 0 10px;
    color: #153b64;
    font: 700 1.35rem/1.25 'Space Grotesk', sans-serif;
}

.send-confirmation > p:not(.eyebrow) {
    color: #446075;
}

.send-confirmation-summary {
    display: grid;
    gap: 6px;
    margin: 18px 0;
    padding: 14px;
    border: 1px solid #1f6f7f26;
    border-radius: 10px;
    background: #f5f9fa;
}

.send-confirmation-summary span {
    color: #446075;
    font-size: .9rem;
}

.send-confirmation-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
}

@media (max-width: 600px) {
    .send-confirmation {
        padding: 18px;
    }
}
</style>
