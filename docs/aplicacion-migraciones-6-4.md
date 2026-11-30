# Aplicación local de migraciones de la etapa 6.4

Actualizado: 28 de noviembre de 2026.

## Autorización y entorno

Después de aprobar los commits 9355339 y c916fcc, el usuario autorizó respaldar el proyecto y su base actual, y aplicar
exclusivamente 000800 y 000900. Se confirmó entorno **local**, motor **SQLite 3.39.2**, ruta **Z:
/Proyectos/synaux/database/database.sqlite**. No se modificaron dominios, permisos, precios comerciales ni
configuraciones de servicios. No se inició la etapa 7 ni se hizo push.

Se activó mantenimiento de Laravel para bloquear solicitudes nuevas y se detuvieron los dos servidores PHP de synaux, en
8010 y 8011. No se identificaron workers de cola activos. Apache permaneció con su configuración existente; Laravel
impedía escrituras por solicitudes durante la operación.

## Respaldo anterior a las migraciones

Carpeta local, fuera del repositorio:

`Z:/Proyectos/respaldos-synaux/2026-11-28_175442_antes-000800-000900/`

| Archivo                                         | Contenido y comprobación                                                                                                                                                         |
|-------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| synaux-proyecto.zip                             | Proyecto completo, 28.293 archivos, 153.3 MiB. Incluye Git, configuración local, dependencias y archivos locales. Cada entrada fue leída y comparada por SHA-256.                |
| database.sqlite                                 | Copia consistente de la base anterior mediante VACUUM INTO; integridad correcta, sin violaciones FK y comparación exacta de las 55 tablas, incluido el historial de migraciones. |
| base-antes.json                                 | Columnas, conteos y huellas de cada tabla anterior.                                                                                                                              |
| proyecto-verificado.json                        | SHA-256 del ZIP y de cada entrada verificada.                                                                                                                                    |
| migraciones-antes.txt / migraciones-despues.txt | Registro de estados previo y posterior.                                                                                                                                          |
| migracion-verificada.json                       | Resultado de aplicación y comparación posterior.                                                                                                                                 |
| RECUPERACION.txt                                | Procedimiento local de recuperación.                                                                                                                                             |

La base dentro de synaux-proyecto.zip es la misma copia consistente que database.sqlite; sus huellas coinciden. Se
omiten únicamente banderas temporales de mantenimiento y archivos transitorios WAL/SHM/journal de esa base. El archivo
contiene el proyecto anterior al cambio, correspondiente al código c916fcc; la documentación operativa de esta
aplicación se registra después.

- SHA-256 del ZIP: `26b1093db38d42aa81388e44163e5759363c3fbdc2b099311417f30990e28320`.
- SHA-256 de SQLite: `07a9a8c27cef0912d49652de06c207ee3edf50ef13495b1cfea36ef6de0efa88`.

Los respaldos permanecen locales y no se incorporaron al commit; la documentación no publica su contenido privado.

## Migraciones aplicadas

| Migración                                          | Lote | Resultado                                                               |
|----------------------------------------------------|-----:|-------------------------------------------------------------------------|
| 2026_11_28_000800_reglas_economicas_combinadas.php |   33 | Ran: crea reglas_combinadas y condiciones_regla.                        |
| 2026_11_28_000900_porcentajes_versionados.php      |   34 | Ran: agrega tipo_importe y porcentaje a modalidades_precio_adicionales. |

Se ejecutó cada archivo por su ruta específica, sin migraciones adicionales, seeders ni operaciones destructivas. Los
conceptos existentes conservan tipo importe y tasa nula; no se generaron reglas ni condiciones nuevas ni se convirtió
automáticamente un concepto en porcentual.

## Conservación y pruebas

- **54 tablas previas comparadas**, excluyendo migrations porque necesariamente registra dos aplicaciones nuevas.
- **Ninguna diferencia en datos ni columnas anteriores**: IDs, relaciones, importes y snapshots conservados.
- Integridad SQLite: **ok**. Violaciones de claves foráneas: **0**.
- Nuevos grupos y condiciones: **0**, sin fixtures comerciales.
- Configuración administrativa de compartidos, reglas combinadas y porcentajes: disponible, sin errores de columnas.
- Pruebas de ReglasCombinadasTest y AdicionalesPorcentualesTest: **30 aprobadas, 121 aserciones**, sobre SQLite en
  memoria. No se agregaron ni modificaron pruebas durante esta operación.
- Se retiró el mantenimiento y se restauraron ambos servidores con la base de trabajo. **HTTP 200**
  en http://127.0.0.1:8010/ y en el puerto 8011, que ya estaba activo antes de la intervención.
- git diff --check: correcto. No hubo cambios de código que requirieran otra compilación frontend.

La comparación exacta de datos se hizo con los escritores detenidos, antes de reiniciar. La tabla de sesiones puede
cambiar normalmente al volver a utilizar la aplicación. Las tres fallas conocidas del importador registradas en
el [informe de implementación](informe-etapa-6-4.md) no forman parte de esta operación.

## Recuperación

1. Detener servidores y cualquier otro escritor. Conservar primero el estado actual si contiene datos posteriores al
   respaldo.
2. Verificar las huellas del archivo a utilizar contra los manifiestos de la carpeta de respaldo.
3. Para recuperar solo SQLite, reemplazar la base local con la copia database.sqlite mientras los escritores están
   detenidos.
4. Para recuperar el proyecto completo, extraer el ZIP en una carpeta de recuperación y revisar los archivos antes de
   reemplazar la instalación.
5. Confirmar configuración, revisar php artisan migrate:status, ejecutar php artisan up e iniciar los servidores
   necesarios.

La copia corresponde al esquema anterior a 000800/000900. Una recuperación perdería los cambios posteriores que no se
hayan conservado por separado; por eso no se ejecuta automáticamente ni se sustituye por un rollback sin analizar los
datos. **No se necesitó recuperación.**

## Cierre

- [x] Respaldo completo del proyecto y copia SQLite consistente.
- [x] Integridad y huellas verificadas antes de migrar.
- [x] Aplicación exclusiva de 000800/000900 autorizadas.
- [x] Comparación de datos y relaciones posteriores.
- [x] Pruebas automatizadas del módulo.
- [x] Servidores restaurados y disponibilidad comprobada.
- [x] Documentación funcional, técnica, índice y roadmap actualizados.
- [x] Commit operativo: **docs: registrar respaldo y aplicacion local de migraciones 6.4**, identificable junto con este
  registro.
- [x] Sin push ni inicio de etapa 7.

Ver [guía de carga](guia-carga-de-servicios.md), [motor de estimación](motor-de-estimacion.md), [guía del cliente](guia-del-cliente.md)
y [roadmap](roadmap.md).
