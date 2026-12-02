# Revisión de administración

Lista de cambios pendientes acordados. Se omiten los puntos que ya fueron revisados y aprobados.

## Diseño general

- [x] Unificar el diseño de las tablas, incluida la cabecera, para que todas sigan el mismo estilo.

## Administración · Catálogo

- [x] Eliminar el botón **“Revisar etapa 2”**.
- [x] Mostrar los destacados del inicio como chips.
- [x] En la vista previa del servicio, mostrar los precios además de la descripción.
- [x] Definir cómo mostrar las preguntas asociadas en la vista previa: en pestañas o en secciones desplegables separadas en cards.
- [x] Dejar solo **“Mostrar en el catálogo”** y quitar el texto de ayuda sobre guardar la ficha, cargar importes y activar la publicación.

## Simulador · Prueba interna del servicio

- [x] Cambiar **“Prueba interna usa configuración guardada”** por **“Simulación de estimación”**.
- [x] Eliminar el chip **“Servicio publicado”**.
- [x] Usar el mismo modal que al editar un precio vigente.
- [x] Cambiar el botón **“Cerrar”** del encabezado por una **X** y agregar un botón **“Cerrar”** en el footer.

## Servicios · Editar servicio

### Precios adicionales

- [x] Abrir **“Vincular compartido”** en un modal centrado, en lugar de un panel lateral.
- [x] Mejorar la presentación de los enlaces a servicios vinculados y dependencias económicas.

### Preguntas

- [x] Evaluar cómo agregar y eliminar preguntas del sistema.
- [x] Permitir eliminar una pregunta general de forma global, sin tener que desvincularla servicio por servicio.
- [x] Mostrar las preguntas en una tabla con pregunta, estado, tipo de respuesta o concepto y acciones.
- [x] Agregar una vista previa por pregunta, accesible con un ícono de ojo.
- [x] Usar íconos con tooltips para **Reutilizar**, **Editar**, **Desvincular** y **Desactivar**; mostrar **Eliminar** en rojo.
- [x] Aclarar la diferencia entre **Desvincular** —quitar la pregunta de ese servicio— y **Desactivar** —dejarla inactiva—, e indicar a qué alcance aplica la desactivación.

## Estimación · Composición de la estimación

- [x] Mostrar las **Reglas del cálculo** en una tabla con sus acciones.
- [x] Incluir las reglas económicas combinadas.

## Administración · Categorías

- [x] Centrar la cantidad de servicios en la columna **Servicios**.
- [x] Deshabilitar **Eliminar** mientras una categoría tenga servicios asociados.

## Administración · Encabezados de sección

- [x] Eliminar los subtítulos pequeños en mayúsculas: **“Catálogo”** en Catálogo de servicios; **“Administración”** en Categorías, Cotización CCL, Datos de organización y Equipo; y **“Administración precios”** en Adicionales compartidos.

## Administración · Cotización CCL

- [x] Reducir el formulario de carga manual: que el campo ocupe cuatro columnas y el botón use su ancho automático.

## Administración · Datos de organización

- [x] Quitar el fondo azul o verde translúcido del contenedor y ajustar sus márgenes.

## Administración · Equipo

- [x] Ajustar las validaciones de **Agregar miembro**: mostrar mensajes personalizados en rojo debajo de los campos, incluida la validación del correo.
- [x] Agregar filtros de equipo por **rol** y **fecha**, además de la búsqueda por nombre o correo.
- [x] Quitar **Restablecer contraseña** por ahora.
- [x] Corregir la dirección usada por el enlace de activación que se comparte; actualmente no funciona y muestra `signup.txt`. Usar la dirección correcta, por ejemplo `127.0.0.1:28010` o la que corresponda a la configuración.
- [x] Poner **Eliminar** en las acciones de la tabla y mostrarlo en rojo. Antes de eliminar, pedir confirmación con un mensaje que indique que se quitará el rol de la cuenta y se eliminará del sistema, y que la acción no se puede deshacer. Mostrar una notificación al completar la acción.
- [x] Si una persona tiene proyectos pendientes o tareas asignadas sin completar, deshabilitar **Eliminar** e indicar el motivo.

## Eliminación de servicios y adicionales

- [x] Deshabilitar **Eliminar** en un servicio si tiene proyectos pendientes.
- [x] Agregar **Eliminar** a los adicionales compartidos y deshabilitarlo si están vinculados a servicios.
