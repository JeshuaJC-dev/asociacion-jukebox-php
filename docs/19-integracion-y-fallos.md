# Bloque 19 · Integración global y matriz de pruebas de fallos

## 1. Convivencia entre interfaces y endpoints
La plataforma unifica tres vistas cliente sobre un único almacén de datos persistente (`/var/www/data/canciones.json`):
1. **Home / Jukebox (`home.php`)**: Consume `api/canciones.php` (lista JSON plana) y reproduce música con Howler.js.
2. **CRUD Clásico (`canciones.php`)**: Envío tradicional con formularios HTML y recarga de página (POST-Redirect-GET).
3. **Gestión Dinámica AJAX (`canciones-ajax.php`)**: Consume `api/catalogo.php` (JSON estructurado `ok`/`data`) y actualiza el DOM sin recargas.

Cualquier cambio realizado desde cualquiera de las interfaces es inmediatamente visible por las demás, compartiendo los mismos identificadores y reglas de negocio.

---

## 2. Matriz exhaustiva de pruebas de aceptación y tratamiento de fallos

| Categoría | Caso de Prueba | Acción / Petición Ejecutada | Resultado Esperado | Resultado Obtenido | Estado |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **Acceso** | Consulta sin sesión | `GET /api/catalogo.php?action=list` sin cookie | `HTTP 401 Unauthorized`<br>`{"ok":false,"error":"Debes iniciar sesión..."}` | `HTTP 401` con mensaje JSON de error controlado | ✅ SUPERADA |
| **Acceso** | POST sin token CSRF | `POST /api/catalogo.php?action=create` sin cabecera `X-CSRF-Token` | `HTTP 403 Forbidden`<br>`{"ok":false,"error":"Token... ausente o no válido."}` | `HTTP 403` con mensaje JSON de error controlado | ✅ SUPERADA |
| **Acceso** | Sesión cerrada | `POST /logout.php` y posterior llamada a la API | `HTTP 401 Unauthorized` | Las cookies quedan invalidadas y la API rechaza la petición | ✅ SUPERADA |
| **Contrato** | Método no permitido | `GET /api/catalogo.php?action=create` | `HTTP 405 Method Not Allowed`<br>Cabecera `Allow: POST` | `HTTP 405` con cabecera `Allow: POST` | ✅ SUPERADA |
| **Contrato** | Tipo de medio incorrecto | `POST` con `Content-Type: text/plain` | `HTTP 415 Unsupported Media Type` | `HTTP 415` informando que el cuerpo debe ser `application/json` | ✅ SUPERADA |
| **Contrato** | JSON mal formado | `POST` con cuerpo con sintaxis rota `{'bad json'` | `HTTP 400 Bad Request`<br>`JsonException` capturada | `HTTP 400` con mensaje de JSON mal formado | ✅ SUPERADA |
| **Contrato** | Parámetro `action` desconocido | `GET /api/catalogo.php?action=invalida` | `HTTP 400 Bad Request` | `HTTP 400` rechazando acciones no registradas | ✅ SUPERADA |
| **Validación** | Duración fuera de rango | `POST` con `duration: -50` o `duration: 3000` | `HTTP 422 Unprocessable Entity` | `HTTP 422` («La duración debe ser un entero entre 1 y 1800 segundos») | ✅ SUPERADA |
| **Validación** | Campos de texto vacíos | `POST` con `title: ""` o `artist: ""` | `HTTP 422 Unprocessable Entity` | `HTTP 422` («El título es obligatorio...») | ✅ SUPERADA |
| **Validación** | Categoría no autorizada | `POST` con `category: "reggaeton"` | `HTTP 422 Unprocessable Entity` | `HTTP 422` indicando que no pertenece a la lista blanca | ✅ SUPERADA |
| **Identidad** | Edición de ID inexistente | `POST action=update` con `id: 99999` | `HTTP 404 Not Found` | `HTTP 404` («La canción solicitada no existe...») | ✅ SUPERADA |
| **Identidad** | Borrado de ID inexistente | `POST action=delete` con `id: 99999` | `HTTP 404 Not Found` | `HTTP 404` sin alterar ningún registro | ✅ SUPERADA |
| **Interfaz** | Doble clic concurrente | Clic rápido repetido en «Añadir canción» | Una sola petición de alta emitida | La bandera `operacionEnCurso` bloquea los controles hasta `finally` | ✅ SUPERADA |
| **Interfaz** | Conservación tras error | Enviar formulario con datos inválidos | Datos conservados en los inputs | El formulario no se limpia si hay error, facilitando corregir campos | ✅ SUPERADA |
| **Interfaz** | Catálogo vacío | Eliminar todas las canciones en prueba | Fila «Todavía no hay canciones...» | Fila vacía con `colspan="7"` sin romper la tabla | ✅ SUPERADA |
| **Red** | Simulación Offline | Modo Offline en DevTools | Mensaje de fallo de red en pantalla | Notificación accesible de error sin colgar la interfaz | ✅ SUPERADA |

---

## 3. Resumen de incidencia encontrada y solución aplicada
- **Incidencia**: Al realizar peticiones AJAX enviando `Content-Type: application/json; charset=utf-8`, las comprobaciones estrictas con igualdad (`=== 'application/json'`) provocaban un falso rechazo con error 415.
- **Localización**: Inspección en el panel Network de las cabeceras recibidas en `$_SERVER['CONTENT_TYPE']`.
- **Solución**: Se utilizó `stripos($contentType, 'application/json') !== false`, permitiendo variantes válidas que incluyan el parámetro opcional de codificación de caracteres.
