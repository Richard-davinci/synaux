<script setup>
import {computed, reactive, ref} from 'vue';
import {Head, useForm} from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import B from '../Components/UI/AppButton.vue';
import F from '../Components/UI/FormField.vue';
import I from '../Components/UI/AppIcon.vue';
import PageTitle from '../Components/UI/PageTitle.vue';
import CamposUbicacion from '../Components/Cuenta/CamposUbicacion.vue';
import TarjetaPerfil from '../Components/Cuenta/TarjetaPerfil.vue';
import {date, initials} from '../support/formatters';
import {demoNotice} from '../support/prototype';
import {useNavigationContext} from '../support/useNavigationContext';
import '../../css/panel.css';

// Cada tarjeta edita solo sus datos. Los valores de consulta provienen del perfil guardado.
const props = defineProps({profile: Object, preview: Boolean});
const valoresCampos = (datos, claves) => Object.fromEntries(claves.map(clave => [clave, datos?.[clave] ?? '']));
const clavesUbicacion = ['country', 'region', 'city'];

// El CUIT admite escritura libre y se presenta con los separadores habituales al salir del campo.
function formatearCuit(valor) {
    const digitos = String(valor ?? '').replace(/\D/g, '');
    return digitos.length === 11
        ? `${digitos.slice(0, 2)}-${digitos.slice(2, 10)}-${digitos.slice(10)}`
        : String(valor ?? '');
}

// El límite cuenta solo números para permitir los dos guiones del formato visible.
function limitarCuit(valor) {
    let cantidad = 0;
    return [...String(valor ?? '')].filter(caracter => {
        if (/\d/.test(caracter)) return ++cantidad <= 11;
        return caracter === '-' && cantidad > 0 && cantidad < 11;
    }).join('');
}

const valores = {
    contacto: () => ({
        ...valoresCampos(props.profile, ['name', 'email', 'phone']), current_password: '',
        foto_perfil_archivo: null, quitar_foto_perfil: false
    }),
    organizacion: () => ({
        company: props.profile.company ?? '',
        details: valoresCampos(props.profile.details, ['position', 'website', 'cuit'])
    }),
    ubicacion: () => ({details: {location: valoresCampos(props.profile.details?.location, clavesUbicacion)}}),
    domicilio: () => ({
        address: props.profile.address ?? '',
        details: {billing_address: valoresCampos(props.profile.details?.billing_address, [...clavesUbicacion, 'street', 'number', 'unit', 'postal_code'])},
    }),
    clave: () => ({current_password: '', password: '', password_confirmation: ''}),
};
const formularios = Object.fromEntries(Object.entries(valores).map(([seccion, crear]) => [seccion, useForm(crear())]));
const {
    contacto: contactoForm, organizacion: organizacionForm, ubicacion: ubicacionForm,
    domicilio: domicilioForm, clave: passwordForm,
} = formularios;
const editando = reactive({});
const selectorFoto = ref(null);
const fotoTemporal = ref(null);
const fotoPerfilVisible = computed(() => fotoTemporal.value || (contactoForm.quitar_foto_perfil ? null : props.profile.foto_perfil));
const emailChanged = computed(() => contactoForm.email.trim().toLowerCase() !== props.profile.email);
const {accountRole, panelCuenta} = useNavigationContext();
// Los integrantes del equipo administran aquí su cuenta personal. La ficha de la empresa tiene su propia sección.
const esCuentaEquipo = computed(() => Boolean(props.profile.is_admin || props.profile.correo_fijo));
const accountDescription = 'Actualizá tus datos de contacto y tu contraseña.';

const conDatos = filas => filas.filter(([, dato]) => dato);
const filasUbicacion = ubicacion => [
    ['País', ubicacion?.country], ['Provincia, estado o región', ubicacion?.region], ['Localidad o ciudad', ubicacion?.city],
];
const datosContacto = computed(() => conDatos([
    ['Nombre y apellido', props.profile.name], ['Correo de ingreso y contacto', props.profile.email],
    ['Teléfono o WhatsApp', props.profile.phone],
]));
const datosOrganizacion = computed(() => conDatos([
    ['Empresa u organización', props.profile.company], ['Cargo', props.profile.details?.position],
    ['CUIT de la organización', props.profile.details?.cuit ? formatearCuit(props.profile.details.cuit) : null],
    ['Sitio web', props.profile.details?.website],
]));
const datosUbicacion = computed(() => conDatos(filasUbicacion(props.profile.details?.location)));
const datosDomicilio = computed(() => {
    const domicilio = props.profile.details?.billing_address;
    const filas = conDatos([
        ['Calle y número', [domicilio?.street, domicilio?.number].filter(Boolean).join(' ')],
        ['Piso y departamento', domicilio?.unit], ['Código postal', domicilio?.postal_code],
        ...filasUbicacion(domicilio),
    ]);
    return filas.length ? filas : conDatos([['Dirección de contacto anterior', props.profile.address]]);
});

function copiarUbicacion() {
    Object.assign(domicilioForm.details.billing_address, valoresCampos(props.profile.details?.location, clavesUbicacion));
}

function liberarFotoTemporal() {
    if (fotoTemporal.value?.startsWith('blob:')) URL.revokeObjectURL(fotoTemporal.value);
    fotoTemporal.value = null;
}

function elegirFoto(evento) {
    const archivo = evento.target.files?.[0];
    if (!archivo) return;
    liberarFotoTemporal();
    contactoForm.foto_perfil_archivo = archivo;
    contactoForm.quitar_foto_perfil = false;
    fotoTemporal.value = URL.createObjectURL(archivo);
    evento.target.value = '';
}

function quitarFoto() {
    liberarFotoTemporal();
    contactoForm.foto_perfil_archivo = null;
    contactoForm.quitar_foto_perfil = true;
    if (selectorFoto.value) selectorFoto.value.value = '';
}

// Al abrir o cancelar se parte de los datos guardados y se descarta solo el borrador de esa tarjeta.
function cambiarEdicion(seccion, estado) {
    if (seccion === 'contacto') liberarFotoTemporal();
    formularios[seccion].defaults(valores[seccion]());
    formularios[seccion].resetAndClearErrors();
    editando[seccion] = estado;
}

function guardar(seccion) {
    if (props.preview) {
        demoNotice.value = 'Vista de referencia: los cambios no se guardan en cuentas reales.';
        return;
    }
    const opciones = {preserveScroll: true, onSuccess: () => cambiarEdicion(seccion, false)};
    if (seccion === 'clave') {
        passwordForm.put('/mi-perfil/clave', {...opciones, onFinish: () => passwordForm.reset()});
    } else if (seccion === 'contacto' && contactoForm.foto_perfil_archivo) {
        // PHP solo recibe archivos multipart de forma confiable mediante POST.
        contactoForm.post('/mi-perfil', opciones);
    } else {
        formularios[seccion].patch('/mi-perfil', {
            ...opciones,
            onFinish: seccion === 'contacto' ? () => contactoForm.reset('current_password') : undefined,
        });
    }
}
</script>

<template>
    <Head title="Mi perfil"/>
    <PublicLayout>
        <section class="page shell workspace-view account-profile">
            <PageTitle :description="accountDescription" eyebrow="Mi cuenta" title="Mi perfil">
                <B v-if="panelCuenta !== '/mi-perfil'" :href="panelCuenta" compact variant="secondary">← Volver al
                    panel</B>
            </PageTitle>
            <div class="account-grid">
                <!-- La ficha identifica la cuenta y da acceso directo a cada formulario. -->
                <aside class="account-sidebar">
                    <v-card class="card account-summary">
                        <div class="account-identity">
                            <span :class="{'account-avatar-con-foto': profile.foto_perfil}" class="account-avatar">
                                <img v-if="profile.foto_perfil" :alt="'Foto de ' + profile.name"
                                     :src="profile.foto_perfil"/>
                                <span v-else aria-hidden="true">{{ initials(profile.name) }}</span>
                            </span>
                            <h2>{{ profile.name }}</h2>
                        </div>
                        <p class="account-email">{{ profile.email }}</p>
                        <span class="account-role"><I
                            name="user"/>{{ accountRole || (profile.is_admin ? 'Administrador' : 'Cliente') }}</span>
                        <p v-if="profile.created_at" class="account-help">Cuenta creada el {{
                                date(profile.created_at)
                            }}</p>
                        <nav aria-label="Secciones de Mi perfil">
                            <a href="#datos-personales">Datos personales</a>
                            <template v-if="!esCuentaEquipo">
                                <a href="#organizacion">Organización</a>
                                <a href="#ubicacion">Ubicación</a>
                                <a href="#facturacion">Domicilio de facturación</a>
                            </template>
                            <a href="#seguridad">Seguridad</a>
                        </nav>
                    </v-card>
                </aside>
                <div class="account-panels">
                    <TarjetaPerfil id="datos-personales" :datos="datosContacto" :editando="editando.contacto"
                                   :guardando="contactoForm.processing" :modificado="contactoForm.isDirty"
                                   accion-guardar="Guardar contacto" icono="user"
                                   titulo="Datos personales y contacto"
                                   @cancelar="cambiarEdicion('contacto', false)"
                                   @editar="cambiarEdicion('contacto', true)"
                                   @guardar="guardar('contacto')">
                        <div class="account-fields">
                            <div class="account-photo-editor account-field-wide">
                                <span :class="{'account-avatar-con-foto': fotoPerfilVisible}"
                                      class="account-photo-preview">
                                    <img v-if="fotoPerfilVisible" :src="fotoPerfilVisible"
                                         alt="Vista previa de la foto de perfil"/>
                                    <span v-else aria-hidden="true">{{ initials(profile.name) }}</span>
                                </span>
                                <div class="account-photo-controls">
                                    <strong>Foto de perfil</strong>
                                    <p>JPG, PNG o WebP · hasta 2 MB</p>
                                    <div class="account-photo-actions">
                                        <B :disabled="contactoForm.processing" compact type="button" variant="secondary"
                                           @click="selectorFoto?.click()">{{
                                                fotoPerfilVisible ? 'Cambiar foto' : 'Elegir foto'
                                            }}</B>
                                        <B v-if="fotoPerfilVisible" :disabled="contactoForm.processing" compact type="button"
                                           variant="neutro" @click="quitarFoto">Quitar foto</B>
                                        <input ref="selectorFoto" :disabled="contactoForm.processing" accept="image/jpeg,image/png,image/webp"
                                               aria-label="Elegir foto de perfil"
                                               class="account-file-input"
                                               type="file" @change="elegirFoto"/>
                                    </div>
                                    <small v-if="contactoForm.errors.foto_perfil_archivo" class="error" role="alert">
                                        {{ contactoForm.errors.foto_perfil_archivo }}
                                    </small>
                                </div>
                            </div>
                            <F v-model="contactoForm.name" :error="contactoForm.errors.name" autocomplete="name" label="Nombre y apellido"
                               maxlength="255" required/>
                            <!-- El correo del equipo se puede leer y copiar mientras se editan los demás datos. -->
                            <F v-model="contactoForm.email" :class="{'account-email-fixed': profile.correo_fijo}" :error="contactoForm.errors.email"
                               :hint="profile.correo_fijo ? 'El correo del equipo es fijo.' : undefined" :readonly="profile.correo_fijo"
                               :required="!profile.correo_fijo"
                               autocomplete="email" label="Correo de ingreso y contacto" maxlength="254"
                               type="email"/>
                            <F v-if="emailChanged" v-model="contactoForm.current_password" :error="contactoForm.errors.current_password"
                               autocomplete="current-password" class="account-field-wide"
                               hint="Confirmá tu identidad para cambiar el correo con el que ingresás."
                               label="Contraseña actual para cambiar el correo" required
                               type="password"/>
                            <F v-model="contactoForm.phone" :error="contactoForm.errors.phone" autocomplete="tel"
                               label="Teléfono o WhatsApp (opcional)" maxlength="50"
                               placeholder="Ej.: +54 9 221 555 0123" type="tel"/>
                        </div>
                    </TarjetaPerfil>
                    <TarjetaPerfil v-if="!esCuentaEquipo" id="organizacion" :datos="datosOrganizacion" :editando="editando.organizacion"
                                   :guardando="organizacionForm.processing" :modificado="organizacionForm.isDirty"
                                   accion-guardar="Guardar organización"
                                   icono="folder" titulo="Organización"
                                   vacio="Sin datos de organización."
                                   @cancelar="cambiarEdicion('organizacion', false)"
                                   @editar="cambiarEdicion('organizacion', true)"
                                   @guardar="guardar('organizacion')">
                        <div class="account-fields">
                            <F v-model="organizacionForm.company" :error="organizacionForm.errors.company"
                               autocomplete="organization" label="Empresa u organización" maxlength="255"/>
                            <F v-model="organizacionForm.details.position" :error="organizacionForm.errors['details.position']"
                               autocomplete="organization-title"
                               label="Cargo" maxlength="120"/>
                            <F :error="organizacionForm.errors['details.cuit']" :model-value="organizacionForm.details.cuit"
                               hint="11 dígitos, con o sin guiones."
                               inputmode="numeric"
                               label="CUIT de la organización" maxlength="13"
                               placeholder="30-12345678-9"
                               @blur="organizacionForm.details.cuit = formatearCuit(organizacionForm.details.cuit)"
                               @update:model-value="organizacionForm.details.cuit = limitarCuit($event)"/>
                            <F v-model="organizacionForm.details.website" :error="organizacionForm.errors['details.website']" autocomplete="url"
                               class="account-field-wide" label="Sitio web" maxlength="255" placeholder="https://ejemplo.com"
                               type="url"/>
                        </div>
                    </TarjetaPerfil>
                    <TarjetaPerfil v-if="!esCuentaEquipo" id="ubicacion" :datos="datosUbicacion" :editando="editando.ubicacion"
                                   :guardando="ubicacionForm.processing" :modificado="ubicacionForm.isDirty"
                                   accion-guardar="Guardar ubicación"
                                   icono="location" titulo="Ubicación"
                                   vacio="Sin ubicación guardada."
                                   @cancelar="cambiarEdicion('ubicacion', false)"
                                   @editar="cambiarEdicion('ubicacion', true)"
                                   @guardar="guardar('ubicacion')">
                        <div class="account-fields">
                            <CamposUbicacion v-model="ubicacionForm.details.location" :errores="ubicacionForm.errors"
                                             prefijo="details.location"/>
                        </div>
                    </TarjetaPerfil>
                    <TarjetaPerfil v-if="!esCuentaEquipo" id="facturacion" :datos="datosDomicilio"
                                   :editando="editando.domicilio"
                                   :guardando="domicilioForm.processing" :modificado="domicilioForm.isDirty"
                                   accion-guardar="Guardar domicilio"
                                   icono="receipt" titulo="Domicilio de facturación"
                                   vacio="Sin domicilio de facturación guardado."
                                   @cancelar="cambiarEdicion('domicilio', false)"
                                   @editar="cambiarEdicion('domicilio', true)"
                                   @guardar="guardar('domicilio')">
                        <B v-if="datosUbicacion.length" class="account-copy-location" compact type="button"
                           variant="secondary" @click="copiarUbicacion">Usar mi ubicación</B>
                        <div class="account-fields">
                            <CamposUbicacion v-model="domicilioForm.details.billing_address"
                                             :errores="domicilioForm.errors"
                                             facturacion prefijo="details.billing_address"/>
                            <F v-model="domicilioForm.details.billing_address.postal_code" :error="domicilioForm.errors['details.billing_address.postal_code']"
                               autocomplete="section-facturacion billing postal-code" label="Código postal"
                               maxlength="16"/>
                            <F v-model="domicilioForm.details.billing_address.street" :error="domicilioForm.errors['details.billing_address.street']" autocomplete="section-facturacion billing address-line1"
                               label="Calle"
                               maxlength="150"/>
                            <F v-model="domicilioForm.details.billing_address.number" :error="domicilioForm.errors['details.billing_address.number']" label="Número"
                               maxlength="20"/>
                            <F v-model="domicilioForm.details.billing_address.unit" :error="domicilioForm.errors['details.billing_address.unit']"
                               autocomplete="section-facturacion billing address-line2" label="Piso y departamento"
                               maxlength="40"/>
                            <F v-if="profile.address || domicilioForm.address" v-model="domicilioForm.address"
                               :error="domicilioForm.errors.address" class="account-field-wide"
                               hint="Se usa cuando todavía no guardaste un domicilio de facturación."
                               label="Dirección de contacto anterior" maxlength="500"/>
                        </div>
                    </TarjetaPerfil>
                    <TarjetaPerfil id="seguridad" :editando="editando.clave" :guardado-deshabilitado="preview"
                                   :guardando="passwordForm.processing" :modificado="passwordForm.isDirty"
                                   accion-editar="Cambiar contraseña"
                                   accion-guardar="Cambiar contraseña" icono="check"
                                   titulo="Seguridad"
                                   @cancelar="cambiarEdicion('clave', false)" @editar="cambiarEdicion('clave', true)"
                                   @guardar="guardar('clave')">
                        <p v-if="preview" class="account-note">El cambio de contraseña no está disponible en esta
                            vista.</p>
                        <F v-model="passwordForm.current_password" :disabled="preview" :error="passwordForm.errors.current_password"
                           autocomplete="current-password" label="Contraseña actual" required
                           type="password"/>
                        <F v-model="passwordForm.password" :disabled="preview" :error="passwordForm.errors.password"
                           autocomplete="new-password" hint="Usá al menos 8 caracteres y una contraseña diferente de la actual." label="Nueva contraseña"
                           minlength="8" required
                           type="password"/>
                        <F v-model="passwordForm.password_confirmation" :disabled="preview"
                           :error="passwordForm.errors.password_confirmation" autocomplete="new-password" label="Repetí la nueva contraseña" minlength="8" required
                           type="password"/>
                    </TarjetaPerfil>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
/* El perfil usa la escala del panel y reserva más espacio para los datos que para la navegación local. */
.account-grid {
    --account-offset: calc(var(--navbar-height, 76px) + var(--workspace-bar-height, 0px) + 16px);
    display: grid;
    grid-template-columns: minmax(220px, 252px) minmax(0, 1fr);
    gap: clamp(16px, 2vw, 24px);
    align-items: start;
}

.account-sidebar {
    position: sticky;
    top: var(--account-offset);
    min-width: 0;
}

.account-profile .account-summary {
    padding: 18px;
}

.account-identity {
    display: flex;
    align-items: center;
    gap: 12px;
}

.account-avatar {
    display: grid;
    flex: 0 0 44px;
    height: 44px;
    place-items: center;
    border-radius: 50%;
    background: #153b64;
    color: #fff;
    font-size: 1rem;
    font-weight: 700;
    overflow: hidden;
}

.account-avatar img,
.account-photo-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.account-profile .account-identity h2 {
    margin: 0;
    font-size: 1rem;
    overflow-wrap: anywhere;
}

.account-summary .account-email {
    margin: 10px 0 12px;
    overflow-wrap: anywhere;
}

.account-role {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 9px;
    background: #f5f9fa;
    border: 1px solid #1f6f7f33;
    border-radius: 20px;
    color: #153b64;
    font-size: .8rem;
    font-weight: 700;
}

.account-role .icon {
    width: 15px;
    height: 15px;
}

.account-summary .account-help {
    margin: 8px 0 0;
    font-size: .8rem;
}

.account-sidebar nav {
    display: grid;
    margin-top: 14px;
    border-top: 1px solid #1f6f7f22;
    padding-top: 4px;
}

.account-sidebar nav a {
    display: flex;
    align-items: center;
    min-height: 44px;
    padding: 4px 8px;
    border-radius: 6px;
    color: #153b64;
    font-size: .9rem;
    font-weight: 700;
    text-decoration: none;
}

.account-sidebar nav a:hover {
    background: #f5f9fa;
    text-decoration: underline;
}

.account-sidebar nav a:focus-visible {
    outline: 2px solid #1f6f7f;
    outline-offset: 2px;
}

/* Las tarjetas y los campos comparten alineación, y los enlaces dejan la sección debajo del encabezado fijo. */
.account-panels {
    display: grid;
    gap: 20px;
    min-width: 0;
}

.account-panels > .card {
    padding: clamp(18px, 2vw, 28px);
    scroll-margin-top: var(--account-offset);
}

.account-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
    column-gap: 16px;
}

/* La ayuda queda debajo de su campo y el correo fijo conserva el contraste del texto. */
.account-email-fixed :deep(.v-field) {
    background: #f5f9fa;
}

.account-field-wide {
    grid-column: 1 / -1;
}

.account-photo-editor {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 8px;
    padding: 16px;
    border: 1px solid #d4e3e8;
    border-radius: 10px;
    background: #f5f9fa;
}

.account-photo-preview {
    display: grid;
    flex: 0 0 76px;
    width: 76px;
    height: 76px;
    place-items: center;
    overflow: hidden;
    border: 2px solid #d4e3e8;
    border-radius: 50%;
    background: #153b64;
    color: #fff;
    font-size: 1.25rem;
    font-weight: 700;
}

.account-photo-preview.account-avatar-con-foto {
    background: #fff;
}

.account-photo-controls {
    display: grid;
    gap: 4px;
    min-width: 0;
}

.account-photo-controls > p {
    margin: 0;
    color: #446075;
    font-size: .85rem;
}

.account-photo-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 5px;
}

.account-file-input {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    clip-path: inset(50%);
}

.account-photo-controls .error {
    color: #a23c46;
    font-size: .85rem;
}

.account-copy-location {
    margin-bottom: 14px;
}

.account-note {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 12px;
    background: #f5f9fa;
    border-radius: 8px;
    font-size: .9rem;
}

.account-note .icon {
    width: 18px;
    height: 18px;
    flex: 0 0 18px;
}

@media (max-width: 900px) {
    .account-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .account-sidebar {
        position: static;
    }

    .account-sidebar nav {
        display: flex;
        flex-wrap: wrap;
        gap: 0 8px;
    }
}

@media (max-width: 600px) {
    .account-fields {
        grid-template-columns: minmax(0, 1fr);
    }

    .account-photo-editor {
        align-items: flex-start;
        padding: 12px;
    }

    .account-photo-preview {
        flex-basis: 60px;
        width: 60px;
        height: 60px;
    }
}
</style>
