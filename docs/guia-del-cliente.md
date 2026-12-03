# Guía del cliente

Actualizado: 2 de diciembre de 2026.

## Catálogo y estimación — implementado

Las pestañas del navegador muestran el símbolo de synaux.

1. Abrí `/plataforma`, filtrá servicios y consultá su ficha en `/servicios/{slug}`.
2. Revisá prestaciones incluidas, exclusiones y condiciones. En la estimación, elegí Particular, PyME o Empresa y,
   justo debajo de esas opciones, la moneda de visualización (Pesos o Dólares) y si los importes incluyen IVA. Los
   precios de las tres tarjetas y el documento de estimación se actualizan juntos; los controles muestran solo las
   opciones, sin repetir sus títulos. Al elegir un servicio, el formulario muestra su descripción breve bajo el rótulo
   **Descripción del servicio** con una escala tipográfica legible. El documento usa iconos para identificar los datos
   de contacto del cliente y del proveedor.
3. Iniciá la estimación. En Servicios, respondé las preguntas activas. Las condicionales aparecen cuando corresponde;
   cambiar una respuesta elimina el impacto de las preguntas ocultas. Elegí obligatoriamente Particular, PyME o Empresa
   antes de continuar.

Las preguntas Sí/No usan opciones compactas con selección por radio; la respuesta elegida se conserva al continuar de
paso.

4. Si partís de una estimación guardada, el formulario conserva y muestra las tarjetas Particular, PyME o Empresa con
   el segmento de esa estimación bloqueado. Para cambiarlo, editá primero la estimación. Podés agregar otros servicios
   con sus preguntas; heredan el tipo de cliente principal.
   **Aplicar** cierra el adicional desplegado y conserva sus valores; **Cancelar** quita ese servicio de la solicitud.
5. La previsualización se actualiza consultando al servidor. Si faltan respuestas o precios muestra pendientes y, cuando
   existe, un subtotal parcial. En el detalle se muestra el importe por servicio sin repetir ese rótulo; el subtotal se
   identifica en el resumen general. Cada servicio también muestra su descripción del catálogo.
   Un faltante no significa un adicional gratis.
6. Continuá a Proyecto y completá título, descripción, habilidades, presupuesto orientativo y plazo deseado cuando
   corresponda.
7. En Confirmar y enviar, revisá nombre, correo y demás datos de contacto, incluido CUIT cuando se requiera en el
   formulario. Ingresá o creá una cuenta para guardar o enviar.
8. Guardar en Estimaciones conserva una preparación. Solicitar presupuesto envía la solicitud a Gestión. Si cambió la
   tarifa o el CCL, revisá el importe actualizado antes de continuar.

La estimación orienta; Gestión confirma el precio y alcance mediante presupuesto formal. Una ficha a medida requiere
revisión profesional. Los conceptos compartidos se presentan al cliente como conceptos del servicio, sin obligarlo a
configurar su origen administrativo.

## Solicitud y presupuesto — implementado

En **Mi espacio**, el detalle de una solicitud enviada muestra una hoja con su número, fechas, contacto, servicio y
respuestas. Desde el panel lateral podés consultar presupuestos o cerrar un pedido abierto. El detalle de una
estimación guardada presenta los importes orientativos, las respuestas y la fecha del cálculo. Podés continuar con la
solicitud desde esa vista.

Gestión revisa el pedido, prepara y envía una versión del presupuesto. Revisá alcance, importe, moneda, vigencia,
plazo, plan de pago y condiciones. Podés descargar el PDF del presupuesto, que usa el mismo membrete y secciones de
la vista en pantalla, y consultar versiones conservadas.

En el paso **Servicios** de `/estimador` y `/solicitudes/nueva`, elegí **Particular**, **PyME** o **Empresa** debajo del
servicio principal para poder continuar. Debajo de las tarjetas podés alternar entre **Pesos** y **Dólares** cuando hay
una cotización CCL. También podés elegir **Con IVA** o **Sin IVA** y editar la alícuota, que comienza en 21 %. Los
controles actualizan los precios de las tarjetas, los adicionales y el resumen en vivo. El presupuesto formal confirma
la tasa aplicable.

En cada servicio adicional, completá sus respuestas obligatorias antes de **Aplicar**. Los íconos permiten editar,
ocultar o quitar sus datos; **Quitar** pide confirmación y muestra el nombre del servicio. **Limpiar** descarta la
preparación después de confirmarlo y vuelve al primer paso de la solicitud.

Las tarjetas del formulario y el documento se separan del fondo con sombra, sin marcos repetidos. Cliente y proveedor
se muestran como bloques destacados, y el detalle económico conserva separadores horizontales para facilitar la lectura.
La identificación de la estimación dice **Estimación · Vista previa**; los títulos de Cliente, Proveedor y Detalle de
servicios se muestran en mayúsculas y negrita.

Al preparar un presupuesto, Gestión elige **Con IVA** o **Sin IVA** desde el primer paso. Los presupuestos nuevos
comienzan con IVA del 21 %, cuya tasa se puede editar; la elección y la tasa se reflejan en el subtotal, el IVA y el
total del presupuesto formal y su documento.

Solo se acepta la versión vigente enviada. Para rechazar indicá el motivo y confirmá. Una aceptación crea un único
proyecto pendiente ligado a esa versión y conserva sus condiciones; no significa que el trabajo ya haya comenzado.

## Portfolio, Nosotros y Contacto — implementado

El detalle de cada trabajo del portfolio incluye la ruta **Portfolio / Trabajo**. Las miniaturas conservan el contenedor
4:3 de la galería y muestran la imagen completa, sin recorte. En la ficha de servicios,
**Condiciones y limitaciones** ocupa todo el ancho debajo del precio y las prestaciones. La página **Nosotros** explica
los servicios y el recorrido desde la consulta hasta la entrega. En **Contacto**, el formulario permite enviar una
consulta y el panel lateral muestra el correo, el teléfono y el domicilio cargados en **Administración → Datos de la
organización**; los campos vacíos no se publican y cada rótulo queda alineado con su dato. En los asistentes, los pasos
  completados se muestran en verde azulado con el nombre en blanco y número azul sobre círculo blanco. El paso actual
  tiene círculo blanco con número azul. Los pasos pendientes muestran un círculo azul con número blanco.

## Pagos y proyectos — implementado/parcial

Si el plan incluye seña, presentá el comprobante privado por transferencia desde el proyecto. Gestión confirma
acreditación o pide corrección; enviar comprobante no equivale a pago confirmado. El proyecto comienza cuando tiene
responsable y la seña confirmada, si corresponde.

Consultá estado, fechas, tareas, avance, notas y próximos pasos. Con checklist el porcentaje deriva de tareas
completadas. El estado de pago se informa por separado del avance. La entrega formal con revisión y conformidad del
cliente sigue pendiente; el estado Completado no representa por sí solo ese circuito. El seguimiento de Gestión usa la
misma tipografía y escala de texto del panel, sin un botón de regreso redundante al listado.

Ver [Reglas del proyecto](reglas-del-ciclo-de-proyecto.md), [Roles](roles-y-capacidades.md) y [Roadmap](roadmap.md). Los
muros y catálogos multiempresa pertenecen al alcance académico futuro.

## Conceptos sujetos a valoración profesional

Cuando un adicional indica A cotizar, synaux necesita valorar su alcance. Se conservan nombre y cantidades elegidas.
Podés continuar y enviar el pedido al completar las respuestas obligatorias; verás un subtotal orientativo con importes
conocidos en la moneda seleccionada, sin total definitivo.

Una respuesta oculta o deseleccionada deja de activar el concepto. Gestión recibe el desglose y prepara el presupuesto
formal. Un precio sin configurar es un motivo distinto. Capacidad implementada en 6.3; su migración fue aplicada en la
base SQLite local durante la etapa 6.3.1.

## Reglas combinadas y porcentajes — etapa técnica 6.4

Implementados y habilitados en la base SQLite local después de aplicar las migraciones autorizadas 000800/000900 el
28/11/2026. Se conservaron los datos anteriores; ver [registro de aplicación](aplicacion-migraciones-6-4.md).

Algunas prestaciones pueden depender de varias respuestas. Al cambiar o deseleccionar una respuesta, o al ocultarse una
pregunta, el servidor revisa qué conceptos corresponden. No necesitás configurar ni interpretar reglas AND/OR.

Un adicional porcentual muestra su tasa comercial: por ejemplo, **Entrega prioritaria · 20 % sobre el precio base · US$
160**. El porcentaje se calcula sobre la base de tu tipo de cliente, sin incluir otros adicionales. No aumenta porque
varias respuestas activen ese mismo concepto. Si falta una tasa o una base aplicable, el importe queda pendiente; no se
interpreta como gratuito.

El selector de moneda usa el CCL informado por el cálculo. La estimación guardada conserva tasa, base, importe y versión
originales. Un presupuesto formal posterior confirma los importes y condiciones; esta etapa no cambia pagos ni
aceptación.

## Documento durante la solicitud — implementado

En los tres pasos (Servicios, Proyecto y Confirmar y enviar), escritorio muestra el formulario a la izquierda y el
documento a la derecha, debajo del indicador de pasos. En celular, al final del formulario se muestra el importe
disponible y el botón **Ver estimación**. Abre el documento a pantalla completa y **Cerrar** te devuelve al paso con los
campos que completaste.

Al iniciar o editar una preparación, el menú lateral libera su espacio y el navbar superior permanece visible. El menú
vuelve al salir. La hoja muestra Cliente y Proveedor en dos columnas; cuando la hoja mide hasta 420 px se apilan para
conservar la legibilidad.

El estimador ocupa todo el ancho disponible, con 16 px de margen interior por lado en pantallas chicas y 24 px desde los
960 px. Podés abrir la misma vista desde `/estimador` y `/solicitudes/nueva`. Los campos de los tres pasos se organizan
en una sola columna; en escritorio, el documento permanece a la derecha. Particular, PyME y Empresa muestran su precio
orientativo en la moneda elegida dentro de esas tarjetas cuando hay CCL y descripción, con la tarjeta elegida identificada.
El selector también actualiza las referencias publicadas y el documento; al cambiar de servicio cambian las tarjetas.
El control de IVA ajusta los importes de las tarjetas y el total del documento, con su tasa editable. Si falta un precio,
indican **A cotizar**; un cero explícito se conserva.

Formulario y documento se distribuyen en proporción 55/45, descontando la separación. La hoja conserva el diseño
anterior con encabezado azul, logo original y desglose recibido; refleja la moneda elegida en las tarjetas cuando tiene
CCL disponible, mostrando una sola moneda. Solo se desplaza la página o, al abrir el documento móvil, la pantalla
completa del visor. El simulador administrativo mantiene su vista y ancho anteriores.

El documento muestra contacto, alcance, base, adicionales y total o subtotal del cálculo automático. Al retomar una
estimación guardada, el desglose del servicio principal usa la base, los adicionales y la moneda capturados al
guardarla.

### Identidad del proveedor y desplazamiento

El documento de la solicitud muestra los datos de emisión configurados en **Administración → Datos de la organización**:
razón social, CUIT, correo comercial, teléfono y domicilio. No utiliza la identidad del cliente ni datos personales del
equipo o bancarios. Los datos configurados quedan visibles directamente en el área Proveedor. Los presupuestos formales
siguen mostrando su emisor histórico guardado.

En escritorio, la hoja se recorre con el desplazamiento de la página. En celular, se desplaza el cuerpo del diálogo con
el botón **Cerrar** siempre accesible.

### Pies del asistente

El formulario reúne Empezar de nuevo, Anterior, Guardar en Estimaciones y Continuar/Enviar en una sola zona de acciones,
según el paso y la sesión. El reinicio conserva su confirmación y el borrador mantiene sus validaciones. Las preguntas
pendientes, referencia monetaria y aclaración del presupuesto formal se muestran dentro del único pie del documento, sin
otro bloque debajo.

### Presentación de la estimación

El documento muestra el estado y las respuestas pendientes debajo del encabezado. Destaca el total o subtotal conocido
en la moneda seleccionada, sin repetir un importe convertido en otra moneda. La estimación aclara que no incluye IVA y
que se define en el presupuesto formal. El pie incluye la fuente y el plazo solicitado cuando se indicó.

El cierre del estimador aparece a la derecha con fondo azul institucional y texto blanco, tanto para el total como para
el subtotal parcial. Las tarjetas del catálogo y el detalle del servicio muestran la moneda seleccionada sin agregar una
segunda cifra equivalente. La procedencia de la cotización sigue disponible en Administración.

«Empezar de nuevo» utiliza el botón secundario outlined con borde institucional e icono de reinicio a la izquierda en
todas sus apariciones; conserva la confirmación, posición y comportamiento.

### Detalle público de un servicio — 01/12/2026

La ficha pública muestra una sola descripción junto al título: prioriza la descripción completa y usa el resumen breve
solo cuando no hay descripción completa. La navegación superior usa el breadcrumb **Catálogo / Servicio** para volver
al listado. En escritorio, las prestaciones incluidas y no incluidas se agrupan en la columna izquierda; el precio y
las condiciones, en la derecha. Si no hay prestaciones, el precio ocupa el ancho completo. En móvil, el precio aparece
primero. La categoría se muestra como rótulo sobre el título, sin ícono adicional.

### Distribución del navbar

Actualización: 29 de noviembre de 2026. El navbar utiliza todo el ancho: logotipo a la izquierda y navegación/acciones
de cuenta agrupadas a la derecha. Mantiene 20 px de margen lateral mínimo y respeta las áreas seguras del dispositivo.
Conserva alturas, estilos, permisos y menú móvil. El contenido principal utiliza el contenedor fluido del layout con 16
px de margen lateral en móvil y 24 px desde el breakpoint `md`.

### Estilo de la página de inicio — 02/12/2026

La portada conserva intacto el banner principal. Las secciones de presupuesto, servicios destacados, proyectos y contacto
usan títulos con una escala común. El fondo de «Qué incluye tu presupuesto» se extiende hasta los bordes del contenido
sin quedar recortado por el margen del contenedor. Las tarjetas de servicio, proyecto y presupuesto usan superficies
blancas con sombra y sin bordes decorativos; se mantiene el contorno de foco para navegación con teclado. El presupuesto
de ejemplo ya no muestra «Tu organización» como empresa ficticia.

### Catálogo público — 02/12/2026

Las tarjetas del catálogo muestran solo la descripción breve, limitada visualmente a cuatro líneas; las prestaciones
incluidas no se repiten en el listado. La tarjeta institucional describe el sitio WordPress de hasta siete secciones,
adaptable a celulares y computadoras. Los bordes decorativos se sustituyen por elevación. La búsqueda, el filtro de
categoría y el selector **Pesos / Dólares** quedan en una barra que permanece debajo del navbar al desplazarse.

Los servicios destacados del Inicio usan el mismo resumen de cuatro líneas y tampoco repiten las prestaciones incluidas.
Los controles de búsqueda y categoría del catálogo usan campos outlined compactos; en pantallas táctiles conservan
altura accesible.
Sus labels flotan dentro del contorno outlined, en la muesca del borde.
El panel de filtros usa fondo blanco y sombra. Los servicios tienen iconografía propia cuando está definida y conservan
el icono de categoría como alternativa; el buscador y la categoría muestran iconos. La acción de borrado se rotula
**Limpiar**.
