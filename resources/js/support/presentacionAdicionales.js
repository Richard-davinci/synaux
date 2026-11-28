// Las etiquetas de presentación distinguen el origen sin agregar palabras al nombre comercial guardado.
export const tipoAdicional = concepto => concepto.component_kind === 'shared' || concepto.shared_component_id ? 'Compartido' : 'Específico';
export const cantidadConNombre = (cantidad, singular, plural = singular + 's') => `${cantidad} ${Number(cantidad) === 1 ? singular : plural}`;
export const modosCobroAdicionales = [
    {value: 'heredado', label: 'Conservar cálculo actual'},
    {value: 'unico', label: 'Cargo único por servicio'},
    {value: 'acumulativo', label: 'Cargo acumulativo'},
    {value: 'cantidad', label: 'Por cantidad'},
];
