# Informe de la etapa 6.2 — adicionales compartidos

Actualizado: 28 de noviembre de 2026.

Cierre posterior autorizado: la migración 000600 fue aplicada y comparada en SQLite local al iniciar 6.3. El estado
pendiente descrito en esta entrega quedó resuelto. Respaldo y verificaciones en [Informe 6.3](informe-etapa-6-3.md).

## Diagnóstico y decisión de arquitectura

Antes, reutilizar un concepto creaba una copia específica con nuevos vínculos y precios independientes. Las reglas,
preguntas de cantidad y referencias históricas usan IDs de `service_components`. Hacer nullable su propietario para
volverlo global obligaba a cambiar las comprobaciones de pertenencia y la interpretación histórica. Una tabla de
relación completamente nueva duplicaba esa función local.

Se eligió conservar `service_components` como concepto específico o adaptador local a una identidad nueva en
`shared_components`. La FK opcional identifica el compartido, un índice único impide repetirlo dentro del servicio y las
reglas existentes siguen usando el ID local. Los campos descriptivos locales son requisitos del esquema anterior; la
definición efectiva se lee desde el central. No son otra fuente de precios.

`shared_component_prices` guarda una fila por concepto y versión del tarifario. El motor utiliza esa fuente cuando
existe la FK; nunca interpreta un precio local como respaldo de un compartido. No se convirtió automáticamente ningún
concepto anterior.

## Implementación y versionado

- Sección Administración → Precios → Adicionales compartidos: alta, edición, activación, unidad, modo de cobro, precio
  versionado, servicios vinculados y detalle de reglas/cantidades dependientes.
- En las cuatro pestañas existentes se agregan vínculo, identificación del tipo y acceso a administración central. No se
  creó una quinta pestaña.
- Precios compartidos de solo lectura en el servicio y en Preguntas; se conserva el selector múltiple corregido y sus
  chips.
- Desvincular bloquea dependencias activas y asociaciones alternativas, conserva reglas históricas y desactiva el
  adaptador. El central permanece.
- `ServiceCatalog::calculate` conserva modos y tratamiento parcial. Cada ítem captura también identidad central y tipo
  de concepto en el snapshot JSON.
- Cambiar precio central publica una versión nueva, copia bases, segmentos, específicos y compartidos vigentes y
  reemplaza solo el precio central de la nueva versión. Editar un servicio también conserva los compartidos sin
  copiarlos a filas locales. Las tarifas completas del endpoint anterior conservan los centrales y rechazan precios
  locales para esos vínculos.
- La selección múltiple reveló que `distinct` de Laravel comprobaba componentes entre respuestas diferentes. Se corrigió
  para controlar duplicados dentro de cada respuesta, conservando la posibilidad de activar el mismo concepto desde
  varias opciones. El modo de cobro determina las unidades.
- La base de trabajo sigue admitiendo el código con esquema previo mediante comprobación de disponibilidad; la función
  central informa migración pendiente.

## Cargo único: ámbito y propuesta

Se conserva una vez por servicio calculado. Si principal y adicional activan el mismo compartido, ambos lo cobran; la
cantidad de un servicio adicional multiplica su subtotal conforme al comportamiento actual. Propuesta futura: un
atributo explícito de ámbito (servicio/solicitud), con valor por defecto servicio y una regla comercial para combinar
cantidades, servicios repetidos y conceptos sin precio. No se implementa sin esa decisión.

## Base de datos y etapa 6.1

La migración de condiciones 000500 quedó aplicada en SQLite local, lote 30. Se detuvieron escritores, se respaldó con
SQLite y se verificaron integridad, relaciones y conservación de las filas existentes. Respaldo local:
`Z:/Proyectos/synaux/database/backups/synaux-before-stage61-migration-2026-11-28.sqlite`. La revisión cliente aislada
confirmó aparición con Sí y ocultamiento con No.

La migración nueva es `2026_11_28_000600_compartir_adicionales_entre_servicios.php`. Crea dos tablas y agrega una FK
nullable e índices a `service_components`; no carga precios ni convierte datos. Se probó primero en SQLite aislado. La
reconstrucción de tabla de Laravel chocaba con índices internos del esquema original; se resolvió con ALTER TABLE ADD
COLUMN REFERENCES en SQLite y Schema Builder para MySQL. La copia aislada de la base real no presentó cambios de
registros previos ni violaciones FK. **000600 no se aplicó a la base de trabajo.**

## Archivos de código afectados

- `database/migrations/2026_11_28_000600_compartir_adicionales_entre_servicios.php`.
- `app/Http/Controllers/Admin/AdicionalCompartidoController.php`, `CatalogConfigurationController.php`,
  `TariffController.php`.
- `app/Http/Controllers/EspacioTrabajoController.php`, `routes/web.php`.
- `app/Services/Admin/CatalogConfiguration.php`, `PreciosCatalogo.php`.
- `app/Services/Catalog/ServiceCatalog.php`.
- `resources/js/Screens/Admin/AdicionalesCompartidos.vue`.
- `resources/js/Components/Admin/ServiceConfiguration.vue` y
  `resources/js/Components/Navigation/WorkspaceNavigation.vue`.
- `resources/js/Pages/EspacioTrabajo.vue`.
- `tests/Feature/AdicionalesCompartidosTest.php`.
- `AGENTS.md`, los cuatro documentos existentes, README, motor, guía cliente, roadmap, este informe y capturas.

## Resultados y regresiones

La línea base tenía 124 aprobadas y 3 fallas de `TariffImportTest`. La implementación agrega 14 pruebas aprobadas, 106
aserciones propias; la suite completa mantiene las 124 anteriores aprobadas, total 138 y 3648 aserciones, con las mismas
tres fallas y causas listadas en [Roadmap](roadmap.md). No se modificó el importador. Compilación `npm run build`
correcta.

Fixtures económicas y usuarios de prueba fueron creados exclusivamente en SQLite temporal. No se cambiaron precios
comerciales, estimaciones históricas ni permisos de cuentas reales. La URL 8010 se vinculó temporalmente a esa base para
la revisión y luego se restauró con la base de trabajo; responde HTTP 200. Los datos temporales no se incorporan al
repositorio.

## Capturas

La revisión usa dos compartidos ilustrativos y dos servicios. Simulador y cliente muestran USD 800 + USD 120 + USD 120 =
USD 1040 y ARS 1768000 con CCL 1700. El estado sin selección y los dos chips conviven sin segundo contorno en el modal.
La condición Sí/No muestra la pregunta de texto dependiente.

- [Central, escritorio](capturas/etapa-6-2/01-central-escritorio.png).
- [Vínculos por servicio](capturas/etapa-6-2/02-vinculos-escritorio.png).
- [Chips, escritorio](capturas/etapa-6-2/03-chips-escritorio.png).
- [Chips y selector vacío, móvil](capturas/etapa-6-2/04-chips-movil.png).
- [Central, móvil](capturas/etapa-6-2/05-central-movil.png).
- [Simulador, escritorio](capturas/etapa-6-2/06-simulador-escritorio.png).
- [Simulador, móvil](capturas/etapa-6-2/07-simulador-movil.png).
- [Cliente, escritorio](capturas/etapa-6-2/08-cliente-escritorio.png).
- [Cliente, móvil](capturas/etapa-6-2/09-cliente-movil.png).
- [Mediciones de ancho](capturas/etapa-6-2/verificacion.json).

## Pendientes y riesgos

Falta autorización para aplicar 000600 en la base de trabajo y comprobar allí el estado posterior. La migración se
verificó en SQLite, no contra MySQL. El catálogo central grande y resoluciones intermedias quedan para ampliar QA.
Desactivar o editar unidad/modo centrales afecta todos los cálculos nuevos: revisar dependencias antes de guardar; el
historial sigue leyendo snapshots. La modalidad por solicitud requiere definición comercial. La etapa 6.3 no se inició y
no se hizo push.

El checklist de cierre y los commits relevantes se mantienen en [Roadmap](roadmap.md). El commit correspondiente a esta
entrega se identifica mediante `git log -- docs/informe-etapa-6-2.md`; evita una referencia circular al hash dentro del
mismo commit.
