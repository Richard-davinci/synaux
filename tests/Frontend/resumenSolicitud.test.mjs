import assert from 'node:assert/strict';
import {after, test} from 'node:test';
import {fileURLToPath} from 'node:url';
import {createSSRApp, h} from 'vue';
import {renderToString} from '@vue/server-renderer';
import {createServer} from 'vite';
import vue from '@vitejs/plugin-vue';

// Renderiza el documento real sin red ni SQLite; los importes son respuestas ilustrativas del servidor.
const server = await createServer({configFile:false, root:fileURLToPath(new URL('../../',import.meta.url)),
    plugins:[vue()], server:{middlewareMode:true}, appType:'custom'});
after(()=>server.close());
const {default: Resumen} = await server.ssrLoadModule('/resources/js/Components/Solicitudes/ResumenSolicitud.vue');
const render = props=>renderToString(createSSRApp({render:()=>h(Resumen,props)}));
function ejemplo() {
    return {form:{title:'Proyecto de prueba',description:'Alcance de ejemplo',desired_deadline:'8 semanas',contact:{name:'Cliente QA'},additional_services:[]},
        selectedService:{name:'Sitio QA'},extraName:()=>'',pricing:{summaryCurrency:'USD',reference:null,additionalPrices:[],
            summaryPrice:{hasPrice:true,min:1330,max:1330,currency:'USD',pending:0},previewLoading:false,
            livePreview:{completa:true,moneda:'USD',principal:{segmento:'PyME'},base:{minimo:800,maximo:800},
                adicionales:[['Tecnología',150],['Logotipo',120],['Imágenes',80],['Secciones',180]].map(([name,total],i)=>
                    ({component_id:i+1,name,quantity:1,unit:'unidad',subtotal_minimo:total,subtotal_maximo:total})),
                servicios_adicionales:[],preguntas_pendientes:[],subtotal_conocido:{minimo:1330,maximo:1330}}}};
}

test('muestra un único documento directo con base, adicionales y total, sin el bloque ni el desplegable anteriores',async()=>{
    const html=await render(ejemplo());
    assert.equal((html.match(/<article /g)??[]).length,1);
    for(const nombre of ['Precio base','Tecnología','Logotipo','Imágenes','Secciones','Total estimado'])assert.ok(html.includes(nombre));
    assert.match(html,/1\.330/);
    assert.doesNotMatch(html,/Tu estimación|Ver documento de estimación|Ver estimación|<details class="documento-estimacion-desplegable"/);
    assert.match(html,/Documento de estimación en vivo/);
});

test('muestra los datos comerciales del proveedor también en el documento de estimación',async()=>{
    const p=ejemplo();p.issuer={name:'Organización QA',cuit:'30-00000000-0',email:'comercial@example.test',phone:'Teléfono QA',address:'Domicilio comercial QA'};
    const html=await render(p);
    for(const valor of Object.values(p.issuer))assert.ok(html.includes(valor));
});

test('integra los avisos y la tarifa en un único pie dentro del documento',async()=>{
    const p=ejemplo();p.pricing.livePreview.preguntas_pendientes=['Tipo de cliente'];
    p.pricing.livePreview.version_tarifario={nombre:'Tarifa de prueba'};
    const html=await render(p);
    assert.equal((html.match(/class="document-conditions document-conditions-summary"/g)??[]).length,1);
    for(const texto of ['Completá: Tipo de cliente','Tarifa de prueba','synaux confirmará']) {
        assert.ok(html.indexOf(texto)>html.indexOf('class="document-conditions'));
        assert.ok(html.indexOf(texto)<html.indexOf('</article>'));
    }
});

test('distingue el subtotal parcial, el concepto a cotizar y el cero explícito',async()=>{
    const p=ejemplo();p.pricing.livePreview.completa=false;
    p.pricing.livePreview.adicionales=[{name:'Migración',modalidad_precio:'cotizacion',quantity:1},
        {name:'Incluido gratis',quantity:1,subtotal_minimo:0,subtotal_maximo:0}];
    p.pricing.summaryPrice={hasPrice:true,min:800,max:800,currency:'USD',pending:1};
    const html=await render(p);assert.match(html,/Subtotal conocido/);assert.match(html,/A cotizar/);
    assert.match(html,/Incluido gratis/);assert.match(html,/US\$\s*0/);assert.doesNotMatch(html,/Total estimado/);
});

test('actualiza el documento con nuevos datos recibidos sin sumar ni duplicar renglones',async()=>{
    const p=ejemplo();const antes=await render(p);
    p.form.title='Proyecto actualizado';p.form.contact.name='Contacto actualizado';
    p.pricing.livePreview.adicionales=[];p.pricing.summaryPrice.min=800;p.pricing.summaryPrice.max=800;
    const despues=await render(p);assert.match(antes,/Logotipo/);assert.doesNotMatch(despues,/Logotipo/);
    assert.match(despues,/Proyecto actualizado/);assert.match(despues,/Contacto actualizado/);
    assert.equal((despues.match(/<article /g)??[]).length,1);
});

test('conserva los servicios adicionales, su cantidad y conceptos, sin crear otro total',async()=>{
    const p=ejemplo();p.pricing.livePreview.servicios_adicionales=[{service_id:9,name:'Soporte QA',quantity:2,estado:'listo',moneda:'USD',
        subtotal_minimo:100,subtotal_maximo:100,conceptos:[{name:'Mantenimiento',quantity:1,unit:'hora',min:50,max:50}]}];
    const html=await render(p);assert.match(html,/Soporte QA × 2/);assert.match(html,/Mantenimiento/);
    assert.equal((html.match(/Total estimado/g)??[]).length,1);
});

test('mantiene el documento durante la carga, los errores y la recuperación de una estimación guardada',async()=>{
    const p=ejemplo();p.pricing.previewLoading=true;p.pricing.previewError='No se pudo actualizar';
    let html=await render(p);assert.match(html,/Actualizando estimación/);assert.match(html,/No se pudo actualizar/);assert.match(html,/<article /);
    p.pricing.previewLoading=false;p.pricing.previewError='';p.pricing.livePreview=null;
    p.pricing.reference={min:800,max:900,currency:'USD'};p.estimacionGuardada={created_at:'2026-11-28'};
    html=await render(p);assert.match(html,/Estimación guardada/);assert.match(html,/Sitio QA/);
});
