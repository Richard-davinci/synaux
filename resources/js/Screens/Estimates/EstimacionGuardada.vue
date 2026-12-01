<script setup>
import {computed} from 'vue';
import DeleteEstimateButton from '../../Components/Estimates/DeleteEstimateButton.vue';
import FuenteCotizacionCcl from '../../Components/Catalog/FuenteCotizacionCcl.vue';
import AvisoDocumento from '../../Components/Documentos/AvisoDocumento.vue';
import DetalleDocumental from '../../Components/Documentos/DetalleDocumental.vue';
import RespuestasDocumento from '../../Components/Documentos/RespuestasDocumento.vue';
import DocumentoPresupuesto from '../../Components/Presupuestos/DocumentoPresupuesto.vue';
import B from '../../Components/UI/AppButton.vue';
import T from '../../Components/UI/PageTitle.vue';
import {equivalenciaCcl} from '../../support/equivalenciaCcl';
import {importeEstimado, renglonesEstimacionGuardada} from '../../support/presentacionEstimacion';

const props = defineProps({data: {type: Object, required: true}});

// La hoja usa las instantáneas de la estimación y muestra el subtotal conocido si falta cotizar una parte.
const registro = computed(() => props.data.selected);
const servicio = computed(() => props.data.services?.find(item => item.database_id === registro.value.service_id));
const manual = computed(() => registro.value.status === 'manual');
const documento = computed(() => ({
    title: registro.value.summary || servicio.value?.name || 'Tu estimación guardada',
    items: renglonesEstimacionGuardada({
        baseMin: registro.value.base_min_snapshot,
        baseMax: registro.value.base_max_snapshot,
        items: registro.value.items,
        moneda: registro.value.currency_snapshot,
    }, 'Base del servicio'),
}));
const estimacion = computed(() => {
    const guardada = registro.value;
    const moneda = guardada.currency_snapshot;
    const total = !manual.value && guardada.price_min != null && guardada.price_max != null
        ? importeEstimado({min: guardada.price_min, max: guardada.price_max}, moneda) : null;
    const parcial = !total && guardada.pricing_partial;
    const subtotal = parcial ? importeEstimado(parcial, parcial.currency) : total;
    const equivalente = total && moneda === 'USD' ? equivalenciaCcl({
        min: guardada.price_min, max: guardada.price_max, moneda, ccl: guardada.ccl_rate_snapshot,
    }) : null;
    return {
        identificacion: 'EST-' + guardada.id,
        fecha: guardada.created_at,
        moneda: parcial ? parcial.currency : moneda,
        subtotal,
        totalOrientativo: total,
        importe: subtotal || 'A cotizar',
        etiqueta: subtotal ? 'Subtotal conocido' : 'Importe orientativo',
        iva: 'A definir en el presupuesto formal',
        equivalente: equivalente?.texto,
        monedaEquivalente: equivalente?.moneda,
        ccl: equivalente ? guardada.ccl_rate_snapshot : null,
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
                            ? 'synaux revisará el alcance para definir el importe y los plazos. Podés continuar con la solicitud.'
                            : 'El precio y las condiciones finales se confirman en el presupuesto formal.'"/>
        <DetalleDocumental>
            <DocumentoPresupuesto :budget="documento" :client="{name: $page.props.auth?.name}" :estimacion="estimacion">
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
