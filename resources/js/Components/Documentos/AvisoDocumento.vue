<script setup>
import I from '../UI/AppIcon.vue';

// El estado presenta el siguiente paso antes de la hoja y admite la variante visual del presupuesto.
defineProps({
    titulo: {type: String, required: true},
    texto: {type: String, required: true},
    icono: {type: String, default: 'file'},
});
</script>

<template>
    <div class="budget-state" role="status">
        <I :name="icono"/>
        <div><strong>{{ titulo }}</strong><p>{{ texto }}</p></div>
    </div>
</template>

<style scoped>
/* La banda de estado de los detalles usa la misma jerarquía y colores institucionales. */
.budget-state {
    display: flex;
    gap: 14px;
    margin: 24px 0;
    padding: 20px;
    border: 1px solid #1f6f7f33;
    border-radius: 14px;
    background: #f5f9fa;
}

.budget-state > .icon {
    width: 26px;
    height: 26px;
    flex: 0 0 26px;
    color: #1f6f7f;
}

.budget-state strong {
    font-size: 1rem;
}

.budget-state p {
    margin: 6px 0 0;
}

.budget-state--rejected {
    border-color: #1f6f7f66;
    border-left: 4px solid #1f6f7f;
    background: #eef6f7;
}

.budget-state--draft {
    border-color: #c9dce2;
    border-left: 4px solid #153b64;
}

.budget-state--draft > .icon {
    color: #153b64;
}

@media (max-width: 600px) {
    .budget-state {
        padding: 16px;
    }
}
</style>
