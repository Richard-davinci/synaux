<script setup>
import {computed, ref} from 'vue';
import {Head, useForm} from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import PageTitle from '../Components/UI/PageTitle.vue';
import F from '../Components/UI/FormField.vue';
import TarjetaPerfil from '../Components/Cuenta/TarjetaPerfil.vue';
import '../../css/panel.css';

// El formulario comparte los datos del emisor entre las cuentas de Administración.
const props = defineProps({organizacion: Object, equipo: Array});
const valores = () => ({
    name: props.organizacion.razon_social ?? '',
    cuit: props.organizacion.cuit ?? '',
    email: props.organizacion.correo ?? '',
    phone: props.organizacion.telefono ?? '',
    address: props.organizacion.domicilio ?? '',
});
const form = useForm(valores());
const editando = ref(false);
const datos = computed(() => [
    ['Nombre legal o razón social', props.organizacion.razon_social],
    ['CUIT', props.organizacion.cuit],
    ['Correo comercial', props.organizacion.correo],
    ['Teléfono comercial', props.organizacion.telefono],
    ['Domicilio', props.organizacion.domicilio],
].filter(([, valor]) => valor));
// El dominio del equipo tiene su propio guardado, separado de los datos fiscales.
const dominio = useForm({dominio_correo_equipo: props.organizacion.dominio_correo_equipo ?? ''});
const editandoDominio = ref(false);

function editarDominio(estado) {
    dominio.defaults('dominio_correo_equipo', props.organizacion.dominio_correo_equipo ?? '').resetAndClearErrors();
    editandoDominio.value = estado;
}

function guardarDominio() {
    dominio.patch('/admin/organizacion/dominio-equipo', {preserveScroll: true, onSuccess: () => editarDominio(false)});
}

const roles = {administrador: 'Administrador', supervisor: 'Supervisor', profesional: 'Profesional interno'};

function cambiarEdicion(estado) {
    form.defaults(valores()).resetAndClearErrors();
    editando.value = estado;
}

function guardar() {
    form.patch('/admin/organizacion', {preserveScroll: true, onSuccess: () => cambiarEdicion(false)});
}
</script>

<template>
    <Head title="Datos de la organización"/>
    <PublicLayout>
        <section class="page workspace-view organization-settings-view">
            <div class="organization-settings-content">
                <PageTitle :description="organizacion.tipo === 'empresa' ? 'Empresa' : 'Profesional independiente'" :title="organizacion.nombre"
                           eyebrow="Administración"/>
                <div class="ficha-organizacion">
                    <TarjetaPerfil id="emision" :datos="datos" :editando="editando" :guardando="form.processing"
                                   :modificado="form.isDirty"
                                   accion-guardar="Guardar datos de emisión" icono="file"
                                   titulo="Datos de emisión" vacio="Agregá los datos que se usarán en los próximos presupuestos."
                                   @cancelar="cambiarEdicion(false)" @editar="cambiarEdicion(true)" @guardar="guardar">
                        <F v-model="form.name" :error="form.errors.name" label="Nombre legal o razón social" maxlength="255"
                           required/>
                        <F v-model="form.cuit" :error="form.errors.cuit" hint="11 dígitos, con o sin guiones."
                           label="CUIT (opcional)" maxlength="13"/>
                        <F v-model="form.email" :error="form.errors.email" label="Correo comercial" maxlength="254" required
                           type="email"/>
                        <F v-model="form.phone" :error="form.errors.phone" label="Teléfono comercial (opcional)" maxlength="50"
                           type="tel"/>
                        <F v-model="form.address" :error="form.errors.address" label="Domicilio (opcional)"
                           maxlength="500"/>

                    </TarjetaPerfil>
                    <TarjetaPerfil id="correo-equipo" :datos="organizacion.dominio_correo_equipo ? [['Dominio', organizacion.dominio_correo_equipo]] : []" :editando="editandoDominio"
                                   :guardando="dominio.processing"
                                   :modificado="dominio.isDirty"
                                   accion-guardar="Guardar dominio" icono="user"
                                   titulo="Correo del equipo" vacio="Configurá el dominio que usarán las nuevas cuentas del equipo."
                                   @cancelar="editarDominio(false)" @editar="editarDominio(true)"
                                   @guardar="guardarDominio">
                        <F v-model="dominio.dominio_correo_equipo" :error="dominio.errors.dominio_correo_equipo" hint="Ingresá el dominio a la derecha de @." label="Dominio corporativo"
                           maxlength="253" placeholder="empresa.com"
                           required/>
                    </TarjetaPerfil>
                    <v-card v-if="equipo.length" aria-labelledby="titulo-equipo" class="card equipo-organizacion"
                            tag="section">
                        <h2 id="titulo-equipo">Equipo</h2>
                        <ul>
                            <li v-for="miembro in equipo" :key="miembro.id">
                                <strong>{{ miembro.nombre }}</strong><span>{{ roles[miembro.rol] }}</span>
                            </li>
                        </ul>
                    </v-card>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
/* El fondo suave hace que las tarjetas blancas y sus secciones se distingan del resto de Administración. */
.organization-settings-view {
    width: 100%;
    max-width: none;
    min-height: calc(100vh - var(--navbar-height, 76px));
    margin: 0;
    padding: clamp(28px, 4vw, 48px) clamp(20px, 3.5vw, 56px) 64px;
    background: #f5f9fa;
}

.organization-settings-content {
    width: min(1180px, 100%);
    margin-inline: auto;
}

/* La ficha conserva superficies limpias y reserva el turquesa para los íconos de sección. */
.ficha-organizacion {
    display: grid;
    gap: 18px;
}

.ficha-organizacion :deep(.tarjeta-perfil-encabezado) {
    padding-bottom: 12px;
    border-bottom: 1px solid #1f6f7f26;
}

.ficha-organizacion :deep(.tarjeta-perfil-encabezado .icon) {
    color: #1f6f7f;
}

.ficha-organizacion :deep(.tarjeta-perfil-datos > div:last-child:nth-child(odd)) {
    grid-column: 1 / -1;
}

.ficha-organizacion :deep(.tarjeta-perfil-datos > div:only-child) {
    grid-column: 1 / -1;
}

.equipo-organizacion {
    padding: 20px;
}

/* El encabezado separa la primera fila con su propio borde. */
.equipo-organizacion h2 {
    margin: 0;
    padding-bottom: 12px;
    border-bottom: 1px solid #1f6f7f26;
    font-size: 1.2rem;
}

.equipo-organizacion ul {
    margin: 0;
    padding: 0;
    list-style: none;
}

.equipo-organizacion li {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 8px;
    padding: 12px 0;
}

/* El borde superior de las filas siguientes separa a los integrantes. */
.equipo-organizacion li + li {
    border-top: 1px solid #1f6f7f26;
}

@media (max-width: 760px) {
    .organization-settings-view {
        padding-inline: 16px;
    }
}
</style>
