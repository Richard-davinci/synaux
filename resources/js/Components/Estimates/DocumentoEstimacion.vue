<script setup>
import {computed} from 'vue';
import S from '../UI/StatusBadge.vue';
import DocumentoPresupuesto from '../Presupuestos/DocumentoPresupuesto.vue';
import {referenceLine} from '../../support/calculoPreciosSolicitud';
import {money} from '../../support/formatters';
import {convertirRangoEstimado} from '../../support/monedaEstimacion';
import {modosCobroAdicionales} from '../../support/presentacionAdicionales';
import {
    importeEstimado as importe,
    renglonesEstimacionGuardada,
    resumenEstimacion
} from '../../support/presentacionEstimacion';

// La vista previa lee los importes del mismo cálculo que usa el formulario.
const props = defineProps({
    form: {type: Object, required: true},
    pricing: {type: Object, required: true},
    selectedService: Object,
    services: {type: Array, default: () => []},
    issuer: Object,
    simulacion: Boolean,
    desactualizado: Boolean,
    estimacionGuardada: Object,
    extraName: {type: Function, required: true},
});
// El documento de solicitud sigue la moneda elegida en la pregunta de tipo de cliente.
const monedaElegida = defineModel('monedaVista', {type: String, default: ''});
const incluyeIva = defineModel('incluyeIva', {type: Boolean, default: true});
const tasaIva = defineModel('tasaIva', {type: [String, Number], default: 21});

const tasaCcl = computed(() => props.pricing.livePreview?.ccl?.valor
    ?? props.estimacionGuardada?.ccl_rate_snapshot
    ?? props.pricing.reference?.ccl_rate ?? null);
const monedaOrigen = computed(() => props.pricing.summaryCurrency);
const monedaVista = computed(() => {
    const origen = monedaOrigen.value;
    const destino = monedaElegida.value || origen;
    return origen === destino || Number(tasaCcl.value) > 0 ? destino : origen;
});
const alicuotaAplicable = computed(() => Math.min(100, Math.max(0, Number(tasaIva.value) || 0)));
const factorIva = computed(() => incluyeIva.value ? 1 + alicuotaAplicable.value / 100 : 1);

// Los importes del documento se convierten solo con el CCL guardado en el cálculo correspondiente.
function importeEnMoneda(rango, moneda) {
    const convertido = convertirRangoEstimado(rango.min, rango.max, moneda, monedaVista.value, tasaCcl.value);
    return convertido ? importe(convertido, monedaVista.value) : importe(rango, moneda);
}

const documento = computed(() => {
    const {form, pricing, selectedService, extraName, services} = props;
    const descripcion = service => String(service?.summary || service?.description || '').trim();
    const moneda = monedaVista.value;
    const renglones = [];
    // El documento presenta el desglose recibido; no vuelve a calcular precios, cantidades ni porcentajes.
    const vista = pricing.livePreview;
    if (vista) {
        renglones.push({
            description: [selectedService?.name ?? 'Servicio por definir', descripcion(selectedService)].filter(Boolean).join('\n'),
            importe: importeEnMoneda({min: vista.base?.minimo, max: vista.base?.maximo}, vista.moneda)
        });
        for (const item of vista.adicionales ?? []) {
            const detalle = item.tipo_importe === 'porcentaje'
                ? (item.porcentaje == null ? 'Porcentaje pendiente' : item.porcentaje + ' % sobre el precio base · una vez por servicio')
                : [modosCobroAdicionales.find(m => m.value === item.modo_cobro)?.label, item.quantity + ' ' + (item.unit ?? 'unidad')].filter(Boolean).join(' · ');
            renglones.push({
                description: [item.name, detalle, item.activado_por?.length ? 'Activado por: ' + item.activado_por.join(' · ') : ''].filter(Boolean).join('\n'),
                importe: item.modalidad_precio === 'cotizacion' ? 'A cotizar'
                    : importeEnMoneda({min: item.subtotal_minimo, max: item.subtotal_maximo}, vista.moneda)
            });
        }
        for (const item of vista.servicios_adicionales ?? []) {
            const servicio = services.find(option => option.database_id == item.service_id);
            const notas = form.additional_services.find(s => s.service_id == item.service_id)?.notes?.trim();
            const conceptos = item.conceptos ?? [];
            const tieneDesglose = item.base_minimo != null || item.base_maximo != null || conceptos.length > 0;
            renglones.push({
                description: [item.name + (item.quantity > 1 ? ' × ' + item.quantity : ''), descripcion(servicio), notas].filter(Boolean).join('\n'),
                importe: tieneDesglose ? '' : importeEnMoneda({min: item.subtotal_minimo, max: item.subtotal_maximo}, item.moneda)
            });
            if (tieneDesglose) {
                renglones.push({
                    description: 'Precio base del servicio',
                    importe: importeEnMoneda({min: item.base_minimo, max: item.base_maximo}, item.moneda),
                });
                for (const concepto of conceptos) {
                    const cantidadConcepto = Number(concepto.quantity) || 1;
                    const subtotalMinimo = concepto.subtotal_min ?? (concepto.min == null ? null : Number(concepto.min) * cantidadConcepto);
                    const subtotalMaximo = concepto.subtotal_max ?? (concepto.max == null ? null : Number(concepto.max) * cantidadConcepto);
                    const cantidadTotal = item.quantity * cantidadConcepto;
                    renglones.push({
                        description: [concepto.name, cantidadTotal + ' ' + (concepto.unit ?? 'unidad')].filter(Boolean).join('\n'),
                        importe: concepto.modalidad_precio === 'cotizacion' ? 'A cotizar'
                            : subtotalMinimo == null || subtotalMaximo == null ? 'A cotizar'
                                : importeEnMoneda({min: subtotalMinimo * item.quantity, max: subtotalMaximo * item.quantity}, item.moneda),
                    });
                }
            }
        }
        return {title: form.title.trim(), items: renglones};
    }
    // Al retomar una estimación, el servicio principal conserva su base y adicionales históricos.
    const guardada = props.estimacionGuardada;
    if (guardada && (guardada.base_min_snapshot != null || guardada.items?.length)) {
        const base = [selectedService?.name ?? guardada.summary, descripcion(selectedService)].filter(Boolean).join('\n');
        const baseConvertida = convertirRangoEstimado(guardada.base_min_snapshot, guardada.base_max_snapshot,
            guardada.currency_snapshot, monedaVista.value, tasaCcl.value);
        const items = (guardada.items ?? []).map(item => {
            const rango = convertirRangoEstimado(item.min, item.max, guardada.currency_snapshot,
                monedaVista.value, tasaCcl.value);
            return {...item, min: rango?.min ?? item.min, max: rango?.max ?? item.max};
        });
        renglones.push(...renglonesEstimacionGuardada({
            baseMin: baseConvertida?.min ?? guardada.base_min_snapshot,
            baseMax: baseConvertida?.max ?? guardada.base_max_snapshot,
            items, moneda: monedaVista.value,
        }, base));
    } else if (selectedService) {
        const linea = referenceLine(pricing.reference, 1, null, pricing.reference?.currency ?? monedaOrigen.value);
        renglones.push({
            description: [selectedService.name, descripcion(selectedService)].filter(Boolean).join('\n'),
            importe: linea.priced ? importeEnMoneda(linea, linea.currency)
                : linea.hasKnownAmount ? importeEnMoneda(linea, linea.currency) : 'A cotizar',
        });
    }

    form.additional_services.forEach((servicio, indice) => {
        // Solo los servicios elegidos tienen un renglón en el documento.
        if (!servicio.service_id) return;
        const linea = pricing.additionalPrices[indice];
        const cantidad = Number(servicio.quantity);
        const valida = Number.isInteger(cantidad) && cantidad >= 1 && cantidad <= 1000;
        const nombre = extraName(servicio.service_id);
        const servicioCatalogo = services.find(option => option.database_id == servicio.service_id);
        // El multiplicador se conserva en el documento si el borrador ya tenía más de una unidad.
        const concepto = valida && cantidad > 1 ? nombre + ' × ' + cantidad : nombre;
        const referencia = linea?.preliminar ? ['Referencia preliminar', linea.segment].filter(Boolean).join(' · ') : '';
        renglones.push({
            description: [concepto, descripcion(servicioCatalogo), referencia, servicio.notes?.trim()].filter(Boolean).join('\n'),
            importe: linea?.priced ? importeEnMoneda(linea, linea.currency)
                : linea?.hasKnownAmount ? importeEnMoneda(linea, linea.currency)
                    : valida ? 'A cotizar' : 'Completá la cantidad',
        });
    });

    return {title: form.title.trim() || selectedService?.name || 'Estimación del proyecto', items: renglones, currency_code: moneda};
});

const estimacion = computed(() => {
    const {pricing, form} = props;
    const total = pricing.summaryPrice;
    const totalConvertido = convertirRangoEstimado(total.min, total.max, total.currency,
        monedaVista.value, tasaCcl.value);
    const subtotalVista = totalConvertido ? {...total, ...totalConvertido} : total;
    const ivaVista = total.hasPrice ? {
        min: subtotalVista.min * (factorIva.value - 1),
        max: subtotalVista.max * (factorIva.value - 1),
        currency: monedaVista.value,
    } : null;
    const totalVista = total.hasPrice ? {
        ...subtotalVista,
        min: subtotalVista.min * factorIva.value,
        max: subtotalVista.max * factorIva.value,
        currency: monedaVista.value,
    } : subtotalVista;
    const preliminar = pricing.preliminaryReference || pricing.pendingExtraCalculation;
    const pendientes = total.pending && documento.value.items.length ? total.pending : 0;

    return {
        alcance: form.description.trim(),
        identificacion: props.simulacion ? 'Simulación administrativa' : 'Estimación · Vista previa',
        moneda: monedaVista.value,
        ccl: pricing.livePreview?.ccl?.valor ?? props.estimacionGuardada?.ccl_rate_snapshot ?? null,
        fuenteCcl: pricing.livePreview?.ccl?.fuente ?? props.estimacionGuardada?.ccl_source_snapshot ?? null,
        subtotal: total.hasPrice ? importe(subtotalVista, monedaVista.value) : null,
        iva: incluyeIva.value
            ? (ivaVista ? importe(ivaVista, monedaVista.value) + ' · ' + alicuotaAplicable.value + '% incluido' : alicuotaAplicable.value + '% incluido')
            : 'No incluido',
        etiqueta: incluyeIva.value ? 'Total orientativo con IVA' : 'Total orientativo sin IVA',
        totalOrientativo: !pricing.previewLoading && !props.desactualizado
        && (pricing.livePreview?.completa || props.estimacionGuardada?.price_min != null)
            ? (total.hasPrice ? importe(totalVista, monedaVista.value) : null) : null,

        ...resumenEstimacion(pricing, documento.value.items.length),
        importe: pricing.previewLoading ? 'Actualizando…' : total.hasPrice
            ? importe(totalVista, monedaVista.value) : 'A cotizar',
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
    issuer: props.issuer,
    estimacion: estimacion.value,
}));

const etiquetasEstado = {
    listo: 'Estimación completa',
    respuestas_pendientes: 'Faltan respuestas obligatorias',
    segmento_pendiente: 'Elegí un tipo de cliente',
    segmento_sin_precio: 'El precio base requiere cotización',
    precio_base_sin_configurar: 'Falta configurar el precio base',
    conceptos_sin_precio: 'Hay adicionales sin precio',
    conceptos_pendientes_de_cotizacion: 'Hay conceptos pendientes de cotización',
    conceptos_a_cotizar: 'Hay conceptos a cotizar por un profesional',
    revision_profesional: 'Requiere revisión profesional',
    error_configuracion: 'El servicio requiere revisión de configuración',
};
const estadosDocumento = computed(() => {
    const vista = props.pricing.livePreview;
    return vista ? vista.estado ?? [vista.completa ? 'listo' : 'revision_profesional'] : [];
});
</script>

<template>
    <!-- La solicitud y el simulador comparten exactamente esta presentación, sin scroll ni cálculos económicos propios. -->
    <DocumentoPresupuesto :aria-busy="pricing.previewLoading" aria-label="Documento de estimación en vivo"
                          class="documento-estimacion-vista" v-bind="datosDocumento">
        <template #estado-estimacion>
            <div class="documento-estados">
                <p v-if="pricing.previewLoading" role="status">Actualizando estimación…</p>
                <p v-if="pricing.previewError" role="alert">{{ pricing.previewError }}</p>
                <p v-if="desactualizado" role="status">Cambiaste respuestas. Volvé a calcular para actualizar este
                    resultado.</p>
                <div v-if="estadosDocumento.length" class="documento-insignias" role="status">
                    <S v-for="estado in estadosDocumento" :key="estado"
                       :etiqueta="etiquetasEstado[estado] ?? 'Revisión pendiente'"
                       :value="pricing.livePreview.completa ? 'enabled' : 'pending'"/>
                </div>
                <p v-if="!pricing.livePreview && !pricing.previewLoading && !pricing.previewError">
                    {{
                        estimacionGuardada ? 'Estimación guardada' : simulacion ? 'Elegí las respuestas y calculá la simulación.' : 'Completá las respuestas para actualizar la estimación.'
                    }}
                </p>
                <template v-if="pricing.livePreview?.preguntas_pendientes?.length">
                    <p>Respuestas pendientes</p>
                    <ul>
                        <li v-for="pregunta in pricing.livePreview.preguntas_pendientes" :key="pregunta">{{
                                pregunta
                            }}
                        </li>
                    </ul>
                </template>
                <p v-if="pricing.livePreview && !pricing.livePreview.adicionales?.length && !pricing.livePreview.servicios_adicionales?.length">
                    No se aplicaron adicionales.</p>
            </div>
        </template>
        <template #referencia-estimacion>
            <p v-if="estimacion.ccl">Cotización CCL aplicada · USD 1 = {{ money(estimacion.ccl, 'ARS') }}</p>
        </template>
    </DocumentoPresupuesto>
</template>

<style scoped>
/* Estado y pendientes están debajo del encabezado y se adaptan sin alturas ni anchos fijos. */
.documento-estados {
    padding: 14px 18px;
    background: #f5f9fa;
    color: #446075;
    font-size: .85rem;
}

.documento-estados p {
    margin: 0;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.documento-estados p + p, .documento-estados ul {
    margin-top: 8px;
}

.documento-estados ul {
    padding-left: 20px;
    margin-bottom: 0;
}

.documento-insignias {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}

.documento-insignias :deep(.status) {
    white-space: normal;
    max-width: 100%;
    border: 1px solid color-mix(in srgb, currentColor 38%, transparent);
    box-shadow: 0 1px 3px #153b641a;
}
</style>
