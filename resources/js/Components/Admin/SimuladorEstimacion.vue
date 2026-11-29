<script>
// Adaptación visual de la respuesta administrativa: conserva importes y estados del servidor, sin recalcularlos.
export function adaptarSimulacionDocumento(resultado,servicio,extras={}) {
    const total=resultado?.total_estimado ?? resultado?.subtotal_conocido;
    const moneda=resultado?.moneda ?? 'USD';
    const vista=resultado ? {...resultado, completa:Boolean(resultado.total_estimado),
        preguntas_pendientes:resultado.preguntas_faltantes,
        principal:{segmento:resultado.base?.segmento},
        adicionales:resultado.adicionales.map(c=>({...c,subtotal_minimo:c.subtotal_min,subtotal_maximo:c.subtotal_max})),
        servicios_adicionales:[],
    } : null;
    return {simulacion:true,desactualizado:extras.desactualizado,issuer:extras.issuer,
        form:{title:servicio.name,description:servicio.description ?? '',desired_deadline:'',contact:{name:'Cliente de prueba'},additional_services:[]},
        selectedService:servicio,extraName:()=>'',
        pricing:{livePreview:vista,summaryCurrency:moneda,previewLoading:extras.cargando,previewError:extras.error,
            equivalenteTexto:extras.equivalenteTexto,reference:null,additionalPrices:[],
            summaryPrice:{hasPrice:Boolean(total),min:total?.minimo,max:total?.maximo,currency:moneda,pending:resultado?.total_estimado ? 0 : 1}},
    };
}
</script>
<script setup>
import {computed, reactive, ref, watch} from 'vue';
import axios from 'axios';
import {money} from '../../support/formatters';
import F from '../UI/FormField.vue';
import {usePage} from '@inertiajs/vue3';
import DocumentoEstimacion from '../Estimates/DocumentoEstimacion.vue';
import SelectorSiNo from '../UI/SelectorSiNo.vue';
import {preguntasVisibles as resolverVisibilidad} from '../../support/preguntasVisibles';

const props = defineProps({service: {type: Object, required: true}, questions: {type: Array, required: true}});
const pagina=usePage();
const respuestas = reactive({});
const resultado = ref(null);
const cargando = ref(false);
const error = ref('');
const desactualizado = ref(false);
const tipos = {
    single_choice: 'Una opción', multiple_choice: 'Varias opciones', number: 'Cantidad', text: 'Texto libre',
};
const preguntasConfiguradas = computed(() => props.questions
    .filter(pregunta => pregunta.active && (pregunta.service_id == null || pregunta.service_id == props.service.id))
    .map(pregunta => ({...pregunta, options: pregunta.options.filter(opcion => opcion.active)})));
const preguntasActivas = computed(() => resolverVisibilidad(preguntasConfiguradas.value, respuestas));
// Las respuestas de preguntas que se ocultan se eliminan del envío de simulación.
watch(preguntasActivas, visibles => {
    const ids = new Set(visibles.map(pregunta => String(pregunta.id)));
    for (const id of Object.keys(respuestas)) if (!ids.has(String(id))) delete respuestas[id];
    // Vue necesita un arreglo antes del primer clic múltiple; sin él un checkbox produce un booleano inválido.
    for (const pregunta of visibles) if (pregunta.input_type === 'multiple_choice' && !Array.isArray(respuestas[pregunta.id])) respuestas[pregunta.id] = [];
}, {immediate: true});
const opcionesTipoCliente = computed(() => preguntasActivas.value.find(p => p.clave_sistema === 'tipo_cliente')?.options ?? []);
const preguntasAdicionales = computed(() => preguntasActivas.value.filter(pregunta => pregunta.clave_sistema !== 'tipo_cliente'));

// Si cambia una respuesta, conservamos el resultado anterior como referencia pero lo marcamos desactualizado.
watch(respuestas, () => { desactualizado.value = Boolean(resultado.value); }, {deep: true});

// El servidor valida la configuración guardada y ejecuta el mismo motor que usa el estimador comercial.
async function calcular() {
    cargando.value = true;
    error.value = '';
    try {
        const {data} = await axios.post(`/admin/servicios/${props.service.id}/simular`, {answers: {...respuestas}});
        resultado.value = data;
        desactualizado.value = false;
    } catch (exception) {
        resultado.value = null;
        error.value = exception.response?.data?.message
            ?? Object.values(exception.response?.data?.errors ?? {}).flat()[0]
            ?? 'No se pudo calcular la simulación. Revisá las respuestas e intentá de nuevo.';
    } finally {
        cargando.value = false;
    }
}

// Reinicia solamente los campos locales de esta previsualización; no modifica datos guardados.
function reiniciar() {
    Object.keys(respuestas).forEach(id => delete respuestas[id]);
    resultado.value = null;
    error.value = '';
    desactualizado.value = false;
}

function opciones(pregunta) {
    return pregunta.options.map(opcion => ({label: opcion.label, value: opcion.id}));
}
function equivalenteEnPesos(valor) {
    const ccl = Number(resultado.value?.ccl?.valor);
    return resultado.value?.moneda === 'USD' && Number.isFinite(ccl) && valor !== null && valor !== undefined
        ? money(Number(valor) * ccl, 'ARS') : null;
}

// Conserva la conversión de presentación ya utilizada; el adaptador solo renombra campos recibidos.
const datosDocumento = computed(() => {
    const total=resultado.value?.total_estimado ?? resultado.value?.subtotal_conocido;
    const min=total ? equivalenteEnPesos(total.minimo) : null;
    const max=total ? equivalenteEnPesos(total.maximo) : null;
    return adaptarSimulacionDocumento(resultado.value,props.service,{
        cargando:cargando.value,error:error.value,desactualizado:desactualizado.value,
        issuer:pagina.props?.issuerDetails,
        equivalenteTexto:min ? min+(total.minimo !== total.maximo ? ' – '+max : '') : '',
    });
});
</script>

<template>
    <section class="card simulador-estimacion" aria-labelledby="titulo-simulador">
        <header class="simulador-cabecera">
            <div>
                <p class="simulador-eyebrow">Prueba interna · usa configuración guardada</p>
                <h2 id="titulo-simulador">Simulador de estimación</h2>
                <p>Probá las respuestas y comprobá el precio antes de publicar el servicio.</p>
            </div>
            <span class="simulador-servicio">{{ service.active ? 'Servicio publicado' : 'Servicio en borrador' }}</span>
        </header>

        <div class="simulador-columnas">
            <form class="simulador-formulario" @submit.prevent="calcular">
                <h3>Preguntas y respuestas</h3>
                <p v-if="!preguntasActivas.length" class="simulador-vacio">No hay preguntas activas para probar. El motor podrá calcular solo el precio base.</p>
                <p v-else-if="!preguntasAdicionales.length" class="simulador-vacio" role="status">
                    Este servicio no tiene preguntas adicionales configuradas. Podés probar el precio base según el tipo de cliente.
                </p>
                <div v-for="pregunta in preguntasActivas" :key="pregunta.id" class="simulador-pregunta">
                    <SelectorSiNo v-if="pregunta.is_yes_no" v-model="respuestas[pregunta.id]" :question="pregunta"
                                  :required="Boolean(pregunta.required)"/>
                    <template v-else>
                        <label class="simulador-etiqueta" :for="`simulacion-${pregunta.id}`">
                            {{ pregunta.question }}<span v-if="pregunta.required"> *</span>
                        </label>
                        <F v-if="pregunta.input_type === 'single_choice'"
                           v-model="respuestas[pregunta.id]" type="select" :options="opciones(pregunta)"
                           placeholder="Seleccioná una opción"/>
                        <fieldset v-else-if="pregunta.input_type === 'multiple_choice'" class="simulador-opciones">
                            <legend class="visually-hidden">{{ pregunta.question }}</legend>
                            <label v-for="opcion in pregunta.options" :key="opcion.id" class="simulador-opcion">
                                <input v-model="respuestas[pregunta.id]" type="checkbox" :value="opcion.id">
                                <span>{{ opcion.label }}</span>
                            </label>
                        </fieldset>
                        <F v-else-if="pregunta.input_type === 'number'" v-model="respuestas[pregunta.id]"
                           type="number" min="1" max="10000" step="1" placeholder="Ingresá una cantidad"/>
                        <F v-else v-model="respuestas[pregunta.id]" type="textarea"
                           placeholder="Escribí una respuesta de prueba"/>
                    </template>
                </div>
                <div class="simulador-acciones">
                    <button type="button" class="simulador-boton simulador-secundario" @click="reiniciar">Reiniciar</button>
                    <button type="submit" class="simulador-boton simulador-principal" :disabled="cargando">
                        {{ cargando ? 'Calculando…' : 'Calcular simulación' }}
                    </button>
                </div>
            </form>

            <section class="simulador-resultado" aria-labelledby="titulo-resultado">
                <h3 id="titulo-resultado" class="visually-hidden">Resultado y desglose</h3>
                <DocumentoEstimacion v-bind="datosDocumento"/>
            </section>
        </div>
    </section>
</template>

<style scoped>
/* Las dos columnas pueden reducirse sin empujar el ancho de la ficha que las contiene. */
.simulador-estimacion { container-type:inline-size; box-sizing:border-box; width:100%; max-width:100%; min-width:0; padding:clamp(18px, 2.5vw, 28px); }
.simulador-cabecera { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; min-width:0; margin-bottom:18px; }
.simulador-cabecera > div { min-width:0; }
.simulador-cabecera h2 { margin:0 0 6px; color:#163b65; font-size:1.3rem; }
.simulador-cabecera p { margin:0; color:#446075; }
.simulador-eyebrow { margin:0 0 6px !important; color:#2574a9 !important; font-size:.74rem; font-weight:700; letter-spacing:.1em; text-transform:uppercase; }
.simulador-servicio { flex:0 1 auto; max-width:40%; padding:6px 10px; border-radius:999px; background:#f5f9fa; color:#446075; font-size:.8rem; overflow-wrap:anywhere; }
.simulador-columnas { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; align-items:start; min-width:0; }
.simulador-formulario { box-sizing:border-box; width:100%; max-width:100%; min-width:0; align-self:start; padding:18px; border:1px solid #d3e3e8; border-radius:14px; background:#fff; }
.simulador-formulario > *,.simulador-resultado > * { min-width:0; }
.simulador-formulario h3 { margin:0 0 14px; color:#153b64; font-size:1.06rem; }
.simulador-pregunta { display:grid; gap:7px; margin:0 0 16px; }
.simulador-pregunta :deep(.field),.simulador-pregunta :deep(.v-input),.simulador-pregunta :deep(.v-field) { min-width:0; max-width:100%; }
.simulador-etiqueta { color:#153b64; font-size:.9rem; font-weight:600; }
.simulador-etiqueta span { color:#1f6f7f; }
.simulador-opciones { margin:0; padding:10px 14px; border:1px solid #d3e3e8; border-radius:10px; }
.simulador-opcion { display:flex; align-items:center; gap:9px; min-height:32px; color:#153b64; }
.simulador-opcion input { width:16px; height:16px; accent-color:#1f6f7f; }
.simulador-acciones { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:10px; margin-top:20px; }
.simulador-boton { min-height:40px; padding:8px 16px; border:1px solid #153b64; border-radius:8px; font:inherit; font-size:.9rem; cursor:pointer; }
.simulador-principal { background:#153b64; color:#fff; font-weight:700; }
.simulador-principal:disabled { opacity:.6; cursor:wait; }
.simulador-secundario { background:#fff; color:#153b64; }
.simulador-vacio,.simulador-ayuda { margin:0; padding:12px 14px; border-left:3px solid #2db3a3; background:#f5f9fa; color:#446075; font-size:.88rem; }
.visually-hidden { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
@media (max-width:760px) { .simulador-columnas { grid-template-columns:minmax(0,1fr); } }
/* También considera el ancho que deja la navegación del administrador, no solo el viewport. */
@container (max-width:760px) { .simulador-columnas { grid-template-columns:minmax(0,1fr); } }
@media (max-width:560px) {
    .simulador-cabecera { flex-direction:column; gap:10px; }
    .simulador-servicio { max-width:100%; }
    .simulador-formulario { padding:15px; }
    .simulador-acciones { justify-content:stretch; }
    .simulador-acciones .simulador-boton { flex:1 1 auto; }
}
</style>
