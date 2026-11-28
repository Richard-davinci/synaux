# Informe de etapa 6.4 — reglas combinadas y porcentajes

Actualizado: 28 de noviembre de 2026.

## Diagnóstico y arquitectura inicial

Las reglas simples de estimation_rules requieren una opción no nula y conservan sus relaciones con Preguntas. Para no reconstruirlas ni convertirlas, el bloque A incorpora reglas_combinadas y condiciones_regla, con servicio y concepto locales, AND/OR, cantidad y condiciones por IDs. Se reutilizan los cuatro operadores de selección de VisibilidadPreguntas. Cantidad y texto son informativos para estas condiciones: no tienen opciones estables; esta primera versión combina selecciones únicas, múltiples y Sí/No. No hay expresiones arbitrarias, anidamiento ni cambio de visibilidad.

El bloque B ampliará los metadatos versionados de modalidades_precio_adicionales, sin guardar importes porcentuales derivados como precios independientes. Modalidad de cotización, tipo de importe y modo de cobro serán dimensiones separadas.

## Bloque A — implementado

ServiceCatalog integra los grupos después de validar y quitar respuestas ocultas, antes de resolver los modos de unidades existentes. Ausente no cumple negativos. Cada grupo aporta unidades una vez; la identidad del concepto y su modo resuelven acumulación intencional o cargo único. Los snapshots de ítems registran reglas activadas y condiciones, sin releer configuración al consultar historial. La huella económica incluye esta evidencia.

Administración: configuración dentro de Estimación, descripción legible, validaciones de pertenencia/operador/duplicación, alerta por posibles activaciones redundantes y protección de dependencias. Preguntas conserva las relaciones simples.

Migración incremental nueva: 2026_11_28_000800_reglas_economicas_combinadas.php. No aplicada en la base de trabajo; las lecturas admiten el esquema anterior y la interfaz informa la migración pendiente.

Pruebas del bloque A: 11 aprobadas, 41 aserciones, en SQLite en memoria. La revisión visual y prueba sobre copia de la base se completarán junto con el bloque B. Este informe está en desarrollo; no representa todavía el cierre de la etapa.
