# Caso demostrativo LiliTech

Actualizado: 29 de noviembre de 2026. **Implementado en la SQLite local.**

El seeder `database/seeders/LiliTechDemoSeeder.php` carga el servicio **Desarrollo Tienda Online (eCommerce Básico)** y
recorre el flujo comercial con la cuenta de cliente existente. No crea usuarios ni cambia credenciales.

## Catálogo y estimación

- Categoría **Tiendas online**; servicio activo y publicado en `/servicios/tienda-online-ecommerce-basico`.
- Precios base en USD: Particular 250, PyME 500 y Empresa 750. Se guardan como segmentos en una versión nueva del
  tarifario propio; los precios anteriores se copian sin cambios.
- Plataforma obligatoria sin recargo; tres preguntas opcionales de cantidad; siete preguntas Sí/No. Solo **Sí** activa
  una regla. Las cantidades omitidas y las respuestas **No** no suman conceptos. El motor existente rechaza un cero
  ingresado en una pregunta numérica; para no pedir unidades se deja vacía.
- Nueve conceptos específicos, con el mismo precio unitario para todos los segmentos. El logotipo usa el vínculo al
  concepto compartido ya publicado y conserva su importe central.
- La estimación PyME usa WooCommerce, 20 productos, una pasarela y una ronda adicionales, seis respuestas afirmativas y
  **No** para logotipo. Resultado: **USD 1.135**. Guarda respuestas, líneas, tarifa 20 y CCL 1.751,30 de la
  configuración local. La equivalencia ARS es orientativa; el documento formal se emite en USD.

## Solicitud, versiones y proyecto

1. La solicitud privada sale de la estimación con presupuesto disponible de USD 1.500 y plazo solicitado de 45 días.
2. Gestión emite la versión 1 por subtotal **USD 1.135**. La cuenta cliente solicita eliminar la pasarela adicional
   mediante **Rechazar**, con el motivo conservado en esa versión.
3. Gestión emite la versión 2 sin esa línea: subtotal **USD 1.085**. La cuenta cliente la acepta y el sistema crea el
   proyecto en estado **pendiente**, sin responsable inicial.
4. El presupuesto usa la tasa inicial de IVA del editor (**0 %** en este caso); no se inventó otra tasa. El plan
   `sena_saldo` genera dos obligaciones pendientes de **USD 542,50**. No se registran pagos ni entregas.

## Ejecutar y comprobar

Ejecutar únicamente sobre una SQLite local respaldada:

```powershell
C:\xampp8.2\php\php.exe artisan db:seed --class=Database\Seeders\LiliTechDemoSeeder --force
```

La carga es transaccional. Repetirla después de completar el caso detecta el proyecto aceptado y no crea otro servicio,
versión, estimación, solicitud o proyecto. Si encuentra una solicitud parcial con el mismo título, se detiene para
revisión manual.

En esta base: categoría 31, servicio 31, tarifa 20, estimación 22, solicitud 18, presupuesto 6, versiones 10 y 11,
proyecto 4. Los IDs pueden variar en otra base.

Se verificó primero sobre una copia aislada y luego en la base local: idempotencia, subtotal sin adicionales de USD 500,
subtotales formales, conservación de precios previos y snapshots históricos, `integrity_check=ok` y ninguna infracción
de claves foráneas. No se hicieron comprobaciones visuales ni se modificó el motor económico.
