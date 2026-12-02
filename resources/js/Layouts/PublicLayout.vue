<script setup>
import {computed, onBeforeUnmount, onMounted, provide, ref, watch} from 'vue';
import {usePage} from '@inertiajs/vue3';
import FlashMessages from '../Components/Notifications/FlashMessages.vue';
import SiteHeader from '../Components/Navigation/SiteHeader.vue';
import SiteFooter from '../Components/Navigation/SiteFooter.vue';
import {useNavigationContext} from '../support/useNavigationContext';
import {suspenderMenuLateral} from '../support/navegacionAsistente';
import WorkspaceNavigation from '../Components/Navigation/WorkspaceNavigation.vue';
import MigasNavegacion from '../Components/Navigation/MigasNavegacion.vue';
import I from '../Components/UI/AppIcon.vue';
import {demoNotice} from '../support/prototype';
// El navbar muestra navegación pública o accesos a áreas; el panel lateral organiza la sección privada activa.
const props = defineProps({
    homeUrl: {type: String, default: '/'},
    platformUrl: {type: String, default: '/plataforma'},
    year: {type: Number, default: 2026},
    landing: Boolean
});
const page = usePage();
// La landing real empieza directamente con la marca; el prototipo conserva su selector de pantallas.
const showSiteHeader = computed(() => !props.landing || Boolean(page.props.preview));
// El editor de presupuestos necesita el ancho completo y oculta la navegación lateral solo durante esta tarea.
const editorPresupuesto = computed(() => page.props.screen === 'editor-presupuesto');
// Cada asistente suspende el menú solo mientras está montado, sin cambiar el estado de apertura.
const asistentesActivos = ref(0);
provide(suspenderMenuLateral, () => {
    asistentesActivos.value += 1;
    return () => {
        asistentesActivos.value -= 1;
    };
});
const menuSuspendido = computed(() => editorPresupuesto.value || asistentesActivos.value > 0);
const workspaceOpen = ref(false);
let accesoAlPanel;
// Se mide el encabezado real para compensar cambios de ancho, menú móvil y barra de referencia.
const fixedHeader = ref(null);
const headerHeight = ref(76);
// La altura real del menú del panel permite ubicar también los pasos fijos sin superponer barras en móvil.
const workspaceBar = ref(null);
const workspaceBarHeight = ref(0);
let headerObserver;
onMounted(() => {
    headerObserver = new ResizeObserver(entries => {
        for (const entry of entries) {
            const height = entry.target.getBoundingClientRect().height;
            if (entry.target === fixedHeader.value) headerHeight.value = height;
            if (entry.target === workspaceBar.value) workspaceBarHeight.value = height;
        }
    });
    if (fixedHeader.value) headerObserver.observe(fixedHeader.value);
    if (workspaceBar.value) headerObserver.observe(workspaceBar.value);
});
onBeforeUnmount(() => headerObserver?.disconnect());
watch(workspaceBar, (bar, previous) => {
    if (previous) headerObserver?.unobserve(previous);
    workspaceBarHeight.value = bar?.getBoundingClientRect().height ?? 0;
    if (bar) headerObserver?.observe(bar);
});

function abrirPanel(event) {
    accesoAlPanel = event.currentTarget;
    workspaceOpen.value = true;
}

function restoreWorkspaceFocus() {
    accesoAlPanel?.focus();
}

const {
    area,
    nav,
    hasWorkspace,
    paginaDePanel,
    navbarRole,
    accountName,
    accountRole,
    currentSection,
    migasPanel,
    adminView,
    ocultarNavegacionPublica,
    workspaceTitle,
    showAreaSwitch,
    panelCuenta
} = useNavigationContext();
// Administración y Gestión usan 270 px; las otras áreas conservan el ancho anterior.
const anchoPanel = computed(() => area.value === 'gestion' ? 270 : 340);

// El marco conserva las migas y el espaciado del área privada aunque se retire la columna del menú.
const marcoPrivado = computed(() => !props.landing && hasWorkspace.value && paginaDePanel.value && !editorPresupuesto.value);
const mostrarPanel = computed(() => marcoPrivado.value && !menuSuspendido.value);
watch([() => page.url, menuSuspendido], ([url, suspendido], [urlAnterior, antesSuspendido]) => {
    if (url !== urlAnterior && !suspendido && !antesSuspendido) workspaceOpen.value = false;
}, {flush: 'post'});
</script>
<template>
    <v-app :class="{'flujo-economico-activo': menuSuspendido}" :data-navbar-role="navbarRole || undefined"
           :data-workspace-role="mostrarPanel ? area : undefined"
           :style="{ '--navbar-height': (showSiteHeader ? headerHeight : 0) + 'px', '--workspace-bar-height': workspaceBarHeight + 'px', '--workspace-panel-width': anchoPanel + 'px' }"
           class="synaux-app">
        <!-- Las páginas con encabezado reservan su altura; la landing conserva el salto por teclado. -->
        <template v-if="showSiteHeader">
            <div ref="fixedHeader" class="fixed-header">
                <SiteHeader :account-name="hasWorkspace ? accountName : ''"
                            :account-role="accountRole" :admin-view="adminView"
                            :gestion-active="paginaDePanel && area === 'gestion' && !adminView"
                            :ocultar-navegacion-publica="ocultarNavegacionPublica" :panel-cuenta="panelCuenta"
                            :show-area-switch="showAreaSwitch"/>
            </div>
            <div aria-hidden="true" class="navbar-space"></div>
        </template>
        <a v-else class="skip-link" href="#contenido">Saltar al contenido</a>
        <!-- El componente compartido anuncia resultados y errores sin perderse al desplazar la página. -->
        <FlashMessages :errors="$page.props.errors" :message="demoNotice || $page.props.notice" :page-key="$page.url"
                       @close-message="demoNotice = ''"/>
        <!-- El panel reserva espacio únicamente dentro del área privada. -->
        <div v-if="mostrarPanel" ref="workspaceBar" class="workspace-mobile-bar"><span>{{ workspaceTitle }}</span>
            <button :aria-expanded="workspaceOpen" aria-controls="workspace-mobile-panel" aria-haspopup="dialog"
                    type="button" @click="abrirPanel"><I name="menu"/>Menú del panel
            </button>
        </div>
        <div :class="['workspace-layout', { 'workspace-privado': marcoPrivado, 'with-workspace': mostrarPanel }]"
             :style="{ '--workspace-panel-width': anchoPanel + 'px', 'grid-template-columns': anchoPanel + 'px minmax(0, 1fr)' }">
            <aside v-if="mostrarPanel" class="workspace-sidebar">
                <div class="workspace-panel-surface workspace-sidebar-sticky">
                    <WorkspaceNavigation :area="area" :current="currentSection" :items="nav"
                                         :title="workspaceTitle"/>
                </div>
            </aside>
            <v-main id="contenido" class="workspace-content" tabindex="-1">
                <!-- Las migas comparten el margen del contenido fluido; así comienzan junto al título de cada vista. -->
                <v-container class="contenedor-principal px-4 px-md-6 py-0" fluid>
                    <MigasNavegacion v-if="marcoPrivado && migasPanel.length" :niveles="migasPanel"
                                     class="workspace-migas" dentro-de-contenedor/>
                    <slot/>
                </v-container>
            </v-main>
        </div>
        <!-- En pantallas privadas angostas, el mismo panel se abre desde el menú de la sección. -->
        <v-dialog v-if="mostrarPanel" v-model="workspaceOpen" :max-width="anchoPanel"
                  :style="{ '--navbar-height': headerHeight + 'px', '--workspace-panel-width': anchoPanel + 'px' }"
                  aria-labelledby="workspace-mobile-title"
                  class="workspace-mobile-dialog" @after-leave="restoreWorkspaceFocus">
            <div id="workspace-mobile-panel" class="synaux-app workspace-panel-surface">
                <WorkspaceNavigation :area="area" :current="currentSection" :items="nav"
                                     :title="workspaceTitle"
                                     titulo-id="workspace-mobile-title"
                                     @navigate="workspaceOpen = false">
                    <template #accion-encabezado>
                        <button aria-label="Cerrar menú del panel" class="workspace-close" type="button"
                                @click="workspaceOpen = false"><I name="close"/></button>
                    </template>
                </WorkspaceNavigation>
            </div>
        </v-dialog>
        <!-- El área privada conserva su espacio de trabajo continuo; el pie público queda en páginas abiertas. -->
        <SiteFooter v-if="!marcoPrivado && !editorPresupuesto" :landing="landing" :year="year"/>
    </v-app>
</template>

<style scoped>
/* El navbar queda sobre la página; la compensación usa su altura real incluso en el prototipo. */
/* El panel conserva su acento y la línea del navbar identifica la sesión sin recolorear el logo ni alterar el acceso. */
.synaux-app[data-workspace-role='cliente'] {
    --workspace-accent: #153b64;
}

.synaux-app[data-workspace-role='profesional'] {
    --workspace-accent: #2db3a3;
}

.synaux-app[data-workspace-role='gestion'] {
    --workspace-accent: #1f6f7f;
}

.synaux-app[data-navbar-role='admin'] {
    --workspace-accent: #2db3a3;
}

/* El acento del navbar sigue el área abierta, con azul de marca para Cliente. */
.synaux-app[data-navbar-role='cliente'] {
    --navbar-accent: #153b64;
}

.synaux-app[data-navbar-role='gestion'] {
    --navbar-accent: #1f6f7f;
}

.synaux-app[data-navbar-role='admin'], .synaux-app[data-navbar-role='profesional'] {
    --navbar-accent: #2db3a3;
}

.synaux-app[data-navbar-role] :deep(.header) {
    border-bottom: 3px solid var(--navbar-accent);
}

.fixed-header {
    position: fixed;
    inset: 0 0 auto;
    z-index: 100;
    background: #fff;
    box-shadow: var(--navbar-shadow);
}

.navbar-space {
    flex: 0 0 var(--navbar-height);
    height: var(--navbar-height);
}

.workspace-content {
    scroll-margin-top: calc(var(--navbar-height) + 24px);
}

/* El panel ocupa su columna bajo el encabezado y el contenido se adapta al ancho restante. */
.workspace-layout {
    flex: 1 1 auto;
    min-width: 0;
}

.with-workspace {
    display: grid;
    grid-template-columns: var(--workspace-panel-width) minmax(0, 1fr);
    align-items: start;
    background: linear-gradient(125deg, #f1f6f8 0%, #fff 48%, #f7f9fb 100%);
}

.workspace-content {
    min-width: 0;
    width: 100%;
}

/* Las páginas toman el ancho disponible dentro del contenedor fluido, sin sumar márgenes de .shell. */
.workspace-content :deep(.contenedor-principal > .page),
.workspace-content :deep(.contenedor-principal > .shell) {
    width: 100%;
    max-width: none;
    margin-inline: 0;
    padding-inline: 0;
}

.workspace-content :deep(.contenedor-principal > .page > *) {
    min-width: 0;
}

/* Cada pantalla recupera su contenedor centrado habitual; se conserva el aire bajo título y pasos. */
.flujo-economico-activo .workspace-content :deep(.page-title),
.flujo-economico-activo .workspace-content :deep(.pasos-asistente) {
    margin-bottom: 24px;
}

/* El fondo de la columna llega al pie. El menú se mantiene debajo del navbar al hacer scroll. */
.workspace-sidebar {
    align-self: stretch;
    min-width: 0;
    position: relative;
    z-index: 1;
    border-inline-end: 1px solid #1f6f7f26;
    background: #f5f9fa;
    box-shadow: 6px 0 20px #153b6410;
}

.workspace-sidebar-sticky {
    position: sticky;
    top: var(--navbar-height);
    border-inline-end: 0;
}

/* El espaciado privado se mantiene al quitar la columna durante un asistente. */
.workspace-privado :deep(.page) {
    padding-block: 40px 72px;
}

/* Las migas mantienen la misma separación del contenido dentro del contenedor único. */
.workspace-privado :deep(.migas-navegacion + .page),
.workspace-privado :deep(.migas-navegacion + .v-container > .page) {
    padding-top: 12px;
}

.workspace-privado :deep(.admin-layout) {
    grid-template-columns: minmax(0, 1fr);
}

.workspace-mobile-bar {
    display: none;
}

@media (max-width: 1100px) {
    .with-workspace {
        display: block;
    }

    .workspace-sidebar {
        display: none;
    }

    .workspace-mobile-bar {
        position: sticky;
        top: var(--navbar-height);
        z-index: 50;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 24px;
        background: #f5f9fa;
        border-bottom: 1px solid #1f6f7f22;
        color: #153b64;
        font-weight: 700;
    }

    .workspace-mobile-bar button {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        padding: 10px 12px;
        border: 1px solid #1f6f7f44;
        border-radius: 8px;
        color: #153b64;
        background: #fff;
        cursor: pointer;
    }

    .workspace-mobile-bar button:focus-visible {
        outline: 3px solid #1f6f7f;
        outline-offset: 3px;
    }
}

@media (max-width: 600px) {
    .workspace-mobile-bar {
        padding-inline: 16px;
        font-size: .9rem;
    }
}
</style>
<style>
/* El panel toma todo el alto disponible desde el navbar hasta el borde inferior. */
.workspace-panel-surface {
    display: flex;
    flex-direction: column;
    height: calc(100dvh - var(--navbar-height));
    overflow: hidden;
    border-inline-end: 1px solid #1f6f7f26;
    background: #f5f9fa;
    color: #153b64;
    font-family: 'Nunito', sans-serif;
}

.workspace-mobile-dialog .v-overlay__content {
    position: fixed;
    inset: var(--navbar-height) auto 0 0;
    margin: 0 !important;
    width: min(var(--workspace-panel-width), calc(100vw - 24px)) !important;
    max-height: calc(100dvh - var(--navbar-height)) !important;
}

.workspace-mobile-dialog .v-overlay__scrim {
    top: var(--navbar-height);
}

.workspace-close {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: #153b64;
    cursor: pointer;
}

.workspace-close:focus-visible {
    outline: 3px solid #1f6f7f;
}
</style>
