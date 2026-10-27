# Bloque 2: Describir la primera canción

## 1. Encargo del cliente
La asociación quiere presentar su jukebox con una portada informativa y destacar una primera canción de prueba en una ficha generada dinámicamente con PHP, demostrando el uso de tipos de datos, constantes y prevención de vulnerabilidades XSS.

## 2. Archivos creados / modificados
- `src/02-portada.php`: Estructura HTML5 completa con integración de PHP en servidor (`echo`), enlace al saludo inicial y aviso de catálogo en preparación (sin botones de login falsos).
- `src/03-cancion.php`: Ficha de canción con variables tipadas, constante de aplicación (`APP_NAME`) y función de escape `htmlspecialchars()`.
- `docs/02-portada.md`: Documentación del bloque y análisis de tipos y seguridad.

## 3. Tabla de tipos de datos de la canción

| Variable / Constante | Valor asignado | Tipo de dato en PHP | Justificación y uso en la aplicación |
| :--- | :--- | :--- | :--- |
| `APP_NAME` | `'Jukebox de la asociación'` | `string` (constante) | Identificador global inmutable de la plataforma. Se define con `const` y no puede reasignarse en ejecución. |
| `$title` | `'<b>Demo</b>'` | `string` | Título de la pista. Contiene etiquetas deliberadas para verificar el escape en HTML. |
| `$artist` | `'Grupo del aula'` | `string` | Nombre del intérprete o autor de la pista musical. |
| `$duration` | `185` | `int` (entero) | Tiempo total de reproducción expresado en segundos enteros (permite operaciones con `intdiv` y `%`). |
| `$volume` | `0.5` | `float` (decimal) | Nivel de ganancia o volumen predeterminado para el reproductor de audio. |
| `$available` | `true` | `bool` (booleano) | Estado de disponibilidad o habilitación de la pista para el catálogo. |
| `$src` | `'audio/demo-01.mp3'` | `string` | Ruta web relativa para la petición HTTP del navegador (nunca ruta absoluta de disco local como `C:\...`). |

## 4. Pruebas y análisis de seguridad (XSS)

| Prueba | Entrada | Salida en el HTML generado | Interpretación y justificación técnica |
| :--- | :--- | :--- | :--- |
| **Escape HTML** | `$title = '<b>Demo</b>'` | `&lt;b&gt;Demo&lt;/b&gt;` | Al procesarse con `htmlspecialchars($title, ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`, los caracteres `<` y `>` se transforman en entidades HTML seguras. El navegador muestra el texto `<b>Demo</b>` literal sin convertirlo a negrita ni permitir inyección de scripts (Cross-Site Scripting). |
| **Doble inclusión de variable** | Modificar `$title` | Actualizado en `h1` y en `<p>` | Al modificar el valor de `$title` una sola vez en la cabecera PHP, se actualiza automáticamente en todos los lugares de la plantilla HTML, evitando textos duplicados o incoherencias. |
| **Inspección de código fuente** | `Ctrl + U` en navegador | Se observa sólo el HTML y las entidades resultantes | El cliente (navegador) nunca recibe el código PHP ni sabe cómo fue procesado; únicamente recibe el documento HTML resultante generado por el servidor. |
