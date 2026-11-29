import {money} from './formatters.js';

// Presenta la equivalencia de un importe ya calculado; el CCL recibido debe pertenecer al mismo cálculo o snapshot.
export function equivalenciaCcl({min, max, moneda, ccl}) {
    const tasa = Number(ccl);
    if (min == null || max == null || ccl == null || !Number.isFinite(tasa) || tasa <= 0) return null;
    if (!['USD', 'ARS'].includes(moneda)) return null;
    const destino = moneda === 'USD' ? 'ARS' : 'USD';
    const convertir = valor => moneda === 'USD' ? Number(valor) * tasa : Number(valor) / tasa;
    const primero = money(convertir(min), destino);
    const ultimo = money(convertir(max), destino);
    return {moneda: destino, texto: Number(min) === Number(max) ? primero : `${primero} a ${ultimo}`};
}
