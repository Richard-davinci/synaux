<script setup>
import './public-screen.css';
import {computed} from 'vue';
import {useForm, usePage} from '@inertiajs/vue3';
import B from '../../Components/UI/AppButton.vue';
import F from '../../Components/UI/FormField.vue';
import T from '../../Components/UI/PageTitle.vue';
import I from '../../Components/UI/AppIcon.vue';
import {useSubmit} from '../../support/useSubmit';

const props = defineProps({data: Object});
const page = usePage();
const submit = useSubmit();
const form = useForm({name: '', email: '', topic: 'Consulta general', message: ''});
// El vínculo telefónico conserva solo los caracteres válidos para iniciar una llamada desde el dispositivo.
const phoneHref = computed(() => {
    const phone = props.data.contact?.phone?.trim();
    return phone ? `tel:${phone.replace(/[^\d+]/g, '')}` : null;
});

// La confirmación representa el envío registrado o el estado de ejemplo del prototipo.
const sent = computed(() => page.url.includes('enviado=1') || props.data.referenceKey === 'contacto-enviado');
</script>

<template>
    <!-- Contacto separa la consulta general del recorrido para pedir un presupuesto. -->
    <section class="page shell public-editorial public-typography" data-public-screen>
        <T class="public-page-heading" description="Si todavía estás definiendo qué necesitás, contanos tu idea y te orientamos sobre cómo empezar." eyebrow="Contacto"
           title="Hablemos de tu proyecto"/>
        <div class="editorial-split">
            <div class="editorial-panel contact-form-panel">
                <div v-if="sent" class="contact-success" role="status">
                    <I class="editorial-icon" name="check"/>
                    <h2>Recibimos tu consulta</h2>
                    <p>Tu mensaje quedó registrado para su revisión.</p>
                    <B href="/contacto" variant="secondary">Enviar otra consulta</B>
                </div>
                <form v-else aria-labelledby="contact-form-title"
                      @submit.prevent="submit(form, '/contacto', {previewTarget:'contacto-enviado'})">
                    <h2 id="contact-form-title">Dejanos tu consulta</h2>
                    <div class="field-row">
                        <F v-model="form.name" :error="form.errors.name" autocomplete="name" label="Nombre" required/>
                        <F v-model="form.email" :error="form.errors.email" autocomplete="email" label="Correo" required
                           type="email"/>
                    </div>
                    <F v-model="form.topic" :error="form.errors.topic" :options="['Consulta general', ...data.services.map(s => s.name)]"
                       label="Tema" required
                       type="select"/>
                    <F v-model="form.message" :error="form.errors.message" hint="No incluyas información sensible." label="Mensaje" maxlength="10000" minlength="10"
                       placeholder="¿Qué querés lograr? Si tenés una fecha en mente, contanos cuál."
                       required
                       type="textarea"/>
                    <B :disabled="form.processing" arrow
                       type="submit">{{ form.processing ? 'Enviando…' : 'Enviar consulta' }}</B>
                </form>
            </div>
            <aside class="editorial-panel contact-next">
                <div class="contact-next-heading">
                    <I class="editorial-icon" name="file"/>
                    <h2>¿Ya sabés qué servicio necesitás?</h2>
                </div>
                <p>Elegí un servicio y prepará una solicitud para que podamos cotizar tu proyecto.</p>
                <B v-if="!$page.props.auth?.es_cuenta_interna || data.preview" arrow
                   href="/solicitudes/nueva"
                   variant="secondary">Preparar mi solicitud</B>

                <!-- Publica solo los medios de contacto presentes en los datos de Administración. -->
                <section v-if="data.contact?.email || data.contact?.phone || data.contact?.address"
                         aria-labelledby="contact-details-title" class="contact-data">
                    <h3 id="contact-details-title">Datos de contacto</h3>
                    <dl>
                        <div v-if="data.contact.email">
                            <dt>Correo</dt>
                            <dd><a :href="'mailto:' + data.contact.email">{{ data.contact.email }}</a></dd>
                        </div>
                        <div v-if="data.contact.phone">
                            <dt>Teléfono</dt>
                            <dd><a :href="phoneHref">{{ data.contact.phone }}</a></dd>
                        </div>
                        <div v-if="data.contact.address">
                            <dt>Dirección</dt>
                            <dd>{{ data.contact.address }}</dd>
                        </div>
                    </dl>
                </section>
            </aside>
        </div>
    </section>
</template>

<style scoped>
.contact-form-panel {
    border-top: 3px solid #2db3a3;
}

.contact-form-panel h2 {
    margin-bottom: 20px;
}

.contact-next {
    background: #f5f9fa;
}

/* El icono comparte la fila del título y los datos comerciales quedan juntos debajo de la acción. */
.contact-next-heading {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
    gap: 10px;
    margin-bottom: 12px;
}

.contact-next-heading .editorial-icon {
    margin: 0;
}

.contact-next-heading h2 {
    margin: 4px 0 0;
}

/* Cada dato de contacto ocupa una fila compacta con rótulo y valor alineados. */
.contact-data {
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid #1f6f7f26;
}

.contact-data h3 {
    margin: 0 0 12px;
    color: #153b64;
    font-size: 1.1rem;
}

.contact-data dl {
    display: grid;
    gap: 12px;
    margin: 0;
}

.contact-data dl > div {
    display: grid;
    grid-template-columns: minmax(72px, auto) minmax(0, 1fr);
    align-items: baseline;
    gap: 12px;
}

.contact-data dt {
    color: #446075;
    font-size: .85rem;
    font-weight: 700;
}

.contact-data dd {
    margin: 2px 0 0;
    color: #153b64;
    overflow-wrap: anywhere;
    text-align: right;
}

.contact-data a {
    color: #1f6f7f;
    text-decoration-thickness: 1px;
    text-underline-offset: 3px;
}
</style>
