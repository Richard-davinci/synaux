<script setup>
import {computed, nextTick, useId} from 'vue';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import I from '../UI/AppIcon.vue';
import RequestQuestions from './PreguntasSolicitud.vue';
import ServicePicker from '../Catalog/ServicePicker.vue';
import {money} from '../../support/formatters';
import {convertirRangoEstimado} from '../../support/monedaEstimacion';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';

// Se editan las mismas filas del formulario para conservar las respuestas y sus errores.
const props = defineProps({
    form: {type: Object, required: true},
    extras: {type: Array, required: true},
    references: {type: Object, default: () => ({})},
    additionalPrices: {type: Array, required: true},
    summaryCurrency: {type: String, required: true},
    ccl: {type: [String, Number], default: null},
    extraName: {type: Function, required: true},
    extraQuestions: {type: Function, required: true},
    initialExtraAnswers: {type: Function, required: true},
});
const expandedExtra = defineModel('expanded', {type: Object});
const monedaVista = defineModel('monedaVista', {type: String, default: ''});
const incluyeIva = defineModel('incluyeIva', {type: Boolean, default: true});
const tasaIva = defineModel('tasaIva', {type: [String, Number], default: 21});
const extrasId = useId();
// El resumen de cada adicional sigue la moneda elegida para el servicio principal con el mismo CCL.
const monedaEfectiva = computed(() => monedaVista.value || props.summaryCurrency);
const factorIva = computed(() => incluyeIva.value
    ? 1 + Math.min(100, Math.max(0, Number(tasaIva.value) || 0)) / 100 : 1);

function importeAdicional(linea) {
    const origen = linea?.currency || props.summaryCurrency;
    if (linea?.min == null || linea?.max == null) return null;
    const rango = convertirRangoEstimado(linea.min, linea.max, origen, monedaEfectiva.value, props.ccl);
    return {
        moneda: rango ? monedaEfectiva.value : origen,
        min: (rango?.min ?? linea.min) * factorIva.value,
        max: (rango?.max ?? linea.max) * factorIva.value,
    };
}
// Cada fila conserva su selector al quitar otro adicional, incluso si aún no eligió un servicio.
const claves = new WeakMap();
let ultimaClave = 0;

function claveFila(item) {
    if (!claves.has(item)) claves.set(item, ++ultimaClave);
    return claves.get(item);
}

// Si un campo plegado falla la validación nativa, se abre y recibe el foco para poder corregirlo.
async function revealExtra(event, item) {
    expandedExtra.value = item;
    await nextTick();
    const target = event.target.getAttribute('aria-hidden') === 'true'
        ? event.target.parentElement.querySelector('input:not([aria-hidden="true"])')
        : event.target;
    target?.focus();
    target?.scrollIntoView({block: 'center'});
}

function extraOptions(index) {
    const used = props.form.additional_services.filter((_, position) => position !== index).map(item => Number(item.service_id));
    return props.extras.filter(item => !used.includes(Number(item.database_id)));
}

// La tarjeta de tipo de cliente de cada adicional lee la referencia publicada de ese servicio.
function extraReference(serviceId) {
    const service = props.extras.find(item => item.database_id == serviceId);
    return props.references?.[service?.id] ?? {};
}

function changeExtra(item, serviceId) {
    if (item.service_id == serviceId) return;
    item.service_id = serviceId;
    // Al reemplazar el servicio, el nuevo se calcula como una unidad.
    item.quantity = 1;
    item.answers = props.initialExtraAnswers(serviceId);
}

// Las filas nuevas esperan la elección del usuario antes de cargar un servicio y sus preguntas.
function addService() {
    props.form.additional_services.push({service_id: null, quantity: 1, notes: '', answers: {}});
    expandedExtra.value = props.form.additional_services.at(-1);
}

// Cancelar descarta el adicional abierto y Aplicar conserva sus datos mientras pliega la sección.
function removeExtra(item) {
    const index = props.form.additional_services.indexOf(item);
    if (index < 0) return;

    props.form.additional_services.splice(index, 1);
    if (expandedExtra.value === item) expandedExtra.value = null;
}

// Aplicar pliega el adicional solo si su servicio y sus respuestas obligatorias están completos.
function applyExtra(event, item) {
    const body = event.currentTarget.closest('.request-extra-body');
    const invalid = body?.querySelector(':invalid');
    if (invalid) {
        invalid.reportValidity();
        return;
    }
    expandedExtra.value = null;
}

// La alerta nombra el servicio y confirma antes de descartar también sus respuestas.
async function confirmRemoveExtra(item) {
    const nombre = props.extraName(item.service_id);
    await confirmarAccionConfiguracion({
        titulo: '¿Quitar este servicio adicional?',
        detalle: item.service_id
            ? `${nombre} y los datos que completaste se quitarán de esta solicitud.`
            : 'La selección incompleta se quitará de esta solicitud.',
        accion: 'Quitar servicio',
        ejecutar: () => {
            removeExtra(item);
            return true;
        },
    });
}
</script>

<template>
    <section :aria-labelledby="extrasId + '-titulo'" class="request-additional">
        <h3 :id="extrasId + '-titulo'">Servicios adicionales</h3>
        <div v-for="(item, index) in form.additional_services" :key="claveFila(item)" :class="{ 'is-expanded': expandedExtra === item, 'has-multiple': form.additional_services.length > 1 }"
             class="request-extra">
            <!-- El encabezado permite editar o quitar sin desplegar todos los campos de la lista. -->
            <div class="request-extra-heading">
                <button :aria-controls="extrasId + '-' + index" :aria-expanded="expandedExtra === item"
                        :aria-label="'Ver u ocultar datos de ' + extraName(item.service_id)"
                        class="request-extra-toggle" type="button"
                        @click="expandedExtra = expandedExtra === item ? null : item">
                    <span aria-hidden="true" class="request-extra-index">{{ index + 1 }}</span>
                    <I name="arrow"/>
                    <span>
                        <!-- Solo las cantidades múltiples de borradores previos se muestran junto al servicio. -->
                        <strong v-if="item.service_id">
                            {{ extraName(item.service_id) }}<template v-if="item.quantity > 1"> × {{
                                item.quantity
                            }}</template>
                        </strong>
                        <strong v-else>Servicio adicional {{ index + 1 }}</strong>
                        <small v-if="!item.service_id">Elegí una categoría y un servicio</small>
                    </span>
                </button>
                <div class="request-extra-tools">
                    <span v-if="item.service_id && !additionalPrices[index].priced" class="request-extra-status">
                        Pendiente de cotización
                    </span>
                    <span v-else-if="item.service_id" class="request-extra-price">
                        <template v-if="additionalPrices[index].preliminar">Referencia · </template>
                        {{ money(importeAdicional(additionalPrices[index]).min, importeAdicional(additionalPrices[index]).moneda) }}
                        <template v-if="importeAdicional(additionalPrices[index]).max !== importeAdicional(additionalPrices[index]).min">
                            – {{ money(importeAdicional(additionalPrices[index]).max, importeAdicional(additionalPrices[index]).moneda) }}
                        </template>
                    </span>
                    <B v-if="expandedExtra !== item && item.service_id"
                       :aria-label="'Editar datos de ' + extraName(item.service_id)"
                       :title="'Editar datos de ' + extraName(item.service_id)"
                       class="request-extra-icon" compact variant="secondary"
                       @click="expandedExtra = item"><I name="edit"/></B>
                    <B v-if="expandedExtra === item" aria-label="Ocultar datos del servicio adicional"
                       class="request-extra-icon" title="Ocultar datos" compact variant="neutro"
                       @click="expandedExtra = null"><I name="eye-off"/></B>
                    <B :aria-label="item.service_id ? 'Quitar ' + extraName(item.service_id) : 'Quitar servicio adicional ' + (index + 1)"
                       :title="item.service_id ? 'Quitar ' + extraName(item.service_id) : 'Quitar servicio adicional'"
                       class="request-extra-icon remove-extra" compact variant="danger"
                       @click="confirmRemoveExtra(item)"><I name="trash"/></B>
                </div>
            </div>
            <div v-show="expandedExtra === item" :id="extrasId + '-' + index" class="request-extra-body"
                 @invalid.capture="revealExtra($event, item)">
                <ServicePicker :error="form.errors['additional_services.' + index + '.service_id']" :label="'Servicio adicional ' + (index + 1)"
                               :model-value="item.service_id" :services="extraOptions(index)"
                               category-placeholder="Seleccione una opción"
                               @update:model-value="changeExtra(item, $event)"/>
                <fieldset v-if="extraQuestions(item.service_id).length" class="request-extra-questions">
                    <legend>Preguntas de {{ extraName(item.service_id) }}</legend>
                    <RequestQuestions v-model="item.answers" :errors="form.errors"
                                      v-model:moneda-vista="monedaVista"
                                      v-model:incluye-iva="incluyeIva" v-model:tasa-iva="tasaIva"
                                      :prefix="'additional_services.' + index + '.answers.'"
                                      :aplicar-iva="true"
                                      :referencia-precios="extraReference(item.service_id)"
                                      :questions="extraQuestions(item.service_id)"/>
                </fieldset>
                <F v-model="item.notes" :error="form.errors['additional_services.' + index + '.notes']" label="Qué necesitás de este servicio (opcional)"
                   maxlength="2000"
                   type="textarea"/>
                <div class="request-extra-actions">
                    <B compact variant="neutro" @click="expandedExtra = null">Volver</B>
                    <B compact @click="applyExtra($event, item)">Aplicar</B>
                </div>
            </div>
        </div>
        <!-- Agregar es una acción de la lista; queda separada del avance al siguiente paso. -->
        <div class="request-add-row"><B :disabled="form.additional_services.length >= Math.min(extras.length, 20)" compact
                                        variant="primary"
                                        @click="addService"><I name="plus"/>Agregar servicio</B></div>
    </section>
</template>

<style scoped>
/* El adicional agrupa sus campos y su acción local; agregar ocupa una fila independiente antes de continuar. */
.request-additional {
    margin-top: 14px;
    padding-top: 16px;
}

.request-additional h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 10px;
    font-size: 1.05rem;
    font-weight: 700;
}

.request-additional h3::before {
    width: 4px;
    height: 20px;
    flex: 0 0 4px;
    border-radius: 999px;
    background: #2db3a3;
    content: '';
}

.request-extra {
    padding: 12px 16px;
    margin-top: 16px;
    border: 0;
    border-radius: 12px;
    background: #f5f9fa;
    box-shadow: 0 5px 14px #153b6424, 0 12px 24px #153b6410;
    transition: box-shadow .18s ease, transform .18s ease;
}

.request-extra.has-multiple {
    margin-top: 18px;
}

.request-extra.is-expanded {
    box-shadow: 0 7px 18px #153b642b, 0 16px 30px #153b6414;
}

.request-extra-index {
    display: grid;
    place-items: center;
    flex: 0 0 24px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #1f6f7f1c;
    color: #153b64;
    font-size: .78rem;
    font-weight: 800;
}

.request-extra-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
}

.request-extra-toggle {
    flex: 1;
    min-width: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 44px;
    padding: 0;
    text-align: left;
    color: #153b64;
    background: transparent;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
}

.request-extra-tools {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
}

.request-extra-status, .request-extra-price {
    color: #446075;
    font-size: .875rem;
}

.request-extra-status {
    padding: 4px 9px;
    border-radius: 999px;
    background: #fff8e9;
    color: #805714;
    white-space: nowrap;
}

.request-extra-toggle strong {
    display: block;
    font-size: .95rem;
    overflow-wrap: anywhere;
}

.request-extra-toggle small {
    display: block;
    color: #446075;
    margin-top: 3px;
}

.request-extra-toggle:focus-visible {
    outline: 2px solid #1f6f7f;
    outline-offset: 3px;
}

.request-extra-toggle > .icon {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.is-expanded .request-extra-toggle > .icon {
    transform: rotate(90deg);
}

.request-extra-body {
    padding-top: 16px;
}

.request-extra-body :deep(textarea) {
    min-height: 88px;
}

.request-extra-actions {
    display: flex;
    justify-content: flex-start;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 14px;
}

.request-extra-tools :deep(.request-extra-icon) {
    width: 36px;
    min-width: 36px;
    padding: 0;
}

.request-extra-tools :deep(.icon) {
    width: 18px;
    height: 18px;
    margin: 0;
    flex: 0 0 auto;
}

.request-add-row :deep(.icon) {
    width: 18px;
    height: 18px;
    margin-right: 8px;
    flex: 0 0 auto;
}

.request-add-row {
    margin-top: 12px;
}

.request-extra :deep(.field:last-child) {
    margin-bottom: 0;
}

@media (max-width: 600px) {
    .request-extra {
        padding: 12px;
    }

    .request-extra-heading {
        align-items: flex-start;
        flex-direction: column;
        gap: 10px;
    }

    .request-extra-tools {
        justify-content: flex-start;
    }
}

/* Las preguntas de cada adicional quedan agrupadas con el servicio correspondiente. */
.request-extra-questions {
    min-width: 0;
    border: 0;
    margin: 4px 0 14px;
    padding: 0;
}

.request-extra-questions > legend {
    margin-bottom: 10px;
    font-weight: 700;
}
</style>
