<script setup>
import {computed} from 'vue';
import HojaDocumento from '../Documentos/HojaDocumento.vue';
import I from '../UI/AppIcon.vue';
import {date, money} from '../../support/formatters';
import {resumenImportesPresupuesto} from '../../support/presentacionPresupuesto';

// El editor y el documento recibido comparten los datos de una versión, sin consultar perfiles actuales.
const props = defineProps({
    budget: Object,
    client: Object,
    issuer: Object,
    compact: Boolean,
    example: Boolean,
    estimacion: Object,
});
const resumen = computed(() => resumenImportesPresupuesto(props.budget));
const proveedor = computed(() => {
    const nombre = String(props.issuer?.name ?? '').trim();
    return !nombre || nombre.toLocaleLowerCase('es') === 'synaux' ? 'synaux' : nombre;
});
// Los documentos anteriores conservan cantidad y precio unitario solo si el concepto los necesitaba.
const mostrarCantidad = computed(() => !props.estimacion && (props.budget.items ?? []).some(item => Number(item.quantity) !== 1));
const scope = description => String(description ?? '').split('\n').slice(1).join('\n');
const concept = description => String(description ?? '').split('\n')[0] || 'Servicio por definir';
// La estimación y la muestra se identifican con su etiqueta; la numeración PRE pertenece al presupuesto.
const identificacion = computed(() => {
    if (props.estimacion) return props.estimacion.identificacion || 'Estimación · Vista previa';
    if (props.example) return 'Propuesta de ejemplo';
    const folio = props.budget.budget_id ? 'PRE-' + props.budget.budget_id : 'Borrador';
    return folio + ' · Versión ' + (props.budget.version_number ?? 1);
});
</script>
<template>
    <HojaDocumento :class="{ 'documento-estimacion': estimacion }"
                  :compacto="compact" :identificacion="identificacion" :tipo="estimacion ? 'Estimación' : 'Presupuesto'">
        <template #fechas>
            <template v-if="estimacion">
                <span v-if="estimacion.fecha"><I name="clock"/>Calculada el {{ date(estimacion.fecha) }}</span>
                Importes orientativos
            </template>
            <template v-else>
                <span><I name="clock"/>Fecha: {{
                        date(budget.sent_at ?? budget.created_at ?? new Date().toISOString())
                    }}</span>
                <span>Válido hasta: {{ date(budget.valid_until) }}</span>
            </template>
        </template>
        <slot v-if="estimacion" name="estado-estimacion"/>
        <div class="document-content">
            <component :is="estimacion ? 'h3' : 'h2'" class="document-title">{{
                    budget.title || 'Tu proyecto'
                }}
            </component>
            <details v-if="estimacion?.alcance" class="documento-alcance">
                <summary>Descripción del proyecto</summary>
                <p class="preserve-lines">{{ estimacion.alcance }}</p>
            </details>
            <div class="document-parties">
                <section><h3><I name="user"/>Cliente</h3>
                    <div class="party-content"><div class="party-line party-primary"><I :name="client?.company ? 'building' : 'user'"/><strong>{{
                            client?.company || client?.name || (estimacion ? 'Datos por completar' : 'Cliente por definir')
                        }}</strong></div>
                        <p v-if="client?.company && client?.name" class="party-line"><I name="user"/>{{ client.name }}</p>
                        <p v-if="client?.cuit" class="party-line"><I name="id-card"/>CUIT {{ client.cuit }}</p>
                        <p v-if="client?.email" class="party-line"><I name="mail"/>{{ client.email }}</p>
                        <p v-if="client?.phone" class="party-line"><I name="phone"/>{{ client.phone }}</p>
                        <p v-if="client?.address" class="party-line"><I name="location"/>{{ client.address }}</p></div>
                </section>
                <section><h3><I name="folder"/>Proveedor</h3>
                    <div class="party-content"><div class="party-line party-primary"><I name="building"/><strong>{{ proveedor }}</strong></div>
                        <!-- La estimación recibe la organización actual; el presupuesto conserva su emisor guardado. -->
                        <p v-if="issuer?.cuit" class="party-line"><I name="id-card"/>CUIT {{ issuer.cuit }}</p>
                        <p v-if="issuer?.contact" class="party-line"><I name="user"/>{{ issuer.contact }}</p>
                        <p v-if="issuer?.email" class="party-line"><I name="mail"/>{{ issuer.email }}</p>
                        <p v-if="issuer?.phone" class="party-line"><I name="phone"/>{{ issuer.phone }}</p>
                        <p v-if="issuer?.address" class="party-line"><I name="location"/>{{ issuer.address }}</p></div>
                </section>
            </div>
            <h3 class="document-section-title"><I name="file"/>Detalle de servicios</h3>
            <div class="document-items">
                <table :class="{'document-items-with-quantity': !compact && mostrarCantidad}">
                    <colgroup>
                        <col class="document-column-concept"/>
                        <col v-if="!compact && mostrarCantidad" class="document-column-quantity"/>
                        <col v-if="!compact && mostrarCantidad" class="document-column-unit-price"/>
                        <col class="document-column-amount"/>
                    </colgroup>
                    <thead>
                    <tr>
                        <th>Concepto y alcance</th>
                        <th v-if="!compact && mostrarCantidad">Cant.</th>
                        <th v-if="!compact && mostrarCantidad">Precio unit.</th>
                        <th>{{ estimacion ? 'Subtotal' : compact || !mostrarCantidad ? 'Importe' : 'Subtotal' }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="(item,index) in budget.items" :key="index">
                        <td><strong>{{ concept(item.description) }}</strong>
                            <p v-if="item.catalog_description" class="preserve-lines"><strong>Descripción del servicio</strong><br>{{ item.catalog_description }}</p>
                            <p v-if="(!compact || example || estimacion) && scope(item.description)"
                               class="preserve-lines">
                                {{ scope(item.description) }}</p>
                            <p v-if="item.additional_description" class="preserve-lines"><strong>Alcance adicional</strong><br>{{ item.additional_description }}</p></td>
                        <td v-if="!compact && mostrarCantidad">{{ item.quantity }}</td>
                        <td v-if="!compact && mostrarCantidad">{{
                                item.unit_price === '' || item.unit_price == null ? 'A cotizar' : money(item.unit_price, budget.currency_code)
                            }}
                        </td>
                        <td v-if="estimacion">{{ item.importe }}</td>
                        <td v-else>{{
                                item.unit_price === '' || item.unit_price == null ? 'A cotizar' : money(Math.round(item.quantity * item.unit_price * 100) / 100, budget.currency_code)
                            }}
                        </td>
                    </tr>
                    <tr v-if="!budget.items?.length">
                        <td :colspan="compact || !mostrarCantidad ? 2 : 4">{{
                                estimacion ? 'Elegí un servicio para ver su referencia.' : 'Agregá los servicios para preparar el presupuesto.'
                            }}
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <!-- La estimación puede contener rangos o conceptos pendientes; el documento emitido muestra subtotal, IVA y total. -->
            <div v-if="estimacion && budget.items?.length" aria-atomic="true" class="totales-estimacion" role="status">
                <dl class="document-totals">
                    <div>
                        <dt>Subtotal orientativo · {{ estimacion.moneda }}</dt>
                        <dd>{{ estimacion.subtotal || 'A cotizar' }}</dd>
                    </div>
                    <div>
                        <dt>IVA</dt>
                        <dd>{{ estimacion.iva }}</dd>
                    </div>
                    <div class="document-grand-total">
                        <dt>{{ estimacion.etiqueta === 'Subtotal conocido' ? 'Total' : estimacion.totalOrientativo ? (estimacion.etiqueta || 'Total orientativo sin IVA') : estimacion.etiqueta }}
                            <template v-if="estimacion.moneda"> · {{ estimacion.moneda }}</template>
                        </dt>
                        <dd>{{ estimacion.totalOrientativo || estimacion.importe }}</dd>
                    </div>
                </dl>
                <p v-if="estimacion.pendientes" class="document-warning">{{ estimacion.pendientes }}</p>
                <p v-if="estimacion.recalculo" class="document-warning">{{ estimacion.recalculo }}</p>
            </div>
            <dl v-else-if="!estimacion" aria-live="polite" class="document-totals">
                <div>
                    <dt>Subtotal{{ resumen.pendiente ? ' cotizado' : '' }}</dt>
                    <dd>{{ resumen.subtotal }}</dd>
                </div>
                <div>
                    <dt>{{ Number(budget.tax_rate) > 0 ? 'IVA (' + budget.tax_rate + '%)' : 'IVA no incluido' }}</dt>
                    <dd>{{ resumen.iva }}</dd>
                </div>
                <div class="document-grand-total">
                    <dt>{{ resumen.etiqueta }} · {{ budget.currency_code }}</dt>
                    <dd>{{ resumen.importe }}</dd>
                </div>
            </dl>
            <p v-if="!estimacion && resumen.pendiente" class="document-warning">Hay servicios pendientes de cotizar. El total se
                completará al
                definir sus precios.</p>
            <slot name="respuestas"/>
        </div>
        <!-- La landing resume las condiciones; las vistas de trabajo conservan el documento completo. -->
        <section v-if="estimacion" class="document-conditions document-conditions-summary">
            <p v-if="estimacion.plazo"><strong>Plazo deseado</strong> · {{ estimacion.plazo }}</p>
            <!-- Los avisos del cálculo se integran al mismo pie, sin otra tarjeta debajo del documento. -->
            <slot name="referencia-estimacion"/>
            <p>synaux confirmará el precio, los plazos y las condiciones en el presupuesto formal.</p>
        </section>
        <section v-else-if="compact" class="document-conditions document-conditions-summary">
            <p v-if="example">Entrega estimada: {{ budget.estimated_delivery_days }} días desde el inicio acordado.</p>
            <p v-else>Entrega estimada: {{ budget.estimated_delivery_days }} días. Alcance y condiciones a acordar en la
                propuesta formal.</p>
            <p v-if="example && budget.terms">{{ budget.terms }}</p>
        </section>
        <section v-else class="document-conditions"><h3 class="document-section-title"><I name="check"/>Plazos y
            condiciones</h3>
            <div><p>Entrega estimada: {{ budget.estimated_delivery_days }} días desde el inicio acordado.</p>
                <p class="preserve-lines">
                    {{ budget.terms || 'Las condiciones se completarán antes de emitir el presupuesto.' }}</p></div>
        </section>
        <!-- Las cuotas pertenecen a la versión que consulta el cliente. -->
        <section v-if="!compact && !estimacion && budget.plan_pago?.cuotas?.length" class="document-conditions">
            <h3 class="document-section-title"><I name="receipt"/>Plan de pago</h3>
            <div>
                <p v-for="cuota in budget.plan_pago.cuotas" :key="cuota.concepto">
                    <strong>{{ cuota.titulo }}
                        <template v-if="cuota.porcentaje"> · {{ cuota.porcentaje }}%</template>
                        · {{
                            resumen.definido ? money(cuota.importe_centavos / 100, budget.currency_code) : 'Importe por definir'
                        }}</strong>
                    · {{ cuota.momento }}
                </p>
                <p v-if="budget.plan_pago.instrucciones" class="preserve-lines">{{ budget.plan_pago.instrucciones }}</p>
            </div>
        </section>
        <footer v-if="!compact" class="document-footer">{{ issuer?.name || 'synaux' }}
            <template v-if="issuer?.email"> · {{ issuer.email }}</template>
            <template v-if="issuer?.phone"> · {{ issuer.phone }}</template>
        </footer>
    </HojaDocumento>
</template>
<style scoped>
.document-items {
    border: 0;
    border-radius: 0;
    overflow: visible;
}

/* El encabezado y las filas usan separadores horizontales; el detalle no lleva una caja alrededor. */
.document-items table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    font-size: .8rem;
}

.document-column-concept {
    /* El concepto recibe casi todo el ancho; el importe solo reserva sitio para la cifra. */
    width: 80%;
}

.document-column-amount {
    width: 20%;
}

.document-items-with-quantity .document-column-concept {
    width: 58%;
}

.document-items-with-quantity .document-column-quantity {
    width: 8%;
}

.document-items-with-quantity .document-column-unit-price,
.document-items-with-quantity .document-column-amount {
    width: 17%;
}

.document-items th {
    text-align: left;
    color: #153b64;
    font-weight: 700;
    background: #edf5f6;
    border-bottom: 2px solid #1f6f7f45;
}

.document-items td {
    padding: 10px 8px;
    border-bottom: 1px solid #1f6f7f1f;
    vertical-align: top;
}

.document-items th {
    padding: 10px 8px;
    vertical-align: top;
}

.document-items tr:last-child td {
    border-bottom: 0;
}

.document-items th:first-child {
    width: 45%;
}

.document-items td:first-child {
    overflow-wrap: anywhere;
}

.document-items td:not(:first-child), .document-items th:not(:first-child) {
    text-align: right;
}

.document-items td:last-child, .document-items th:last-child {
    white-space: nowrap;
}

.document-items td p {
    margin: 4px 0 0;
    color: #446075;
    font-size: .75rem;
}

.party-content .party-line {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin: 6px 0 0;
    color: #35536b;
    font-size: .9rem;
    line-height: 1.5;
}

.party-content .party-primary {
    color: #153b64;
}

.party-content .party-line :deep(.icon) {
    width: 16px;
    height: 16px;
    flex: 0 0 16px;
    margin-top: 2px;
    color: #1f6f7f;
}

.party-content .party-line strong {
    min-width: 0;
    overflow-wrap: anywhere;
}

/* Los totales se distinguen con espacio y contraste, conservando solo la separación entre renglones. */
.document-totals {
    max-width: 320px;
    margin: 24px 0 0 auto;
    border: 0;
    border-radius: 0;
    font-size: .85rem;
}

.document-totals > div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 12px;
}

.document-totals > div + div:not(.document-grand-total) {
    border-top: 1px solid #1f6f7f20;
}

.document-totals dd {
    margin: 0;
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.document-totals > .document-grand-total {
    font-weight: 700;
    margin-top: 8px;
    border: 0;
    border-radius: 10px;
    background: #153b64;
    color: #fff;
}

.document-grand-total dt, .document-grand-total dd {
    color: #fff;
}

.document-grand-total dd {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.15rem;
}

.document-warning {
    margin-top: 12px;
    color: #446075;
    font-size: .85rem;
}

.document-conditions {
    padding: 20px 24px;
    margin-top: 8px;
}

.document-conditions > div {
    border: 0;
    border-radius: 10px;
    background: #f5f9fa;
    padding: 12px;
    font-size: .8rem;
}

.document-conditions p {
    margin: 0 0 8px;
}

.document-conditions p:last-child {
    margin-bottom: 0;
}

.document-footer {
    display: block;
    padding: 6px 16px;
    margin-top: 0;
    text-align: center;
    font-size: .75rem;
    overflow-wrap: anywhere;
}

/* La muestra pública prioriza conceptos, IVA y total sin reducir la legibilidad ni agregar scroll. */
.budget-document-compact .document-content {
    padding: 16px;
}

.budget-document-compact .document-title {
    font-size: 1.05rem;
    margin-bottom: 12px;
}

.budget-document-compact .document-parties {
    gap: 10px;
    margin-bottom: 16px;
}

.budget-document-compact .document-parties h3 {
    padding: 6px 10px;
}

.budget-document-compact .party-content {
    padding: 8px 10px;
    font-size: .84rem;
}

.budget-document-compact .document-section-title {
    margin-bottom: 8px;
    font-size: .75rem;
}

.budget-document-compact .document-totals {
    margin-top: 12px;
}

.budget-document-compact .document-totals > div {
    padding: 8px 12px;
}

.budget-document-compact .document-conditions-summary {
    padding: 12px 16px;
    font-size: .75rem;
}

.budget-document-compact .document-conditions-summary p {
    margin: 0;
}

.budget-document-compact .document-conditions-summary p + p {
    margin-top: 4px;
}

/* La descripción se puede consultar sin desplazar los importes mientras se escribe. */
.documento-alcance {
    margin-bottom: 12px;
    font-size: .8rem;
    overflow-wrap: anywhere;
}

.documento-alcance summary {
    color: #1f6f7f;
    cursor: pointer;
    font-weight: 700;
}

.documento-alcance p {
    margin: 8px 0 0;
}

/* Los rangos de estimación necesitan más ancho que un importe puntual. */
.documento-estimacion .document-items :is(td, th) {
    white-space: normal;
    overflow-wrap: anywhere;
}

.documento-estimacion .document-column-concept {
    width: 66%;
}

.documento-estimacion .document-column-amount {
    width: 34%;
}

/* El cierre orientativo se alinea a la derecha y usa azul institucional, sin afectar al presupuesto o al simulador. */
.documento-estimacion .document-grand-total {
    display: grid;
    justify-content: stretch;
    gap: 6px;
    border-top: 0;
    background: #153b64;
    color: #fff;
    text-align: right;
}

.documento-estimacion .document-grand-total dt {
    color: #fff;
}

.documento-estimacion .document-grand-total dd {
    margin: 0;
    color: #fff;
    font-size: clamp(1.4rem, 2.2vw, 1.8rem);
    line-height: 1.25;
    overflow-wrap: anywhere;
}

/* Los rangos orientativos pueden necesitar más espacio que el total formal. */
.documento-estimacion .document-totals {
    max-width: 360px;
}

.documento-estimacion .document-warning + .document-warning {
    margin-top: 6px;
}

.documento-estimacion .document-conditions {
    overflow-wrap: anywhere;
}

.documento-estimacion .document-conditions-summary {
    padding: 12px 16px;
    font-size: .8rem;
}

.documento-estimacion .document-footer {
    padding-block: 6px;
    font-size: .7rem;
}

@container (max-width: 420px) {
    .document-conditions {
        padding: 16px;
    }

    /* Los importes y rótulos largos ajustan sus líneas en el detalle y en el editor. */
    .document-items :is(td, th) {
        overflow-wrap: anywhere;
    }

    .document-items :is(td, th):last-child {
        white-space: normal;
    }

    .document-column-concept {
        width: 66%;
    }

    .document-column-amount {
        width: 34%;
    }

    .document-items-with-quantity .document-column-concept {
        width: 40%;
    }

    .document-items-with-quantity .document-column-quantity {
        width: 14%;
    }

    .document-items-with-quantity .document-column-unit-price,
    .document-items-with-quantity .document-column-amount {
        width: 23%;
    }
}
</style>
