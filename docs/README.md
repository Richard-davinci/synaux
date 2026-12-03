# Documentación de synaux

Actualizado: 3 de diciembre de 2026.

El [roadmap](roadmap.md) registra las etapas implementadas, las migraciones y los pendientes funcionales, incluida la comunicación privada y pública de proyectos de la etapa 8.4. La [auditoría del tablero al 02/12/2026](auditoria-tablero-2026-12-02.md) reconcilia las tarjetas 8–23 con el código, las pruebas y la documentación vigentes.

El [tablero completo actualizado en texto](tablero-synaux-actualizado-2026-12-02.txt) conserva el texto original, actualiza las casillas y agrega las tarjetas nuevas desde la 24.

Esta documentación describe el código vigente. Las funcionalidades sujetas a migración o decisión se identifican
expresamente.

- [Revisión de Administración](Revisión/revisión de administración.md): ajustes acordados y validación visual pendiente.
- [Carga de servicios](guia-carga-de-servicios.md): pasos de Administración, precios, preguntas, adicionales y
  publicación. Incluye la acción **Nuevo servicio** y el resumen compacto **Destacados en el inicio** desde el catálogo.
- [Caso demostrativo LiliTech](casos/lilitech.md): carga idempotente local de tienda online, estimación, dos versiones
  de presupuesto y proyecto inicial.
- [Asignación de responsables del proyecto](casos/asignacion-responsables-proyecto.docx): caso de referencia para
  definir responsables y organizar el trabajo del proyecto.
- [Motor de estimación](motor-de-estimacion.md): arquitectura, cálculo, endpoints y snapshots.
- La [presentación común del documento](motor-de-estimacion.md#presentación-común-del-documento) cubre los detalles de
  solicitud, estimación y presupuesto, además de las hojas del estimador y del simulador.
- [Capturas de los asistentes](capturas/asistentes-ancho-completo/README.md): verificación de ancho fluido, proporción
  55/45 y visor móvil.
- [Estimador del cliente](guia-del-cliente.md#catálogo-y-estimación--implementado) — Ancho fluido, formulario en una
  columna y selector compartido con tarjetas obligatorias por tipo de cliente para `/estimador` y `/solicitudes/nueva`.
  ARS/USD se elige debajo de esas tarjetas y se refleja en los importes de la
  estimación o solicitud; el selector de IVA permite ajustar la vista previa con una tasa editable.
- [Guía del cliente](guia-del-cliente.md): catálogo, estimaciones, solicitudes, presupuestos, pagos y proyectos.
- [Origen de la marca](../resources/images/brand/ORIGEN.md): originales aprobados y uso del símbolo como icono de pestaña.
- [Roles y capacidades](roles-y-capacidades.md): permisos de cada área y recuperación de acceso del equipo.
- [Reglas del ciclo de proyecto](reglas-del-ciclo-de-proyecto.md): aceptación, equipo, tareas, prioridades, fechas
  límite, pagos, avance y cierre. Incluye el ajuste del checklist a distintos anchos en la sección de prioridades y
  vencimientos.
- [Etapa académica dos](etapa-dos-plataforma.md): planificación multiempresa y marketplace.
- [Roadmap](roadmap.md): etapas técnicas, deuda, migraciones, verificaciones y checklist.
- [Informe de etapa 6.2](informe-etapa-6-2.md): decisiones, evidencias y límites de la implementación.

Cada cambio debe actualizar los documentos afectados y el roadmap, con fecha, verificaciones y commit. No publicar
configuraciones privadas ni convertir datos ilustrativos en precios comerciales.

- [Informe de etapa 6.3](informe-etapa-6-3.md): conceptos a cotizar, pruebas, migraciones y capturas.

- [Informe de etapa 6.3.1](informe-etapa-6-3-1.md): estabilización visual, protección Sí/No, migración aplicada, pruebas
  y capturas responsive.

- [Informe de etapa 6.4](informe-etapa-6-4.md): reglas combinadas y porcentajes implementados por bloques, migraciones
  aplicadas en SQLite local, pruebas y capturas.

- [Aplicación de migraciones 6.4](aplicacion-migraciones-6-4.md): respaldo completo del proyecto y SQLite, conservación
  de datos y habilitación local.

- [Referencias tarifarias externas](referencias-tarifarias-externas.md): formato JSON, importación controlada,
  procedencia, historial y comparación administrativa sin cambiar precios propios.
- [Documento original de referencias](referencias/tarifas-referencia.md)
  y [fuente estructurada](referencias/tarifas-referencia.json): transcripción aportada, 62 servicios y 186 referencias,
  con conversiones explícitas.
- [Referencias tarifarias en Word](referencias/tarifas-referencia.docx): versión de consulta con servicios, segmentos,
  importes, unidades y procedencia.
- [Informe de etapa 7](informe-etapa-7.md): auditoría del importador, migración pendiente, pruebas, capturas y
  condiciones de habilitación.
