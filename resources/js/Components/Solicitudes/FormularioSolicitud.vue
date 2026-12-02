<script setup>
import {computed, nextTick, reactive, ref, toRef, watch} from 'vue';
import {useForm, usePage} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import I from '../UI/AppIcon.vue';
import ServicePicker from '../Catalog/ServicePicker.vue';
import TarjetasTipoCliente from '../Catalog/TarjetasTipoCliente.vue';
import RequestQuestions from './PreguntasSolicitud.vue';
import AdditionalServices from './ServiciosAdicionales.vue';
import RequestSummary from './ResumenSolicitud.vue';
import AsistenteEconomico from '../UI/AsistenteEconomico.vue';
import PasosAsistente from '../UI/PasosAsistente.vue';
import ResumenDocumentoMovil from '../UI/ResumenDocumentoMovil.vue';
import {resumenEstimacion} from '../../support/presentacionEstimacion';
import ReiniciarEstimacion from '../Estimates/ReiniciarEstimacion.vue';
import {useRequestPricing} from './usePreciosSolicitud';
import {useSubmit} from '../../support/useSubmit';

// Los borradores existentes se recuperan con sus datos y las solicitudes nuevas parten de la cuenta actual.
const props = defineProps({data: Object});
const page = usePage();
const old = props.data.selected?.status === 'draft' ? props.data.selected : null;
const estimate = props.data.selectedEstimate ?? props.data.estimates?.find(item => item.id === old?.estimate_id);
const pending = props.data.requestDraft ?? {};
// La vista de referencia anterior abre el nuevo paso final, igual que una solicitud retomada.
const step = ref(props.data.requestStep ?? (props.data.referenceKey === 'publicar-revision' ? 3 : 1));
const authenticated = computed(() => !!(page.props.auth || props.data.preview));
const handoff = useForm({});
// Los pasos permanecen visibles y el cambio de paso vuelve al inicio del formulario.
const wizard = ref(null);
watch(step, async () => {
    await nextTick();
    wizard.value?.scrollIntoView({block: 'start', behavior: 'instant'});
});
// El adicional abierto se conserva al volver al paso de servicios o recibir errores.
const expandedExtra = ref(null);
const pricingChanged = ref(false);
// La moneda se elige en las tarjetas del cliente y se comparte con el documento y sus importes.
const monedaVista = ref('');
// IVA y tasa son preferencias de visualización de esta estimación, no campos de la solicitud guardada.
const incluyeIva = ref(true);
const tasaIva = ref(21);

// Los datos de contacto se confirman en el mismo paso en que se envía la solicitud.
const labels = ['Servicios', 'Proyecto', 'Confirmar y enviar'];
const titulos = ['Elegí los servicios', 'Contanos qué necesitás', 'Confirmá tus datos de contacto'];
const submit = useSubmit();
// Un borrador conserva su instantánea, incluso si luego cambia el contacto de la cuenta.
const contact = old?.contact ?? props.data.accountContact ?? page.props.auth ?? {};
// Los borradores guardados traen respuestas con su etiqueta, mientras la sesión conserva los valores del formulario.
const extraQuestions = id => (props.data.requestQuestions?.[id] ?? []).filter(question => question.service_id != null);

function initialExtraAnswers(serviceId, previous = {}) {
    const values = Array.isArray(previous) ? Object.fromEntries(previous.map(answer => [answer.id, answer.value])) : {...previous};
    for (const question of extraQuestions(serviceId)) {
        if (question.input_type === 'multiple_choice') {
            values[question.id] = Array.isArray(values[question.id]) ? values[question.id].map(String) : [];
        }
    }
    return values;
}

const form = useForm({
    id: old?.id ?? null,
    estimate_id: estimate?.id ?? old?.estimate_id ?? null,
    preview_revision: null,
    service_id: estimate?.service_id ?? pending.service_id ?? old?.service_id ?? props.data.requestServiceId ?? props.data.services[0]?.database_id,
    title: pending.title ?? old?.title ?? '',
    description: pending.description ?? old?.description ?? props.data.requestInitialDescription ?? '',
    category: old?.category ?? '',
    skills: pending.skills ?? old?.skills?.join(', ') ?? '',
    visibility: page.props.stageTwo ? (old?.visibility ?? 'private') : 'private',
    budget_reference: pending.budget_reference ?? old?.budget_reference ?? '',
    desired_deadline: pending.desired_deadline ?? old?.desired_deadline ?? '',
    contact: {
        name: contact.name ?? '',
        email: contact.email ?? '',
        company: contact.company ?? '',
        phone: contact.phone ?? '',
        address: contact.address ?? '',
        cuit: contact.cuit ?? '',
    },
    additional_services: (pending.additional_services ?? old?.additional_services ?? []).map(item => ({
        service_id: item.service_id, quantity: item.quantity, notes: item.notes ?? '',
        answers: initialExtraAnswers(item.service_id, item.answers),
    })),
    answers: {...(pending.answers ?? old?.answers ?? (estimate
        ? Object.fromEntries((estimate.answers ?? []).map(answer => [answer.id, answer.value]))
        : props.data.requestInitialAnswers ?? {}))},
    publish: false,
});
watch(() => form.errors, errors => {
    const field = Object.keys(errors).find(field => field.startsWith('additional_services.'));
    if (field) expandedExtra.value = form.additional_services[Number(field.split('.')[1])] ?? null;
}, {deep: true});
const selectedService = computed(() => props.data.services.find(item => item.database_id == form.service_id));
const questions = computed(() => (props.data.requestQuestions?.[form.service_id] ?? []).filter(question => !question.from_project_description));
const preguntaTipoCliente = computed(() => questions.value.find(question => question.clave_sistema === 'tipo_cliente'));
// Si una instantánea antigua no trae el ID de la respuesta, se reconstruye desde su segmento estable.
if (estimate && preguntaTipoCliente.value && !form.answers[preguntaTipoCliente.value.id]) {
    const opcion = preguntaTipoCliente.value.options?.find(item => item.clave_segmento === props.data.requestEstimateClientType);
    if (opcion) form.answers[preguntaTipoCliente.value.id] = String(opcion.id);
}
const initializeAnswers = () => {
    for (const question of questions.value) {
        if (question.input_type === 'multiple_choice' && !Array.isArray(form.answers[question.id])) form.answers[question.id] = [];
    }
};
initializeAnswers();
const extras = computed(() => props.data.services.filter(item => item.database_id != form.service_id));
// La estimación del servidor solo se muestra como actual si coinciden todas las respuestas.
const estimateAnswers = computed(() => (estimate?.answers ?? old?.answers ?? []).filter(answer =>
    !estimate || String(answer.id) !== String(preguntaTipoCliente.value?.id)));
const pricing = reactive(useRequestPricing(toRef(props, 'data'), form, {
    estimate,
    old,
    selectedService,
    questions,
    extraQuestions
}));
watch(() => pricing.livePreview, result => {
    form.preview_revision = result?.revision ?? null;
});
// El resumen usa los mismos importes y estados que la hoja a lo largo de los tres pasos.
const resumenMovil = computed(() => resumenEstimacion(pricing,
    Boolean(estimate || selectedService.value || form.additional_services.some(item => item.service_id))));
const necesitaRevisionActual = computed(() => !estimate && !old && Boolean(selectedService.value));

// La acción conserva el texto de publicación cuando el cliente eligió visibilidad pública.
const textoEnvio = computed(() => form.visibility === 'public' ? 'Publicar solicitud' : 'Solicitar presupuesto');

const canSaveDraft = computed(() => form.title.trim().length >= 5 && form.description.trim().length >= 10);

// El CUIT admite hasta once dígitos y se muestra con el formato habitual al salir del campo.
function limitarCuit(valor) {
    let cantidad = 0;
    return [...String(valor ?? '')].filter(caracter => {
        if (/\d/.test(caracter)) return ++cantidad <= 11;
        return caracter === '-' && cantidad > 0 && cantidad < 11;
    }).join('');
}

function formatearCuit(valor) {
    const digitos = String(valor ?? '').replace(/\D/g, '');
    return digitos.length === 11 ? `${digitos.slice(0, 2)}-${digitos.slice(2, 10)}-${digitos.slice(10)}` : valor;
}

// La categoría se deriva del servicio y un mismo servicio no se repite como adicional.
watch(selectedService, (service, previous) => {
    if (previous && service?.database_id !== previous.database_id) form.answers = {};
    initializeAnswers();
    if (service) {
        form.category = service.category;
        form.additional_services = form.additional_services.filter(item => item.service_id != service.database_id);
    }
}, {immediate: true});
// El servicio sugerido y las respuestas vacías forman parte del estado inicial.
form.defaults();
const puedeReiniciar = computed(() => !old && Boolean(
    step.value > 1 || form.isDirty || estimate || props.data.requestDraft || props.data.pending
));

function extraName(id) {
    return props.data.services.find(item => item.database_id == id)?.name ?? 'Elegí un servicio';
}

// El visitante prepara el proyecto antes de ingresar; no se envía una solicitud hasta su confirmación autenticada.
function advance() {
    if (step.value === 1 && !selectedService.value) return;
    if (form.processing || handoff.processing) return;
    if (step.value === 3) {
        if (authenticated.value) save(true);
        return;
    }
    // Al completar el proyecto se obtiene el cálculo real y se conserva el avance antes del contacto.
    if (step.value === 2 && !props.data.preview) {
        prepareJourney('review');
        return;
    }
    step.value += 1;
}

function prepareJourney(destination) {
    handoff.transform(() => ({...form.data(), destination, preview_revision: form.preview_revision}));
    handoff.post('/solicitudes/preparar', {
        preserveScroll: true,
        // Volver a calcular puede devolver la misma URL y conservar el paso local de Inertia.
        onSuccess: result => {
            pricingChanged.value = false;
            if (['publicar', 'solicitud'].includes(result.props.screen) && result.props.requestStep === 3) step.value = 3;
        },
        onError: errors => {
            form.setError(errors);
            if (errors.pricing_revision) {
                pricingChanged.value = true;
                pricing.refresh();
            }
            step.value = Object.keys(errors).some(field => field === 'service_id' || field.startsWith('answers.') || field.startsWith('additional_services')) ? 1 : 2;
        },
    });
}

// Un error vuelve al paso correspondiente y conserva los datos que el cliente escribió.
function save(publish) {
    if (!authenticated.value) {
        step.value = 3;
        return;
    }
    form.publish = publish;
    submit(form, 'solicitud', {
        previewTarget: publish ? 'solicitud' : 'solicitud-borrador',
        onError: (errors) => {
            const fields = Object.keys(errors);
            if (errors.pricing_revision) {
                pricingChanged.value = true;
                pricing.refresh();
                return;
            }
            step.value = fields.some(field => field.startsWith('contact')) ? 3
                : fields.some(field => field === 'service_id' || field === 'estimate_id' || field.startsWith('answers.') || field.startsWith('additional_services')) ? 1 : 2;
        },
    });
}
</script>

<template>
    <div ref="wizard" class="request-wizard">
        <PasosAsistente v-model="step" :bloqueado="form.processing || handoff.processing" :pasos="labels"
                        etiqueta="Pasos para solicitar presupuesto"/>
        <AsistenteEconomico titulo="Estimación del proyecto">
            <template #documento>
                <RequestSummary :estimacion-guardada="estimate" :extra-name="extraName"
                                :services="data.services" :form="form"
                                v-model:moneda-vista="monedaVista" v-model:incluye-iva="incluyeIva"
                                v-model:tasa-iva="tasaIva" :issuer="data.requestIssuer" :pricing="pricing"
                                :selected-service="selectedService"/>
            </template>
            <template #formulario="{activador}">
                <v-card class="card request-card">
                    <h2 :class="{'request-step-title--section': step === 1}" class="request-step-title">
                        {{ titulos[step - 1] }}
                    </h2>
                    <div v-if="Object.keys(form.errors).length" class="notice" role="alert">
                        <ul>
                            <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
                        </ul>
                    </div>
                    <div v-if="pricingChanged" class="notice pricing-changed" role="status">
                        El tarifario o el CCL cambió. Actualizamos la referencia; revisá el importe antes de continuar.
                    </div>

                    <!-- El último paso valida el contacto antes de enviar; Laravel comprueba la solicitud completa. -->
                    <form @submit.prevent="advance">
                        <template v-if="step === 1">
                            <!-- El servicio heredado aparece como dato guardado, con los adicionales aún editables. -->
                            <div v-if="form.estimate_id && selectedService" class="request-saved-service">
                                <small>Servicio de tu estimación</small>
                                <strong>{{ selectedService.name }}</strong>
                                <p v-if="selectedService.summary || selectedService.description">
                                    <b>Descripción del servicio</b>
                                    {{ selectedService.summary || selectedService.description }}
                                </p>
                            </div>
                            <ServicePicker v-else v-model="form.service_id" :disabled="!!form.estimate_id"
                                           :error="form.errors.service_id" :services="data.services"/>
                            <!-- Se monta fuera del listado dinámico: el tipo de cliente siempre tiene que aparecer en Servicios. -->
                            <div v-if="preguntaTipoCliente" class="request-main-client-type">
                                <TarjetasTipoCliente v-model="form.answers[preguntaTipoCliente.id]"
                                                     v-model:moneda="monedaVista" v-model:incluye-iva="incluyeIva"
                                                     v-model:tasa-iva="tasaIva" :mostrar-iva="true" :disabled="!!estimate"
                                                     :error="form.errors['answers.' + preguntaTipoCliente.id]"
                                                     :pregunta="preguntaTipoCliente"
                                                     :referencia="data.references?.[selectedService?.id] ?? {}"/>
                            </div>
                            <!-- Mantiene todas las preguntas para evaluar condiciones y conservar la respuesta del segmento. -->
                            <RequestQuestions v-if="!estimate" v-model="form.answers" :errors="form.errors"
                                              :questions="questions" prefix="answers." tipo-cliente-externo/>
                            <section v-if="estimateAnswers.length" class="request-answers"><h3>Respuestas de tu
                                estimación</h3>
                                <dl>
                                    <div v-for="answer in estimateAnswers" :key="answer.id">
                                        <dt>{{ answer.question }}</dt>
                                        <dd>{{ answer.label }}</dd>
                                    </div>
                                </dl>
                            </section>
                            <AdditionalServices v-model:expanded="expandedExtra" v-model:moneda-vista="monedaVista"
                                                v-model:incluye-iva="incluyeIva" v-model:tasa-iva="tasaIva"
                                                :additional-prices="pricing.additionalPrices" :extra-name="extraName"
                                                :extra-questions="extraQuestions"
                                                :extras="extras"
                                                :references="data.references"
                                                :form="form" :initial-extra-answers="initialExtraAnswers"
                                                :summary-currency="pricing.summaryCurrency"
                                                :ccl="pricing.livePreview?.ccl?.valor ?? estimate?.ccl_rate_snapshot
                                                    ?? pricing.reference?.ccl_rate"/>
                        </template>
                        <template v-else-if="step === 2">
                            <F v-model="form.title" :error="form.errors.title"
                               label="Título del proyecto" maxlength="255" minlength="5" placeholder="Ej.: Renovación web para mi estudio"
                               required/>
                            <F v-model="form.description" :error="form.errors.description" hint="Contá el objetivo, lo que ya tenés y qué resultado esperás. Incluí los adicionales que necesites."
                               label="Descripción y alcance"
                               maxlength="10000" minlength="10" required type="textarea"/>
                            <F v-model="form.skills" :error="form.errors.skills"
                               label="Habilidades deseadas (opcional, separadas por comas)" maxlength="1000"/>
                            <div class="request-fields">
                                <F v-model="form.budget_reference" :error="form.errors.budget_reference"
                                   label="Presupuesto disponible (opcional)"
                                   maxlength="255"/>
                                <F v-model="form.desired_deadline" :error="form.errors.desired_deadline" label="Plazo deseado (opcional)"
                                   maxlength="255"/>
                            </div>
                            <F v-if="data.allowPublicRequest || old?.visibility === 'public'" v-model="form.visibility"
                               :options="[{ value:'private', label:'Privada · revisión de synaux' }, { value:'public', label:'Pública · visible en el muro' }]" label="Visibilidad"
                               type="select"/>
                            <p v-else class="request-note">Tu solicitud se enviará de forma privada a synaux.</p>
                        </template>
                        <template v-else-if="step === 3 && !authenticated">
                            <div class="request-auth-gate"><I name="user"/>
                                <h3>Guardá tu proyecto en tu cuenta</h3>
                                <p>Ingresá o creá una cuenta para revisar tus datos de contacto y confirmar el envío.
                                    Vamos
                                    a conservar el servicio, las respuestas y todo lo que completaste.</p>
                                <p>Tu solicitud todavía no se enviará a synaux.</p>
                            </div>
                        </template>
                        <template v-else-if="step === 3">
                            <div class="request-fields">
                                <F v-model="form.contact.name" :error="form.errors['contact.name']" autocomplete="name"
                                   label="Nombre de contacto"
                                   maxlength="255" required/>
                                <F v-model="form.contact.email" :error="form.errors['contact.email']" autocomplete="email"
                                   label="Correo de contacto"
                                   maxlength="254" required type="email"/>
                                <F v-model="form.contact.company" :error="form.errors['contact.company']"
                                   autocomplete="organization" label="Empresa u organización (opcional)" maxlength="255"/>
                                <F v-model="form.contact.phone" :error="form.errors['contact.phone']" autocomplete="tel"
                                   label="Teléfono (opcional)"
                                   maxlength="50" type="tel"/>
                                <F :error="form.errors['contact.cuit']" :model-value="form.contact.cuit"
                                   hint="11 dígitos. Se completa con el CUIT de Mi perfil."
                                   inputmode="numeric" label="CUIT de facturación (opcional)"
                                   maxlength="13"
                                   placeholder="30-12345678-9"
                                   @blur="form.contact.cuit = formatearCuit(form.contact.cuit)"
                                   @update:model-value="form.contact.cuit = limitarCuit($event)"/>
                            </div>
                            <F v-model="form.contact.address" :error="form.errors['contact.address']"
                               autocomplete="street-address"
                               hint="Se completa con el domicilio guardado en Mi perfil. Podés editarlo para este pedido."
                               label="Domicilio para este pedido (opcional)" maxlength="500"/>
                        </template>
                        <!-- Una sola zona de acciones conserva navegación, borrador y reinicio sin cajas adicionales. -->
                        <p v-if="step >= 2 && authenticated" class="draft-help">
                            Si guardás ahora, vas a encontrar la preparación en Estimaciones. Al enviarla a synaux,
                            pasará a Solicitudes.
                        </p>
                        <p v-if="step >= 2 && authenticated && !canSaveDraft" class="draft-help">Completá el título y la
                            descripción para guardar el borrador.</p>
                        <!-- El acceso al documento precede la navegación, incluso antes de ingresar a la cuenta. -->
                        <ResumenDocumentoMovil :activador="activador" accion="Ver estimación" v-bind="resumenMovil"/>
                        <div class="form-actions acciones-economicas">
                            <div v-if="puedeReiniciar" class="accion-reinicio">
                                <ReiniciarEstimacion :deshabilitado="form.processing || handoff.processing"
                                                     destino="solicitud" etiqueta="Limpiar"/>
                            </div>
                            <template v-if="step !== 3 || authenticated">
                                <B v-if="step > 1" :disabled="form.processing || handoff.processing" variant="secondary"
                                   @click="step -= 1">Anterior</B>
                                <B v-if="step >= 2 && authenticated" :disabled="form.processing || handoff.processing || !canSaveDraft"
                                   variant="secondary"
                                   @click="save(false)">
                                    {{ form.processing && !form.publish ? 'Guardando…' : 'Guardar en Estimaciones' }}
                                </B>
                                <B :disabled="!selectedService || form.processing || handoff.processing
                                    || (step === 2 && pricing.previewLoading)
                                    || (step === 3 && necesitaRevisionActual && (pricing.previewLoading || !form.preview_revision))" arrow type="submit">
                                    <template v-if="step === 3">
                                        {{
                                            form.processing && form.publish ? 'Enviando…' : pricing.previewLoading ? 'Actualizando…' : textoEnvio
                                        }}
                                    </template>
                                    <template v-else>Continuar</template>
                                </B>
                            </template>
                            <template v-else>
                                <B :disabled="handoff.processing" @click="prepareJourney('login')">
                                    {{ handoff.processing ? 'Preparando…' : 'Ingresar y continuar' }}
                                </B>
                                <B :disabled="handoff.processing" variant="secondary"
                                   @click="prepareJourney('register')">
                                    Crear cuenta y continuar
                                </B>
                                <B :disabled="handoff.processing" variant="ghost" @click="step = 2">Volver al
                                    proyecto</B>
                            </template>
                        </div>
                    </form>
                </v-card>
            </template>
        </AsistenteEconomico>
    </div>
</template>

<style scoped>

/* El progreso y la vista previa se mantienen visibles sin cubrir los campos. */
.request-wizard {
    scroll-margin-top: calc(var(--navbar-height, 108px) + var(--workspace-bar-height, 0px));
}

/* La superficie del formulario tiene elevación y deja que el espacio separe sus secciones. */
.request-card.v-card {
    padding: clamp(16px, 2.2vw, 26px);
    border: 0;
    box-shadow: var(--card-shadow-raised);
}

/* Separa el bloque de tarifas de las secciones de preguntas del servicio. */
.request-main-client-type {
    margin-bottom: 16px;
}

.pricing-changed {
    margin-top: 12px;
}

.request-step-title {
    margin: 0 0 18px;
    font-size: clamp(1.25rem, 2vw, 1.5rem);
    font-weight: 700;
    line-height: 1.2;
}

.request-step-title--section {
    display: flex;
    align-items: center;
    gap: 10px;
}

.request-step-title--section::before {
    width: 4px;
    height: 26px;
    flex: 0 0 4px;
    border-radius: 999px;
    background: #2db3a3;
    content: '';
}

/* Todos los campos del pedido se leen en una sola columna; las tarjetas de tipos de cliente forman su propio grupo. */
.request-fields {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    column-gap: 16px;
}

.request-card :deep(.service-picker) {
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
}

.request-note {
    margin: 0;
    color: #446075;
    font-size: .9rem;
}

.request-card :deep(.form-actions > .btn) {
    flex: 0 1 auto;
}

.request-card :deep(.form-actions > .btn:first-child:not(:last-child)) {
    margin-right: auto;
}

.request-card :deep(.acciones-economicas) {
    border-top: 0;
}

.request-card :deep(h3) {
    font-weight: 700;
}

/* El reinicio queda como acción secundaria a la izquierda, dentro del mismo pie de navegación. */
.accion-reinicio {
    margin-right: auto;
}

.request-saved-service {
    display: grid;
    gap: 3px;
    margin-bottom: 16px;
    padding: 12px 14px;
    border: 1px solid #1f6f7f26;
    border-radius: 8px;
    background: #f5f9fa;
    overflow-wrap: anywhere;
}

.request-saved-service small {
    color: #446075;
}

.request-saved-service p {
    margin: 2px 0 0;
    color: #35536b;
    font-size: .95rem;
    line-height: 1.5;
}

.request-saved-service p b {
    display: block;
    color: #153b64;
    font-size: .92rem;
}

.request-answers dl {
    margin: 0;
}

.request-answers dl > div {
    padding: 12px 0;
    border-bottom: 1px solid #1f6f7f22;
}

.request-answers dl > div:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.request-answers dd {
    margin: 4px 0 0;
    color: #153b64;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.request-auth-gate {
    padding: 20px;
    border: 1px solid #1f6f7f33;
    border-radius: 12px;
    background: #f5f9fa;
}

.request-auth-gate > .icon {
    width: 28px;
    height: 28px;
    color: #1f6f7f;
    margin-bottom: 14px;
}

.draft-help {
    font-size: .9rem;
    margin: 0;
}

@media (max-width: 520px) {
    .accion-reinicio {
        flex-basis: 100%;
    }
}

@media (max-width: 600px) {
    .request-fields {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
