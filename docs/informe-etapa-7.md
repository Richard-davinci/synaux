# Informe de etapa 7 — referencias tarifarias externas

Actualizado: 28 de noviembre de 2026.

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

## 1. Resultado y alcance de la implementación original

Se implementó el dominio independiente de referencias externas: archivo estructurado, validación, previsualización,
confirmación, versiones, procedencia, administración responsive y correspondencias explícitas para comparar con precios
propios. Se corrigió también el rótulo porcentual pendiente del listado de preguntas.

**211 pruebas aprobadas, 4262 aserciones; sin fallos conocidos pendientes en la suite ejecutada.** Compilación Vite y
verificación de espacios correctas. Se conservan los 186 casos anteriores por nombre y se agregan 25; no se eliminaron
ni deshabilitaron pruebas.

**No se aplicó 001000 en la base de trabajo ni se cargaron allí las 186 referencias.** Esas dos acciones necesitan
autorización expresa. El servidor habitual volvió a `http://127.0.0.1:8010/`, con HTTP 200; también se restauró el 8011
que estaba activo inicialmente. No se hizo push ni se inició etapa 8.

## 2. Migraciones y respaldos

000800 y 000900 ya estaban aplicadas, lotes 33 y 34, antes de esta implementación; no se volvieron a ejecutar. Su
operación autorizada está registrada en el commit **06e8803** y
en [aplicación local de 6.4](aplicacion-migraciones-6-4.md).

Se volvió a comprobar el respaldo previo a ambas migraciones, ubicado fuera del repositorio:

`Z:/Proyectos/respaldos-synaux/2026-11-28_175442_antes-000800-000900/`

- `synaux-proyecto.zip`: 28.293 archivos; SHA-256 coincide con el manifiesto `proyecto-verificado.json`.
- `database.sqlite` anterior a 000800/000900: integridad `ok`, sin violaciones FK.
- La operación previa había detenido escritores, registrado el estado de migraciones y comprobado la conservación exacta
  de registros, relaciones y precios. No fue necesario repetir una migración ya registrada.

La migración nueva `2026_11_28_001000_referencias_tarifarias_externas.php` se probó en SQLite en memoria y en una copia
consistente de la base local obtenida con `VACUUM INTO`. Motor real: **SQLite 3.39.2**. Resultado en copia: **56 tablas
anteriores sin cambios de filas ni columnas previas**, integridad `ok` y cero violaciones FK. La migración nueva quedó
aplicada únicamente en esa copia, lote 35.

Antes de sustituir temporalmente 8010 por el entorno visual se activó mantenimiento y se detuvieron ambos servidores de
la aplicación. Al terminar se compararon **52 tablas de trabajo**, incluidas las económicas, snapshots e historial de
migraciones, sin diferencias. Se excluyeron de esa comparación sesiones, caché y colas operativas. Se confirmó que en
trabajo no hay tablas `referencias_*` ni aplicación de 001000.

Evidencias: [migración en copia](capturas/etapa-7/migracion-copia.json), [respaldo comprobado](capturas/etapa-7/respaldo-verificado.json), [conservación de trabajo](capturas/etapa-7/conservacion-base-trabajo.json), [servidores restaurados](capturas/etapa-7/servidores-restaurados.json).

## 3. Diagnóstico del importador anterior

`TariffImport::sync` descargaba la página y paquetes JavaScript de tarifario.ar, buscaba una ficha institucional
específica y exigía un texto de alcance exacto. Consultaba además CCL remoto y derivaba precios segmentados mediante
factores 0,5/1/1,5 y redondeos. Dependía de un componente heredado particular y escribía directamente `tariff_versions`,
`service_prices` y `component_prices`.

Ese diseño no podía conservar las 186 observaciones independientes, mezclar procedencias correctamente ni funcionar como
material de consulta separado del catálogo. Los comandos y rutas esperados por pruebas antiguas tampoco estaban
registrados.

Se retiró esa publicación remota comercial. La clase/controlador antiguos quedan como compatibilidad explícita que falla
sin red ni escrituras comerciales. `synaux:tarifario` informa el reemplazo y devuelve error; POST
`/admin/tarifario/importar` devuelve 410 para Administración y 403 sin permiso. Su reemplazo funcional es el flujo nuevo
de archivo/previsualización/confirmación y el comando `synaux:referencias`.

No se presumió una API pública de tarifario.ar ni se implementó otra descarga remota. Cotización CCL y su funcionalidad
existente se mantienen separadas.

## 4. Arquitectura elegida

Se reutilizaron autenticación/autorización, `PreciosCatalogo` para lecturas del precio vigente, Inertia, formularios
Vuetify, paneles laterales con pie fijo, acciones de tabla, selector de filas y navegación. No se agregaron
dependencias.

Cuatro tablas nuevas se justifican por la separación del historial externo:

1. `referencias_importaciones`: fuente, versión, huella canónica, documento recibido, responsable y fecha.
2. `referencias_servicios`: ficha externa por versión, sin crear servicios comerciales.
3. `referencias_precios`: original por segmento y su procedencia/conversión declarada.
4. `referencias_correspondencias`: identidad propia revisada, unidad y justificación, sin copiar precios.

Las FK a destinos propios permiten nulo cuando un procedimiento existente elimina el destino; no bloquean esas bajas ni
eliminan referencias. La comparación informa indisponibilidad. No se ejecutaron bajas en la base real.

`ImportadorReferencias` valida y confirma en transacción. `ConsultasReferencias` arma listados y comparación; no calcula
estimaciones ni publica importes. `ServiceCatalog::calculate`, reglas comerciales y persistencia histórica permanecen
sin modificaciones.

La importación válida exige confirmación de una previsualización de la misma cuenta, almacenada en sesión existente, con
token único y vencimiento de 15 minutos. La unicidad por fuente/versión y la huella canónica evitan duplicaciones. Una
misma versión con otro contenido se rechaza; una nueva versión conserva la anterior. Un error intermedio revierte la
transacción completa.

## 5. Fuente estructurada e importación aislada

El [Markdown original](referencias/tarifas-referencia.md) coincide byte por byte con el archivo aportado. SHA-256:
`384601e5d8af78e13c2ac4db083be8222258def577345129ca6e1d4c82f94adf`.

El [JSON](referencias/tarifas-referencia.json) es reproducible con `scripts/normalizar-referencias-tarifarias.mjs`.
Conserva identificadores, textos, monedas, originales, equivalentes, unidades, procedencia y observaciones. La vigencia
desconocida queda nula; la importación real registra su propia fecha. El documento no reconstruye descripciones
truncadas.

| Comprobación en la base visual aislada                           |                       Resultado |
|------------------------------------------------------------------|--------------------------------:|
| Importaciones únicas después de confirmar varias veces la fuente |                               1 |
| Servicios externos                                               |                              62 |
| Referencias por segmento                                         |       186; 62 por cada segmento |
| Observadas directamente en USD                                   |                             182 |
| Originales ARS con equivalente aproximado USD                    |                               3 |
| Confirmada por el usuario, soporte IT Particular                 |                      1; USD 8/h |
| Unidades                                                         | 18 hora, 1 mes, 43 no indicadas |
| Integridad / violaciones FK                                      |                          ok / 0 |

Las tres conversiones preservan ARS originales y CCL **supuesto histórico de 1.751,30**, sin presentarlo como cotización
actual ni dato confirmado de la captura complementaria. Las URLs de Drive son las aportadas en la transcripción; no se
verificaron nuevamente sus capturas. [Resultado de importación aislada](capturas/etapa-7/importacion-aislada.json).

La interfaz permite buscar, filtrar categoría/segmento/importación, paginar, ver detalle original y consultar el
historial. Se verificaron archivos válidos, inválidos y confirmaciones repetidas. Una previsualización inválida no
obtiene token de confirmación.

## 6. Comparación y compatibilidad

La correspondencia se define manualmente con un servicio, adicional específico o compartido activo, revisión de
unidad/alcance y justificación. No se generan vínculos por nombres. Las unidades conocidas deben coincidir; las no
indicadas requieren declaración administrativa claramente identificada, sin reescribir la fuente.

La diferencia monetaria es propio menos externo y la porcentual se calcula únicamente con referencia externa mayor que
cero. Para servicios se lee la base comercial por segmento; para conceptos, su importe unitario vigente. Se muestran
extremos de rangos. No se compara una tasa con dinero, un concepto a cotizar, un servicio personalizado con precios
antiguos, monedas incompatibles o precios ausentes. Solo se admite el equivalente declarado en la referencia cuando la
moneda lo requiere; el CCL vigente no se utiliza para reinterpretarla.

No se copiaron precios, no se publicaron 62 servicios y no se alteraron estimaciones históricas. La comparación es una
consulta del precio propio vigente, no una instantánea histórica de ese precio. La preservación histórica corresponde a
las versiones externas y a los snapshots comerciales ya existentes.

En la base de trabajo, la pantalla informa que la migración está pendiente y deshabilita importar. El resto del catálogo
y el estimador mantienen su arquitectura. El listado de preguntas identifica porcentuales como **porcentaje sobre el
precio base · una vez por servicio**, incluso si el modo heredado del concepto dice acumulativo; el motor no fue
modificado.

## 7. Resolución de las tres pruebas pendientes

Se conservaron los nombres y propósitos de los casos; sus expectativas se adaptaron al dominio externo autorizado:

| Caso de `TariffImportTest`                                               | Solución y comprobaciones actuales                                                                                                                                                          |
|--------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `test_import_creates_a_version_with_provenance_and_is_idempotent`        | Importar versión externa 62/186, conservar 182/3/1 procedencias, repetir sin duplicar y comprobar que el tarifario propio permanece idéntico.                                               |
| `test_network_failure_keeps_the_current_tariff`                          | La vía remota retirada falla cerrada sin hacer HTTP. Una fuente local inaccesible también falla conservando importaciones y precios propios. No se afirma probar una API nueva inexistente. |
| `test_only_admin_can_import_and_invalid_currency_conversion_is_rejected` | Cliente 403 en vía antigua/nueva; administrador recibe 410 en la antigua. Tipo de cambio inválido produce previsualización sin token ni importación y conserva importes propios.            |

Los otros dos casos de esa clase siguen activos: cambio de alcance bajo igual versión no sobrescribe y la preselección
pública de tipos de cliente mantiene su prueba original. Resultado de la clase: **5 pruebas, 71 aserciones**.

## 8. Suite y pruebas adicionales

`ReferenciasTarifariasTest`: **25 pruebas, 357 aserciones**. Incluye fuente completa, tres segmentos, unidades hora/mes,
truncamientos, procedencias, vigencia desconocida, idempotencia con reordenamiento/formato, versiones anteriores,
previsualización sin escritura, aceptación explícita, token vencido/otra cuenta, JSON/extensión/tamaño inválidos,
moneda/importe/segmento inválidos, duplicados, conversión incoherente, rollback por fallo SQL intermedio, permisos de
cliente/supervisor, filtros/paginación/historial, correspondencias manuales, unidades incompatibles,
diferencia/porcentaje, equivalente histórico sin CCL actual, porcentuales no comparables, CLI, desactivación, servicio
personalizado con precios antiguos, cero externo y destino propio eliminado.

También compara cálculo y estimación guardada antes/después de importar, y huellas de tablas comerciales. No utiliza el
catálogo real como fixture.

| Comparación completa por nombre     | Etapa 6.4, c916fcc | Etapa 7 |
|-------------------------------------|-------------------:|--------:|
| Casos totales                       |                186 |     211 |
| Aprobados                           |                183 |     211 |
| Fallos conocidos                    |                  3 |       0 |
| Casos originales faltantes          |                  — |       0 |
| Regresiones entre los 183 aprobados |                  — |       0 |
| Casos nuevos aprobados              |                  — |      25 |

Resultado final: `php artisan test --compact` **211 passed, 4262 assertions**. `npm run build`: correcto.
`git diff --check`: correcto. La comparación conserva el nombre de cada caso y distingue los tres resueltos, no solo el
cambio del
total. [Comparación individual](capturas/etapa-7/comparacion-pruebas.json), [salida de pruebas](capturas/etapa-7/pruebas.txt).

## 9. Revisión visual

Se usó `http://127.0.0.1:8010/` con SQLite y cuenta administrativa temporales de QA, sin modificar permisos del cliente
ni el catálogo real. Se guardaron **57 capturas** en [etapa-7](capturas/etapa-7/), con verificaciones en **375, 768,
1024 y 1440 px**. El servidor volvió luego a su base habitual.

Se revisaron listado/tabla y tarjetas móviles, filtros de nombre/categoría/segmento, detalle, archivo seleccionado,
previsualización, errores, confirmación, idempotencia, historial, registro de correspondencia y diferencias. También se
capturaron procedencias convertida/confirmada, unidad mensual y el rótulo porcentual en Preguntas.

Las mediciones guardadas no presentan desplazamiento horizontal de página ni desbordamiento del cuerpo de los paneles.
No se observaron errores JavaScript en los recorridos instrumentados. Se corrigieron los mensajes nuevos de validación
para mantener español y se ordenaron los segmentos en Particular/PyME/Empresa.

| Vista                            | Escritorio                                                 | Móvil                                                      |
|----------------------------------|------------------------------------------------------------|------------------------------------------------------------|
| Listado                          | [1440](capturas/etapa-7/1440-listado.png)                  | [375, tarjetas](capturas/etapa-7/375-listado-tarjetas.png) |
| Filtros por categoría            | [1440](capturas/etapa-7/1440-filtro-categoria.png)         | [375](capturas/etapa-7/375-filtro-categoria.png)           |
| Detalle                          | [1440](capturas/etapa-7/1440-detalle.png)                  | [375](capturas/etapa-7/375-detalle.png)                    |
| Previsualización de importación  | [1440](capturas/etapa-7/1440-importacion-preview.png)      | [375](capturas/etapa-7/375-importacion-preview.png)        |
| Error por registro               | [1440](capturas/etapa-7/1440-importacion-error.png)        | [375](capturas/etapa-7/375-importacion-error.png)          |
| Historial                        | [1440](capturas/etapa-7/1440-historial.png)                | [375](capturas/etapa-7/375-historial.png)                  |
| Comparación con importes         | [1440](capturas/etapa-7/1440-comparacion-importes.png)     | [375](capturas/etapa-7/375-comparacion-importes.png)       |
| Conversión histórica             | [1440](capturas/etapa-7/1440-web-app-009-procedencia.png)  | [375](capturas/etapa-7/375-web-app-009-procedencia.png)    |
| Confirmación del usuario         | [1440](capturas/etapa-7/1440-por-hora-007-procedencia.png) | [375](capturas/etapa-7/375-por-hora-007-procedencia.png)   |
| Concepto porcentual en Preguntas | [1440](capturas/etapa-7/1440-pregunta-porcentual.png)      | [375](capturas/etapa-7/375-pregunta-porcentual.png)        |

Las capturas de 768/1024 están en la misma carpeta.
Mediciones: [recorrido principal](capturas/etapa-7/verificacion-visual.json), [procedencias y Preguntas](capturas/etapa-7/verificacion-procedencia.json), [filtros](capturas/etapa-7/verificacion-filtros.json).

## 10. Documentación y archivos

Se incorporan el original y JSON de referencias, la [guía técnica/administrativa](referencias-tarifarias-externas.md),
este informe y las evidencias. Se actualizan índice, roadmap, carga de servicios, motor y roles. Las reglas de
proyectos, la guía del cliente y el alcance académico no cambian porque esta etapa no modifica esas funcionalidades.

La lista de archivos de código y documentación se incluye al final del informe. Las imágenes y mediciones se agrupan en
`docs/capturas/etapa-7/`. No se incorporan la base real, copias SQLite, archivos de sesión, credenciales ni respaldos
privados al commit.

## 11. Riesgos y pendientes

- **Autorización pendiente:** aplicar 001000 en trabajo y, separadamente, cargar el JSON inicial. La sección todavía no
  está habilitada para operar sobre esa base.
- La fuente es una transcripción aportada; no se verificaron nuevamente las capturas. Vigencias desconocidas y textos
  truncados se conservan explícitamente.
- Las correspondencias requieren criterio humano sobre alcance y unidad. El sistema no puede confirmar equivalencias
  comerciales por nombres ni interpretar una unidad no indicada.
- Comparaciones leen precios propios vigentes; no constituyen un historial de cambios del precio propio ni una
  recomendación automática de tarifas.
- La primera versión admite JSON y conversiones declaradas ARS→USD. CSV, otras conversiones e integración automática con
  fuentes remotas son pendientes.
- No se ensayó en MySQL porque el motor de trabajo es SQLite. Los límites del archivo son 2 MB y 3.000 referencias; para
  grandes catálogos conviene usar la paginación en lugar de Todos.
- Consumidores externos del antiguo importador deben migrar al flujo nuevo; las interfaces antiguas fallan expresamente
  para impedir publicaciones comerciales accidentales.
- No hay cambios en presupuestos, pagos o proyectos. Etapa 8 no iniciada.

## 12. Checklist y commit

- [x] Verificar 000800/000900 ya aplicadas y su respaldo consistente.
- [x] Corregir el rótulo porcentual de Preguntas.
- [x] Auditar y reemplazar justificadamente el importador comercial anterior.
- [x] Conservar Markdown original y normalizar 62/186 con procedencia.
- [x] Implementar importación independiente, permisos, transacción e idempotencia.
- [x] Implementar administración, filtros, detalle e historial.
- [x] Implementar correspondencias explícitas y comparación sin escritura comercial.
- [x] Verificar migración nueva en SQLite aislada y copia local.
- [x] Resolver las tres fallas y comparar la suite por nombre.
- [x] Ejecutar compilación y revisión responsive con capturas.
- [x] Documentación funcional/técnica, índice y roadmap actualizados.
- [x] Conservar base de trabajo e historial y restaurar servidores.
- [x] Commit de implementación: **feat: administrar referencias tarifarias externas sin alterar precios propios**, que
  incorpora este informe; su hash se informa en la entrega.
- [x] Sin push ni inicio de etapa 8.
- [x] Autorización posterior y aplicación de 001000 en trabajo, lote 35.
- [x] Importación local autorizada: 62 servicios / 186 referencias, sin duplicados.

La habilitación operativa local se completó con autorización posterior; ver el registro de activación al comienzo.

## Archivos modificados e incorporados

- `app/Http/Controllers/Admin/ReferenciasTarifariasController.php`
- `app/Http/Controllers/Admin/TariffImportController.php`
- `app/Services/Referencias/ConsultasReferencias.php`
- `app/Services/Referencias/ImportadorReferencias.php`
- `app/Services/Tariffs/TariffImport.php`
- `database/migrations/2026_11_28_001000_referencias_tarifarias_externas.php`
- `docs/README.md`
- `docs/guia-carga-de-servicios.md`
- `docs/informe-etapa-7.md`
- `docs/motor-de-estimacion.md`
- `docs/referencias-tarifarias-externas.md`
- `docs/referencias/tarifas-referencia.json`
- `docs/referencias/tarifas-referencia.md`
- `docs/roadmap.md`
- `docs/roles-y-capacidades.md`
- `resources/js/Components/Admin/PaginacionReferencias.vue`
- `resources/js/Components/Admin/ServiceConfiguration.vue`
- `resources/js/Components/Admin/ValorReferencia.vue`
- `resources/js/Components/Navigation/WorkspaceNavigation.vue`
- `resources/js/Pages/EspacioTrabajo.vue`
- `resources/js/Screens/Admin/ReferenciasTarifarias.vue`
- `resources/js/support/useNavigationContext.js`
- `routes/console.php`
- `routes/web.php`
- `scripts/normalizar-referencias-tarifarias.mjs`
- `tests/Feature/ReferenciasTarifariasTest.php`
- `tests/Feature/TariffImportTest.php`
- `docs/capturas/etapa-7/`: 57 capturas y resultados de verificación.
