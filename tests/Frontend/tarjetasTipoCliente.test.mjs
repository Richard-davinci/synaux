import assert from 'node:assert/strict';
import {after, test} from 'node:test';
import {fileURLToPath} from 'node:url';
import {createSSRApp, h} from 'vue';
import {renderToString} from '@vue/server-renderer';
import {createServer} from 'vite';
import vue from '@vitejs/plugin-vue';

// Solo se prueba la presentación de referencias ilustrativas; no se consulta ni modifica el tarifario real.
const server = await createServer({
    configFile: false, root: fileURLToPath(new URL('../../', import.meta.url)),
    plugins: [vue()], server: {middlewareMode: true}, appType: 'custom'
});
after(() => server.close());
const {default: Tarjetas} = await server.ssrLoadModule('/resources/js/Components/Catalog/TarjetasTipoCliente.vue');
const render = props => renderToString(createSSRApp({render: () => h(Tarjetas, props)}));

function ejemplo() {
    return {
        modelValue: '3', pregunta: {
            question: '¿Para qué tipo de cliente?', required: true, options: [
                {id: 1, label: 'Particular', clave_segmento: 'particular'}, {
                    id: 2,
                    label: 'PyME',
                    clave_segmento: 'pyme'
                },
                {id: 3, label: 'Empresa', clave_segmento: 'empresa'},
            ]
        }, referencia: {
            currency: 'USD', ccl_rate: 1751.3, segments: [
                {key: 'particular', min: 410, max: 410}, {key: 'pyme', min: 800, max: 800}, {
                    key: 'empresa',
                    min: 1200,
                    max: 1200
                },
            ]
        }
    };
}

test('presenta los tres precios, equivalentes e identificadores originales con una sola selección', async () => {
    const p = ejemplo(), antes = JSON.stringify(p), html = await render(p);
    for (const texto of ['Particular', 'PyME', 'Empresa', '718.033', '1.401.040', '2.101.560', 'US$ 410', 'US$ 800', 'US$ 1.200']) {
        assert.ok(html.replaceAll('\u00a0', ' ').includes(texto), texto);
    }
    assert.equal((html.match(/esta-seleccionada/g) ?? []).length, 1);
    assert.match(html, /value="3" checked/);
    assert.equal(JSON.stringify(p), antes);
});

test('conserva los precios al cambiar etiquetas y orden porque vincula claves estables', async () => {
    const p = ejemplo();
    p.pregunta.options = [{id: 3, label: 'Organización QA', clave_segmento: 'empresa'}];
    const html = await render(p);
    assert.match(html, /Organización QA/);
    assert.match(html, /2\.101\.560/);
    assert.doesNotMatch(html, /718\.033/);
});

test('diferencia segmentos sin precio de un cero explícito', async () => {
    const p = ejemplo();
    p.referencia.segments = [{key: 'particular', min: null, max: null}, {key: 'pyme', min: 0, max: 0}];
    const html = await render(p);
    assert.equal((html.match(/A cotizar/g) ?? []).length, 2);
    assert.match(html.replaceAll('\u00a0', ' '), /US\$ 0/);
    assert.doesNotMatch(html, /NaN|Infinity/);
});

test('sin CCL conserva la moneda original y no inventa un equivalente', async () => {
    const p = ejemplo();
    p.referencia.ccl_rate = null;
    const html = await render(p);
    assert.match(html.replaceAll('\u00a0', ' '), /US\$ 410/);
    assert.doesNotMatch(html, /Equivale a|718\.033/);
});

test('un servicio sin referencia conserva las tres opciones a cotizar', async () => {
    const p = ejemplo();
    delete p.referencia;
    const html = await render(p);
    assert.equal((html.match(/A cotizar/g) ?? []).length, 3);
    assert.equal((html.match(/type="radio"/g) ?? []).length, 3);
    assert.doesNotMatch(html, /NaN|Equivale a/);
});

test('muestra rangos y la advertencia de referencia parcial', async () => {
    const p = ejemplo();
    p.referencia.partial = true;
    p.referencia.segments[0].max = 500;
    const html = await render(p);
    assert.match(html, /718\.033 – \$[\s\S]*875\.650/);
    assert.match(html, /conceptos pendientes de cotización/);
});
