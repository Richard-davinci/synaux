<script setup>
// Solo atribuye el CCL cuando el dato aplicado proviene del proveedor.
defineProps({fuente: String});
</script>

<template>
    <small v-if="fuente === 'dolarapi'" class="fuente-ccl">
        Fuente CCL:
        <a href="https://dolarapi.com/" rel="noopener noreferrer" target="_blank">DolarApi</a>
    </small>
</template>

<style scoped>
.fuente-ccl {
    color: #446075;
}

.fuente-ccl a {
    color: #1f6f7f;
    text-decoration: underline;
}
</style>
