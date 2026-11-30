<script setup>
import {inject, onBeforeUnmount, onMounted, ref, useId} from 'vue';
import B from './AppButton.vue';
import I from './AppIcon.vue';
import {suspenderMenuLateral} from '../../support/navegacionAsistente';

// El formulario conserva su instancia mientras el diálogo presenta el mismo documento en pantallas angostas.
defineProps({titulo: {type: String, required: true}});
const abierto = ref(false);
const tituloId = useId();

// El menú queda suspendido mientras existe el asistente, incluso al alternar pestañas sin cambiar de URL.
const suspenderMenu = inject(suspenderMenuLateral, null);
let restaurarMenu;
onMounted(() => {
    restaurarMenu = suspenderMenu?.();
});
onBeforeUnmount(() => restaurarMenu?.());
</script>

<template>
    <div class="asistente-economico">
        <div class="asistente-economico-columnas">
            <v-dialog v-model="abierto" :aria-labelledby="tituloId" class="dialogo-documento-economico" fullscreen>
                <template #activator="{props: activador}">
                    <div class="asistente-economico-formulario">
                        <slot :activador="activador" name="formulario"/>
                    </div>
                </template>
                <section class="synaux-app dialogo-documento-cuerpo">
                    <header class="dialogo-documento-cabecera">
                        <h2 :id="tituloId">{{ titulo }}</h2>
                        <B compact variant="secondary" @click="abierto = false"><I name="close"/>Cerrar</B>
                    </header>
                    <slot name="documento"/>
                </section>
            </v-dialog>
            <aside :aria-label="titulo" class="asistente-economico-documento">
                <slot name="documento"/>
            </aside>
        </div>
    </div>
</template>

<style>
/* El ancho útil contempla también la navegación lateral de Administración. */
.asistente-economico {
    container: asistente-economico / inline-size;
    min-width: 0;
    width: 100%;
    max-width: none;
}

.asistente-economico-columnas {
    display: grid;
    grid-template-columns: minmax(0, 11fr) minmax(0, 9fr);
    align-items: start;
    gap: 32px;
}

.asistente-economico-formulario, .asistente-economico-documento {
    min-width: 0;
}

/* Los botones de cada flujo comparten espaciado y pueden pasar de línea según su texto. */
.asistente-economico-formulario .acciones-economicas {
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px 12px;
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #1f6f7f22;
}

@container asistente-economico (max-width: 850px) {
    .asistente-economico-columnas {
        grid-template-columns: minmax(0, 1fr);
    }

    .asistente-economico-documento {
        display: none;
    }
}

/* El diálogo bloquea la página y el cuerpo contiene el único desplazamiento de la vista móvil. */
.dialogo-documento-economico.v-dialog--fullscreen > .v-overlay__content {
    overflow: hidden;
}

.dialogo-documento-cuerpo {
    height: 100%;
    overflow-y: auto;
    padding: 16px;
    background: #fff;
}

.dialogo-documento-cabecera {
    position: sticky;
    top: 0;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-block: 8px;
    margin-bottom: 8px;
    background: #fff;
}

.dialogo-documento-cabecera h2 {
    margin: 0;
    color: #153b64;
    font: 700 1.05rem/1.3 'Space Grotesk', sans-serif;
}

@media (max-width: 760px) {
    .asistente-economico-columnas {
        gap: 16px;
    }
}
</style>
