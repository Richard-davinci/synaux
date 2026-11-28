# Roadmap de synaux

Actualizado: 28 de noviembre de 2026.

## Alcance académico

La primera etapa de la tesis abarca la operación de synaux: catálogo, categorías, equipo, estimación, solicitud, presupuesto, pagos y seguimiento. La [segunda etapa académica](etapa-dos-plataforma.md) planifica multiempresa y muros; no equivale a la numeración técnica siguiente. Existen pantallas de referencia del marketplace que no constituyen una plataforma multiempresa finalizada.

## Etapas técnicas del motor

| Etapa | Estado / commit de referencia |
| --- | --- |
| 1. Identidad estable del tipo de cliente y base | Implementada, `3b3beed`. |
| 2. Integridad de adicionales e historial económico | Implementada, `104deaf`. |
| 3. Organización del editor y asociaciones económicas | Implementada, `201edab`. |
| 3.1. Estabilización | Implementada, `bc59b23`. |
| 4. Simulador administrativo | Implementada, `98ea8c7`. |
| 4.1. Correcciones visuales y selector múltiple | Implementada, `44a3087`, `f3733b4`; ajuste posterior `a8350d0`. |
| 5. Estimación dinámica cliente | Implementada, `fae57c9`. |
| 6.1. Preguntas condicionales y Sí/No | Implementada, `e3c1994`. Migración 000500 aplicada en base local con respaldo y comparación de datos. |
| 6.2. Adicionales compartidos | Código y pruebas implementados, documentación actualizada. Migración 000600 pendiente de autorización en base de trabajo. Commit de entrega: commit que incorpora este documento; consultar `git log -- docs/roadmap.md`. |
| 6.3 | No iniciada, requiere aprobación. |

Los hashes anteriores son referencias de entregas, no una autorización para aplicar migraciones pendientes.

## Verificaciones actuales

Antes de 6.2: **124 pruebas aprobadas y 3 fallas conocidas**, 3542 aserciones. Después: **138 aprobadas y las mismas 3 fallas**, 3648 aserciones, incluidas 14 pruebas nuevas de compartidos. Compilación Vite correcta. La comparación conserva los nombres y causas de los tres fallos; no se infiere ausencia de regresiones solo por el total.

Fallos preexistentes de `TariffImportTest`, fuera del alcance:

- `test_import_creates_a_version_with_provenance_and_is_idempotent`: la configuración específica requerida por el importador no está preparada en su fixture.
- `test_network_failure_keeps_the_current_tariff`: comando `synaux:tarifario` inexistente.
- `test_only_admin_can_import_and_invalid_currency_conversion_is_rejected`: ruta `/admin/tarifario/importar` inexistente (404 frente a 403 esperado).

Las pruebas nuevas cubren identidad, precio único central por versión, múltiples servicios, modos, Sí/No y condición, sin precio/cero, snapshots, aislamiento, selección múltiple, edición de base, permisos, dependencias y consistencia simulador/motor. Ver [Informe 6.2](informe-etapa-6-2.md).

Revisión visual realizada con fixtures y cuentas aisladas en `http://127.0.0.1:8010/`, 1440 px y 375 px: central, vínculos, chips vacíos/múltiples, simulador y cliente. Sin desbordamiento horizontal en las mediciones guardadas. El servidor se restauró luego a la base de trabajo. Capturas en [el informe](informe-etapa-6-2.md#capturas).

## Migraciones y operación

- 000500 de condiciones: aplicada, lote 30, SQLite local 3.39.2. Respaldo `database/backups/synaux-before-stage61-migration-2026-11-28.sqlite`, privado/local y fuera del commit. Comparación previa/posterior conservó registros y relaciones.
- `2026_11_28_000600_compartir_adicionales_entre_servicios.php`: pendiente en base de trabajo. Probada en SQLite nueva y copia aislada de la base real: integridad correcta, cero violaciones FK y ningún cambio en registros previos.
- La aplicación admite el esquema anterior mientras espera autorización: conserva específicos y muestra el estado pendiente de compartidos.
- La rama MySQL de la migración está escrita con Schema Builder; no se verificó contra un servidor MySQL. El motor real del proyecto es SQLite.

Antes de aplicar 000600: detener escrituras, confirmar ruta y motor, crear respaldo consistente, comprobar integridad y registrar estado/conteos. Aplicar exclusivamente la migración autorizada, comparar datos e integridad y reiniciar. La recuperación operativa preferida es restaurar el respaldo comprobado con todos los escritores detenidos; un rollback de estructura después de usar compartidos requiere evaluar previamente esas relaciones e historial. No se ejecutó rollback sobre la base de trabajo.

## Deuda y decisiones pendientes

- Resolver el importador externo en un alcance autorizado propio.
- Decidir si un compartido admite cargo único **por solicitud**, además de por servicio. Mantener comportamiento actual hasta decisión comercial.
- Entrega formal, revisión/conformidad del cliente y separación de notas internas: [reglas del proyecto](reglas-del-ciclo-de-proyecto.md).
- Aplicación autorizada de 000600 y comprobación posterior con la instalación de trabajo.
- Compartidos explícitamente sujetos a cotización, porcentajes, reglas combinadas y multiempresa: no implementados en 6.2.
- Pruebas visuales pendientes: resoluciones intermedias y un catálogo central grande; la evidencia de 6.2 cubre 375/1440 px y dos conceptos.

## Checklist permanente de cierre

- [x] Código implementado para la etapa 6.2.
- [x] Pruebas automatizadas y comparación con línea base.
- [x] Verificación visual con datos aislados.
- [x] Documentación funcional actualizada.
- [x] Documentación técnica actualizada.
- [x] Roadmap actualizado.
- [x] Commit registrado: el commit que incorpora esta actualización, identificable en Git.
- [ ] Aplicación de migración 000600 en base de trabajo, sujeta a autorización explícita.
- [ ] Aprobación para iniciar etapa 6.3.

Una implementación con documentación desactualizada no se considera cerrada. Índice en [README](README.md).
