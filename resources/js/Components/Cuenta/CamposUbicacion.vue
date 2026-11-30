<script setup>
import {computed} from 'vue';
import FormField from '../UI/FormField.vue';

// La ubicación se edita tanto para el perfil como para el domicilio, con códigos de autocompletado separados.
const props = defineProps({
    errores: {type: Object, required: true},
    prefijo: {type: String, required: true},
    facturacion: Boolean,
});
const ubicacion = defineModel({type: Object, required: true});
const provincias = [
    'Buenos Aires', 'Ciudad Autónoma de Buenos Aires', 'Catamarca', 'Chaco', 'Chubut', 'Córdoba',
    'Corrientes', 'Entre Ríos', 'Formosa', 'Jujuy', 'La Pampa', 'La Rioja', 'Mendoza', 'Misiones',
    'Neuquén', 'Río Negro', 'Salta', 'San Juan', 'San Luis', 'Santa Cruz', 'Santa Fe',
    'Santiago del Estero', 'Tierra del Fuego', 'Tucumán',
];
const esArgentina = pais => pais?.trim().toLowerCase() === 'argentina';
const mostrarProvincias = computed(() => esArgentina(ubicacion.value.country));
const autocompletar = computed(() => props.facturacion ? 'section-facturacion billing' : 'section-ubicacion');
const error = campo => props.errores[props.prefijo + '.' + campo];

function cambiarPais(pais) {
    const eraArgentina = mostrarProvincias.value;
    ubicacion.value.country = pais;
    if ((eraArgentina && !mostrarProvincias.value)
        || (mostrarProvincias.value && !provincias.includes(ubicacion.value.region))) {
        ubicacion.value.region = '';
    }
}
</script>

<template>
    <!-- Argentina ofrece la lista de provincias. El resto admite la región que corresponda al domicilio. -->
    <FormField :autocomplete="autocompletar + ' country-name'" :error="error('country')" :model-value="ubicacion.country"
               label="País" maxlength="80" placeholder="Ej.: Argentina" @update:model-value="cambiarPais"/>
    <FormField v-if="mostrarProvincias" v-model="ubicacion.region" :error="error('region')" :options="provincias"
               label="Provincia" placeholder="Seleccioná una provincia" type="select"/>
    <FormField v-else v-model="ubicacion.region" :autocomplete="autocompletar + ' address-level1'"
               :error="error('region')" label="Provincia, estado o región" maxlength="80"/>
    <FormField v-model="ubicacion.city" :autocomplete="autocompletar + ' address-level2'" :error="error('city')"
               label="Localidad o ciudad" maxlength="80"/>
</template>
