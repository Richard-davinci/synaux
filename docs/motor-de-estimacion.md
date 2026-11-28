# Motor de estimación

Actualizado: 28 de noviembre de 2026.

## Arquitectura y estados

`ServiceCatalog::calculate` es el único motor económico. El simulador y la previsualización invocan ese mismo cálculo. `RecorridoSolicitud` coordina el principal y los servicios adicionales; no fija precios alternativos. Un cálculo incompleto o sin precio aplicable queda en modo manual/revisión con subtotal conocido, cuando existe.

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

`services.estimation_mode` distingue automático y profesional. `service_prices` contiene la base por tarifa. Cuando existen variantes, `service_segment_prices` reemplaza esa base según la opción del sistema elegida. La fila técnica cero no se ofrece como precio cuando falta una variante válida.

La pregunta se identifica por `clave_sistema=tipo_cliente`. Las opciones tienen `clave_segmento`: particular, pyme o empresa. Sus IDs se conservan al cambiar rótulos. Los servicios adicionales heredan el segmento principal mediante las opciones estables; sus preguntas particulares siguen validándose por separado.

## Preguntas, condiciones y reglas

`estimator_questions` pertenece a un servicio o es general. `estimator_options` conserva opciones e identidad. `estimation_rules` asocia una opción a un concepto local y una cantidad. Una respuesta puede activar múltiples conceptos; una selección múltiple no duplica IDs repetidos.

`VisibilidadPreguntas` filtra condiciones antes de validar y cobrar. `visibility_question_id`, `visibility_option_id` y `visibility_operator` permiten equals/not_equals/contains/not_contains sobre una pregunta anterior válida. Las respuestas ocultas se descartan. No hay porcentajes ni condiciones combinadas. `is_yes_no` conserva dos opciones Sí/No dentro de selección única, sin crear un motor aparte.

## Conceptos y modos de cobro

| Modo | Unidades cobradas por servicio |
| --- | --- |
| Heredado | Última cantidad ingresada, o cantidad por defecto, más unidades de reglas. |
| Único | Una unidad si se activa por defecto, cantidad o reglas. |
| Acumulativo | Suma de cantidades ingresadas, o defecto, más unidades de reglas. |
| Por cantidad | Suma de cantidades ingresadas; si no hay, unidades de reglas; si tampoco hay, defecto. |

Los valores numéricos válidos son mayores que cero y hasta 10000. Un opcional no elegido no agrega líneas. Un seleccionado sin precio conserva una línea pendiente: no es gratuito. Cero explícito es un precio válido. `EconomiaEstimada` suma solo importes conocidos y no presenta el subtotal parcial como total definitivo.

## Compartidos — etapa 6.2

Implementado; migración 000600 aplicada y verificada en SQLite local durante el cierre de 6.2.

`shared_components` aporta identidad central, descripción, unidad, modo y estado. `service_components.shared_component_id` convierte exclusivamente las filas nuevas vinculadas en adaptadores locales; las anteriores continúan específicas. Reglas y preguntas numéricas apuntan al adaptador local. `shared_component_prices` guarda una sola fila por identidad y `tariff_version_id`. No se usa `component_prices` como fuente independiente para esos vínculos.

Cambiar definición central repercute en cálculos nuevos de todos sus servicios. Cambiar el precio crea otra versión de tarifa y conserva filas anteriores. El vínculo se desactiva al desvincular; reglas activas, cantidades activas o asociaciones alternativas bloquean esa operación. El concepto central no se elimina. Desactivar centralmente excluye el concepto de cálculos nuevos; snapshots anteriores no cambian.

El cargo único se resuelve dentro de cada llamada al motor. Activarlo en principal y otro servicio cobra una vez en cada servicio; una cantidad de servicios adicionales puede multiplicar ese subtotal. No hay deduplicación por solicitud. Para una futura modalidad por solicitud se propone un ámbito explícito, con compatibilidad por defecto por servicio y una regla acordada para cantidades de servicios. Requiere aprobación comercial.

## Moneda, CCL y versiones

La versión vigente es la activa con fecha efectiva no futura más reciente (y mayor ID en empate). Editar precios de un servicio o concepto compartido publica una versión y copia los otros importes. El CCL aplicado vive en `cotizacion_ccl`; la consulta API necesita confirmación de aplicación y también admite carga manual. El fallback usa CCL/procedencia de tarifas heredadas. Cada cálculo captura moneda, tarifa, CCL y fuente disponibles.

La huella HMAC de `RevisionPrevisualizacion` incluye tarifa, CCL, base, conceptos y cantidades. El flujo vuelve a calcular y exige revisar cambios económicos antes de continuar. No se confía en importes enviados por el navegador.

## Endpoints

| Ruta | Uso |
| --- | --- |
| POST `/estimador/previsualizar` | Previsualización temporal pública/cliente, admite faltantes y devuelve huella. |
| POST `/estimador/calcular` | Cálculo validado del estimador. |
| POST `/solicitudes/preparar` | Validar y preparar el pedido en sesión. |
| POST `/acciones/guardar-estimacion` | Persistir la estimación del titular. |
| POST `/acciones/solicitud` | Guardar borrador/enviar solicitud con validación de propiedad. |
| POST `/admin/servicios/{service}/simular` | Simulación administrativa sin guardar pedido. |
| POST `/admin/servicios/{service}/precios` | Precios específicos y segmentos versionados. |
| GET/POST `/admin/tarifario/ccl` | Consultar/aplicar CCL. |
| GET/POST `/admin/adicionales-compartidos` | Pantalla y guardado de definición central. |
| POST `/admin/adicionales-compartidos/{shared}/precio` | Versionar precio central. |
| POST/DELETE `/admin/servicios/{service}/adicionales-compartidos/{shared}` | Vincular/desvincular con controles de dependencias. |

Las escrituras administrativas exigen el permiso real de Administración y los límites de frecuencia existentes. Las cuentas internas no acceden al recorrido comercial por asumir rol de cliente.

## Persistencia histórica

`EstimateStore` guarda `answers_snapshot`, `items_snapshot`, base, totales, moneda, tarifa y CCL/fuente. `RecorridoSolicitud` conserva también en cada adicional respuestas, segmento heredado, `pricing_reference`, `pricing_partial` y `pricing_breakdown`, con cantidades, precios unitarios y subtotales. El ítem compartido captura ID central además del ID local. Consultar estos registros no recalcula el precio actual. Datos antiguos ausentes no se inventan; la recuperación utiliza únicamente referencias disponibles.

## Archivos principales

- `app/Services/Catalog/ServiceCatalog.php`, `ModoCobro.php`, `TipoCliente.php`, `VisibilidadPreguntas.php`, `EconomiaEstimada.php`.
- `app/Services/Admin/PreciosCatalogo.php`, `CatalogConfiguration.php`.
- `app/Services/Solicitudes/RecorridoSolicitud.php`, `app/Services/Estimates/EstimateStore.php`, `RevisionPrevisualizacion.php`.
- Controladores `EstimatePreviewController`, `SimuladorEstimacionesController`, `CatalogConfigurationController`, `AdicionalCompartidoController` y `TariffController`.
- `ServiceConfiguration.vue`, `SimuladorEstimacion.vue`, `AdicionalesCompartidos.vue` y los componentes de solicitudes/previsualización.

## Ejemplo ilustrativo

Base USD 800 + tecnología USD 150 + logotipo USD 120 + imágenes USD 80 + tres secciones a USD 60 = USD 1330. Si el logotipo es cargo único y dos respuestas lo activan dentro del mismo servicio, sigue sumando USD 120. Si falta su precio, el subtotal conocido es USD 1210 y la estimación requiere revisión; ese subtotal no es el total final.

Ver [Carga de servicios](guia-carga-de-servicios.md), [Cliente](guia-del-cliente.md) y [Roadmap](roadmap.md).

## Modalidad económica versionada — 6.3

Implementada y verificada en SQLite aislado. La 000700 fue aplicada con autorización en la base SQLite local durante 6.3.1 (lote 32), sin diferencias en tablas previas.

`modalidades_precio_adicionales` guarda modalidad `tarifario`/`cotizacion` por `tariff_version_id` y una identidad local o central. En SQLite se comprueba que exactamente una de las FK esté presente. La ausencia de fila conserva `tarifario` para los conceptos existentes. La tabla no guarda importes. `ModalidadPrecio` resuelve metadatos; `ServiceCatalog` sigue siendo el único cálculo.

Se eligió una tabla incremental porque las tablas de precios exigen importes no nulos. Reconstruirlas o usar ceros ficticios confundiría falta de precio con gratuidad. La modalidad versionada es independiente de `modo_cobro` y conserva unidades y relaciones.

`PreciosCatalogo::guardarModalidad` publica una versión al cambiar modalidad, copiando importes vigentes sin borrarlos. Los compartidos tienen una sola modalidad central por versión para todos sus vínculos. Las publicaciones de servicio, compartido y tarifa completa copian estos metadatos. No se permite cargar precio compartido mientras está a cotizar.

Cada ítem nuevo captura `modalidad_precio` y `motivo_revision` (`a_cotizar`, `precio_faltante` o null). El resultado incorpora `motivos_revision` para respuestas pendientes, falta de base/tarifa y servicio profesional. Los adicionales los guardan en `pricing_breakdown`. Snapshots anteriores siguen leyéndose sin inventar modalidad histórica.

El simulador identifica `conceptos_a_cotizar` como revisión intencional y `conceptos_sin_precio` como configuración incompleta. La previsualización conserva su código genérico anterior por compatibilidad y agrega motivos específicos. El estado anterior `sin_precio` de ítems faltantes se conserva; los intencionales usan `a_cotizar`. La huella económica incluye modalidad además de importes y versión.

Un cotizable activo mantiene unidades y nombre, con importes/subtotales nulos; ignora para el cálculo los precios conservados. Al deseleccionar u ocultar la respuesta desaparecen la línea y su motivo. Un incluido a cotizar no invalida cobertura: su referencia pública se marca `partial` y se muestra como subtotal orientativo. El cargo único continúa por servicio.

Los formularios envían `modalidad_precio` por las rutas de guardado existentes. `DesgloseEconomico.vue` muestra a Gestión y al preparar presupuesto únicamente conceptos/precios del snapshot. No se añadieron pestañas ni otro endpoint de cálculo.

Ejemplo ilustrativo: base USD 800 + imágenes USD 120 + tres integraciones a cotizar + logotipo a cotizar = subtotal orientativo USD 920; no hay total definitivo. Con CCL ilustrativo 1700, el equivalente parcial es ARS 1564000.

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

No se modificó `ServiceCatalog::calculate`, los modos de cobro ni los snapshots. `CatalogConfiguration` incorpora metadatos de lectura para mostrar asociaciones heredadas que el servidor ya impedía desvincular. `CatalogConfigurationController` conserva el indicador de una pregunta binaria existente y exige el mismo par ordenado de IDs activos; rechaza eliminar, reemplazar o convertir sus opciones estructurales.

`presentacionAdicionales.js` centraliza rótulos de modos y concordancia de cantidades. El selector conserva el nombre guardado y comunica el origen específico/compartido mediante metadatos y descripción de opción. No añade sufijos al nombre ni moneda repetida.

`DocumentoEstimacionDesplegable.vue` reutiliza `DocumentoPresupuesto` con los mismos datos calculados y lo presenta a demanda, debajo de la previsualización dinámica. No introduce otro cálculo ni endpoint.

En un presupuesto formal, `DocumentoPresupuesto.vue` diferencia visualmente ausencia de importes y cero explícito. Cuando ningún renglón tiene precio muestra **Sin importes definidos**; si solo algunos tienen importe usa **Subtotal valorado**. Esto no valora conceptos pendientes, convierte monedas ni modifica el total validado por Laravel. El documento de estimación conserva sus propias etiquetas y referencias.

Evidencia, controles operativos y límites en el [informe 6.3.1](informe-etapa-6-3-1.md).

## Reglas económicas combinadas — bloque A de 6.4

reglas_combinadas y condiciones_regla conservan las reglas individuales existentes. Cada grupo pertenece a un servicio y a un adaptador local de concepto. AND exige todas, OR al menos una; se reutilizan equals/not_equals para selección única y contains/not_contains para múltiple. Ausente u oculta no satisface ninguna condición negativa. Se combinan únicamente preguntas con opciones estables. Cada grupo cumplido aporta sus unidades una vez; ServiceCatalog aplica el modo vigente del concepto. Las reglas y condiciones activadas se capturan dentro de cada ítem y participan en la huella de revisión. Migración 000800 pendiente en base de trabajo.
