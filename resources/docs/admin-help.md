# Manual Oficial del Panel de Control — Webicónica

## Reglas generales de navegación
- Todas las secciones están en el menú lateral izquierdo.
- Los cambios en cualquier formulario solo se aplican al presionar el botón **Guardar** correspondiente.
- Si el usuario tiene activado el modo "Solo CRM" (`crm_only_mode`), las secciones de diseño web (Páginas, Blog, Menú, Catálogo y Multimedia) están ocultas intencionalmente.

---

## 1. Dashboard y CRM & Chatbot (`/dashboard` y `/admin/crm`)
- **Qué hace:** Centraliza todos los prospectos (leads) que llegan desde formularios web, el Chatbot IA, WhatsApp o webhooks externos, evitando duplicados por teléfono o correo.
- **Cómo ver el detalle de un prospecto:** Entra a **CRM & Chatbot** (`/admin/crm`) y haz clic sobre el nombre o botón de ver del prospecto para abrir su historial de mensajes y notas internas.
- **Cómo cambiar la etapa de venta:** Desde el listado o dentro de la ficha del lead, selecciona la nueva etapa en el selector (por ejemplo: Nuevo, Contactado, Cotizado, Anticipo/Ganado, Perdido). Si Meta Conversions API o un Webhook saliente está conectado, el cambio de etapa puede disparar eventos de conversión automáticamente.
- **Cómo agregar notas de seguimiento:** Abre el prospecto en `/admin/crm` y escribe en la sección de **Notas** para dejar registro interno del equipo.
- **Cómo exportar contactos a Excel/CSV:** En `/admin/crm`, haz clic en el botón **Exportar CSV** para descargar tu base de prospectos.

---

## 2. Integraciones, Widget, Webhooks y Meta CAPI (`/admin/integraciones`)
- **Qué hace:** Permite incrustar el Chatbot IA en cualquier sitio externo (WordPress, Shopify, React, HTML) y conectar conversiones publicitarias.
- **Cómo instalar el Chatbot en otro sitio web:** Entra a `/admin/integraciones`, copia el fragmento `<script>` que incluye tu `API Key` y pégalo antes de la etiqueta `</body>` de tu sitio externo.
- **Dominios permitidos (CORS):** Agrega ahí los dominios donde se mostrará el widget (uno por línea o separados por coma). Si colocas `*`, permitirá cualquier dominio.
- **Regenerar API Key:** Si necesitas invalidar una llave anterior, presiona **Regenerar API Key** y actualiza el `<script>` en tu sitio externo.
- **Meta Pixel / Conversions API (CAPI) y Webhook Saliente:** Ingresa tu Meta Pixel ID, el Token de CAPI o la URL de tu Webhook saliente (por ejemplo Make, Zapier o n8n) y guarda los cambios.
- **Modo Solo CRM (`crm_only_mode`):** Interruptor para ocultar los módulos de sitio web (Páginas, Blog, Menús) cuando solo se utiliza el sistema como Chat + CRM.

---

## 3. Páginas y Constructor IA (`/admin/paginas`) — *Solo si el sitio web está activo*
- **Qué hace:** Permite crear y editar las páginas del sitio web (la portada principal usa el slug `inicio`).
- **Cómo editar la portada:** Entra a **Páginas** (`/admin/paginas`), busca la página con slug `inicio` y haz clic en **Editar**.
- **Cómo crear una página nueva:** Haz clic en **Crear Nueva Página** (`/admin/paginas/crear`), coloca el título, el slug (URL) y genera el diseño con el botón de **Asistente IA / Constructor Modular** o edita el HTML con Tailwind CSS en el editor CodeMirror.
- **Regla importante:** El encabezado (header) y el pie de página (footer) se cargan de forma automática desde el diseño global; dentro del editor de páginas solo va el contenido del cuerpo.

---

## 4. Menú Principal y Pie de Página (`/admin/menu`) — *Solo si el sitio web está activo*
- **Qué hace:** Administra los enlaces de navegación del encabezado (`header`) y del pie de página (`footer`).
- **Cómo agregar un enlace:** Selecciona ubicación (`header` o `footer`), escribe el título visible, elige o pega la URL (puedes enlazar páginas, categorías, productos o secciones como `/#contacto`) y guarda.
- **Cómo crear submenús desplegables:** Al crear o editar un elemento, selecciona un **Elemento Padre** en el menú desplegable.
- **Botón destacado (CTA):** Marca la casilla **Mostrar como botón** para que el enlace resalte visualmente en el encabezado.
- **Reordenar:** Arrastra y suelta los elementos para cambiar el orden en que aparecen en la web.

---

## 5. Blog y Borradores Automáticos con IA (`/admin/posts`) — *Solo si el sitio web está activo*
- **Qué hace:** Publica artículos optimizados para SEO que también alimentan el conocimiento del Chatbot público y el Sitemap XML (`/sitemap.xml`).
- **Crear artículo manual o con IA:** Entra a **Blog** (`/admin/posts`), crea una entrada nueva y usa el generador de IA indicando tema y palabras clave para rellenar título, extracto, contenido HTML e imagen de portada.
- **Categorías del blog:** Se administran desde el enlace de categorías del blog dentro del módulo o en Configuración Global.
- **Borradores automáticos diarios:** Se activan desde **Configuración Global → pestaña Inteligencia Artificial**, donde puedes activar el interruptor, escribir una cola de temas (uno por línea) o activar el modo autónomo si la cola está vacía.

---

## 6. Catálogo de Productos — *Solo si está activo*
- **Qué hace:** Gestiona categorías y productos que se muestran en `/catalogo` y se conectan con el carrito a WhatsApp/CRM y con las respuestas del Chatbot público.
- **Cómo subir un producto:** Entra a la sección de **Productos / Catálogo** en el menú lateral, haz clic en crear producto, asigna nombre, precio (o déjalo vacío para mostrar "A cotizar"), categoría e imágenes. Si el módulo IA de productos está disponible, puedes generar la descripción automáticamente.

---

## 7. Multimedia / Biblioteca de Medios (`/admin/media`) — *Solo si el sitio web está activo*
- **Qué hace:** Almacena logotipos, fotos y recursos gráficos (optimizados automáticamente a `.webp`).
- **Cómo usar una imagen en una página o post:** Sube la imagen en `/admin/media` (o desde el modal de medios dentro del editor), copia su URL y pégala donde la necesites.

---

## 8. Configuración Global (`/admin/settings`)
Organizada en pestañas principales:
- **General / Marca / Diseño:** Nombre del sitio, descripción, logotipo, paleta de colores, estilo de layout (General, Tienda o Blog), módulos de encabezado/pie de página, teléfonos, WhatsApp y redes sociales.
- **Scripts:** Espacios seguros para pegar códigos de seguimiento en `<head>`, inicio de `<body>` o fin de `<body>` (Google Analytics, Tag Manager, píxeles, etc.) y configuración de Cloudflare Turnstile anti-spam.
- **Inteligencia Artificial:**
  - Interruptor maestro para encender/apagar la IA (`ai_enabled`) y el Chatbot público (`chatbot_enabled`).
  - Nombre del bot, mensaje de bienvenida y **Contexto / Reglas del negocio** (aquí se escriben precios, horarios, ubicación y tono de atención que usará el Chatbot con tus clientes).
  - Selección del modelo de IA predeterminado, botón **Probar conexión** y configuración de borradores automáticos del blog.
  - Campo opcional de API Key propia (BYOK) si tu plan lo permite.

---

## 9. Saldo IA & Bolsas (`/admin/ia-saldo`)
- **Qué hace:** Muestra el saldo disponible de IA (saldo incluido en tu plan + recargas adicionales), el consumo desglosado por módulo de los últimos 30 días y el historial de movimientos.
- **Qué pasa si el saldo llega a `$0.00 MXN`:** Tu sitio web, formularios y CRM siguen operando con total normalidad; únicamente se pausan las respuestas automáticas de IA hasta recargar.
- **Cómo recargar:** Entra a **Saldo IA & Bolsas** (`/admin/ia-saldo`), elige una bolsa de tokens y completa el pago seguro con tarjeta vía Stripe; el saldo se acredita inmediatamente al regresar al panel.

---

## 10. Suscripción & Facturas (`/admin/facturacion`)
- **Qué hace:** Permite consultar el estado actual de tu plan (prueba de 30 días, mensual o anual), gestionar tu método de pago, cambiar de plan o descargar recibos/facturas desde el portal de Stripe.