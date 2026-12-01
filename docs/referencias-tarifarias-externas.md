# Referencias tarifarias externas de synaux

Actualizado: 28 de noviembre de 2026. Estado: implementado y verificado en SQLite aislada; pendiente de autorización
para habilitar la estructura y cargar referencias en la base de trabajo.

## Separación económica

Las referencias son material de consulta administrativa. No son precios publicados ni participan en el simulador,
`ServiceCatalog::calculate`, las solicitudes o los snapshots. La única fuente de esos cálculos sigue siendo el tarifario
comercial versionado de synaux.

```mermaid
flowchart LR
    A[Archivo externo JSON] --> B[Validación y previsualización]
    B --> C[Confirmación administrativa]
    C --> D[Historial externo de importaciones]
    D --> E[Referencias y procedencia]
    E --> F[Correspondencia revisada]
    G[Catálogo comercial propio] --> F
    G --> H[Motor único de estimación]
    F --> I[Comparación de consulta]
```

No existe una acción para publicar servicios, copiar precios o aplicar diferencias al catálogo desde una importación. La
comparación lee el precio propio vigente; no reconstruye ni recalcula estimaciones históricas.

## Fuente inicial y procedencia

- [Markdown original](referencias/tarifas-referencia.md), conservado byte por byte.
- [JSON estructurado](referencias/tarifas-referencia.json), generado mediante
  `node scripts/normalizar-referencias-tarifarias.mjs`.
- Carpeta de capturas aportada por el
  usuario: [Google Drive](https://drive.google.com/drive/folders/1NBnJ39G-QFlDJS2_XanM6QUMnvLOq6b4). No se verificaron
  nuevamente sus capturas en esta etapa ni se conoce una URL individual comprobada del tarifario de origen.

Hay **62 servicios**: 33 de desarrollo web/aplicaciones, 11 de diseño/identidad y 18 por hora. Sus **186 referencias**
se desglosan en 182 precios observados en USD, tres convertidos desde ARS y uno confirmado por el usuario: soporte
técnico IT / Webmaster, Particular, USD 8 por hora.

Las tres conversiones corresponden a Particular:

| Servicio                        | Original ARS | Equivalente aproximado USD |
|---------------------------------|-------------:|---------------------------:|
| Dashboard analítico interactivo |    1.021.884 |                     583,50 |
| Optimización de velocidad, WPO  |      554.286 |                     316,50 |
| Auditoría UX/UI                 |      350.260 |                     200,00 |

Se conserva el supuesto **ARS 1.751,30 por USD**. No es una cotización actual ni un valor confirmado de la captura
complementaria. No se usa el CCL vigente de synaux para reinterpretar esos originales.

Las descripciones truncadas permanecen truncadas. No se completaron tecnologías ni entregables. La vigencia desconocida
es `null`. Hay 18 unidades `hora`, una `mes` y 43 `no_indicada`; no se deduce una unidad a partir del nombre. La fecha
de importación real se registra al confirmar, separada de la vigencia.

## Archivo de intercambio

La primera implementación recibe **JSON**, hasta 2 MB y 3.000 referencias. No consulta APIs ni descarga precios. Admite
varias fuentes mediante identidades y versiones explícitas.

Raíz:

- `formato`: `synaux.referencias.v1`.
- `fuente`: `id`, `version`, `nombre`; opcionalmente URL HTTP/HTTPS, documento, SHA-256, vigencia conocida y
  observaciones.
- `registros`: lista de referencias.
- `totales`: opcional, contrastado con las cantidades reales.

Cada registro contiene `id`, `servicio_id`, `categoria`, `nombre`, `descripcion_original`, `unidad_cobro`, `segmento`,
`moneda_original`, `importe_original`, `tipo_cambio_asumido` y `procedencia` con tipo/evidencia. Conserva también el
texto original del importe y, cuando existen, moneda/importe equivalente, tipo de cambio, URL aportada, observaciones y
vigencia. Ver el JSON completo para el contrato real.

Identidades ASCII estables, tres segmentos explícitos `particular`, `pyme`, `empresa`, sin duplicar servicio/segmento ni
variar la ficha entre segmentos. Las nuevas versiones deben conservar las claves de servicios existentes; no
renumerarlas por cambiar el orden del archivo. Los importes admiten cero explícito, dos decimales y monedas USD/ARS/EUR;
un precio ausente no se completa. La conversión admitida inicialmente es ARS a USD, declarada y comprobada a dos
decimales, con tipo de cambio positivo y explicación. Otras conversiones quedan pendientes de un alcance posterior.

`procedencia.tipo` admite `observado`, `convertido`, `confirmado_usuario`. No se sustituye una conversión por una
observación. `fecha_importacion` del archivo no sustituye la fecha real del servidor. Una modificación de contenido bajo
la misma fuente/versión se rechaza: hay que crear una versión nueva.

## Importar desde Administración

Después de autorizar y aplicar la migración nueva:

1. Abrir `/admin/referencias-tarifarias` con una cuenta administradora. El acceso del menú Precios está oculto desde el
   01/12/2026.
2. Elegir **Importar archivo** y seleccionar el JSON.
3. Pulsar **Previsualizar archivo**. Todavía no se escriben referencias.
4. Revisar fuente, versión, cantidades, precios, conversiones y errores identificados por fila/ID. Los registros
   inválidos impiden importar el documento completo.
5. Confirmar la revisión y pulsar **Confirmar importación**. El servidor exige una previsualización válida de la misma
   cuenta, con token de un solo uso y vencimiento de 15 minutos.
6. Consultar el listado y el historial. Volver a importar el mismo contenido no duplica registros. Cambiar solo
   espacios, orden de claves u orden de registros tampoco duplica una versión.

La confirmación usa una transacción: un fallo intermedio revierte la importación completa, sin eliminar versiones
anteriores ni escribir tablas comerciales. El documento original recibido queda guardado como evidencia de cada
importación. Las credenciales no forman parte del archivo.

Para consultar: buscar por nombre, filtrar categoría/segmento/importación y elegir 5, 10, 15, 20 o todos los servicios
por página. El historial tiene su propia paginación. El detalle conserva el texto original, precios por segmento,
unidades, procedencia, conversión declarada y vigencia conocida/desconocida.

## Correspondencias y comparación

1. Abrir **Ver referencia y comparación**.
2. Elegir servicio propio, adicional específico o adicional compartido. No se sugieren relaciones por coincidencias de
   nombres.
3. Revisar ambos alcances y declarar la unidad. Si la fuente la indica, debe coincidir; un adicional propio también debe
   tener la misma unidad. Si la fuente no la indica, se identifica expresamente como declaración de Administración, sin
   modificar el original.
4. Escribir la justificación y confirmar la revisión. Guardar la correspondencia.
5. Leer la comparación por segmento. La diferencia es **precio propio menos precio externo**; el porcentaje divide esa
   diferencia por el precio externo, únicamente si este es mayor que cero.

Se muestran extremos cuando el precio propio es un rango. Se compara en la moneda propia vigente solamente con el
original externo de igual moneda o con su equivalente explícito ya declarado. No se convierte automáticamente mediante
el CCL actual. Si faltan precio, moneda comparable o destino activo, la diferencia queda sin calcular. Tampoco se
compara una tasa porcentual con un importe monetario ni un concepto a cotizar. Un servicio personalizado no reutiliza
precios automáticos antiguos.

La comparación de un servicio utiliza su precio base por segmento, no asume que adicionales propios estén incluidos en
el alcance externo. Esa revisión corresponde al administrador. Una correspondencia puede desactivarse sin eliminar
referencias. Si se elimina un destino del catálogo mediante los procedimientos existentes, se conserva la referencia y
la correspondencia indica que el destino no está disponible; las FK pasan a nulo.

## Arquitectura y rutas

Cuatro tablas nuevas, separadas de `tariff_versions`:

| Tabla                          | Finalidad                                                                                       |
|--------------------------------|-------------------------------------------------------------------------------------------------|
| `referencias_importaciones`    | Fuente/versión, huella canónica, archivo original, responsable y fecha. Unicidad e historial.   |
| `referencias_servicios`        | Ficha original por importación, sin crear `services` comerciales.                               |
| `referencias_precios`          | Importe/procedencia por segmento, original y conversión declarada.                              |
| `referencias_correspondencias` | Vínculo explícito a una identidad propia, unidad y justificación revisadas; no duplica precios. |

Se necesitan tablas propias porque reutilizar `tariff_versions`/`component_prices` convertiría referencias en precios
económicos aplicables. Las FK preservan referencias externas ante bajas de destinos; no se ejecutan bajas en esta etapa.
La unicidad de fuente/versión y la huella canónica controlan las confirmaciones repetidas.

Archivos principales: `ImportadorReferencias`, `ConsultasReferencias`, `ReferenciasTarifariasController`, pantalla
`ReferenciasTarifarias.vue`, `ValorReferencia.vue` y `PaginacionReferencias.vue`. Se reutilizan `PreciosCatalogo` como
lectura del precio vigente, permiso `puedeAdministrarSynaux`, componentes de formulario, panel lateral con pie fijo,
acciones, navegación y selector de filas existentes. No se agregó otro motor ni una dependencia.

| Método/ruta                                                           | Función                                     |
|-----------------------------------------------------------------------|---------------------------------------------|
| GET `/admin/referencias-tarifarias`                                   | Listado, filtros e historial.               |
| GET `/admin/referencias-tarifarias/{id}`                              | Detalle, procedencia y comparación.         |
| POST `/admin/referencias-tarifarias/previsualizar`                    | Validar archivo, sin importar.              |
| POST `/admin/referencias-tarifarias/confirmar`                        | Confirmar previsualización vigente.         |
| POST `/admin/referencias-tarifarias/{id}/correspondencias`            | Registrar revisión explícita.               |
| POST `/admin/referencias-tarifarias/correspondencias/{id}/desactivar` | Desactivar vínculo conservando referencias. |

Todas requieren autenticación y Administración; un supervisor o cliente recibe 403. El esquema pendiente muestra una
indicación informativa y deshabilita la importación; las escrituras devuelven 503 hasta habilitarlo.

CLI local: `php artisan synaux:referencias docs/referencias/tarifas-referencia.json` solo previsualiza. Agregar
`--confirmar --administrador=ID` importa con una cuenta administrativa válida. **No ejecutar la confirmación en la base
de trabajo hasta recibir autorización.**

El importador remoto anterior queda retirado de forma explícita: `synaux:tarifario` falla con indicación de reemplazo, y
POST `/admin/tarifario/importar` responde 410 a Administración y 403 a una cuenta sin permiso. No se restaura un
scraping comercial implícito ni se presume una API pública de tarifario.ar.

## Migración, habilitación y recuperación

`2026_11_28_001000_referencias_tarifarias_externas.php` es incremental. Está verificada en SQLite nueva y copia de la
base local; **no aplicada en la base de trabajo**. Tampoco se cargaron allí las 186 referencias.

Cuando el usuario autorice su aplicación: detener escritores y activar mantenimiento, confirmar ruta/motor, crear un
respaldo consistente, comprobar integridad y FK, registrar columnas/conteos/huellas, aplicar exclusivamente la migración
autorizada, comparar tablas anteriores, reiniciar y verificar HTTP. La importación inicial necesita su propia
autorización. No ejecutar seeders ni un `migrate` general que aplique pendientes sin revisar.

Para recuperar, detener escritores y conservar el estado posterior por separado antes de sustituir la base con el
respaldo comprobado. No hacer un rollback que elimine importaciones ya utilizadas. La prueba de restauración y la
aplicación efectiva de 001000 en trabajo quedan pendientes de autorización.

La integración automática con otras fuentes, formatos adicionales y cotejo renovado de capturas son pendientes, no
funcionalidades implementadas. Ver [informe de etapa 7](informe-etapa-7.md) y [roadmap](roadmap.md).
