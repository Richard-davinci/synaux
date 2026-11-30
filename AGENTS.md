# Instrucciones de desarrollo de Synaux

- Trabajar en esta carpeta `synaux`. La carpeta hermana `synaux-base` es material de referencia.
- Al terminar cada bloque de trabajo, ejecutar las verificaciones correspondientes y crear un commit con los cambios de
  ese bloque, sin esperar una nueva solicitud. Informar el identificador del commit al finalizar; no hacer push salvo
  indicación explícita.
- Escribir la marca siempre como `synaux`, en minúsculas, en los textos visibles, metadatos y nombres de documentos
  generados. Conservar los SVG originales y los identificadores técnicos existentes.
- Para aprender y mantener el proyecto, escribir comentarios explicativos en español por cada bloque lógico de código
  propio que se agregue o modifique. Explicar su propósito, los datos que recibe y las decisiones relevantes; usar la
  sintaxis correcta de Vue, JavaScript, CSS, Blade y PHP. No modificar bibliotecas de terceros ni SVG originales para
  agregar comentarios.
- Usar nombres en español para los componentes y módulos propios nuevos. Conservar los términos técnicos habituales en
  inglés y los nombres que forman parte de contratos existentes.
- Stack elegido: Laravel, Inertia, Vue y Vuetify. No incorporar Tailwind.
- La raíz `/` presenta el proyecto mediante una landing independiente. La plataforma se abre en `/plataforma`, empezando
  por un catálogo público. Mantener diferenciadas la presentación de marca y la navegación de la aplicación.
- Marca vigente desde el 20 de octubre de 2026: logo VERTICAL de «00 · Aprobado»,
  Figma https://www.figma.com/design/DAWObWWcHYQlYXYOgb38Q1?node-id=668-2 . Usar los SVG originales exportados sin
  cambios en `resources/images/brand/synaux-vertical-*.svg`; su procedencia está documentada en
  `resources/images/brand/ORIGEN.md`. Los logos horizontales de `../../07 - Recursos finales/` pertenecen a la versión
  anterior y se conservan como referencia. No reconstruir, recolorear ni volver a girar la marca.
- Fuente de paleta y tipografías (la geometría del logo fue actualizada en el aprobado de Figma):
  `../../07 - Recursos finales/01 - PDF/SYNAUX-Presentacion-final.pdf`. Coincide con los SVG finales: `#153B64`,
  `#1F6F7F`, `#2DB3A3`, `#FFFFFF`, `#F5F9FA` y `#446075`. Usar Space Grotesk para títulos y Nunito para lectura.
- Prototipo de referencia: https://www.figma.com/make/now6Z7rz57eRDlQtAB9Llu/Prototipo-navegable-de-SYNAUX . Está
  desactualizado en sus imágenes; usar la marca de Recursos finales y el alcance funcional vigente. No trasladar el
  selector de roles de demostración como autenticación real.
- Conservar la escala proporcional del logo vertical. Mínimos del aprobado: 100 px de ancho sin eslogan y 200 px con
  eslogan; símbolo independiente: 64 px de alto. No adaptar el símbolo a favicon sin validar su legibilidad específica.
- Actualización explícita del 17 de noviembre de 2026: en las barras de navegación usar el SVG horizontal entregado por
  el usuario, `resources/images/brand/synaux-horizontal-sin-slogan-color.svg`, completo y proporcional a 175 px de
  ancho, tanto en la landing como en la plataforma. Su procedencia está documentada en
  `resources/images/brand/ORIGEN.md`; reemplaza el PNG horizontal anterior. En la presentación principal y el pie
  mantener el logo vertical original CON eslogan «Creciendo juntos», en color o blanco según el fondo. Mantener los
  colores exactos de la presentación final; solo usar transparencias de esos mismos colores para bordes y decoración. No
  introducir nuevas paletas ni cambiar el diseño decidido por el usuario. En pantallas más angostas que el ancho
  recomendado, mantener el logo completo y proporcional dentro del espacio disponible, verificando la legibilidad del
  eslogan.
- La landing debe tener predominio de fondo blanco y mostrar el logo principal CON eslogan en sus colores originales,
  también en su presentación principal, a 360 px de ancho en escritorio. En el pie usar 200 px con eslogan. Evitar
  grandes fondos azules y composiciones que sustituyan el logo completo por el símbolo aislado. Reservar azul y turquesa
  para tipografía, controles y detalles; no rotar ni alterar el logo principal.
- Alcance ampliado por solicitud explícita del 20 de octubre de 2026: implementar todas las pantallas
  de https://www.figma.com/design/nJAZnBNmIWnDQaTZA4eg3b , incluidas oportunidades, propuestas y profesionales. El único
  cambio visual es reemplazar sus logos por la marca vertical aprobada. Mantener rutas y permisos reales; un selector de
  referencia no debe conceder acceso a registros privados.
- La interfaz debe usar lenguaje comprensible para el usuario, conservar formularios ante errores y distinguir
  estimación orientativa de presupuesto formal.

## Documentación permanente

- Cada implementación actualiza documentos funcionales y técnicos de docs/, contrastados con código, rutas y reglas
  reales. Conservar enlaces relativos y diagramas Mermaid. Usar español argentino, fecha de actualización y estados
  implementado/parcial/pendiente. No incluir credenciales ni datos privados.
- Mantener docs/README.md y docs/roadmap.md con etapas, pruebas, migraciones, deuda, decisiones y commits.
- Checklist de cierre: código; pruebas automatizadas; verificación visual cuando corresponda; documentación funcional;
  documentación técnica; roadmap; commit registrado. Una etapa con documentación desactualizada no está cerrada.
