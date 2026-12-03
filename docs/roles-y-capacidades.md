# Roles y capacidades en synaux

**Actualizado:** 3 de diciembre de 2026

**Alcance:** permisos que existen hoy para la organización principal de synaux. Esta referencia describe el
comportamiento real de las rutas y validaciones, no permisos futuros.

## Vista rápida

```mermaid
flowchart LR
    A[Administrador] -->|Administración| B[Catálogo, tarifas, organización y equipo]
    A -->|Gestión| C[Solicitudes, presupuestos, proyectos, clientes y contactos]
    S[Supervisor] -->|Gestión| C
    P[Profesional interno] -->|Espacio profesional| D[Proyectos que tiene asignados]
    P -->|Perfil propio| E[Perfil, propuestas, invitaciones y portfolio]
    U[Cliente] -->|Mi espacio| F[Sus estimaciones, solicitudes, presupuestos y proyectos]
    C --> G[Clientes de la organización]
```

El administrador reúne dos ámbitos: **Administración** y **Gestión**. El supervisor tiene acceso a Gestión, pero no a
las opciones de configuración reservadas a Administración. El profesional interno ve los proyectos que tiene asignados y
trabaja con su propio perfil. El cliente consulta sus propios registros.

En las páginas públicas, las cuentas con acceso a áreas de trabajo entran desde el menú de la cuenta. Dentro de Gestión
y Administración, el navbar reemplaza los enlaces públicos por accesos directos a las áreas habilitadas y marca la
actual. El panel lateral contiene solo las secciones del área abierta; el menú de la cuenta conserva las acciones
personales. Para cuentas autenticadas con cambio de área habilitado (administradores), la cabecera agrega además el
lanzador rápido **Mis aplicaciones** (`WorkspaceLauncher.vue`), que agrupa los accesos a módulos de Gestión y
Administración con conteos por sección e indicador de ruta activa. Estos enlaces no modifican los permisos comprobados
por las rutas.

## Matriz de permisos

| Capacidad                                                            | Administrador | Supervisor | Profesional interno                              | Cliente            |
|----------------------------------------------------------------------|---------------|------------|--------------------------------------------------|--------------------|
| Editar servicios y categorías del catálogo                           | Sí            | No         | No                                               | No                 |
| Editar preguntas, opciones, componentes y reglas de estimación       | Sí            | No         | No                                               | No                 |
| Publicar versiones de tarifas y destacar servicios                   | Sí            | No         | No                                               | No                 |
| Consultar/importar referencias externas y revisar correspondencias   | Sí            | No         | No                                               | No                 |
| Editar datos de emisión y dominio del correo del equipo              | Sí            | No         | No                                               | No                 |
| Administrar miembros y roles del equipo                              | Sí            | No         | No                                               | No                 |
| Revisar solicitudes y preparar presupuestos                          | Sí            | Sí         | No                                               | No                 |
| Consultar cartera de clientes de synaux                              | Sí            | Sí         | No                                               | No                 |
| Gestionar proyectos y asignar seguimiento, ejecución y colaboradores | Sí            | Sí         | No                                               | No                 |
| Consultar alcance y checklist de un proyecto asignado                | Sí            | Sí         | Sí, como responsable o colaborador               | Solo sus proyectos |
| Crear, editar, asignar y eliminar tareas; definir prioridad y plazo  | Sí            | Sí         | Sí, solo responsable principal                   | No                 |
| Completar o reabrir una tarea propia                                 | Sí            | Sí         | Sí, responsable principal o colaborador asignado | No                 |
| Crear y consultar notas internas de un proyecto                      | Sí            | Sí         | Sí, si integra activamente el equipo              | No                 |
| Publicar actualizaciones visibles para el cliente                   | Sí            | Sí         | Sí, solo responsable principal                   | No                 |
| Consultar actualizaciones públicas de un proyecto propio            | Sí            | Sí         | Sí, si integra activamente el equipo              | Sí                 |
| Crear y presentar entregas; editar sus borradores                    | Sí            | Sí         | Sí, solo responsable principal                   | No                 |
| Consultar y descargar entregas presentadas                           | Sí            | Sí         | Sí, si integra activamente el equipo              | Solo sus proyectos |
| Revisar comprobantes de pago                                         | Sí            | Sí         | No                                               | No                 |
| Presentar comprobante de un pago propio                              | No            | No         | No                                               | Sí                 |
| Administrar trabajos del portfolio de synaux                         | Sí            | Sí         | No                                               | No                 |
| Gestionar consultas de contacto                                      | Sí            | Sí         | No                                               | No                 |
| Ver o modificar los datos propios y la contraseña                    | Sí            | Sí         | Sí                                               | Sí                 |

El acceso a cada registro privado se filtra por propiedad, emisión, membresía o asignación; tener el rol de
administrador no quita esas comprobaciones.

La etapa 8.1 agrega colaboradores internos sin cambiar su rol global. Pueden ver únicamente los proyectos en los que
mantienen un vínculo activo; un colaborador desvinculado pierde ese acceso. La etapa 8.2 permite a cada colaborador
completar o reabrir solo sus tareas asignadas, sin concederle edición del checklist, gestión de equipo, presupuestos ni
pagos. Gestión conserva un único responsable de seguimiento y uno principal de ejecución por proyecto. Las
reasignaciones y bajas permanecen en el historial; el equipo activo no se deriva de ese historial.

La etapa 8.3 permite a Gestión y al responsable principal cambiar prioridades y fechas límite. Los colaboradores siguen
pudiendo modificar solo el estado de sus tareas propias, incluso si están vencidas. Los filtros y el orden de la lista
no conceden permisos nuevos.

La etapa 8.4 distingue notas internas de comunicaciones públicas sin ampliar los roles globales. Los colaboradores solo pueden escribir notas internas mientras integran el proyecto; el responsable principal también puede publicar al cliente. El cliente no recibe notas internas en el detalle, los listados ni las respuestas JSON, y no puede publicar. Los registros anteriores mantienen su visibilidad pública.

La etapa 8.5 agrega entregas formales. Gestión y el responsable principal pueden guardar borradores, editarlos y presentar versiones; el cliente y los colaboradores activos solo consultan las versiones presentadas autorizadas. Los adjuntos permanecen privados y se descargan mediante una ruta protegida. Una entrega presentada no se edita: una modificación crea una nueva versión. Aún no existe aprobación ni solicitud de correcciones por parte del cliente.

Las referencias tarifarias de la etapa 7 requieren el permiso real de Administración, incluso para consultar el detalle
o previsualizar archivos. No son visibles para clientes, profesionales ni supervisores. Su importación conserva
versiones externas y no habilita cambios comerciales. La estructura nueva sigue pendiente de autorización en la base
local. Ver [guía de referencias](referencias-tarifarias-externas.md).

## Qué puede hacer el administrador

### 1. Configurar el catálogo y el estimador

Desde **Administración** puede:

- Crear, editar, activar o desactivar servicios y categorías.
- Configurar las preguntas del estimador, sus opciones, componentes y reglas de cálculo.
- Seleccionar hasta tres servicios destacados en Inicio.
- Eliminar un servicio o categoría solo cuando no tiene información asociada. El sistema impide borrar servicios usados
  por estimaciones, solicitudes, presupuestos, tarifas, perfiles, portfolio, componentes, preguntas, opciones o
  destacados; también impide borrar categorías que todavía tienen servicios.

### 2. Mantener los precios

- Cargar precios por tipo de cliente desde cada servicio y publicar versiones.
- Administrar identidades y precios compartidos desde Adicionales compartidos (6.2 migrada en SQLite local).
- Consultar y aplicar CCL de venta o ingresarlo manualmente en Cotización CCL.
- Cargar rangos cuando el importe varía y componentes adicionales cuando se activan por reglas del servicio.
- Consultar el equivalente en ARS calculado con el CCL guardado en esa versión.
- Ajustar precios publicando una versión nueva; las tarifas históricas no se reescriben.
- Conservar los importes históricos: una nueva tarifa no reescribe los cálculos o presupuestos anteriores.
- Activar una tarifa solo cuando están completos los importes requeridos por los servicios automáticos activos.

### 3. Administrar la organización

- Actualizar razón social, CUIT, correo, teléfono y domicilio usados como datos de emisión.
- Configurar el dominio de correo permitido para las cuentas del equipo.
- Consultar los nombres y roles de los integrantes en la tarjeta **Equipo** de la ficha.
- Los presupuestos emitidos conservan su propia copia de los datos de emisión.

### 4. Administrar el equipo

- Crear cuentas de equipo con nombre, correo corporativo y uno de estos roles: administrador, supervisor o profesional.
- Compartir un enlace de activación de un solo uso que vence a las 48 horas. Si se genera otro, el anterior deja de
  servir.
- Cambiar el rol de un miembro existente o quitarlo del equipo. El correo no se cambia desde la acción de rol.
- Usar el botón de flecha circular **Restablecer contraseña** en la columna **Acciones** y confirmar el correo de
  destino. La persona elige su nueva contraseña con un enlace de un solo uso que vence en 60 minutos. Mientras la
  cuenta está pendiente de activación, la acción disponible es compartir su enlace de activación.
- Consultar el listado del equipo por separado de la cartera de clientes.

Las tablas del panel alinean los botones de la columna **Acciones** a la derecha.

La persona recibe una cuenta pendiente de activación; el administrador no define ni conoce su contraseña personal. El
cliente no se agrega al equipo ni recibe un rol interno.

El POST `/admin/usuarios/{user}/restablecer-contrasena` comprueba el permiso administrativo y la pertenencia al
equipo de synaux. Usa el correo guardado y el broker de recuperación de Laravel con sus límites de reenvío. Con el
transporte `log` de desarrollo, el correo se registra localmente.

### 5. Usar Gestión

Además de Administración, el administrador puede:

- Revisar y cerrar solicitudes.
- Preparar y emitir presupuestos, y consultar sus versiones.
- Consultar clientes vinculados a la organización.
- Asignar responsables internos y dar seguimiento a proyectos.
- Mantener el portfolio y revisar consultas recibidas.
- Confirmar u observar comprobantes de pago.

## Límites y separación de responsabilidades

- **Gestión** es el trabajo diario. **Administración** cambia la configuración del negocio y del equipo.
- Un supervisor puede gestionar solicitudes, presupuestos y proyectos, pero no editar catálogo, tarifas, datos de
  emisión ni roles del equipo.
- Los clientes están en la cartera de **Gestión**, no en la lista de miembros de **Administración**.
- El profesional interno no puede asignarse proyectos ni consultar proyectos de otros: su acceso se limita a los que
  tiene asignados.
- Cada cuenta edita sus propios datos personales y contraseña. Los datos de synaux como empresa se editan en
  **Administración → Datos de la organización**.
- La aplicación actual opera sobre la organización principal de synaux. La configuración aislada para empresas externas
  es una ampliación futura, no una capacidad que se deba dar por disponible.

## Documentación relacionada

- [Guía de carga de servicios](guia-carga-de-servicios.md): procedimiento, campos y configuración del estimador.
- [Reglas del ciclo de proyecto](reglas-del-ciclo-de-proyecto.md): aceptación, pagos, asignación, inicio, checklist y
  cierre.
- [Etapa 2 · Plataforma de empresas y profesionales](etapa-dos-plataforma.md): alcance futuro de los muros, catálogos
  por proveedor y oportunidades.

## Estimación y permisos

El simulador requiere Administración y permite probar servicios sin publicar. El estimador comercial rechaza cuentas
internas: usar cuenta cliente de pruebas. Los compartidos y sus vínculos exigen Administración.
Ver [Motor](motor-de-estimacion.md) y [Guía del cliente](guia-del-cliente.md).

## Modalidad de precio — 6.3

Solo Administración puede decidir si un específico o compartido usa tarifario o cotización profesional. Cambiarla
publica otra versión económica. Gestión consulta conceptos y cantidades pendientes en la solicitud y origen del
presupuesto sin necesitar permiso administrativo para valorar el trabajo en el documento formal. El cliente ve el
subtotal parcial y envía el pedido con validaciones completas. No se cambiaron permisos de acceso al recorrido
comercial.

Desde el 29/11/2026, solo Administración puede desvincular, desactivar o eliminar preguntas y reglas de un servicio. El
simulador se abre desde las cuatro pestañas de la ficha y conserva las respuestas al cerrar el panel; el cálculo sigue
siendo manual y administrativo.

## Administración económica avanzada — etapa 6.4

Solo Administración guarda grupos AND/OR y configura tasas específicas o compartidas. El endpoint valida el servicio,
las preguntas propias o generales y las opciones activas; no se pueden modificar grupos de otro servicio cambiando IDs.
Gestión consulta el desglose histórico de solicitudes, incluidas las reglas que activaron conceptos y los porcentajes,
sin adquirir permisos de configuración. El cliente recibe la explicación comercial y el resultado del servidor. No se
habilitó a cuentas internas el recorrido reservado a clientes. 000800 y 000900 están aplicadas en SQLite local, sin
cambios de permisos; ver [registro operativo](aplicacion-migraciones-6-4.md).
