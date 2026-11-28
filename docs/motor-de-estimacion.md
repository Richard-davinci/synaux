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

Disponible en código, pendiente de aplicar la migración 000600 en la base de trabajo.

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
