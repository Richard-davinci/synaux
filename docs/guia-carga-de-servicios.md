# Guía para cargar y configurar servicios

**Actualizado:** 3 de diciembre de 2026

**Alcance:** procedimiento de Administración y comportamiento real del catálogo y el estimador en synaux.

El [caso demostrativo LiliTech](casos/lilitech.md) muestra una carga transaccional de servicio, preguntas, precios
versionados y recorrido comercial, sin modificar el motor ni las cuentas.

En **Información y alcance**, podés arrastrar hacia abajo la esquina de los campos Descripción completa, Prestaciones
incluidas, Prestaciones no incluidas y Condiciones y limitaciones para leer o editar textos extensos. El ajuste de
altura es local a la vista; no cambia el contenido guardado.

En el simulador, las preguntas Sí/No reutilizan el selector del estimador del cliente. Sus radios mantienen los
identificadores de opción y un tamaño compacto independiente de los estilos globales de inputs.

**Etapa 7:** Administración incorpora **Precios → Referencias tarifarias** para consultar fuentes externas y comparar
correspondencias explícitas. Su migración y la carga inicial siguen pendientes de autorización en la base de trabajo.
Los precios propios continúan cargándose en el servicio o adicional correspondiente; importar referencias no modifica la
ficha, los precios, la publicación ni las estimaciones.
Ver [procedimiento de importación y comparación](referencias-tarifarias-externas.md).

## Resumen del modelo

Un servicio tiene una categoría, una ficha comercial y una modalidad de cotización. Si se calcula automáticamente, puede
tener preguntas, opciones, conceptos de precio, reglas y valores dentro de un tarifario versionado.

```mermaid
flowchart LR
    A[Categoría] --> B[Servicio]
    B --> C[Ficha pública]
    B --> D{Modalidad}
    D -->|Profesional| E[Solicitud y presupuesto de Gestión]
    D -->|Automática| F[Preguntas y respuestas]
    F --> G[Reglas y conceptos]
    G --> H[Base y precios por concepto]
    H --> I[Estimación orientativa]
    J[Pregunta general] -. Se aplica a todos .-> F
```

La respuesta del estimador se valida y calcula en el servidor. Las respuestas, conceptos e importes calculados se
guardan como una instantánea de la estimación. El navegador no decide el precio.

## Procedimiento de alta

### 1. Crear o confirmar la categoría

En **Administración → Categorías**, completar:

- **Nombre:** especialidad que agrupa los servicios.
- **Identificador:** se genera a partir del nombre; queda en la dirección y debe ser único.
- **Descripción.**
- **Activa:** las categorías inactivas no muestran sus servicios en la oferta pública.

No se puede eliminar una categoría que todavía tenga servicios. Se puede desactivar para dejar de ofrecerla y conservar
sus datos.

### 2. Crear la ficha del servicio

El encabezado de **Catálogo de servicios** ofrece la acción **Nuevo servicio**. Debajo, **Destacados en el inicio**
resume cuántos servicios están destacados y ofrece **Administrar destacados** para elegir los que aparecen en la página de inicio.

En **Administración → Servicios → Nuevo servicio**, completar:

- **Nombre del servicio.**
- **Categoría existente.**
- **Descripción breve:** resumen para listados y tarjetas.
- **Dirección del servicio:** identificador legible generado desde el nombre; puede ajustarse con letras, números y
  guiones, y debe ser único.
- **Descripción completa:** objetivo, alcance y límites.
- **Entregables:** uno por línea; se muestran en la ficha pública.
- **Modalidad de estimación:**
    - **Solicitar presupuesto a medida:** el cliente explica lo que necesita y Gestión define el importe en un
      presupuesto formal.
    - **Mostrar precio orientativo:** el resultado depende de una base tarifaria y, cuando corresponda, de respuestas y
      componentes configurados.
- **Mostrar en el catálogo:** los servicios nuevos empiezan desactivados; conviene publicarlos después de revisar
  preguntas y precios.

Guardar una ficha automática nueva abre Precios y adicionales y la mantiene sin publicar hasta completar precios. La
modalidad profesional abre Preguntas. El servidor rechaza publicar servicios automáticos sin cobertura económica
suficiente.

### 3. Las cuatro pestañas

1. **Información y alcance:** ficha, prestaciones incluidas, no incluidas, condiciones y publicación. Las exclusiones
   son aclaraciones comerciales y no generan cobros por sí mismas.
2. **Precios y adicionales:** precios base por Particular, PyME y Empresa; adicionales específicos y vínculos a
   compartidos.
3. **Preguntas:** configuración propia, general y del sistema, con asociaciones económicas por respuesta.
4. **Estimación:** explicación de composición y reglas existentes. El simulador se abre desde cualquier pestaña con
   **Simular estimación**.

### 4. Configurar conceptos y preguntas

En Precios y adicionales, elegir Agregar concepto y completar nombre, identificador, descripción, unidad, modo y
cantidad inicial si está incluido por defecto. La tabla presenta por separado identidad, estado, precio/modalidad,
vinculaciones y acciones; oculta descripciones que repiten el nombre y muestra solo los conteos de uso mayores que cero.
Reutilizar concepto copia un específico independiente, sin compartir precios ni reglas.

En Preguntas, cada respuesta puede seleccionar cero, uno o varios conceptos con chips removibles. La **Sección del
formulario** agrupa preguntas relacionadas tanto en Administración como en la pantalla pública; repetí el mismo nombre
para mantenerlas juntas y dejá el campo vacío para no asignar sección. Hay selección única, múltiple, Sí/No, cantidad y
texto libre. Sí/No crea dos opciones estables; no convierte preguntas anteriores. Cantidad
puede vincular un concepto propio y admite entre 0 y 10000; el cero indica que no se necesitan unidades adicionales.
Las preguntas numéricas sin vínculo mantienen un mínimo de 1. Texto libre registra información sin activar reglas
económicas.

Configurar orden, obligatoriedad y estado. Una condición opcional referencia una pregunta anterior del mismo servicio o
general y una opción estable. Las respuestas ocultas se excluyen de validación y cálculo. Se permiten
igualdad/desigualdad e inclusión/exclusión; sin grupos de visibilidad combinados ni ciclos. Las reglas económicas
combinadas se configuran por separado en Estimación.

La pregunta del sistema se reconoce por clave_sistema=tipo_cliente y sus opciones por clave_segmento (particular, pyme,
empresa). Editar textos no cambia la base elegida. Conservar IDs y opciones. Las preguntas generales se comparten; sus
relaciones económicas se editan por servicio.

### 5. Cargar precios y CCL

Desde Precios y adicionales → Editar precios, cargar importes en USD por tipo de cliente y por específico. Elegir fijo o
rango. Guardar publica una versión nueva conservando las anteriores. Los opcionales sin precio derivan a revisión cuando
se seleccionan; cero explícito sí es gratuito. Los incluidos requieren precio para publicar una referencia completa. Se
conserva el subtotal conocido identificado como parcial.

El CCL se administra aparte en Administración → Cotización CCL (/admin/tarifario). Consultar CCL de venta, revisar y
aplicar; también permite carga manual. La consulta no publica. Aplicar cambia el equivalente en ARS del catálogo, y cada
estimación guarda el CCL utilizado. No hay actualización automática programada.

### 5.1. Adicionales compartidos — etapa técnica 6.2

Implementado y migrado en la base SQLite local durante el cierre autorizado de 6.2.

1. Abrir Administración → Precios → Adicionales compartidos (/admin/adicionales-compartidos).
2. Crear nombre, descripción, unidad y modo de cobro. El ID permanece estable.
3. Administrar precio en la moneda del tarifario vigente; guardar crea una versión con una sola fila central por
   concepto.
4. En el servicio, Precios y adicionales → Vincular compartido.
5. En Preguntas, asociarlo a respuestas igual que un específico. El selector distingue ambos tipos, muestra modo e
   importe y no edita precios.
6. Revisar con el simulador.
7. Para desvincular, retirar reglas activas y preguntas numéricas activas; el servidor informa dependencias. Desvincular
   desactiva el vínculo local, conserva el concepto central y sus snapshots.

Desactivar el concepto central lo excluye de cálculos nuevos en todos los servicios. No convierte específicos
existentes. Cargo único significa una vez por servicio: puede cobrarse en principal y adicional. El cargo único por
solicitud requiere una decisión comercial posterior.

### 6. Publicar y revisar

- Activar la categoría y el servicio.
- Para un servicio automático, verificar que la tarifa vigente tenga cobertura completa.
- Comprobar que las preguntas requeridas sean claras, que cada opción relevante active la regla esperada y que el
  concepto tenga precio.
- Revisar la ficha y hacer un cálculo completo en la plataforma. Confirmar que un caso fijo o variable muestre el
  importe esperado.
- Si se quiere mostrar en Inicio, seleccionar el servicio desde **Servicios destacados**. Se permiten hasta tres
  servicios activos de categorías activas.

Si falta configuración necesaria para calcular, el sistema deriva el caso a revisión profesional en lugar de inventar un
importe. En modalidad profesional, la tarjeta indica que el presupuesto se prepara después de revisar la solicitud.

## Persistencia y recorrido

La oferta pública filtra servicios y categorías activos. El servidor valida respuestas, descarta ocultas, selecciona la
base por segmento y aplica conceptos. Modos exactos en [Motor de estimación](motor-de-estimacion.md).

La previsualización dinámica no guarda estimaciones y admite faltantes. Continuar exige validación definitiva y
comprueba cambios de tarifa o CCL. Los servicios adicionales heredan el tipo principal y guardan su propio desglose. Los
snapshots conservan respuestas, conceptos, cantidades, precios unitarios, subtotales, moneda, tarifa y CCL disponibles.
No se inventan datos históricos ausentes.

Desactivar conserva referencias; eliminar exige ausencia de dependencias. Los presupuestos formales tienen su propio
versionado. El inventario local anterior era una observación del 27/11 y no representa el catálogo vigente de todas las
instalaciones: consultar Administración para inventariar, sin ejecutar seeders comerciales para reproducir ejemplos.

## Archivos principales del código

- Pantalla y ficha de alta: `resources/js/Screens/Admin/CatalogList.vue` y
  `resources/js/Screens/Admin/ServiceEditor.vue`.
- Preguntas, conceptos, reglas y precios vigentes del servicio:
  `resources/js/Components/Admin/ServiceConfiguration.vue`.
- Carga versionada de precios y CCL: `resources/js/Screens/Admin/Tariffs.vue` y
  `app/Http/Controllers/Admin/TariffController.php`.
- Validación y guardado del catálogo: `app/Http/Controllers/Admin/CatalogConfigurationController.php`.
- Publicación de tarifarios: `app/Http/Controllers/Admin/TariffController.php`.
- Lectura del catálogo y cálculo del estimador: `app/Services/Catalog/ServiceCatalog.php`.
- Datos iniciales: `database/seeders/SynauxCatalogSeeder.php` y seeders específicos de tarifas.

La carga habitual se hace desde Administración y queda en la base de datos. Los seeders solo preparan contenido inicial
repetible para una instalación; no son el formulario de carga ni necesariamente contienen los cambios hechos después
desde el panel. La pregunta global de tipo de cliente es compartida por los servicios y sus opciones determinan qué
renglón del tarifario se usa.

## Documentación relacionada

- [Roles y capacidades](roles-y-capacidades.md): quién tiene permiso para cargar esta configuración.
- [Reglas del ciclo de proyecto](reglas-del-ciclo-de-proyecto.md): qué ocurre tras enviar una solicitud y aceptar el
  presupuesto.

- [Guía del cliente](guia-del-cliente.md).
- [Motor de estimación](motor-de-estimacion.md).
- [Roadmap](roadmap.md).

## Adicionales a cotizar — etapa técnica 6.3

Implementado y disponible en la base SQLite local. La migración 000700 fue aplicada con autorización en la etapa 6.3.1
(lote 32), con respaldo íntegro y comparación sin cambios en registros anteriores. La 000600 también está aplicada.

1. Abrí Precios y adicionales y agregá o editá un específico. Para compartidos usá el formulario central.
2. En Modalidad de precio, elegí Precio configurado en el tarifario o A cotizar por un profesional. Es independiente de
   Modo de cobro (único, acumulativo, cantidad o heredado).
3. A cotizar no exige importe. Conservá unidad y modo para informar a Gestión las cantidades solicitadas.
4. Vinculá el concepto desde Preguntas como cualquier otro. El selector muestra A cotizar y su modo.
5. Probá el simulador. El subtotal conserva base y adicionales calculables; los cotizables aparecen en el desglose y
   llevan a revisión.
6. Cambiar modalidad publica otra versión económica. Los precios anteriores se conservan aunque no se usen. Volver a
   tarifario reutiliza el precio conservado, si existe; si falta se informa configuración incompleta.
7. En Gestión, Conceptos económicos solicitados muestra cantidades y conceptos por valorar. También está disponible al
   preparar el presupuesto.

Cero explícito es gratuito; precio faltante es configuración incompleta; A cotizar es intencional. Esta última no
invalida cobertura ni impide enviar una solicitud con respuestas válidas. No se convierte automáticamente ningún
concepto existente. Ver [Informe 6.3](informe-etapa-6-3.md).

## Organización y controles — etapa 6.3.1

En **Adicionales compartidos** se puede buscar por nombre y filtrar por estado y modalidad de precio. La tabla de
escritorio muestra estado, unidad, modo, precio, servicios y dependencias; en anchos menores a 1200 px se usan tarjetas.
La lista está paginada y permite elegir filas por página. Los contadores abren el detalle de vínculos y dependencias,
con acceso al servicio correspondiente. **Sin precio configurado**, **US$ 0** y **A cotizar** representan situaciones
diferentes.

En el servicio, **Agregar concepto** crea un específico; **Vincular compartido** usa la identidad central; **Reutilizar
concepto** copia un específico independiente. Los grupos distinguen incluidos por defecto, activados por respuestas y
específicos sin condición configurada. Para desvincular hay que resolver también asociaciones heredadas; no basta con
ocultar una pregunta. Se mantienen los controles del servidor.

Las preguntas binarias se muestran como **Sí/No**. Sus dos opciones e identificadores se conservan y no se pueden
quitar, reemplazar ni convertir mediante el formulario o una petición manipulada. Sí y No siguen admitiendo varios
adicionales. El selector indica el origen y modo en sus opciones, muestra el importe una sola vez y permite retirar
chips. Sin conceptos disponibles se muestra una sola explicación por formulario.

El simulador presenta el subtotal parcial con la misma jerarquía del total completo: importe en USD, equivalente ARS y
cantidad de conceptos a cotizar en líneas separadas. El precio sigue siendo calculado exclusivamente por el servidor.
Ver [informe y capturas de 6.3.1](informe-etapa-6-3-1.md).

## Reglas combinadas — bloque A de 6.4

En Estimación → Agregar regla combinada, elegir nombre, concepto activo, unidades, Todas (AND) o Al menos una (OR) y
entre 2 y 20 condiciones. Cada condición usa una pregunta de selección propia o general, un operador compatible y una
respuesta activa. Guardar o editar no convierte las vinculaciones simples de Preguntas. La advertencia de redundancia
informa otras activaciones del mismo concepto: revisar si se busca acumular o cobrar una vez. No se puede retirar una
opción utilizada por una regla activa; desactivar la regla primero. La migración 000800 está aplicada en la base local,
lote 33.

## Adicionales porcentuales — bloque B de 6.4

**Estado:** implementados, probados y habilitados en la base SQLite local. Migraciones 000800/000900 aplicadas con
autorización el 28/11/2026, lotes 33/34, con respaldo verificado y sin cambios en datos anteriores.
Ver [registro de aplicación](aplicacion-migraciones-6-4.md).

1. En **Precios y adicionales → Agregar concepto** o **Editar**, completar los datos habituales. Para un compartido,
   usar **Administración → Adicionales compartidos → Crear/Editar concepto**.
2. Mantener **Modalidad de precio → Precio configurado en el tarifario** y elegir **Modalidad económica → Porcentaje
   sobre el precio base**.
3. Ingresar **Porcentaje**, entre **0 y 100**, con hasta dos decimales. Cero es explícito; vacío es configuración
   pendiente y requiere revisión si se activa. Un incluido por defecto sin porcentaje no tiene cobertura suficiente para
   publicar.
4. El porcentaje se aplica una sola vez sobre la base correspondiente al tipo de cliente. No se multiplica por unidades
   del concepto ni por condiciones satisfechas. El modo almacenado para otros usos se conserva, pero la aplicación
   porcentual es una vez por servicio.
5. Guardar publica una versión económica nueva. No se carga un segundo precio monetario para ese concepto en Editar
   precios. Cambiar luego los precios base conserva las tasas versionadas.
6. Asociar el concepto a respuestas desde **Preguntas**, incluirlo por defecto o activarlo desde una regla combinada. El
   selector muestra el porcentaje de solo lectura.
7. Probar en **Estimación**: se muestran porcentaje, importe calculado, base, motivo de activación y total o subtotal
   parcial. El cliente ve una explicación comercial; Gestión conserva el detalle del snapshot.

**A cotizar por un profesional** sigue siendo independiente. En esa modalidad se conservan las cantidades y no se
inventa un importe porcentual. Al volver a tarifario se utiliza el tipo y la tasa conservados, si están configurados.

Ejemplo ilustrativo: base USD 800 + adicional fijo USD 120 + 20 % sobre base (USD 160) = USD 1080. Dos tasas de 20 % y
10 % suman USD 160 y USD 80 sobre la misma base; no se capitalizan. Si la base es USD 800–1000, el 20 % produce USD
160–200. Ver [informe 6.4](informe-etapa-6-4.md).

## Aviso de conceptos sin precio vigente

Actualización: 28 de noviembre de 2026. En **Precios y adicionales**, junto a **Editar precios / Configurar precios**,
un indicador de advertencia cuenta los conceptos activos sin configuración vigente, aunque todavía no estén vinculados a
preguntas. Se actualiza con los datos del servidor después de guardar precios. Excluye **A cotizar por un profesional**
y conceptos inactivos; un importe explícito de cero y un porcentaje configurado son válidos. Los compartidos utilizan su
precio central vigente, que se configura en Adicionales compartidos.

Al crear un concepto activo pendiente, la notificación existente indica **Servicios → Precios y adicionales → Editar
precios**. Los porcentuales configurados y los conceptos a cotizar no generan ese aviso. Es una ayuda administrativa: no
cambia validaciones, motor, precios ni snapshots.

## Eliminar un concepto específico

Desde **Precios y adicionales**, cada concepto específico tiene **Eliminar**, con la confirmación SweetAlert2 existente.
El borrado es definitivo solo si no tiene precios históricos (incluido cero), porcentajes configurados, reglas
simples/combinadas, opciones, preguntas de cantidad, perfiles o estimaciones/solicitudes históricas asociadas. Se
consideran también relaciones inactivas e instantáneas JSON, incluidas estimaciones retiradas de la lista. El diálogo
indica qué relación impide eliminarlo.

Un concepto vacío y sin uso puede eliminarse junto con sus metadatos de modalidad sin importes. No se borran precios ni
snapshots. Para retirar un concepto utilizado, editarlo y desactivarlo conserva el historial. Los compartidos mantienen
**Desvincular**: esta acción no elimina la identidad central ni afecta otros servicios. Las vistas de referencia no
ejecutan bajas reales.

### Ubicación de la visibilidad del servicio

«Mostrar en el catálogo» se encuentra debajo de la descripción de la pantalla, antes de las cuatro pestañas, y permanece
visible al cambiar de sección. El control es único y conserva el guardado mediante **Guardar servicio** en Información y
alcance; no publica automáticamente al marcarlo. Se mantienen los errores y la restricción de completar los precios
antes de publicar un servicio automático nuevo.

### Resultado del simulador — implementado

El botón **Simular estimación** abre un panel temporal a la derecha desde cualquier pestaña del servicio. Conserva las
respuestas al cerrar y reabrir el panel; **Reiniciar** limpia la prueba. El simulador presenta **Preguntas y
respuestas** y, debajo, **Resultado y desglose** en una sola columna, sin documento comercial, logo ni datos de cliente
o proveedor. Elegí las respuestas y pulsá **Calcular simulación**. Si editás las respuestas, conserva el resultado
anterior y te pide volver a calcular.

En todos los anchos, el resultado aparece debajo del formulario dentro del panel; en celular, el panel ocupa toda la
pantalla. Muestra base, adicionales, cantidades, subtotal, IVA a definir, total orientativo sin IVA, equivalencia
USD/ARS y referencia de tarifario/moneda/CCL. La tasa impositiva se define en el presupuesto formal.

Las cuatro pestañas conservan el menú del administrador y el navbar superior; el panel no abandona la edición.

La vista técnica del simulador presenta las preguntas y el resultado en una sola columna en todos los anchos y conserva
el cálculo manual existente. El panel usa `v-navigation-drawer` y no duplica el motor económico.

### Gestión de preguntas y reglas — implementado el 29/11/2026

Desde **Preguntas**, editar cambia el contenido; **Desvincular** oculta la pregunta solo en el servicio abierto y deja
una opción **Volver a vincular**. La pregunta general permanece disponible en los demás servicios. **Desactivar**
conserva la identidad y el historial. **Eliminar** se ofrece solo a preguntas locales sin respuestas, reglas, precios ni
condiciones dependientes; el servidor explica el bloqueo. La pregunta de sistema de tipo de cliente está protegida. Las
acciones piden confirmación.

Desde **Estimación**, una regla simple o combinada puede desactivarse. Eliminar una regla solo se permite cuando el
servicio no tiene estimaciones ni solicitudes históricas; una regla simple es el vínculo respuesta–concepto, de modo que
su baja segura también la desvincula. Las reglas combinadas retiran sus condiciones en la misma transacción. Las
respuestas y snapshots históricos se conservan.

### Catálogo administrativo y precios de referencia — implementado el 03/12/2026

En **Administración → Servicios y Categorías**, el buscador, los filtros compactos con labels flotantes (incluidos
selectores `VSelect`), la tabla (`VTable`) y la paginación se agrupan en una única superficie blanca con sombra suave,
sin marcos decorativos. El nombre de cada servicio enlaza directo a su edición; las columnas sintetizan **Tipo de
precio** y **Actualizado**, y la baja se agrupa en un menú de acciones contextuales que informa cuándo está bloqueada
por servicios o proyectos pendientes.

En el editor del servicio, las tablas de preguntas, adicionales, reglas simples y reglas combinadas usan `VTable` sobre
superficies blancas elevadas. La pestaña **Precios y adicionales** muestra **Precios de referencia** en dos tablas
separadas: **Precio base por tipo de cliente** y **Precios de conceptos**, destacando en cada fila los importes o
porcentajes pendientes de carga.
