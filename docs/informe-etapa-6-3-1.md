# Informe de etapa 6.3.1 — correcciones UI/UX y estabilización

Actualizado: 28 de noviembre de 2026.

## Resultado y alcance

Implementadas las correcciones autorizadas sobre los commits eaa970d y c5d059f. No se modificaron el motor económico,
precios comerciales, snapshots, aceptación, pagos, cantidades ni creación de proyectos. No se modificó el importador y
no se inició 6.4. No se hizo push.

## 1. Migración y respaldo

- Entorno confirmado: local; SQLite 3.39.2; base de trabajo: `Z:/Proyectos/synaux/database/database.sqlite`.
- Se detuvieron Artisan y su servidor PHP antes de respaldar. No se identificaron otros escritores de la aplicación.
- Copia consistente mediante `VACUUM INTO`:
  `Z:/Proyectos/synaux/database/backups/synaux-before-stage63-migration-2026-11-28.sqlite`. El respaldo permanece local,
  fuera del commit, sin publicar sus datos.
- Se aplicó exclusivamente `2026_11_28_000700_modalidades_precio_adicionales.php`: lote **32**, estado **Ran**. 000500 y
  000600 permanecen aplicadas en lotes 30 y 31.
- Comprobación final: integridad de base y respaldo **ok**, **cero violaciones FK**, **ninguna tabla previa con
  diferencias**. Se compararon todas las filas y columnas de las tablas del respaldo salvo el registro de migraciones,
  que necesariamente cambia.
- La migración incorpora la tabla versionada de modalidades. No cambia importes, relaciones anteriores ni snapshots. No
  se ejecutaron seeders ni operaciones destructivas en la base de trabajo.
- El primer comparador reutilizado de otra etapa omitía una columna y produjo un falso positivo; se reemplazó por la
  comparación exacta anterior. Ese resultado intermedio no se usó como prueba de conservación.
- Después de QA aislada, el servidor volvió a la base de trabajo; HTTP **200** en `http://127.0.0.1:8010/`. Se repitió
  la comparación exacta y conservó el mismo resultado.

Recuperación: detener los escritores y restaurar el respaldo íntegro, evaluando antes cualquier dato generado después de
la copia. No se ejecutó recuperación ni rollback. La rama MySQL no fue verificada contra un servidor MySQL; el motor
real es SQLite.

## 2. Correcciones realizadas

| Área                  | Resultado                                                                                                                                                              |
|-----------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Modal compartido      | Padding y espacios consistentes, checkbox de 18 × 18 px, etiqueta próxima, scroll interno y pie fijo; mismos rótulos que específicos.                                  |
| Simulador             | Subtotal orientativo con USD destacado, equivalente ARS separado y contador de conceptos a cotizar; notas repetidas resumidas.                                         |
| Preguntas             | Sí/No en listado; opciones estructurales sin papelera; protección del indicador, tipo e IDs en backend; chips removibles y ayuda contextual.                           |
| Selector de conceptos | Nombre guardado sin sufijos duplicados; origen y modo en metadatos; importe sin moneda repetida; vacío, foco, menú y chips comprobados.                                |
| Catálogo central      | Breadcrumb Administración / Adicionales compartidos; tabla compacta desde 1200 px, tarjetas debajo; búsqueda, filtros, paginación y consulta de vínculos/dependencias. |
| Servicio              | Acciones Agregar / Vincular / Reutilizar organizadas; específicos por defecto y según respuestas diferenciados; concordancias y dependencias heredadas visibles.       |
| Cliente               | Desglose dinámico principal; documento completo disponible en desplegable independiente y en panel móvil.                                                              |
| Presupuesto           | Campo vacío por definir, nunca gratuito implícito; cero explícito sigue visible; sin conversión automática de referencias históricas.                                  |

Se reutilizan SidePanel, FormField, AppButton, StatusBadge, AccionIcono, SelectorFilasPorPagina y DocumentoPresupuesto.
Se centralizan rótulos y concordancias en presentacionAdicionales.js. Se preservan Space Grotesk/Nunito y se aplican los
colores autorizados en los nuevos estilos, sin cambiar la paleta global ni pantallas ajenas.

### Organización del estimador del cliente

Mostrar simultáneamente el desglose dinámico y el documento completo duplicaba importes y ocupaba espacio. **Tu
estimación** conserva la prioridad y actualización del servidor. **Ver documento de estimación** permite abrir el mismo
documento con pedido y contacto, inicialmente plegado. Se mantiene la funcionalidad y el recorrido comercial, sin otra
fuente de precios.

### Presupuesto formal sin valorar

El subtotal histórico ilustrativo USD 920 pertenece a la solicitud. Un presupuesto formal inicial en ARS sin precios
tiene importes pendientes, por lo que **ARS 0** era una presentación confusa. Ahora muestra **Total por definir / Sin
importes definidos**. Al valorar solo algunas líneas muestra **Subtotal valorado**; al introducir cero explícito muestra
cero. No se propone ni aplica una conversión comercial automática ni se altera el cálculo que valida Laravel.

## 3. Archivos modificados

### Código y prueba

- `app/Http/Controllers/Admin/CatalogConfigurationController.php`.
- `app/Services/Admin/CatalogConfiguration.php`.
- `resources/js/Components/Admin/ServiceConfiguration.vue`.
- `resources/js/Components/Admin/SimuladorEstimacion.vue`.
- `resources/js/Components/Estimates/DocumentoEstimacionDesplegable.vue` (nuevo).
- `resources/js/Components/Presupuestos/DocumentoPresupuesto.vue`.
- `resources/js/Components/Presupuestos/OrigenPresupuesto.vue`.
- `resources/js/Components/Solicitudes/ResumenSolicitud.vue`.
- `resources/js/Screens/Admin/AdicionalesCompartidos.vue`.
- `resources/js/support/presentacionAdicionales.js` (nuevo).
- `resources/js/support/useNavigationContext.js`.
- `tests/Feature/ServiceConfigurationTest.php`.

No se creó otra migración: se aplicó la ya autorizada.

### Documentación

[Guía de servicios](guia-carga-de-servicios.md), [guía del cliente](guia-del-cliente.md), [motor](motor-de-estimacion.md), [reglas del proyecto](reglas-del-ciclo-de-proyecto.md), [roadmap](roadmap.md), [índice](README.md),
nota de cierre en [informe 6.3](informe-etapa-6-3.md), este informe y evidencias en [capturas](capturas/etapa-6-3-1/).
Se conservaron los diagramas Mermaid y enlaces previos.

## 4. Verificación visual y funcional

QA con base SQLite y cuentas temporales aisladas, servida transitoriamente en la URL solicitada. El catálogo real no
recibió fixtures. Se prepararon 34 compartidos, activos/inactivos, gratuitos, con precio, sin precio y a cotizar; dos
servicios vinculados y un tercero sin adicionales. El ejemplo ilustrativo usa base USD 800, imágenes USD 120, logotipo y
tres integraciones a cotizar, CCL 1700: subtotal USD 920 / ARS 1.564.000 y dos conceptos pendientes.

- Resoluciones **375, 768, 1024 y 1440 px**: catálogo, simulador, cliente y documento inicial del presupuesto.
- Menús, filtros combinados y búsqueda sin resultados; seis inactivos y un resultado al combinar con A cotizar;
  navegación a segunda página y reinicio de página al filtrar.
- Consulta separada de servicios vinculados y dependencias, modales específicos/compartidos y checkbox medido 18 px.
- Pregunta Sí/No sin eliminación estructural, condición que muestra preguntas de texto y cantidad; selector con dos
  chips, uno y ninguno; menú, foco y eliminación individual sin guardar cambios del fixture.
- Servicio sin adicionales: un solo mensaje con varias respuestas y ningún selector vacío.
- Cliente: cálculo dinámico, panel móvil y documento desplegable disponibles.
- Presupuesto: sin importes en cuatro anchos; cero ingresado expresamente visible como cero, sin guardar un presupuesto
  comercial.

**40 capturas**. Las mediciones principales guardadas en [verificacion.json](capturas/etapa-6-3-1/verificacion.json)
muestran ancho de página igual al viewport; las comprobaciones adicionales
en [comprobaciones.json](capturas/etapa-6-3-1/comprobaciones.json) también validan ausencia de desbordamiento en sus
capturas. No se observaron errores JavaScript. La revisión automatizada usa Chrome de escritorio con viewport móvil; no
reemplaza una prueba en dispositivos físicos ni todos los navegadores.

### Capturas destacadas

| Interfaz             | Evidencia                                                                                                                                                                                                                                                                                                                                                               |
|----------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Catálogo central     | [1440 px](capturas/etapa-6-3-1/01-catalogo-1440.png), [375 px](capturas/etapa-6-3-1/05-catalogo-375.png), [768 px](capturas/etapa-6-3-1/05-catalogo-768.png), [1024 px](capturas/etapa-6-3-1/05-catalogo-1024.png)                                                                                                                                                      |
| Modal compartido     | [Escritorio](capturas/etapa-6-3-1/03-compartido-1440.png), [móvil](capturas/etapa-6-3-1/04-compartido-375.png)                                                                                                                                                                                                                                                          |
| Dependencias         | [Vínculos](capturas/etapa-6-3-1/06-servicios-vinculados.png), [dependencias](capturas/etapa-6-3-1/07-dependencias.png)                                                                                                                                                                                                                                                  |
| Preguntas y selector | [Varios chips](capturas/etapa-6-3-1/11-selector-chips.png), [abierto](capturas/etapa-6-3-1/12-selector-abierto.png), [vacío/foco](capturas/etapa-6-3-1/13-selector-vacio-enfocado.png), [un chip](capturas/etapa-6-3-1/23-selector-un-chip.png), [vacío abierto](capturas/etapa-6-3-1/24-selector-vacio-abierto.png), [móvil](capturas/etapa-6-3-1/14-selector-375.png) |
| Sin adicionales      | [Escritorio](capturas/etapa-6-3-1/26-sin-adicionales.png), [móvil](capturas/etapa-6-3-1/27-sin-adicionales-375.png)                                                                                                                                                                                                                                                     |
| Simulador            | [1440 px](capturas/etapa-6-3-1/15-simulador-1440.png), [768 px](capturas/etapa-6-3-1/15-simulador-768.png), [375 px](capturas/etapa-6-3-1/15-simulador-375.png)                                                                                                                                                                                                         |
| Cliente              | [Escritorio](capturas/etapa-6-3-1/17-cliente-1440.png), [panel móvil](capturas/etapa-6-3-1/19-cliente-panel-375.png), [documento](capturas/etapa-6-3-1/20-cliente-documento-375.png)                                                                                                                                                                                    |
| Presupuesto          | [Sin valorar](capturas/etapa-6-3-1/28-presupuesto-sin-importes-1440.png), [móvil](capturas/etapa-6-3-1/28-presupuesto-sin-importes-375.png), [cero explícito](capturas/etapa-6-3-1/29-presupuesto-cero-explicito.png)                                                                                                                                                   |

## 5. Pruebas y comparación de regresiones

| Referencia  | Aprobadas | Fallidas | Aserciones |
|-------------|----------:|---------:|-----------:|
| Etapa 6.3   |       152 |        3 |       3750 |
| Etapa 6.3.1 |       153 |        3 |       3761 |

Nueva prueba: `ServiceConfigurationTest::test_yes_no_cannot_drop_replace_or_convert_structural_options`. Comprueba
rechazo de conversión, tipo incorrecto, opción eliminada y reemplazo de IDs; verifica un guardado válido conservando
identificadores. El archivo completo: 11 pruebas, 87 aserciones, todas aprobadas.

Las fallas conservan nombre y causa:

| TariffImportTest                                                       | Causa que persiste                                                                   |
|------------------------------------------------------------------------|--------------------------------------------------------------------------------------|
| test_import_creates_a_version_with_provenance_and_is_idempotent        | RuntimeException: fixture sin la configuración específica exigida por el importador. |
| test_network_failure_keeps_the_current_tariff                          | CommandNotFoundException: no existe synaux:tarifario.                                |
| test_only_admin_can_import_and_invalid_currency_conversion_is_rejected | La ruta de importación devuelve 404, la prueba esperaba 403.                         |

No se detectaron fallos nuevos en la suite comparada. La suite completa **no está totalmente verde** por esos tres casos
preexistentes. No se eliminó ni flexibilizó ninguna prueba para reducir fallos. `npm run build` y `git diff --check`:
correctos.

## 6. Riesgos y decisiones pendientes

- El importador sigue pendiente en un alcance autorizado propio.
- Cargo único continúa **por servicio**; cambiarlo a por solicitud requiere decisión comercial y otra etapa.
- No se introduce sugerencia de conversión USD/ARS en presupuestos formales. Si se desea, deberá acordarse fuente, fecha
  y confirmación de la conversión; actualmente Gestión ingresa los importes en la moneda elegida.
- Verificaciones limitadas a Chrome y viewports indicados; falta evaluación en dispositivos físicos y otros navegadores.
- La pantalla central filtra/pagina en cliente los datos que ya recibe el administrador. Un catálogo masivo podría
  justificar paginación en servidor en un alcance posterior; no se cambió el mecanismo económico ni de permisos.
- No hay una decisión comercial necesaria para usar estas correcciones. La etapa 6.4 queda sin iniciar hasta aprobación.

## 7. Checklist y commit

- [x] Código implementado dentro del alcance.
- [x] Pruebas automatizadas y comparación individual de fallos.
- [x] Revisión visual con datos aislados.
- [x] Migración autorizada, respaldo, conservación e integridad verificadas.
- [x] Servidor restaurado con base de trabajo.
- [x] Documentación funcional y técnica actualizada.
- [x] Roadmap actualizado.
- [x] Capturas y registros de verificación incorporados.
- [x] Commit de cierre: **fix: estabilizar interfaces y controles de etapa 6.3.1**, identificable en Git junto con este
  informe.
- [x] Sin push y sin comenzar 6.4.
