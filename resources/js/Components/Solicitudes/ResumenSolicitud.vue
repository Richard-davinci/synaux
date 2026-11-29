<script setup>
import {computed} from 'vue';
import DocumentoPresupuesto from '../Presupuestos/DocumentoPresupuesto.vue';
import {referenceLine} from '../../support/calculoPreciosSolicitud';
import {date, money} from '../../support/formatters';

// La vista previa lee los importes del mismo cálculo que usa el formulario.
const props = defineProps({
    form: {type: Object, required: true},
    pricing: {type: Object, required: true},
    selectedService: Object,
    estimacionGuardada: Object,
    extraName: {type: Function, required: true},
});

function importe(precio, moneda) {
    if (precio.min == null || precio.max == null) return 'A cotizar';
    return precio.min === precio.max
        ? money(precio.min, moneda)
        : money(precio.min, moneda) + ' – ' + money(precio.max, moneda);
}

const documento = computed(() => {
    const {form, pricing, selectedService, extraName} = props;
    const moneda = pricing.summaryCurrency;
    const renglones = [];
    // El documento presenta el desglose recibido; no vuelve a calcular precios, cantidades ni porcentajes.
    const vista = pricing.livePreview;
    if (vista) {
        renglones.push({description: [selectedService?.name, 'Precio base', vista.principal?.segmento].filter(Boolean).join('\n'),
            importe: importe({min:vista.base?.minimo, max:vista.base?.maximo}, vista.moneda)});
        for (const item of vista.adicionales ?? []) {
            const detalle = item.tipo_importe === 'porcentaje'
                ? (item.porcentaje == null ? 'Porcentaje pendiente' : item.porcentaje + ' % sobre el precio base · una vez por servicio')
                : item.quantity + ' ' + (item.unit ?? 'unidad');
            renglones.push({description:[item.name, detalle].join('\n'), importe:item.modalidad_precio === 'cotizacion' ? 'A cotizar'
                : importe({min:item.subtotal_minimo, max:item.subtotal_maximo}, vista.moneda)});
        }
        for (const item of vista.servicios_adicionales ?? []) {
            const notas = form.additional_services.find(s=>s.service_id == item.service_id)?.notes?.trim();
            const conceptos = (item.conceptos ?? []).map(c=>[c.name, c.quantity + ' ' + (c.unit ?? 'unidad'),
                c.modalidad_precio === 'cotizacion' ? 'A cotizar' : 'Precio unitario: ' + importe({min:c.min, max:c.max}, item.moneda)].join(' · '));
            renglones.push({description:[item.name + (item.quantity > 1 ? ' × ' + item.quantity : ''), notas, ...conceptos].filter(Boolean).join('\n'),
                importe:(item.estado !== 'listo' && item.subtotal_minimo != null ? 'Subtotal conocido: ' : '')
                    + importe({min:item.subtotal_minimo, max:item.subtotal_maximo}, item.moneda)});
        }
        return {title:form.title.trim(), items:renglones};
    }
    if (selectedService) {
        const linea = referenceLine(pricing.reference, 1, null, moneda);
        const referencia = props.estimacionGuardada
            ? 'Estimación guardada · ' + date(props.estimacionGuardada.created_at)
            : linea.segment;
        renglones.push({
            description: [selectedService.name, referencia].filter(Boolean).join('\n'),
            importe: linea.priced ? importe(linea, moneda)
                : linea.hasKnownAmount ? 'Subtotal conocido: ' + importe(linea, moneda) + ' · saldo a cotizar' : 'A cotizar',
        });
    }

    form.additional_services.forEach((servicio, indice) => {
        // Solo los servicios elegidos tienen un renglón en el documento.
        if (!servicio.service_id) return;
        const linea = pricing.additionalPrices[indice];
        const cantidad = Number(servicio.quantity);
        const valida = Number.isInteger(cantidad) && cantidad >= 1 && cantidad <= 1000;
        const nombre = extraName(servicio.service_id);
        // El multiplicador se conserva en el documento si el borrador ya tenía más de una unidad.
        const concepto = valida && cantidad > 1 ? nombre + ' × ' + cantidad : nombre;
        const referencia = linea?.preliminar ? ['Referencia preliminar', linea.segment].filter(Boolean).join(' · ') : '';
        renglones.push({
            description: [concepto, referencia, servicio.notes?.trim()].filter(Boolean).join('\n'),
            importe: linea?.priced ? importe(linea, moneda)
                : linea?.hasKnownAmount ? 'Subtotal conocido: ' + importe(linea, moneda) + ' · saldo a cotizar'
                    : valida ? 'A cotizar' : 'Completá la cantidad',
        });
    });

    return {title: form.title.trim(), items: renglones};
});

const estimacion = computed(() => {
    const {pricing, form} = props;
    const total = pricing.summaryPrice;
    const preliminar = pricing.preliminaryReference || pricing.pendingExtraCalculation;
    const pendientes = total.pending && documento.value.items.length ? total.pending : 0;

    return {
        alcance: form.description.trim(),
        etiqueta: pricing.livePreview ? (pricing.livePreview.completa ? 'Total estimado' : 'Subtotal conocido') : pendientes && total.hasPrice
            ? (preliminar ? 'Subtotal preliminar' : 'Subtotal estimado')
            : (preliminar ? 'Importe preliminar' : 'Total estimado'),
        importe: pricing.previewLoading ? 'Actualizando…' : total.hasPrice ? importe(total, total.currency) : 'A cotizar',
        pendientes: pricing.livePreview && !pricing.livePreview.completa ? 'El importe es parcial; pueden quedar respuestas o conceptos pendientes de cotización.' : total.hasPrice && pendientes
            ? (pendientes === 1 ? '1 servicio pendiente queda fuera del subtotal.' : pendientes + ' servicios pendientes quedan fuera del subtotal.')
            : '',
        recalculo: preliminar ? 'El importe se recalcula al continuar con tus respuestas.' : '',
        plazo: form.desired_deadline.trim(),
    };
});

const datosDocumento = computed(() => ({
    budget: documento.value,
    client: props.form.contact,
    estimacion: estimacion.value,
    compact: true,
}));
</script>

<template>
    <!-- Un solo documento, visible en los tres pasos: lateral en escritorio e integrado en la página móvil. -->
    <aside class="documento-solicitud" aria-label="Documento de estimación en vivo" :aria-busy="pricing.previewLoading" tabindex="0">
        <p v-if="pricing.previewLoading" class="documento-estado" role="status">Actualizando estimación…</p>
        <p v-if="pricing.previewError" class="documento-estado" role="alert">{{ pricing.previewError }}</p>
        <DocumentoPresupuesto v-bind="datosDocumento"/>
        <div v-if="pricing.livePreview" class="documento-referencia">
            <p v-if="pricing.livePreview.preguntas_pendientes?.length">Completá: {{ pricing.livePreview.preguntas_pendientes.join(', ') }}.</p>
            <p v-if="pricing.livePreview.equivalente_ars?.subtotal_minimo != null">Equivalente orientativo en ARS:
                {{ importe({min:pricing.livePreview.equivalente_ars.subtotal_minimo, max:pricing.livePreview.equivalente_ars.subtotal_maximo}, 'ARS') }}
                <span v-if="pricing.livePreview.ccl"> · CCL {{ money(pricing.livePreview.ccl.valor, 'ARS') }} por USD</span>
            </p>
            <p v-if="pricing.livePreview.version_tarifario">{{ pricing.livePreview.version_tarifario.nombre }} · {{ pricing.livePreview.moneda }}</p>
        </div>
    </aside>
</template>

<style scoped>
/* Conserva el documento existente, con scroll propio en escritorio y altura natural en móvil. */
.documento-solicitud {
    --tope-vista-previa: calc(var(--navbar-height, 108px) + var(--workspace-bar-height, 0px) + var(--steps-height) + 16px);
    position: sticky;
    top: var(--tope-vista-previa);
    grid-column: 2;
    grid-row: 2;
    min-width: 0;
    max-height: calc(100dvh - var(--tope-vista-previa) - 16px);
    border-radius: 12px;
    box-shadow: var(--card-shadow);
    overflow: auto;
    overscroll-behavior: contain;
}
.documento-solicitud:focus-visible { outline:2px solid #1f6f7f; outline-offset:3px; }
.documento-estado, .documento-referencia { margin:0; padding:12px 16px; color:#446075; background:#f5f9fa; font-size:.85rem; overflow-wrap:anywhere; }
.documento-referencia p { margin:0; }
.documento-referencia p + p { margin-top:8px; }
@media(max-width:900px) {
    .documento-solicitud { position:static; grid-column:1; grid-row:3; max-height:none; }
}
</style>
