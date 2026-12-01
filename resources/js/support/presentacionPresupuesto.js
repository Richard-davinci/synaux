import {money} from './formatters.js';

// La hoja y los paneles muestran los mismos importes persistidos o calculados por el editor.
export function resumenImportesPresupuesto(presupuesto) {
    const items = presupuesto.items ?? [];
    const sinPrecio = item => item.unit_price === '' || item.unit_price == null;
    const pendiente = items.some(sinPrecio);
    const definido = items.some(item => !sinPrecio(item) && Number.isFinite(Number(item.unit_price)));
    const moneda = presupuesto.currency_code;
    const iva = Math.round((Number(presupuesto.total ?? 0) - Number(presupuesto.subtotal ?? 0)) * 100) / 100;
    return {
        pendiente,
        definido,
        etiqueta: !definido ? 'Total por definir' : pendiente ? 'Subtotal valorado' : 'Total',
        importe: definido ? money(presupuesto.total, moneda) : 'Sin importes definidos',
        subtotal: definido ? money(presupuesto.subtotal, moneda) : 'Por definir',
        iva: definido ? money(iva, moneda) : '—',
    };
}
