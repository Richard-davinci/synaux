# Informe de la etapa 6.3 — conceptos sujetos a cotización profesional

Actualizado: 28 de noviembre de 2026.

## Arquitectura e implementación

Se incorpora una modalidad de precio independiente del modo de cobro. La definición económica se guarda por versión de
tarifa en `modalidades_precio_adicionales`, referenciada exclusivamente a un específico o a una identidad compartida.
`tarifario` es el valor implícito de conceptos existentes; `cotizacion` expresa una decisión profesional intencional.

Se eligió una tabla incremental de metadatos económicos porque las dos tablas existentes de precios exigen importes no
nulos. Así no se reconstruyen tablas históricas, no se usan importes ficticios y no se duplican precios. En SQLite se
validan por CHECK los valores de modalidad y la exclusividad de la identidad local/central. Las FK y restricciones
únicas preservan las referencias por versión.

| Situación                    | Resultado al seleccionar                                                                      |
|------------------------------|-----------------------------------------------------------------------------------------------|
| Precio configurado           | Se aplica el precio y el modo de cobro.                                                       |
| Cero explícito               | Se cobra cero y se conserva como concepto calculado.                                          |
| Precio no configurado        | Configuración incompleta; conserva subtotal conocido y deriva a revisión.                     |
| A cotizar por un profesional | Revisión intencional; conserva unidades, concepto y subtotal conocido, sin inventar un total. |

`ServiceCatalog::calculate` continúa como único motor. `ModalidadPrecio` solo resuelve metadatos. Los formularios
existentes de específicos y compartidos permiten seleccionar modalidad; las opciones de preguntas siguen vinculando los
mismos IDs y reglas. El selector conserva chips, precio de referencia/modo y la etiqueta A cotizar. No hay pestañas
nuevas.

Los cotizables no exigen precio para su cobertura, incluso si son incluidos por defecto. Las referencias públicas con
incluidos a cotizar quedan marcadas como parciales. El cálculo ignora los precios conservados de un concepto a cotizar,
mantiene cantidades según el modo existente y registra `modalidad_precio`, `motivo_revision` y los motivos de revisión
del cálculo. Desactivar la respuesta u ocultar su pregunta elimina tanto la línea como su motivo.

Cambiar modalidad publica otra versión y conserva precios anteriores. Volver a tarifario utiliza el importe conservado,
si existe; de lo contrario sigue siendo un precio faltante. La modalidad compartida tiene una única fuente por versión y
se aplica a todos sus vínculos. No se permite editar su precio central mientras está a cotizar. La edición habitual de
precios y el endpoint de tarifa completa copian también estas modalidades.

## Cierre de 6.2 y respaldo

Se confirmó entorno `local`, motor SQLite 3.39.2 y ruta `Z:/Proyectos/synaux/database/database.sqlite`. Se detuvieron el
proceso de Artisan y su servidor PHP antes de respaldar; no había workers de cola/escritura identificados para esa base.

Respaldo consistente mediante `VACUUM INTO`:

`Z:/Proyectos/synaux/database/backups/synaux-before-stage62-migration-2026-11-28.sqlite`

Se verificó integridad del respaldo y se compararon todas las filas antes de aplicar exclusivamente
`2026_11_28_000600_compartir_adicionales_entre_servicios.php`. Quedó aplicada en lote 31. La comparación posterior de
todas las columnas previas, incluidas relaciones, importes y snapshots, no detectó diferencias. Integridad correcta y
cero violaciones FK. No se ejecutaron seeders ni operaciones destructivas sobre la base de trabajo.

## Migración nueva

`2026_11_28_000700_modalidades_precio_adicionales.php` crea únicamente la tabla versionada de modalidades. No convierte
conceptos existentes ni modifica importes.

Se probó en SQLite temporal limpia y en una copia aislada de la base local: integridad correcta, ninguna violación FK y
ninguna diferencia en registros de tablas anteriores. **Estado al cierre original de 6.3: pendiente de autorización.
Aplicada posteriormente con autorización en 6.3.1; ver [informe de cierre](informe-etapa-6-3-1.md).** Con esquema
anterior, las lecturas mantienen modalidad tarifario y los controles de la modalidad nueva están deshabilitados.

La rama MySQL de Schema Builder no se ejecutó contra un servidor MySQL. El motor real verificado es SQLite. Antes de
aplicar localmente: detener escritores, respaldar y comprobar integridad, aplicar solo la migración autorizada, comparar
registros/relaciones/importes y reiniciar. La recuperación operativa debe partir de una copia comprobada, con escritores
detenidos, evaluando cualquier dato generado después del respaldo.

## Solicitud, estimador y Gestión

El simulador distingue cotización intencional, precios faltantes, segmento sin precio y respuestas pendientes. El
cliente ve los conceptos a cotizar y sus unidades, el subtotal orientativo y el equivalente ARS cuando hay cotización
disponible. Puede continuar y enviar el pedido cuando sus respuestas cumplen las validaciones; no se reduce la seguridad
ni la integridad económica.

Los snapshots conservan los conceptos y modalidades originales. Los servicios adicionales heredan el tipo de cliente y
conservan su propio desglose, cantidades y motivos. La huella de revisión incorpora modalidad para detectar cambios
durante el recorrido. No se reinterpretan snapshots antiguos que no guardaron estos metadatos.

`DesgloseEconomico.vue` presenta a Gestión cantidades, importes calculables y conceptos por valorar desde el snapshot.
Se reutiliza en el detalle de solicitud y el primer paso de preparación del presupuesto. Gestión completa los importes
profesionales en el presupuesto formal; no se asigna un precio automático a esos pendientes. No cambiaron aceptación,
pagos ni creación de proyectos.

El cargo único conserva el ámbito por servicio. No hay deduplicación por solicitud ni nuevas reglas combinadas o
porcentajes.

## Pruebas y comparación de regresiones

- Referencia de 6.2: 138 aprobadas, 3648 aserciones y tres fallas conocidas.
- Resultado: **152 aprobadas, 3750 aserciones y las mismas tres fallas conocidas**.
- Nuevas pruebas: 14, con 102 aserciones, en `ConceptosCotizacionTest`.
- Compilación Vite: correcta.

Se probaron específicos y compartidos, cero, precio faltante, combinaciones calculables/cotizables, cantidades,
condiciones Sí/No, deselección, adicionales, coincidencia simulador/previsualización/motor, persistencia del pedido y
lectura en Gestión, snapshots tras cambios de modalidad, cobertura, altas sin importes ficticios, validaciones y
permisos.

Los nombres y causas de los tres fallos siguen siendo los mismos en `TariffImportTest`: configuración requerida ausente
en el escenario de importación, comando `synaux:tarifario` inexistente y ruta de importar inexistente (404 frente a 403
esperado). El importador y sus pruebas no se modificaron. La comparación conserva las 138 pruebas aprobadas anteriores;
no se infiere ausencia de regresiones solo a partir del total.

## Capturas y verificación visual

Realizada en `http://127.0.0.1:8010/` con base y cuentas aisladas, 1440×1000 y 375×812. Después se restauró el servidor
a la base de trabajo. No se alteró el catálogo comercial ni permisos reales.

Ejemplo ilustrativo: USD 800 de base + USD 120 de imágenes + logotipo a cotizar + tres integraciones a cotizar =
subtotal orientativo USD 920, equivalente parcial ARS 1564000 con CCL 1700. Sin total definitivo. El mismo desglose
aparece en simulador, cliente y Gestión.

- [Crear específico](capturas/etapa-6-3/01-crear-especifico.png).
- [Editar específico](capturas/etapa-6-3/02-editar-especifico.png).
- [Específico, móvil](capturas/etapa-6-3/03-especifico-movil.png).
- [Compartido central](capturas/etapa-6-3/04-compartido.png).
- [Selector en preguntas](capturas/etapa-6-3/05-selector-conceptos.png).
- [Simulador](capturas/etapa-6-3/06-simulador.png) y [móvil](capturas/etapa-6-3/07-simulador-movil.png).
- [Solicitud en Gestión](capturas/etapa-6-3/08-gestion.png) y [móvil](capturas/etapa-6-3/09-gestion-movil.png).
- [Preparar presupuesto](capturas/etapa-6-3/10-preparar-presupuesto.png).
- [Cliente](capturas/etapa-6-3/11-cliente.png) y [móvil](capturas/etapa-6-3/12-cliente-movil.png).
- [Mediciones y errores JavaScript](capturas/etapa-6-3/verificacion.json): sin desbordamientos horizontales ni errores
  observados.

## Archivos modificados

- Nueva migración 000700 y `app/Services/Catalog/ModalidadPrecio.php`.
- `ServiceCatalog.php`, `PreciosCatalogo.php`, `CatalogConfiguration.php`, `RecorridoSolicitud.php`,
  `RevisionPrevisualizacion.php`.
- Controladores `AdicionalCompartidoController`, `CatalogConfigurationController`, `TariffController`,
  `SimuladorEstimacionesController` y `EstimatePreviewController`.
- `ServiceConfiguration.vue`, `AdicionalesCompartidos.vue`, `SimuladorEstimacion.vue`, `PrevisualizacionCliente.vue`.
- `DesgloseEconomico.vue`, `DetalleSolicitud.vue` de Gestión y `OrigenPresupuesto.vue`.
- `CatalogServicePrice.vue`, `ServiceDetail.vue`, `support/modalidadesPrecio.js`.
- `tests/Feature/ConceptosCotizacionTest.php`.
- Guías funcionales, motor, roles, ciclo, README, roadmap, actualización de cierre en informe 6.2, este informe y
  capturas.

## Pendientes y checklist

- [x] Código implementado.
- [x] Pruebas automatizadas y comparación por fallos/casos previos.
- [x] Verificación visual en escritorio y móvil con datos aislados.
- [x] Documentación funcional actualizada.
- [x] Documentación técnica y Mermaid actualizados.
- [x] Roadmap actualizado.
- [x] Commit registrado: el commit que incorpora este informe, consultable con `git log -- docs/informe-etapa-6-3.md`.
- [ ] Autorización y aplicación de 000700 en base de trabajo, seguida de comprobaciones.
- [ ] Aprobación antes de iniciar 6.4.

Riesgos y límites: MySQL y resoluciones intermedias no verificados; cambios centrales de modalidad repercuten en
cálculos nuevos de todos los servicios vinculados, preservando los anteriores. No se implementaron porcentajes, reglas
combinadas ni cargo único por solicitud. No se hizo push.
