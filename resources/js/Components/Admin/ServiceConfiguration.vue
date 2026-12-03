<script setup>
import SidePanel from '../UI/SidePanel.vue';
import {computed, ref, useId, watch} from 'vue';
import {VList, VListItem, VMenu, VSelect, VTable, VTooltip} from 'vuetify/components';
import {router, useForm, usePage} from '@inertiajs/vue3';
import B from '../UI/AppButton.vue';
import F from '../UI/FormField.vue';
import S from '../UI/StatusBadge.vue';
import AppIcon from '../UI/AppIcon.vue';
import AccionIcono from '../UI/AccionIcono.vue';
import {confirmarAccionConfiguracion, mostrarConfirmacionEliminacion} from '../../support/confirmarEliminacion';
import {demoNotice} from '../../support/prototype';
import ImportesServicio from './ImportesServicio.vue';
import TipoImporteAdicional from './TipoImporteAdicional.vue';
import ReglasEconomicasCombinadas from './ReglasEconomicasCombinadas.vue';
import {conceptosPendientesDePrecio, datosDeImportes, prepararImporte} from './preciosServicio';
import {cantidadConNombre, modosCobroAdicionales, tipoAdicional} from '../../support/presentacionAdicionales';
import {ayudaCotizacion, modalidadesPrecio} from '../../support/modalidadesPrecio';
import {money} from '../../support/formatters';
import {useSubmit} from '../../support/useSubmit';

// La ficha separa lo propio del servicio de las preguntas compartidas por todo el catálogo.
const props = defineProps({service: Object, administration: Object, section: String});
const submit = useSubmit();
const pagina = usePage();
// Los botones del pie flotante envían su formulario con la validación nativa.
const idEditor = useId();
const formularios = {
    plantilla: idEditor + '-plantilla',
    configuracion: idEditor + '-configuracion',
    precios: idEditor + '-precios',
};
const preguntasDesvinculadas = computed(() => (props.administration.questionExclusions ?? [])
    .filter(v => Number(v.service_id) === Number(props.service.id)).map(v => Number(v.question_id)));
const questions = computed(() => props.administration.questions.filter(q =>
    (q.service_id == props.service.id || q.service_id == null) && !preguntasDesvinculadas.value.includes(Number(q.id))));
const preguntasParaRestaurar = computed(() => props.administration.questions.filter(q =>
    (q.service_id == props.service.id || q.service_id == null) && preguntasDesvinculadas.value.includes(Number(q.id))));
const components = computed(() => props.administration.components.filter(c => c.service_id == props.service.id
    && c.slug !== 'segmento-tarifario-2026-11'));
const sharedComponents = computed(() => props.administration.sharedComponents ?? []);
const preguntaSistema = computed(() => questions.value.find(q => q.clave_sistema === 'tipo_cliente'));
const gruposPreguntas = computed(() => [
    {
        id: 'propias',
        titulo: 'Preguntas de este servicio',
        descripcion: 'Definen el alcance de este servicio.',
        registros: questions.value.filter(q => q.service_id != null && q.clave_sistema !== 'tipo_cliente')
    },
    {
        id: 'generales',
        titulo: 'Preguntas generales',
        descripcion: 'Se aplican a todos los servicios. Los cambios afectan las solicitudes nuevas.',
        registros: questions.value.filter(q => q.service_id == null && q.clave_sistema !== 'tipo_cliente')
    },
]);
// Agrupa el listado administrativo por sección y deja explícitas las preguntas pendientes de clasificar.
const agruparPreguntasPorCategoria = preguntas => {
    const grupos = new Map();
    for (const pregunta of preguntas) {
        const categoria = String(pregunta.category ?? '').trim() || 'Sin sección';
        if (!grupos.has(categoria)) grupos.set(categoria, []);
        grupos.get(categoria).push(pregunta);
    }
    return [...grupos].map(([titulo, registros]) => ({titulo, registros}));
};
const conceptosActivos = computed(() => components.value.filter(c => c.active));
const rules = computed(() => props.administration.rules.filter(r => components.value.some(c => c.id == r.service_component_id)));
const options = computed(() => questions.value.flatMap(q => q.options.map(o => ({
    value: o.id,
    label: `${q.question}: ${o.label}${q.active && o.active ? '' : ' (inactiva)'}`
}))));
const componentOptions = computed(() => components.value.map(c => ({
    value: c.id,
    label: `${tipoAdicional(c)}: ${c.name}${c.active ? '' : ' (inactivo)'}`
})));
const types = [{value: 'single_choice', label: 'Una opción'}, {
    value: 'multiple_choice',
    label: 'Varias opciones'
}, {value: 'number', label: 'Cantidad'}, {value: 'text', label: 'Texto libre'}];
const typesWithBinary = computed(() => [...types.slice(0, 1), {value: 'yes_no', label: 'Sí / No'}, ...types.slice(1)]);
const modosCobro = modosCobroAdicionales;
const titulos = {preguntas: 'pregunta', componentes: 'concepto', reglas: 'regla'};
const labelFor = type => types.find(t => t.value === type)?.label ?? type;
const questionFor = optionId => props.administration.questions.find(q => q.options.some(o => o.id == optionId));
const optionLabel = id => questionFor(id)?.options.find(o => o.id == id)?.label ?? 'Opción inactiva';
const componentName = id => components.value.find(c => c.id == id)?.name ?? 'Componente';
const ruleIsCurrent = rule => rule.active && questionFor(rule.estimator_option_id)?.active
    && !preguntasDesvinculadas.value.includes(Number(questionFor(rule.estimator_option_id)?.id))
    && questionFor(rule.estimator_option_id)?.options.some(o => o.id == rule.estimator_option_id && o.active);
const nombreConceptoCobrado = rule => {
    const componente = components.value.find(item => Number(item.id) === Number(rule.service_component_id));
    const modo = componente?.tipo_importe === 'porcentaje' && componente?.modalidad_precio !== 'cotizacion'
        ? referenciaPorcentual(componente) + ' · Una vez por servicio'
        : (modosCobro.find(item => item.value === componente?.modo_cobro)?.label ?? modosCobro[0].label);
    return `${componentName(rule.service_component_id)} · ${modo}`;
};
// Solo se muestran condiciones aplicables, incluidas las cantidades ingresadas por el cliente.
const activeRulesFor = id => rules.value.filter(rule => rule.service_component_id == id && ruleIsCurrent(rule));
const quantityQuestionsFor = id => questions.value.filter(question =>
    question.active && question.input_type === 'number' && question.quantity_component_id == id);
// Resume preguntas, opciones y reglas asociadas a cada concepto sin crear una relación paralela.
const reglasDelConcepto = id => rules.value.filter(rule => Number(rule.service_component_id) === Number(id));
const reglaOpcion = id => rules.value.filter(rule => Number(rule.estimator_option_id) === Number(id));
const conceptosDeOpcion = id => reglaOpcion(id).filter(rule => rule.active).map(nombreConceptoCobrado);
const usoDelConcepto = id => {
    const reglas = reglasDelConcepto(id);
    const preguntas = new Set(reglas.map(rule => questionFor(rule.estimator_option_id)?.id).filter(Boolean));
    quantityQuestionsFor(id).forEach(question => preguntas.add(question.id));
    const combinadas = (props.administration.combinedRules ?? []).filter(r => Number(r.service_component_id) === Number(id));
    const opciones = new Set(reglas.map(rule => rule.estimator_option_id));
    combinadas.forEach(r => r.condiciones.forEach(c => {
        preguntas.add(c.question_id);
        opciones.add(c.option_id);
    }));
    return {preguntas: preguntas.size, opciones: opciones.size, reglas: reglas.length + combinadas.length};
};
// La reutilización copia la definición al servicio actual y deja los precios y las reglas en su origen.
const reutilizar = ref(null);
const categoriaOrigen = ref('');
const servicioOrigen = ref('');
const seleccionPlantilla = ref('');
const menuPlantillas = {contentClass: 'menu-plantillas-servicio', maxWidth: 'min(512px, calc(100vw - 32px))'};
const plantillas = computed(() => {
    const esPregunta = reutilizar.value === 'preguntas';
    const registros = esPregunta ? props.administration.questions : props.administration.components;
    return registros.filter(r => r.active && (esPregunta || r.component_kind !== 'shared')
        && r.service_id != null && r.service_id != props.service.id &&
        (esPregunta
            ? !questions.value.some(q => q.active && q.question === r.question)
            : !components.value.some(c => c.slug === r.slug)));
});
// Solo se ofrecen categorías y servicios con plantillas reutilizables. Cada cambio limpia la selección dependiente.
const opcionesPorNombre = registros => registros.map(registro => ({value: registro.id, label: registro.name}))
    .sort((a, b) => a.label.localeCompare(b.label, 'es'));
const serviciosConPlantillas = computed(() => {
    const ids = new Set(plantillas.value.map(r => Number(r.service_id)));
    return props.administration.services.filter(s => ids.has(Number(s.id)));
});
const categoriasOrigen = computed(() => {
    const ids = new Set(serviciosConPlantillas.value.map(s => Number(s.service_category_id)));
    return opcionesPorNombre(props.administration.categories.filter(c => ids.has(Number(c.id))));
});
const serviciosOrigen = computed(() => opcionesPorNombre(serviciosConPlantillas.value.filter(s =>
    s.service_category_id == categoriaOrigen.value)));
const plantillasDelServicio = computed(() => plantillas.value.filter(r => r.service_id == servicioOrigen.value));
const opcionesPlantilla = computed(() => opcionesPorNombre(plantillasDelServicio.value.map(r => ({
    id: r.id,
    name: r.question ?? r.name
}))));
const plantillaElegida = computed(() => plantillasDelServicio.value.find(r => r.id == seleccionPlantilla.value));

function elegirServicioOrigen(valor) {
    servicioOrigen.value = valor;
    seleccionPlantilla.value = '';
}

function elegirCategoriaOrigen(valor) {
    categoriaOrigen.value = valor;
    elegirServicioOrigen('');
}

function abrirReutilizacion(tipo) {
    elegirCategoriaOrigen('');
    reutilizar.value = tipo;
}

function copiarPlantilla() {
    const original = plantillaElegida.value;
    if (!original) return;
    const tipo = reutilizar.value;
    reutilizar.value = null;
    const copia = {...original, id: null, service_id: props.service.id, quantity_component_id: null, is_default: false};
    if (tipo === 'preguntas') copia.options = (original.options ?? []).filter(option => option.active).map(option => ({
        id: null, label: option.label, component_ids: [], active: true,
    }));
    edit(tipo, copia);
}

const dialog = ref(false);
const resource = ref('preguntas');
const form = useForm({});
// El tipo binario conserva las respuestas económicas actuales y completa las etiquetas al elegirlo.
watch(() => form.input_type, tipo => {
    if (tipo !== 'yes_no') return;
    const actuales = form.options ?? [];
    if (actuales.length === 2 && actuales[0].label === 'Sí' && actuales[1].label === 'No') return;
    form.options = ['Sí', 'No'].map((label, indice) => ({
        id: actuales[indice]?.id ?? null,
        label,
        component_ids: actuales[indice]?.component_ids ?? [],
    }));
});
// Los campos de la pregunta del sistema mantienen el ID de cada variante aunque cambie su texto.
const segmentosEditables = ref([]);
const nombresSegmentos = {particular: 'Particular', pyme: 'PyME', empresa: 'Empresa'};
const puedeGeneralizar = ref(false);
const alcance = computed({
    get: () => form.service_id == null ? 'general' : 'servicio',
    set: valor => {
        form.service_id = valor === 'general' ? null : props.service.id;
    },
});
const fields = {
    preguntas: ['id', 'service_id', 'question', 'category', 'input_type', 'is_yes_no', 'sort_order', 'options_text', 'options', 'quantity_component_id', 'required', 'active',
        'visibility_question_id', 'visibility_operator', 'visibility_option_id'],
    componentes: ['id', 'service_id', 'name', 'slug', 'description', 'unit_code', 'is_default', 'default_quantity', 'modo_cobro', 'modalidad_precio', 'tipo_importe', 'porcentaje', 'active'],
    reglas: ['id', 'estimator_option_id', 'service_component_id', 'quantity', 'active'],
};

function edit(kind, row = {}, general = false) {
    resource.value = kind;
    segmentosEditables.value = kind === 'preguntas' && row.clave_sistema === 'tipo_cliente'
        ? row.options.filter(option => Object.hasOwn(nombresSegmentos, option.clave_segmento)) : [];
    const defaults = {
        id: null,
        service_id: general ? null : props.service.id,
        question: '',
        category: '',
        input_type: 'single_choice',
        is_yes_no: false,
        sort_order: 0,
        options_text: '',
        options: [],
        quantity_component_id: null,
        visibility_question_id: null,
        visibility_operator: null,
        visibility_option_id: null,
        required: true,
        active: true,
        name: '',
        slug: '',
        description: '',
        unit_code: 'unidad',
        is_default: false,
        default_quantity: 1,
        modo_cobro: 'heredado',
        modalidad_precio: 'tarifario',
        tipo_importe: 'importe', porcentaje: null,
        estimator_option_id: '',
        service_component_id: '',
        quantity: 1
    };
    const values = {
        ...defaults, ...row,
        active: row.active == null ? true : Boolean(row.active),
        required: row.required == null ? true : Boolean(row.required),
        is_default: Boolean(row.is_default),
        options_text: row.options?.filter(o => o.active).map(o => o.label).join('\n') ?? '',
        options: row.options?.filter(o => o.active).map(o => ({
            id: o.id ?? null, label: o.label,
            component_ids: o.component_ids ?? rules.value.filter(rule => Number(rule.estimator_option_id) === Number(o.id)
                && components.value.some(component => Number(component.id) === Number(rule.service_component_id)))
                .map(rule => Number(rule.service_component_id)),
        })) ?? [],
    };
    values.is_yes_no = Boolean(row.is_yes_no);
    values.input_type = values.is_yes_no ? 'yes_no' : values.input_type;
    if (kind === 'preguntas' && !segmentosEditables.value.length
        && ['single_choice', 'multiple_choice', 'yes_no'].includes(values.input_type) && !values.options.length) {
        values.options = [{id: null, label: '', component_ids: []}];
    }
    if (values.input_type === 'yes_no' && values.options.length === 1 && !values.options[0].label) {
        values.options = [{id: null, label: 'Sí', component_ids: []}, {id: null, label: 'No', component_ids: []}];
    }
    puedeGeneralizar.value = kind === 'preguntas' && values.service_id != null && !row.quantity_component_id;
    const datos = Object.fromEntries(fields[kind].map(key => [key, values[key]]));
    if (segmentosEditables.value.length) {
        datos.etiquetas_segmentos = Object.fromEntries(segmentosEditables.value.map(option => [option.id, option.label]));
    }
    form.defaults(datos);
    form.reset();
    form.clearErrors();
    dialog.value = true;
}

function save() {
    form.transform(values => {
        const datos = Object.fromEntries(fields[resource.value].map(key => [key, values[key]]));
        if (segmentosEditables.value.length) {
            delete datos.options_text;
            delete datos.options;
            datos.etiquetas_segmentos = values.etiquetas_segmentos;
        } else if (resource.value === 'preguntas') {
            datos.is_yes_no = values.input_type === 'yes_no';
            datos.input_type = datos.is_yes_no ? 'single_choice' : values.input_type;
            delete datos.options_text;
            if (!['single_choice', 'multiple_choice', 'yes_no'].includes(values.input_type)) delete datos.options;
        }
        return {
            ...datos, catalog_service_id: props.service.id,
            quantity_component_id: values.input_type === 'number' ? values.quantity_component_id || null : null
        };
    });
    submit(form, `/admin/guardar/${resource.value}`, {
        onSuccess: () => {
            dialog.value = false;
        }
    });
}

// Cada opción conserva su ID al cambiar el texto y edita solo reglas del servicio abierto.
function agregarOpcion() {
    form.options.push({id: null, label: '', component_ids: []});
}

function quitarOpcion(indice) {
    if (form.input_type === 'yes_no' || form.options.length <= 1) return;
    form.options.splice(indice, 1);
}

// Las preguntas anteriores del mismo servicio o generales son las únicas referencias válidas.
const preguntasOrigen = computed(() => questions.value.filter(pregunta => pregunta.active)
    .filter(pregunta => Number(pregunta.id) !== Number(form.id)
        && (Number(pregunta.sort_order) < Number(form.sort_order)
            || (Boolean(form.id) && Number(pregunta.sort_order) === Number(form.sort_order)
                && Number(pregunta.id) < Number(form.id)))
        && ['single_choice', 'multiple_choice'].includes(pregunta.input_type))
    .filter(pregunta => pregunta.service_id == null || Number(pregunta.service_id) === Number(props.service.id))
    .map(pregunta => ({value: pregunta.id, label: pregunta.question})));
const preguntaOrigen = computed(() => questions.value.find(pregunta => Number(pregunta.id) === Number(form.visibility_question_id)));
const opcionesOrigen = computed(() => (preguntaOrigen.value?.options ?? []).filter(opcion => opcion.active)
    .map(opcion => ({value: opcion.id, label: opcion.label})));
const operadoresOrigen = computed(() => preguntaOrigen.value?.input_type === 'multiple_choice'
    ? [{value: 'contains', label: 'Incluye la respuesta'}, {value: 'not_contains', label: 'No incluye la respuesta'}]
    : [{value: 'equals', label: 'Es igual a'}, {value: 'not_equals', label: 'Es distinta de'}]);
const modoVisibilidad = computed({
    get: () => form.visibility_question_id ? 'conditional' : 'always',
    set: valor => {
        if (valor === 'always') {
            form.visibility_question_id = null;
            form.visibility_operator = null;
            form.visibility_option_id = null;
        }
    },
});

function cambiarPreguntaOrigen(id) {
    form.visibility_question_id = id;
    form.visibility_option_id = null;
    form.visibility_operator = preguntasOrigen.value.find(pregunta => Number(pregunta.value) === Number(id))
    && questions.value.find(pregunta => Number(pregunta.id) === Number(id))?.input_type === 'multiple_choice'
        ? 'contains' : 'equals';
}

watch(() => form.input_type, tipo => {
    if (tipo === 'yes_no' && !form.options.some(opcion => opcion.label)) {
        form.options = [{id: null, label: 'Sí', component_ids: []}, {id: null, label: 'No', component_ids: []}];
    }
});

// Cada selector muestra los conceptos activos del servicio y conserva visibles los inactivos ya vinculados.
function opcionesConceptosPara(opcion) {
    const vinculados = new Set((opcion.component_ids ?? []).map(Number));
    return components.value
        .filter(concepto => concepto.active || vinculados.has(Number(concepto.id)))
        .map(concepto => {
            const precio = precioConcepto(concepto.id);
            const modo = concepto.tipo_importe === 'porcentaje' && concepto.modalidad_precio !== 'cotizacion' ? 'Una vez por servicio' : (modosCobro.find(item => item.value === concepto.modo_cobro)?.label ?? modosCobro[0].label);
            const tienePrecioVigente = precio?.price_min != null && precio?.price_max != null;
            const importeReferencia = concepto.modalidad_precio === 'cotizacion' ? 'A cotizar por un profesional' : concepto.tipo_importe === 'porcentaje' ? referenciaPorcentual(concepto) : tienePrecioVigente
                ? importe(precio)
                : 'Sin precio cargado · requiere cotización';
            return {
                value: Number(concepto.id),
                label: concepto.name + (concepto.active ? '' : ' (inactivo)'),
                tipo: tipoAdicional(concepto),
                detalle: `${tipoAdicional(concepto)} · ${modo} · ${importeReferencia}`,
            };
        });
}

// El servidor identifica la versión vigente con el mismo criterio que usa el catálogo.
const currentTariff = computed(() => props.administration.currentTariff);
const moneda = computed(() => currentTariff.value?.currency_code ?? 'ARS');
const cotizacion = computed(() => props.administration.currentCcl?.valor);
const referenciaPorcentual = c => c.porcentaje == null ? 'Porcentaje sin configurar' : Number(c.porcentaje) + ' % sobre el precio base';
const tieneImporte = c => c.tipo_importe === 'porcentaje' ? c.porcentaje != null : Boolean(precioConcepto(c.id));
const precioConcepto = id => {
    const concepto = components.value.find(item => Number(item.id) === Number(id));
    if (concepto?.component_kind === 'shared') {
        const precio = sharedComponents.value.find(item => Number(item.id) === Number(concepto.shared_component_id));
        return precio?.price_min != null && precio?.price_max != null ? precio : null;
    }
    return currentTariff.value?.components.find(p => p.service_component_id == id);
};
// Las nuevas props de Inertia después de guardar recalculan el aviso sin mantener un contador paralelo.
const pendientesDePrecio = computed(() => conceptosPendientesDePrecio(components.value, precioConcepto));
const preciosPorSegmento = computed(() => props.administration.clientSegments.map(segment => ({
    ...segment,
    price: currentTariff.value?.segments?.find(price => price.service_id == props.service.id && price.estimator_option_id == segment.id),
})));
// El resumen reúne conceptos propios y compartidos con el precio de la tarifa vigente.
const conceptosConPrecio = computed(() => conceptosActivos.value.map(concepto => {
    const precio = precioConcepto(concepto.id);
    const esPorcentaje = concepto.tipo_importe === 'porcentaje' && concepto.modalidad_precio !== 'cotizacion';
    const tienePrecioActual = precio?.price_min != null && precio?.price_max != null;
    const faltaPorcentaje = esPorcentaje && concepto.porcentaje == null;
    const importeActual = concepto.modalidad_precio === 'cotizacion'
        ? 'A cotizar'
        : esPorcentaje
            ? faltaPorcentaje ? 'Falta configurar porcentaje' : referenciaPorcentual(concepto)
            : tienePrecioActual
                ? importe(precio)
                : 'Falta agregar precio';

    return {
        ...concepto,
        importeActual,
        precioPendiente: concepto.modalidad_precio !== 'cotizacion' && (faltaPorcentaje || (!esPorcentaje && !tienePrecioActual)),
    };
}));
const tienePreciosVigentes = computed(() => {
    const base = currentTariff.value?.services?.find(price => price.service_id == props.service.id);
    return Boolean((base && (Number(base.price_min) > 0 || Number(base.price_max) > 0))
        || preciosPorSegmento.value.some(segment => Boolean(segment.price)));
});
const coberturaCompleta = computed(() => preciosPorSegmento.value.length > 0
    && preciosPorSegmento.value.every(segment => Boolean(segment.price))
    && conceptosActivos.value.filter(c => c.is_default && c.modalidad_precio !== 'cotizacion').every(tieneImporte));
const automatica = computed(() => props.service.estimation_mode === 'automatic');
const tieneAdicionalesCompartidos = computed(() => conceptosActivos.value.some(c => c.component_kind === 'shared'));
const panelPrecios = ref(false);
const formularioPrecios = useForm({precios: {segmentos: [], conceptos: []}});
const panelCompartidos = ref(false);
const preguntaVistaPrevia = ref(null);
const conceptoVistaPrevia = ref(null);
const formularioVinculo = useForm({shared_component_id: ''});
const vinculosOcupados = ref(false);
const eliminacion = useForm({service_id: props.service.id});

// Reutiliza SweetAlert2 y conserva el motivo del bloqueo dentro de la confirmación existente.
function eliminarConcepto(concepto) {
    if (pagina.props.preview) {
        demoNotice.value = 'Vista de referencia: no se eliminan registros reales.';
        return;
    }
    mostrarConfirmacionEliminacion({
        entidad: 'concepto', nombre: concepto.name, eliminar: () => new Promise(resolve => {
            eliminacion.delete(`/admin/catalogo/componentes/${concepto.id}`, {
                preserveScroll: true, onSuccess: () => resolve(true),
                onError: errors => resolve(errors.eliminar_catalogo ?? 'No se pudo eliminar el concepto.'),
                onCancel: () => resolve('Eliminación cancelada.'),
            });
        })
    });
}

// El servidor decide si el historial o las dependencias permiten la operación; el editor muestra su motivo.
function operarConfiguracion(tipo, id, accion, nombre = '') {
    if (pagina.props.preview) {
        demoNotice.value = 'Vista de referencia: no se modifican registros reales.';
        return;
    }
    const ruta = tipo === 'pregunta'
        ? `/admin/servicios/${props.service.id}/preguntas/${id}/accion`
        : tipo === 'componente' ? `/admin/servicios/${props.service.id}/componentes/${id}/accion`
            : `/admin/servicios/${props.service.id}/reglas/${tipo}/${id}/accion`;
    const ejecutar = () => new Promise(resolve => router.post(ruta, {accion}, {
        preserveScroll: true,
        onSuccess: () => resolve(true),
        onError: errores => resolve(errores.accion ?? 'No se pudo completar la acción.'),
        onCancel: () => resolve('Acción cancelada.'),
    }));
    const mensaje = accion === 'eliminar' ? `Eliminar ${nombre} definitivamente` : `${accion} ${nombre}`;
    const pregunta = tipo === 'pregunta' ? props.administration.questions.find(item => Number(item.id) === Number(id)) : null;
    const detalle = tipo === 'pregunta'
        ? accion === 'desvincular' ? 'La pregunta dejará de aparecer solo en este servicio. Las respuestas guardadas se conservan.'
            : accion === 'desactivar' ? pregunta?.service_id == null
                ? 'La pregunta quedará inactiva para todos los servicios. Se conservarán las respuestas históricas.'
                : 'La pregunta dejará de aplicarse a este servicio en las nuevas estimaciones. Se conservarán las respuestas históricas.'
                : accion === 'activar' ? pregunta?.service_id == null
                    ? 'La pregunta volverá a estar disponible en todos los servicios.'
                    : 'La pregunta volverá a estar disponible en este servicio.'
                    : 'Solo se permite si no existen dependencias ni registros históricos.'
        : tipo === 'componente'
            ? accion === 'desactivar' ? 'El adicional dejará de aplicarse a nuevas estimaciones. Se conservarán las configuraciones y respuestas históricas.'
                : 'El adicional volverá a aplicarse en las próximas estimaciones.'
            : accion === 'desactivar' ? 'La regla dejará de aplicarse a las próximas estimaciones.'
                : 'Solo se permite si no existen dependencias ni registros históricos.';
    confirmarAccionConfiguracion({
        titulo: `¿${mensaje}?`, detalle,
        accion: accion === 'eliminar' ? 'Eliminar' : accion === 'desvincular' ? 'Desvincular' : accion === 'activar' ? 'Activar' : 'Desactivar', ejecutar
    });
}

function restaurarPregunta(pregunta) {
    if (pagina.props.preview) {
        demoNotice.value = 'Vista de referencia: no se modifican registros reales.';
        return;
    }
    router.post(`/admin/servicios/${props.service.id}/preguntas/${pregunta.id}/accion`, {accion: 'restaurar'}, {preserveScroll: true});
}

const disponiblesCompartidos = computed(() => sharedComponents.value.filter(shared => shared.active
    && !components.value.some(component => Number(component.shared_component_id) === Number(shared.id) && component.active)));

// La edición muestra solo las variantes y los adicionales de la ficha abierta.
function editarPrecios() {
    const reutilizar = moneda.value === 'USD';
    formularioPrecios.defaults({
        precios: {
            segmentos: preciosPorSegmento.value.map(s => prepararImporte(s.id, s.label, reutilizar ? s.price : null)),
            conceptos: conceptosActivos.value.filter(c => c.component_kind !== 'shared' && c.modalidad_precio !== 'cotizacion' && c.tipo_importe !== 'porcentaje')
                .map(c => prepararImporte(c.id, c.name, reutilizar ? precioConcepto(c.id) : null)),
        },
    });
    formularioPrecios.resetAndClearErrors();
    panelPrecios.value = true;
}

function guardarPrecios() {
    formularioPrecios.transform(({precios}) => ({precios: datosDeImportes(precios)}));
    submit(formularioPrecios, '/admin/servicios/' + props.service.id + '/precios', {
        onSuccess: () => {
            panelPrecios.value = false;
        },
    });
}

// El servicio crea un vínculo local para mantener sus reglas, sin copiar la identidad ni el precio compartido.
function abrirVincularCompartido() {
    formularioVinculo.defaults({shared_component_id: ''});
    formularioVinculo.resetAndClearErrors();
    panelCompartidos.value = true;
}

function vincularCompartido() {
    if (!formularioVinculo.shared_component_id) return;
    submit(formularioVinculo, `/admin/servicios/${props.service.id}/adicionales-compartidos/${formularioVinculo.shared_component_id}`, {
        onSuccess: () => {
            panelCompartidos.value = false;
        },
    });
}

const reglasDependientes = id => reglasDelConcepto(id).filter(regla => regla.active);
const gruposDependientes = id => Number(components.value.find(c => Number(c.id) === Number(id))?.combined_dependency_count ?? 0);
const otrosVinculos = id => Number(components.value.find(c => Number(c.id) === Number(id))?.alternative_dependency_count ?? 0) + gruposDependientes(id);

// El vínculo queda inactivo para preservar la referencia que podrían usar los snapshots históricos.
function desvincularCompartido(concepto) {
    if (reglasDependientes(concepto.id).length || quantityQuestionsFor(concepto.id).length || otrosVinculos(concepto.id)) return;
    confirmarAccionConfiguracion({
        titulo: `¿Desvincular ${concepto.name}?`,
        detalle: 'El adicional dejará de estar disponible en este servicio. Su definición y precio central se conservarán.',
        accion: 'Desvincular',
        ejecutar: () => new Promise(resolve => {
            vinculosOcupados.value = true;
            router.delete(`/admin/servicios/${props.service.id}/adicionales-compartidos/${concepto.shared_component_id}`, {
                preserveScroll: true,
                onSuccess: () => resolve(true),
                onError: errores => resolve(errores.shared_component_id ?? 'No se pudo desvincular el adicional.'),
                onCancel: () => resolve('Acción cancelada.'),
                onFinish: () => vinculosOcupados.value = false,
            });
        }),
    });
}

function operarComponente(concepto, accion) {
    operarConfiguracion('componente', concepto.id, accion, `el adicional ${concepto.name}`);
}

const gruposConceptos = computed(() => [
    {
        id: 'compartidos',
        titulo: 'Adicionales compartidos',
        registros: conceptosActivos.value.filter(c => c.component_kind === 'shared')
    },
    {
        id: 'incluidos',
        titulo: 'Específicos · incluidos por defecto',
        registros: conceptosActivos.value.filter(c => c.component_kind !== 'shared' && c.is_default)
    },
    {
        id: 'condicionales',
        titulo: 'Específicos · según las respuestas',
        registros: conceptosActivos.value.filter(c => c.component_kind !== 'shared' && !c.is_default && (activeRulesFor(c.id).length || quantityQuestionsFor(c.id).length || gruposDependientes(c.id)))
    },
    {
        id: 'pendientes',
        titulo: 'Específicos · sin condición configurada',
        registros: conceptosActivos.value.filter(c => c.component_kind !== 'shared' && !c.is_default && !activeRulesFor(c.id).length && !quantityQuestionsFor(c.id).length && !gruposDependientes(c.id))
    },
    {id: 'inactivos', titulo: 'Inactivos', registros: components.value.filter(c => !c.active)},
].filter(grupo => grupo.registros.length));
// Oculta descripciones que solo repiten el nombre y evita llenar la columna de uso con ceros.
const descripcionAdicional = concepto => {
    const normalizar = valor => String(valor ?? '').trim().replace(/\s+/g, ' ').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
    const descripcion = String(concepto.description ?? '').trim();
    return descripcion && normalizar(descripcion) !== normalizar(concepto.name) ? descripcion : '';
};
const resumenUsoAdicional = concepto => {
    const uso = usoDelConcepto(concepto.id);
    const vinculaciones = [
        uso.preguntas && cantidadConNombre(uso.preguntas, 'pregunta', 'preguntas'),
        uso.opciones && cantidadConNombre(uso.opciones, 'opción', 'opciones'),
        uso.reglas && cantidadConNombre(uso.reglas, 'regla', 'reglas'),
    ].filter(Boolean);
    return vinculaciones.length ? vinculaciones.join(' · ') : 'Sin vinculaciones';
};
const conceptosSinVinculo = computed(() => conceptosActivos.value.filter(concepto => concepto.component_kind !== 'shared' && !concepto.is_default
    && !activeRulesFor(concepto.id).length && !quantityQuestionsFor(concepto.id).length && !gruposDependientes(concepto.id)));
const conceptosSinPrecioVinculados = computed(() => conceptosActivos.value.filter(concepto =>
    !concepto.is_default && (activeRulesFor(concepto.id).length || quantityQuestionsFor(concepto.id).length || gruposDependientes(concepto.id))
    && concepto.modalidad_precio !== 'cotizacion' && !tieneImporte(concepto)));
const opcionesActivas = computed(() => options.value.filter(opcion => {
    const pregunta = questionFor(opcion.value);
    return pregunta?.active && pregunta.options.some(o => o.id == opcion.value && o.active);
}));

function importe(precio) {
    if (!precio) return 'Sin precio vigente';
    const minimo = money(precio.price_min, moneda.value);
    return Number(precio.price_min) === Number(precio.price_max)
        ? minimo
        : minimo + ' a ' + money(precio.price_max, moneda.value);
}
</script>

<template>
    <div class="service-configuration">
        <!-- Cada pregunta muestra su alcance, su estado y si requiere respuesta. -->
        <template v-if="section === 'preguntas'">
            <v-card v-if="preguntaSistema" class="card bloque-configuracion" tag="section">
                <div class="cabecera-configuracion">
                    <div><h2>Pregunta del sistema</h2>
                        <p>Identifica el tipo de cliente y determina qué precio base corresponde.</p></div>
                    <B :aria-label="'Editar pregunta del sistema ' + preguntaSistema.question" compact
                       variant="secondary"
                       @click="edit('preguntas', preguntaSistema)">Editar</B>
                </div>
                <div class="configuration-row">
                    <div>
                        <div class="estado-configuracion"><h3>{{ preguntaSistema.question }}</h3><S value="enabled"/>
                        </div>
                        <div class="opciones-pregunta">
                            <span v-for="opcion in preguntaSistema.options.filter(o => o.active)" :key="opcion.id">
                                {{ opcion.label }}
                            </span>
                        </div>
                    </div>
                </div>
            </v-card>
            <v-card v-for="grupo in gruposPreguntas" :key="grupo.id" class="card bloque-configuracion" tag="section">
                <div class="cabecera-configuracion">
                    <div><h2>{{ grupo.titulo }}</h2>
                        <p>{{ grupo.descripcion }}</p></div>
                    <div class="acciones-configuracion">
                        <B v-if="grupo.id === 'propias'" compact variant="secondary"
                           @click="abrirReutilizacion('preguntas')">Reutilizar pregunta</B>
                        <B :variant="grupo.id === 'propias' ? 'primary' : 'secondary'" compact
                           @click="edit('preguntas', {}, grupo.id === 'generales')">{{
                                grupo.id === 'generales' ? 'Agregar pregunta general' : 'Agregar pregunta'
                            }}</B>
                    </div>
                </div>
                <p v-if="!grupo.registros.length" class="notice">{{
                        grupo.id === 'generales' ? 'Todavía no hay preguntas generales.' : 'Todavía no hay preguntas propias de este servicio.'
                    }}</p>
                <div v-if="grupo.registros.length" class="preguntas-por-categoria">
                    <section v-for="categoria in agruparPreguntasPorCategoria(grupo.registros)" :key="categoria.titulo"
                             class="preguntas-categoria">
                        <h3>
                            <span>{{ categoria.titulo }}</span>
                            <small>{{ cantidadConNombre(categoria.registros.length, 'pregunta', 'preguntas') }}</small>
                        </h3>
                        <VTable class="table-scroll workspace-table" density="default">
                            <table>
                                <thead><tr><th>Pregunta</th><th>Estado</th><th>Tipo de respuesta o concepto</th><th>Acciones</th></tr></thead>
                                <tbody>
                                <tr v-for="question in categoria.registros" :key="question.id">
                                    <td>
                                        <strong>{{ question.question }}</strong>
                                        <div v-if="question.options.some(o => o.active)" class="opciones-pregunta">
                                            <span v-for="option in question.options.filter(o => o.active)" :key="option.id"
                                                  class="opcion-pregunta-chip">
                                                <strong>{{ option.label }}</strong>
                                                <small>{{ conceptosDeOpcion(option.id).join(', ') || 'Sin adicional asociado' }}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td><S :value="question.active ? 'enabled' : 'disabled'"/></td>
                                    <td>{{ question.is_yes_no ? 'Sí/No' : labelFor(question.input_type) }} · {{ question.required ? 'Obligatoria' : 'Opcional' }}<span v-if="question.quantity_component_id"> · {{ componentName(question.quantity_component_id) }}</span></td>
                                    <td><div class="acciones-tabla acciones-preguntas">
                                        <AccionIcono :etiqueta="'Vista previa de ' + question.question" icono="eye" texto="Vista previa" @click="preguntaVistaPrevia = question"/>
                                        <AccionIcono :etiqueta="'Editar ' + question.question" icono="edit" texto="Editar" @click="edit('preguntas', question)"/>
                                        <VMenu location="bottom end">
                                            <template #activator="{props: menuProps}">
                                                <button v-bind="menuProps" :aria-label="'Más opciones para ' + question.question"
                                                        class="pregunta-mas-acciones" type="button"><AppIcon name="more"/></button>
                                            </template>
                                            <VList class="menu-acciones-pregunta" density="compact" role="menu">
                                                <VListItem role="menuitem" title="Reutilizar" @click="abrirReutilizacion('preguntas')"/>
                                                <VListItem role="menuitem" title="Desvincular" @click="operarConfiguracion('pregunta', question.id, 'desvincular', question.question)"/>
                                                <VListItem v-if="question.active" role="menuitem" title="Desactivar" @click="operarConfiguracion('pregunta', question.id, 'desactivar', question.question)"/>
                                                <VListItem v-else role="menuitem" title="Activar" @click="operarConfiguracion('pregunta', question.id, 'activar', question.question)"/>
                                                <VListItem class="menu-accion-eliminar" role="menuitem" title="Eliminar" @click="operarConfiguracion('pregunta', question.id, 'eliminar', question.question)"/>
                                            </VList>
                                        </VMenu>
                                    </div></td>
                                </tr>
                                </tbody>
                            </table>
                        </VTable>
                    </section>
                </div>
                <div v-if="grupo.id === 'propias' && preguntasParaRestaurar.length" class="preguntas-desvinculadas">
                    <h3>Desvinculadas de este servicio</h3>
                    <div v-for="pregunta in preguntasParaRestaurar" :key="pregunta.id" class="configuration-row">
                        <span>{{ pregunta.question }}</span><B compact variant="secondary"
                                                               @click="restaurarPregunta(pregunta)">Volver a
                        vincular</B>
                    </div>
                </div>
            </v-card>
        </template>

        <!-- La pestaña explica el recorrido económico y mantiene accesibles las reglas avanzadas existentes. -->
        <template v-else-if="section === 'estimacion'">
            <v-card class="card bloque-configuracion" tag="section">
                <h2>Composición de la estimación</h2>
                <div class="paso-calculo">
                    <strong>1. Precio base</strong>
                    <span v-if="automatica">Se elige en «Precios y adicionales» según Particular, PyME o Empresa.</span>
                    <span
                        v-else>Este servicio no muestra precio público; Gestión prepara un presupuesto a medida.</span>
                </div>
                <div class="paso-calculo">
                    <strong>2. Adicionales</strong>
                    <span>Las respuestas vinculadas suman conceptos. Las preguntas numéricas pueden aportar su cantidad.</span>
                </div>
                <p v-if="automatica && !coberturaCompleta" class="notice" role="status">Faltan precios base o importes
                    de prestaciones incluidas para calcular una referencia completa.</p>
                <p v-if="!conceptosActivos.length" class="notice">Este servicio usa solo su precio base y no necesita
                    adicionales.</p>
                <p v-if="conceptosSinVinculo.length" class="notice">{{ conceptosSinVinculo.length }} concepto(s)
                    activo(s) todavía no se vinculan a respuestas ni a cantidades.</p>
                <p v-if="conceptosSinPrecioVinculados.length" class="notice">Algunos conceptos vinculados no tienen
                    precio vigente. Si se seleccionan, el cálculo se deriva a revisión profesional.</p>
            </v-card>
            <v-card class="card bloque-configuracion" tag="section">
                <div class="cabecera-configuracion">
                    <div><h2>Reglas de cálculo</h2>
                        <p>Cada regla avanzada suma unidades cuando se elige una opción.</p></div>
                    <B :disabled="!opcionesActivas.length || !conceptosActivos.length" compact @click="edit('reglas')">Agregar
                        regla</B>
                </div>
                <p v-if="!opcionesActivas.length || !conceptosActivos.length" class="notice">Para crear una regla
                    necesitás una pregunta activa con opciones y un concepto activo.</p>
                <p v-else-if="!rules.length" class="notice">Todavía no hay reglas de cálculo.</p>
                <VTable v-if="rules.length" class="table-scroll workspace-table" density="default">
                    <table>
                        <thead><tr><th>Regla</th><th>Estado</th><th>Unidades</th><th>Acciones</th></tr></thead>
                        <tbody>
                        <tr v-for="regla in rules" :key="regla.id">
                            <td><strong>{{ questionFor(regla.estimator_option_id)?.question }} ·
                                {{ optionLabel(regla.estimator_option_id) }} → {{ componentName(regla.service_component_id) }}</strong></td>
                            <td><S :value="ruleIsCurrent(regla) && conceptosActivos.some(c => c.id == regla.service_component_id) ? 'enabled' : 'disabled'"/></td>
                            <td>{{ regla.quantity }}</td>
                            <td><div class="acciones-tabla">
                                <B :aria-label="'Editar regla ' + regla.id" compact variant="secondary"
                                   @click="edit('reglas', regla)">Editar</B>
                                <B v-if="regla.active" :aria-label="'Desactivar regla ' + regla.id" compact variant="secondary"
                                   @click="operarConfiguracion('simple', regla.id, 'desactivar', 'la regla')">Desactivar</B>
                                <B :aria-label="'Eliminar regla ' + regla.id" compact variant="danger"
                                   @click="operarConfiguracion('simple', regla.id, 'eliminar', 'la regla')">Eliminar</B>
                            </div></td>
                        </tr>
                        </tbody>
                    </table>
                </VTable>
            </v-card>
            <ReglasEconomicasCombinadas :administration="administration" :components="components" :questions="questions"
                                        :service="service"/>
        </template>

        <!-- La ficha consulta y cambia los importes de este servicio sin salir del editor. -->
        <v-card v-else-if="section === 'precios'" class="card bloque-configuracion" tag="section">
            <div class="cabecera-configuracion">
                <div><h2>Precios de referencia</h2>
                    <p v-if="automatica && tienePreciosVigentes">Importes orientativos en {{ moneda }}.</p>
                    <p v-else-if="automatica">Cargá el importe orientativo para cada tipo de cliente.</p>
                    <p v-else>Este servicio se cotiza a medida y no publica un precio base.</p>
                </div>
                <div class="acciones-configuracion">
                    <span v-if="pendientesDePrecio.length" aria-live="polite" role="status">
                        <S :etiqueta="cantidadConNombre(pendientesDePrecio.length, 'concepto sin precio vigente', 'conceptos sin precio vigente')"
                           value="pending"/>
                    </span>
                    <B v-if="automatica" compact @click="editarPrecios">
                        {{ tienePreciosVigentes ? 'Editar precios' : 'Configurar precios' }}
                    </B>
                </div>
            </div>
            <template v-if="automatica">
                <p v-if="!coberturaCompleta" class="notice" role="status">Hay importes por completar; cada precio faltante
                    queda señalado en su fila.</p>
                <section class="resumen-precios" aria-labelledby="precios-base-titulo">
                    <h3 id="precios-base-titulo">Precio base por tipo de cliente</h3>
                    <VTable class="table-scroll workspace-table tabla-precios-resumen" density="default">
                        <table>
                            <thead><tr><th scope="col">Tipo de cliente</th><th scope="col">Precio base</th></tr></thead>
                            <tbody>
                            <tr v-for="segment in preciosPorSegmento" :key="segment.id">
                                <td>{{ segment.label }}</td>
                                <td class="precio-tabla-valor">{{ importe(segment.price) }}</td>
                            </tr>
                            </tbody>
                        </table>
                    </VTable>
                </section>
                <section class="resumen-precios" aria-labelledby="precios-conceptos-titulo">
                    <div class="titulo-precios-conceptos">
                        <h3 id="precios-conceptos-titulo">Precios de conceptos</h3>
                    </div>
                    <p v-if="!conceptosConPrecio.length" class="sin-conceptos-precio">Este servicio todavía no tiene conceptos adicionales activos.</p>
                    <VTable v-else class="table-scroll workspace-table tabla-precios-resumen" density="default">
                        <table>
                            <thead><tr><th scope="col">Concepto</th><th scope="col">Precio</th></tr></thead>
                            <tbody>
                            <tr v-for="concepto in conceptosConPrecio" :key="concepto.id">
                                <td>{{ concepto.name }}<small v-if="concepto.component_kind === 'shared'">Compartido</small></td>
                                <td class="precio-tabla-valor" :class="{'importe-pendiente': concepto.precioPendiente}">
                                    <S v-if="concepto.precioPendiente" value="pending"/>
                                    <strong>{{ concepto.importeActual }}</strong>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </VTable>
                </section>
                <p v-if="cotizacion" class="precio-ccl">CCL de referencia · USD 1 = {{ money(cotizacion, 'ARS') }}</p>
            </template>
            <p v-else class="notice"><strong>A cotizar.</strong> El precio se define en un presupuesto profesional.</p>
        </v-card>

        <v-card v-if="section === 'precios'" class="card bloque-configuracion" tag="section">
            <div class="cabecera-configuracion cabecera-adicionales">
                <div><h2>Adicionales del servicio</h2>
                    <p>Configurá adicionales específicos y vinculá los compartidos. Las respuestas se asocian en
                        Preguntas.</p></div>
                <div class="acciones-configuracion">
                    <B compact @click="edit('componentes')">Agregar concepto</B>
                    <B :disabled="!administration.sharedComponentsReady" compact variant="secondary"
                       @click="abrirVincularCompartido">Vincular compartido</B>
                    <B compact variant="secondary" @click="abrirReutilizacion('componentes')">Reutilizar concepto</B>
                </div>
            </div>
            <p v-if="!components.length" class="notice">Todavía no hay adicionales para este servicio.</p>
            <p v-if="tieneAdicionalesCompartidos" class="notice">Los precios compartidos se administran una sola vez en
                Adicionales compartidos.</p>
            <section v-for="grupo in gruposConceptos" :key="grupo.id" class="grupo-conceptos">
                <h3>{{ grupo.titulo }}</h3>
                <VTable class="table-scroll workspace-table tabla-adicionales-elevada" density="default">
                    <table class="tabla-adicionales">
                        <thead><tr><th>Adicional</th><th>Estado</th><th>Precio y modalidad</th><th>Uso y dependencias</th><th>Acciones</th></tr></thead>
                        <tbody>
                        <tr v-for="concepto in grupo.registros" :key="concepto.id">
                            <td>
                                <strong>{{ concepto.name }}</strong>
                                <p v-if="descripcionAdicional(concepto)" class="tabla-adicional-descripcion">{{ descripcionAdicional(concepto) }}</p>
                                <p v-if="concepto.is_default" class="tabla-adicional-detalle">Incluido en el precio base · cantidad inicial {{ concepto.default_quantity }}</p>
                                <p v-if="concepto.component_kind === 'shared'" class="tabla-adicional-detalle">Configuración y precio centralizados · reutilizable entre servicios.</p>
                                <p v-if="concepto.component_kind === 'shared' && (reglasDependientes(concepto.id).length || quantityQuestionsFor(concepto.id).length || otrosVinculos(concepto.id))"
                                   class="aviso-dependencias">
                                    Para desvincular, retirale {{ cantidadConNombre(reglasDependientes(concepto.id).length, 'regla activa', 'reglas activas') }} y
                                    {{ cantidadConNombre(quantityQuestionsFor(concepto.id).length, 'pregunta de cantidad', 'preguntas de cantidad') }}.
                                    <span v-if="otrosVinculos(concepto.id)">También conserva {{ cantidadConNombre(otrosVinculos(concepto.id), 'otra dependencia', 'otras dependencias') }}.</span>
                                </p>
                            </td>
                            <td><S :value="concepto.active ? 'enabled' : 'disabled'"/></td>
                            <td>
                                <strong>{{ concepto.modalidad_precio === 'cotizacion' ? 'A cotizar' : concepto.tipo_importe === 'porcentaje' ? referenciaPorcentual(concepto) : importe(precioConcepto(concepto.id)) }}</strong>
                                <span class="tabla-adicional-detalle">{{ concepto.unit_code }} · {{ concepto.tipo_importe === 'porcentaje' && concepto.modalidad_precio !== 'cotizacion' ? 'Una vez por servicio' : (modosCobro.find(m => m.value === concepto.modo_cobro)?.label ?? modosCobro[0].label) }}</span>
                            </td>
                            <td class="columna-uso-adicional">
                                <span class="resumen-uso-adicional">{{ resumenUsoAdicional(concepto) }}</span>
                                <span v-for="pregunta in quantityQuestionsFor(concepto.id)" :key="pregunta.id" class="tabla-adicional-detalle">Cantidad definida por «{{ pregunta.question }}».</span>
                            </td>
                            <td><div class="acciones-tabla acciones-preguntas">
                                <AccionIcono :etiqueta="'Vista previa de ' + concepto.name" icono="eye" texto="Vista previa" @click="conceptoVistaPrevia = concepto"/>
                                <AccionIcono v-if="concepto.component_kind !== 'shared'" :etiqueta="'Editar ' + concepto.name" icono="edit" texto="Editar" @click="edit('componentes', concepto)"/>
                                <AccionIcono v-else :etiqueta="'Administrar ' + concepto.name + ' en el catálogo central'" href="/admin/adicionales-compartidos" icono="edit" texto="Administrar central"/>
                                <VMenu location="bottom end">
                                    <template #activator="{props: menuProps}">
                                        <button v-bind="menuProps" :aria-label="'Más opciones para ' + concepto.name"
                                                class="pregunta-mas-acciones" type="button"><AppIcon name="more"/></button>
                                    </template>
                                    <VList class="menu-acciones-pregunta" density="compact" role="menu">
                                        <VListItem role="menuitem" title="Reutilizar" @click="abrirReutilizacion('componentes')"/>
                                        <VListItem v-if="concepto.component_kind !== 'shared'" role="menuitem" :title="concepto.active ? 'Desactivar' : 'Activar'" @click="operarComponente(concepto, concepto.active ? 'desactivar' : 'activar')"/>
                                        <VListItem v-else :disabled="vinculosOcupados || reglasDependientes(concepto.id).length > 0 || quantityQuestionsFor(concepto.id).length > 0 || otrosVinculos(concepto.id) > 0" role="menuitem" title="Desvincular" @click="desvincularCompartido(concepto)"/>
                                        <VListItem v-if="concepto.component_kind !== 'shared'" :disabled="eliminacion.processing" class="menu-accion-eliminar" role="menuitem" title="Eliminar" @click="eliminarConcepto(concepto)"/>
                                    </VList>
                                </VMenu>
                            </div></td>
                        </tr>
                        </tbody>
                    </table>
                </VTable>
            </section>
        </v-card>

        <SidePanel :model-value="Boolean(preguntaVistaPrevia)" :centered="true" :max-width="520"
                   :title="preguntaVistaPrevia?.question ?? 'Vista previa de pregunta'"
                   @update:model-value="preguntaVistaPrevia = null">
            <div v-if="preguntaVistaPrevia" class="vista-previa-pregunta">
                <p class="vista-previa-intro">Así verá esta pregunta quien complete la estimación.</p>
                <div class="vista-previa-etiquetas">
                    <span>{{ preguntaVistaPrevia.required ? 'Obligatoria' : 'Opcional' }}</span>
                    <span>{{ preguntaVistaPrevia.is_yes_no ? 'Sí / No' : labelFor(preguntaVistaPrevia.input_type) }}</span>
                </div>
                <fieldset v-if="preguntaVistaPrevia.options?.some(option => option.active)" class="vista-previa-opciones">
                    <legend>Opciones de respuesta</legend>
                    <label v-for="option in preguntaVistaPrevia.options.filter(item => item.active)" :key="option.id">
                        <input :type="preguntaVistaPrevia.input_type === 'multiple_choice' ? 'checkbox' : 'radio'" disabled>
                        <span>{{ option.label }}</span>
                    </label>
                </fieldset>
                <div v-else class="vista-previa-campo">
                    <label>{{ preguntaVistaPrevia.question }}</label>
                    <div>{{ preguntaVistaPrevia.input_type === 'number' ? 'Ingresá un número' : 'Escribí tu respuesta' }}</div>
                </div>
            </div>
            <template #footer><B variant="secondary" @click="preguntaVistaPrevia = null">Cerrar</B></template>
        </SidePanel>
        <SidePanel :model-value="Boolean(conceptoVistaPrevia)" :centered="true" :max-width="520"
                   :title="conceptoVistaPrevia?.name ?? 'Vista previa de adicional'"
                   @update:model-value="conceptoVistaPrevia = null">
            <div v-if="conceptoVistaPrevia" class="vista-previa-pregunta">
                <p class="vista-previa-intro">Así se presenta este adicional dentro de la estimación del servicio.</p>
                <div class="vista-previa-etiquetas">
                    <span>{{ conceptoVistaPrevia.active ? 'Activo' : 'Inactivo' }}</span>
                    <span>{{ conceptoVistaPrevia.unit_code }}</span>
                    <span>{{ conceptoVistaPrevia.component_kind === 'shared' ? 'Compartido' : 'Específico' }}</span>
                </div>
                <p v-if="conceptoVistaPrevia.description" class="vista-previa-descripcion">{{ conceptoVistaPrevia.description }}</p>
                <dl class="vista-previa-concepto">
                    <div><dt>Precio</dt><dd>{{ conceptoVistaPrevia.modalidad_precio === 'cotizacion' ? 'A cotizar' : conceptoVistaPrevia.tipo_importe === 'porcentaje' ? referenciaPorcentual(conceptoVistaPrevia) : importe(precioConcepto(conceptoVistaPrevia.id)) }}</dd></div>
                    <div><dt>Modalidad</dt><dd>{{ conceptoVistaPrevia.tipo_importe === 'porcentaje' && conceptoVistaPrevia.modalidad_precio !== 'cotizacion' ? 'Una vez por servicio' : (modosCobro.find(m => m.value === conceptoVistaPrevia.modo_cobro)?.label ?? modosCobro[0].label) }}</dd></div>
                    <div v-if="conceptoVistaPrevia.is_default"><dt>Incluido por defecto</dt><dd>{{ conceptoVistaPrevia.default_quantity }} {{ conceptoVistaPrevia.unit_code }}</dd></div>
                    <div><dt>Vinculaciones</dt><dd>{{ cantidadConNombre(usoDelConcepto(conceptoVistaPrevia.id).preguntas, 'pregunta') }}, {{ cantidadConNombre(usoDelConcepto(conceptoVistaPrevia.id).opciones, 'opción', 'opciones') }} y {{ cantidadConNombre(usoDelConcepto(conceptoVistaPrevia.id).reglas, 'regla') }}</dd></div>
                </dl>
            </div>
            <template #footer><B variant="secondary" @click="conceptoVistaPrevia = null">Cerrar</B></template>
        </SidePanel>
        <SidePanel v-model="panelCompartidos" :centered="true" :persistent="formularioVinculo.processing"
                   title="Vincular adicional compartido">
            <form id="shared-component-link-form" class="form-configuracion" @submit.prevent="vincularCompartido">
                <div class="contexto-configuracion"><span>Servicio</span><strong>{{ service.name }}</strong></div>
                <p class="ayuda-configuracion">Este servicio tendrá sus propias vinculaciones a preguntas. El precio se
                    administra una sola vez en el catálogo central.</p>
                <F v-model="formularioVinculo.shared_component_id" :error="formularioVinculo.errors.shared_component_id" :options="disponiblesCompartidos.map(item => ({value: item.id, label: item.name}))"
                   label="Adicional compartido"
                   required type="select"/>
                <p v-if="!disponiblesCompartidos.length" class="notice">No hay adicionales compartidos activos
                    disponibles.</p>
            </form>
            <template #footer>
                <B :disabled="formularioVinculo.processing" variant="secondary" @click="panelCompartidos = false">Cancelar</B>
                <B :disabled="formularioVinculo.processing || !formularioVinculo.shared_component_id" form="shared-component-link-form"
                   type="submit">Vincular
                    adicional</B>
            </template>
        </SidePanel>

        <SidePanel v-if="section === 'precios'" v-model="panelPrecios" :persistent="formularioPrecios.processing"
                   title="Precios del servicio">
            <form :id="formularios.precios" class="form-configuracion" @submit.prevent="guardarPrecios">
                <div class="contexto-configuracion">
                    <span>Servicio</span>
                    <strong>{{ service.name }}</strong>
                </div>
                <p class="ayuda-configuracion">Los cambios se aplican a las próximas estimaciones de este servicio.</p>
                <ImportesServicio :cotizacion="cotizacion" :formulario="formularioPrecios" obligatorio/>
            </form>
            <template #footer>
                <B :disabled="formularioPrecios.processing" variant="secondary"
                   @click="panelPrecios = false">Cancelar</B>
                <B :disabled="formularioPrecios.processing || !formularioPrecios.precios.segmentos.length || !formularioPrecios.isDirty" :form="formularios.precios"
                   type="submit">
                    {{ formularioPrecios.processing ? 'Guardando…' : 'Guardar precios' }}
                </B>
            </template>
        </SidePanel>

        <SidePanel :model-value="Boolean(reutilizar)"
                   :title="reutilizar ? 'Reutilizar ' + titulos[reutilizar] : 'Reutilizar'"
                   @update:model-value="reutilizar = null">
            <form v-if="reutilizar" :id="formularios.plantilla" class="form-configuracion"
                  @submit.prevent="copiarPlantilla">
                <div class="contexto-configuracion">
                    <span>Servicio de destino</span>
                    <strong>{{ service.name }}</strong>
                </div>
                <template v-if="categoriasOrigen.length">
                    <F :menu-props="menuPlantillas" :model-value="categoriaOrigen" :options="categoriasOrigen"
                       label="Categoría de origen"
                       required type="select" @update:model-value="elegirCategoriaOrigen"/>
                    <F :disabled="!categoriaOrigen" :menu-props="menuPlantillas" :model-value="servicioOrigen" :options="serviciosOrigen"
                       label="Servicio de origen" required type="select"
                       @update:model-value="elegirServicioOrigen"/>
                    <F v-model="seleccionPlantilla" :disabled="!servicioOrigen"
                       :label="reutilizar === 'preguntas' ? 'Pregunta' : 'Concepto'" :menu-props="menuPlantillas" :options="opcionesPlantilla"
                       required type="select"/>
                    <p class="ayuda-configuracion">Vas a poder editar la copia antes de guardarla. Las reglas y los
                        precios se configuran por separado.</p>
                </template>
                <p v-else class="notice">No hay registros activos de otros servicios disponibles para copiar.</p>
            </form>
            <template #footer>
                <B variant="secondary" @click="reutilizar = null">Cancelar</B>
                <B :disabled="!plantillaElegida" :form="formularios.plantilla" type="submit">Usar como plantilla</B>
            </template>
        </SidePanel>

        <SidePanel v-model="dialog" :persistent="form.processing"
                   :title="(form.id ? 'Editar ' : 'Agregar ') + titulos[resource]">
            <form :id="formularios.configuracion" class="form-configuracion" @submit.prevent="save">
                <div class="contexto-configuracion">
                    <span>Servicio</span>
                    <strong>{{ service.name }}</strong>
                </div>
                <div v-if="Object.keys(form.errors).length" class="notice" role="alert"><p
                    v-for="(error,key) in form.errors" :key="key">{{ error }}</p></div>
                <template v-if="resource === 'preguntas'">
                    <F v-if="puedeGeneralizar" v-model="alcance" :options="[{value: 'servicio', label: 'Solo este servicio'}, {value: 'general', label: 'Todos los servicios'}]" label="Alcance de la pregunta" required
                       type="select"/>
                    <p v-if="segmentosEditables.length" class="notice">Pregunta del sistema. Define el precio base y
                        siempre queda visible.</p>
                    <p v-else-if="alcance === 'general'" class="notice">Pregunta general. Se aplica a todos los
                        servicios.</p>
                    <F v-model="form.question" :error="form.errors.question" label="Pregunta" maxlength="1000"
                       required/>
                    <F v-if="!segmentosEditables.length" v-model="form.category" :error="form.errors.category"
                       hint="Las preguntas con el mismo nombre aparecen agrupadas en el formulario público. Dejala vacía para no asignar una sección."
                       label="Sección del formulario" maxlength="100" placeholder="Ej.: Plataforma y catálogo"/>
                    <div class="field-row">
                        <F v-model="form.input_type" :disabled="Boolean(segmentosEditables.length) || Boolean(form.is_yes_no)" :options="form.is_yes_no || !form.id ? typesWithBinary : types"
                           label="Tipo de respuesta" required
                           type="select"/>
                        <F v-model="form.sort_order" label="Orden de aparición" max="1000" min="0" required
                           type="number"/>
                    </div>
                    <template v-if="segmentosEditables.length">
                        <F v-for="opcion in segmentosEditables" :key="opcion.id"
                           v-model="form.etiquetas_segmentos[opcion.id]"
                           :label="'Texto visible de ' + nombresSegmentos[opcion.clave_segmento]" maxlength="255"
                           required/>
                    </template>
                    <section v-if="!segmentosEditables.length && form.service_id !== null"
                             class="condicion-visibilidad">
                        <h3>Cuándo mostrar esta pregunta</h3>
                        <F v-model="modoVisibilidad" :options="[{value:'always',label:'Siempre visible'},{value:'conditional',label:'Depende de otra respuesta'}]" label="Visibilidad"
                           type="select"/>
                        <p v-if="modoVisibilidad === 'conditional' && !preguntasOrigen.length" class="notice">
                            No hay preguntas anteriores compatibles para usar como condición.
                        </p>
                        <div v-else-if="modoVisibilidad === 'conditional'" class="field-row">
                            <F :model-value="form.visibility_question_id" :options="preguntasOrigen" label="Pregunta anterior"
                               required type="select"
                               @update:model-value="cambiarPreguntaOrigen"/>
                            <F v-model="form.visibility_operator" :options="operadoresOrigen" label="Condición" required
                               type="select"/>
                            <F v-model="form.visibility_option_id" :options="opcionesOrigen" label="Respuesta que se evalúa"
                               required type="select"/>
                        </div>
                    </section>
                    <p v-if="form.service_id === null" class="ayuda-configuracion">Las preguntas generales se mantienen
                        siempre visibles; sus respuestas pueden controlar preguntas propias del servicio.</p>
                    <section
                        v-if="!segmentosEditables.length && ['single_choice','multiple_choice','yes_no'].includes(form.input_type)"
                        class="opciones-editor">
                        <div class="opciones-editor-heading">
                            <div><h3>Respuestas y adicionales</h3>
                                <p>Podés dejar una respuesta sin adicional o asociarle varios conceptos de este
                                    servicio.</p></div>
                        </div>
                        <p v-if="!conceptosActivos.length" class="notice conceptos-sin-disponibles" role="status">
                            No hay adicionales configurados. Podés vincularlos posteriormente desde Precios y
                            adicionales.
                        </p>
                        <article v-for="(opcion, indice) in form.options" :key="opcion.id ?? 'nueva-' + indice"
                                 class="opcion-editor-row">
                            <div class="opcion-editor-row-heading">
                                <h4>Respuesta {{ indice + 1 }}</h4>
                                <VTooltip v-if="form.input_type !== 'yes_no'" location="top" open-on-focus
                                          text="Quitar respuesta">
                                    <template #activator="{props: tooltipProps}">
                                        <B :aria-label="'Quitar respuesta ' + (indice + 1)" :disabled="form.options.length <= 1" class="respuesta-quitar" compact
                                           type="button"
                                           v-bind="tooltipProps"
                                           variant="ghost"
                                           @click="quitarOpcion(indice)">
                                            <AppIcon name="trash"/>
                                        </B>
                                    </template>
                                </VTooltip>
                            </div>
                            <F v-if="form.input_type !== 'yes_no'" v-model="opcion.label" :error="form.errors[`options.${indice}.label`]"
                               label="Texto de la respuesta" maxlength="255"
                               required/>
                            <p v-else class="respuesta-binaria">{{ opcion.label }}</p>
                            <div v-if="conceptosActivos.length" class="opcion-vinculo">
                                <label :for="idEditor + '-opcion-' + indice">Conceptos que suma (opcional)</label>
                                <VSelect :id="idEditor + '-opcion-' + indice"
                                         v-model="opcion.component_ids" :items="opcionesConceptosPara(opcion)"
                                         :menu-props="{maxHeight: 300}" chips class="selector-conceptos-opcion" closable-chips color="primary"
                                         density="compact" hide-details item-title="label" item-value="value"
                                         multiple
                                         placeholder="Seleccionar adicionales" variant="outlined">
                                    <template #item="{props: itemProps, item}">
                                        <VListItem :subtitle="item.raw.detalle" v-bind="itemProps"/>
                                    </template>
                                    <template #selection="{item, props: selectionProps}">
                                        <v-chip :aria-label="item.raw.tipo + ': ' + item.raw.label" :title="item.raw.tipo" color="primary"
                                                size="small"
                                                v-bind="selectionProps">
                                            {{ item.raw.label }}
                                        </v-chip>
                                    </template>
                                </VSelect>
                                <small>{{
                                        opcion.component_ids?.length ? cantidadConNombre(opcion.component_ids.length, 'adicional vinculado', 'adicionales vinculados') + '. Podés retirarlos desde sus chips.' : 'Sin adicionales seleccionados: esta respuesta no agrega conceptos económicos.'
                                    }}</small>
                                <small v-if="form.errors[`options.${indice}.component_ids.0`]" class="error"
                                       role="alert">
                                    {{ form.errors[`options.${indice}.component_ids.0`] }}</small>
                            </div>
                        </article>
                        <B v-if="form.input_type !== 'yes_no'" class="agregar-respuesta" compact type="button"
                           variant="secondary" @click="agregarOpcion">
                            Agregar respuesta
                        </B>
                    </section>
                    <F v-if="form.input_type === 'number' && form.service_id !== null"
                       v-model="form.quantity_component_id" :options="[{value:'',label:'Sin concepto adicional'}, ...componentOptions]"
                       hint="La cantidad ingresada se aplica al modo de cobro configurado en el concepto." label="Concepto cuya cantidad define (opcional)"
                       type="select"/>
                </template>
                <template v-else-if="resource === 'componentes'">
                    <F v-model="form.name" label="Nombre" maxlength="255" required/>
                    <F v-model="form.slug" hint="Letras, números y guiones; único dentro del servicio." label="Identificador" maxlength="150"
                       required/>
                    <F v-model="form.description" label="Descripción" maxlength="10000" required
                       type="textarea"/>
                    <F v-model="form.modalidad_precio" :disabled="!administration.priceModesReady" :error="form.errors.modalidad_precio"
                       :options="modalidadesPrecio" label="Modalidad de precio"
                       required type="select"/>
                    <p v-if="form.modalidad_precio === 'cotizacion'" class="notice">{{ ayudaCotizacion }}</p>
                    <TipoImporteAdicional v-if="form.modalidad_precio !== 'cotizacion'" v-model:porcentaje="form.porcentaje"
                                          v-model:tipo="form.tipo_importe"
                                          :disponible="administration.percentagesReady"
                                          :error="form.errors.porcentaje"/>
                    <F v-if="form.tipo_importe !== 'porcentaje' || form.modalidad_precio === 'cotizacion'"
                       v-model="form.modo_cobro" :disabled="form.tipo_importe === 'porcentaje' && form.modalidad_precio !== 'cotizacion'" :options="modosCobro" hint="Los porcentuales se aplican una vez. Los demás conservan su modo de cobro." label="Modo de cobro"
                       required
                       type="select"/>
                    <div class="field-row">
                        <F v-model="form.unit_code" label="Unidad" maxlength="32" required/>
                        <F v-if="form.tipo_importe !== 'porcentaje' || form.modalidad_precio === 'cotizacion'"
                           v-model="form.default_quantity" label="Cantidad inicial" max="10000" min="0.001"
                           required step="0.001" type="number"/>
                    </div>
                </template>
                <template v-else>
                    <F v-model="form.estimator_option_id" :options="form.id ? options : opcionesActivas" label="Respuesta que activa la regla"
                       required type="select"/>
                    <F v-model="form.service_component_id" :options="form.id ? componentOptions : componentOptions.filter(c => conceptosActivos.some(activo => activo.id == c.value))"
                       label="Concepto de precio de este servicio"
                       required
                       type="select"/>
                    <F v-model="form.quantity" label="Cantidad que incorpora" max="10000" min="0" required
                       step="0.001" type="number"/>
                </template>
                <fieldset class="controles-configuracion">
                    <legend>Configuración</legend>
                    <label v-if="resource === 'preguntas'" class="select-row">
                        <input v-model="form.required" :disabled="Boolean(segmentosEditables.length)" type="checkbox">Respuesta
                        obligatoria
                    </label>
                    <label v-if="resource === 'componentes'" class="select-row">
                        <input v-model="form.is_default" type="checkbox">Incluir por defecto en la estimación
                    </label>
                    <label class="select-row">
                        <input v-model="form.active"
                               :disabled="Boolean(segmentosEditables.length)" type="checkbox">{{
                            resource === 'preguntas' ? 'Pregunta activa' : 'Concepto activo'
                        }}
                    </label>
                    <p v-if="form.id" class="ayuda-configuracion">Desactivar conserva las respuestas y estimaciones
                        anteriores.</p>
                </fieldset>
            </form>
            <template #footer>
                <B :disabled="form.processing" variant="secondary" @click="dialog = false">Cancelar</B>
                <B :disabled="form.processing" :form="formularios.configuracion"
                   type="submit">{{ form.processing ? 'Guardando…' : 'Guardar' }}</B>
            </template>
        </SidePanel>
    </div>
</template>

<style scoped>
.pregunta-mas-acciones {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    padding: 0;
    border: 1px solid #153b6433;
    border-radius: 8px;
    background: #fff;
    color: #153b64;
    cursor: pointer;
}

.acciones-preguntas {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}

.pregunta-mas-acciones:hover, .pregunta-mas-acciones[aria-expanded='true'] {
    border-color: #1f6f7f;
    background: #f1f7f8;
}

.pregunta-mas-acciones:focus-visible {
    outline: 2px solid #1f6f7f;
    outline-offset: 2px;
}

:global(.menu-acciones-pregunta) {
    min-width: 180px;
    padding: 6px;
    border: 1px solid #153b641c;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 8px 24px #153b6426;
}

:global(.menu-acciones-pregunta .v-list-item) {
    min-height: 40px;
    border-radius: 6px;
    color: #153b64;
}

:global(.menu-acciones-pregunta .v-list-item:hover), :global(.menu-acciones-pregunta .v-list-item:focus-visible) {
    background: #f1f7f8;
}

:global(.menu-acciones-pregunta .menu-accion-eliminar) {
    color: #a13b42;
}

.vista-previa-pregunta {
    display: grid;
    gap: 20px;
    padding: 22px 24px 26px;
}

.vista-previa-intro {
    margin: 0;
    color: #446075;
}

.vista-previa-descripcion {
    margin: 0;
    color: #153b64;
    line-height: 1.6;
}

.vista-previa-concepto {
    display: grid;
    gap: 10px;
    margin: 0;
}

.vista-previa-concepto > div {
    display: grid;
    grid-template-columns: minmax(100px, .7fr) minmax(0, 1.3fr);
    gap: 12px;
    padding: 11px 12px;
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 2px 8px #153b6418;
}

.vista-previa-concepto dt {
    color: #446075;
}

.vista-previa-concepto dd {
    margin: 0;
    color: #153b64;
    font-weight: 700;
    text-align: right;
    overflow-wrap: anywhere;
}

.vista-previa-etiquetas {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.vista-previa-etiquetas span {
    padding: 5px 10px;
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 2px 7px #153b6418;
    color: #1f6f7f;
    font-size: .875rem;
    font-weight: 700;
}

.vista-previa-opciones {
    display: grid;
    gap: 8px;
    min-width: 0;
    margin: 0;
    padding: 0;
    border: 0;
}

.vista-previa-opciones legend {
    margin-bottom: 8px;
    color: #153b64;
    font-weight: 700;
}

.vista-previa-opciones label {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 48px;
    padding: 10px 14px;
    border-radius: 9px;
    background: #fff;
    box-shadow: 0 2px 8px #153b6418;
    color: #153b64;
}

.vista-previa-opciones input {
    width: 18px;
    height: 18px;
    margin: 0;
    accent-color: #1f6f7f;
}

.vista-previa-campo {
    display: grid;
    gap: 7px;
    color: #153b64;
    font-weight: 700;
}

.vista-previa-campo div {
    min-height: 44px;
    padding: 11px 12px;
    border-radius: 8px;
    background: #fff;
    color: #718397;
    font-weight: 400;
    box-shadow: 0 2px 8px #153b6418;
}

/* Las tarjetas separan cada grupo y mantienen los márgenes de la ficha. */
.service-configuration {
    display: grid;
    gap: 16px;
}

.card.bloque-configuracion {
    min-width: 0;
    padding: clamp(18px, 3vw, 28px);
}

.bloque-configuracion h2 {
    font-size: 1.25rem;
    margin: 0;
}

.bloque-configuracion p {
    margin: 4px 0 0;
    color: #446075;
}

.cabecera-configuracion, .acciones-configuracion, .estado-configuracion,
.configuration-row, .resumen-importe {
    display: flex;
    align-items: center;
    gap: 12px;
}

.cabecera-configuracion, .configuration-row, .resumen-importe {
    justify-content: space-between;
}

.acciones-configuracion, .estado-configuracion {
    flex-wrap: wrap;
}

.bloque-configuracion .notice, .tabla-precios-resumen, .resumen-importe, .grupo-conceptos, .resumen-precios {
    margin-top: 16px;
}

.configuration-row {
    padding: 16px 0;
    overflow-wrap: anywhere;
}

.configuration-row > div {
    min-width: 0;
}

.configuration-row h3, .configuration-row h4 {
    font-size: 1rem;
    margin: 0;
}

.opciones-pregunta {
    display: grid;
    gap: 7px;
    margin-top: 10px;
}

.opciones-pregunta > div, .opciones-pregunta > span {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 6px 12px;
    color: #446075;
    font-size: .875rem;
}

.opciones-pregunta strong {
    color: #153b64;
}

.acciones-fila {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
    min-width: 0;
}

.preguntas-desvinculadas {
    margin-top: 20px;
    padding-top: 12px;
}

.preguntas-desvinculadas h3 {
    margin: 0 0 8px;
}

.paso-calculo {
    display: grid;
    gap: 3px;
    margin-top: 14px;
    padding: 12px 14px;
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 3px 10px #153b6418;
}

.paso-calculo span, .concepto-uso {
    color: #446075;
    font-size: .875rem;
}

.opciones-editor {
    display: grid;
    gap: 10px;
    min-width: 0;
}

.opciones-editor-heading {
    display: grid;
    gap: 4px;
}

.opciones-editor-heading h3 {
    color: #153b64;
    font-size: 1rem;
}

.opciones-editor-heading p, .opcion-vinculo small {
    color: #446075;
    font-size: .8125rem;
}

.opcion-editor-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-items: stretch;
    gap: 8px;
    min-width: 0;
    padding: 12px 14px;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 3px 10px #153b6418;
}

.opcion-editor-row-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-width: 0;
}

.opcion-editor-row-heading h4 {
    margin: 0;
    color: #153b64;
    font-size: .95rem;
}

.opcion-editor-row-heading :deep(.respuesta-quitar.v-btn) {
    width: 36px;
    min-width: 36px;
    height: 36px;
    padding: 0;
    box-shadow: none;
}

.opcion-editor-row-heading :deep(.respuesta-quitar .icon) {
    width: 18px;
    height: 18px;
}

.condicion-visibilidad {
    display: grid;
    gap: 10px;
    margin: 12px 0 18px;
    padding: 16px;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 3px 10px #153b6418;
}

.condicion-visibilidad h3 {
    margin: 0;
    color: #153b64;
    font-size: 1rem;
}

.condicion-visibilidad .field-row {
    display: grid;
    grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));
    gap: 12px;
}

.respuesta-binaria {
    margin: 0;
    padding: 10px 12px;
    border-radius: 8px;
    background: #fff;
    color: #153b64;
    font-weight: 700;
    box-shadow: 0 2px 8px #153b6418;
}

.opcion-vinculo {
    display: grid;
    gap: 7px;
    min-width: 0;
}

.opcion-vinculo > label {
    color: #153b64;
    font-size: .875rem;
}

.opcion-vinculo :deep(.v-field) {
    min-width: 0;
    max-width: 100%;
    background: #fff;
    border-radius: 8px;
}

.opcion-vinculo :deep(.v-chip) {
    max-width: 100%;
}

.opcion-vinculo :deep(.v-field__input) {
    min-width: 0;
    flex-wrap: wrap;
}

.opcion-vinculo :deep(.selector-conceptos-opcion .v-field__input input) {
    width: auto;
    min-width: 0;
    max-width: 100%;
    min-height: 0;
    height: auto;
    flex: 1 1 24px;
    padding: 0 2px;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: inherit;
    box-shadow: none;
    outline: none;
    font: inherit;
}

.opcion-vinculo :deep(.selector-conceptos-opcion .v-field__input input:focus) {
    border: 0;
    outline: none;
    box-shadow: none;
}

.opcion-vinculo :deep(.selector-conceptos-opcion .v-field__input input::placeholder) {
    color: #446075;
    opacity: 1;
}

.opcion-vinculo :deep(.v-list-item-subtitle) {
    color: #446075;
    opacity: 1;
}

.opcion-vinculo .error {
    color: #a63a45;
}

.conceptos-sin-disponibles {
    margin: 0;
}

.agregar-respuesta {
    justify-self: start;
}

.configuration-row p {
    font-size: .875rem;
}

.grupo-conceptos > h3 {
    font-size: .9375rem;
    margin: 0 0 8px;
}

/* Los grupos administrativos mantienen la misma tabla y acciones, separados por la sección pública asignada. */
.preguntas-por-categoria {
    display: grid;
    gap: 18px;
    margin-top: 16px;
}

.preguntas-categoria > h3 {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 0 0 8px;
    color: #153b64;
    font-size: .9375rem;
}

.preguntas-categoria > h3 small {
    flex: 0 0 auto;
    padding: 3px 8px;
    border-radius: 999px;
    background: #fff;
    color: #446075;
    font-size: .75rem;
    font-weight: 600;
    box-shadow: 0 2px 7px #153b6418;
}

.preguntas-categoria :deep(.workspace-table td:first-child) {
    font-weight: 400;
    vertical-align: top;
}

.preguntas-categoria :deep(.workspace-table td:first-child > strong) {
    color: #153b64;
    font-weight: 700;
}

.preguntas-categoria .opciones-pregunta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 9px;
}

.preguntas-categoria .opcion-pregunta-chip {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 3px 7px;
    padding: 4px 8px;
    border-radius: 7px;
    background: #fff;
    font-weight: 400;
    box-shadow: 0 2px 7px #153b6418;
}

.preguntas-categoria .opcion-pregunta-chip > strong {
    font-size: .8125rem;
    font-weight: 700;
}

.preguntas-categoria .opcion-pregunta-chip > small {
    color: #446075;
    font-size: .75rem;
    font-weight: 400;
}

/* Estas columnas separan identidad, precio, uso y acciones; en móvil el contenedor admite desplazamiento. */
.tabla-adicionales {
    width: 100%;
    min-width: 900px;
    table-layout: fixed;
}

.tabla-adicionales th:nth-child(1), .tabla-adicionales td:nth-child(1) { width: 23%; }
.tabla-adicionales th:nth-child(2), .tabla-adicionales td:nth-child(2) { width: 9%; }
.tabla-adicionales th:nth-child(3), .tabla-adicionales td:nth-child(3) { width: 20%; }
.tabla-adicionales th:nth-child(4), .tabla-adicionales td:nth-child(4) { width: 33%; }
.tabla-adicionales th:nth-child(5), .tabla-adicionales td:nth-child(5) { width: 15%; }

.tabla-adicionales-elevada {
    overflow: auto;
    border: 0;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 4px 12px #153b6420;
}

.tabla-adicionales-elevada :deep(.tabla-adicionales) {
    border-collapse: collapse;
    border-spacing: 0;
}

.tabla-adicionales-elevada :deep(.tabla-adicionales th),
.tabla-adicionales-elevada :deep(.tabla-adicionales td) {
    border: 0;
}

.tabla-adicionales-elevada :deep(.tabla-adicionales tbody tr + tr td) {
    border-top: 0;
}

.tabla-adicionales-elevada :deep(.tabla-adicionales tbody tr) {
    background: #fff;
    box-shadow: none;
}

.tabla-adicional-descripcion, .tabla-adicional-detalle {
    display: block;
    margin: 5px 0 0;
    color: #446075;
    font-size: .875rem;
    font-weight: 400;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

.resumen-uso-adicional {
    display: block;
    color: #153b64;
    line-height: 1.45;
}

.columna-uso-adicional .tabla-adicional-detalle {
    margin-top: 7px;
}

.concept-row, .resumen-importe {
    padding: 14px 16px;
    margin-bottom: 8px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 3px 10px #153b6418;
}

.cabecera-adicionales {
    display: grid;
    gap: 12px;
}

.cabecera-adicionales .acciones-configuracion {
    justify-content: flex-start;
    gap: 8px;
}

.concepto-compartido {
    color: #1f6f7f !important;
    font-size: .84rem;
    font-weight: 700;
}

.aviso-dependencias {
    color: #87530d !important;
    font-size: .84rem;
}

.acciones-concepto {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: flex-end;
}

/* Separa los precios base de los conceptos asociados y deja los faltantes a la vista. */
.resumen-precios > h3, .titulo-precios-conceptos h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 12px;
    color: #153b64;
    font-size: 1rem;
    font-weight: 700;
}

.resumen-precios > h3::before, .titulo-precios-conceptos h3::before {
    width: 3px;
    height: 18px;
    border-radius: 3px;
    background: #22b8a7;
    content: '';
}

.tabla-precios-resumen {
    overflow: visible;
    border: 0;
    border-radius: 10px;
    background: transparent;
    box-shadow: none;
}

.tabla-precios-resumen :deep(table) {
    min-width: 320px;
    border-collapse: collapse;
    border-spacing: 0;
}

.tabla-precios-resumen :deep(thead th),
.tabla-precios-resumen :deep(tbody td) {
    border: 0;
}

.tabla-precios-resumen :deep(tbody td) {
    padding: 12px 16px;
    background: #fff;
    box-shadow: none;
}

.tabla-precios-resumen :deep(tbody td small) {
    display: block;
    margin-top: 2px;
    color: #446075;
    font-size: .75rem;
    font-weight: 400;
}

.sin-conceptos-precio {
    margin: 0;
    color: #446075;
    font-size: .875rem;
}

.precio-tabla-valor {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    white-space: nowrap;
    text-align: right;
}

.precio-tabla-valor strong {
    color: #153b64;
    font-weight: 700;
}

.precio-tabla-valor.importe-pendiente strong {
    color: #9a5b00;
}

.estado-precio-pendiente {
    padding: 3px 8px;
    border-radius: 999px;
    background: #fff4d8;
    color: #805000;
    font-size: .75rem;
    font-weight: 700;
}

/* Los formularios tienen el mismo margen del encabezado y una separación única entre campos. */
.form-configuracion {
    display: grid;
    gap: 16px;
    padding: 20px clamp(16px, 4vw, 24px) 24px;
    min-width: 0;
}

.form-configuracion :deep(.field) {
    min-width: 0;
    margin: 0;
}

.form-configuracion p, .form-configuracion h3 {
    margin: 0;
}

.contexto-configuracion,
.controles-configuracion {
    margin: 0;
    min-width: 0;
    padding: 12px 14px;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 3px 10px #153b6418;
}

.contexto-configuracion {
    display: grid;
    gap: 3px;
    overflow-wrap: anywhere;
}

.contexto-configuracion > span,
.contexto-configuracion p,
.ayuda-configuracion {
    color: #446075;
    font-size: .875rem;
}

.controles-configuracion legend {
    padding-inline: 5px;
    color: #153b64;
    font-weight: 700;
    font-size: .875rem;
}

.controles-configuracion .select-row {
    margin: 0;
    min-height: 36px;
    cursor: pointer;
}

/* Las opciones largas se leen completas dentro del ancho del panel. */
:global(.menu-plantillas-servicio .v-list-item-title) {
    white-space: normal;
    overflow-wrap: anywhere;
}

.component-price {
    display: grid;
    gap: 12px;
    padding-top: 16px;
}

@media (max-width: 760px) {
    .cabecera-configuracion, .configuration-row {
        flex-direction: column;
        align-items: flex-start;
    }

    .opcion-editor-row {
        grid-template-columns: minmax(0, 1fr);
        align-items: stretch;
    }
}

@media (max-width: 560px) {
    .cabecera-adicionales .acciones-configuracion {
        display: grid;
        width: 100%;
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 440px) {
    .tabla-precios-resumen :deep(table) {
        min-width: 0;
    }
}
</style>
