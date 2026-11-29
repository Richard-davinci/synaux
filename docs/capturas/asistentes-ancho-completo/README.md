# Asistentes económicos de ancho completo

Actualizado: 29 de noviembre de 2026.

**Estado vigente del simulador:** se restauró la vista de `0eb086e`, anterior a la introducción del documento comercial en `b806763`. Muestra Preguntas y respuestas / Resultado y desglose; sin logo o partes, sin fullscreen y con el menú administrativo habitual. Capturas actuales: [escritorio](simulador-basico-1440.png), [celular](simulador-basico-375.png), [subtotal pendiente](simulador-basico-parcial-1440.png). Los importes ilustrativos solo se sustituyeron en el navegador; se comprobaron total USD 1.330, subtotal USD 800, cantidades, concepto a cotizar, aviso desactualizado y reinicio. Las capturas `simulador-restaurado-*` de la corrección intermedia también quedan como históricas.

**Corrección intermedia `063725b`:** las capturas originales de este directorio documentan `3d80900` y ya no representan el diseño vigente del documento ni el ancho del simulador. Primero se restauraron el contenedor centrado de 1040 px del simulador y la hoja anterior con encabezado azul. Evidencia de ese paso: [simulador en escritorio](simulador-restaurado-1440.png), [simulador móvil](simulador-restaurado-375.png). El [presupuesto restaurado](presupuesto-restaurado-1440.png) conserva su diseño general; posteriormente Cliente y Proveedor pasaron a dos columnas en escritorio y se apilan en hojas de hasta 420 px. El estimador y Gestión conservan el ancho fluido; el simulador vigente es el de las capturas `simulador-basico-*` enlazadas arriba.

Verificado en Chromium contra `http://127.0.0.1:8010/`, en 375, 768, 1024 y 1440 px. Cada flujo tiene capturas del formulario; en 375/768 px se agrega la captura del documento fullscreen. En escritorio se conserva la página completa para consultar encabezado, desglose y total.

- [Estimador, escritorio](cliente-1440.png) · [celular](cliente-375.png) · [documento móvil](cliente-375-documento.png).
- [Simulador, escritorio](simulador-1440.png) · [celular](simulador-375.png) · [documento móvil](simulador-375-documento.png).
- [Gestión, escritorio](presupuesto-1440.png) · [celular](presupuesto-375.png) · [documento móvil](presupuesto-375-documento.png).
- [Mediciones de las doce combinaciones](verificacion.json).

Estimador: formulario público. Simulador y Gestión: galería local de prototipos, sin escrituras comerciales. Las respuestas económicas de previsualización y simulación se sustituyeron únicamente en el navegador por datos ilustrativos (USD 1.330, CCL 1.700); no representan precios comerciales ni una cotización vigente. Los prototipos usan identidades de ejemplo y pueden omitir campos del proveedor que sí recibe la ruta autenticada. No se guardaron formularios ni se alteraron cuentas, permisos, precios o snapshots.

Comprobado: márgenes 24/16 px; proporción 55/45 descontando la separación; menú ausente durante los procesos; retorno al cambiar de pestaña del simulador; fullscreen con campos conservados al cerrar; hoja de altura natural; una fila por cada parte; ausencia de scroll horizontal y de errores JavaScript. Los resultados de negocio se verifican por las pruebas específicas, no por las respuestas ilustrativas de estas capturas.
