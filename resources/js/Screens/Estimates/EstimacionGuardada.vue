<script setup>
import {computed, ref} from 'vue';
import DeleteEstimateButton from '../../Components/Estimates/DeleteEstimateButton.vue';
import SelectorMonedaEstimacion from '../../Components/Estimates/SelectorMonedaEstimacion.vue';
import FuenteCotizacionCcl from '../../Components/Catalog/FuenteCotizacionCcl.vue';
import AvisoDocumento from '../../Components/Documentos/AvisoDocumento.vue';
import DetalleDocumental from '../../Components/Documentos/DetalleDocumental.vue';
import RespuestasDocumento from '../../Components/Documentos/RespuestasDocumento.vue';
import DocumentoPresupuesto from '../../Components/Presupuestos/DocumentoPresupuesto.vue';
import B from '../../Components/UI/AppButton.vue';
import T from '../../Components/UI/PageTitle.vue';
import {convertirRangoEstimado} from '../../support/monedaEstimacion';
import {importeEstimado, renglonesEstimacionGuardada} from '../../support/presentacionEstimacion';

const props = defineProps({data: {type: Object, required: true}});

// La hoja usa las instantáneas de la estimación y muestra el subtotal conocido si falta cotizar una parte.
const registro = computed(() => props.data.selected);
const servicio = computed(() => props.data.services?.find(item => item.database_id === registro.value.service_id));
const manual = computed(() => registro.value.status === 'manual');
const parcialGuardado = computed(() => registro.value.pricing_partial ?? null);
const monedaOrigen = computed(() => parcialGuardado.value?.currency ?? registro.value.currency_snapshot ?? 'ARS');
const monedaElegida = ref('');
const monedaVista = computed(() => {
    const origen = monedaOrigen.value;
    const destino = monedaElegida.value || origen;
    return origen === destino || Number(registro.value.ccl_rate_snapshot) > 0 ? destino : origen;
});
const documento = computed(() => ({
    title: registro.value.summary || servicio.value?.name || 'Tu estimación guardada',
    currency_code: monedaVista.value,
    items: (() => {
        const base = convertirRangoEstimado(registro.value.base_min_snapshot, registro.value.base_max_snapshot,
            registro.value.currency_snapshot, monedaVista.value, registro.value.ccl_rate_snapshot);
        const items = (registro.value.items ?? []).map(item => {
            const rango = convertirRangoEstimado(item.min, item.max, registro.value.currency_snapshot,
                monedaVista.value, registro.value.ccl_rate_snapshot);
            return {...item, min: rango?.min ?? item.min, max: rango?.max ?? item.max};
        });
        return renglonesEstimacionGuardada({
            baseMin: base?.min ?? registro.value.base_min_snapshot,
            baseMax: base?.max ?? registro.value.base_max_snapshot,
            items, moneda: monedaVista.value,
        }, 'Base del servicio');
    })(),
}));
const estimacion = computed(() => {
    const guardada = registro.value;
    const moneda = guardada.currency_snapshot;
    const total = !manual.value && guardada.price_min != null && guardada.price_max != null
        ? importeEstimado({min: guardada.price_min, max: guardada.price_max}, moneda) : null;
    const parcial = !total && guardada.pricing_partial;
    const totalConvertido = total ? convertirRangoEstimado(guardada.price_min, guardada.price_max, moneda,
        monedaVista.value, guardada.ccl_rate_snapshot) : null;
    const parcialConvertido = parcial ? convertirRangoEstimado(parcial.min, parcial.max, parcial.currency,
        monedaVista.value, guardada.ccl_rate_snapshot) : null;
    const importeTotal = totalConvertido ? importeEstimado(totalConvertido, monedaVista.value) : total;
    const importeParcial = parcialConvertido ? importeEstimado(parcialConvertido, monedaVista.value)
        : parcial ? importeEstimado(parcial, parcial.currency) : null;
    const monedaImporte = totalConvertido || parcialConvertido ? monedaVista.value : (parcial?.currency ?? moneda);
    return {
        identificacion: 'EST-' + guardada.id,
        fecha: guardada.created_at,
        moneda: monedaImporte,
        subtotal: total ? importeTotal : importeParcial,
        totalOrientativo: importeTotal,
        importe: (total ? importeTotal : importeParcial) || 'A cotizar',
        etiqueta: (total ? importeTotal : importeParcial) ? 'Subtotal conocido' : 'Importe orientativo',
        iva: 'No incluido; se define en el presupuesto formal',
        ccl: guardada.ccl_rate_snapshot,
        pendientes: parcial ? 'Algunos conceptos requieren cotización. Este importe corresponde al subtotal conocido.' : '',
    };
});

// Si el servicio ya no está disponible, se abre el recorrido general de estimación.
const newEstimateHref = computed(() => servicio.value
    ? '/estimador?servicio=' + encodeURIComponent(servicio.value.id)
    : '/estimador');
</script>

<template>
    <section class="page shell workspace-view pagina-documental">
        <B v-if="data.area !== 'cliente'" class="workspace-back" compact href="/cliente/estimaciones"
           variant="ghost">← Volver a estimaciones</B>
        <T :title="documento.title"/>
        <AvisoDocumento :titulo="manual ? 'Revisión de alcance' : 'Estimación orientativa'"
                        :texto="manual
                            ? 'synaux revisará el alcance para definir el importe y los plazos. El subtotal no incluye IVA; se define en el presupuesto formal.'
                            : 'La estimación no incluye IVA. El precio y las condiciones finales se confirman en el presupuesto formal.'"/>
        <DetalleDocumental>
            <DocumentoPresupuesto :budget="documento" :client="{name: $page.props.auth?.name}" :estimacion="estimacion">
                <template #estado-estimacion>
                    <SelectorMonedaEstimacion v-model="monedaElegida" :ccl="registro.ccl_rate_snapshot"
                                              :moneda-origen="monedaOrigen"/>
                </template>
                <template #respuestas>
                    <RespuestasDocumento :respuestas="registro.answers"/>
                </template>
                <template v-if="estimacion.ccl != null && registro.ccl_source_snapshot === 'dolarapi'" #referencia-estimacion>
                    <p><FuenteCotizacionCcl :fuente="registro.ccl_source_snapshot"/></p>
                </template>
            </DocumentoPresupuesto>
            <template #lateral>
                <v-card class="card">
                    <h2>Próximo paso</h2>
                    <p>Completá los datos del pedido para solicitar un presupuesto.</p>
                    <div class="button-stack">
                        <template v-if="$page.props.auth || data.preview">
                            <B :href="'/solicitudes/nueva?estimacion=' + registro.id" arrow>Continuar con la solicitud</B>
                            <DeleteEstimateButton :estimate="registro"/>
                        </template>
                        <B v-else arrow href="/ingresar">Ingresar para solicitar presupuesto</B>
                        <B :href="newEstimateHref" variant="secondary">Nueva estimación</B>
                    </div>
                </v-card>
            </template>
        </DetalleDocumental>
    </section>
</template>
