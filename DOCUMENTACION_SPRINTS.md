# Documentación de Sprints — Luxor Collection

> Documento para documentadores y testers.  
> Cada US explica qué hace la funcionalidad y cómo verificar que funciona correctamente.

---

## US-001 — Navegación SPA Fluida

### Explicación

La aplicación no recarga la página completa cuando el usuario navega entre secciones (catálogo, producto, carrito, checkout). Solo cambia el contenido necesario, lo que da una sensación de velocidad y fluidez. El encabezado (Header) con el logo, búsqueda y carrito se mantiene siempre visible sin parpadear.

El backend tiene una regla especial: cualquier ruta que no empiece con `/api/` redirige al `index.html` del frontend. Esto evita errores 404 cuando el usuario recarga directamente una página como `/producto/5`.

### Cómo probar

**Prueba 1 — Navegación sin recarga de página:**

1. Abrir las herramientas de desarrollador (F12) en la pestaña "Network" (Red)
2. Marcar la casilla "Disable cache" (Deshabilitar caché)
3. Ir a `http://localhost:5173/`
4. Hacer clic en cualquier producto del catálogo
5. Se debe ver que la URL cambia a `/producto/1` (o el ID correspondiente)
6. En la pestaña Network: no debe aparecer una recarga de `index.html`. Solo debe cargarse un archivo JavaScript pequeño (un chunk).

**Prueba 2 — Recarga directa en página hija (SPA fallback):**

1. Estando en `http://localhost:8000/producto/1` (contra el servidor PHP, no el de Vite)
2. Presionar F5 para recargar la página
3. La página debe cargarse correctamente mostrando el detalle del producto. No debe aparecer un error 404 ni una página en blanco.

**Prueba 3 — El Header se mantiene visible:**

1. Navegar entre varias páginas: inicio → producto → carrito
2. El Header con el logo "Luxor Collection", la barra de búsqueda y los iconos de cuenta y carrito debe permanecer visible y sin cambios todo el tiempo.

---

## US-002 — Accesibilidad Textual

### Explicación

Los lectores de pantalla (usados por personas con discapacidad visual) necesitan descripciones textuales en lugar de imágenes o iconos. Todos los botones y enlaces del sitio tienen etiquetas descriptivas ocultas que solo ven los lectores de pantalla, pero que permiten a personas ciegas o con baja visión navegar el sitio sin problemas.

### Cómo probar

**Prueba 1 — Verificar que existen etiquetas de accesibilidad:**

1. Abrir las herramientas de desarrollador (F12)
2. Ir a la pestaña "Console" (Consola)
3. Escribir y ejecutar: `document.querySelectorAll('[aria-label], .sr-only')`
4. Se debe mostrar una lista de elementos que incluye:
   - "Ir al inicio" (en el logo)
   - "Buscar productos" (en el campo de búsqueda)
   - "Buscar" (en el botón de búsqueda)
   - "Cuenta (cliente)" o "Cuenta (admin)" según el rol
   - "Ver carrito" (en el icono del carrito)
   - "Paginacion" (en la navegación entre páginas)
   - "Eliminar" (en los botones de eliminar del carrito)

**Prueba 2 — Prueba con lector de pantalla:**

1. Activar el lector de pantalla del sistema (VoiceOver en Mac, NVDA en Windows)
2. Navegar por el sitio presionando la tecla Tab
3. Cada elemento debe anunciar su propósito al recibir el foco. Por ejemplo: "Ir al inicio, enlace" o "Buscar productos, campo de texto"

---

## US-003 — Selector Tallas Técnico (Anillos)

### Explicación

Los anillos se fabrican en diferentes tallas (diámetro interior en milímetros). Cuando un cliente ve un producto de la categoría "Anillos", aparecen botones numerados del 14 al 21 mm para que seleccione su talla. También hay un botón "Cómo medir?" que abre una ventana con instrucciones para medir el dedo correctamente.

Si el producto no es un anillo (por ejemplo, es una cadena o un perfume), el selector de tallas no se muestra.

### Cómo probar

**Prueba 1 — El selector de tallas aparece en anillos:**

1. Ir a la página de detalle de un producto que sea de la categoría "Anillos"
2. Se deben ver 8 botones numerados: 14, 15, 16, 17, 18, 19, 20 y 21, todos con la etiqueta "mm"
3. También se debe ver el enlace "Cómo medir?"

**Prueba 2 — Seleccionar una talla:**

1. Hacer clic en un botón, por ejemplo "17 mm"
2. El botón seleccionado debe resaltarse con un borde de color dorado y un fondo dorado tenue
3. Los demás botones deben verse normales (sin resaltar)

**Prueba 3 — Modal de guía de medición:**

1. Hacer clic en "Cómo medir?"
2. Debe abrirse una ventana emergente (modal) con instrucciones para medir el diámetro del dedo

**Prueba 4 — Productos que no son anillos no muestran el selector:**

1. Ir a la página de detalle de un producto de categoría "Cadenas", "Relojes" o "Perfumes"
2. NO debe aparecer el selector de tallas

---

## US-004 — Selector Largo Cadenas

### Explicación

Las cadenas vienen en diferentes largos, desde 35 cm (gargantilla ajustada al cuello) hasta 60 cm (caída larga). Cuando el cliente ve un producto de la categoría "Cadenas", aparecen tarjetas seleccionables con cada largo y una descripción de cómo cae esa cadena en el pecho. También hay un botón "Ver comparación" que ayuda a visualizar la diferencia entre largos.

### Cómo probar

**Prueba 1 — El selector de largos aparece en cadenas:**

1. Ir a la página de detalle de un producto de categoría "Cadenas"
2. Se deben ver 5 tarjetas con las opciones:
   - 35 cm — Gargantilla (ajustada al cuello)
   - 40 cm — Base del cuello
   - 45 cm — Caída media del pecho (el más popular)
   - 50 cm — Caída baja del pecho
   - 60 cm — Caída larga

**Prueba 2 — Seleccionar un largo:**

1. Hacer clic en una tarjeta, por ejemplo "45 cm"
2. La tarjeta seleccionada debe resaltarse con borde dorado y un anillo dorado alrededor
3. Las demás tarjetas deben verse sin resaltar

**Prueba 3 — Botón de comparación:**

1. Hacer clic en "Ver comparación"
2. Debe mostrarse una ventana o sección expandible que muestre todos los largos uno al lado del otro para comparar

---

## US-005 — Indicador Stock Real

### Explicación

El cliente puede ver cuántas unidades de un producto quedan disponibles en bodega. El indicador cambia de color según el nivel de stock: verde si hay suficiente (más de 5 unidades), ámbar si quedan pocas (entre 1 y 5), y rojo si está agotado (0 unidades). Cuando no hay stock, el botón de compra se deshabilita y aparece un campo para registrarse y recibir una notificación cuando el producto vuelva a estar disponible.

Además, se muestra si el envío puede ser el mismo día o al día siguiente, dependiendo de la hora del día. Si son antes de las 2:00 PM y hay stock, el cliente puede recibir el producto el mismo día.

El stock se actualiza automáticamente cada 5 segundos, por lo que si otro cliente compra el producto, el indicador se actualiza sin necesidad de recargar la página.

### Cómo probar

**Prueba 1 — El indicador cambia según el stock:**

1. Ir a la página de un producto con stock mayor a 5
2. El badge debe ser verde y mostrar "Stock: X" (con el número real)
3. Ir a un producto con stock entre 1 y 5
4. El badge debe ser ámbar y mostrar "Últimas X unidades"
5. Ir a un producto con stock 0
6. El badge debe ser rojo y mostrar "Producto agotado"

**Prueba 2 — Sin stock deshabilita la compra:**

1. Ir a un producto con stock 0
2. El botón "Agregar al carrito" debe estar deshabilitado (no se puede hacer clic)
3. Debe aparecer un campo de texto para ingresar el correo electrónico y un botón "Notificarme"

**Prueba 3 — El stock se actualiza en vivo:**

1. Abrir la página de un producto en una ventana del navegador
2. En otra ventana, abrir el panel de administración de productos
3. Cambiar el stock de ese producto (por ejemplo, de 5 a 0)
4. Volver a la primera ventana: en máximo 5 segundos, el badge debe reflejar el cambio

**Prueba 4 — Texto de envío:**

1. Mirar el texto al lado del badge de stock
2. Si la hora del sistema es antes de las 14:00 (2:00 PM), debe decir "Compra en las próximas X horas y recibe hoy"
3. Si es después de las 14:00, debe decir "Recibe mañana"

---

## US-006 — Ficha Técnica Relojería

### Explicación

Los relojes tienen características técnicas especiales que los clientes esperan ver: marca, calibre del movimiento, resistencia al agua (ATM), tipo de cristal, si es sumergible, material de la correa, etc. Actualmente esta funcionalidad **no está implementada**. El sistema reconoce la categoría "Relojes" y tiene una imagen por defecto para estos productos, pero usa la misma ficha técnica genérica de todos los productos (material, peso, número de serie).

### Estado actual

- La categoría "Relojes" existe y se puede asignar a productos
- Hay una imagen por defecto para relojes
- Pero no hay campos específicos como "calibre", "ATM", "movimiento" en la base de datos ni en el formulario de productos

### Cómo probar

**Prueba 1 — Verificar que no hay ficha técnica de reloj:**

1. Ir a la página de detalle de un producto de categoría "Relojes"
2. La ficha técnica solo muestra: material, pureza, peso, número de serie y garantía
3. **No** debe mostrar: calibre, ATM, movimiento, tipo de cristal, marca del reloj

**Prueba 2 — Verificar que la categoría existe:**

1. Desde la consola del navegador, ejecutar:
   ```
   fetch("http://localhost:8000/api/index.php?action=productos")
   ```
2. Revisar la respuesta: si hay productos con `"categoria": "Relojes"`, estos existen pero con ficha técnica genérica

---

## US-007 — Visualización Perfumería

### Explicación

Los perfumes tienen información específica: el volumen en mililitros, la pirámide olfativa (notas de salida, corazón y fondo), y la familia olfativa. El frontend tiene un componente visual tipo pirámide para mostrar las notas, pero este solo se activa si el backend envía los datos correspondientes. Actualmente los datos de perfume no se envían desde el backend (están en null).

### Cómo probar

**Prueba 1 — Verificar que la página de perfume carga sin errores:**

1. Ir a la página de detalle de un producto de categoría "Perfumes"
2. La página debe cargar correctamente, mostrando el nombre, precio y descripción del perfume
3. Si no hay datos de pirámide olfativa, simplemente no se muestra esa sección (no debe dar error)

---

## US-010 — Centro Descargas

### Explicación

El sistema permite descargar diferentes tipos de documentos: exportaciones de rentabilidad en CSV, documentos KYC de clientes (PDF o imágenes), y comprobantes de órdenes de compra. Todas las descargas usan el mismo mecanismo: el frontend solicita el archivo al backend mediante una petición `fetch` que incluye el token de autenticación, y al recibir la respuesta la convierte en un archivo descargable.

Para que los archivos CSV se vean correctamente en Excel (con acentos y caracteres especiales), el backend agrega una marca especial al inicio del archivo llamada BOM (Byte Order Mark) que le indica a Excel que el archivo está en formato UTF-8.

### Cómo probar

**Prueba 1 — Descargar CSV de rentabilidad:**

1. Iniciar sesión como administrador
2. Ir a la sección "Reportes" del panel admin
3. Hacer clic en el botón "Exportar CSV"
4. Se debe descargar un archivo llamado `rentabilidad_productos.csv`

**Prueba 2 — Verificar que el CSV se ve correcto en Excel:**

1. Abrir el archivo descargado en Excel (arrastrarlo o usar Archivo → Abrir)
2. Los títulos y datos deben verse correctamente
3. Las palabras con acento (como "Categoría", "Ingresos", "Ganancias") deben verse bien, no con caracteres extraños como "CategorÃ­a"

**Prueba 3 — Verificar que el CSV tiene datos reales:**

1. Abrir el archivo descargado con el Bloc de notas o VS Code
2. Las primeras líneas deben contener datos de categorías con sus ingresos, costos y ganancias
3. Los valores numéricos no deben ser todos ceros; deben reflejar los datos reales de la base de datos

**Prueba 4 — Sin autenticación no se puede descargar:**

1. Abrir una ventana de incógnito (sin sesión iniciada)
2. Ir a la URL de descarga directamente (http://localhost:8000/api/index.php?action=reportes/exportar)
3. Debe aparecer un mensaje de error: "Token de autenticacion requerido"

**Prueba 5 — Descarga de documentos KYC:**

1. En el panel admin, ir a "Verificaciones KYC"
2. Hacer clic en "Ver documento" de cualquier solicitud que tenga archivo
3. El PDF o imagen debe abrirse en una nueva pestaña (no debe pedir autenticación porque el token ya está en la sesión)

---

## US-011 — Autenticación Frontend

### Explicación

El sistema tiene dos tipos de usuarios: administradores y clientes. Cada uno tiene acceso a diferentes secciones del sitio. Los administradores pueden acceder al panel de administración completo, mientras que los clientes solo pueden ver el catálogo, el carrito y su cuenta personal.

Cuando un usuario inicia sesión, sus datos se guardan en el almacenamiento local del navegador. Las rutas protegidas (como el panel admin o la cuenta del cliente) verifican que el usuario tenga la sesión activa y el rol correcto antes de mostrar el contenido. Si no, redirigen automáticamente a la página de inicio de sesión.

El registro solo permite crear cuentas de tipo "cliente". Los administradores deben ser creados directamente en la base de datos.

### Cómo probar

**Prueba 1 — Inicio de sesión exitoso (admin):**

1. Ir a la página de inicio de sesión
2. Ingresar las credenciales de administrador:
   - Correo: admin@luxor.com
   - Contraseña: Admin1234!
3. Hacer clic en "Iniciar sesión"
4. Debe redirigir automáticamente al panel de administración

**Prueba 2 — Inicio de sesión fallido:**

1. Ir a la página de inicio de sesión
2. Ingresar un correo o contraseña incorrectos
3. Debe aparecer un mensaje de error visible, como "Credenciales invalidas" o "Email y contraseña son requeridos"

**Prueba 3 — Acceso a ruta protegida sin autenticación:**

1. Cerrar sesión completamente
2. En la barra de direcciones, escribir: `http://localhost:5173/admin`
3. Debe redirigir automáticamente a la página de inicio de sesión

**Prueba 4 — Cliente no puede acceder al admin:**

1. Iniciar sesión como cliente (registrarse si no existe una cuenta)
2. Ir a `http://localhost:5173/admin`
3. Debe redirigir a la página principal del catálogo

**Prueba 5 — Registro de nuevo usuario:**

1. Ir a la página de registro
2. Ingresar un nombre, correo y contraseña válidos (mínimo 8 caracteres, con mayúscula, minúscula, número y carácter especial)
3. Hacer clic en "Registrarse"
4. Debe iniciar sesión automáticamente y redirigir al catálogo

**Prueba 6 — Cerrar sesión:**

1. Estando autenticado, hacer clic en "Cerrar sesión" (en el menú del usuario o en el botón del panel admin)
2. Debe redirigir a la página principal
3. Ir a una página protegida (como `/admin`) debe redirigir nuevamente al inicio de sesión

**Prueba 7 — Verificar que los datos de sesión se guardan:**

1. Después de iniciar sesión, abrir las herramientas de desarrollador (F12)
2. Ir a la pestaña "Application" (Aplicación) → "Local Storage"
3. Debe aparecer una entrada llamada `luxor.token` con un valor como `token_1_1712345678`
4. Debe aparecer una entrada llamada `luxor.session` con los datos del usuario en formato JSON

---

## US-012 — Temporizador Reserva

### Explicación

Cuando un cliente agrega un producto al carrito, ese producto se "reserva" por 15 minutos para que nadie más pueda comprarlo mientras el cliente procesa su pago. El cliente ve un contador regresivo que muestra el tiempo restante. Si el tiempo se acaba, la reserva se libera y otro cliente puede comprar el producto.

El cliente puede extender la reserva una sola vez por 5 minutos adicionales (para un total de 20 minutos). La reserva se maneja del lado del servidor usando Redis, una base de datos en memoria que permite establecer tiempos de expiración automáticos.

### Cómo probar

**Prueba 1 — El temporizador aparece al agregar al carrito:**

1. Ir a la página de detalle de cualquier producto
2. Hacer clic en "Agregar al carrito"
3. Debe aparecer un texto que dice "RESERVADO POR 14:32" (o un tiempo similar) que comienza a contar hacia abajo segundo a segundo

**Prueba 2 — El temporizador continúa en el carrito:**

1. Agregar un producto al carrito
2. Ir a la página del carrito
3. El temporizador debe seguir visible y contando desde donde estaba (no debe reiniciarse)

**Prueba 3 — Extender la reserva:**

1. En la página del carrito, hacer clic en "Extender reserva"
2. El temporizador debe sumar 5 minutos al tiempo restante
3. Hacer clic nuevamente en "Extender reserva": no debe funcionar, solo se permite una extensión

**Prueba 4 — Verificar la reserva en Redis (si hay acceso al servidor):**

1. Desde una terminal, ejecutar: `redis-cli KEYS 'reserva:*'`
2. Debe mostrar las claves de reserva activas, por ejemplo: `reserva:producto:1:usuario:1` y `reserva_global:producto:1`

---

## US-015 — Validación COD Checkout

### Explicación

El pago contra entrega (COD) solo está disponible en ciertas ciudades de Colombia. Cuando el cliente llena su dirección de envío, el sistema debe consultar si la ciudad ingresada permite este método de pago y mostrar u ocultar la opción correspondiente.

**Nota importante:** Actualmente solo el backend está implementado. La funcionalidad del frontend (mostrar/ocultar la opción de pago según la ciudad) está pendiente de desarrollar.

El backend guarda en caché los resultados de la consulta por 24 horas usando Redis, para no tener que consultar la base de datos cada vez. Si la ciudad no está registrada en la base de datos, el sistema consulta una lista de ciudades principales (Bogotá, Medellín, Cali, Barranquilla, Cartagena) como fallback.

### Cómo probar

**Prueba 1 — Consultar ciudad con cobertura:**

Desde una terminal, ejecutar:
```
curl -s -X POST "http://localhost:8000/api/index.php?action=validaciones/cod" -H "Content-Type: application/json" -d "{\"ciudad\":\"Bogotá\"}"
```

La respuesta debe indicar que la ciudad tiene cobertura:
- `disponible: true`
- `costo: 5000`
- `mensaje` indicando que el servicio está disponible

**Prueba 2 — Consultar ciudad sin cobertura:**

```
curl -s -X POST "http://localhost:8000/api/index.php?action=validaciones/cod" -H "Content-Type: application/json" -d "{\"ciudad\":\"Leticia\"}"
```

La respuesta debe indicar que la ciudad NO tiene cobertura:
- `disponible: false`
- `mensaje` indicando que el servicio no está disponible

**Prueba 3 — Verificar que el frontend muestra la opción correcta (pendiente):**

Cuando se implemente el frontend, al escribir una ciudad en el checkout debe aparecer un indicador visual:
- Mientras consulta: debe decir "Verificando disponibilidad..."
- Si está disponible: debe mostrar "Contra entrega disponible" en verde y mostrar la opción de pago
- Si no está disponible: debe mostrar "Contra entrega no disponible en esta ciudad" en rojo y ocultar la opción de pago

---

## US-016 — Flujo KYC Frontend

### Explicación

KYC significa "Know Your Customer" (Conoce a tu Cliente). Es un proceso de verificación de identidad obligatorio para compras de alto valor (5 millones de pesos o más). Cuando un cliente intenta pagar una orden que supera este monto, el sistema le pide que suba una foto o escaneo de su documento de identidad.

El cliente debe:
1. Seleccionar el tipo de documento (Cédula de Ciudadanía, Cédula de Extranjería o NIT)
2. Escribir el número del documento
3. Subir un archivo (PDF, JPG o PNG, máximo 5 MB)

Una vez subido el documento, un administrador lo revisa y decide si aprueba o rechaza la verificación. Si es aprobada, el cliente puede completar su compra. Si es rechazada, se le notifica el motivo y puede intentar nuevamente (máximo 3 intentos).

Los documentos se guardan encriptados en el servidor y solo el administrador autenticado puede verlos.

### Cómo probar

**Prueba 1 — Compra que requiere KYC:**

1. Iniciar sesión como cliente
2. Agregar productos al carrito hasta que el total sea 5 millones o más
3. Ir al checkout
4. Debe aparecer un mensaje indicando que se requiere verificación KYC y redirigir a la página de subida de documentos

**Prueba 2 — Subir un documento:**

1. En la página "Mis Documentos" (dentro de Mi Cuenta), hacer clic en "Subir documento"
2. Seleccionar el tipo de documento (CC)
3. Ingresar el número de documento
4. Arrastrar un archivo PDF o imagen al área de carga (o hacer clic para seleccionarlo)
5. Debe mostrarse una vista previa del archivo
6. Hacer clic en "Subir"
7. Debe aparecer un mensaje de confirmación y el estado debe cambiar a "En revisión"

**Prueba 3 — El administrador revisa la solicitud:**

1. Iniciar sesión como administrador
2. Ir a "Verificaciones KYC"
3. En la lista de solicitudes, debe aparecer la del cliente que subió el documento
4. Hacer clic en "Ver documento" para abrir el archivo subido
5. Revisar que el documento sea legible
6. Hacer clic en "Aprobar" si todo está correcto, o en "Rechazar" ingresando un motivo

**Prueba 4 — El cliente completa la compra después de la aprobación:**

1. Después de que el administrador apruebe la verificación KYC
2. El cliente vuelve al checkout
3. La compra debe procesarse sin el bloqueo de KYC

**Prueba 5 — Verificar que documentos no son accesibles sin autenticación:**

1. Intentar acceder a la URL de un documento KYC directamente (sin token de autenticación)
2. Debe devolver un error de autenticación

---

## US-030 — Sistema de Notificaciones en Tiempo Real (Campanita)

### Explicación

En el panel de administración, en la esquina superior derecha del encabezado, hay un ícono de campana que muestra cuántas notificaciones no leídas tiene el administrador. Al hacer clic en la campana, se despliega una lista con las alertas, como: nuevos pagos recibidos, solicitudes KYC pendientes, productos con stock crítico, etc.

Cada alerta en la lista muestra:
- Un badge de color según su nivel de importancia
- El título del evento
- Una descripción breve (máximo 2 líneas)
- Hace cuánto tiempo ocurrió ("hace 5 min", "hace 2h", etc.)
- Un botón "OK" para marcarla como leída

La lista se actualiza automáticamente cada 30 segundos, por lo que no es necesario recargar la página para ver nuevas alertas. Si hay más de 99 alertas, el badge muestra "99+".

Al hacer clic en cualquier parte fuera de la lista de alertas, esta se cierra automáticamente.

### Cómo probar

**Prueba 1 — El badge muestra la cantidad de alertas:**

1. Iniciar sesión como administrador
2. En el encabezado, debe verse el ícono de campana
3. Si hay alertas no leídas, debe mostrar un círculo rojo con un número (la cantidad de alertas)
4. Si no hay alertas, no debe mostrarse el círculo rojo

**Prueba 2 — Abrir la lista de alertas:**

1. Hacer clic en la campana
2. Debe abrirse una lista desplegable con las alertas
3. Cada alerta debe mostrar: badge de nivel, título en negrita, descripción (si tiene), tiempo transcurrido, y botón "OK"

**Prueba 3 — Marcar una alerta como leída:**

1. Abrir la lista de alertas
2. Hacer clic en "OK" en una de las alertas
3. La alerta debe desaparecer de la lista
4. El número del badge debe reducirse en 1

**Prueba 4 — Cerrar la lista haciendo clic fuera:**

1. Abrir la lista de alertas
2. Hacer clic en cualquier parte de la página que no sea la lista ni la campana
3. La lista debe cerrarse

**Prueba 5 — Las alertas se actualizan solas:**

1. Abrir el panel de administración
2. En otra ventana o pestaña, crear una alerta manualmente (por ejemplo, haciendo una compra como cliente o insertando un registro en la base de datos)
3. Volver al panel admin: en máximo 30 segundos, el badge debe actualizarse automáticamente mostrando la nueva alerta

---

## US-031 — Botón Cerrar Sesión Visible

### Explicación

En el encabezado del panel de administración, al lado derecho, hay un botón que dice "Cerrar sesión" con un ícono de puerta y una flecha (símbolo universal de salida). Al pasar el mouse por encima, el texto y el borde cambian a color rojo para indicar que es una acción importante.

Al hacer clic, se cierra la sesión del administrador y se redirige a la página principal del sitio. Ya no se puede acceder a las páginas de administración hasta que se inicie sesión nuevamente.

### Cómo probar

**Prueba 1 — El botón es visible:**

1. Iniciar sesión como administrador
2. En el extremo derecho del encabezado, debe verse un botón con el ícono de una puerta y el texto "Cerrar sesión"

**Prueba 2 — El botón cambia a rojo al pasar el mouse:**

1. Pasar el cursor del mouse sobre el botón "Cerrar sesión"
2. El texto debe volverse rojo, el borde también debe volverse rojo, y el fondo debe tornarse rojo muy claro

**Prueba 3 — Cerrar sesión funciona:**

1. Hacer clic en "Cerrar sesión"
2. Debe redirigir a la página principal del sitio
3. En la barra de direcciones, escribir http://localhost:5173/admin
4. Debe redirigir nuevamente a la página de inicio de sesión (la sesión ya no existe)

**Prueba 4 — Verificar que los datos de sesión se eliminaron:**

1. Después de hacer clic en "Cerrar sesión", abrir las herramientas de desarrollador (F12)
2. Ir a "Application" → "Local Storage"
3. La entrada `luxor.token` ya no debe existir (o debe estar vacía)
4. La entrada `luxor.session` ya no debe existir (o debe estar vacía)

---

## US-032 — Panel Admin Productos Rediseñado

### Explicación

La página de productos del panel de administración ahora tiene un diseño profesional con:

**Indicadores (KPIs)** en la parte superior que muestran:
- Total de productos registrados
- Valor total del inventario (precio × stock de cada producto)
- Productos con stock bajo (entre 1 y 5 unidades)
- Productos sin stock (0 unidades)

**Buscador** que filtra los productos en tiempo real mientras se escribe, buscando tanto por nombre como por código SKU.

**Tabla** con diseño limpio que muestra: imagen, nombre, SKU, categoría (con badge dorado), precio, stock (con badge de color), y acciones (editar, eliminar).

**Modal de creación/edición** con formulario completo que incluye: nombre, SKU, categoría, material, precio, stock, peso, pureza, número de serie, descripción, y un área para subir imagen del producto haciendo clic.

Los colores siguen la marca Luxor: dorado (#B8893E) para títulos y acentos, fondos crema (#FAF5EF), y textos en tinta oscura (#1A1A1A).

### Cómo probar

**Prueba 1 — Los indicadores (KPIs) muestran datos reales:**

1. Ir a `/admin/productos`
2. En la parte superior se deben ver 4 tarjetas con:
   - Total Productos: un número que coincide con la cantidad de productos en la base de datos
   - Valor Inventario: la suma de precio × stock de todos los productos
   - Stock Bajo: productos con stock entre 1 y 5 (tarjeta color ámbar)
   - Sin Stock: productos con stock 0 (tarjeta color rojo)

**Prueba 2 — El buscador filtra correctamente:**

1. Escribir en el campo de búsqueda el nombre o SKU de un producto existente
2. La tabla debe mostrar solo los productos que coinciden con la búsqueda
3. Borrar el campo de búsqueda
4. La tabla debe mostrar todos los productos nuevamente

**Prueba 3 — Crear un producto nuevo:**

1. Hacer clic en el botón "Nuevo Producto"
2. Debe abrirse un modal con un formulario
3. Llenar los campos: nombre, SKU (único), categoría, material, precio, stock
4. Hacer clic en "Guardar"
5. El modal debe cerrarse y el nuevo producto debe aparecer en la tabla

**Prueba 4 — Editar un producto existente:**

1. Hacer clic en el ícono de editar (lápiz) de cualquier producto en la tabla
2. Debe abrirse el modal con los datos del producto ya cargados
3. Modificar algún campo, por ejemplo el precio
4. Hacer clic en "Guardar"
5. El cambio debe reflejarse en la tabla

**Prueba 5 — Subir imagen a un producto:**

1. En el modal de creación o edición, hacer clic en el área punteada de carga de imagen
2. Seleccionar un archivo de imagen (JPG o PNG)
3. Debe mostrarse una vista previa de la imagen
4. Guardar el producto
5. La imagen debe aparecer en la tabla

**Prueba 6 — Colores de marca:**

1. El título de la página debe ser de color dorado
2. Los badges de categoría deben tener fondo dorado claro con texto dorado
3. Los indicadores (KPIs) dorados deben usar el color #B8893E

---

## US-033 — Panel Admin Clientes Rediseñado

### Explicación

La página de clientes del panel de administración ahora tiene un diseño profesional con:

**Indicadores (KPIs)** en la parte superior que muestran:
- Total de clientes registrados
- Clientes con KYC aprobado (verificación de identidad completa)
- Clientes con KYC pendiente
- Gasto total de todos los clientes

**Buscador** que filtra por nombre o correo electrónico en tiempo real.

**Tabla** con: avatar circular que muestra la inicial del nombre del cliente, nombre completo, correo, cantidad de compras, gasto total, estado KYC (con badge de color), y acciones (editar).

**Badge de KYC** que cambia de color según el estado:
- Verde si el KYC está aprobado ("Verificado")
- Rojo si fue rechazado ("Rechazado")
- Ámbar si está pendiente o no ha solicitado ("Pendiente" o "Sin solicitud")

**Modal de detalle y edición** que al hacer clic en un cliente muestra: información de resumen (email, compras, gasto, saldo, estado KYC) y un formulario para editar sus datos (nombre, email, teléfono, departamento, ciudad, dirección).

### Cómo probar

**Prueba 1 — Los indicadores (KPIs) muestran datos reales:**

1. Ir a `/admin/clientes`
2. En la parte superior se deben ver 4 tarjetas con:
   - Total Clientes: coincide con los usuarios de tipo "cliente" en la base de datos
   - KYC Aprobado: clientes con verificación KYC aprobada (tarjeta verde)
   - KYC Pendiente: clientes sin KYC aprobado (tarjeta ámbar)
   - Gasto Total: suma de todos los gastos de los clientes

**Prueba 2 — El buscador filtra correctamente:**

1. Escribir en el buscador el nombre o correo de un cliente
2. La tabla debe mostrar solo los clientes que coinciden
3. Borrar el buscador: vuelven a aparecer todos

**Prueba 3 — Avatar con inicial:**

1. Cada fila de la tabla debe mostrar un círculo de color dorado claro con la primera letra del nombre del cliente en dorado

**Prueba 4 — Badge de KYC por estado:**

1. Clientes con KYC "aprobado": badge verde con texto "Verificado"
2. Clientes con KYC "rechazado": badge rojo con texto "Rechazado"
3. Clientes con KYC "pendiente" o "sin_solicitud": badge ámbar con texto "Pendiente" o "Sin solicitud"

**Prueba 5 — Modal de detalle del cliente:**

1. Hacer clic en cualquier cliente de la tabla
2. Debe abrirse un modal con el encabezado en color crema mostrando el nombre del cliente
3. El modal debe mostrar: email, número de compras, gasto total, saldo disponible, estado KYC
4. Debajo debe haber un formulario con los campos del cliente precargados: nombre, email, teléfono, departamento, ciudad, dirección

**Prueba 6 — Editar datos del cliente:**

1. En el modal de detalle, modificar algún campo (por ejemplo, el teléfono)
2. Hacer clic en "Guardar Cambios"
3. El modal debe cerrarse y los cambios deben guardarse (al volver a abrir el cliente, los datos deben reflejar el cambio)

---

## US-034 — Exportar CSV con Corrección de Autenticación y Encoding

### Explicación

El botón "Exportar CSV" del panel de reportes ahora descarga correctamente un archivo con los datos reales de rentabilidad. Se corrigieron dos problemas importantes que existían anteriormente:

**Problema 1 — La descarga no funcionaba:** Originalmente el botón usaba un enlace directo (`<a href="...">`) que intentaba ir a una URL como `http://localhost:8000/api/reportes/exportar.php`. El servidor PHP no reconoce esa ruta porque solo existe `api/index.php`. Además, el enlace directo no puede enviar el token de autenticación, por lo que el backend rechazaba la petición.

**Solución:** Ahora se usa una petición `fetch` que incluye el token de autenticación en los encabezados. Cuando el backend responde con el archivo, el frontend lo convierte en un objeto descargable (Blob) y dispara la descarga.

**Problema 2 — Los acentos se veían mal en Excel:** Los archivos CSV se guardan en formato UTF-8, pero Excel por defecto los abre como ANSI (Windows-1252). Esto hacía que palabras como "Canción" o "Categoría" se vieran como "CanciÃ³n" o "CategorÃ­a".

**Solución:** El backend ahora agrega una marca especial (BOM: Byte Order Mark) al inicio del archivo, que son 3 bytes específicos (`EF BB BF`). Esto le indica a Excel que el archivo está en UTF-8 y debe mostrar los acentos correctamente.

### Cómo probar

**Prueba 1 — La descarga inicia correctamente:**

1. Iniciar sesión como administrador
2. Ir a la sección "Reportes"
3. Hacer clic en el botón "Exportar CSV"
4. Un archivo llamado `rentabilidad_productos.csv` debe comenzar a descargarse inmediatamente

**Prueba 2 — El archivo contiene datos reales:**

1. Abrir el archivo descargado con el Bloc de notas o VS Code
2. Debe contener filas con nombres de categorías de productos y sus valores de ingresos, costos y ganancias
3. Los números deben ser valores reales, no todos ceros

**Prueba 3 — Los acentos se ven correctamente en Excel:**

1. Abrir el archivo CSV en Excel (Archivo → Abrir, o arrastrar el archivo a Excel)
2. Las palabras con acento deben verse correctamente: "Categoría", "Ingresos", "Ganancias", "Ó"
3. Si el BOM no funcionara, se verían caracteres extraños como "CategorÃ­a"

**Prueba 4 — Verificar que el archivo tiene el formato correcto:**

1. Abrir el archivo descargado con VS Code
2. En la esquina inferior derecha debe decir "UTF-8 with BOM"
3. Si dice solo "UTF-8", quiere decir que el BOM no se está agregando correctamente

**Prueba 5 — Sin autenticación no se puede descargar:**

1. Abrir una ventana de incógnito o un navegador diferente sin sesión iniciada
2. Ir a la URL: http://localhost:8000/api/index.php?action=reportes/exportar
3. Debe aparecer un mensaje de error indicando que se requiere un token de autenticación

**Prueba 6 — La descarga usa autenticación:**

1. Abrir las herramientas de desarrollador (F12) → pestaña "Network" (Red)
2. Hacer clic en "Exportar CSV"
3. En la lista de peticiones, debe aparecer una a `?action=reportes/exportar`
4. Al hacer clic en esa petición y ver los encabezados, debe incluir `Authorization: Bearer token_X_XXXXXXXXX` con el token de la sesión
5. La respuesta debe tener el encabezado `Content-Type: text/csv; charset=utf-8`
