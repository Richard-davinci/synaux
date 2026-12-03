# Roadmap de synaux

Actualizado: 3 de diciembre de 2026.

## Contraste de superficies y desglose en Subtotal — 02/12/2026

Las tarjetas de servicios adicionales y los bloques de Cliente/Proveedor quedan blancos sobre el fondo claro, con sus
sombras para separarlos. En el documento, cada servicio adicional queda como encabezado descriptivo; el precio base y
los conceptos pasan a filas con sus importes en la columna Subtotal. Compilación Vite y sintaxis PHP correctas; revisión
visual pendiente para el usuario. Commit de implementación `b3dae53`.

## Jerarquía de tarjetas y totales de estimación — 02/12/2026

Se reforzó la elevación de servicios adicionales y pasos pendientes; los adicionales muestran un número para distinguir
cada fila. La cabecera de la tabla usa el fondo turquesa de Cliente/Proveedor. El título preliminar toma el nombre del
servicio hasta que se ingrese el nombre del proyecto. Subtotal/Total usan rótulos breves y se muestra la cotización CCL
aplicada. Compilación Vite correcta; revisión visual pendiente para el usuario.
Commit de implementación `c0c48fb`.

## Ajustes finales de la estimación — 02/12/2026

La tabla de la estimación ahora rotula «Subtotal». Se aumentó la escala del rótulo y texto de la descripción del servicio,
así como «Preferencias de importes» y sus controles. Cliente y proveedor muestran iconos junto a nombre, CUIT, correo,
teléfono y domicilio; la marca se normaliza a «synaux» en minúscula. Compilación Vite correcta; revisión visual pendiente
para el usuario.

Commit de implementación `0fa0551`.

## Descripción y alcance por servicio — 02/12/2026

El formulario rotula el resumen como «Descripción del servicio». La tabla de la estimación muestra la descripción del
catálogo bajo cada servicio, titula la columna «Total» y usa «Total» en el recuadro azul cuando hay conceptos conocidos
pendientes. El editor formal conserva la descripción del catálogo como base y agrega «Alcance adicional» editable por
concepto, con instantánea versionada. Compilación Vite y sintaxis PHP correctas; revisión visual pendiente para el
usuario. Migración local aplicada. Commit de implementación `391b4bf`.

## Lectura de avisos y selección de servicio — 02/12/2026

Se recuperó el borde de contraste y una sombra sutil en los estados de la estimación. El selector dejó de mostrar la
cantidad de servicios disponibles y presenta la descripción breve debajo del servicio elegido, incluidos servicios
adicionales y estimaciones guardadas. Compilación Vite correcta; revisión visual pendiente para el usuario.

## Preferencias y detalle de la estimación — 02/12/2026

Los controles de moneda muestran solo Pesos/Dólares y los de IVA Con IVA/Sin IVA. Se reforzó con el turquesa de marca
el fondo y el tilde de la opción de cliente seleccionada. Los estados de la estimación usan chips planos. El documento
destaca el encabezado de la tabla y muestra cada servicio con su importe, dejando «Subtotal conocido» en el resumen
general. Compilación Vite correcta; revisión visual pendiente para el usuario. Documentación funcional y técnica
actualizada. Commit de implementación `b8cfa57`.

## Contraste y jerarquía del documento — 02/12/2026

Cliente y Proveedor tienen encabezados turquesa con texto blanco, contenido más oscuro y sombras más visibles. La
identificación pasa a **Estimación · Vista previa**; Detalle de servicios y cabeceras de tabla quedan en negrita. Se
redujo el espacio del pie. Compilación Vite correcta; revisión visual pendiente para el usuario. Documentación funcional
y técnica actualizada. Commit de implementación `d8e0d45`.

## Profundidad y bordes en estimación y presupuesto — 02/12/2026

Se quitaron marcos decorativos del formulario, del indicador de pasos y de la hoja de estimación/presupuesto; las
superficies principales usan sombras suaves. Cliente y proveedor se realzan sin contornos dobles. El detalle mantiene
solo líneas horizontales de tabla y separaciones mínimas en los importes. Compilación Vite correcta; revisión visual
pendiente para el usuario. Documentación funcional y técnica actualizada. Commit de implementación `0658739`.

## Acciones compactas en servicios adicionales — 02/12/2026

Editar, ocultar y quitar se muestran como botones de ícono para despejar la fila; cada uno mantiene su título accesible y
texto al pasar el cursor. Compilación Vite correcta; revisión visual pendiente para el usuario. Documentación funcional
y técnica actualizada. Commit de implementación `97db247`.

## Solicitud pública: preguntas y adicionales — 02/12/2026

Se unificaron tipografía y altura mínima de dos líneas para los rótulos de preguntas; «Elegí los servicios» y
«Servicios adicionales» comparten acento turquesa. El adicional separa precio/estado de las acciones, destaca
«Agregar servicio», confirma «Quitar» con el nombre y valida campos obligatorios antes de aplicar. «Limpiar» usa
SweetAlert y vuelve a la solicitud nueva. Compilación Vite y sintaxis PHP correctas; revisión visual pendiente para el
usuario. Guía funcional y documentación técnica actualizadas. Commit de implementación `cb03ae3`.

## Elevación pareja para las tarjetas de cliente — 02/12/2026

Las tres tarjetas de Particular, PyME y Empresa usan `elevation-4`; el fondo turquesa y el tilde siguen marcando la
selección. Sin bordes. Compilación Vite correcta; revisión visual pendiente para el usuario. Documentación técnica
actualizada. Commit de implementación `5be28e6`.

## Bordes y elevación de las tarjetas de cliente — 02/12/2026

Se quitaron los bordes de las tarjetas internas de Particular, PyME y Empresa. La opción seleccionada usa `elevation-8`
de Vuetify junto con el fondo turquesa. Compilación Vite correcta; revisión visual pendiente para el usuario.
Documentación técnica actualizada. Commit de implementación `6a5691a`.

## Elevación del segmento seleccionado — 02/12/2026

La tarjeta activa de Particular, PyME o Empresa se eleva 2 px y suma una sombra sutil con transición breve, para hacer
visible cuál segmento determina la referencia de precio. Compilación Vite correcta; revisión visual pendiente para el
usuario. Documentación técnica actualizada. Commit de implementación `a6390db`.

## Separación entre preferencias y preguntas — 02/12/2026

Las preferencias de moneda e IVA conservan su título local junto a las tarjetas de tipo de cliente. Se agregó espacio
vertical antes de las preguntas para distinguir la configuración global de importes de las secciones del servicio.
Compilación Vite correcta; revisión visual pendiente para el usuario. Documentación técnica actualizada. Commit de
implementación `6e6560c`.

## Preferencias de moneda e IVA — 02/12/2026

Moneda e IVA se agrupan localmente debajo de las tarjetas de tipo de cliente, bajo **Preferencias de importes**. Los controles comparten una franja responsive y siguen actualizando las tarjetas, los adicionales y el resumen. Compilación Vite correcta; revisión visual pendiente para el usuario. Commit `5ba62a3`.

## Jerarquía visual de secciones y preguntas — 02/12/2026

En público, los títulos de sección tienen un acento turquesa y más jerarquía, con separación vertical ajustada. En Administración, las secciones indican cuántas preguntas contienen; las opciones y sus adicionales se muestran en etiquetas secundarias y se reduce el peso tipográfico de la primera columna. Compilación Vite correcta; validación visual pendiente para el usuario. Commit `5e923f6`.

## Secciones para las preguntas del servicio — 02/12/2026

Se agregó `estimator_questions.category`, editable como **Sección del formulario** en Administración. Las listas administrativas y el formulario público agrupan preguntas con el mismo título, conservan su orden y muestran las no clasificadas aparte. La migración asignó categorías a las preguntas actuales de Landing y Tienda Online: alcance/revisiones e identidad visual; plataforma/catálogo, pagos/integraciones y diseño/marca. Los seeders conservan las secciones en las instalaciones nuevas. Migración aplicada a SQLite local y datos verificados; compilación Vite y sintaxis PHP correctas. Validación visual pendiente. Commit `15ccb01`.

## Ajustes de panel y acciones pendientes — 02/12/2026

El panel lateral de Gestión, incluida Administración, usa 270 px; se unificó la cabecera de las tablas del panel y se quitó «Revisar etapa 2» de Configuración de referencia. Compilación Vite correcta. Verificación visual pendiente para el usuario. La lista de revisión de Gestión quedó actualizada. Commit de código `b391851`.

## Distribución y cantidad inicial de preguntas públicas — 02/12/2026

Las preguntas breves usan dos columnas, los campos de texto libre ocupan todo el ancho y en móvil se apilan. Las preguntas numéricas vinculadas a un adicional muestran 0 como placeholder y permiten ese valor, que no agrega unidades al cálculo; otras preguntas numéricas conservan mínimo 1. Compilación Vite y sintaxis PHP correctas. Validación visual pendiente para el usuario. Documentación funcional actualizada. Commit `4aa0c59`.

## Lectura de la tabla de adicionales — 02/12/2026

Se oculta la descripción que repite el nombre del adicional, se separan visualmente precio/modalidad y uso, y los conteos muestran solo vinculaciones existentes. Las columnas tienen anchos definidos y la tabla puede desplazarse dentro de su contenedor en pantallas estrechas. Compilación Vite correcta; validación visual pendiente para el usuario. Documentación funcional actualizada. Commit `a028758`.

## Tabla de adicionales del servicio — 02/12/2026

La lista de adicionales, incluido «Comparación de productos», usa la tabla y el patrón de acciones de Preguntas de este servicio. Cada fila permite vista previa y edición; el menú ofrece reutilizar, activar o desactivar y eliminar para conceptos locales, y administrar o desvincular adicionales compartidos. Las dependencias siguen protegiendo la desvinculación. Sintaxis PHP y compilación Vite correctas; validación visual pendiente. Commit `c825767`.

## Reactivar preguntas desde el menú — 02/12/2026

El menú de acciones alterna Desactivar y Activar según el estado de la pregunta. El endpoint admite reactivación y conserva el alcance global o por servicio; la confirmación explica dónde volverá a estar disponible. Sintaxis PHP y compilación Vite correctas. Commit `843b971`.

## Acciones de preguntas y profundidad del panel — 02/12/2026

La tabla de preguntas deja visibles Vista previa y Editar, y agrupa Reutilizar, Desvincular, Desactivar y Eliminar en el menú de tres puntos. La vista previa ahora muestra metadatos y opciones con tratamiento de formulario. Administración, Gestión y Mi espacio comparten un fondo degradado tenue y elevación del panel lateral. Compilación Vite correcta; revisión visual pendiente para el usuario. Commit `c2ee45e`.

## Selector de fecha del equipo — 02/12/2026

El filtro por fecha de alta reutiliza `CampoFecha.vue`, el calendario común ya usado en presupuestos y proyectos. Se retiró el campo de fecha nativo para que formato y selector sean consistentes y el cambio futuro se centralice en un componente. Compilación Vite correcta; validación visual pendiente. Commit `cb`.

## Compartir enlace desde Equipo — 02/12/2026

La acción de compartir del listado genera el enlace pendiente y abre directamente el selector nativo del sistema mediante Web Share API. Se quitó la tarjeta intermedia con el campo del vínculo y los botones duplicados; si el navegador no ofrece compartir, se copia el enlace y se informa el resultado. Compilación Vite correcta; revisión visual queda a cargo del usuario. Commit `08266dd`.

## Enlaces de activación de equipo — 02/12/2026

Las rutas GET y POST de activación usan el token de un solo uso y ya no exigen que el navegador tenga una sesión cerrada. Esto permite abrir el enlace compartido desde el mismo navegador del administrador. Verificado que la ruta no incluye middleware `guest`, el endpoint local responde y el token indicado sigue vigente. Sintaxis PHP correcta. Commit `a83cde1`.

## Confirmación de baja de equipo — 02/12/2026

El botón Eliminar del listado usa SweetAlert2 con identificación de la cuenta, explicación de la baja irreversible y manejo de bloqueos del servidor. La compilación Vite pasó; las pruebas visuales quedan pendientes para el usuario. Commit `27175d2`.

## Revisión de Administración — 02/12/2026

Implementados los ajustes acordados para catálogo, simulador, configuración de servicios, categorías, cotización CCL,
organización y equipo. Los destacados se muestran como chips; la vista previa del servicio incluye precios y preguntas;
el simulador usa el modal común y presenta sus acciones en el pie. Preguntas y reglas, incluidas las económicas combinadas,
se presentan en tablas con sus acciones. Se agregaron filtros y validaciones al equipo, protecciones para eliminar servicios,
categorías, miembros y adicionales, y se corrigieron los enlaces de activación. La lista completa está en la [revisión de
Administración](Revisi%C3%B3n/revisi%C3%B3n%20de%20administraci%C3%B3n.md). Compilación Vite y sintaxis PHP correctas;
validación visual pendiente para el usuario. Commit `6821528`.

## Encabezado del catálogo de Administración — 02/12/2026

Implementado. Se quitó «Revisar etapa 2» del encabezado de `CatalogList.vue` en `/admin/servicios` y se regeneraron los recursos de Vite del servidor local. La recarga en Brave confirmó que el encabezado muestra **Nuevo servicio** y que **Destacados del Inicio** sigue disponible debajo. Pasaron las siete pruebas de Catálogo y acceso a la etapa 2. El recorrido está en la [guía de carga de servicios](guia-carga-de-servicios.md#2-crear-la-ficha-del-servicio).

## Auditoría del tablero — 02/12/2026

Se contrastó la instantánea de tablero del 17/11 con el checkout local `c895a8a`. Categorías, administración de usuarios y entregas versionadas avanzaron desde entonces; revisión/aprobación de entregas sigue pendiente. La ejecución actual registró 16 fallas PHP y 9 fallas frontend. README específico, CI y validación de despliegue siguen pendientes. El detalle, las prioridades y el límite entre código implementado y funcionalidad validada están en la [auditoría del tablero](auditoria-tablero-2026-12-02.md), documentada en el commit `60f7727`. El [texto completo actualizado](tablero-synaux-actualizado-2026-12-02.txt) conserva la estructura original y las casillas. El checkout estaba cinco commits por delante de `origin/main` al iniciar la revisión; Trello y GitHub no fueron modificados.

## Validación del segmento y vista de seguimiento — 01/12/2026

Implementado. El estimador exige elegir Particular, PyME o Empresa para avanzar y el servidor rechaza el cálculo
confirmado si falta la respuesta; la vista previa sigue admitiendo respuestas incompletas. En Gestión, el detalle de
seguimiento comparte la tipografía y escala del panel y ya no muestra el botón **Volver a proyectos**. Compilación Vite
correcta; verificación visual pendiente.

## Moneda e IVA en las estimaciones — 01/12/2026

Implementado. Las referencias, vistas previas y estimaciones guardadas permiten alternar entre pesos y dólares cuando
hay una cotización CCL disponible, y muestran una sola moneda por vez. Se quitaron las segundas líneas de importe
equivalente. La estimación aclara que no incluye IVA y que se define en el presupuesto formal. Los presupuestos formales
conservan el selector de IVA y su tasa editable. Documentación funcional y técnica actualizada. Compilación Vite correcta;
verificación visual pendiente.

## IVA en el editor de presupuestos — 01/12/2026

Implementado. Desde el primer paso, Gestión puede elegir con un selector compacto **Con IVA / Sin IVA**. Los
presupuestos nuevos parten del 21 % editable; al quitar el IVA se guarda tasa cero y al reactivarlo se restaura la última
tasa elegida. Al editar se respeta la tasa persistida. La vista previa y el documento formal usan esa misma tasa; la
estimación orientativa sigue sin IVA. Documentado en la [guía del cliente](guia-del-cliente.md#solicitud-y-presupuesto--implementado)
y el [motor de estimación](motor-de-estimacion.md#desglose-orientativo-e-impuestos-29112026). Compilación Vite correcta.

## Portfolio y servicios adicionales — 01/12/2026

Implementado. Se quitó la acción «Hablemos de tu proyecto» del detalle del portfolio. El formulario de solicitud agrega
**Aplicar** al pie del adicional desplegado para plegarlo conservando los datos, y **Cancelar** para quitarlo como la
acción Quitar. Los botones quedan agrupados a la izquierda, con **Cancelar** primero y **Aplicar** al lado. Compilación
Vite correcta.

## Contacto y estados de pasos — 01/12/2026

Implementado. Correo, teléfono y domicilio quedan alineados en filas compactas. En el indicador de los asistentes, los
pasos completados son verdes, el actual azul y los pendientes grises; se aplica tanto a la solicitud y el presupuesto
como al estimador. La compilación Vite pasó; verificación visual en navegador pendiente.

## Encuadre de la galería del portfolio — 01/12/2026

Implementado. Las miniaturas conservan sus columnas y contenedores 4:3; la imagen se ajusta completa dentro del marco,
sin recortes. Documentado en la [guía del cliente](guia-del-cliente.md#portfolio-nosotros-y-contacto--implementado).
Compilación Vite correcta.

## Portfolio, Nosotros y Contacto — 01/12/2026

Implementado. El detalle del portfolio usa breadcrumb; la ficha de servicio extiende condiciones a todo el ancho. La
página Nosotros explica disciplinas y etapas de trabajo. Contacto alinea el icono con el encabezado y muestra los datos
comerciales existentes de la organización sin publicar campos vacíos. La página lee esos datos desde
`Organizacion::principal()` y expone únicamente correo, teléfono y domicilio. Compilación Vite correcta; la revisión
visual en navegador queda pendiente.

## Símbolo en las pestañas del navegador — 01/12/2026

Implementado. Todas las páginas de la aplicación enlazan `public/favicon.svg`, una copia exacta del símbolo de marca
(SHA-256 coincidente con el original). La compilación Vite y `php artisan view:cache` pasaron; el servidor local devuelve
el SVG con estado 200 y tipo `image/svg+xml`. Revisión visual del icono en navegador pendiente porque este entorno no
expone una pestaña local.

## Ficha pública del servicio — 01/12/2026

Implementado. La ficha presenta una única descripción junto al título, usando la completa cuando existe y el resumen
como alternativa. El acceso al catálogo se muestra como breadcrumb. En escritorio, la columna izquierda agrupa
prestaciones incluidas y no incluidas; la derecha agrupa precio y condiciones. Si faltan prestaciones, el precio usa el
ancho completo. En móvil, el precio aparece primero. La categoría queda sobre el título sin ícono. Documentación
funcional actualizada en [guía del cliente](guia-del-cliente.md#detalle-público-de-un-servicio--01122026).
Compilación Vite correcta; verificación visual pendiente.

## Presentación de presupuestos — 01/12/2026

Implementado. La vista previa del editor y el detalle de Gestión y Cliente usan la misma hoja, marco y resumen de
importes. La muestra pública conserva la variante compacta. El PDF adopta el membrete, la paleta y las secciones de
la hoja web con paginación A4. Ver [presentación común](motor-de-estimacion.md#presentación-común-del-documento).

Verificados en Edge el detalle y la vista previa a 320, 390 y 1440 px. Se inspeccionó la salida A4 de un presupuesto
emitido, un borrador y un documento de varias páginas. Pasaron la compilación Vite y 39 pruebas PHP de los recorridos,
las descargas y los pagos.

## Detalles documentales y menú de Precios — 01/12/2026

Implementado. Los detalles de solicitud enviada y estimación guardada comparten el membrete, el marco y el panel
lateral del presupuesto. La estimación muestra sus importes y respuestas guardados. El menú de Administración
oculta temporalmente Referencias tarifarias. La ruta directa mantiene su permiso administrativo.

Pasaron la compilación Vite y 56 pruebas PHP de solicitudes, estimaciones, presupuestos, proyectos e importación.
Se verificaron en Edge los tres detalles a 320, 390 y 1440 px, la estimación parcial, las acciones y el menú.
La suite general de frontend conserva las cuatro fallas previas del estimador.

## Separadores de la tarjeta Equipo — 01/12/2026

Implementado. En **Datos de la organización**, el encabezado de Equipo aporta el primer separador y las filas
siguientes agregan un borde entre integrantes. Compilación Vite y 11 pruebas de perfil y directorio correctas.
Separadores verificados en Edge a 390 y 1440 px.

## Restablecimiento de contraseña en el ABM de equipo — 01/12/2026

Implementado. Administración puede solicitar un enlace de recuperación por cada miembro activo desde el listado de
Equipo. La ruta exige el permiso administrativo y usa el correo guardado. El enlace sigue el flujo de recuperación
existente de Laravel. Ver [Administrar el equipo](roles-y-capacidades.md#4-administrar-el-equipo).

Pasaron ocho pruebas de directorio e ingreso (374 aserciones) y la compilación de Vite. En Edge, con una base
aislada, se verificaron la confirmación en escritorio y móvil, la restricción de reenvío, la entrega al transporte
`log` y el ingreso con la nueva contraseña. Implementación en el commit `8d1a5ca`. En **Acciones**, el
restablecimiento reutiliza el botón de ícono de la tabla, con una flecha circular y ayuda accesible. Las tablas del
panel comparten la alineación a la derecha de los grupos de botones. El ajuste visual se comprobó en Edge en Equipo,
Clientes, Servicios, Categorías, Adicionales y Solicitudes.

## Ajuste del checklist del proyecto — 01/12/2026

Implementado. Las casillas recuperan su tamaño, los títulos aprovechan el ancho de cada fila y los filtros y
formularios se adaptan al contenedor. El [ciclo de proyecto](reglas-del-ciclo-de-proyecto.md) describe la distribución.

La compilación Vite, ocho pruebas de formularios y filtros y cuatro pruebas PHP de tareas y permisos pasaron. La
pantalla compilada se verificó en Edge con datos de prueba entre 320 y 1920 px, incluidos títulos largos, filtros,
edición e historial. El conjunto completo de pruebas de frontend conserva cuatro fallas del estimador, reproducidas
en la revisión anterior. Implementación en el commit `847bc81`.

## Etapa 8.5 — Entregas formales — 30/11/2026

Implementado: múltiples entregas por proyecto; borradores editables por Gestión y responsable principal; presentación inmutable; versiones vinculadas con historial y archivos conservados; enlaces y archivos privados con validación y autorización de descarga. El cliente y los colaboradores activos solo ven entregas presentadas. No cambia el estado, los pagos ni el avance del proyecto. La aprobación y los pedidos de corrección quedan pendientes para 8.6.

Migración incremental `2026_11_30_000100_entregas_de_proyecto` probada en copia aislada y aplicada a SQLite local después del respaldo consistente `Z:/Proyectos/respaldos-synaux/2026-11-30_antes-entregas-85/database.sqlite`. Integridad correcta y recuentos anteriores conservados: un proyecto y dos versiones de presupuesto; sin entregas precargadas. Catorce pruebas relacionadas (620 aserciones) y compilación correctas. Verificación visual pendiente por indicación del usuario. Commit `880616f`. Checklist: [x] código; [x] pruebas automatizadas; [ ] verificación visual manual; [x] documentación funcional y técnica; [x] roadmap; [x] commit registrado.

## Etapa 8.4 — Comunicación del proyecto — 29/11/2026

Implementado: notas internas del equipo y actualizaciones visibles para el cliente en el seguimiento existente. Gestión y el responsable principal pueden publicar ambos tipos; los colaboradores activos solo notas internas. El cliente recibe exclusivamente las actualizaciones públicas de sus proyectos, filtradas en el servidor también para respuestas JSON. El historial muestra autor, fecha, tipo y un filtro por publicación; las actualizaciones anteriores conservan visibilidad pública. Migración incremental `2026_11_29_000500_tipo_publicaciones_proyecto` aplicada en SQLite local tras el respaldo verificado `Z:/Proyectos/respaldos-synaux/2026-11-29_antes-notas-84/database.sqlite`. La copia aislada confirmó que un registro anterior conserva `client_update`. Integridad y relaciones correctas; no se tocaron estados, tareas, presupuestos ni pagos. Catorce pruebas específicas (639 aserciones), una prueba de compatibilidad adicional (75 aserciones) y compilación correctas. Verificación visual manual pendiente por indicación del usuario.

## Ajuste de distribución de la landing — 29/11/2026

La portada `/` usa el contenedor fluido del layout y columnas de Vuetify para el contenido principal. Sus secciones
comparten márgenes laterales y separación vertical; los fondos alternados y la trama del pie siguen ocupando todo el
ancho. No cambian textos, recursos ni recorridos. Compilación Vite correcta; revisión visual a cargo del usuario.

## Etapa 8.3 — Prioridades y fechas límite — 29/11/2026

Implementado: prioridades baja, media y alta (media predeterminada), fecha límite opcional, marca de tareas vencidas
pendientes, filtros por prioridad y vencimiento, y orden por prioridad o fecha con retorno al orden original. Gestión y
responsable principal pueden editar esos campos; colaboradores conservan exclusivamente el cambio de estado de tareas
propias. El vencimiento no bloquea completar. Se reutiliza `completed_at` y el historial de avance existente. Sin
entregas, avisos nuevos ni notas internas.

Migración incremental `2026_11_29_000400_prioridad_y_vencimiento_tareas` aplicada en SQLite local después de verificar
el respaldo `Z:/Proyectos/respaldos-synaux/2026-11-29_antes-tareas-83/database.sqlite`. La migración se probó en una
copia con una tarea ilustrativa anterior: conservó responsable y finalización, agregó prioridad media y dejó el plazo
vacío. Integridad y relaciones correctas; LiliTech conserva proyecto, presupuestos y pagos. Verificación visual manual
pendiente por instrucción del usuario.

Verificaciones específicas: 12 pruebas PHP (415 aserciones), tres pruebas del orden y filtros, y compilación Vite
correctas. Implementación: `52ff037`.

## Etapa 8.2 — Asignación individual de tareas — 29/11/2026

Implementado: una persona responsable opcional por tarea, seleccionada entre integrantes activos del proyecto. Gestión y
responsable principal administran el checklist; colaboradores cambian únicamente el estado de sus tareas propias.
Filtros por responsable y estado, identificación de tareas propias y sin asignar, foto privada cuando existe. Las bajas
del equipo liberan tareas pendientes y conservan un registro por cambio de asignación. Las tareas eliminadas se retiran
del checklist sin borrar el historial. El avance, la seña y el inicio mantienen sus reglas. Prioridades y vencimientos,
pendientes en ese cierre, se incorporaron en 8.3; entregas y avisos nuevos siguen pendientes.

Migraciones incrementales `2026_11_29_000300_asignar_tareas_de_proyecto` y
`2026_11_29_000301_conservar_nombres_responsables_de_tareas`, probadas en copia aislada y aplicadas en SQLite local.
Respaldo previo verificado: `Z:/Proyectos/respaldos-synaux/2026-11-29_antes-tareas-82/database.sqlite`. Integridad
correcta y cero relaciones rotas; LiliTech conserva proyecto pendiente, responsables, dos pagos y dos versiones de
presupuesto. No tenía tareas previas; cualquier tarea existente en otras bases queda sin responsable inicial. Once
pruebas específicas de proyectos y avisos (387 aserciones) y compilación Vite correctas. Verificación visual manual
pendiente por indicación del usuario.

## Etapa 8.1 — Equipo del proyecto — 29/11/2026

Implementado: una persona de seguimiento, una responsable principal de ejecución y varios colaboradores internos activos
por proyecto. Gestión puede agregar, reasignar y desvincular con validación de pertenencia y sin duplicados. El
historial anterior se conserva y registra los nuevos movimientos. Los colaboradores reciben acceso limitado al alcance y
al checklist; no pueden modificar tareas, presupuestos, pagos ni roles globales. Las reglas de seña e inicio permanecen
iguales.

La migración incremental `2026_11_29_000200_equipos_de_proyecto` se probó sobre una copia aislada y se aplicó a SQLite
local. Respaldo: `Z:/Proyectos/respaldos-synaux/2026-11-29_antes-equipo-81/database.sqlite`. Integridad correcta, sin
infracciones de claves foráneas ni cambios en los registros previos de LiliTech, presupuestos, pagos y estimaciones.
Cinco pruebas específicas de proyectos y la compilación Vite aprobaron. Revisión visual manual pendiente por indicación
del usuario. La asignación individual de tareas, pendiente en ese cierre, se completó en 8.2.

La configuración completa del catálogo se posterga como tarea comercial posterior; no forma parte de esta etapa.

## Caso demostrativo LiliTech — 29/11/2026

Implementado en la SQLite local: nuevo servicio publicado de tienda online con tres segmentos USD, nueve adicionales
específicos, vínculo al logotipo compartido, 11 preguntas propias y un recorrido de estimación → solicitud → presupuesto
rechazado por cambio → versión aceptada → proyecto pendiente. Seeder transaccional e idempotente; tarifa nueva 20, sin
alterar precios previos ni snapshots históricos. Ver [configuración y registros](casos/lilitech.md). Verificación
técnica aislada y local: USD 1.135/1.085, dos obligaciones pendientes de USD 542,50, integridad correcta y repetición
sin duplicados. Sin pruebas visuales por indicación del usuario.

## Altura ajustable en alcance del servicio — 29/11/2026

Implementado: los cuatro campos largos de Información y alcance admiten redimensionado vertical manual. `FormField.vue`
conserva el crecimiento automático en los demás formularios y lo desactiva solo al recibir `alturaAjustable`. Sin
migraciones ni cambios de datos. Prueba frontend específica aprobada; revisión visual manual pendiente.

## Alineación de migas del panel — 29/11/2026

Implementado: las migas generadas por el layout privado se ubican dentro del mismo `v-container fluid` que el título y
el contenido. En Gestión y las demás áreas privadas comparten el margen responsive de 16/24 px, en lugar de centrarse en
un ancho máximo de 1180 px. Las fichas que dibujan sus propias migas conservan su disposición. Sin cambios de rutas,
permisos ni datos. Compilación verificada; revisión visual manual pendiente.

## Selector Sí/No compacto — 29/11/2026

Implementado: los radios compartidos del simulador administrativo y el estimador del cliente tienen un control de 16 px
dentro de opciones de 40 px de alto. El estilo global de inputs ya no agranda estas opciones; los identificadores y la
selección no cambian. El editor de presupuestos formales no presenta preguntas Sí/No; conserva su interruptor de IVA.
Sin cambios económicos ni migraciones. Verificación visual manual pendiente.

## Simulador administrativo en una columna — 29/11/2026

Implementado: **Preguntas y respuestas** y **Resultado y desglose** se presentan en una sola columna en todos los
anchos. No cambia el cálculo, los permisos, la persistencia ni el tratamiento de precios orientativos. Documentación
funcional y técnica actualizada; sin migraciones. Compilación Vite aprobada; se mantiene el aviso de tamaño del chunk
principal (518,54 kB). Verificación visual en navegador pendiente.

## Ajustes globales en curso — 29/11/2026

Implementado: el layout público y privado aplica un único `v-container fluid` con `px-4 px-md-6`. Las páginas
principales toman el ancho disponible sin un segundo margen horizontal; el espacio del menú lateral se conserva cuando
está visible. El documento de estimación y el simulador distinguen subtotal, IVA pendiente y total orientativo sin IVA,
con equivalencia USD/ARS basada en el CCL recibido; 14 pruebas frontend específicas aprobadas. Preguntas y reglas tienen
acciones protegidas; el simulador se abre en un panel temporal desde las cuatro pestañas. 33 pruebas PHP relacionadas
aprobadas. La revisión visual queda a cargo del usuario según su instrucción.

Commits: `0593001` (contenedor), `f671e0a` (desglose económico) y `cb00761` (administración y panel). Se publicaron en
`origin/main` por autorización expresa del usuario.

La migración `2026_11_29_000100_desvinculaciones_preguntas_servicio` se aplicó a SQLite local tras un respaldo
consistente en `Z:/Proyectos/respaldos-synaux/2026-11-29_antes-desvinculacion-preguntas/database.sqlite`. Integridad y
claves foráneas correctas; los hashes y cantidades de servicios, preguntas, reglas, tarifas, estimaciones, solicitudes y
presupuestos coincidieron antes y después. No se ejecutaron seeders sobre la base de trabajo. Pendiente: revisión visual
manual del usuario, sin capturas automatizadas.

## Activación local autorizada — 28/11/2026

La autorización posterior al commit 5dd17de permitió aplicar exclusivamente 001000 e importar el JSON inicial en la
SQLite local. **001000 aplicada, lote 35; una importación, 62 servicios externos y 186 referencias, sin duplicados.** Se
repitió la importación para comprobar idempotencia y no se agregaron registros. Se conservaron 182 observadas, tres
convertidas y una confirmada, y 62 precios por segmento.

Respaldo consistente verificado: `Z:/Proyectos/respaldos-synaux/2026-11-28_203659_antes-001000/database.sqlite`.
Integridad correcta, cero violaciones FK y comparación exacta de las 56 tablas previas, excepto la incorporación
esperada al historial de migraciones: ningún cambio de precios comerciales ni snapshots. Se detuvieron los dos
servidores mientras se respaldaba y habilitaba el módulo; posteriormente se restauraron 8010 y 8011. No se ejecutaron
seeders, suite completa, cambios visuales ni funciones nuevas. Solo verificaciones de respaldo, migración, importación,
idempotencia, conservación y disponibilidad HTTP.

[Evidencia operativa](capturas/etapa-7/activacion-local.json). Este registro actualiza el estado pendiente documentado
durante la implementación original. Permanecen pendientes la evaluación de fuentes automáticas, CSV/otras conversiones y
revisión de unidades/alcances de futuras fuentes; etapa 8 no iniciada. No se hizo push.

## Alcance académico

La primera etapa de la tesis abarca la operación de synaux: catálogo, categorías, equipo, estimación, solicitud,
presupuesto, pagos y seguimiento. La [segunda etapa académica](etapa-dos-plataforma.md) planifica multiempresa y muros;
no equivale a la numeración técnica siguiente. Existen pantallas de referencia del marketplace que no constituyen una
plataforma multiempresa finalizada.

## Etapas técnicas del motor

| Etapa                                                | Estado / commit de referencia                                                                                                                                                                      |
|------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| 1. Identidad estable del tipo de cliente y base      | Implementada, `3b3beed`.                                                                                                                                                                           |
| 2. Integridad de adicionales e historial económico   | Implementada, `104deaf`.                                                                                                                                                                           |
| 3. Organización del editor y asociaciones económicas | Implementada, `201edab`.                                                                                                                                                                           |
| 3.1. Estabilización                                  | Implementada, `bc59b23`.                                                                                                                                                                           |
| 4. Simulador administrativo                          | Implementada, `98ea8c7`.                                                                                                                                                                           |
| 4.1. Correcciones visuales y selector múltiple       | Implementada, `44a3087`, `f3733b4`; ajuste posterior `a8350d0`.                                                                                                                                    |
| 5. Estimación dinámica cliente                       | Implementada, `fae57c9`.                                                                                                                                                                           |
| 6.1. Preguntas condicionales y Sí/No                 | Implementada, `e3c1994`. Migración 000500 aplicada en base local con respaldo y comparación de datos.                                                                                              |
| 6.2. Adicionales compartidos                         | Implementada, eaa970d. Migración 000600 aplicada y comparada en SQLite local, lote 31.                                                                                                             |
| 6.3. Conceptos a cotizar                             | Implementada, `c5d059f`. Migración 000700 aplicada con autorización en 6.3.1, lote 32.                                                                                                             |
| 6.3.1. Correcciones UI/UX y estabilización           | Implementada y verificada. Ver [informe](informe-etapa-6-3-1.md); commit de cierre identificable por su título.                                                                                    |
| 6.4. Reglas combinadas y porcentajes                 | Implementada y verificada; bloque A `9355339`, cierre B identificable en el informe. Migraciones 000800/000900 aplicadas con autorización en lotes 33/34; respaldo verificado.                     |
| 7. Referencias tarifarias externas                   | Implementada y verificada en entorno aislado. Migración 001000 aplicada en lote 35 e importación inicial autorizada completada: 62 servicios / 186 referencias. Ver [informe](informe-etapa-7.md). |
| 8.1. Equipo del proyecto                             | Implementada, `580ebdd`.                                                                                                                                                                           |
| 8.2. Asignación individual de tareas                 | Implementada, `4dd2daa`.                                                                                                                                                                           |
| 8.3. Prioridades y fechas límite                     | Implementada, `52ff037`.                                                                                                                                                                           |
| 8.4. Notas internas y comunicación                    | Implementada, `f35313f` y cierre de permisos `a4d6ef8`.                                                                                                                                          |

Los hashes anteriores son referencias de entregas, no una autorización para aplicar migraciones pendientes.

## Referencia al cierre de 6.2

Antes de 6.2: **124 pruebas aprobadas y 3 fallas conocidas**, 3542 aserciones. Después: **138 aprobadas y las mismas 3
fallas**, 3648 aserciones, incluidas 14 pruebas nuevas de compartidos. Compilación Vite correcta. La comparación
conserva los nombres y causas de los tres fallos; no se infiere ausencia de regresiones solo por el total.

Fallos preexistentes de `TariffImportTest` al cerrar 6.2; resueltos posteriormente en etapa 7:

- `test_import_creates_a_version_with_provenance_and_is_idempotent`: la configuración específica requerida por el
  importador no está preparada en su fixture.
- `test_network_failure_keeps_the_current_tariff`: comando `synaux:tarifario` inexistente.
- `test_only_admin_can_import_and_invalid_currency_conversion_is_rejected`: ruta `/admin/tarifario/importar` inexistente
  (404 frente a 403 esperado).

Las pruebas nuevas cubren identidad, precio único central por versión, múltiples servicios, modos, Sí/No y condición,
sin precio/cero, snapshots, aislamiento, selección múltiple, edición de base, permisos, dependencias y consistencia
simulador/motor. Ver [Informe 6.2](informe-etapa-6-2.md).

Revisión visual realizada con fixtures y cuentas aisladas en `http://127.0.0.1:8010/`, 1440 px y 375 px: central,
vínculos, chips vacíos/múltiples, simulador y cliente. Sin desbordamiento horizontal en las mediciones guardadas. El
servidor se restauró luego a la base de trabajo. Capturas en [el informe](informe-etapa-6-2.md#capturas).

## Migraciones y operación

- 000500 de condiciones: aplicada, lote 30, SQLite local 3.39.2. Respaldo
  `database/backups/synaux-before-stage61-migration-2026-11-28.sqlite`, privado/local y fuera del commit. Comparación
  previa/posterior conservó registros y relaciones.
- `2026_11_28_000600_compartir_adicionales_entre_servicios.php`: aplicada en base de trabajo al iniciar 6.3 (lote 31).
  Probada en SQLite nueva y copia aislada de la base real: integridad correcta, cero violaciones FK y ningún cambio en
  registros previos.
- La aplicación admite el esquema anterior mientras espera autorización: conserva específicos y muestra el estado
  pendiente de compartidos.
- La rama MySQL de la migración está escrita con Schema Builder; no se verificó contra un servidor MySQL. El motor real
  del proyecto es SQLite.

Antes de aplicar 000600: detener escrituras, confirmar ruta y motor, crear respaldo consistente, comprobar integridad y
registrar estado/conteos. Aplicar exclusivamente la migración autorizada, comparar datos e integridad y reiniciar. La
recuperación operativa preferida es restaurar el respaldo comprobado con todos los escritores detenidos; un rollback de
estructura después de usar compartidos requiere evaluar previamente esas relaciones e historial. No se ejecutó rollback
sobre la base de trabajo.

## Deuda y decisiones pendientes

- Importador externo reemplazado en etapa 7 por referencias independientes; 001000 e importación inicial aplicadas con
  autorización; referencia 62/186 verificada. Integraciones remotas automáticas pendientes.
- Decidir si un compartido admite cargo único **por solicitud**, además de por servicio. Mantener comportamiento actual
  hasta decisión comercial.
- Entrega formal, revisión/conformidad del cliente y separación de notas
  internas: [reglas del proyecto](reglas-del-ciclo-de-proyecto.md).
- Migraciones 000500, 000600 y 000700 aplicadas y verificadas en SQLite local; no quedan pendientes de estas tres
  etapas.
- Cotización intencional incorporada en 6.3; reglas económicas combinadas y porcentajes implementados en 6.4, con
  migraciones aplicadas en SQLite local. Multiempresa sigue pendiente.
- Resoluciones intermedias y catálogo central grande verificados en 6.3.1: 375/768/1024/1440 px y 34 conceptos aislados.

## Checklist permanente de cierre

- [x] Código implementado para la etapa 6.3.1.
- [x] Pruebas automatizadas y comparación con línea base.
- [x] Verificación visual con datos aislados.
- [x] Documentación funcional actualizada.
- [x] Documentación técnica actualizada.
- [x] Roadmap actualizado.
- [x] Commit registrado: el commit que incorpora esta actualización, identificable en Git.
- [x] Aplicación autorizada de 000600, respaldo, comparación y verificación.
- [x] Aplicación autorizada de 000700, respaldo, comparación exacta de datos, integridad y servidor restaurado.
- [x] Aprobación para desarrollar etapa 6.4, sin autorizar sus migraciones en la base de trabajo.
- [x] Autorización y aplicación de 000800/000900, respaldo e integridad verificados el 28/11/2026.
- [x] Aprobación para implementar etapa 7 y verificarla en un entorno aislado.
- [x] Autorización, respaldo verificado, aplicación de 001000 e importación inicial en trabajo.

Una implementación con documentación desactualizada no se considera cerrada. Índice en [README](README.md).

## Actualización de etapa 6.3

152 pruebas aprobadas, 3750 aserciones y las mismas tres fallas conocidas de TariffImportTest. Se agregaron 14 pruebas
(102 aserciones); los nombres y causas de los fallos del importador se mantienen. Compilación correcta.

000600 aplicada a SQLite local con respaldo database/backups/synaux-before-stage62-migration-2026-11-28.sqlite,
integridad correcta, sin cambios de registros/importes previos ni violaciones FK. 000700 probada en SQLite aislado y
copia de la base real: ningún cambio en tablas previas, integridad correcta. Ese era el estado de la entrega 6.3;
aplicada posteriormente con autorización en 6.3.1. Mientras falte el esquema nuevo en otra instalación, la aplicación
conserva modalidad tarifario.

Revisión visual realizada en 8010 con base y cuentas aisladas: creación y edición, selector, simulador, cliente, Gestión
y preparación del presupuesto; 375/1440 px sin desbordamiento horizontal ni errores JavaScript observados.
Ver [Informe 6.3](informe-etapa-6-3.md). El cargo único sigue siendo por servicio.

## Cierre de etapa 6.3.1

- **153 pruebas aprobadas, 3761 aserciones y las mismas tres fallas del importador**; referencia anterior: 152
  aprobadas, 3750 aserciones. Una prueba nueva (11 aserciones) protege las dos opciones e IDs de Sí/No. Se compararon
  nombres y causas, sin fallos nuevos observados.
- Compilación y `git diff --check` correctos.
- 000700 aplicada en lote 32. Respaldo local `database/backups/synaux-before-stage63-migration-2026-11-28.sqlite`;
  integridad correcta, cero violaciones FK y comparación exacta sin cambios en tablas previas.
- Catálogo compartido con búsqueda, filtros, paginación y detalle de dependencias; modales compactos, subtotal separado,
  cliente sin duplicación simultánea de documento y presupuesto sin ceros ficticios.
- 40 capturas de QA aislada en 8010; sin desbordamiento horizontal de página ni errores JavaScript observados. Servidor
  devuelto a la base de trabajo, HTTP 200.
- No se modificaron precios reales, snapshots, importador ni motor económico. Ese era el estado al cerrar 6.3.1; 6.4 fue
  autorizada posteriormente.
- Commit de cierre: `fix: estabilizar interfaces y controles de etapa 6.3.1` (incluye este documento).

[Informe detallado, archivos y evidencias](informe-etapa-6-3-1.md).

## Cierre de etapa 6.4

Bloques A y B implementados. Referencia abdf2c9: 153 aprobadas, tres fallas conocidas, 3761 aserciones. Resultado final:
**183 aprobadas, las mismas tres fallas y 3882 aserciones**. Se agregaron 30 pruebas y 121 aserciones. Comparación por
nombre de los 156 casos originales: 153 siguen aprobados, los tres fallos mantienen causa, ninguno falta y no hay nuevas
regresiones observadas.

40 capturas en 375/768/1024/1440 px, con base aislada en 8010. Se verificaron creación/edición, AND/OR, tasas
específicas/compartidas, selección múltiple, reinicio, simulación, cliente y Gestión. La QA detectó y corrigió la
inicialización previa incorrecta de respuestas múltiples del simulador. Compilación y diff --check correctos.

000800 (reglas_combinadas/condiciones_regla) y 000900 (tipo_importe/porcentaje versionados) verificadas en SQLite en
memoria y copia consistente de la base real: 54 tablas previas conservadas, integridad correcta y cero violaciones FK.
**Estado al cierre de implementación:** no aplicadas todavía. Aplicadas posteriormente con autorización; ver el registro
operativo enlazado debajo. El servidor volvió a su base local; las diferencias posteriores se limitan a sessions por uso
normal, sin cambios comerciales.

Commit de bloque A: 9355339. Commit de cierre B: **feat: incorporar adicionales porcentuales versionados**, que incluye
la documentación final. No se hizo push ni se inició etapa 7. Ver [informe 6.4](informe-etapa-6-4.md).

## Aplicación local de 000800/000900 — 28/11/2026

Autorizada por el usuario después de aprobar 9355339 y c916fcc. Respaldo completo del proyecto (28.293 archivos, 153.3
MiB) y copia SQLite independiente, ambos verificados antes de migrar. Se compararon las 54 tablas previas, sin
diferencias de filas o columnas anteriores; integridad correcta y cero violaciones FK. 000800 aplicada en lote 33 y
000900 en lote 34. No se crearon reglas ni precios de prueba en la base real.

Servidores locales restaurados (8010 y 8011, HTTP 200), configuraciones administrativas nuevas disponibles y 30 pruebas
del módulo aprobadas (121 aserciones) en SQLite aislada. La etapa 7 sigue sin iniciar. No se hizo
push. [Ubicación del respaldo y recuperación](aplicacion-migraciones-6-4.md).

## Etapa 7 — referencias externas

Implementada con archivos locales JSON, previsualización y confirmación administrativa, idempotencia, historial
independiente, listado/filtros/paginación, procedencia y correspondencias revisadas a servicios o adicionales propios.
Ninguna importación escribe precios comerciales ni crea servicios publicados. La fuente inicial conserva exactamente 62
servicios y 186 referencias: 182 observadas USD, tres originales ARS con equivalentes aproximados y una confirmación del
usuario. No se inventaron vigencias ni descripciones.

La comparación por nombre de los 186 casos de c916fcc conserva los 183 aprobados y resuelve los tres fallos de
TariffImportTest, sin casos faltantes ni regresiones observadas. Se agregaron 25 pruebas; resultado: **211 aprobadas,
4262 aserciones**. Los comandos/endpoints obsoletos quedaron explícitamente retirados, conservando pruebas de permisos,
fallos de fuente, procedencia e idempotencia.

001000 fue probada en SQLite nueva y copia de trabajo: 56 tablas previas intactas, integridad correcta y cero
violaciones FK. **La base de trabajo no tiene la migración nueva ni referencias cargadas.** 000800/000900 ya estaban
aplicadas y respaldadas mediante la operación registrada en 06e8803; no se ejecutaron nuevamente.

Capturas y verificaciones responsive en 375/768/1024/1440 px, con datos aislados en 8010. Documentación
funcional/técnica y archivo original actualizados; ver [informe y checklist](informe-etapa-7.md). Commit de
implementación: el que incorpora este informe, identificado por su título en Git. No se hizo push ni se inició etapa 8.

Pendientes: revisar nuevas fuentes y sus unidades/alcances antes de importar; evaluar integraciones automáticas en una
etapa posterior. 001000 y la carga inicial ya se completaron con autorización. Las etapas técnicas no modifican el
alcance académico descrito en [etapa dos](etapa-dos-plataforma.md).

## Avisos administrativos de precios pendientes — 28/11/2026

Implementado el indicador reactivo junto a Editar precios y la orientación al crear conceptos sin precio. Se reutilizan
StatusBadge y las notificaciones existentes. Se excluyen cotización profesional/inactivos y se reconocen cero explícito,
porcentuales y precios compartidos. Sin migraciones ni cambios del motor o datos de trabajo.

Verificación específica: 13 pruebas de ServiceConfigurationTest (97 aserciones), cuatro pruebas frontend de
conteo/reactividad y compilación Vite aprobadas. No se repitió la suite completa ni se efectuó una nueva revisión visual
con cuentas; se conserva el componente de advertencia existente. Documentación funcional actualizada en la guía de
carga. Commit: **fix: advertir conceptos sin precio vigente en servicios**. Sin push; etapa 8 no iniciada.

- [x] Código y pruebas específicas.
- [x] Documentación funcional/técnica y roadmap actualizados.
- [x] Commit registrado para este ajuste.
- [ ] Integraciones automáticas de referencias y funcionalidades de etapa 8: pendientes de alcance/autorización.

## Baja de conceptos específicos — 28/11/2026

Implementada la acción Eliminar en Precios y adicionales, reutilizando SweetAlert2 y el endpoint de bajas del catálogo.
Permiso administrativo y pertenencia al servicio obligatorios. Borrado definitivo de conceptos sin uso/precios;
metadatos vacíos se retiran en la misma transacción. Relaciones activas o inactivas, porcentajes, importes históricos e
instantáneas bloquean la baja sin modificar el historial. Compartidos conservan Desvincular. Sin migraciones ni cambios
del motor; no se eliminó ningún concepto de la base de trabajo durante la implementación.

Verificación: pruebas específicas de ServiceConfigurationTest y CatalogAdministrationTest, compilación Vite y diff
--check. No se repite la suite completa. Documentación funcional/técnica actualizada en la guía y este registro. Commit:
**feat: permitir eliminar conceptos especificos sin uso**. No se hizo push ni se inició etapa 8.

## Visibilidad al ingresar al editor — 28/11/2026

Reubicado el control único «Mostrar en el catálogo» debajo de la descripción y antes de las pestañas. Mantiene su
asociación al formulario de Información y alcance y el guardado existente. Sin cambios en permisos, motor o base de
trabajo. Compilación y cinco pruebas de CatalogAdministrationTest aprobadas (150 aserciones); diff --check correcto.
Documentación funcional actualizada. Commit: **ui: mostrar visibilidad del servicio antes de las pestanas**. Sin push ni
inicio de etapa 8.

## Documento único del asistente de solicitud — 28/11/2026

Reemplazado el bloque «Tu estimación» por DocumentoPresupuesto en modo estimación, directamente visible en los tres
pasos. Retirado el componente desplegable que solo utilizaba este asistente y la apertura móvil mediante panel. Se
presenta el desglose de la respuesta existente del servidor, sin duplicar importes ni modificar usePreciosSolicitud,
cálculo, guardado o envío. Documento lateral en escritorio e integrado en móvil. Documentación funcional actualizada en
la guía del cliente.

Verificación: cinco pruebas frontend nuevas del documento aprobadas, ocho pruebas funcionales de
RecorridoSolicitudTest/RecorridoEtapaUnoTest aprobadas (377 aserciones), compilación y diff --check correctos. En las
cinco pruebas frontend anteriores de calculoPreciosSolicitud, cuatro pasan y una falla: «suma principal y adicionales
del mismo segmento y se actualiza al quitar o cambiar cantidades» (esperado 1.861.880; obtenido 1.352.720). Se reprodujo
el mismo fallo con los archivos originales de HEAD, en una carpeta temporal, antes de este ajuste; queda pendiente
revisar esa prueba en un alcance separado, sin cambiar aquí la lógica económica ni sus expectativas. No se ejecutó la
suite completa ni se modificaron datos reales.

Commit: **ui: mostrar documento unico en el asistente de solicitud**. Sin push; etapa 8 no iniciada.

## Proveedor y documento sin scroll interno — 28/11/2026

Completada la identidad comercial del proveedor en el documento de solicitud mediante una lista explícita de campos de
la organización. CUIT visible también en modo estimación. Se conserva el emisor guardado de presupuestos formales; no se
modifican snapshots, datos económicos, guardado ni envío. Retirada la altura máxima y el desplazamiento interno del
documento.

Verificación: seis pruebas frontend del documento y nueve del recorrido aprobadas (386 aserciones PHP), compilación y
diff --check correctos. Comprobación del DOM en 375/1440 px: un documento, overflow vertical visible y altura igual al
contenido, sin scroll interno. La base de trabajo solo se consultó mediante el recorrido público; fixtures automatizados
en SQLite aislada. Documentación funcional/técnica actualizada. Commit: **fix: completar proveedor y quitar scroll
interno de la estimacion**. Sin push ni inicio de etapa 8.

## Unificación de pies del asistente — 28/11/2026

Retirada la caja aislada de reinicio/borrador: acciones agrupadas dentro del formulario, conservando eventos,
condiciones y confirmación. Referencias y avisos integrados mediante un slot opcional en el pie existente del documento;
los presupuestos sin ese slot conservan su presentación. Sin cambios de cálculo, guardado, envío o datos comerciales.

Verificación: siete pruebas frontend del documento, nueve del recorrido (386 aserciones PHP), compilación y diff --check
aprobados. DOM en 375/1440 px: una zona de acciones, un pie del documento, cero cajas de borrador separadas y sin
desbordamiento horizontal. Documentación funcional/técnica actualizada. Commit: **ui: unificar pies de acciones y
documento de estimacion**. Sin push ni inicio de etapa 8.

## Documento común y reinicio outlined — 28/11/2026

Implementado DocumentoEstimacion.vue como única presentación para el asistente y el simulador. Estado/respuestas debajo
del encabezado; jerarquía tipográfica del total/subtotal, moneda y ARS/CCL; pie breve; altura natural sin scroll
interno. Reutiliza DocumentoPresupuesto y StatusBadge. ReiniciarEstimacion usa AppButton secundario outlined y AppIcon
de reinicio, con confirmación y posición intactas. Simulador conserva su cálculo manual y aviso de resultado
desactualizado; adaptador visual sin modificaciones económicas. Responsive por viewport y espacio disponible.

Verificación: 11 pruebas frontend del documento, adaptador y botón; 19 funcionales de simulador/recorrido (464
aserciones PHP); compilación y diff --check aprobados. Vista pública con respuestas ilustrativas interceptadas en el
navegador, 375/768/1024/1440 px: sin errores JavaScript ni desbordamientos, sin scroll interno y botón outlined con
icono. El intento de usar una sesión QA anterior fue rechazado por el control automático; no se utilizó esa sesión. El
administrador se comprobó mediante el adaptador/componente compartido renderizado y sus pruebas funcionales, sin una
nueva sesión autenticada visual. No se modificaron datos comerciales, motor, migraciones ni lógica de envío. La falla
frontend de cálculo documentada anteriormente sigue fuera de alcance; no se repitió la suite completa.

Documentación funcional/técnica actualizada. Commit: **ui: unificar documento de estimacion y destacar importes**. Sin
push ni inicio de etapa 8.

## Asistentes económicos integrados — 28/11/2026

**Implementado.** Estimador, simulador y Gestión comparten la distribución de formulario y documento. Gestión reemplaza
el panel fijo con scroll propio por la hoja integrada debajo del indicador de pasos. En pantallas angostas, el resumen
abre un diálogo fullscreen y devuelve el foco a su botón al cerrar. Los renglones de las estimaciones guardadas se leen
de su instantánea. Los datos comerciales de ambas estimaciones se toman de la organización.

Verificación en Chromium con una SQLite aislada a 375, 768, 1024 y 1440 px según el recorrido. Se comprobaron los pasos,
la conservación de campos, el desplazamiento del diálogo, el cálculo automático y manual, el borrador de Gestión, su
emisión y la descarga del PDF. Laravel aprobó 218 pruebas (4312 aserciones). Frontend aprobó 24 de 25, incluidas las 12
pruebas de presentación. Sigue pendiente la falla previa de `calculoPreciosSolicitud.test.mjs` detallada arriba.
Compilación y `git diff --check` correctos.

Sin migraciones para este bloque. Documentación actualizada
en [guía del cliente](guia-del-cliente.md), [carga de servicios](guia-carga-de-servicios.md), [reglas del ciclo](reglas-del-ciclo-de-proyecto.md)
y [motor de estimación](motor-de-estimacion.md). Commit: **ui: integrar estimaciones y presupuestos en sus asistentes**.

## Navbar de ancho completo — 29/11/2026

Ajuste CSS limitado a SiteHeader.vue: retirado el centrado efectivo producido por el padding dependiente de 1180 px;
ancho 100 %, máximo sin restricción, marca a la izquierda y navegación/cuenta a la derecha. Padding lateral uniforme de
al menos 20 px con safe-area-inset. Sin cambios de navegación, altura, colores, tipografía, iconos o contenedores
principales.

Verificación comparativa antes/después en 375/768/1024/1440/1920 px: mismas alturas del encabezado, mismas dimensiones
del logo y mismas medidas completas del contenedor principal; sin scroll horizontal. Menú móvil abre y cierra en las
resoluciones correspondientes. Compilación y diff --check aprobados. Documentación actualizada. Commit: **ui: distribuir
navbar en todo el ancho disponible**. Sin push.

## Ancho disponible y datos de las partes en los asistentes — 29/11/2026

**Implementado.** Cliente y Proveedor ocupan filas completas en las hojas de los asistentes. El layout retira la columna
lateral durante el simulador, el estimador y la edición de presupuestos. Al salir, vuelve el menú con su estado. El
navbar y la vista fullscreen conservan su funcionamiento.

Verificación en Chromium a 375 y 1440 px. Se comprobó el retorno del menú al alternar pestañas del editor de servicios y
al salir de los recorridos de alta y edición. Compilación y 218 pruebas Laravel aprobadas. En frontend pasan 24 de 25,
con la falla de cálculo previa ya registrada. Sin migraciones. Documentación funcional y técnica actualizada. Commit:
**ui: ampliar el espacio de los asistentes economicos**.

## Refinamiento de los tres asistentes económicos — 29/11/2026

**Implementado.** Ancho fluido acotado al simulador, estimador y presupuestador; márgenes 24/16 px; proporción 55/45
descontando la separación; menú lateral suspendido y restaurado al salir. Hoja blanca con logo original, partes en filas
independientes, separadores sutiles, etiquetas visuales de servicios/adicionales y total destacado con ARS/CCL cuando
corresponden. Conservados navbar, fullscreen móvil y datos del formulario. Otras pantallas y versiones emitidas
mantienen sus estilos. Sin cambios de motor, importes, persistencia, versionado o base de datos.

Verificación: compilación; 12 pruebas de presentación frontend; 19 pruebas Laravel específicas (464 aserciones) de
simulación y recorridos. Chromium en 375/768/1024/1440 px para los tres flujos: sin desbordamiento horizontal ni errores
JavaScript; fullscreen, conservación de campos, altura natural del documento y retorno del menú
comprobados. [Capturas y metodología](capturas/asistentes-ancho-completo/README.md). No se repitió la suite completa ni
se corrigió la falla frontend preexistente ajena a este ajuste. Sin nuevas migraciones o funciones económicas; etapa 8
no iniciada.

Checklist: código implementado; pruebas específicas; verificación visual; documentación funcional y técnica; índice y
roadmap actualizados. Commit de cierre: **ui: refinar asistentes economicos de ancho completo**. Sin push.

## Restauración visual del simulador y del documento — 29/11/2026

Por corrección explícita del usuario, el simulador queda excluido del ancho fluido: restaura el contenedor centrado de
1040 px y su distribución previa. El documento compartido y su adaptador visual vuelven al estado anterior a `3d80900`,
con encabezado azul. Estimador del cliente y presupuestador conservan sus ajustes de ancho; menú y visor móvil conservan
su comportamiento previo. No hay cambios económicos o de base de datos.

Compilación y 12 pruebas frontend del documento aprobadas. Verificación Chromium del simulador a 1440/375 px: ancho
1040/327 px respectivamente, sin scroll horizontal ni errores JavaScript; apertura/cierre móvil correctos. Verificado el
diseño anterior del presupuesto en escritorio. [Evidencia actualizada](capturas/asistentes-ancho-completo/README.md).
Documentación funcional y técnica corregida; capturas anteriores identificadas como históricas. Commit de cierre: **ui:
restaurar ancho del simulador y documento anterior**. Sin push.

## Restauración del resultado técnico original del simulador — 29/11/2026

Identificado `b806763` como el commit que incorporó logo, Cliente y Proveedor al simulador. Restaurado exclusivamente su
componente desde el padre `0eb086e`: Preguntas y respuestas / Resultado y desglose, dos columnas iguales, resultado
integrado debajo en móvil y menú administrativo habitual. Retirado el adaptador documental y la variante temporal
`basico`, que ya no tienen consumidores. Estimador del cliente y presupuestador se mantienen como estaban en `063725b`;
el motor de cálculo no cambia.

Compilación aprobada. Pasan las 12 pruebas frontend y las 10 específicas del simulador (78 aserciones, SQLite en
memoria). Las dos pruebas que exigían el adaptador documental retirado se actualizaron: vista técnica independiente y
preservación del subtotal/advertencia del documento cliente; no se eliminaron pruebas. Verificación visual con
respuestas ilustrativas interceptadas en el navegador, en 1440/375 px: total, subtotal, cantidades, CCL, estado
desactualizado y reinicio correctos; sin scroll horizontal ni errores JavaScript. Documentación
y [capturas actuales](capturas/asistentes-ancho-completo/README.md) actualizadas. Commit de cierre: **ui: restaurar
resultado tecnico original del simulador**. Sin push.

## Cliente y proveedor en dos columnas — 29/11/2026

Por indicación del usuario, la hoja del estimador y del presupuestador vuelve a mostrar Cliente y Proveedor en dos
columnas. Se apilan cuando el documento mide hasta 420 px. Cambio exclusivo de CSS en `DocumentoPresupuesto.vue`; el
simulador no se modifica. Compilación y 12 pruebas frontend aprobadas; distribución verificada en Chromium a 1440/375
px, sin desbordamiento de las partes. Documentación funcional y técnica actualizada. Commit: **ui: mostrar cliente y
proveedor en dos columnas**. Sin push.

## Aire exterior de la vista económica — 29/11/2026

Ajuste solicitado para toda la pantalla, no para los bloques de Cliente/Proveedor: márgenes laterales de 40 px en
escritorio y 24 px hasta 760 px; separación de 32 px entre formulario y documento (16 px en celular); 24 px bajo el
encabezado y los pasos. Se conserva la proporción 55/45. El simulador, el navbar y el interior del documento no se
modifican. Compilación aprobada; verificados estimador y presupuestador en Chromium a 375/1024/1440 px, con márgenes
simétricos y sin desplazamiento horizontal. Documentación funcional y técnica actualizada. Commit: **ui: dar aire
exterior a las vistas economicas**. Sin push.

## Cierre azul del estimador y tarjetas sin atribución externa — 29/11/2026

Retirada la leyenda «Fuente CCL: DolarApi» de las tarjetas del catálogo y del detalle público, conservando importes,
equivalentes y CCL aplicado. Administración mantiene la procedencia. Total/subtotal del estimador a la derecha, máximo
360 px, con fondo azul y texto blanco; ARS/CCL debajo. Sin cambios en cálculos, precios, presupuesto formal o simulador.
Compilación y 12 pruebas frontend aprobadas; Chromium a 1440/375 px, estados completo/parcial, alineación y contraste
verificados, sin desbordamiento ni errores JavaScript. Verificada la ausencia de la leyenda en catálogo/detalle.
Documentación funcional y técnica actualizada. Commit: **ui: destacar subtotal y simplificar referencias publicas**. Sin
push.

## Estimador centrado, campos apilados y tarjetas de precios — 29/11/2026

Restaurados los contenedores centrados originales; estimador de máximo 1180 px, presupuestador de máximo 1400 px.
Formulario del cliente en una columna en los tres pasos. Particular/PyME/Empresa muestran precios publicados,
equivalente USD disponible, descripción e indicador de selección mediante `TarjetasTipoCliente.vue`, reutilizando los
radios existentes. Vinculación por clave estable y envío de IDs intactos; precio ausente a cotizar, cero explícito
conservado. Sin cambios al motor, datos o simulador.

Compilación y 18 pruebas frontend aprobadas (seis nuevas para presentación de precios, claves/etiquetas, rangos,
cero/faltantes, servicio sin referencia y ausencia de CCL). Pasan ocho pruebas de recorrido de solicitud, 234 aserciones
en SQLite en memoria. Verificación visual en 375/768/1024/1440 px, campos apilados en los tres pasos, cambio de
servicio, selección única e IDs originales, sin scroll horizontal ni errores
JavaScript. [Capturas actuales](capturas/estimador-contenido/README.md). Documentación funcional, técnica e índice
actualizados. Commit: **ui: centrar estimador y mostrar precios por tipo de cliente**. Sin push.

## Contenedor fluido del estimador — 29/11/2026

**Implementado.** `PublicLayout.vue` usa `v-container fluid` con `px-4 px-md-6` en la vista de nueva estimación. El
formulario conserva su espaciado vertical y su distribución interna. Compilación aprobada y 15 pruebas funcionales
aprobadas (365 aserciones). Chrome verificó `/estimador` y `/solicitudes/nueva` a 375, 768, 959, 960, 1024 y 1440 px,
con márgenes de 16/24 px y sin desbordamiento horizontal. Se verificaron los 12 px de separación de las migas con la
estructura del panel privado simulada en el navegador. `/contacto` conserva la distribución habitual. Sin migraciones.
Commit de cierre **ui: usar el contenedor fluido de Vuetify en el estimador**.

## Navegación entre Gestión y Administración — 30/11/2026

**Implementado.** En las páginas públicas se conservan los enlaces del sitio y la entrada a las áreas desde el menú de
cuenta. Dentro de Gestión y Administración, el navbar muestra accesos directos a las áreas permitidas y resalta la
actual. Se retiran esos accesos duplicados del pie del panel lateral y del menú de cuenta privado. La navegación móvil
mantiene ambos accesos visibles. Sin cambios de permisos, rutas ni datos. Verificación: compilación del frontend.

## Selector de moneda junto al tipo de cliente — 01/12/2026

**Implementado.** En las estimaciones nuevas y solicitudes, el control ARS/USD quedó debajo de las tarjetas Particular,
PyME y Empresa. Las tarjetas convierten sus precios publicados con el CCL; la misma selección se propaga al resumen,
los adicionales y el documento en vivo o resultado de estimación. Se quitaron selectores duplicados de la referencia
inicial, la vista previa y la hoja de solicitud. Si falta CCL, los importes y la interfaz conservan la moneda de origen.
El editor del presupuesto formal conserva su selección monetaria existente. Sin cambios en el motor ni snapshots.
Verificación: compilación frontend correcta y árbol de accesibilidad del navegador local confirmó el selector debajo de
las tres tarjetas; la captura visual no se pudo completar porque la ventana quedó fuera del área capturada. Documentación
funcional y técnica actualizada. Implementación registrada en el commit **c4c36b6**. Sin push.

## Tarjetas del cliente, moneda e IVA en solicitudes — 01/12/2026

**Implementado.** Las tarjetas de Particular/PyME/Empresa ahora ocupan el ancho disponible en el formulario y dejan de
partir los importes USD en líneas. El selector ARS/USD vuelve a actualizar esas cifras y el documento compartido. Se
agregó debajo un control compacto **Con IVA / Sin IVA**, con tasa editable (21 % inicial), en estimador y solicitud. La
vista previa ajusta importes/totales con esa tasa; el cálculo y los importes guardados permanecen netos. Sin cambios a
los campos IVA persistidos del presupuesto formal. Verificación: compilación Vite; revisión visual interactiva pendiente.
Documentación funcional y técnica actualizada. Implementación registrada en **b1a1298** y **9d283d4**. Sin push.

## Tipo de cliente visible al retomar una estimación — 01/12/2026

**Implementado.** Al preparar una solicitud desde una estimación guardada, Particular/PyME/Empresa vuelve a mostrarse
como tarjetas, preseleccionado y bloqueado para respetar el segmento y precio de la instantánea. El control ARS/USD y la
preferencia de IVA siguen visibles para la presentación. Las solicitudes nuevas mantienen la selección obligatoria.
Verificación: compilación frontend. Documentación funcional y técnica actualizada. Implementación registrada en **a1b5ca6**. Sin push.

## Selector de cliente visible en estimador y solicitud — 01/12/2026

**Implementado.** La pregunta de tipo de cliente está presente en los datos del servidor, pero el grupo no se veía en
las pantallas compartidas. `TarjetasTipoCliente.vue` ahora dibuja sus radios y tarjetas directamente, conservando los
IDs de opciones y la selección accesible por teclado. Tanto `/estimador` como `/solicitudes/nueva` muestran Particular,
PyME y Empresa antes de moneda e IVA. Verificación: compilación frontend; revisión visual manual pendiente porque se
detuvo el control del navegador en esta sesión. Documentación funcional y técnica actualizada. Commit de implementación:
**509eddc**. Sin push.

## Selector de cliente montado junto al servicio — 01/12/2026

**Implementado.** La captura confirmó que el bloque dinámico de preguntas no aparecía en la etapa Servicios, aunque el
resumen listaba el tipo de cliente como pendiente y Laravel enviaba las opciones activas. Para eliminar esa dependencia,
`FormularioSolicitud.vue` ahora monta las tarjetas directamente después del selector de servicio y deja en el listado
dinámico solo las preguntas adicionales. Se conserva la validación obligatoria, los IDs enviados, moneda e IVA. Ambas
rutas (`/estimador` y `/solicitudes/nueva`) usan este formulario. Verificación: compilación frontend y datos de las dos
rutas; revisión visual manual pendiente. Commit de implementación: **41366cb**. Sin push.

## Restauración del tipo de cliente, moneda e IVA — 01/12/2026

**Implementado.** La consola del navegador confirmó que una variable de IVA sin definir interrumpía el renderizado de
las tarjetas y ambos controles. El componente lee las preferencias reactivas y actualiza los importes con la misma
alícuota que el documento. Las preguntas condicionales vuelven a recibir la selección de tipo de cliente.

Verificado en el navegador local en `/estimador` y `/solicitudes/nueva` con el servicio de sitio institucional.
Se comprobó la selección obligatoria, el cambio de moneda, el IVA editable y la actualización de importes.
Compilación Vite correcta y 8 pruebas de recorrido aprobadas (234 aserciones). Commit **b15ea6b**.

## Color de los pasos completados — 01/12/2026

**Implementado.** Los pasos ya completados usan el verde azulado institucional `#1f6f7f` y texto blanco en los dos
indicadores de progreso, incluidos sus números. El paso actual permanece azul y los pasos pendientes grises. Aplicado al
asistente de solicitudes/presupuestos y al estimador.
Compilación Vite correcta. Commit **14ee158**.

## Número blanco en el indicador del paso — 01/12/2026

**Implementado.** El número del paso usa texto blanco sobre el fondo verde azulado cuando está completado. El paso actual
también conserva el número blanco sobre el fondo azul. Aplicado a los dos indicadores. Compilación Vite correcta.
Commit **e3d4fca**.

## Círculo blanco en pasos completados — 01/12/2026

**Implementado.** En el paso completado, el botón conserva el fondo verde azulado y el nombre blanco. El número azul
queda dentro de un círculo blanco. Se aplica también al paso Proyecto cuando se completa, en ambos indicadores.
Compilación Vite correcta. Commit **1b05163**.

## Círculos de pasos actual y pendiente — 01/12/2026

**Implementado.** El número del paso actual queda azul sobre círculo blanco. El número de pasos pendientes queda blanco
sobre círculo azul. Se aplica al asistente de solicitudes/presupuestos y al estimador.
Compilación Vite correcta. Commit **7b22f48**.

## Estilo de la página de inicio — 02/12/2026

**Implementado.** El banner principal queda intacto. Se unificó la escala de los títulos de las secciones; el fondo de
«Qué incluye tu presupuesto» ahora cubre el ancho disponible y separa el bloque con una variación suave de superficie.
Las tarjetas de servicio, proyecto, presupuesto de ejemplo y contacto perdieron los bordes decorativos y ganaron sombra,
conservando el indicador de foco accesible. Se quitó «Tu organización» como empresa ficticia del cliente de ejemplo.

## Catálogo público — 02/12/2026

**Implementado.** Las tarjetas muestran la descripción breve, hasta cuatro líneas, sin repetir la lista de prestaciones
incluidas. El resumen del sitio institucional especifica WordPress, hasta siete secciones y adaptación a celulares y
computadoras. Se quitaron los bordes decorativos de las tarjetas y sus separadores internos, conservando foco accesible
y elevación. La búsqueda, las categorías y los controles **Pesos / Dólares** permanecen visibles bajo el navbar al
desplazarse. Compilación Vite correcta; revisión visual pendiente.

Los servicios destacados de Inicio adoptan el mismo resumen breve de hasta cuatro líneas y ocultan las prestaciones
incluidas, manteniendo la elevación sin bordes ya aplicada a esa portada.

Los filtros del catálogo explicitan el estilo outlined y la densidad compacta. El buscador y la categoría se alinean
en altura; en dispositivos táctiles se conserva el área de interacción de 44 px.

Los labels del buscador y de la categoría se integran al borde outlined y flotan en su muesca, en lugar de ubicarse
como rótulos externos.

El panel sticky de filtros usa fondo blanco con sombra. Las tarjetas muestran iconos por servicio y usan el icono de
categoría como respaldo; el buscador y la categoría también tienen iconos. El botón de filtros dice **Limpiar**.

## Lanzador de módulos y refinamiento del catálogo administrativo — 03/12/2026

**Implementado.** Se incorporó el menú rápido **Mis aplicaciones** (`WorkspaceLauncher.vue`) en la cabecera
(`SiteHeader.vue`) para cuentas autenticadas con cambio de área entre Gestión y Administración, reutilizando las
definiciones de navegación compartidas desde `useNavigationContext.js` junto con `WorkspaceNavigation.vue`.

En el catálogo administrativo (`CatalogList.vue`, `ServiciosDestacados.vue`, `FormField.vue`, `management.css`), los
filtros compactos con labels flotantes en `VSelect`, la tabla `VTable` y la paginación pasan a una superficie blanca
elevada única sin bordes decorativos. El nombre del servicio abre directamente el editor, el bloque superior compacta
**Destacados en el inicio** con **Administrar destacados**, y la eliminación pasa a un menú contextual que muestra el
motivo de bloqueo cuando existen servicios o proyectos pendientes. En el editor del servicio (`ServiceConfiguration.vue`,
`ReglasEconomicasCombinadas.vue`, `ServiceEditor.vue`), las tablas migran a `VTable` sobre superficies blancas elevadas
y **Precios de referencia** divide el resumen en **Precio base por tipo de cliente** y **Precios de conceptos**,
marcando importes faltantes por fila. Compilación Vite (`npm run build`) correcta; `php artisan test` ejecutado con 213
pruebas en verde y 18 fallos preexistentes ajenos a este bloque (`ServiceCatalog.php` / `SynauxFlowTest`); revisión
visual pendiente. Commit de implementación `66dcb0a`.
