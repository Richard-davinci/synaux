# Reglas del ciclo de proyecto

**Actualizado:** 1 de diciembre de 2026

**Propósito:** mantener en un solo lugar las reglas acordadas para pasar de una estimación al cierre de un proyecto.

Los diagramas describen el recorrido funcional. La tabla distingue lo que ya hace la aplicación de lo que queda por
completar. Cuando cambie una regla, actualizar primero esta referencia junto con la implementación correspondiente.

## Estados

- **Implementado:** la aplicación aplica la regla en el recorrido actual.
- **Parcial:** existe una parte del recorrido, pero falta completar el comportamiento acordado.
- **Pendiente:** todavía debe diseñarse o implementarse.

## Reglas acordadas y estado actual

| Etapa                           | Regla                                                                                                                                                                                                                | Estado                  |
|---------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------|
| Estimación y solicitud          | El cliente prepara una estimación y la envía a Gestión como solicitud. La estimación orientativa y el presupuesto formal son documentos y pasos distintos.                                                           | Implementado            |
| Revisión                        | Gestión revisa la solicitud antes de preparar el presupuesto formal.                                                                                                                                                 | Implementado            |
| Versiones de presupuesto        | Cada versión conserva sus propios importes y condiciones. Solo la versión vigente enviada puede aceptarse.                                                                                                           | Implementado            |
| Rechazo                         | El cliente debe indicar el motivo. La versión queda rechazada y el motivo se conserva para consulta.                                                                                                                 | Implementado            |
| Aceptación                      | Aceptar la versión vigente cierra la solicitud de origen y crea un único proyecto vinculado a esa versión aceptada.                                                                                                  | Implementado            |
| Pagos                           | El proyecto conserva el plan de pago de la versión aceptada. El cliente puede presentar comprobantes y Gestión puede confirmarlos u observarlos.                                                                     | Implementado            |
| Responsable interno             | Los presupuestos de Gestión crean el proyecto pendiente. Gestión asigna al responsable de ejecución; puede asignárselo a sí misma o elegir a un profesional interno activo.                                          | Implementado            |
| Equipo del proyecto             | Hay una persona de seguimiento, una responsable principal de ejecución y varios colaboradores internos activos. Gestión puede reasignar y desvincular; el historial conserva cada cambio.                            | Implementado, etapa 8.1 |
| Propuesta aceptada              | Si el presupuesto proviene de una propuesta aceptada, quien la presentó queda registrado como responsable inicial.                                                                                                   | Implementado            |
| Inicio                          | El proyecto no puede pasar a «En desarrollo» si falta responsable. Si el plan incluye seña, Gestión debe confirmarla antes del inicio.                                                                               | Implementado            |
| Checklist y avance              | Cada tarea puede quedar sin responsable o asignarse a un integrante activo. Cuando hay tareas, el porcentaje se calcula según las completadas. Un proyecto con tareas incompletas no puede marcarse como completado. | Implementado, etapa 8.2 |
| Prioridad y fecha límite        | Cada tarea tiene prioridad baja, media o alta; media es la predeterminada. La fecha límite es opcional. Una tarea vencida pendiente se destaca, pero puede completarse.                                              | Implementado, etapa 8.3 |
| Proyectos anteriores sin tareas | Conservan la actualización manual del avance; pendiente corresponde a 0 % y completado a 100 %.                                                                                                                      | Implementado            |
| Comunicación al cliente         | Las notas de avance y los próximos pasos registrados en el seguimiento son visibles para el cliente.                                                                                                                 | Implementado            |
| Notas internas                  | Gestión y el equipo activo consultan notas privadas; solo Gestión y el responsable principal publican actualizaciones para el cliente.                                                                                 | Implementado, etapa 8.4 |
| Entrega formal                   | Gestión o el responsable principal guardan borradores y presentan versiones inmutables con archivos privados y enlaces. El cliente ve solo las entregas presentadas de su proyecto.                                  | Implementado, etapa 8.5 |
| Revisión de la entrega           | Permitir aprobación del cliente o solicitud de correcciones y ordenar el cierre según las condiciones acordadas.                                                                                                      | Pendiente, etapa 8.6    |

## Recorrido desde la estimación hasta el inicio

### Asignación del equipo — implementado en etapa 8.1

En **Gestión → Proyectos → Equipo del proyecto**, Gestión puede reasignar el seguimiento a otra cuenta activa de
Gestión, asignar o cambiar al responsable principal y agregar, reasignar o desvincular colaboradores internos activos.
El mismo profesional no puede figurar a la vez como responsable principal y colaborador. Si se promueve a un colaborador
al puesto principal, se retira su vínculo secundario en la misma operación.

Solo hay un responsable principal por proyecto. Se puede dejar vacante mientras el proyecto está pendiente; una vez
iniciado debe reasignarse antes de retirarlo. Los colaboradores ven el alcance y el checklist del proyecto en su panel
profesional, pero no reciben acceso a presupuestos, pagos, datos comerciales ni permisos de Gestión. Gestión y el
responsable principal administran el checklist; cada colaborador solo cambia el estado de sus tareas propias. Los roles
globales permanecen iguales. Las altas, bajas y reasignaciones del equipo quedan en `proyecto_asignaciones`;
`proyecto_colaboradores` contiene únicamente vínculos activos y evita duplicados.

La migración incremental `2026_11_29_000200_equipos_de_proyecto` se aplicó en SQLite local después de una copia
verificada. PRY-4 LiliTech conservó su supervisor, responsable principal e historial. La seña y los demás requisitos
para pasar a «En desarrollo» no cambiaron.

### Asignación individual de tareas — implementada en etapa 8.2

Gestión y el responsable principal pueden crear tareas con o sin responsable, cambiar título, etapa o asignación, y
retirarlas del checklist. Solo se puede asignar a quien integra activamente el equipo del proyecto. Cada tarea tiene
como máximo un responsable. El colaborador consulta el checklist completo y, cuando el proyecto está en desarrollo, solo
puede completar o reabrir una tarea asignada a su cuenta. No puede editarla, eliminarla ni cambiar tareas ajenas.

Al desvincular o reemplazar a un colaborador, sus tareas pendientes quedan sin responsable. La misma regla se aplica al
responsable principal que deja el proyecto. Las tareas completas conservan su asignación histórica. Cada cambio de
responsable y los nombres visibles anteriores quedan en `project_task_assignments`; la eliminación del checklist es
lógica para conservar ese historial. Las tareas anteriores a esta etapa no reciben un responsable inventado. El
porcentaje de avance usa solo tareas visibles y conserva las condiciones previas de inicio y finalización.

### Prioridades y vencimientos — implementados en etapa 8.3

Gestión y el responsable principal pueden elegir prioridad **baja**, **media** o **alta** y una fecha límite opcional al
crear o editar una tarea. Las tareas anteriores reciben prioridad media y conservan sus responsables, estado y fecha de
finalización. La fecha civil se interpreta según Buenos Aires: una tarea está vencida cuando su plazo es anterior al día
actual y todavía está pendiente. El vencimiento no bloquea completarla.

La vista permite combinar filtros de responsable y estado con prioridad y vencimiento. También permite ordenar por
prioridad o por fecha más próxima; «Orden original» recupera la secuencia guardada sin reordenar registros. Al completar
se guarda automáticamente `completed_at` y la persona que realizó la acción; al reabrir se limpian esos campos del
estado vigente. El historial de avances del proyecto existente se mantiene. No cambian la fórmula de avance ni las
condiciones de inicio y cierre.

El checklist agrupa la persona responsable, la prioridad y el plazo debajo del título de cada tarea. Cuando hay menos
espacio, las acciones bajan debajo de esos datos y los formularios pasan a una columna. Los filtros cambian de
distribución según el ancho de la tarjeta.

El componente [ListaTareasProyecto.vue](../resources/js/Components/Projects/ListaTareasProyecto.vue) aplica los puntos
de corte con consultas de contenedor, ya que el detalle puede tener columnas laterales. La casilla nativa tiene un
tamaño local que prevalece sobre los estilos generales de los campos del panel.

### Comunicación del proyecto — implementada en etapa 8.4

Las publicaciones del seguimiento conservan autor, fecha, tipo y una instantánea del estado y avance. Las anteriores a esta etapa siguen siendo públicas. Gestión y el responsable principal pueden crear notas internas o actualizaciones para el cliente; los colaboradores activos pueden crear notas internas y consultar las publicaciones del equipo. Al desvincularse, pierden ese acceso. Los clientes consultan solo las actualizaciones públicas de sus proyectos; la consulta de base filtra las notas antes de construir las respuestas HTML o JSON. Una nota interna no modifica el último avance comunicado, los próximos pasos públicos ni genera un aviso para el cliente. Las publicaciones se muestran de la más reciente a la más antigua y se pueden filtrar por tipo. El registro no cambia el estado ni el porcentaje de avance.

### Entregas formales — implementadas en etapa 8.5

En **detalle del proyecto → Entregas**, Gestión y el responsable principal pueden crear varias entregas, editar sus borradores y presentarlas al cliente. Cada entrega tiene título, descripción, autor, fecha, enlaces HTTP/HTTPS y hasta diez adjuntos admitidos de 10 MB cada uno. Al presentar una versión, queda inmutable. Una revisión crea un borrador vinculado a la última versión presentada; la versión anterior y sus archivos permanecen disponibles. Las secuencias de entregas independientes empiezan en versión 1.

El cliente solo recibe entregas presentadas de sus proyectos; los colaboradores activos también ven únicamente las presentadas. Las descargas pasan por autorización del servidor y los archivos se guardan en el disco privado. Los borradores no aparecen en las respuestas del cliente. Presentar una entrega no cambia el estado ni el avance del proyecto. La aprobación del cliente y el pedido de correcciones quedan para la etapa 8.6.

```mermaid
flowchart TD
    A[Cliente prepara y envía una solicitud] --> B[Gestión revisa la solicitud]
    B --> C[Gestión prepara y envía una versión formal]
    C --> D{Decisión del cliente}
    D -->|Rechaza| E[Indica el motivo obligatorio]
    E --> F[La versión queda rechazada en el historial]
    F --> B
    D -->|Acepta| G[Se crea un proyecto pendiente, ligado a la versión aceptada]
    G --> H[Se crean los pagos definidos en esa versión]
    G --> I{¿Tiene responsable?}
    I -->|Presupuesto interno: todavía no| J[Gestión se asigna o elige a un profesional interno]
    I -->|Propuesta aceptada: sí| K[Quien presentó la propuesta queda asignado]
    J --> L{¿El plan incluye seña?}
    K --> L
    L -->|No| M[Puede iniciarse]
    L -->|Sí| N[Cliente presenta comprobante]
    N --> O[Gestión confirma la seña]
    O --> M
    M --> P[Proyecto en desarrollo]
```

### Preparación del presupuesto en Gestión — implementado

El asistente muestra el presupuesto junto al formulario en Cliente o Solicitud, Servicios y Condiciones. En celular, el
resumen de cada paso tiene el botón **Ver presupuesto** y **Cerrar** te devuelve al formulario con tus cambios.

Durante el alta y la edición, el asistente ocupa el espacio habitual del menú lateral y conserva el navbar superior. El
menú vuelve al salir. La vista previa muestra cliente y proveedor en dos columnas, apiladas cuando la hoja mide hasta
420 px.

La página recupera su contenedor centrado original, de hasta 1400 px en escritorio. Reparte el espacio 55/45 entre
formulario y hoja, descontando la separación. El documento conserva su diseño anterior con encabezado azul, subtotal,
IVA, total, plazos, condiciones y plan de pago; no tiene scroll interno. Las versiones emitidas y los PDF mantienen su
presentación anterior.

Podés guardar el borrador desde el pie del paso. En Condiciones, confirmá **Enviar presupuesto** para un pedido
existente o **Emitir presupuesto** para un destinatario externo. Luego podés descargar el PDF desde el detalle de la
versión. Los importes vacíos quedan por definir y los ceros ingresados expresamente se muestran como cero.

### Detalles del plan de pago

- El plan y las fechas o hitos se acuerdan en el presupuesto y quedan asociados a su versión.
- Si existe seña, el comprobante enviado no equivale a pago confirmado: Gestión debe revisarlo.
- El proyecto permanece pendiente hasta tener responsable y hasta confirmar la seña, cuando corresponda.
- El importe de la seña y el reparto del saldo deben leerse desde la versión aceptada; no recalcular ni cambiar las
  condiciones de un presupuesto aceptado.

## Seguimiento y cierre

```mermaid
flowchart TD
    A[Proyecto pendiente] --> B[Responsable asignado y condiciones de inicio cumplidas]
    B --> C[Proyecto en desarrollo]
    C --> D[Gestión o responsable actualiza tareas y próximos pasos]
    D --> E{¿Hay checklist?}
    E -->|Sí| F[El avance se deriva de las tareas completas]
    F --> G{¿Todas las tareas están completas?}
    G -->|No| D
    G -->|Sí| H[Se puede marcar como completado]
    E -->|No, proyecto anterior| I[El avance se informa manualmente]
    I --> J{¿Se informa 100 %?}
    J -->|No| D
    J -->|Sí| H
    H --> K[Proyecto completado en el estado actual]
    K -. Pendiente .-> L[Registrar entrega para revisión del cliente]
    L -. Pendiente .-> M[Registrar conformidad o correcciones]
    M -. Pendiente .-> N[Cerrar el proyecto según lo acordado]
```

La finalización técnica actual es el estado **Completado**. La entrega formal al cliente, su revisión y la conformidad
todavía no forman un flujo integrado; no deben darse por hechas al marcar el proyecto como completado.

## Cómo mantener este documento

1. Al acordar una regla nueva o cambiar una existente, actualizar la fila correspondiente y los diagramas afectados.
2. Marcarla como **Pendiente** hasta que esté implementada; luego pasarla a **Implementado** o **Parcial** según
   corresponda.
3. Registrar la fecha de actualización y el cambio de código relacionado en el historial de Git.
4. No presentar una regla pendiente como una capacidad ya disponible en la aplicación.

## Documentación relacionada

- [Roles y capacidades](roles-y-capacidades.md): acceso de Administración, Gestión, profesionales internos y clientes.

## Integridad económica del pedido

Las respuestas ocultas no generan cargos. Los seleccionados sin precio llevan a revisión con subtotal parcial. El tipo
de cliente se hereda a servicios adicionales. Cada snapshot conserva tarifa, moneda y CCL disponibles; no se recalcula
con el catálogo actual. El cargo único compartido se limita a cada servicio; cobrarlo una vez por solicitud requiere
decisión comercial. Ver [Motor](motor-de-estimacion.md).

## Valoración profesional de conceptos — 6.3

Un concepto intencionalmente a cotizar permite enviar el pedido con respuestas válidas, conservando unidades. Gestión
recibe el desglose persistido y lo consulta al preparar el presupuesto. Base y conceptos calculables se muestran como
subtotal parcial; el total se acuerda en el presupuesto formal. Precio sin configurar es un motivo diferente. Cambiar
modalidad después no reescribe snapshots ni condiciones aceptadas.

Implementación disponible; migración 000700 aplicada con autorización y verificada en SQLite local durante la etapa
6.3.1. Las reglas de aceptación, pagos, responsables y proyecto se conservan.

## Reglas económicas previas al presupuesto — etapa 6.4

Las estimaciones nuevas pueden incluir reglas AND/OR y adicionales porcentuales sobre su base, con las migraciones
000800 y 000900 ya aplicadas en SQLite local. Las solicitudes conservan reglas activadas, tasa, base e importes del
snapshot. Gestión puede consultar esa explicación y los conceptos por valorar; el presupuesto formal conserva su
valoración y versionado propios. No se modificaron aceptación, asignación, seña, pagos, avance ni cierre de proyectos.
