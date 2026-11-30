import assert from 'node:assert/strict';
import {test} from 'node:test';
import {equivalenciaCcl} from '../../resources/js/support/equivalenciaCcl.js';

// La referencia aislada prueba ambas direcciones sin consultar ni alterar tarifas comerciales.
test('convierte USD a ARS y ARS a USD con la tasa del cálculo', () => {
    assert.deepEqual(equivalenciaCcl({min: 100, max: 100, moneda: 'USD', ccl: 1700}), {
        moneda: 'ARS',
        texto: '$ 170.000'
    });
    const inversa = equivalenciaCcl({min: 170000, max: 340000, moneda: 'ARS', ccl: 1700});
    assert.equal(inversa.moneda, 'USD');
    assert.match(inversa.texto, /100/);
    assert.match(inversa.texto, /200/);
});

test('no inventa equivalencias si falta la tasa o el subtotal', () => {
    assert.equal(equivalenciaCcl({min: 100, max: 100, moneda: 'USD', ccl: null}), null);
    assert.equal(equivalenciaCcl({min: null, max: 100, moneda: 'ARS', ccl: 1700}), null);
    assert.equal(equivalenciaCcl({min: 100, max: 100, moneda: 'EUR', ccl: 1700}), null);
});
