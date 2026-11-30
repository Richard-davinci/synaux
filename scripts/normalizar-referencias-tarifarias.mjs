import fs from 'node:fs';
import crypto from 'node:crypto';

// Transcribe únicamente las tres tablas aportadas. Los importes y textos truncados se conservan, sin completar alcances.
const path = new URL('../docs/referencias/tarifas-referencia.md', import.meta.url);
const original = fs.readFileSync(path);
const texto = original.toString('utf8');
const categorias = {
    'Desarrollo Web | App': {
        prefijo: 'web-app',
        url: 'https://drive.google.com/drive/folders/1lAnprUFARfn_Ny6cvNMPtk6fx4cAkeiY',
        esperados: 33
    },
    'Diseño Gráfico e Identidad': {
        prefijo: 'diseno-identidad',
        url: 'https://drive.google.com/drive/folders/1PNTb-UX2ZOhVhl61Z4DGk2KbsNm4N3ID',
        esperados: 11
    },
    'Servicios por Hora | Freelance': {
        prefijo: 'por-hora',
        url: 'https://drive.google.com/drive/folders/1koevZuoSSlxs0-NrdEI_ZMUP_fvbnD9L',
        esperados: 18
    },
};
const segmentos = ['particular', 'pyme', 'empresa'];
const conversiones = {
    'web-app-009': {
        original: '1021884.00',
        texto: '1.021.884',
        titulo: 'Diseño y Desarrollo Dashboard Analítico Interactivo'
    },
    'web-app-010': {original: '554286.00', texto: '554.286', titulo: 'Optimización Avanzada de Rendimiento Web (WPO)'},
    'web-app-011': {
        original: '350260.00',
        texto: '350.260',
        titulo: 'Auditoría y Consultoría de Experiencia de Usuario (UX)'
    },
};
let categoria = null;
const cuenta = {};
const registros = [];

function importe(celda) {
    const limpio = celda.replace(' (aprox.)', '').replace(',', '.');
    if (!/^\d+(\.\d{1,2})?$/.test(limpio)) throw Error('Importe no reconocido: ' + celda);
    return Number(limpio).toFixed(2);
}

for (const linea of texto.split(/\r?\n/)) {
    if (linea.startsWith('## ')) {
        categoria = linea.slice(3).trim();
        continue;
    }
    if (!categorias[categoria] || !linea.startsWith('|')) continue;
    const celdas = linea.split('|').slice(1, -1).map(c => c.trim());
    if (celdas.length !== 5 || celdas[0] === 'Servicio' || /^[-:]+$/.test(celdas[0])) continue;
    const numero = (cuenta[categoria] ?? 0) + 1;
    cuenta[categoria] = numero;
    const id = categorias[categoria].prefijo + '-' + String(numero).padStart(3, '0');
    const mensual = id === 'web-app-027';
    if (mensual && !celdas[0].includes('Mensual')) throw Error('Revisar identidad del servicio mensual');
    for (const [indice, segmento] of segmentos.entries()) {
        const conversion = segmento === 'particular' ? conversiones[id] : null;
        if (conversion && conversion.titulo !== celdas[0]) throw Error('Cambió la identidad de la conversión ' + id);
        const confirmado = id === 'por-hora-007' && segmento === 'particular';
        const tipo = conversion ? 'convertido' : confirmado ? 'confirmado_usuario' : 'observado';
        registros.push({
            id: id + '-' + segmento,
            servicio_id: id,
            categoria,
            nombre: celdas[0],
            descripcion_original: celdas[1],
            unidad_cobro: categoria === 'Servicios por Hora | Freelance' ? 'hora' : mensual ? 'mes' : 'no_indicada',
            segmento,
            moneda_original: conversion ? 'ARS' : 'USD',
            importe_original: conversion?.original ?? importe(celdas[indice + 2]),
            texto_importe_original: conversion?.texto ?? celdas[indice + 2],
            moneda_equivalente: conversion ? 'USD' : null,
            importe_equivalente: conversion ? importe(celdas[indice + 2]) : null,
            tipo_cambio: conversion ? '1751.3000' : null,
            tipo_cambio_asumido: Boolean(conversion),
            procedencia: {
                tipo, fuente_url: confirmado ? null : categorias[categoria].url,
                evidencia: conversion ? 'Captura complementaria image(20261128-204816).png; importe observado en ARS' : confirmado ? 'Confirmación directa del usuario: USD 8 por hora' : 'Transcripción de las capturas aportadas; importe observado en USD',
                observaciones: conversion ? 'Equivalente aproximado. CCL de capturas iniciales utilizado como supuesto histórico; no visible en la captura complementaria y no es una cotización actual.' : null
            },
            fecha_importacion: null,
            fecha_vigencia: null,
            observaciones: celdas[1].includes('...') ? 'Descripción truncada en la fuente; no reconstruida.' : null,
        });
    }
}
for (const [nombre, config] of Object.entries(categorias)) if (cuenta[nombre] !== config.esperados) throw Error('Cantidad inesperada en ' + nombre);
if (registros.length !== 186) throw Error('Se esperaban 186 referencias');
const procedencias = Object.fromEntries(['observado', 'convertido', 'confirmado_usuario'].map(tipo => [tipo, registros.filter(r => r.procedencia.tipo === tipo).length]));
if (procedencias.observado !== 182 || procedencias.convertido !== 3 || procedencias.confirmado_usuario !== 1) throw Error('Procedencias inesperadas');
const datos = {
    formato: 'synaux.referencias.v1', fuente: {
        id: 'transcripcion-aportada-usuario',
        version: 'capturas-iniciales-complementaria-confirmacion-v1',
        nombre: 'Referencias aportadas desde capturas',
        url: 'https://drive.google.com/drive/folders/1NBnJ39G-QFlDJS2_XanM6QUMnvLOq6b4',
        documento: 'docs/referencias/tarifas-referencia.md',
        documento_sha256: crypto.createHash('sha256').update(original).digest('hex'),
        fecha_vigencia: null,
        observaciones: 'No se verificaron nuevamente las capturas originales ni se conoce la URL del tarifario de origen. No son precios comerciales aprobados de synaux.'
    },
    totales: {servicios: 62, referencias: 186, ...procedencias}, registros
};
fs.writeFileSync(new URL('../docs/referencias/tarifas-referencia.json', import.meta.url), JSON.stringify(datos, null, 2) + '\n');
console.log(JSON.stringify({servicios: 62, referencias: registros.length, ...procedencias}));
