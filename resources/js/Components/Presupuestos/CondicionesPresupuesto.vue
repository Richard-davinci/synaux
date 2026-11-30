<script setup>
import F from '../UI/FormField.vue';
import I from '../UI/AppIcon.vue';
import CampoFecha from '../UI/CampoFecha.vue';

defineProps({
    quote: {type: Object, required: true},
    direct: Boolean,
    configuraPago: Boolean,
    requiereTransferencia: Boolean,
});
</script>

<template>
    <h2>Plazos y condiciones</h2>
    <div class="form-grid">
        <F v-model="quote.estimated_delivery_days" :error="quote.errors.estimated_delivery_days" label="Entrega estimada (días desde el inicio)" max="3650"
           min="1" required step="1" type="number"/>
        <CampoFecha v-model="quote.valid_until" :error="quote.errors.valid_until"
                    :min="new Date().toLocaleDateString('en-CA')" label="Presupuesto válido hasta" required/>
    </div>

    <!-- El importe de cada cuota se ve en el documento y cambia al ajustar los conceptos. -->
    <template v-if="configuraPago">
        <h3>Forma de pago</h3>
        <div class="form-grid">
            <F v-model="quote.modalidad_pago" :error="quote.errors.modalidad_pago" :options="[
                {value: 'sena_saldo', label: 'Anticipo y saldo al finalizar'},
                {value: 'anticipo_dos_hitos', label: 'Anticipo y dos pagos por hitos'},
                {value: 'al_finalizar', label: '100% al finalizar'}
            ]" label="Plan de pago" required type="select"/>
            <F v-if="['sena_saldo', 'anticipo_dos_hitos'].includes(quote.modalidad_pago)"
               v-model="quote.porcentaje_sena" :error="quote.errors.porcentaje_sena"
               label="Anticipo (%)" max="99" min="1" required step="1" type="number"/>
        </div>
        <!-- Los dos pagos del saldo quedan asociados a hitos explícitos y pueden adaptarse a cada proyecto. -->
        <div v-if="quote.modalidad_pago === 'anticipo_dos_hitos'" class="form-grid">
            <F v-model="quote.momento_hito_intermedio" :error="quote.errors.momento_hito_intermedio" label="Cuándo se abona el segundo pago"
               maxlength="180"
               required type="text"/>
            <F v-model="quote.momento_pago_final" :error="quote.errors.momento_pago_final" label="Cuándo se abona el pago final" maxlength="180"
               required type="text"/>
            <p class="editor-note hito-ayuda">El saldo se divide en dos pagos iguales; si el redondeo deja un centavo,
                se suma al pago final.</p>
        </div>
        <F v-if="requiereTransferencia" v-model="quote.instrucciones_transferencia" :error="quote.errors.instrucciones_transferencia"
           hint="Indicá el titular y el alias o CBU de la cuenta que recibirá el pago." label="Datos para la transferencia" maxlength="1000"
           required type="textarea"/>
    </template>
    <F v-model="quote.terms"
       :error="quote.errors.terms"
       :label="configuraPago ? 'Otras condiciones y revisiones' : 'Condiciones, forma de pago y revisiones'" hint="Detallá las entregas, las revisiones incluidas y cuándo comienza el plazo."
       maxlength="10000"
       required type="textarea"/>
    <p class="editor-note"><I name="info"/> {{
            direct ? 'Al emitirlo, vas a poder descargar el PDF para compartirlo con el cliente.' : 'El cliente recibirá esta versión en su cuenta. Podrá descargarla y aceptar o rechazar el presupuesto vigente.'
        }}</p>
</template>

<style scoped>
.editor-note {
    background: #f5f9fa;
    border: 1px solid #1f6f7f22;
    padding: 16px;
    border-radius: 12px;
    margin: 16px 0;
}

.editor-note .icon {
    width: 20px;
    vertical-align: middle;
    margin-right: 6px;
}

.hito-ayuda {
    grid-column: 1 / -1;
    margin: 0;
    padding: 10px 12px;
    font-size: .875rem;
}
</style>
