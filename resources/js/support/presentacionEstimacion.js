import {money} from './formatters';

// Los rangos se formatean con la moneda de origen, incluidos los importes explícitos en cero.
export function importeEstimado({min, max}, moneda) {
    if (min == null || max == null) return 'A cotizar';
    return Number(min) === Number(max) ? money(min, moneda) : money(min, moneda) + ' – ' + money(max, moneda);
}

// El resumen móvil y el documento nombran de igual manera el importe disponible.
export function resumenEstimacion(pricing, hayConceptos) {
    const total = pricing.summaryPrice;
    const preliminar = pricing.preliminaryReference || pricing.pendingExtraCalculation;
    const pendientes = hayConceptos ? total.pending : 0;
    const vista = pricing.livePreview;
    return {
        etiqueta: vista ? (vista.completa ? 'Total estimado' : 'Subtotal conocido') : pendientes && total.hasPrice
            ? (preliminar ? 'Subtotal preliminar' : 'Subtotal estimado')
            : (preliminar ? 'Importe preliminar' : 'Total estimado'),
        importe: pricing.previewLoading ? 'Actualizando…' : total.hasPrice ? importeEstimado(total, total.currency) : 'A cotizar',
    };
}

// Las estimaciones guardadas traen precios unitarios y cantidades de la instantánea, sin consultar el tarifario vigente.
export function renglonesEstimacionGuardada({baseMin, baseMax, items, moneda}, base = 'Precio base') {
    return [
        {description: base, importe: importeEstimado({min: baseMin, max: baseMax}, moneda)},
        ...(items ?? []).map(item => ({
            description: [item.name, item.unit === 'segmento' ? '' : String(item.quantity ?? '')].filter(Boolean).join('\n'),
            importe: item.min == null || item.max == null ? 'A cotizar' : importeEstimado({
                min: Number(item.min) * Number(item.quantity), max: Number(item.max) * Number(item.quantity),
            }, moneda),
        })),
    ];
}
