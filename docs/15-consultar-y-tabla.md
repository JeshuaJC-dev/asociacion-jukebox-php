# Bloque 15 · Consultar desde PHP y mostrar tabla fiable

## 1. Qué cambia y por qué
Se implementa la lectura del catálogo en segundo plano mediante `fetch('api/catalogo.php?action=list')` y el pintado reactivo de los datos en la tabla HTML de `canciones-ajax.php` sin recargar la página.

## 2. Diferencia entre esperar la respuesta HTTP e interpretar el cuerpo JSON
- **`const respuesta = await fetch(...)`**: Espera a que el servidor reciba la petición y devuelva las cabeceras HTTP iniciales (código de estado, cabeceras). `respuesta.ok` verifica si el código se encuentra en el rango 200–299.
- **`const contenido = await respuesta.json()`**: Lee y parsea de forma asíncrona el flujo del cuerpo de la respuesta como JSON. Este cuerpo se consume una única vez; invocarlo de nuevo provocaría un error.
- **Diferencia entre `respuesta.ok` y `contenido.ok`**:
  - `respuesta.ok` es una propiedad nativa de la API Fetch que indica si el transporte HTTP fue exitoso (códigos 2xx).
  - `contenido.ok` es el campo semántico de nuestro contrato de API (`{"ok": true, "data": [...]}`) que indica si la lógica de negocio en PHP se ejecutó satisfactoriamente.

## 3. Renderizado seguro del DOM (XSS y persistencia de ID)
- **Uso estricto de `textContent`**: Al crear celdas para título y artista, se asigna mediante `celda.textContent = cancion.title` en lugar de `innerHTML`. Si una canción contiene `<b>` o `<script>`, el navegador lo trata como texto literal y no como código ejecutable.
- **Identificador en `dataset.id`**: Cada botón Editar y Eliminar almacena el identificador único persistente (`cancion.id`) en `boton.dataset.id`. Nunca se utiliza el índice de fila de la tabla, ya que si se elimina o filtra una fila, las posiciones numéricas cambian pero el ID real debe mantenerse inmutable.
- **Estado vacío**: Cuando el array recibido tiene longitud cero, se genera dinámicamente una fila con `colspan="7"` mostrando «*Todavía no hay canciones registradas en el catálogo.*».

## 4. Evidencias de prueba
- Petición con sesión: `GET /api/catalogo.php?action=list` devuelve `HTTP 200 OK` con JSON `{"ok": true, "data": [...]}`.
- Petición en ventana privada sin sesión: Devuelve `HTTP 401 Unauthorized` con `{"ok": false, "error": "Debes iniciar sesión para realizar esta operación."}`.
