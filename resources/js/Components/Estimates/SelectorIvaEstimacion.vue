<script setup>
// El control modifica únicamente cómo se muestran los importes orientativos del formulario.
const incluyeIva = defineModel({type: Boolean, default: true});
const tasa = defineModel('tasaIva', {type: [String, Number], default: 21});
</script>

<template>
    <section aria-label="IVA de la estimación" class="estimate-vat">
        <span class="estimate-vat-label">IVA</span>
        <div aria-label="Mostrar importes con o sin IVA" class="estimate-vat-choice" role="group">
            <button :aria-pressed="incluyeIva" :class="{'is-selected': incluyeIva}" type="button"
                    @click="incluyeIva = true">Con IVA</button>
            <button :aria-pressed="!incluyeIva" :class="{'is-selected': !incluyeIva}" type="button"
                    @click="incluyeIva = false">Sin IVA</button>
        </div>
        <label v-if="incluyeIva" class="estimate-vat-rate">
            <span>Alícuota</span>
            <input v-model.number="tasa" aria-label="Alícuota de IVA en porcentaje" max="100" min="0.01" step="0.01"
                   type="number">
            <span>%</span>
        </label>
    </section>
</template>

<style scoped>
/* El selector y la alícuota son compactos para acompañar las tarjetas sin desplazar el formulario. */
.estimate-vat {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 12px;
    max-width: 100%;
    color: #446075;
    font-size: .82rem;
}

.estimate-vat-label {
    color: #153b64;
    font-weight: 700;
}

.estimate-vat-choice {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 3px;
    border: 1px solid #1f6f7f26;
    border-radius: 999px;
    background: #fff;
}

.estimate-vat-choice button {
    min-height: 30px;
    padding: 4px 10px;
    border: 1px solid transparent;
    border-radius: 999px;
    color: #446075;
    background: transparent;
    font: 700 .78rem/1.2 'Nunito', sans-serif;
    white-space: nowrap;
    cursor: pointer;
}

.estimate-vat-choice button.is-selected {
    border-color: #2db3a3;
    color: #153b64;
    background: #2db3a326;
}

.estimate-vat-choice button:focus-visible, .estimate-vat-rate input:focus-visible {
    outline: 2px solid #153b64;
    outline-offset: 2px;
}

.estimate-vat-rate {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}

.estimate-vat-rate input {
    width: 64px;
    min-height: 32px;
    padding: 4px 7px;
    border: 1px solid #aabed0;
    border-radius: 7px;
    color: #153b64;
    background: #fff;
    font: 600 .82rem/1.2 'Nunito', sans-serif;
}
</style>
