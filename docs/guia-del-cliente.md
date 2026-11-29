# Guía del cliente

Actualizado: 28 de noviembre de 2026.

## Catálogo y estimación — implementado

1. Abrí `/plataforma`, filtrá servicios y consultá su ficha en `/servicios/{slug}`.
2. Revisá prestaciones incluidas, exclusiones y condiciones. Elegí tu tipo de cliente y moneda de visualización; el equivalente en pesos muestra el CCL aplicado.
3. Iniciá la estimación. En Servicios, respondé las preguntas activas. Las condicionales aparecen cuando corresponde; cambiar una respuesta elimina el impacto de las preguntas ocultas.
4. Podés agregar otros servicios con sus preguntas. Heredan el tipo de cliente principal.
5. La previsualización se actualiza consultando al servidor. Si faltan respuestas o precios muestra pendientes y, cuando existe, subtotal conocido parcial. Un faltante no significa un adicional gratis.
6. Continuá a Proyecto y completá título, descripción, habilidades, presupuesto orientativo y plazo deseado cuando corresponda.
7. En Confirmar y enviar, revisá nombre, correo y demás datos de contacto, incluido CUIT cuando se requiera en el formulario. Ingresá o creá una cuenta para guardar o enviar.
8. Guardar en Estimaciones conserva una preparación. Solicitar presupuesto envía la solicitud a Gestión. Si cambió la tarifa o el CCL, revisá el importe actualizado antes de continuar.

La estimación orienta; Gestión confirma el precio y alcance mediante presupuesto formal. Una ficha a medida requiere revisión profesional. Los conceptos compartidos se presentan al cliente como conceptos del servicio, sin obligarlo a configurar su origen administrativo.

## Solicitud y presupuesto — implementado

En Mi espacio podés consultar tus estimaciones y solicitudes. Gestión revisa el pedido, prepara y envía una versión del presupuesto. Revisá alcance, importe, moneda, vigencia, plazo, plan de pago y condiciones. Podés descargar PDF y consultar versiones conservadas.

Solo se acepta la versión vigente enviada. Para rechazar indicá el motivo y confirmá. Una aceptación crea un único proyecto pendiente ligado a esa versión y conserva sus condiciones; no significa que el trabajo ya haya comenzado.

## Pagos y proyectos — implementado/parcial

Si el plan incluye seña, presentá el comprobante privado por transferencia desde el proyecto. Gestión confirma acreditación o pide corrección; enviar comprobante no equivale a pago confirmado. El proyecto comienza cuando tiene responsable y la seña confirmada, si corresponde.

Consultá estado, fechas, tareas, avance, notas y próximos pasos. Con checklist el porcentaje deriva de tareas completadas. El estado de pago se informa por separado del avance. La entrega formal con revisión y conformidad del cliente sigue pendiente; el estado Completado no representa por sí solo ese circuito.

Ver [Reglas del proyecto](reglas-del-ciclo-de-proyecto.md), [Roles](roles-y-capacidades.md) y [Roadmap](roadmap.md). Los muros y catálogos multiempresa pertenecen al alcance académico futuro.

## Conceptos sujetos a valoración profesional

Cuando un adicional indica A cotizar, synaux necesita valorar su alcance. Se conservan nombre y cantidades elegidas. Podés continuar y enviar el pedido al completar las respuestas obligatorias; verás un subtotal orientativo con importes conocidos y su equivalente, sin total definitivo.

Una respuesta oculta o deseleccionada deja de activar el concepto. Gestión recibe el desglose y prepara el presupuesto formal. Un precio sin configurar es un motivo distinto. Capacidad implementada en 6.3; su migración fue aplicada en la base SQLite local durante la etapa 6.3.1.

## Consultar el desglose y el documento — implementado en 6.3.1

**Tu estimación** es el desglose principal y se actualiza mientras respondés. Muestra base, adicionales, cantidades, subtotal conocido o total estimado y equivalente orientativo, según corresponda. Un importe parcial continúa identificado como parcial.

Para consultar el documento completo, abrí **Ver documento de estimación**, debajo del desglose. Conserva el resumen del pedido y los datos de contacto; empieza plegado para evitar repetir simultáneamente los mismos importes. En celular, **Ver estimación** abre el panel donde también está disponible ese documento. Esta organización no cambia los pasos ni guarda una estimación por sí sola.

El presupuesto formal que prepara Gestión es independiente de esa referencia: un campo vacío queda **Por definir** y no significa un servicio gratuito. Un importe cero ingresado expresamente sí se muestra como cero. La referencia histórica en USD no se convierte automáticamente a la moneda elegida para el presupuesto.

## Reglas combinadas y porcentajes — etapa técnica 6.4

Implementados y habilitados en la base SQLite local después de aplicar las migraciones autorizadas 000800/000900 el 28/11/2026. Se conservaron los datos anteriores; ver [registro de aplicación](aplicacion-migraciones-6-4.md).

Algunas prestaciones pueden depender de varias respuestas. Al cambiar o deseleccionar una respuesta, o al ocultarse una pregunta, el servidor revisa qué conceptos corresponden. No necesitás configurar ni interpretar reglas AND/OR.

Un adicional porcentual muestra su tasa comercial: por ejemplo, **Entrega prioritaria · 20 % sobre el precio base · US$ 160**. El porcentaje se calcula sobre la base de tu tipo de cliente, sin incluir otros adicionales. No aumenta porque varias respuestas activen ese mismo concepto. Si falta una tasa o una base aplicable, el importe queda pendiente; no se interpreta como gratuito.

El equivalente ARS usa el CCL informado por el cálculo. La estimación guardada conserva tasa, base, importe y versión originales. Un presupuesto formal posterior confirma los importes y condiciones; esta etapa no cambia pagos ni aceptación.

## Documento visible durante la solicitud

En los tres pasos (Servicios, Proyecto y Confirmar y enviar) se muestra directamente un único documento de estimación. En escritorio permanece en la columna lateral; en móvil se integra debajo del formulario, sin botón de apertura ni desplegable «Ver documento de estimación». Conserva diseño, contacto, alcance, base, conceptos, servicios adicionales y total/subtotal recibido del servidor. El documento informa actualizaciones, errores, preguntas pendientes y equivalencia orientativa cuando están disponibles.

No se modificaron el cálculo, las respuestas, la recuperación de estimaciones guardadas, el guardado de borradores ni el envío. La solicitud enviada sigue requiriendo el presupuesto formal de Gestión.

### Identidad del proveedor y desplazamiento

El documento de la solicitud muestra los datos de emisión configurados en **Administración → Datos de la organización**: razón social, CUIT, correo comercial, teléfono y domicilio. No utiliza la identidad del cliente ni datos personales del equipo o bancarios. Los datos configurados quedan visibles directamente en el área Proveedor. Los presupuestos formales siguen mostrando su emisor histórico guardado.

El documento tiene altura natural, sin scroll interno ni fijación que recorte su contenido: se recorre con el desplazamiento de la página en escritorio y móvil.

### Pies del asistente

El formulario reúne Empezar de nuevo, Anterior, Guardar en Estimaciones y Continuar/Enviar en una sola zona de acciones, según el paso y la sesión. El reinicio conserva su confirmación y el borrador mantiene sus validaciones. Las preguntas pendientes, referencia monetaria y aclaración del presupuesto formal se muestran dentro del único pie del documento, sin otro bloque debajo.

### Presentación de la estimación

El documento muestra el estado y las respuestas pendientes debajo del encabezado. Destaca el total o subtotal conocido en la moneda del cálculo (USD cuando corresponde), seguido del equivalente orientativo en ARS y el CCL utilizado, si están disponibles. El pie conserva únicamente la fuente y la aclaración del presupuesto formal, además del plazo solicitado cuando exista. No tiene desplazamiento interno.

«Empezar de nuevo» utiliza el botón secundario outlined con borde institucional e icono de reinicio a la izquierda en todas sus apariciones; conserva la confirmación, posición y comportamiento.
