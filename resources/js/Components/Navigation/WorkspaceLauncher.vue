<script setup>
import {usePage} from '@inertiajs/vue3';
import {VMenu} from 'vuetify/components';
import AppIcon from '../UI/AppIcon.vue';
import {administrationGroups, workspaceIcons, workspaceNav} from '../../support/useNavigationContext';

const page = usePage();
const sections = [
    {title: 'Gestión', links: workspaceNav.gestion.map(([label, href]) => [label, href, workspaceIcons[label]])},
    {title: 'Administración', links: administrationGroups(false).flatMap(({items}) =>
        items.map(([label, section, icon]) => [label, '/admin/' + section, icon]))},
];
const total = sections.reduce((count, section) => count + section.links.length, 0);
</script>

<template>
    <VMenu location="bottom end" :offset="10">
        <template #activator="{props}">
            <button v-bind="props" class="launcher-trigger" type="button" aria-label="Mis aplicaciones" title="Mis aplicaciones">
                <AppIcon name="grid"/>
            </button>
        </template>
        <div class="launcher">
            <header class="launcher-heading"><AppIcon name="grid"/><h2>Mis aplicaciones</h2><span>{{ total }} módulos</span></header>
            <section v-for="section in sections" :key="section.title">
                <h3>{{ section.title }} <span>{{ section.links.length }}</span></h3>
                <nav :aria-label="section.title">
                    <a v-for="[label, href, icon] in section.links" :key="href" :href="href"
                       :aria-current="page.url.split(/[?#]/)[0] === href ? 'page' : undefined">
                        <span class="launcher-icon"><AppIcon :name="href === '/admin/organizacion' ? 'building' : icon"/></span>
                        <span>{{ label }}</span>
                    </a>
                </nav>
            </section>
        </div>
    </VMenu>
</template>

<style scoped>
.launcher-trigger {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border: 0;
    border-radius: 10px;
    background: #e7f1f1;
    color: #1c6978;
    cursor: pointer;
}

.launcher {
    width: min(380px, calc(100vw - 32px));
    max-height: min(78dvh, 580px);
    overflow: auto;
    border-radius: 12px;
    background: white;
    color: #153b64;
    box-shadow: 0 8px 24px #153b6429;
}

.launcher-heading {
    margin: 0;
    padding: 12px 14px;
    background: #1c6978;
    color: white;
    font-size: 1rem;
}

.launcher section {
    padding: 12px 14px;
}

.launcher h3 {
    margin: 0 0 8px;
    font-size: .875rem;
}

.launcher nav {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
}

.launcher a {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    min-height: 62px;
    padding: 6px;
    border-radius: 8px;
    background: #f3f7f8;
    color: inherit;
    text-align: center;
    text-decoration: none;
    font-size: .78rem;
    line-height: 1.25;
}

.launcher :deep(svg),
.launcher-trigger :deep(svg) {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.launcher a:hover,
.launcher a[aria-current="page"],
.launcher-trigger:hover {
    background: #d5eeeb;
}

.launcher a:focus-visible,
.launcher-trigger:focus-visible {
    outline: 2px solid #1c6978;
    outline-offset: 2px;
}

.launcher-heading {
    display: flex;
    align-items: center;
    gap: 8px;
}

.launcher-heading h2 {
    margin: 0;
    color: inherit;
    font: 700 1rem "Space Grotesk", sans-serif;
}

.launcher-heading span {
    margin-inline-start: auto;
    padding: 3px 8px;
    border-radius: 999px;
    background: #ffffff26;
    white-space: nowrap;
    font-size: .72rem;
}

.launcher section + section {
    border-top: 1px solid #153b6412;
}

.launcher h3 {
    display: flex;
    justify-content: space-between;
    text-transform: uppercase;
    letter-spacing: .035em;
    color: #1c6978;
    font-size: .75rem;
}

.launcher h3 span {
    color: #526b82;
}

.launcher-icon {
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: white;
}

.launcher a[aria-current="page"] {
    font-weight: 700;
}

.launcher a[aria-current="page"] .launcher-icon {
    background: #1c6978;
    color: white;
}

@media (max-width: 340px) {
    .launcher nav {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
