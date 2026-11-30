<script setup>
import {computed} from 'vue';
import {usePage} from '@inertiajs/vue3';
import I from '../UI/AppIcon.vue';
import {referenceHref} from '../../support/prototype';

// Este panel organiza enlaces ya autorizados; mostrar un enlace no concede permisos de acceso.
const props = defineProps({
    items: Array,
    area: String,
    current: String,
    title: String,
    tituloId: String,
    showAreaSwitch: Boolean
});
const emit = defineEmits(['navigate']);
const page = usePage();

// Los contadores se derivan de los mismos avisos sin leer que los badges de las tarjetas.
function unreadFor(label) {
    const type = {
        Solicitudes: 'solicitud',
        Presupuestos: 'presupuesto',
        Proyectos: 'proyecto',
        Consultas: 'consulta'
    }[label];
    return page.props.preview ? 0 : (page.props.notifications?.unread_entities?.[type]?.length ?? 0);
}

// Administración reemplaza las secciones de gestión dentro del mismo panel para evitar una lista desplegada que obligue a desplazarse.
const isAdminView = computed(() => props.area === 'gestion' && props.current === 'administracion');
const iconoArea = computed(() => isAdminView.value ? 'grid' : props.area === 'gestion' ? 'layout' : 'folder');
// La cuenta con acceso a ambas áreas puede abrir la otra desde el mismo panel.
const otraArea = computed(() => isAdminView.value
    ? {nombre: 'Gestión', ruta: '/gestion', icono: 'layout'}
    : {nombre: 'Administración', ruta: '/admin/servicios', icono: 'grid'});
const activeAdminSection = computed(() => page.props.section || page.url.split(/[?#]/)[0].split('/')[2] || 'servicios');

const icons = {
    Resumen: 'layout',
    Estimaciones: 'edit',
    Solicitudes: 'file',
    Presupuestos: 'receipt',
    Proyectos: 'folder',
    Portfolio: 'palette',
    Consultas: 'message',
    Clientes: 'user',
    Oportunidades: 'web',
    'Mis propuestas': 'file',
    Propuestas: 'file',
    Publicaciones: 'web',
    Invitaciones: 'user'
};
// Los grupos organizan el catálogo, los precios y las cuentas; el prototipo solo muestra sus secciones de referencia.
const administration = computed(() => [
    {title: 'Catálogo', items: [['Servicios', 'servicios', 'grid'], ['Categorías', 'categorias', 'tag']]},
    {
        title: 'Precios',
        items: [['Cotización CCL', 'tarifario', 'calculator'], ['Adicionales compartidos', 'adicionales-compartidos', 'receipt'], ['Referencias tarifarias', 'referencias-tarifarias', 'file']]
    },
    ...(page.props.preview ? [] : [{
        title: 'Organización',
        items: [['Datos de la organización', 'organizacion', 'file'], ['Equipo', 'usuarios', 'user']]
    }]),
]);
const sectionFor = href => href.split('/').filter(Boolean).slice(1).join('/') || 'resumen';

function isActive(href) {
    return props.current === sectionFor(href) || props.current === 'clientes' && href === '/gestion/clientes';
}

</script>

<template>
    <div :data-role="isAdminView ? 'admin' : area" class="workspace-navigation">
        <!-- El título y el icono dan contexto al menú mientras se desplazan las secciones. -->
        <header class="workspace-heading">
            <I :name="iconoArea"/>
            <h2 :id="tituloId">{{ title }}</h2>
            <slot name="accion-encabezado"/>
        </header>
        <div class="workspace-sections">
            <nav v-if="!isAdminView" :aria-label="'Secciones de ' + title.toLowerCase()">
                <a v-for="[label, href] in items.filter(([label]) => label !== 'Mi perfil')" :key="href"
                   :aria-current="isActive(href) ? 'page' : undefined" :href="referenceHref(href, page.props)"
                   @click="emit('navigate')"><I :name="icons[label] ?? 'folder'"/><span>{{ label }}</span><span
                    v-if="unreadFor(label)" :aria-label="`${unreadFor(label)} sin leer`"
                    class="workspace-unread">{{ unreadFor(label) }}</span></a>
            </nav>
            <!-- Administración muestra sus propios grupos de navegación. -->
            <div v-else class="workspace-admin">
                <!-- Los grupos conservan rutas y permisos existentes; la vista actual marca una sola sección activa. -->
                <nav v-for="group in administration" :key="group.title" :aria-label="group.title"
                     class="workspace-group">
                    <h3 class="workspace-group-title">{{ group.title }}</h3>
                    <a v-for="[label, section, icon] in group.items" :key="section"
                       :aria-current="activeAdminSection === section ? 'page' : undefined"
                       :href="referenceHref('/admin/' + section, page.props)"
                       @click="emit('navigate')">
                        <I :name="icon"/><span>{{ label }}</span>
                    </a>
                </nav>
            </div>
        </div>
        <!-- El acceso se mantiene visible aunque la lista de secciones tenga desplazamiento. -->
        <nav v-if="area === 'gestion' && showAreaSwitch" aria-label="Cambiar de área" class="workspace-area-switch">
            <a :href="referenceHref(otraArea.ruta, page.props)" @click="emit('navigate')">
                <I :name="otraArea.icono"/><span>{{ otraArea.nombre }}</span><I class="workspace-area-arrow"
                                                                                name="arrow"/>
            </a>
        </nav>
    </div>
</template>

<style scoped>
/* El panel conserva la paleta de synaux y ofrece objetivos de al menos 44 px para teclado y tacto. */
/* El encabezado dibuja la línea superior; solo las secciones del panel se desplazan cuando falta espacio. */
/* Cada área usa su acento y un color de texto con contraste en el enlace activo. */
.workspace-navigation {
    --role-accent: #153b64;
    --role-tint: #153b640a;
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    padding: 0;
    color: #153b64;
}

/* El azul claro del indicador se deriva del azul de Cliente para que se vea sobre el fondo activo. */
.workspace-navigation[data-role='cliente'] {
    --role-indicator: color-mix(in srgb, #153b64 45%, #fff);
}

.workspace-navigation[data-role='profesional'] {
    --role-accent: #2db3a3;
    --role-tint: #2db3a31a;
}

/* Gestión y Administración se distinguen por el tono de la línea activa. */
.workspace-navigation[data-role='gestion'] {
    --role-accent: #1f6f7f;
    /* La línea necesita un tono más claro que el acento del encabezado para verse sobre el azul. */
    --role-indicator: color-mix(in srgb, #1f6f7f 60%, #fff);
    --role-tint: #1f6f7f12;
}

.workspace-navigation[data-role='admin'] {
    --role-accent: #2db3a3;
    --role-tint: #2db3a31a;
}

.workspace-sections {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 14px 18px 18px;
}

.workspace-navigation h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.3rem;
    font-weight: 700;
    line-height: 1.25;
    margin: 0;
}

.workspace-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 64px;
    padding: 8px 18px;
    border-block-end: 1px solid #1f6f7f26;
    background: var(--role-tint);
}

.workspace-heading > .icon {
    color: #153b64;
}

.workspace-heading :slotted(.workspace-close) {
    margin-inline-start: auto;
}

.workspace-navigation nav {
    display: grid;
    gap: 5px;
}

.workspace-navigation a {
    display: flex;
    gap: 11px;
    align-items: center;
    min-height: 46px;
    padding: 12px;
    border-radius: 10px;
    color: #153b64;
    text-decoration: none;
    font-weight: 600;
    line-height: 1.3;
    cursor: pointer;
}

.workspace-navigation a:hover {
    background: var(--role-tint);
}

.workspace-navigation a[aria-current='page'] {
    color: #fff;
    background: #153b64;
    box-shadow: inset 4px 0 0 var(--role-indicator, var(--role-accent)), var(--button-shadow);
}

.workspace-navigation a:focus-visible {
    outline: 3px solid var(--role-accent);
    outline-offset: 2px;
}

.workspace-navigation .icon {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* El acceso entre áreas queda separado de las secciones y al alcance en móvil. */
.workspace-area-switch {
    flex: 0 0 auto;
    padding: 8px 18px;
    border-top: 1px solid #1f6f7f26;
}

.workspace-area-arrow {
    margin-inline-start: auto;
}

/* Los grupos administrativos se muestran al mismo nivel dentro del panel. */
.workspace-admin {
    display: grid;
    gap: 16px;
}

.workspace-admin nav {
    margin: 0;
    padding: 0;
    border: 0;
}

.workspace-admin nav a {
    font-size: .95rem;
}

/* Los rótulos en mayúsculas y la línea entre grupos distinguen las secciones de los enlaces. */
.workspace-admin .workspace-group + .workspace-group {
    border-top: 1px solid #1f6f7f26;
    padding-top: 16px;
}

.workspace-admin .workspace-group-title {
    margin: 0 12px 4px;
    color: #446075;
    font-family: 'Space Grotesk', sans-serif;
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .12em;
    line-height: 1.4;
    text-transform: uppercase;
}

/* El contador acompaña la sección sin reemplazar su nombre ni el estado de navegación activo. */
.workspace-unread {
    margin-left: auto;
    min-width: 22px;
    padding: 2px 6px;
    border-radius: 12px;
    color: #153b64;
    background: #2db3a333;
    font-size: .75rem;
    text-align: center;
}

.workspace-navigation a[aria-current='page'] .workspace-unread {
    color: inherit;
    background: #ffffff33;
}

</style>
