# Auditoría del tablero de synaux

Fecha de revisión: 2 de diciembre de 2026  
Repositorio: rama `main`, commit revisado `c895a8a`  
Estado local: cinco commits por delante de `origin/main`; quedan dos elementos sin seguimiento que no se modificaron.

## Diagnóstico

El tablero pegado refleja una revisión del 17/11/2026 y ya no describe el estado actual. El código y la documentación posterior muestran trabajo adicional, pero las pruebas actuales impiden considerar estable el recorrido principal. Esta auditoría actualiza estados con evidencia local. No afirma que el despliegue esté listo ni que Trello esté sincronizado.

### Correcciones relevantes al tablero anterior

| Tarjeta | Estado actualizado | Evidencia y pendiente real |
|---|---|---|
| 8. Arquitectura y pantallas | Implementada; validación continua | Las pantallas principales existen y varias vistas se verificaron en navegador según el roadmap. Responsive y accesibilidad integral siguen abiertos. |
| 9. Sitio público y acceso | Implementado en código; validación pendiente | El recorrido público, el catálogo, el login y la recuperación están implementados. No se verificó envío real de correo. |
| 10. Área del cliente | Implementada parcialmente | Solicitudes, presupuestos, pagos y seguimiento están en código. El recorrido completo requiere QA; 3 pruebas del flujo principal fallan hoy. |
| 11. Profesional, estudio y administración | Implementada parcialmente | Categorías y administración de usuarios ya tienen interfaz, rutas y pruebas. Faltan auditoría administrativa integral, seguridad para publicación y validación general. |
| 12. Segunda etapa | Pendiente y deshabilitada | Hay código de prototipo; `config/synaux.php` conserva `stage_two_enabled=false` y el acceso se restringe. No habilitar hasta decisión explícita. |
| 13. Entregas y mejoras | Parcial; aprobación/cierre pendientes | Las entregas versionadas, archivos privados y presentación al cliente ya existen (etapa 8.5). Revisión, pedidos de corrección, aprobación y cierre formal siguen pendientes. Tareas, equipo, fechas, comunicación y pagos ya están implementados en parte y no deben figurar como trabajo inexistente. |
| 14. Desarrollo funcional | Desarrollo activo | El sistema tiene módulos y pruebas, pero hay fallas actuales y deuda de publicación. |
| 15. Maqueta navegable | Finalizada como maqueta | No equivale a funcionalidades operativas; conservar esa aclaración. |
| 16. Pruebas automatizadas | Incompleta; prioridad alta | Ejecución actual: PHP 215 pasan y 16 fallan (4.570 aserciones); frontend 28 pasan y 9 fallan (37 en total). No se encontró `.github/`; CI no está configurado. |
| 17. Seeders y publicación | Abierta; prioridad crítica | `DatabaseSeeder` crea `test@example.com` con contraseña de factory sin protección por entorno. `.env.example` usa SQLite y correo `log`: configuración local, no evidencia de producción. |
| 18. Categorías | Implementada y probada | Hay pantalla, alta/edición/activación, persistencia y cobertura en `CatalogAdministrationTest` y `DirectorioUsuariosTest`. Quitar estos pendientes obsoletos del tablero. |
| 19. Usuarios y permisos | Implementada parcialmente y probada | Existe directorio de equipo, alta, búsqueda, cambios de rol, activación/baja y restablecimiento de contraseña con autorización. No equivale a un ABM irrestricto de todas las cuentas de clientes; definir si eso hace falta. |
| 20. Correos y avisos | Parcial | Recuperación de contraseña y centro de notificaciones existen. No se encontró configuración SMTP productiva ni se verificó entrega real; avisos de eventos comerciales y manejo de colas continúan pendientes. |
| 21. QA integral | Pendiente; prioridad alta | El conjunto ejecutado falla actualmente. Falta cerrar recorrido E2E, responsive/accesibilidad integral y registrar evidencias de aceptación. |
| 22. Instalación y despliegue | Pendiente; prioridad alta | `README.md` todavía es el predeterminado de Laravel. `.env.example` describe configuración local. No hay workflow de CI ni despliegue verificado. |
| 23. Portfolio | Implementado en código; contenido/QA pendientes | Editor, portada, galería y privacidad tienen implementación y pruebas. La carga de proyectos reales y la validación final de reemplazo, baja, responsive y estados vacíos no se pueden confirmar desde el código. |

Las tarjetas 1–7 y los enlaces de trabajos se conservan como historia del proyecto: esta revisión local no valida archivos externos de Drive ni estados de Trello. Los conteos 26/23 y el 34,8 % pertenecen a la instantánea antigua; no se recalculan sin acceso al tablero actual.

## Prioridad recomendada

1. **P0 — Estabilizar pruebas.** Investigar las 16 fallas PHP y 9 frontend. Varias pruebas no envían el tipo de cliente ahora obligatorio; otras parecen conservar aserciones de presentación anteriores. Actualizar o reparar según el comportamiento esperado y volver a ejecutar el conjunto completo.
2. **P0 — Cerrar seguridad de publicación.** Evitar cuentas de demostración al sembrar producción; revisar roles, sesiones, cookies, errores, archivos, secretos y permisos. Ejecutar con cuentas y datos aislados.
3. **P1 — Documentación reproducible.** Sustituir el README predeterminado, explicar instalación, variables, migraciones, seeders y alta segura de administración.
4. **P1 — QA y CI.** Validar el recorrido del cliente y Gestión, añadir CI para backend y compilación/frontend, y guardar evidencia visual responsive y accesible.
5. **P1 — Operación de correo.** Definir transporte del entorno objetivo, probar recuperación y notificaciones y documentar fallas/reintentos.
6. **P2 — Completar ciclo de entregas.** Diseñar y luego implementar revisión del cliente, correcciones, aprobación y cierre formal; mantenerlo separado de lo ya hecho en etapa 8.5.
7. **P2 — Portfolio real.** Confirmar autorización y contenido final antes de cargar proyectos públicos; completar QA de operaciones y estados.
8. **Futuro — Etapa dos.** Mantener apagada hasta aprobar alcance, privacidad, permisos, matching y pruebas.

## Propuesta de actualización del tablero

- Mantener la numeración original 1–23; actualizar las tarjetas 8–23 con los estados de la tabla.
- Crear tarjetas nuevas desde la 24 solo para trabajo no cubierto: aprobación/cierre de entregas, CI y QA de publicación si se desea separarlos, y operaciones de correo en el entorno elegido.
- Fusionar duplicados de “administración”, “pruebas”, “responsive”, “notificaciones” y “documentación” sin borrar el historial; conservar referencias como subtareas o enlaces.
- Mantener en la tarjeta 13 las tareas de pagos, equipo, tareas, prioridades, fechas, comunicación y entregas que ya tienen implementación; separar su validación del desarrollo.
- No habilitar ni ampliar la segunda etapa dentro del MVP.
- No usar porcentaje global por cantidad de tarjetas como porcentaje funcional del producto.

## Verificaciones ejecutadas

- `php artisan test --compact`: 215 aprobadas, 16 fallidas, 4.570 aserciones.
- `node --test tests/Frontend/*.test.mjs`: 28 aprobadas, 9 fallidas.
- Inspección de código y documentación: stack, rutas administrativas, pruebas de catálogo/usuarios, entregas, configuración de etapa dos, seeder, `.env.example`, README y ausencia de `.github/`.

Las fallas se registran como resultado observado, no se esconden ni se marcan como regresiones confirmadas sin revisar cada causa. No se ejecutó una migración ni se alteró la base de datos.

## Límite de esta actualización

Se actualiza la documentación del repositorio. No se modificó el tablero Trello ni se publicó nada en GitHub. La revisión se hizo sobre el checkout local `c895a8a`, que está cinco commits por delante de `origin/main`; por ello el remoto puede tener otro estado. Los dos elementos locales sin seguimiento se preservaron.
