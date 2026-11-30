// La comparación usa fechas civiles de Buenos Aires; una fecha límite no depende de la hora del navegador.
export function hoyProyecto(ahora = new Date()) {
    const partes = Object.fromEntries(new Intl.DateTimeFormat('es-AR', {
        timeZone: 'America/Argentina/Buenos_Aires', year: 'numeric', month: '2-digit', day: '2-digit',
    }).formatToParts(ahora).map(parte => [parte.type, parte.value]));
    return `${partes.year}-${partes.month}-${partes.day}`;
}

export function tareaVencida(tarea, hoy = hoyProyecto()) {
    return !Boolean(tarea.completed) && Boolean(tarea.due_date) && tarea.due_date < hoy;
}

// El filtro y el orden se aplican a una copia: la secuencia original por ID permanece disponible.
export function organizarTareas(tareas, filtros = {}) {
    const {
        responsable = 'todos', estado = 'todos', prioridad = 'todas',
        vencimiento = 'todos', orden = 'original', usuarioId = null, hoy = hoyProyecto()
    } = filtros;
    const peso = {alta: 0, media: 1, baja: 2};
    return [...tareas].filter(tarea => {
        const coincideResponsable = responsable === 'todos'
            || (responsable === 'sin_asignar' && !tarea.assigned_to)
            || (responsable === 'propias' && usuarioId !== null && tarea.assigned_to != null
                && Number(tarea.assigned_to) === Number(usuarioId))
            || String(tarea.assigned_to) === responsable;
        const coincideEstado = estado === 'todos' || Boolean(tarea.completed) === (estado === 'completadas');
        const coincidePrioridad = prioridad === 'todas' || (tarea.priority || 'media') === prioridad;
        const coincideVencimiento = vencimiento === 'todos'
            || (vencimiento === 'vencidas' && tareaVencida(tarea, hoy))
            || (vencimiento === 'hoy' && !tarea.completed && tarea.due_date === hoy)
            || (vencimiento === 'proximas' && !tarea.completed && tarea.due_date > hoy)
            || (vencimiento === 'con_fecha' && Boolean(tarea.due_date))
            || (vencimiento === 'sin_fecha' && !tarea.due_date);
        return coincideResponsable && coincideEstado && coincidePrioridad && coincideVencimiento;
    }).sort((a, b) => {
        if (orden === 'prioridad') {
            const diferencia = (peso[a.priority || 'media'] ?? 1) - (peso[b.priority || 'media'] ?? 1);
            if (diferencia) return diferencia;
        }
        if (orden === 'fecha') {
            const diferencia = (a.due_date || '9999-12-31').localeCompare(b.due_date || '9999-12-31');
            if (diferencia) return diferencia;
        }
        return Number(a.id) - Number(b.id);
    });
}
