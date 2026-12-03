# Motor de estimación

Actualizado: 2 de diciembre de 2026.

## Arquitectura y estados

`ServiceCatalog::calculate` es el único motor económico. El simulador y la previsualización invocan ese mismo cálculo.
`RecorridoSolicitud` coordina el principal y los servicios adicionales; no fija precios alternativos. Un cálculo
incompleto o sin precio aplicable queda en modo manual/revisión con subtotal conocido, cuando existe.

```mermaid
flowchart LR
    P[Preguntas activas y respuestas] --> V[Visibilidad y validación]
    V --> M[ServiceCatalog.calculate]
    T[Tarifa vigente y CCL aplicado] --> M
    R[Reglas y conceptos locales o compartidos] --> M
    M --> S[Simulador administrativo]
    M --> C[Previsualización cliente]
    M --> D[Cálculo definitivo]
    D --> H[Snapshots persistidos]
```

## Base y segmento

`services.estimation_mode` distingue automático y profesional. `service_prices` contiene la base por tarifa. Cuando
existen variantes, `service_segment_prices` reemplaza esa base según la opción del sistema elegida. La fila técnica cero
no se ofrece como precio cuando falta una variante válida.

La pregunta se identifica por `clave_sistema=tipo_cliente`. Las opciones tienen `clave_segmento`: particular, pyme o
empresa. Sus IDs se conservan al cambiar rótulos. Los servicios adicionales heredan el segmento principal mediante las
opciones estables; sus preguntas particulares siguen validándose por separado.

Las tarjetas internas no dibujan borde y las tres usan `elevation-4` de Vuetify. El fondo turquesa y el tilde identifican
el segmento elegido, tanto en el estimador como en la solicitud pública.

`FormularioSolicitud.vue` monta directamente `TarjetasTipoCliente.vue` para el servicio principal, antes del listado de
preguntas dinámicas. Así el selector obligatorio no depende de ese listado. El componente dibuja las opciones activas
como radios accesibles dentro de sus tarjetas; el formulario conserva y envía los IDs originales de
`estimator_options`, y la clave estable determina el precio por segmento. Moneda e IVA se muestran debajo del grupo,
bajo el título **Preferencias de importes**. Un margen entre ese bloque y las preguntas mantiene diferenciadas las
preferencias globales y las secciones que dependen del servicio.

`PreguntasSolicitud.vue` mantiene la pregunta de tipo de cliente al evaluar condiciones y limpiar respuestas. Si el
formulario dibuja las tarjetas aparte, el listado omite la pregunta solo de su presentación. Las tarjetas leen las
preferencias de IVA desde sus props y aplican la misma alícuota que el documento.

Las vistas públicas de estimación y presupuesto usan tarjetas principales y documento con elevación, sin marcos
decorativos. Los bloques de cliente y proveedor se realzan por superficie y sombra. El detalle del documento conserva
separadores horizontales entre filas; los totales destacan por contraste y espaciado.
La identificación de la estimación usa **Estimación · Vista previa**. Las cabeceras de Cliente, Proveedor y Detalle de
servicios se mantienen en mayúsculas y negrita; el pie del documento es compacto.

En las solicitudes públicas, cada rótulo de pregunta reserva dos líneas mínimas y comparte peso tipográfico. Los
adicionales presentan por separado estado de cotización, edición y eliminación; editar, ocultar y quitar usan botones
solo con ícono y etiquetas accesibles. **Aplicar** valida servicio y respuestas obligatorias; **Quitar** confirma mediante
SweetAlert el nombre del servicio. El botón **Limpiar** también confirma con SweetAlert y, desde una solicitud, vuelve a
`/solicitudes/nueva`.

## Preguntas, condiciones y reglas

`estimator_questions` pertenece a un servicio o es general. `category` guarda el título opcional de la sección visual;
no modifica orden, visibilidad, reglas ni cálculo. Preguntas con el mismo título se agrupan en Administración y en el
formulario público; las no clasificadas permanecen bajo «Sin sección» en Administración. `estimator_options` conserva opciones e identidad.
`estimation_rules` asocia una opción a un concepto local y una cantidad. Una respuesta puede activar múltiples
conceptos; una selección múltiple no duplica IDs repetidos.

`VisibilidadPreguntas` filtra condiciones antes de validar y cobrar. `visibility_question_id`, `visibility_option_id` y
`visibility_operator` permiten equals/not_equals/contains/not_contains sobre una pregunta anterior válida. Las
respuestas ocultas se descartan. Las condiciones de aparición siguen siendo simples; las reglas económicas combinadas y
porcentajes de 6.4 se describen aparte. `is_yes_no` conserva dos opciones Sí/No dentro de selección única, sin crear un
motor aparte.

## Conceptos y modos de cobro

| Modo         | Unidades cobradas por servicio                                                         |
|--------------|----------------------------------------------------------------------------------------|
| Heredado     | Última cantidad ingresada, o cantidad por defecto, más unidades de reglas.             |
| Único        | Una unidad si se activa por defecto, cantidad o reglas.                                |
| Acumulativo  | Suma de cantidades ingresadas, o defecto, más unidades de reglas.                      |
| Por cantidad | Suma de cantidades ingresadas; si no hay, unidades de reglas; si tampoco hay, defecto. |

Las cantidades vinculadas a un concepto aceptan de 0 a 10000; cero no agrega unidades. Otras respuestas numéricas
aceptan de 1 a 10000. Un opcional no elegido no agrega líneas. Un seleccionado sin precio conserva una línea pendiente:
no es gratuito. Cero explícito es un precio válido.
`EconomiaEstimada` suma solo importes conocidos y no presenta el subtotal parcial como total definitivo.

## Compartidos — etapa 6.2

Implementado; migración 000600 aplicada y verificada en SQLite local durante el cierre de 6.2.

`shared_components` aporta identidad central, descripción, unidad, modo y estado.
`service_components.shared_component_id` convierte exclusivamente las filas nuevas vinculadas en adaptadores locales;
las anteriores continúan específicas. Reglas y preguntas numéricas apuntan al adaptador local. `shared_component_prices`
guarda una sola fila por identidad y `tariff_version_id`. No se usa `component_prices` como fuente independiente para
esos vínculos.

Cambiar definición central repercute en cálculos nuevos de todos sus servicios. Cambiar el precio crea otra versión de
tarifa y conserva filas anteriores. El vínculo se desactiva al desvincular; reglas activas, cantidades activas o
asociaciones alternativas bloquean esa operación. El concepto central no se elimina. Desactivar centralmente excluye el
concepto de cálculos nuevos; snapshots anteriores no cambian.

El cargo único se resuelve dentro de cada llamada al motor. Activarlo en principal y otro servicio cobra una vez en cada
servicio; una cantidad de servicios adicionales puede multiplicar ese subtotal. No hay deduplicación por solicitud. Para
una futura modalidad por solicitud se propone un ámbito explícito, con compatibilidad por defecto por servicio y una
regla acordada para cantidades de servicios. Requiere aprobación comercial.

## Moneda, CCL y versiones

La versión vigente es la activa con fecha efectiva no futura más reciente (y mayor ID en empate). Editar precios de un
servicio o concepto compartido publica una versión y copia los otros importes. El CCL aplicado vive en `cotizacion_ccl`;
la consulta API necesita confirmación de aplicación y también admite carga manual. El fallback usa CCL/procedencia de
tarifas heredadas. Cada cálculo captura moneda, tarifa, CCL y fuente disponibles.

La huella HMAC de `RevisionPrevisualizacion` incluye tarifa, CCL, base, conceptos y cantidades. El flujo vuelve a
calcular y exige revisar cambios económicos antes de continuar. No se confía en importes enviados por el navegador.

## Endpoints

| Ruta                                                                      | Uso                                                                            |
|---------------------------------------------------------------------------|--------------------------------------------------------------------------------|
| POST `/estimador/previsualizar`                                           | Previsualización temporal pública/cliente, admite faltantes y devuelve huella. |
| POST `/estimador/calcular`                                                | Cálculo validado del estimador.                                                |
| POST `/solicitudes/preparar`                                              | Validar y preparar el pedido en sesión.                                        |
| POST `/acciones/guardar-estimacion`                                       | Persistir la estimación del titular.                                           |
| POST `/acciones/solicitud`                                                | Guardar borrador/enviar solicitud con validación de propiedad.                 |
| POST `/admin/servicios/{service}/simular`                                 | Simulación administrativa sin guardar pedido.                                  |
| POST `/admin/servicios/{service}/precios`                                 | Precios específicos y segmentos versionados.                                   |
| GET/POST `/admin/tarifario/ccl`                                           | Consultar/aplicar CCL.                                                         |
| GET/POST `/admin/adicionales-compartidos`                                 | Pantalla y guardado de definición central.                                     |
| POST `/admin/adicionales-compartidos/{shared}/precio`                     | Versionar precio central.                                                      |
| POST/DELETE `/admin/servicios/{service}/adicionales-compartidos/{shared}` | Vincular/desvincular con controles de dependencias.                            |

Las escrituras administrativas exigen el permiso real de Administración y los límites de frecuencia existentes. Las
cuentas internas no acceden al recorrido comercial por asumir rol de cliente.

## Persistencia histórica

`EstimateStore` guarda `answers_snapshot`, `items_snapshot`, base, totales, moneda, tarifa y CCL/fuente.
`RecorridoSolicitud` conserva también en cada adicional respuestas, segmento heredado, `pricing_reference`,
`pricing_partial` y `pricing_breakdown`, con cantidades, precios unitarios y subtotales. El ítem compartido captura ID
central además del ID local. Consultar estos registros no recalcula el precio actual. Datos antiguos ausentes no se
inventan; la recuperación utiliza únicamente referencias disponibles.

## Archivos principales

- `app/Services/Catalog/ServiceCatalog.php`, `ModoCobro.php`, `TipoCliente.php`, `VisibilidadPreguntas.php`,
  `EconomiaEstimada.php`.
- `app/Services/Admin/PreciosCatalogo.php`, `CatalogConfiguration.php`.
- `app/Services/Solicitudes/RecorridoSolicitud.php`, `app/Services/Estimates/EstimateStore.php`,
  `RevisionPrevisualizacion.php`.
- Controladores `EstimatePreviewController`, `SimuladorEstimacionesController`, `CatalogConfigurationController`,
  `AdicionalCompartidoController` y `TariffController`.
- `ServiceConfiguration.vue`, `SimuladorEstimacion.vue`, `AdicionalesCompartidos.vue` y los componentes de
  solicitudes/previsualización.

## Ejemplo ilustrativo

Base USD 800 + tecnología USD 150 + logotipo USD 120 + imágenes USD 80 + tres secciones a USD 60 = USD 1330. Si el
logotipo es cargo único y dos respuestas lo activan dentro del mismo servicio, sigue sumando USD 120. Si falta su
precio, el subtotal conocido es USD 1210 y la estimación requiere revisión; ese subtotal no es el total final.

Ver [Carga de servicios](guia-carga-de-servicios.md), [Cliente](guia-del-cliente.md) y [Roadmap](roadmap.md).

## Modalidad económica versionada — 6.3

Implementada y verificada en SQLite aislado. La 000700 fue aplicada con autorización en la base SQLite local durante
6.3.1 (lote 32), sin diferencias en tablas previas.

`modalidades_precio_adicionales` guarda modalidad `tarifario`/`cotizacion` por `tariff_version_id` y una identidad local
o central. En SQLite se comprueba que exactamente una de las FK esté presente. La ausencia de fila conserva `tarifario`
para los conceptos existentes. La tabla no guarda importes. `ModalidadPrecio` resuelve metadatos; `ServiceCatalog` sigue
siendo el único cálculo.

Se eligió una tabla incremental porque las tablas de precios exigen importes no nulos. Reconstruirlas o usar ceros
ficticios confundiría falta de precio con gratuidad. La modalidad versionada es independiente de `modo_cobro` y conserva
unidades y relaciones.

`PreciosCatalogo::guardarModalidad` publica una versión al cambiar modalidad, copiando importes vigentes sin borrarlos.
Los compartidos tienen una sola modalidad central por versión para todos sus vínculos. Las publicaciones de servicio,
compartido y tarifa completa copian estos metadatos. No se permite cargar precio compartido mientras está a cotizar.

Cada ítem nuevo captura `modalidad_precio` y `motivo_revision` (`a_cotizar`, `precio_faltante` o null en 6.3; 6.4 agrega
faltantes porcentuales). El resultado incorpora `motivos_revision` para respuestas pendientes, falta de base/tarifa y
servicio profesional. Los adicionales los guardan en `pricing_breakdown`. Snapshots anteriores siguen leyéndose sin
inventar modalidad histórica.

El simulador identifica `conceptos_a_cotizar` como revisión intencional y `conceptos_sin_precio` como configuración
incompleta. La previsualización conserva su código genérico anterior por compatibilidad y agrega motivos específicos. El
estado anterior `sin_precio` de ítems faltantes se conserva; los intencionales usan `a_cotizar`. La huella económica
incluye modalidad además de importes y versión.

Un cotizable activo mantiene unidades y nombre, con importes/subtotales nulos; ignora para el cálculo los precios
conservados. Al deseleccionar u ocultar la respuesta desaparecen la línea y su motivo. Un incluido a cotizar no invalida
cobertura: su referencia pública se marca `partial` y se muestra como subtotal orientativo. El cargo único continúa por
servicio.

Los formularios envían `modalidad_precio` por las rutas de guardado existentes. `DesgloseEconomico.vue` muestra a
Gestión y al preparar presupuesto únicamente conceptos/precios del snapshot. No se añadieron pestañas ni otro endpoint
de cálculo.

Ejemplo ilustrativo: base USD 800 + imágenes USD 120 + tres integraciones a cotizar + logotipo a cotizar = subtotal
orientativo USD 920; no hay total definitivo. Con CCL ilustrativo 1700, el equivalente parcial es ARS 1564000.

```mermaid
flowchart TD
    A[Concepto activado con unidades] --> B{Modalidad de esa versión}
    B -->|Tarifario| C{Existe precio}
    C -->|Sí, incluso cero| D[Sumar importe calculable]
    C -->|No| E[Configuración incompleta]
    B -->|Cotización| F[Valoración profesional intencional]
    E --> G[Conservar subtotal parcial y motivo]
    F --> G
    D --> H[Conservar snapshot]
    G --> H
    H --> I[Gestión revisa cantidades y prepara presupuesto]
```

## Estabilización de presentación e integridad — 6.3.1

No se modificó `ServiceCatalog::calculate`, los modos de cobro ni los snapshots. `CatalogConfiguration` incorpora
metadatos de lectura para mostrar asociaciones heredadas que el servidor ya impedía desvincular.
`CatalogConfigurationController` conserva el indicador de una pregunta binaria existente y exige el mismo par ordenado
de IDs activos; rechaza eliminar, reemplazar o convertir sus opciones estructurales.

`presentacionAdicionales.js` centraliza rótulos de modos y concordancia de cantidades. El selector conserva el nombre
guardado y comunica el origen específico/compartido mediante metadatos y descripción de opción. No añade sufijos al
nombre ni moneda repetida.

`DocumentoEstimacionDesplegable.vue` reutiliza `DocumentoPresupuesto` con los mismos datos calculados y lo presenta a
demanda, debajo de la previsualización dinámica. No introduce otro cálculo ni endpoint.

En un presupuesto formal, `DocumentoPresupuesto.vue` diferencia visualmente ausencia de importes y cero explícito.
Cuando ningún renglón tiene precio muestra **Sin importes definidos**; si solo algunos tienen importe usa **Subtotal
valorado**. Esto no valora conceptos pendientes, convierte monedas ni modifica el total validado por Laravel. El
documento de estimación conserva sus propias etiquetas y referencias.

Evidencia, controles operativos y límites en el [informe 6.3.1](informe-etapa-6-3-1.md).

## Reglas económicas combinadas — bloque A de 6.4

reglas_combinadas y condiciones_regla conservan las reglas individuales existentes. Cada grupo pertenece a un servicio y
a un adaptador local de concepto. AND exige todas, OR al menos una; se reutilizan equals/not_equals para selección única
y contains/not_contains para múltiple. Ausente u oculta no satisface ninguna condición negativa. Se combinan únicamente
preguntas con opciones estables. Cada grupo cumplido aporta sus unidades una vez; ServiceCatalog aplica el modo vigente
del concepto. Las reglas y condiciones activadas se capturan dentro de cada ítem y participan en la huella de revisión.
Migración 000800 aplicada en la base local, lote 33.

## Porcentajes y orden económico — bloque B de 6.4

**Disponibilidad:** código y esquema habilitados en SQLite local. 000800 y 000900 aplicadas con autorización el
28/11/2026, lotes 33 y 34. Se preservaron las 54 tablas previas comparadas;
ver [registro operativo](aplicacion-migraciones-6-4.md).

La migración 000900 amplía **modalidades_precio_adicionales** con **tipo_importe** (importe por defecto / porcentaje) y
**porcentaje** nullable. No modifica las tablas de precios ni guarda importes derivados. La misma fila única por versión
e identidad específica/compartida conserva modalidad de cotización y tipo de importe como dimensiones independientes. La
tasa admite 0–100 con hasta dos decimales, validada en servidor. Las filas anteriores conservan tipo importe y tasa
nula; no se convierten conceptos existentes.

Orden determinista de ServiceCatalog::calculate:

1. Cargar preguntas activas en orden; filtrar visibilidad y quitar respuestas ocultas.
2. Validar respuestas y resolver IDs de selección y cantidades.
3. Leer tarifa vigente y base aplicable al segmento; conservar el respaldo heredado para referencias anteriores.
4. Evaluar reglas individuales y grupos combinados, ordenados por ID. Cada grupo satisfecho aporta sus unidades una vez.
5. Recorrer conceptos activos por ID y resolver identidad local/central, modalidad y unidades.
6. Si está a cotizar, conservar unidades y dejar importes nulos. Si es porcentual tarifario activado, aplicar una vez
   sobre base; en los demás casos, usar precio unitario y modo actual.
7. Redondear cada línea al centavo y sumar con EconomiaEstimada; si hay pendientes, conservar subtotal conocido sin
   total definitivo.

**Porcentaje::importe** es una operación monetaria pura, compartida por las referencias públicas y el motor. Trabaja con
base en centavos y tasa en centésimas: redondea al centavo una sola vez. No decide tarifas ni activaciones. El frontend
no calcula porcentajes monetarios. Las referencias de incluidos aplican cada tasa al segmento correspondiente,
excluyendo los otros incluidos. El concepto de segmento heredado se reconoce para no tomar su cero técnico como base
porcentual real.

Un porcentaje activado por cantidad, defecto, reglas simples o varios grupos produce una sola línea con cantidad
efectiva 1. La modalidad a cotizar conserva sus cantidades actuales. En servicios adicionales cada cálculo usa su propia
base y el tipo heredado; la cantidad global de unidades del servicio adicional conserva la multiplicación del subtotal
de ese servicio, igual que el cargo único existente. No hay deduplicación por solicitud.

La ausencia de tasa produce **porcentaje_faltante**; una base inaplicable produce **base_porcentual_faltante**. Ambos
derivan a revisión y mantienen los demás importes conocidos. Cero explícito produce una línea calculada de cero. Los
consumidores siguen recibiendo también los estados generales compatibles de revisión.

### Versionado e instantáneas nuevas

PreciosCatalogo conserva tipo y tasa al copiar versiones de servicios, compartidos o tarifas completas. La tasa
compartida tiene una sola fuente central. Los importes monetarios antiguos se conservan, aunque no se usen mientras el
concepto sea porcentual o a cotizar.

Cada ítem nuevo incorpora tipo_importe, porcentaje, base_porcentual (extremos, ámbito e ID de segmento), importe
resultante, reglas_activadas y condiciones satisfechas, además de la identidad, unidades, moneda/tarifa/CCL del cálculo.
RecorridoSolicitud y EstimateStore ya conservan el ítem completo; no requieren reconstruir tablas históricas. Los
registros previos no se rellenan ni recalculan.

RevisionPrevisualizacion incorpora tasa, base y predicados económicos estables. No incorpora nombres ni textos de esas
condiciones en la huella: cambiar un rótulo no cambia el precio ni la revisión económica. El snapshot sí conserva las
descripciones que existían al estimar.

### Endpoint adicional

POST **/admin/servicios/{service}/reglas-combinadas** guarda o edita grupos locales, con permiso de Administración y
límite de frecuencia. Los demás guardados utilizan los endpoints existentes y agregan tipo_importe/porcentaje. Se
conserva la sincronización simple de estimation_rules desde Preguntas.

### Límites

Condiciones económicas por opciones estables: selección única/Sí-No con equals/not_equals y múltiple con
contains/not_contains. Entre 2 y 20 condiciones, AND/OR sin anidamiento. Cantidad y texto siguen disponibles como
preguntas, pero no son fuentes de estos predicados por opción. No se agregan expresiones numéricas libres, scripts,
descuentos, porcentajes compuestos ni condiciones de visibilidad combinadas.

```mermaid
flowchart TD
    A[Respuestas validadas y visibles] --> B[Reglas simples y grupos AND u OR]
    B --> C[Conceptos activos y unidades]
    C --> D{Modalidad de precio}
    D -->|A cotizar| E[Conservar unidades y revisión]
    D -->|Tarifario| F{Tipo de importe}
    F -->|Importe| G[Precio unitario por modo vigente]
    F -->|Porcentaje| H[Una vez sobre la base del segmento]
    G --> I[Sumar líneas conocidas en centavos]
    H --> I
    E --> I
    I --> J[Snapshot y total o subtotal parcial]
```

Detalle de archivos y evidencias: [informe 6.4](informe-etapa-6-4.md).

## Separación de referencias externas — etapa 7

`ServiceCatalog::calculate` y sus tablas económicas no se modificaron. Las tablas `referencias_*` pertenecen a consulta
administrativa: no se leen desde el simulador, el estimador, `RecorridoSolicitud` ni los snapshots.
`ConsultasReferencias` lee `PreciosCatalogo` únicamente para comparar precios propios vigentes con correspondencias
revisadas, sin publicar una tarifa. La conversión histórica declarada en una referencia nunca reemplaza el CCL del
cálculo comercial.

El importador remoto anterior, que escribía tarifas comerciales, fue retirado y reemplazado por
validación/previsualización/confirmación de archivos externos. Los comandos y endpoints de compatibilidad fallan
explícitamente sin modificar precios.
Ver [arquitectura y rutas](referencias-tarifarias-externas.md#arquitectura-y-rutas). El cierre de etapa 7 incluye
pruebas de invariancia del cálculo, los precios y las estimaciones guardadas.

## Presentación común del documento

Los detalles de presupuesto, solicitud enviada y estimación guardada comparten el membrete de
`HojaDocumento.vue` y la distribución de hoja y acciones de `DetalleDocumental.vue`. La estimación guardada usa
la base, los conceptos, la moneda y el CCL de su instantánea. La solicitud presenta sus fechas, contacto, servicios
y respuestas.

El editor, Gestión y el cliente usan `DocumentoPresupuesto.vue` dentro de `MarcoDocumento.vue`. El ancho de la hoja
determina cuándo se apilan Cliente y Proveedor y cuándo se ajustan las columnas de importes. El resumen de importes
también se usa en el visor móvil y en la confirmación. La muestra pública usa la variante compacta de la misma hoja.
El PDF usa el mismo logo blanco y la paleta de `paleta-documental.css`. Blade conserva la composición A4 y la
repetición de encabezados de tabla al paginar.

`DocumentoEstimacion.vue` reutiliza la hoja de `DocumentoPresupuesto.vue` para la solicitud del cliente.
`presentacionEstimacion.js` formatea su resumen y presenta los renglones recuperados de la instantánea. El proveedor de
la solicitud lee los campos comerciales de `Organizacion::datosParaEstimacion()`. El simulador tiene una presentación
técnica independiente: las preguntas y el resultado se muestran en una sola columna en todos los anchos, sin alterar el
cálculo.

`AsistenteEconomico.vue` distribuye ambos paneles en dos columnas cuando hay más de 850 px útiles. En menos espacio,
`ResumenDocumentoMovil.vue` activa el diálogo fullscreen de Vuetify, cuyo cuerpo tiene el único desplazamiento. La hoja
en edición se ajusta al ancho disponible. Las vistas de versiones emitidas y sus PDF conservan su presentación y su
emisor guardado.

En los asistentes, la hoja compartida muestra Cliente y Proveedor en dos columnas; la consulta de contenedor de hasta
420 px las apila. Al montarse, el asistente solicita a `PublicLayout.vue` que desmonte el menú y quite su columna. Al
desmontarse, libera la solicitud y el layout recupera el estado del menú. Las migas, el navbar y el espaciado se
resuelven por separado del menú lateral. Este documento no se utiliza en el simulador administrativo.

Distribución vigente al 29/11/2026. `PublicLayout.vue` aplica un solo `v-container fluid` con `px-4 px-md-6` a las
pantallas de la plataforma. La vista toma el ancho útil restante del layout y conserva su espaciado vertical mediante
`.page`; `py-0` evita sumar el relleno vertical de Vuetify. `AsistenteEconomico.vue` reparte su ancho útil 55/45 con 32
px de separación (16 px en celular). El formulario del cliente dispone sus campos en una columna.
`TarjetasTipoCliente.vue` reutiliza `SelectorSegmentado.vue` y presenta las referencias de `data.references` por
`clave_segmento`, conservando los IDs del formulario. Solo convierte importes publicados para visualización ARS/USD con
el CCL disponible; no calcula adicionales ni sustituye al motor. El simulador administrativo mantiene su vista técnica y
menú habitual. No se modifican el motor, los snapshots ni las versiones emitidas.

La selección usa tonos de la paleta institucional: turquesa para el fondo y el tilde, con mayor contraste en el estado
activo. Las preferencias muestran solo Pesos/Dólares y Con IVA/Sin IVA; los nombres de grupo se conservan como etiquetas
accesibles.

El documento presenta el nombre de cada servicio junto a su importe, sin repetir «Precio base» ni «Subtotal conocido»
en cada fila. Muestra la descripción breve del catálogo bajo el servicio y cambia la cabecera «Estimado» por «Subtotal».
El estado parcial se expresa como «Total» en el recuadro azul, mientras las respuestas pendientes siguen visibles. El
subtotal y el total se rotulan de forma breve, sin «orientativo» ni «estimado». La cotización CCL aplicada se muestra
con su equivalencia en pesos cuando está disponible. Los
chips de estado tienen fondos tintados con borde semántico contrastado y sombra sutil. El selector público rotula la
descripción bajo «Descripción del servicio» y también lo hace al reabrir una estimación guardada.

En los conceptos del presupuesto formal, la descripción del catálogo se conserva separada como texto base. El emisor
puede agregar un «Alcance adicional» por concepto; ambos campos quedan guardados en la versión del presupuesto.

En el documento de estimación, las tarjetas de servicios adicionales y los bloques de Cliente/Proveedor usan fondo blanco
y sombra; los otros paneles mantienen el fondo gris claro. El desglose de cada adicional presenta el nombre y descripción
del servicio como encabezado y pone el precio base y los conceptos en filas de importe, dentro de la columna Subtotal.

En Gestión, `EditorPresupuesto.vue` actualiza el documento con los importes ingresados y conserva subtotal, IVA y plan
de pago. `VistaPreviaPresupuesto.vue` usa ese resultado para el resumen móvil y mantiene la confirmación del envío o la
emisión. El guardado usa las mismas rutas de Laravel y las mismas reglas de validación, persistencia e historial.

Ajuste visual del 29/11/2026: `.documento-estimacion` limita el cierre económico a 360 px como máximo, alineado al borde
derecho, con fondo azul institucional y texto blanco. ARS y CCL permanecen debajo. No afecta al presupuesto formal ni al
simulador técnico. `CatalogServicePrice.vue` y `ServiceDetail.vue` dejan de renderizar la atribución externa de CCL;
conservan la conversión y la cotización. `FuenteCotizacionCcl.vue` continúa disponible en Administración y sus demás
consumidores.

## Desglose orientativo e impuestos (29/11/2026)

El documento de estimación y el simulador muestran el subtotal conocido y, si el cálculo está completo, el total
orientativo **sin IVA**. El IVA no se calcula en `ServiceCatalog::calculate`: la tasa se define recién al preparar el
presupuesto formal (`budgets.tax_rate`). Por eso ambos muestran «A definir en el presupuesto formal» y no suman una tasa
ficticia. Los conceptos pendientes mantienen el importe conocido como subtotal, sin presentarlo como total definitivo.
Las vistas de estimación permiten alternar entre ARS y USD cuando el cálculo o su snapshot incluye CCL. Cada importe se
convierte con esa cotización y se presenta en una sola moneda; no se agrega un segundo importe equivalente.

En el presupuesto formal, `EditorPresupuesto.vue` muestra desde el primer paso una elección compacta **Con IVA / Sin
IVA** y la tasa editable. Los presupuestos nuevos comienzan con `tax_rate = 21`; al elegir Sin IVA la tasa enviada es
cero, y al volver a Con IVA se restaura la última tasa elegida. Al editar, se conserva la tasa guardada, incluso si es
cero. `DocumentoPresupuesto.vue` y el resumen leen el mismo `budgets.tax_rate`, así que la selección llega al subtotal,
al IVA y al total del presupuesto emitido. Esta configuración no altera el cálculo orientativo sin IVA explicado arriba.

`SelectorMonedaEstimacion.vue` y `monedaEstimacion.js` aplican la vista ARS/USD a las tarjetas de Particular/PyME/Empresa,
los adicionales, las vistas previas y el documento de las estimaciones nuevas y solicitudes. El estado de moneda se
comparte desde el formulario y convierte cada importe con el CCL de la respuesta o referencia. El selector se presenta
debajo de las opciones de tipo de cliente; el resumen y la hoja siguen esa elección y muestran una sola moneda. Si no
hay CCL, se conserva la moneda de origen y el selector no se habilita. La vista de estimaciones guardadas conserva su
selector propio y presenta los importes netos; las nuevas estimaciones permiten alternar la presentación con o sin IVA.

En el formulario de estimación/solicitud, `SelectorIvaEstimacion.vue` permite ver los importes **Con IVA** o **Sin IVA**
y editar la tasa (21 % inicial). La preferencia solo modifica la presentación: las tarjetas y totales incluyen el IVA
elegido, el desglose conserva los valores netos y el cálculo/snapshot persistido no cambia. El presupuesto formal
continúa guardando su propia tasa mediante `CamposIva.vue`.

Al iniciar una solicitud desde una estimación guardada, `FormularioSolicitud.vue` conserva y muestra la selección
Particular/PyME/Empresa de la instantánea como solo lectura. La hoja mantiene el precio calculado de esa estimación; el
cliente debe editarla para generar otra con un segmento diferente.

El segmento Particular/PyME/Empresa es obligatorio en las estimaciones confirmadas: el control de radio bloquea el avance
del formulario y `ServiceCatalog::calculate` devuelve un error si falta la respuesta. Las previsualizaciones pueden
seguir mostrando un cálculo incompleto mientras se completa el formulario.

## Desvinculaciones y bajas seguras (29/11/2026)

`preguntas_desvinculadas_servicio` registra exclusiones por servicio; `ServiceCatalog::questions` las filtra antes de
validar o calcular. El ID y las respuestas previas de cada pregunta se conservan; restaurar borra solo la exclusión.
`AccionesConfiguracionEconomicaController` impide alterar la pregunta del sistema y bloqueará el borrado si existen
dependencias o respuestas históricas, incluidas las instantáneas JSON. Las reglas simples y combinadas pueden
desactivarse. Su eliminación exige que el servicio no tenga estimaciones ni solicitudes históricas. Eliminar una regla
simple equivale a retirar su asociación respuesta–concepto. Estos endpoints no calculan importes ni reescriben
snapshots.
