# Revisión de administración

Lista de cambios pendientes acordados. Se omiten los puntos que ya fueron revisados y aprobados.

## Diseño general

- [ ] Unificar el diseño de las tablas, incluida la cabecera, para que todas sigan el mismo estilo.

## Administración · Catálogo

- [ ] Eliminar el botón **“Revisar etapa 2”**.
- [ ] Mostrar los destacados del inicio como chips.
- [ ] En la vista previa del servicio, mostrar los precios además de la descripción.
- [ ] Definir cómo mostrar las preguntas asociadas en la vista previa: en pestañas o en secciones desplegables separadas en cards.
- [ ] Dejar solo **“Mostrar en el catálogo”** y quitar el texto de ayuda sobre guardar la ficha, cargar importes y activar la publicación.

## Simulador · Prueba interna del servicio

- [ ] Cambiar **“Prueba interna usa configuración guardada”** por **“Simulación de estimación”**.
- [ ] Eliminar el chip **“Servicio publicado”**.
- [ ] Usar el mismo modal que al editar un precio vigente.
- [ ] Cambiar el botón **“Cerrar”** del encabezado por una **X** y agregar un botón **“Cerrar”** en el footer.

## Servicios · Editar servicio

### Precios adicionales

- [ ] Abrir **“Vincular compartido”** en un modal centrado, en lugar de un panel lateral.
- [ ] Mejorar la presentación de los enlaces a servicios vinculados y dependencias económicas.

### Preguntas

- [ ] Evaluar cómo agregar y eliminar preguntas del sistema.
- [ ] Permitir eliminar una pregunta general de forma global, sin tener que desvincularla servicio por servicio.
- [ ] Mostrar las preguntas en una tabla con pregunta, estado, tipo de respuesta o concepto y acciones.
- [ ] Agregar una vista previa por pregunta, accesible con un ícono de ojo.
- [ ] Usar íconos con tooltips para **Reutilizar**, **Editar**, **Desvincular** y **Desactivar**; mostrar **Eliminar** en rojo.
- [ ] Aclarar la diferencia entre **Desvincular** —quitar la pregunta de ese servicio— y **Desactivar** —dejarla inactiva—, e indicar a qué alcance aplica la desactivación.

## Estimación · Composición de la estimación

- [ ] Mostrar las **Reglas del cálculo** en una tabla con sus acciones.
- [ ] Incluir las reglas económicas combinadas.

## Administración · Categorías

- [ ] Centrar la cantidad de servicios en la columna **Servicios**.
- [ ] Deshabilitar **Eliminar** mientras una categoría tenga servicios asociados.

## Administración · Encabezados de sección

- [ ] Eliminar los subtítulos pequeños en mayúsculas: **“Catálogo”** en Catálogo de servicios; **“Administración”** en Categorías, Cotización CCL, Datos de organización y Equipo; y **“Administración precios”** en Adicionales compartidos.

## Administración · Cotización CCL

- [ ] Reducir el formulario de carga manual: que el campo ocupe cuatro columnas y el botón use su ancho automático.

## Administración · Datos de organización

- [ ] Quitar el fondo azul o verde translúcido del contenedor y ajustar sus márgenes.

## Administración · Equipo

- [ ] Ajustar las validaciones de **Agregar miembro**: mostrar mensajes personalizados en rojo debajo de los campos, incluida la validación del correo.
- [ ] Agregar filtros de equipo por **rol** y **fecha**, además de la búsqueda por nombre o correo.
- [ ] Quitar **Restablecer contraseña** por ahora.
- [ ] Corregir la dirección usada por el enlace de activación que se comparte; actualmente no funciona y muestra `signup.txt`. Usar la dirección correcta, por ejemplo `127.0.0.1:28010` o la que corresponda a la configuración.
- [ ] Poner **Eliminar** en las acciones de la tabla y mostrarlo en rojo. Antes de eliminar, pedir confirmación con un mensaje que indique que se quitará el rol de la cuenta y se eliminará del sistema, y que la acción no se puede deshacer. Mostrar una notificación al completar la acción.
- [ ] Si una persona tiene proyectos pendientes o tareas asignadas sin completar, deshabilitar **Eliminar** e indicar el motivo.

## Eliminación de servicios y adicionales

- [ ] Deshabilitar **Eliminar** en un servicio si tiene proyectos pendientes.
- [ ] Agregar **Eliminar** a los adicionales compartidos y deshabilitarlo si están vinculados a servicios.
