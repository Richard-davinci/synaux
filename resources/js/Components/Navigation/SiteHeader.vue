<script setup>
import {ref, watch} from 'vue';
import {usePage} from '@inertiajs/vue3';
import NotificationCenter from '../Notifications/NotificationCenter.vue';
import AppButton from '../UI/AppButton.vue';
import WorkspaceLauncher from './WorkspaceLauncher.vue';
import MenuCuenta from './MenuCuenta.vue';
import navbarLogo from '../../../images/brand/synaux-horizontal-sin-slogan-color.svg';
import {referenceHref} from '../../support/prototype';
import {publicNav} from '../../support/useNavigationContext';

defineProps({
    gestionActive: Boolean,
    adminView: Boolean,
    ocultarNavegacionPublica: Boolean,
    showAreaSwitch: Boolean,
    panelCuenta: String,
    accountName: String,
    accountRole: String,
});

const page = usePage();
const mobileOpen = ref(false);
watch(() => page.url, () => {
    mobileOpen.value = false;
});
</script>

<template>
    <!-- El selector del prototipo abre vistas de referencia sin modificar la sesión. -->
    <div v-if="page.props.preview" class="reference-bar">
        <div class="shell">
            <span>Prototipo · Datos de ejemplo</span>
            <label>Ver pantalla
                <select :value="page.props.referenceKey" aria-label="Pantalla del prototipo"
                        @change="$inertia.get('/prototipo/' + $event.target.value)">
                    <option v-for="item in page.props.referenceScreens" :key="item.key" :value="item.key">{{
                            item.name
                        }}
                    </option>
                </select>
            </label>
            <a href="/plataforma">Abrir aplicación</a>
        </div>
    </div>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="header">
        <a :href="referenceHref('/inicio', page.props)" aria-label="synaux: inicio" class="logo-button">
            <img :src="navbarLogo" alt="synaux" class="brand-logo" height="140" width="405">
        </a>
        <button v-if="!ocultarNavegacionPublica" :aria-expanded="mobileOpen" aria-label="Abrir navegación"
                class="mobile-toggle"
                @click="mobileOpen = !mobileOpen">☰
        </button>
        <nav v-if="!ocultarNavegacionPublica" :class="['main-nav', { 'mobile-open': mobileOpen }]"
             aria-label="Navegación principal">
            <a v-for="[label, href] in publicNav" :key="href" :aria-current="page.url.split('?')[0] === href ? 'page' : undefined"
               :href="referenceHref(href, page.props)">{{ label }}</a>
            <div v-if="!page.props.auth && !page.props.preview" class="nav-actions mobile-auth">
                <AppButton compact href="/ingresar" variant="ghost">Ingresar</AppButton>
                <AppButton compact href="/crear-cuenta">Crear cuenta</AppButton>
            </div>
        </nav>

        <!-- Las áreas privadas sustituyen la navegación pública y muestran dónde está la cuenta. -->
        <nav v-if="ocultarNavegacionPublica && (gestionActive || adminView)"
             class="main-nav area-nav" aria-label="Áreas de trabajo">
            <a :aria-current="gestionActive ? 'page' : undefined" :href="referenceHref('/gestion', page.props)">Gestión</a>
            <a v-if="showAreaSwitch" :aria-current="adminView ? 'page' : undefined"
               :href="referenceHref('/admin/servicios', page.props)">Administración</a>
        </nav>

        <!-- Los accesos de la cuenta y sus notificaciones comparten el grupo de la derecha. -->
        <div v-if="!page.props.preview || accountName" :class="{ 'guest-account': !page.props.auth && !page.props.preview }"
             class="header-account">
            <template v-if="!page.props.preview && !page.props.auth">
                <AppButton compact href="/ingresar" variant="ghost">Ingresar</AppButton>
                <AppButton compact href="/crear-cuenta">Crear cuenta</AppButton>
            </template>
            <template v-else-if="accountName">
                <div class="header-session-actions">
                    <WorkspaceLauncher v-if="page.props.auth && showAreaSwitch"/>
                    <NotificationCenter v-if="!page.props.preview"/>
                    <MenuCuenta :admin-view="adminView" :gestion-active="gestionActive" :nombre="accountName"
                                :mostrar-areas="!(gestionActive || adminView)" :panel-cuenta="panelCuenta"
                                :rol="accountRole" :show-area-switch="showAreaSwitch"/>
                </div>
            </template>
        </div>
    </header>
</template>

<style scoped>
/* Solo el navbar ocupa todo el ancho: marca a la izquierda y navegación/cuenta agrupadas a la derecha. */
.header {
    --navbar-padding-left: max(20px, env(safe-area-inset-left, 0px));
    --navbar-padding-right: max(20px, env(safe-area-inset-right, 0px));
    box-sizing: border-box;
    width: 100%;
    max-width: none;
    margin-inline: 0;
    padding-left: var(--navbar-padding-left);
    padding-right: var(--navbar-padding-right);
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
}

.header .logo-button {
    grid-column: 1;
    grid-row: 1;
    justify-self: start;
}

.header .main-nav {
    grid-column: 2;
    grid-row: 1;
    justify-self: end;
}

.header-account {
    grid-column: 3;
    grid-row: 1;
    justify-self: end;
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-session-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.header .mobile-toggle, .header .mobile-auth {
    display: none;
}

@media (max-width: 1100px) {
    .header {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .header .logo-button {
        flex: 1 1 0;
        min-width: 0;
    }

    .header .logo-button img {
        max-width: 100%;
    }

    .header-account {
        order: 1;
        gap: 8px;
    }

    .header .guest-account {
        display: none;
    }

    .header .mobile-toggle {
        order: 2;
        display: block;
        margin-left: 0;
    }

    /* En tablet, el menú público se despliega igual que en móvil para dejar espacio a la cuenta. */
    .header .main-nav {
        display: none;
        position: absolute;
        inset: 100% 0 auto;
        order: 3;
        flex-direction: column;
        align-items: stretch;
        gap: 4px;
        padding: 18px 20px 24px;
        padding-left: var(--navbar-padding-left);
        padding-right: var(--navbar-padding-right);
        background: #fff;
        box-shadow: var(--navbar-shadow);
    }

    .header .main-nav.mobile-open {
        display: flex;
    }

    /* En móvil los accesos privados siguen visibles debajo del logo y la cuenta. */
    .header .area-nav {
        position: static;
        order: 2;
        display: flex;
        flex: 0 0 100%;
        flex-direction: row;
        align-items: center;
        justify-content: flex-start;
        gap: 8px;
        padding: 0;
        background: transparent;
        box-shadow: none;
    }

    .header .area-nav a {
        white-space: nowrap;
    }

    .header .mobile-auth {
        display: grid;
    }

}
</style>
