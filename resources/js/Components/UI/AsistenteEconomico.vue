<script setup>
import {inject, onBeforeUnmount, onMounted, ref, useId} from 'vue';
import B from './AppButton.vue';
import I from './AppIcon.vue';
import {suspenderMenuLateral} from '../../support/navegacionAsistente';

// El formulario conserva su instancia mientras el diálogo presenta el mismo documento en pantallas angostas.
defineProps({titulo: {type: String, required: true}, basico: Boolean});
const abierto = ref(false);
const tituloId = useId();

// El menú queda suspendido mientras existe el asistente, incluso al alternar pestañas sin cambiar de URL.
const suspenderMenu = inject(suspenderMenuLateral, null);
let restaurarMenu;
onMounted(() => { restaurarMenu = suspenderMenu?.(); });
onBeforeUnmount(() => restaurarMenu?.());
</script>

<template>
    <div class="asistente-economico" :class="{'asistente-economico-basico': basico}">
        <div class="asistente-economico-columnas">
            <v-dialog v-model="abierto" fullscreen class="dialogo-documento-economico"
                      :class="{'dialogo-documento-basico': basico}" :aria-labelledby="tituloId">
                <template #activator="{props: activador}">
                    <div class="asistente-economico-formulario">
                        <slot name="formulario" :activador="activador"/>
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
            <aside class="asistente-economico-documento" :aria-label="titulo">
                <slot name="documento"/>
            </aside>
        </div>
    </div>
</template>

<style>
/* El ancho útil contempla también la navegación lateral de Administración. */
.asistente-economico {
    --asistente-columnas: minmax(0, 11fr) minmax(0, 9fr);
    --asistente-separacion: 24px;
    container: asistente-economico / inline-size;
    min-width: 0;
    width: 100%;
    max-width: none;
}

/* El simulador conserva la distribución anterior, sin heredar el refinamiento de los otros flujos. */
.asistente-economico-basico {
    --asistente-columnas: minmax(0, 1.25fr) minmax(0, 1fr);
    --asistente-separacion: clamp(16px, 2.5vw, 28px);
}

.asistente-economico-columnas {
    display: grid;
    grid-template-columns: var(--asistente-columnas);
    align-items: start;
    gap: var(--asistente-separacion);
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

/* El visor del simulador mantiene el fondo y el margen anteriores, también en móvil. */
.dialogo-documento-basico .dialogo-documento-cuerpo { padding:12px; background:#f5f9fa; }
.dialogo-documento-basico .dialogo-documento-cabecera { background:#f5f9fa; }

@media (max-width:760px) {
    .asistente-economico:not(.asistente-economico-basico) { --asistente-separacion:16px; }
}
</style>
