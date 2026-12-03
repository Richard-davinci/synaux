<script setup>
import {computed, ref} from 'vue';
import {VTable} from 'vuetify/components';
import {router, useForm, usePage} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import S from '../UI/StatusBadge.vue';
import SidePanel from '../UI/SidePanel.vue';
import {cantidadConNombre} from '../../support/presentacionAdicionales';
import {useSubmit} from '../../support/useSubmit';
import {confirmarAccionConfiguracion} from '../../support/confirmarEliminacion';
import {demoNotice} from '../../support/prototype';

// La pantalla administra predicados; el resultado económico siempre se obtiene del simulador del servidor.
const props = defineProps({service: Object, questions: Array, components: Array, administration: Object});
const abierto = ref(false);
const pagina = usePage();
const enviar = useSubmit();
const form = useForm({
    id: null,
    nombre: '',
    service_component_id: null,
    quantity: 1,
    combinador: 'and',
    active: true,
    condiciones: []
});
const reglas = computed(() => (props.administration.combinedRules ?? []).filter(r => Number(r.service_id) === Number(props.service.id)));
const preguntas = computed(() => props.questions.filter(q => q.active && ['single_choice', 'multiple_choice'].includes(q.input_type)));
const opcionesPregunta = computed(() => preguntas.value.map(q => ({value: q.id, label: q.question})));
const opcionesConcepto = computed(() => props.components.filter(c => c.active).map(c => ({
    value: c.id,
    label: c.name
})));
const pregunta = id => props.questions.find(q => Number(q.id) === Number(id))
    ?? props.administration.questions.find(q => Number(q.id) === Number(id));
const respuestas = id => (pregunta(id)?.options ?? []).filter(o => o.active).map(o => ({value: o.id, label: o.label}));
const operadores = id => pregunta(id)?.input_type === 'multiple_choice'
    ? [{value: 'contains', label: 'Incluye'}, {value: 'not_contains', label: 'No incluye'}]
    : [{value: 'equals', label: 'Es'}, {value: 'not_equals', label: 'No es'}];
const nombreConcepto = id => props.components.find(c => Number(c.id) === Number(id))?.name ?? 'Concepto inactivo';
const describir = c => `${pregunta(c.question_id)?.question ?? 'Pregunta no disponible'} · ${operadores(c.question_id).find(o => o.value === c.operador)?.label ?? c.operador} · ${pregunta(c.question_id)?.options.find(o => Number(o.id) === Number(c.option_id))?.label ?? 'Respuesta no disponible'}`;
const redundante = computed(() => props.components.some(c => Number(c.id) === Number(form.service_component_id) && c.is_default)
    || (props.administration.rules ?? []).some(r => r.active && Number(r.service_component_id) === Number(form.service_component_id))
    || reglas.value.some(r => r.active && r.id !== form.id && Number(r.service_component_id) === Number(form.service_component_id)));

function agregar() {
    form.condiciones.push({question_id: null, option_id: null, operador: 'equals'});
}

function cambiarPregunta(c, id) {
    c.question_id = id;
    c.option_id = null;
    c.operador = operadores(id)[0].value;
}

function editar(r = null) {
    form.defaults({
        id: r?.id ?? null,
        nombre: r?.nombre ?? '',
        service_component_id: r?.service_component_id ?? null,
        quantity: r?.quantity ?? 1,
        combinador: r?.combinador ?? 'and',
        active: r ? Boolean(r.active) : true,
        condiciones: r ? r.condiciones.map(c => ({
            question_id: c.question_id,
            option_id: c.option_id,
            operador: c.operador
        })) : []
    });
    form.resetAndClearErrors();
    if (!form.condiciones.length) {
        agregar();
        agregar();
    }
    abierto.value = true;
}

function guardar() {
    enviar(form, `/admin/servicios/${props.service.id}/reglas-combinadas`, {
        onSuccess: () => {
            abierto.value = false;
        }
    });
}

// La regla combinada conserva sus condiciones al desactivarse; el servidor protege el borrado histórico.
function operarRegla(regla, accion) {
    if (pagina.props.preview) {
        demoNotice.value = 'Vista de referencia: no se modifican registros reales.';
        return;
    }
    confirmarAccionConfiguracion({
        titulo: `¿${accion === 'eliminar' ? 'Eliminar' : 'Desactivar'} ${regla.nombre}?`,
        detalle: accion === 'eliminar' ? 'Solo se elimina si no existe historial del servicio.' : 'Dejará de aplicarse a nuevas estimaciones.',
        accion: accion === 'eliminar' ? 'Eliminar' : 'Desactivar',
        ejecutar: () => new Promise(resolve => router.post(`/admin/servicios/${props.service.id}/reglas/combinada/${regla.id}/accion`, {accion}, {
            preserveScroll: true,
            onSuccess: () => resolve(true),
            onError: errores => resolve(errores.accion ?? 'No se pudo modificar la regla.'),
            onCancel: () => resolve('Acción cancelada.'),
        }))
    });
}
</script>

<template>
    <v-card class="card reglas-combinadas" tag="section">
        <div class="reglas-cabecera">
            <div><h2>Reglas económicas combinadas</h2>
                <p>Activan un adicional según varias respuestas. No cambian qué preguntas se muestran.</p></div>
            <B :disabled="!administration.combinedRulesReady || !opcionesConcepto.length || !opcionesPregunta.length"
               compact
               @click="editar()">Agregar regla combinada</B></div>
        <p v-if="!administration.combinedRulesReady" class="notice">La migración de reglas combinadas está pendiente de
            aplicación.</p>
        <p v-else-if="!reglas.length" class="notice">Todavía no hay reglas combinadas. Las vinculaciones simples se
            configuran en Preguntas.</p>
        <VTable v-if="reglas.length" class="table-scroll workspace-table" density="default">
            <table>
                <thead><tr><th>Regla</th><th>Concepto y condiciones</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <tr v-for="r in reglas" :key="r.id">
                    <td><strong>{{ r.nombre }}</strong></td>
                    <td>
                        {{ nombreConcepto(r.service_component_id) }} ·
                        {{ cantidadConNombre(Number(r.quantity), 'unidad', 'unidades') }} ·
                        {{ r.combinador === 'and' ? 'Todas (AND)' : 'Alguna (OR)' }}
                        <ul class="regla-condiciones">
                            <li v-for="c in r.condiciones" :key="c.id">{{ describir(c) }}</li>
                        </ul>
                    </td>
                    <td><S :status="r.active ? 'enabled' : 'disabled'"/></td>
                    <td><div class="regla-acciones">
                        <B :aria-label="'Editar regla combinada ' + r.nombre" compact variant="secondary" @click="editar(r)">Editar</B>
                        <B v-if="r.active" compact variant="secondary" @click="operarRegla(r,'desactivar')">Desactivar</B>
                        <B compact variant="danger" @click="operarRegla(r,'eliminar')">Eliminar</B>
                    </div></td>
                </tr>
                </tbody>
            </table>
        </VTable>
        <SidePanel v-model="abierto" :persistent="form.processing"
                   :title="form.id ? 'Editar regla combinada' : 'Agregar regla combinada'">
            <form id="regla-combinada-form" class="regla-form" @submit.prevent="guardar">
                <p>Una respuesta ausente u oculta no satisface una condición, tampoco una negativa.</p>
                <p v-for="(error,key) in form.errors" :key="key" class="notice" role="alert">{{ error }}</p>
                <F v-model="form.nombre" label="Nombre de la regla" maxlength="255" required/>
                <F v-model="form.service_component_id" :options="opcionesConcepto" label="Concepto que se aplica"
                   required type="select"/>
                <F v-model="form.quantity" label="Unidades que aporta" max="10000" min="0.0001" required
                   step="0.0001" type="number"/>
                <F v-model="form.combinador" :options="[{value:'and',label:'Todas las condiciones (AND)'},{value:'or',label:'Al menos una condición (OR)'}]" label="Cuándo se activa"
                   required
                   type="select"/>
                <p v-if="redundante" class="notice" role="status">Este concepto ya tiene otra activación o está incluido
                    por defecto. Revisá posibles redundancias; los modos de cobro se conservan y un porcentual se aplica
                    una sola vez por servicio.</p>
                <fieldset v-for="(c,i) in form.condiciones" :key="i" class="regla-condicion">
                    <legend>Condición {{ i + 1 }}</legend>
                    <F :model-value="c.question_id" :options="opcionesPregunta" label="Pregunta" required type="select"
                       @update:model-value="cambiarPregunta(c,$event)"/>
                    <F v-model="c.operador" :options="operadores(c.question_id)" label="Operador" required
                       type="select"/>
                    <F v-model="c.option_id" :options="respuestas(c.question_id)" label="Respuesta" required
                       type="select"/>
                    <B :aria-label="'Quitar condición ' + (i+1)" :disabled="form.condiciones.length <= 2" compact
                       variant="ghost" @click="form.condiciones.splice(i,1)">Quitar
                        condición</B>
                </fieldset>
                <B :disabled="form.condiciones.length >= 20" compact variant="secondary" @click="agregar">Agregar
                    condición</B>
                <label class="regla-checkbox"><input v-model="form.active" type="checkbox">Regla activa</label>
            </form>
            <template #footer><B :disabled="form.processing" variant="secondary" @click="abierto=false">Cancelar</B><B
                :disabled="form.processing" form="regla-combinada-form" type="submit">Guardar regla</B></template>
        </SidePanel>
    </v-card>
</template>

<style scoped>
/* El grupo conserva el ancho disponible y el pie fijo común del administrador, también en móvil. */
.reglas-combinadas {
    padding: clamp(18px, 2.5vw, 28px);
    min-width: 0;
}

.reglas-cabecera, .regla-fila, .regla-estado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.reglas-cabecera h2, .regla-estado h3 {
    margin: 0;
    color: #163b65;
}

.reglas-cabecera p, .regla-fila p {
    color: #446075;
    margin: 6px 0;
}

.regla-acciones {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.regla-condiciones {
    padding-left: 20px;
    color: #446075;
    margin: 8px 0 0;
}

.regla-form {
    display: grid;
    gap: 16px;
    padding: 20px 24px;
    min-width: 0;
}

.regla-form :deep(.field) {
    margin: 0;
    min-width: 0;
}

.regla-condicion {
    min-width: 0;
    display: grid;
    gap: 12px;
    border: 1px solid #2574a930;
    padding: 14px;
    border-radius: 10px;
}

.regla-condicion legend {
    padding: 0 6px;
    color: #163b65;
    font-weight: 700;
}

.regla-checkbox {
    display: flex;
    align-items: center;
    gap: 8px;
}

.regla-checkbox input {
    width: 18px;
    height: 18px;
    min-height: 18px;
    flex: 0 0 18px;
    margin: 0;
}

@media (max-width: 520px) {
    .regla-form {
        padding: 16px;
    }
}
</style>
