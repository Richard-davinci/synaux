<script setup>
import {computed, nextTick, ref, watch} from 'vue';
import {useForm} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import I from '../UI/AppIcon.vue';
import BudgetLines from './ConceptosPresupuesto.vue';
import VistaPreviaPresupuesto from './VistaPreviaPresupuesto.vue';
import ResumenDocumentoMovil from '../UI/ResumenDocumentoMovil.vue';
import PasosAsistente from '../UI/PasosAsistente.vue';
import BudgetSourceFields from './OrigenPresupuesto.vue';
import BudgetTerms from './CondicionesPresupuesto.vue';
import BudgetVatFields from './CamposIva.vue';
import MigasNavegacion from '../Navigation/MigasNavegacion.vue';
import {money} from '../../support/formatters';
import {useSubmit} from '../../support/useSubmit';
import {referenceLine, requestBudgetLines} from '../../support/calculoPreciosSolicitud';

// El editor recibe solo las solicitudes autorizadas; Laravel vuelve a comprobar permisos y valores al guardar.
const props = defineProps({data: Object});
const selected = props.data.selected ?? {};
const submit = useSubmit();
const step = ref(1);
// Al cambiar de paso, el desplazamiento de la página vuelve al comienzo del asistente.
const inicioAsistente = ref(null);
watch(step, async () => {
    await nextTick();
    inicioAsistente.value?.scrollIntoView({block: 'start', behavior: 'instant'});
});
// El presupuesto directo solicita solo los datos del destinatario y comienza con un concepto editable.
const direct = Boolean(props.data.directBudget);
const configuraPago = props.data.area === 'gestion' && !props.data.preview;
const labels = [direct ? 'Cliente' : 'Solicitud', 'Servicios', 'Condiciones'];
const emptyItem = () => ({description: '', catalog_description: '', additional_description: '', quantity: 1, unit_price: ''});
// Un renglón del presupuesto representa un concepto completo; al editar se integra cualquier cantidad previa al importe.
const itemComoConcepto = item => ({
    description: item.description,
    catalog_description: item.catalog_description ?? '',
    additional_description: item.additional_description ?? '',
    quantity: 1,
    unit_price: item.unit_price === '' || item.unit_price == null ? ''
        : Math.round(Number(item.quantity || 1) * Number(item.unit_price) * 100) / 100,
});
const quote = useForm({
    budget_id: selected.budget_id ?? null,
    direct,
    request_id: direct ? null : (selected.request_id ?? props.data.requestId ?? ''),
    client: direct ? {name: '', email: '', company: '', phone: '', address: '', ...selected.client} : null,
    title: selected.title ?? '',
    currency_code: selected.currency_code ?? 'ARS',
    tax_rate: selected.tax_rate ?? 21,
    valid_until: selected.valid_until ?? new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
    estimated_delivery_days: selected.estimated_delivery_days ?? 30,
    terms: selected.terms ?? '',
    ...(configuraPago ? {
        modalidad_pago: selected.plan_pago?.modalidad ?? 'sena_saldo',
        porcentaje_sena: selected.plan_pago?.porcentaje_sena || 50,
        momento_hito_intermedio: selected.plan_pago?.cuotas?.find(cuota => cuota.concepto === 'hito_intermedio')?.momento
            ?? 'Al aprobar el diseño y la versión funcional de prueba',
        momento_pago_final: selected.plan_pago?.cuotas?.find(cuota => cuota.concepto === 'saldo_final')?.momento
            ?? 'Al aprobar la tienda terminada, antes de publicarla y entregar los accesos',
        instrucciones_transferencia: selected.plan_pago?.instrucciones ?? '',
    } : {}),
    items: selected.items?.map(itemComoConcepto) ?? (direct ? [emptyItem()] : []),
    send: false,
});
// La elección aplica o quita IVA al presupuesto completo; al quitarlo se conserva la última tasa elegida.
const previousVatRate = ref(Number(quote.tax_rate) || 21);
const includeVat = computed({
    get: () => Number(quote.tax_rate) > 0,
    set: enabled => {
        if (enabled) quote.tax_rate = previousVatRate.value;
        else {
            previousVatRate.value = Number(quote.tax_rate) || previousVatRate.value;
            quote.tax_rate = 0;
        }
    },
});
const requests = computed(() => props.data.budgetRequests ?? props.data.requests ?? []);
const source = computed(() => requests.value.find(item => item.id == quote.request_id));
// Las migas muestran el origen del presupuesto y reemplazan el botón de regreso aislado.
const migas = computed(() => direct || !source.value
    ? [['Gestión', '/gestion'], ['Presupuestos', '/gestion/presupuestos'], [selected.budget_id ? 'Presupuesto directo' : 'Nuevo presupuesto']]
    : [['Gestión', '/gestion'], ['Solicitudes', '/gestion/solicitudes'],
        [`SOL-${source.value.id} · ${source.value.title}`, '/solicitudes/' + source.value.id],
        [selected.budget_id ? 'Presupuesto' : 'Preparar presupuesto']]);
const requestOptions = computed(() => requests.value.filter(item =>
    (item.status === 'open' && item.user_id !== props.data.auth?.id) || item.id == selected.request_id
).map(item => ({value: item.id, label: 'SOL-' + item.id + ' · ' + item.title})));
const client = computed(() => direct ? quote.client : (source.value?.contact ?? selected.client));
// Cancelar vuelve a la solicitud o ficha que abrió el editor, sin depender de las migas.
const cancelarHref = computed(() => selected.id ? '/presupuestos/' + selected.id
    : source.value ? '/solicitudes/' + source.value.id
        : direct ? '/gestion/presupuestos'
            : props.data.area === 'profesional' ? '/profesional/presupuestos' : '/gestion/solicitudes');
const issuer = computed(() => props.data.issuerDetails ?? ({
    name: props.data.profile?.brand_name ?? selected.issuer?.name ?? 'synaux',
    contact: props.data.auth?.name ?? selected.issuer?.contact,
    email: props.data.auth?.email ?? selected.issuer?.email,
}));
const canPrepare = computed(() => direct ? Boolean(quote.client.name?.trim()) : source.value?.status === 'open');
// La disponibilidad del emisor la determina el servidor, también para el primer presupuesto de un integrante.
const needsIssuer = computed(() => !props.data.preview && !(props.data.emisorConfigurado ?? Boolean(props.data.profile)));
const emiteOrganizacion = computed(() => props.data.area === 'gestion');

// Cada concepto se redondea a centavos, igual que el documento calculado por el servidor.
const lineCents = item => Math.round(Number(item.quantity || 0) * Number(item.unit_price || 0) * 100);
const subtotalCents = computed(() => quote.items.reduce((sum, item) => sum + lineCents(item), 0));
const subtotal = computed(() => subtotalCents.value / 100);
const totalCentavos = computed(() => Math.round(subtotalCents.value * (1 + Number(quote.tax_rate || 0) / 100)));
const total = computed(() => totalCentavos.value / 100);
// La vista previa distribuye el mismo total en centavos que confirma el servidor.
const planPago = computed(() => {
    if (!configuraPago) return selected.plan_pago;
    const porcentaje = ['sena_saldo', 'anticipo_dos_hitos'].includes(quote.modalidad_pago)
        ? Number(quote.porcentaje_sena) : 0;
    const sena = Math.round(totalCentavos.value * porcentaje / 100);
    const cuotas = [];
    if (sena > 0) cuotas.push({
        concepto: 'sena',
        titulo: 'Anticipo',
        porcentaje,
        momento: 'Al aceptar el presupuesto y antes de iniciar el proyecto',
        importe_centavos: sena,
    });
    if (quote.modalidad_pago === 'anticipo_dos_hitos' && totalCentavos.value > 0) {
        const restante = totalCentavos.value - sena;
        const intermedio = Math.floor(restante / 2);
        cuotas.push({
            concepto: 'hito_intermedio', titulo: 'Segundo pago',
            porcentaje: Math.floor((100 - porcentaje) / 2),
            momento: quote.momento_hito_intermedio, importe_centavos: intermedio
        });
        cuotas.push({
            concepto: 'saldo_final', titulo: 'Pago final',
            porcentaje: 100 - porcentaje - Math.floor((100 - porcentaje) / 2),
            momento: quote.momento_pago_final, importe_centavos: restante - intermedio
        });
    } else if (totalCentavos.value > 0) {
        cuotas.push({
            concepto: sena ? 'saldo' : 'pago_total',
            titulo: sena ? 'Saldo' : 'Pago total', porcentaje: 100 - porcentaje, momento: 'Al finalizar el trabajo',
            importe_centavos: totalCentavos.value - sena
        });
    }
    return {cuotas, instrucciones: quote.instrucciones_transferencia};
});
// Si ya existe un borrador, Laravel reutiliza su número; solo las versiones enviadas generan otro.
const numeroVersion = computed(() => {
    if (!selected.budget_id) return 1;
    const versiones = (props.data.quotes ?? []).filter(item => item.budget_id === selected.budget_id);
    const borrador = versiones.find(item => item.status === 'draft');
    return borrador?.version_number ?? (selected.status === 'draft' ? selected.version_number
        : Math.max(selected.version_number ?? 0, ...versiones.map(item => item.version_number)) + 1);
});
const documentPreview = computed(() => ({
    ...quote.data(),
    subtotal: subtotal.value,
    total: total.value,
    version_number: numeroVersion.value,
    plan_pago: planPago.value,
    created_at: selected.status === 'draft' ? selected.created_at : undefined,
    sent_at: null,
}));

// Solo un importe fijo en la misma moneda se propone como precio editable del nuevo presupuesto.
function suggestedPrice(reference, currency) {
    const line = referenceLine(reference, 1, null, currency);
    return line.priced && line.unitMin === line.unitMax && line.unitMin <= 100000000 ? line.unitMin : '';
}

function newItem(description, quantity, reference, catalogDescription = '') {
    const importe = suggestedPrice(reference, quote.currency_code);
    const unidades = Number(quantity || 1);
    const referenciaCompleta = reference && unidades !== 1 ? {
        ...reference, min: Number(reference.min) * unidades, max: Number(reference.max) * unidades,
    } : reference;
    return {
        description, catalog_description: catalogDescription, additional_description: '', quantity: 1,
        unit_price: importe === '' ? '' : Math.round(Number(importe) * unidades * 100) / 100,
        reference: referenciaCompleta,
    };
}

function priceHint(reference) {
    if (!reference) return;
    const min = money(reference.min, reference.currency);
    const amount = Number(reference.min) === Number(reference.max) ? min : `${min} a ${money(reference.max, reference.currency)}`;
    const label = reference.recovered ? 'Referencia recuperada del tarifario asociado' : 'Referencia de la solicitud';
    return `${label} · ${amount} ${reference.currency}`;
}

// Al elegir otro pedido se reconstruyen los conceptos con las referencias de ese pedido.
watch(() => quote.request_id, () => {
    if (direct || selected.budget_id || !source.value) return;
    quote.title = source.value.title;
    const additional = source.value.additional_services ?? [];
    quote.currency_code = source.value.pricing_reference?.currency ?? additional.find(item => item.pricing_reference)?.pricing_reference.currency ?? 'ARS';
    const services = [
        {
            name: source.value.service_name, description: source.value.description,
            service_description: source.value.service_description, quantity: 1,
            reference: source.value.pricing_reference, breakdown: source.value.pricing_breakdown
        },
        ...additional.map(item => ({
            name: item.name, description: item.notes, service_description: item.service_description, quantity: item.quantity,
            reference: item.pricing_reference, breakdown: item.pricing_breakdown,
        })),
    ];
    // El presupuesto acepta hasta 100 renglones. Si el desglose excede el límite, se conserva un renglón por servicio.
    const detail = services.flatMap(requestBudgetLines);
    const items = detail.length <= 100 ? detail : services.flatMap(service => requestBudgetLines({
        ...service,
        breakdown: null
    }));
    quote.items = items.map(item => newItem(item.description, item.quantity, item.reference, item.catalog_description));
}, {immediate: true});
// Un importe sugerido no se traslada automáticamente a otra moneda.
watch(() => quote.currency_code, (currency, previous) => {
    for (const item of quote.items) {
        const original = suggestedPrice(item.reference, previous);
        if (item.reference?.currency !== currency && original !== '' && item.unit_price !== '' && Number(item.unit_price) === original) {
            item.unit_price = '';
        }
    }
}, {flush: 'sync'});

// Los primeros pasos conservan la validación nativa antes de avanzar.
function advance() {
    if (step.value < 3) step.value += 1;
}

function save(send) {
    quote.send = send;
    submit(quote, 'presupuesto', {
        previewTarget: 'g-presupuestos',
        onError: errors => {
            const fields = Object.keys(errors);
            step.value = fields.some(field => ['client', 'direct', 'request_id', 'title', 'currency_code', 'budget_id'].includes(field) || field.startsWith('client.')) ? 1
                : fields.some(field => field === 'items' || field.startsWith('items.')) ? 2 : 3;
        },
    });
}
</script>

<template>
    <section class="page shell budget-editor">
        <MigasNavegacion :niveles="migas" class="budget-editor-breadcrumbs" dentro-de-contenedor/>
        <div class="budget-heading"><p class="eyebrow">Gestión · Presupuesto formal</p>
            <h1>{{
                    selected.budget_id && selected.status !== 'draft' ? 'Prepará la próxima versión' : 'Prepará el presupuesto'
                }}</h1>
            <p>{{
                    direct ? 'Cargá los datos del cliente, definí los servicios y prepará el PDF.' : 'Revisá el pedido del cliente, definí los servicios y comprobá el documento antes de enviarlo.'
                }}</p></div>
        <div v-if="selected.budget_id" :class="selected.status === 'draft' ? 'editor-budget-state--draft' : 'editor-budget-state--new-version'"
             class="editor-budget-state"
             role="status">
            <I :name="selected.status === 'draft' ? 'edit' : 'file'"/>
            <div>
                <strong v-if="selected.status === 'draft'">Borrador interno · Versión {{ numeroVersion }}</strong>
                <strong v-else>Preparación de versión {{ numeroVersion }}</strong>
                <p v-if="selected.status === 'draft'">Este documento todavía no fue enviado al cliente. Estás editando
                    el borrador actual.</p>
                <p v-else>Las versiones enviadas se conservan. Esta será una nueva versión del presupuesto.</p>
            </div>
        </div>
        <!-- El indicador abarca las dos columnas del asistente. -->
        <div ref="inicioAsistente" aria-hidden="true" class="presupuesto-inicio"/>
        <PasosAsistente v-model="step" :bloqueado="quote.processing" :pasos="labels"
                        etiqueta="Pasos del presupuesto"/>
        <VistaPreviaPresupuesto :budget="documentPreview" :client="client" :direct="direct" :disabled="!canPrepare || needsIssuer || quote.processing"
                                :issuer="issuer"
                                :persistent="quote.processing"
                                @send="save(true)">
            <template #formulario="{activador, resumen, solicitarEnvio}">
                <div v-if="Object.keys(quote.errors).length" class="notice" role="alert">
                    <div><strong>Revisá los datos del presupuesto</strong>
                        <ul>
                            <li v-for="(error, field) in quote.errors" :key="field">{{ error }}</li>
                        </ul>
                    </div>
                </div>
                <div v-if="needsIssuer" class="editor-note" role="status">
                    <template v-if="emiteOrganizacion">
                        <p>Faltan los datos de emisión de synaux. Se administran en Datos de la organización.</p>
                        <B v-if="data.auth?.puede_administrar" compact href="/admin/organizacion#emision"
                           variant="secondary">Completar datos de la organización</B>
                        <p v-else>Pedile a un administrador que los complete.</p>
                    </template>
                    <template v-else>
                        <p>Completá tu perfil profesional antes de guardar o enviar el presupuesto.</p>
                        <B v-if="data.stageTwo" compact href="/profesional/perfil" variant="secondary">Completar perfil
                            profesional</B>
                    </template>
                </div>

                <!-- El formulario valida el paso visible y conserva los datos al volver a editar. -->
                <form @submit.prevent="advance">
                    <v-card class="card budget-panel">
                        <BudgetSourceFields v-if="step === 1" :data="data" :direct="direct" :quote="quote"
                                            :request-options="requestOptions" :selected="selected" :source="source"/>
                        <BudgetLines v-else-if="step === 2" :price-hint="priceHint"
                                     :quote="quote"
                                     @add-item="quote.items.push(emptyItem())"/>
                        <BudgetTerms v-else :configura-pago="configuraPago" :direct="direct" :quote="quote"
                                     :requiere-transferencia="total > 0"/>
                        <!-- Una sola tasa de IVA se comparte entre servicios, condiciones y documento. -->
                        <BudgetVatFields v-model="includeVat" :quote="quote"/>
                        <p v-if="source && !canPrepare" class="editor-note" role="status">
                            Esta solicitud ya no está abierta. Consultá el presupuesto y el estado del proyecto antes de
                            continuar.
                        </p>
                        <!-- Las acciones comerciales quedan al pie del paso y conservan la confirmación de envío. -->
                        <ResumenDocumentoMovil :activador="activador" accion="Ver presupuesto" v-bind="resumen"/>
                        <div class="form-actions acciones-economicas">
                            <B v-if="step > 1" :disabled="quote.processing" variant="secondary" @click="step -= 1">Anterior</B>
                            <B :disabled="quote.processing" :href="cancelarHref" variant="neutro">Cancelar</B>
                            <B :disabled="!canPrepare || needsIssuer || quote.processing" variant="secondary"
                               @click="save(false)">
                                {{ quote.processing && !quote.send ? 'Guardando…' : 'Guardar borrador' }}
                            </B>
                            <B v-if="step < 3" :disabled="!canPrepare || needsIssuer || quote.processing" arrow
                               type="submit">
                                Continuar
                            </B>
                            <B v-else :disabled="!canPrepare || needsIssuer || quote.processing" arrow
                               @click="solicitarEnvio">
                                {{ direct ? 'Emitir presupuesto' : 'Enviar presupuesto' }}
                            </B>
                        </div>
                    </v-card>
                </form>
            </template>
        </VistaPreviaPresupuesto>
    </section>
</template>

<style scoped>
/* La grilla, las tarjetas y los pasos siguen el recorrido del cliente sin comprimir los conceptos. */
.budget-editor-breadcrumbs {
    margin-bottom: 20px;
}

.budget-editor {
    padding-block: clamp(24px, 4vw, 48px) 64px;
}

.budget-heading {
    margin: 0 0 20px;
}

.budget-heading h1 {
    font-size: clamp(1.75rem, 3vw, 2.3rem);
    font-weight: 700;
    line-height: 1.15;
    margin: 0 0 8px;
}

/* El estado del borrador usa la misma tarjeta informativa de las versiones de presupuesto. */
.editor-budget-state {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin: 16px 0 20px;
    padding: 16px 20px;
    border: 1px solid #1f6f7f33;
    border-radius: 12px;
    color: #153b64;
}

.editor-budget-state--draft {
    border-color: #c9dce2;
    border-left: 4px solid #153b64;
    background: #f5f9fa;
}

.editor-budget-state--new-version {
    border-left: 4px solid #1f6f7f;
    background: #eef6f7;
}

.editor-budget-state > .icon {
    width: 20px;
    height: 20px;
    flex: 0 0 20px;
    margin-top: 2px;
    color: #153b64;
}

.editor-budget-state strong {
    display: block;
    font-weight: 800;
}

.editor-budget-state p {
    margin: 4px 0 0;
    color: #446075;
}

.budget-panel :deep(h2) {
    font-size: 1.35rem;
    font-weight: 700;
}

.budget-panel :deep(h3) {
    font-size: 1rem;
    font-weight: 700;
}

.presupuesto-inicio {
    scroll-margin-top: calc(var(--navbar-height, 76px) + var(--workspace-bar-height, 0px) + 10px);
}

.editor-note {
    background: #f5f9fa;
    border: 1px solid #1f6f7f22;
    padding: 16px;
    border-radius: 12px;
    margin: 16px 0;
}

.editor-note .icon {
    width: 20px;
    vertical-align: middle;
    margin-right: 6px;
}

</style>
