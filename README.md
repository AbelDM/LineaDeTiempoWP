# LineaDeTiempoWP

Plugin profesional de líneas de tiempo interactivas para WordPress desarrollado con **PHP 8.0+ (OOP / PSR-4)**, **JavaScript ES6+ Vanilla (Zero-jQuery)** y **CSS3 moderno** (`CSS Grid`, `Flexbox`, `CSS Scroll Snap` y variables `--ldtwp-*`).

- **Autor:** Abel Daza
- **Repositorio oficial:** [github.com/AbelDM/LineaDeTiempoWP](https://github.com/AbelDM/LineaDeTiempoWP)
- **Servidor de actualizaciones automáticas:** [github.com/AbelDM/wp-plugins-updates](https://github.com/AbelDM/wp-plugins-updates/tree/main/linea-de-tiempo-wp)
- **Soporte Directo (WhatsApp):** [+51 994447715](https://wa.me/51994447715)
- **Slug / Text Domain:** `linea-de-tiempo-wp`
- **Versión actual:** `1.8.0`

---

## Características Principales

### Arquitectura, Seguridad y Rendimiento
- Autoloader PSR-4 limpio bajo el namespace `LineaDeTiempoWP\`.
- **Zero-jQuery** en frontend y carga estrictamente condicional de CSS/JS únicamente en páginas donde se renderiza una línea de tiempo.
- **Hardening OWASP:** bloqueo de acceso directo (`ABSPATH`), verificación de nonces y capabilities en cada guardado/AJAX/importación, sanitización por listas blancas, escapado estricto y consultas preparadas (`$wpdb->prepare()`).
- **Zero telemetría y zero seed automático:** al activar el plugin no se crean historias ni configuraciones invasivas; incluye botón opcional **«Cargar datos de ejemplo»** en Ajustes.
- **Accesibilidad WCAG 2.1 AA:** navegación por teclado en carruseles, pestañas y modales, roles ARIA y respeto estricto a `prefers-reduced-motion`.

### Cronología Avanzada y Multimedia
- **Fechas históricas nativas:** soporta fechas anteriores a 1970 y eras **A.C. / D.C.** sin depender de *timestamps* Unix.
- **Modo Paso / Etapa:** textos personalizados como *"Paso 1"*, *"Fase Inicial"* o *"Q1 2026"*.
- **Ordenamiento flexible:** por fecha histórica, orden manual (con **Drag & Drop** en la tabla del admin), fecha de publicación o título.
- **Multimedia ligera:** imagen destacada, galería/slideshow de múltiples imágenes y video embebido (**YouTube / Vimeo / MP4**) con **Lazy Facade**.
- **Fuente de datos universal:** usa el CPT propio `ldtwp_story` o cualquier tipo de contenido existente (`post`, `page` o CPTs personalizados).
- Respeta historias protegidas con contraseña (`post_password_required()`).

### 6 Layouts Responsivos y 6+ Skins
1. Vertical a dos lados alternado (`vertical-both`)
2. Vertical a un solo lado izquierda/derecha (`vertical-left` / `vertical-right`)
3. Vertical compacto estilo masonry (`vertical-compact`)
4. Horizontal táctil con Scroll Snap y teclado (`horizontal`)
5. Paso a paso / Roadmap (`roadmap`)
6. Tarjetas cronológicas con pestañas por año/etapa (`tabs`)

**Skins:** `modern`, `minimal`, `classic`, `flat`, `elegant`, `glass` + **Modo Oscuro automático** (`prefers-color-scheme`) e interruptor manual para el visitante.

### Funciones Superiores
- **Scroll Progress Line:** barra central animada que se rellena dinámicamente al hacer scroll.
- **Year Navigator:** navegador pegajoso para saltar instantáneamente a cualquier año o etapa.
- **Live Search + Filtros combinados:** búsqueda instantánea por texto, categoría y rango de años sin recargar.
- **Paginación clásica o AJAX «Cargar más»** con Skeleton Loader animado.
- **Modal accesible** para leer historias completas, galerías y videos sin abandonar la página.
- **SEO JSON-LD automático:** Schema.org `ItemList` o `Event`.

---

## Instalación

1. Descarga el archivo `linea-de-tiempo-wp.zip` desde la sección de [Releases en GitHub](https://github.com/AbelDM/LineaDeTiempoWP/releases/latest).
2. Sube el `.zip` desde **WordPress → Plugins → Añadir nuevo → Subir plugin**.
3. Activa **LineaDeTiempoWP**.
4. Crea historias en **LineaDeTiempoWP → Añadir nueva** (o pulsa **Cargar datos de ejemplo** en *Ajustes*).
5. Inserta tu línea de tiempo usando:
   - El **bloque nativo de Gutenberg** (`LineaDeTiempoWP`)
   - El **widget de Elementor** o el **elemento de WPBakery**
   - El **Generador Visual de Shortcodes** (`LineaDeTiempoWP → Generador Visual`)

---

## Uso del Shortcode `[linea_tiempo]`

Ejemplo básico:
```text
[linea_tiempo]
```

Ejemplo avanzado con parámetros:
```text
[linea_tiempo timeline="historia-demo" layout="vertical-both" skin="modern" orderby="date_meta" order="ASC" per_page="10" dark_mode="auto" scroll_progress="1" year_navigator="1" live_search="1" category_filters="1" modal="1"]
```

### Parámetros disponibles
| Parámetro | Valores aceptados | Descripción |
| :--- | :--- | :--- |
| `source` | `ldtwp_story`, `post`, cualquier CPT público | Fuente de datos |
| `timeline` | Slugs separados por coma | Filtra por taxonomía `ldtwp_timeline` |
| `taxonomy` / `terms` | Nombre de taxonomía y slugs | Filtro de taxonomía para otros CPTs |
| `layout` | `vertical-both`, `vertical-left`, `vertical-right`, `vertical-compact`, `horizontal`, `roadmap`, `tabs` | Diseño de la línea de tiempo |
| `skin` | `modern`, `minimal`, `classic`, `flat`, `elegant`, `glass` | Estilo visual |
| `orderby` | `date_meta`, `manual`, `post_date`, `title` | Criterio de ordenación |
| `order` | `DESC`, `ASC` | Dirección del orden |
| `per_page` | `1` – `200` | Historias por página |
| `horizontal_visible` | `1` – `6` | Tarjetas visibles simultáneamente en el layout Horizontal |
| `pagination` | `load_more`, `classic`, `none` | Tipo de paginación |
| `dark_mode` | `auto`, `light`, `dark` | Esquema de color |
| `animation` | `fade-up`, `fade`, `slide`, `zoom`, `none` | Animación `IntersectionObserver` |
| `scroll_progress` | `1` / `0` | Barra de progreso en scroll |
| `year_navigator` | `1` / `0` | Navegador rápido por años |
| `live_search` | `1` / `0` | Buscador instantáneo |
| `category_filters` | `1` / `0` | Pastillas de categorías |
| `modal` | `1` / `0` | Abrir historias en modal accesible |
| `schema` | `1` / `0` | Inyectar Schema.org JSON-LD |

---

## Actualizaciones Automáticas (wp-plugins-updates y GitHub Releases)

El plugin integra un sistema nativo conectado al repositorio central de actualizaciones **AbelDM/wp-plugins-updates** (`https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/linea-de-tiempo-wp/info.json`) y, como respaldo, a **GitHub Releases** de `AbelDM/LineaDeTiempoWP`, con caché de 12 horas mediante `transients`.

1. Las actualizaciones aparecen automáticamente en el panel nativo de **WordPress → Plugins** cuando se publica una nueva versión en `wp-plugins-updates` o en Releases.
2. Si deseas apuntar a otro repositorio personalizado, puedes sobrescribirlo en `wp-config.php`:
   ```php
   define( 'LDTWP_GITHUB_REPO', 'AbelDM/LineaDeTiempoWP' );
   define( 'LDTWP_UPDATE_JSON_URL', 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/linea-de-tiempo-wp/info.json' );
   ```
   O editar el repositorio desde **LineaDeTiempoWP → Ajustes → Actualizaciones y Soporte**.
3. Usa el botón **«Buscar actualizaciones ahora»** en Ajustes o en la tabla de Plugins (`plugins.php`) para forzar la comprobación inmediata.

---

## Historial de Cambios (Changelog)

### 1.8.0 — Contador Visible en Años, Flechas Sincronizadas, Ancho Adaptado y Popup de Badges
- **Contador de alto contraste en etiquetas de años:** cuando un año tiene 2 o más hitos, el contador numérico se muestra claramente en la etiqueta del año (`.ldtwp-h-dot-count`).
- **Sincronización exacta entre flechas Previo/Siguiente y etiquetas de año:** pulsar anterior/siguiente, usar teclas de dirección o deslizar el carrusel selecciona y centra automáticamente la etiqueta del año correspondiente.
- **Tamaño adaptado a la cantidad de años:** la barra de controles y el carrusel horizontal se ajustan limpiamente a la cantidad de etiquetas de años presentes.
- **Popup explicativo configurable en Badges (excepto TODOS):** cada Badge tiene un campo editable de descripción en *Ajustes → Diseño, Skins y Dark Mode* que se muestra en un popup limpio al hacer clic en esa etiqueta.

### 1.7.0 — Íconos Visibles en Marcadores y Contenedor Amplio Equilibrado
- **Íconos visibles en el marcador de la línea:** cada marcador muestra el ícono SVG elegido (o imagen personalizada) junto al año del hito, tanto en hitos individuales como en años agrupados.
- **Reversión de ancho completo `100vw`:** la línea de tiempo vuelve a respetar el contenedor del sitio sin desbordarse a pantalla completa.
- **Línea de tiempo ligeramente más ancha:** contenedor por defecto ajustado a `1440px` y grosor del eje central/horizontal reforzado a `8px`.

### 1.6.0 — Ancho Completo, Agrupación Creativa por Año, Línea Horizontal Continua y Flechas Configurables
- **Ancho completo del sitio / pantalla (Full Width):** la línea de tiempo se expande al 100% del ancho de pantalla (opción activable/desactivable en *Ajustes → Tipografía y Espaciado*).
- **Agrupación creativa por año en Horizontal:** cuando un año tiene 2 o más hitos, no repite el año; muestra un único marcador con contador (`2024 • 3`) y un selector interactivo de sub-hitos dentro del mismo bloque de año.
- **Línea horizontal continua en todos los hitos:** corregido el eje horizontal para que recorra de principio a fin todos los hitos del carrusel al desplazarse.
- **Colores de flechas configurables:** color de fondo, color de ícono y sus estados hover para las flechas Previo/Siguiente en *Ajustes → Diseño, Skins y Dark Mode*.

### 1.5.0 — Flechas Más Grandes, Fila de Solo Años y Popup Individual de Video
- **Flechas de navegación más grandes y visibles:** botones anterior/siguiente ampliados a `54px` en escritorio (`46px` en móvil) con alto contraste y flechas SVG nítidas.
- **Etiquetas de años limpias:** la barra de navegación del carrusel horizontal muestra únicamente los **años**, mientras cada tarjeta conserva la fecha completa (**día, mes y año**) según los campos llenados.
- **Popup individual para videos:** al hacer clic en el video de un hito, el reproductor se abre directamente en un modal cinematográfico individual (16:9) sin mezclar con el resto de la tarjeta.

### 1.4.0 — Badges Más Grandes, Sin Scrollbar, Tarjeta Dividida y Botón Configurable
- **Badges más grandes y visibles:** píldoras destacadas ampliadas después del buscador en escritorio y móvil.
- **Sin barra de scroll visible:** ocultamiento limpio de scrollbars en carrusel horizontal, navegación de hitos y navegador de años manteniendo el desplazamiento táctil y por flechas.
- **Modo 1 tarjeta en Horizontal (split layout):** cuando `horizontal_visible="1"`, la información se muestra a la izquierda y la imagen/multimedia a la derecha en pantallas medianas y grandes.
- **Personalización completa del botón «Leer Hito»:** color de fondo, color de texto, color de fondo hover, color de texto hover, tamaño de fuente y grosor tipográfico configurables en *Ajustes → Diseño, Skins y Dark Mode*.

### 1.3.0 — Tarjetas Uniformes Blancas, Línea Más Ancha y Columnas en Horizontal
- **Tarjetas del mismo tamaño:** altura uniforme (`min-height: 230px`, `height: 100%` en grid/carrusel), recorte limpio de título/extracto y pie alineado al fondo.
- **Línea de tiempo más ancha:** contenedor ampliado por defecto a `1360px` (configurable hasta `2400px`) y eje más visible (`6px`).
- **Tarjetas blancas + color del Badge en marcador y etiqueta:** las tarjetas mantienen fondo blanco limpio (o modo oscuro si el visitante lo activa), mientras el marcador del eje y la etiqueta Badge dentro de la tarjeta muestran el color del Badge elegido con contraste automático.
- **Tarjetas visibles en Horizontal configurables (1–6):** disponible en Ajustes, Generador Visual, shortcode (`horizontal_visible="3"`), Gutenberg, Elementor y WPBakery.

### 1.2.0 — Año en Marcador Centrado, Tarjetas con Color de Badge y Popup Directo
- **Año prominente en el marcador de la línea:** el año o etapa del hito se muestra grande y en negrita dentro del marcador sobre el eje central.
- **Marcador centrado verticalmente:** el marcador se alinea al centro vertical exacto de cada tarjeta en escritorio y móvil.
- **Tarjetas con color del Badge y contraste adaptativo WCAG:** el fondo de cada tarjeta adopta el color del Badge seleccionado y ajusta automáticamente sus textos, fechas y botones para garantizar legibilidad.
- **Color de acento enlazado al Badge:** seleccionar un Badge en el editor sincroniza automáticamente el color de acento individual de la historia.
- **Clic directo a Popup informativo:** hacer clic en cualquier hito abre únicamente el popup con su información completa (sin enlace externo).

### 1.1.0 — Mejora Estética, Badges Configurables y Buscador Compacto
- **Aplicación garantizada de colores, fuentes y botones:** inyección de variables CSS `--ldtwp-*` vía `wp_add_inline_style`, carga condicional de Google Fonts (`Inter`, `Poppins`, `Plus Jakarta Sans`) y resets aislados contra estilos de temas WordPress.
- **4 Badges destacados configurables antes de la línea de tiempo:** `INTERNO` (oro `#D4AF37`), `EXTERNO` (celeste `#38BDF8`), `CONTEXTO` (rosa `#F472B6`) y `ACCIONES` (verde manzana `#84CC16`), con textos/colores editables y posibilidad de añadir más badges desde Ajustes y seleccionarlos en cada historia.
- **Buscador compacto:** barra minimalista de una sola fila con únicamente el campo de búsqueda y el botón Dark/Light.
- **Tarjetas limpias:** eliminadas las categorías visibles en tarjetas y en la línea de tiempo.
- **Responsive reforzado:** optimizado para móviles, tablets y escritorio sin desbordamiento horizontal.

### 1.0.0 — Lanzamiento Inicial
- Arquitectura OOP PSR-4 (`LineaDeTiempoWP\`) con hardening OWASP y 100% Zero-jQuery en frontend.
- CPT `ldtwp_story`, taxonomía `ldtwp_timeline`, ordenación Drag & Drop y soporte para fechas históricas anteriores a 1970 y eras A.C./D.C.
- 6 layouts responsivos, 6+ skins, Modo Oscuro automático/manual, Scroll Progress Line, Year Navigator, Live Search + filtros combinados, AJAX Load More con Skeleton Loader, modal accesible y Schema.org JSON-LD.
- Bloque nativo de Gutenberg, Elementor Widget, WPBakery Element, Generador Visual de Shortcodes e Importar/Exportar CSV/JSON.
- Actualizaciones automáticas configuradas con `AbelDM/wp-plugins-updates` y GitHub Releases.

---

## Importación Masiva por CSV

Desde **Ajustes → Importar / Exportar** puedes descargar una plantilla real exportando tus historias o subir un archivo `.csv` (máx. 5 MB) con las columnas:

`title,content,excerpt,status,timelines,date_mode,era,year,month,day,custom_date_text,step_label,step_sublabel,manual_order,accent_color,badge_text,icon,custom_link,video_url`

---

## Soporte

Para soporte técnico, mejoras o desarrollo a medida:
- **WhatsApp:** [+51 994447715](https://wa.me/51994447715)
