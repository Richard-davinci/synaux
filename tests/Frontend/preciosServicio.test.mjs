import assert from 'node:assert/strict';
import {test} from 'node:test';
import {computed, reactive} from 'vue';
import {conceptosPendientesDePrecio} from '../../resources/js/Components/Admin/preciosServicio.js';

// Verifica el aviso administrativo y su actualización reactiva, sin calcular estimaciones ni acceder a SQLite.
test('cuenta conceptos sin precio y excluye inactivos y cotización profesional', () => {
    const conceptos = [
        {id: 1, active: true}, {id: 2, active: true, modalidad_precio: 'cotizacion'},
        {id: 3, active: false}, {id: 4, active: true},
    ];
    assert.deepEqual(conceptosPendientesDePrecio(conceptos, id => id === 4 ? {
        price_min: 0,
        price_max: 0
    } : null).map(c => c.id), [1]);
});

test('un rango incompleto sigue pendiente y un precio de cero está configurado', () => {
    const conceptos = [{id: 1, active: true}, {id: 2, active: true}];
    assert.deepEqual(conceptosPendientesDePrecio(conceptos, id => ({
        price_min: 0,
        price_max: id === 1 ? null : 0
    })).map(c => c.id), [1]);
});

test('los porcentuales requieren tasa, no un importe monetario', () => {
    const conceptos = [null, 0, 20].map((porcentaje, id) => ({
        id,
        active: true,
        tipo_importe: 'porcentaje',
        porcentaje
    }));
    assert.deepEqual(conceptosPendientesDePrecio(conceptos, () => null).map(c => c.id), [0]);
});

test('se actualiza al recibir precios nuevos, incluidos los compartidos', () => {
    const estado = reactive({
        conceptos: [{id: 1, active: true}, {id: 2, active: true, component_kind: 'shared'}],
        precios: {}
    });
    const pendientes = computed(() => conceptosPendientesDePrecio(estado.conceptos, id => estado.precios[id]));
    assert.equal(pendientes.value.length, 2);
    estado.precios[1] = {price_min: 10, price_max: 20};
    assert.equal(pendientes.value.length, 1);
    estado.precios[2] = {price_min: 0, price_max: 0};
    assert.equal(pendientes.value.length, 0);
});
