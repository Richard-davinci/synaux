<script setup>
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';

// Cada concepto edita su importe y conserva la referencia de la solicitud como ayuda.
defineProps({
    quote: {type: Object, required: true},
    priceHint: {type: Function, required: true},
});
const emit = defineEmits(['add-item']);
</script>

<template>
    <h2>Definí los servicios</h2>
    <p>Describí el alcance y definí el importe de cada concepto.</p>
    <div v-for="(item, index) in quote.items" :key="index" class="quote-item">
        <div class="context-heading"><h3>Concepto {{ index + 1 }}</h3><B :aria-label="'Quitar concepto ' + (index + 1)" :disabled="quote.items.length === 1 || quote.processing"
                                                                         compact
                                                                         variant="secondary"
                                                                         @click="quote.items.splice(index, 1)">Quitar</B>
        </div>
        <div v-if="item.catalog_description" class="catalog-description">
            <strong>Descripción del servicio (catálogo)</strong>
            <p>{{ item.catalog_description }}</p>
        </div>
        <F v-model="item.description" :error="quote.errors['items.' + index + '.description']" label="Concepto y entregables" maxlength="2000"
           required type="textarea"/>
        <F v-model="item.additional_description" :error="quote.errors['items.' + index + '.additional_description']"
           hint="Agregá aclaraciones específicas para este concepto sin modificar la descripción del catálogo."
           label="Alcance adicional (opcional)" maxlength="2000" type="textarea"/>
        <F v-model="item.unit_price" :error="quote.errors['items.' + index + '.unit_price']" :hint="priceHint(item.reference)" :label="'Importe del concepto · ' + quote.currency_code"
           max="100000000" min="0" required
           step="0.01" type="number"/>
    </div>
    <B :disabled="quote.items.length >= 100 || quote.processing" compact variant="secondary" @click="emit('add-item')">Agregar
        concepto</B>
</template>

<style scoped>
.context-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}

.context-heading h3, .context-heading h2 {
    margin: 0;
}

.quote-item {
    padding: 18px;
    border: 1px solid #1f6f7f33;
    border-radius: 14px;
    margin: 18px 0;
}

.catalog-description {
    padding: 12px 14px;
    border-left: 3px solid #2db3a3;
    margin-bottom: 16px;
    background: #f5f9fa;
    color: #35536b;
    font-size: .88rem;
    line-height: 1.5;
}

.catalog-description strong {
    color: #153b64;
    font-size: .82rem;
}

.catalog-description p {
    margin: 4px 0 0;
}

@media (max-width: 600px) {
    .quote-item {
        padding: 14px;
    }
}
</style>
