<script setup>
import {computed} from 'vue';
import {useForm} from '@inertiajs/vue3';
import B from '../../Components/UI/AppButton.vue';
import I from '../../Components/UI/AppIcon.vue';
import T from '../../Components/UI/PageTitle.vue';
import S from '../../Components/UI/StatusBadge.vue';
import RequestForm from '../../Components/Solicitudes/FormularioSolicitud.vue';
import AvisoDocumento from '../../Components/Documentos/AvisoDocumento.vue';
import DetalleDocumental from '../../Components/Documentos/DetalleDocumental.vue';
import HojaDocumento from '../../Components/Documentos/HojaDocumento.vue';
import RespuestasDocumento from '../../Components/Documentos/RespuestasDocumento.vue';
import {date} from '../../support/formatters';
import {useSubmit} from '../../support/useSubmit';

// La preparación guardada reusa el formulario; las solicitudes enviadas muestran su estado y respuestas.
const props = defineProps({data: {type: Object, required: true}});
const record = computed(() => props.data.selected ?? {});
const submit = useSubmit();
const stateForm = useForm({id: record.value.id, status: 'closed'});

// La vía pública usa propuestas cuando está habilitada. La privada consulta presupuestos de synaux.
const usaPropuestas = computed(() => record.value.visibility === 'public' && props.data.stageTwo);
const aviso = computed(() => {
    if (['closed', 'cancelled'].includes(record.value.status)) {
        return {titulo: 'Solicitud cerrada', texto: 'Podés seguir consultando los datos del pedido desde tu cuenta.'};
    }
    if (usaPropuestas.value) {
        return {titulo: 'Solicitud publicada', texto: 'Podés consultar las propuestas recibidas e invitar profesionales para tu proyecto.'};
    }
    if (record.value.reviewed_at) {
        return {titulo: 'Solicitud revisada', texto: 'Consultá tus presupuestos para ver si ya hay una versión disponible.'};
    }
    return {titulo: 'Solicitud enviada', texto: 'synaux revisará tu pedido y preparará un presupuesto con el alcance, el importe y los plazos.'};
});

function closeRequest() {
    submit(stateForm, 'estado-solicitud');
}
</script>

<template>
    <section :class="{'pagina-documental': record.status !== 'draft'}" class="page shell workspace-view detalle-solicitud">
        <template v-if="record.status === 'draft'">
            <T :title="record.title" description="Esta preparación sigue en Estimaciones. Completá o revisá los datos y enviála cuando esté lista."
               eyebrow="Preparación guardada"/>
            <RequestForm :data="data"/>
        </template>
        <template v-else>
            <T :title="record.title">
                <S :status="record.status" request/>
            </T>
            <AvisoDocumento :texto="aviso.texto" :titulo="aviso.titulo"/>
            <DetalleDocumental>
                <HojaDocumento :identificacion="'SOL-' + record.id" class="documento-solicitud" tipo="Solicitud">
                    <template #fechas>
                        <span><I name="clock"/>Enviada el {{ date(record.created_at) }}</span>
                        <span>{{ record.reviewed_at ? 'Revisada el ' + date(record.reviewed_at) : 'Pendiente de revisión' }}</span>
                    </template>
                    <div class="document-content">
                        <h2 class="document-title">{{ record.title }}</h2>
                        <p v-if="record.description" class="preserve-lines solicitud-descripcion">{{ record.description }}</p>
                        <div class="document-parties">
                            <section v-if="record.contact">
                                <h3><I name="user"/>Contacto del pedido</h3>
                                <div class="party-content">
                                    <strong>{{ record.contact.company || record.contact.name }}</strong>
                                    <p v-if="record.contact.company && record.contact.name">{{ record.contact.name }}</p>
                                    <p v-if="record.contact.cuit">CUIT {{ record.contact.cuit }}</p>
                                    <p v-for="campo in ['email', 'phone', 'address']" :key="campo">{{ record.contact[campo] }}</p>
                                </div>
                            </section>
                            <section>
                                <h3><I name="folder"/>Servicio solicitado</h3>
                                <div class="party-content">
                                    <strong>{{ record.service_name }}</strong>
                                    <p>Visibilidad · {{ record.visibility === 'public' ? 'Pública' : 'Privada' }}</p>
                                </div>
                            </section>
                        </div>
                        <RespuestasDocumento :respuestas="record.answers"/>
                        <section v-if="record.additional_services?.length" class="solicitud-adicionales">
                            <h3 class="document-section-title"><I name="file"/>Servicios adicionales</h3>
                            <article v-for="item in record.additional_services" :key="item.service_id">
                                <h4>{{ item.name }} × {{ item.quantity }}</h4>
                                <p v-if="item.notes" class="preserve-lines">{{ item.notes }}</p>
                                <RespuestasDocumento :respuestas="item.answers" titulo=""/>
                            </article>
                        </section>
                    </div>
                </HojaDocumento>
                <template #lateral>
                    <v-card class="card">
                        <h2>¿Qué sigue?</h2>
                        <div class="button-stack">
                            <template v-if="usaPropuestas">
                                <B href="/cliente/propuestas" variant="secondary">Ver propuestas</B>
                                <B href="/profesionales" variant="ghost">Buscar profesionales</B>
                            </template>
                            <B v-else href="/cliente/presupuestos" variant="secondary">Consultar presupuestos</B>
                        </div>
                    </v-card>
                    <v-card v-if="record.status === 'open'" class="card">
                        <h2>Gestionar solicitud</h2>
                        <p>Podés cerrarla si ya no necesitás continuar con el pedido.</p>
                        <div class="button-stack">
                            <B :disabled="stateForm.processing" variant="secondary" @click="closeRequest">Cerrar solicitud</B>
                        </div>
                    </v-card>
                </template>
            </DetalleDocumental>
        </template>
    </section>
</template>

<style scoped>
/* La descripción y los adicionales respetan el ancho de la hoja. */
.solicitud-descripcion, .solicitud-adicionales {
    overflow-wrap: anywhere;
}

.solicitud-descripcion {
    margin: 0 0 18px;
}

.solicitud-adicionales {
    margin-top: 20px;
}

.solicitud-adicionales article {
    padding: 12px;
    border: 1px solid #1f6f7f26;
    border-radius: 8px;
}

.solicitud-adicionales article + article {
    margin-top: 10px;
}

.solicitud-adicionales h4, .solicitud-adicionales p {
    margin: 0;
}

.solicitud-adicionales h4 + p {
    margin-top: 6px;
}

@container (max-width: 420px) {
    .documento-solicitud .document-parties {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
