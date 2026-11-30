# Informe de etapa 6.4 — reglas combinadas y adicionales porcentuales

Actualizado: 28 de noviembre de 2026.

**Actualización operativa posterior a la entrega:** el usuario autorizó el respaldo y la aplicación local de
000800/000900. Ambas fueron aplicadas en lotes 33/34, con datos conservados. El informe siguiente registra el cierre
original de implementación; el estado operativo vigente está
en [Aplicación de migraciones 6.4](aplicacion-migraciones-6-4.md).

## 1. Resultado y diagnóstico inicial

Se completaron los dos bloques autorizados sobre **abdf2c9**, manteniendo las funcionalidades anteriores. El bloque A
quedó registrado en **9355339**. El bloque B y el cierre de documentación corresponden al commit **feat: incorporar
adicionales porcentuales versionados**, identificable junto con este informe.

**Las migraciones nuevas NO se aplicaron a la base de trabajo.** La implementación se verificó en SQLite aislada y en
una copia consistente de la base real. La interfaz detecta el esquema pendiente y deshabilita la configuración nueva
hasta su aplicación autorizada. No se modificaron precios comerciales, snapshots, importador, pagos, aceptación ni
proyectos. No se hizo push ni se inició la etapa 7.

La auditoría confirmó que:

- estimator_questions/estimator_options ya ofrecen identidad estable, selección simple/múltiple y Sí/No.
  VisibilidadPreguntas ya resuelve cuatro predicados compatibles y rechaza respuestas ausentes para negativos.
- estimation_rules exige una opción por fila. Transformarla para admitir grupos requeriría cambiar su contrato y la
  sincronización de Preguntas; se conservaron filas, IDs y finalidad originales.
- service_components conserva el contexto local incluso cuando apunta a shared_components. Las reglas nuevas también
  apuntan al adaptador local para aislar cada servicio.
- component_prices y shared_component_prices exigen importes monetarios; guardar allí un porcentaje o su resultado
  duplicaría fuentes y confundiría monedas.
- modalidades_precio_adicionales ya tiene una única fila por identidad y versión: permite ampliación incremental sin
  reconstruir precios ni convertir configuraciones existentes.
- ServiceCatalog, RecorridoSolicitud, EstimateStore y RevisionPrevisualizacion ya constituyen el recorrido compartido.
  Se reutilizaron sus contratos y los snapshots completos de ítems.

Estas decisiones se comunicaron antes de crear la estructura nueva. No se creó un segundo motor económico.

## 2. Arquitectura elegida

### Bloque A: reglas combinadas

**reglas_combinadas** guarda servicio, concepto local, nombre, combinador and/or, cantidad, estado y huella canónica.
**condiciones_regla** guarda IDs de pregunta/opción y operador. Las FK mantienen referencias; la unicidad impide
condiciones idénticas dentro de una regla y grupos duplicados en el mismo servicio. La huella normaliza el ID del
concepto y el orden de condiciones: IDs numéricos enviados como texto no evitan la detección de duplicados.

**ReglasCombinadas** evalúa predicados, reutilizando la comparación de VisibilidadPreguntas. No calcula dinero.
ServiceCatalog recibe cada grupo cumplido y agrega su cantidad una vez antes de aplicar ModoCobro. Preguntas sigue
siendo la entrada de vinculaciones simples y Estimación incorpora la configuración avanzada sin una quinta pestaña.

El guardado valida permiso, pertenencia, opciones activas, operador compatible, cantidad positiva hasta 10000 (cuatro
decimales), 2–20 condiciones y duplicados. No permite modificar grupos de otro servicio. Una regla existente puede
desactivarse aunque una dependencia haya quedado inactiva. Una pregunta u opción utilizada por grupos activos no puede
retirarse ni cambiar a un tipo incompatible sin desactivar primero esas reglas.

La visibilidad no se combina con estos grupos: las respuestas ocultas se descartan antes de evaluarlos. Desvincular un
compartido comprueba también dependencias combinadas, y el catálogo central permite consultarlas.

### Bloque B: porcentajes

000900 agrega **tipo_importe** y **porcentaje** a modalidades_precio_adicionales. La modalidad tarifario/cotizacion, el
tipo importe/porcentaje y el modo de unidades permanecen separados. Las filas existentes reciben tipo importe y
porcentaje nulo, sin cambiar importes ni activaciones.

La tasa específica o compartida tiene una sola fuente por versión. Cambiarla publica una tarifa nueva y copia los demás
precios/metadatos. No se persiste el importe monetario resultante como un segundo precio. Los precios unitarios
anteriores se conservan para su historial y para cambios posteriores de modalidad.

**Porcentaje** es una operación monetaria pura: convierte la base a centavos y la tasa a centésimas y redondea una vez
al centavo. Se reutiliza en el cálculo y las referencias públicas. El frontend muestra los resultados del servidor.

## 3. Reglas de cálculo exactas

1. Resolver preguntas activas y visibles, validar respuestas y quitar las ocultas.
2. Seleccionar base por ID estable de segmento y tarifa vigente. Las referencias heredadas conservan su mecanismo
   anterior; el cero técnico de segmentos no se usa como base porcentual ficticia.
3. Cargar reglas individuales y combinadas en orden de ID. AND exige todas sus condiciones; OR al menos una. Cada grupo
   aporta su cantidad una sola vez, aunque se cumplan varias condiciones.
4. Recorrer conceptos por ID, resolver su identidad específica/compartida, modalidad y unidades con los modos actuales.
5. Para **A cotizar**, conservar cantidades e importes nulos, sin inventar una tasa monetaria.
6. Para un **porcentual tarifario** activado, usar cantidad efectiva 1 y aplicar la tasa exclusivamente a los extremos
   de su base. No multiplicar por cantidades del concepto, respuestas o reglas repetidas.
7. Para los demás conceptos, conservar precio unitario y modo de cobro actuales.
8. Redondear las líneas al centavo y sumar mediante EconomiaEstimada. Si hay pendientes, conservar subtotal conocido sin
   un total definitivo.

Los operadores iniciales usan opciones estables: **equals/not_equals** para selección única/Sí-No y
**contains/not_contains** para múltiple. Respuesta ausente u oculta no satisface una condición negativa. Cantidad y
texto continúan como preguntas, pero no son fuentes de predicados por opción. No hay grupos anidados, scripts ni
expresiones arbitrarias.

La tasa admite **0–100 inclusive**, hasta dos decimales. No se detectó una incompatibilidad comercial que exija otro
límite para esta etapa. Cero es válido; tasa ausente requiere revisión. Si falta la base, el porcentual no se considera
gratis y se conservan otros importes conocidos. No se capitalizan tasas ni se implementan descuentos.

La cantidad global del servicio adicional conserva la multiplicación de su subtotal, como ocurría con cargo único por
servicio. La tasa se aplica una vez dentro de cada cálculo de servicio; no hay deduplicación por solicitud ni cambio del
ámbito general del cargo único.

### Ejemplos ilustrativos

| Caso                                          | Resultado                                                              |
|-----------------------------------------------|------------------------------------------------------------------------|
| Base USD 800 + fijo USD 120 + 20 % sobre base | USD 1080: adicional porcentual USD 160.                                |
| Base USD 800–1000 + 20 %                      | Adicional USD 160–200; total USD 960–1200.                             |
| Base USD 800 + 20 % + 10 %                    | USD 1040; ambas tasas usan USD 800.                                    |
| Base USD 800 y tasa explícita 0 %             | USD 800, con línea porcentual de cero calculada.                       |
| Base ausente, fijo USD 120 y porcentaje       | Subtotal conocido USD 120; porcentaje pendiente, sin total definitivo. |
| Fijo, porcentaje y concepto a cotizar         | Subtotal de las líneas conocidas y revisión profesional.               |

Los importes anteriores son fixtures de prueba; no se aplicaron al tarifario comercial.

## 4. Snapshots y revisión económica

Cada ítem nuevo conserva identidad local/central, reglas combinadas activadas, condiciones con IDs y cumplimiento,
reglas individuales, tipo de importe, tasa, base utilizada, cantidad efectiva e importe resultante. La moneda, versión y
CCL se conservan en el snapshot del cálculo y de cada servicio adicional.

EstimateStore y RecorridoSolicitud ya guardan el ítem completo: no se alteran estimaciones anteriores ni se inventa
información histórica ausente. Una edición posterior de tasa o grupo solo afecta cálculos nuevos.

La huella de RevisionPrevisualizacion incorpora predicados estables, tasa y base. Se excluyen rótulos de
reglas/preguntas de esa normalización: cambiar un texto no modifica la economía ni genera por sí solo otra huella. Los
cambios de condiciones/unidades que sí afectan una activación y los cambios tarifarios se detectan. El snapshot conserva
además las descripciones legibles originales.

## 5. Administración, simulador y cliente

- **Estimación:** creación/edición de AND/OR, concepto, cantidad, condiciones, estado y descripción legible. Advierte
  activaciones redundantes; no convierte reglas simples.
- **Precios y adicionales / catálogo central:** formularios compartidos para modalidad económica y tasa. Un porcentual
  indica Una vez por servicio; no muestra un modo acumulativo como si multiplicara la tasa.
- **Preguntas:** selector existente con chips y porcentaje de solo lectura, sin modificar nombres ni duplicar moneda. Se
  conservan las mejoras de 6.3.1.
- **Simulador:** muestra porcentaje, importe y grupo que activó el concepto, con resultado completo o parcial.
- **Cliente:** explicación comercial de la tasa sobre base; conserva el desglose dinámico y el documento desplegable. No
  muestra controles técnicos de AND/OR.
- **Gestión:** consulta porcentajes, importes históricos y grupos activados desde el snapshot.

La prueba visual encontró un defecto previo del simulador: una respuesta múltiple sin inicializar producía un booleano
en el primer clic, rechazado correctamente por el servidor. Se inicializan ahora arreglos para las preguntas múltiples
visibles; al ocultar o reiniciar se conserva ese contrato. Se verificaron selección múltiple, reinicio y nuevo cálculo
real, sin flexibilizar validaciones económicas.

## 6. Migraciones y datos

| Migración                                          | Cambio                                                             | Estado de trabajo       |
|----------------------------------------------------|--------------------------------------------------------------------|-------------------------|
| 2026_11_28_000800_reglas_economicas_combinadas.php | Dos tablas de grupos y condiciones, sin adaptar reglas existentes. | Pendiente, no aplicada. |
| 2026_11_28_000900_porcentajes_versionados.php      | Dos columnas incrementales en metadatos versionados.               | Pendiente, no aplicada. |

Verificadas en SQLite **3.39.2** en bases limpias de prueba y sobre copia consistente mediante VACUUM INTO de la base
local. Se compararon las **54 tablas previas** y todas sus columnas anteriores salvo el registro de migraciones: ninguna
diferencia de filas, importes, relaciones o snapshots. Integridad **ok** y cero violaciones FK. La copia recibió las
migraciones en lotes 33 y 34; esos lotes no se aplicaron a la base de trabajo.

Al volver el servidor a su base original, la comparación comercial sigue sin diferencias. La tabla **sessions** varía
por uso normal del servidor; se registra expresamente esa diferencia, sin restaurarla ni alterar sesiones de usuarios.
La base de trabajo conserva integridad y no registra 000800/000900. El servidor responde HTTP **200**
en http://127.0.0.1:8010/.

Evidencia en [migraciones.json](capturas/etapa-6-4/migraciones.json). No se ejecutaron seeders ni operaciones
destructivas sobre la base real. La rama de compatibilidad MySQL no se verificó contra un servidor MySQL.

**Procedimiento pendiente, requiere autorización expresa:** detener escritores, confirmar entorno/ruta, generar respaldo
consistente y verificarlo, registrar migraciones/conteos, aplicar 000800 y luego 000900, comparar datos e integridad y
reiniciar. Si hiciera falta recuperación, evaluar primero los datos posteriores y restaurar una copia íntegra con
escritores detenidos. No ejecutar un rollback de metadatos ya utilizados sin analizar su impacto histórico. No se aplicó
ni recuperó la base de trabajo en esta etapa.

## 7. Pruebas automatizadas y regresiones

| Referencia       | Aprobadas | Fallas conocidas | Aserciones |
|------------------|----------:|-----------------:|-----------:|
| abdf2c9          |       153 |                3 |       3761 |
| Bloque A inicial |       164 |                3 |       3802 |
| Cierre 6.4       |   **183** |            **3** |   **3882** |

Se incorporaron **30 pruebas y 121 aserciones** en ReglasCombinadasTest y AdicionalesPorcentualesTest. La suite no está
totalmente verde por las tres fallas preexistentes.

Cobertura: AND/OR con todas/algunas/ninguna; respuestas ausentes/negativas y ocultas; múltiple y Sí/No; contexto,
opciones y operadores inválidos; duplicados incluso con IDs como texto; reglas individuales y modos existentes;
aislamiento de preguntas generales; snapshots y cambios de grupo; tres segmentos; específico/compartido; tasa
cero/ausente/inválida; base fija/rango/faltante; porcentajes simultáneos; redondeo; cantidades y activaciones repetidas;
combinación de fijo, porcentual y a cotizar; versionado de tarifa; servicios adicionales; equivalencia entre simulador,
preview y definitivo; permisos.

**Comparación por nombre:** los 156 casos originales están presentes; 153 continúan aprobados y los mismos tres fallan
con sus causas anteriores. Las 30 pruebas nuevas pasan. No se detectaron casos originales omitidos, pruebas eliminadas,
saltadas ni regresiones nuevas. La evidencia individual está
en [comparacion-pruebas.json](capturas/etapa-6-4/comparacion-pruebas.json).

| TariffImportTest                                                       | Causa sin modificar                                                  |
|------------------------------------------------------------------------|----------------------------------------------------------------------|
| test_import_creates_a_version_with_provenance_and_is_idempotent        | RuntimeException por configuración específica ausente en su fixture. |
| test_network_failure_keeps_the_current_tariff                          | No existe el comando synaux:tarifario.                               |
| test_only_admin_can_import_and_invalid_currency_conversion_is_rejected | Ruta de importación devuelve 404 frente a 403 esperado.              |

npm run build y git diff --check: correctos. No se modificó el importador ni sus pruebas.

## 8. Verificación visual

Se sirvió transitoriamente una base SQLite nueva y cuentas de QA aisladas en la URL solicitada; después se restauró el
servidor con la base de trabajo. No se cambiaron permisos para usar cuentas internas como clientes.

**40 capturas** en **375, 768, 1024 y 1440 px**, con ancho de página igual al viewport y sin errores JavaScript
observados. Incluyen configuración AND/OR, porcentuales específicos/compartidos, alta real desde formulario, guardado
real de grupo, simulador completo/parcial, activaciones combinadas, referencia en Preguntas, cliente completo/parcial y
Gestión. La interfaz real confirmó USD 1080 y subtotal parcial USD 1080 al agregar un cotizable; reiniciar y elegir solo
el fijo devolvió USD 920.

Mediciones y comprobaciones: [verificacion.json](capturas/etapa-6-4/verificacion.json). Chrome de escritorio con
viewports móviles; no sustituye pruebas en equipos físicos u otros navegadores.

| Interfaz              | Capturas                                                                                                                                                                                             |
|-----------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| AND                   | [1440](capturas/etapa-6-4/01-regla-and-1440.png), [375](capturas/etapa-6-4/01-regla-and-375.png)                                                                                                     |
| OR                    | [1440](capturas/etapa-6-4/02-regla-or-1440.png), [768](capturas/etapa-6-4/02-regla-or-768.png)                                                                                                       |
| Específico porcentual | [1440](capturas/etapa-6-4/03-porcentual-especifico-1440.png), [375](capturas/etapa-6-4/03-porcentual-especifico-375.png)                                                                             |
| Compartido porcentual | [1440](capturas/etapa-6-4/04-porcentual-compartido-1440.png), [1024](capturas/etapa-6-4/04-porcentual-compartido-1024.png)                                                                           |
| Creación              | [Formulario](capturas/etapa-6-4/05-crear-porcentual.png)                                                                                                                                             |
| Simulador             | [Completo](capturas/etapa-6-4/06-simulador-completo-1440.png), [parcial móvil](capturas/etapa-6-4/07-simulador-parcial-375.png), [grupos activados](capturas/etapa-6-4/11-simulador-reglas-1440.png) |
| Cliente               | [Completo escritorio](capturas/etapa-6-4/09-cliente-completo-1440.png), [parcial móvil](capturas/etapa-6-4/10-cliente-parcial-375.png)                                                               |
| Gestión               | [Escritorio](capturas/etapa-6-4/08-gestion-1440.png), [móvil](capturas/etapa-6-4/08-gestion-375.png)                                                                                                 |
| Preguntas             | [Referencia de tasa](capturas/etapa-6-4/12-pregunta-referencia-porcentual.png)                                                                                                                       |

## 9. Archivos modificados

La siguiente lista corresponde al conjunto de ambos bloques frente a abdf2c9; las capturas y JSON se agrupan en
docs/capturas/etapa-6-4/.

- `app/Http/Controllers/Admin/AdicionalCompartidoController.php`
- `app/Http/Controllers/Admin/CatalogConfigurationController.php`
- `app/Http/Controllers/Admin/ReglaCombinadaController.php`
- `app/Http/Controllers/Admin/SimuladorEstimacionesController.php`
- `app/Http/Controllers/Admin/TariffController.php`
- `app/Http/Controllers/Estimates/EstimatePreviewController.php`
- `app/Services/Admin/CatalogConfiguration.php`
- `app/Services/Admin/PreciosCatalogo.php`
- `app/Services/Catalog/ModalidadPrecio.php`
- `app/Services/Catalog/Porcentaje.php`
- `app/Services/Catalog/ReglasCombinadas.php`
- `app/Services/Catalog/ServiceCatalog.php`
- `app/Services/Catalog/VisibilidadPreguntas.php`
- `app/Services/Estimates/RevisionPrevisualizacion.php`
- `database/migrations/2026_11_28_000800_reglas_economicas_combinadas.php`
- `database/migrations/2026_11_28_000900_porcentajes_versionados.php`
- `docs/README.md`
- `docs/guia-carga-de-servicios.md`
- `docs/guia-del-cliente.md`
- `docs/informe-etapa-6-4.md`
- `docs/motor-de-estimacion.md`
- `docs/reglas-del-ciclo-de-proyecto.md`
- `docs/roadmap.md`
- `docs/roles-y-capacidades.md`
- `resources/js/Components/Admin/ReglasEconomicasCombinadas.vue`
- `resources/js/Components/Admin/ServiceConfiguration.vue`
- `resources/js/Components/Admin/SimuladorEstimacion.vue`
- `resources/js/Components/Admin/TipoImporteAdicional.vue`
- `resources/js/Components/Estimates/PrevisualizacionCliente.vue`
- `resources/js/Components/Solicitudes/DesgloseEconomico.vue`
- `resources/js/Screens/Admin/AdicionalesCompartidos.vue`
- `routes/web.php`
- `tests/Feature/AdicionalesPorcentualesTest.php`
- `tests/Feature/ReglasCombinadasTest.php`

## 10. Documentación actualizada

Se
actualizaron [guía de carga](guia-carga-de-servicios.md), [guía del cliente](guia-del-cliente.md), [motor](motor-de-estimacion.md), [reglas de proyecto](reglas-del-ciclo-de-proyecto.md), [roles](roles-y-capacidades.md), [roadmap](roadmap.md), [índice](README.md)
y este informe. Se conservaron diagramas Mermaid y enlaces vigentes. Los ejemplos están identificados como ilustrativos
y no se publican credenciales.

## 11. Riesgos, límites y decisiones pendientes

- **Autorizar y aplicar 000800/000900** para habilitar esta capacidad en la base local. La implementación no está
  desplegada sobre esa base por la restricción expresa de esta etapa.
- El importador externo mantiene su deuda técnica, fuera del alcance.
- No se verificaron MySQL, otros navegadores ni dispositivos físicos.
- Se admiten condiciones por opciones y grupos planos, sin predicados sobre texto o cantidad, porcentajes encadenados,
  descuentos ni scripts.
- El límite 0–100 con dos decimales es el autorizado; no se detectó una decisión comercial bloqueante dentro de ese
  alcance.
- Cargo único y porcentuales conservan ámbito por servicio. Una deduplicación por solicitud requiere otra decisión
  comercial.
- Una sesión con una huella emitida antes del cambio de formato puede requerir volver a revisar la estimación; no se
  modifican sus snapshots guardados.
- Reglas y condiciones actuales son editables, mientras las estimaciones guardan su evidencia económica inmutable. No se
  presenta el historial de configuración de reglas como si fuera un tarifario de reglas completo.
- El catálogo administrativo sigue recibiendo las colecciones autorizadas completas; un volumen masivo podría justificar
  consultas/paginación de servidor en otra etapa.

## 12. Checklist y commits

- [x] Auditoría y modelado justificados antes de agregar estructuras.
- [x] Bloque A: AND/OR, configuración administrativa, integridad e historial.
- [x] Bloque B: porcentajes versionados sobre base, sin capitalización ni duplicación.
- [x] Pruebas automatizadas y comparación individual con abdf2c9.
- [x] Migraciones verificadas en SQLite aislada y copia local.
- [x] Sin aplicar migraciones en base de trabajo; datos comerciales preservados.
- [x] Verificación visual, 40 capturas y servidor restaurado.
- [x] Documentación funcional y técnica actualizada.
- [x] Roadmap actualizado.
- [x] Bloque A registrado en **9355339**.
- [x] Cierre B registrado con este informe: **feat: incorporar adicionales porcentuales versionados**.
- [x] Sin push y sin comenzar la etapa 7.
- [ ] Autorización expresa para aplicar las migraciones a la base de trabajo.
- [ ] Aprobación antes de iniciar etapa 7.
