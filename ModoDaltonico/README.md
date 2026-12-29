# Modo Daltónico — plugin para MantisBT

## Español

### Archivos

| Ruta | Contenido |
|---|---|
| `ModoDaltonico.php` | Clase `ModoDaltonicoPlugin`: `register()`, `config()`, `events()`, `hooks()`, `install()`, `uninstall()`, enlace en `EVENT_MENU_MAIN` y recursos en `EVENT_LAYOUT_RESOURCES`. |
| `pages/config.php` | Configuración global (formulario con CSRF): estado del plugin, modo activo por defecto, tipo de contraste por defecto. |
| `pages/toggle.php` | Handler CSRF del botón flotante. Recibe `activo` (`on`/`off`) y `modo`; responde JSON `{ok, token}`. No guarda nada en el servidor. |
| `files/modoDaltonico.css` | Variables CSS, filtros por modo y estilos del widget flotante. |
| `files/modoDaltonico.js` | Lee la configuración, inyecta los filtros SVG, crea el botón/selector/indicador y persiste en `localStorage`. |
| `lang/strings_spanish.txt`, `lang/strings_english.txt` | Textos con prefijo `s_plugin_ModoDaltonico_`. |

### Configuración (`plugin_config`)

| Clave | Valores | Por defecto |
|---|---|---|
| `plugin_enabled` | `ON` (Activar) / `OFF` (Desactivar) | `ON` |
| `default_active` | `ON` / `OFF` | `OFF` |
| `default_contrast` | `protanopia`, `deuteranopia`, `tritanopia` | `protanopia` |

Navegador (`localStorage`): `md_active` (`'1'`/`'0'`) y `md_mode` (tipo de contraste).

### Instalación

1. Copie la carpeta `ModoDaltonico` a `mantis/plugins/ModoDaltonico`.
2. Entre como administrador a **Administración → Complementos** (Manage → Manage Plugins).
3. En *Complementos disponibles*, pulse **Instalar** junto a *Modo Daltónico*.

### Configuración

- En *Complementos instalados*, haga clic en el nombre **Modo Daltónico**, o use la entrada **Modo Daltónico** del menú lateral (visible para administradores de plugins).
- Elija *Activar/Desactivar* el plugin, si el modo arranca activo y el tipo de contraste por defecto. Pulse **Guardar**.

### Uso

- Abajo a la derecha aparece un botón flotante **Activar/Desactivar** con un selector de tipo: Protanopia, Deuteranopia o Tritanopia.
- Al elegir un tipo, el filtro se aplica al momento. Cuando el modo está activo, un indicador amarillo lo muestra.
- La preferencia se guarda en el navegador y se mantiene entre pestañas y sesiones.

### Cómo funciona

Se aplica a toda la página un filtro de corrección de color (matriz `feColorMatrix`). Los colores del tema y de otros plugins no se tocan. Las matrices conservan el blanco y el negro, así que los textos siguen legibles y la jerarquía visual no cambia. Si el script o el filtro no cargan, la página se ve normal (fallback seguro). Para que el widget no tape contenido, se añade un margen inferior a la página.

### Compatibilidad

MantisBT 2.0 o superior. Últimas versiones de Google Chrome, Microsoft Edge y Safari. Cumple CSP: no hay JavaScript en línea y la configuración llega al JS por un atributo `<meta>` de datos.

---

## English

### Installation

1. Copy the `ModoDaltonico` folder to `mantis/plugins/ModoDaltonico`.
2. Log in as administrator and open **Manage → Manage Plugins**.
3. Under *Available Plugins*, click **Install** next to *Color Blind Mode*.

### Configuration

- Under *Installed Plugins*, click the **Color Blind Mode** name, or use the **Color Blind Mode** entry in the sidebar (shown to plugin managers).
- Choose whether the plugin is enabled, whether the mode starts on, and the default contrast type. Click **Save**.

### Usage

- A floating **Enable/Disable** button with a type selector (Protanopia, Deuteranopia, Tritanopia) appears at the bottom right.
- Choosing a type applies the filter at once. A yellow indicator shows while the mode is on.
- The preference is stored in the browser and kept across tabs and sessions.

### Compatibility

MantisBT 2.0 or later. Latest Google Chrome, Microsoft Edge and Safari. CSP compliant: no inline JavaScript.
