// Convierte importes orientativos solo con el CCL asociado al cálculo o a su instantánea.
export function convertirImporteEstimado(importe, origen, destino, ccl) {
    if (importe == null || !Number.isFinite(Number(importe))) return null;
    if (origen === destino) return Number(importe);

    const tasa = Number(ccl);
    if (!Number.isFinite(tasa) || tasa <= 0) return null;
    if (origen === 'USD' && destino === 'ARS') return Number(importe) * tasa;
    if (origen === 'ARS' && destino === 'USD') return Number(importe) / tasa;
    return null;
}

// Mantiene rangos parciales y completos al cambiar la moneda de visualización.
export function convertirRangoEstimado(minimo, maximo, origen, destino, ccl) {
    const minimoConvertido = convertirImporteEstimado(minimo, origen, destino, ccl);
    const maximoConvertido = convertirImporteEstimado(maximo, origen, destino, ccl);
    return minimoConvertido == null || maximoConvertido == null
        ? null : {min: minimoConvertido, max: maximoConvertido, currency: destino};
}
