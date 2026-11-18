# Bloque 14 · Entender la nueva petición y acordar operaciones

## 1. Qué cambia y por qué
Se introduce la técnica AJAX mediante la API `fetch` de JavaScript para comunicar el navegador con el servidor PHP de forma asíncrona intercambiando datos en formato JSON.

### Recorrido de la petición:
```
[ Navegador ]                                              [ Servidor Docker (PHP 8.5) ]
     │                                                                   │
     │  1. Evento de usuario (click/submit)                              │
     │  2. JavaScript prepara JSON y ejecuta fetch(...)                 │
     ├────────────────── HTTP Request (GET / POST) ─────────────────────►│
     │                                                                   │ 3. api/catalogo.php comprueba sesión y CSRF
     │                                                                   │ 4. Lee/escribe en /var/www/data/canciones.json
     │                                                                   │    utilizando flock() para evitar concurrencia
     │                                                                   │ 5. Genera respuesta JSON con cabecera Content-Type
     │◄───────────────── HTTP Response (Status + JSON) ──────────────────┤
     │                                                                   │
     │  6. JavaScript evalúa response.ok y response.json()               │
     │  7. Actualiza la tabla del DOM sin recargar la página             │
     ▼                                                                   ▼
```

## 2. Separación de responsabilidades: dos endpoints, dos contratos

- `api/canciones.php` (para el Jukebox):
  - Retorna directamente una lista plana de canciones `[{id:1,...}, {id:2,...}]`.
  - Diseñado para que Howler.js acceda a `songs[i].src`.
- `api/catalogo.php` (para la gestión CRUD con AJAX):
  - Retorna un objeto con indicador de estado `ok` y datos o mensaje de error:
    - Éxito: `{"ok": true, "data": [...]}`
    - Error: `{"ok": false, "error": "Descripción detallada del motivo"}`

## 3. Contrato de la API de gestión

| Acción (`action`) | Método | Cabeceras requeridas | Cuerpo enviado | Código éxito | Respuesta devuelta |
| :--- | :---: | :--- | :--- | :---: | :--- |
| `list` | GET | `Accept: application/json` | *(Vacío)* | 200 OK | `{"ok": true, "data": [...]}` |
| `create` | POST | `Content-Type: application/json`<br>`X-CSRF-Token: <token>` | `{"title":"...","artist":"...","category":"...","duration":180,"src":"..."}` | 201 Created | `{"ok": true, "data": [...]}` |
| `update` | POST | `Content-Type: application/json`<br>`X-CSRF-Token: <token>` | `{"id":1,"title":"...","artist":"...","category":"...","duration":180,"src":"..."}` | 200 OK | `{"ok": true, "data": [...]}` |
| `delete` | POST | `Content-Type: application/json`<br>`X-CSRF-Token: <token>` | `{"id":1}` | 200 OK | `{"ok": true, "data": [...]}` |

## 4. Respuestas de error estandarizadas

| Código HTTP | Causa técnica | Mensaje de error esperado (`error`) |
| :---: | :--- | :--- |
| **400 Bad Request** | JSON con sintaxis rota o parámetro `action` no reconocido | `"Cuerpo JSON mal formado o acción no reconocida."` |
| **401 Unauthorized** | Petición efectuada sin cookie de sesión activa | `"Debes iniciar sesión para realizar esta operación."` |
| **403 Forbidden** | Token anti-CSRF ausente o no coincidente | `"Token de seguridad CSRF ausente o no válido."` |
| **404 Not Found** | El `id` especificado en `update` o `delete` no existe | `"La canción solicitada no existe en el catálogo."` |
| **405 Method Not Allowed** | Método HTTP erróneo (ej. `GET` para `create`, envía `Allow: POST`) | `"Método HTTP no permitido para esta acción."` |
| **415 Unsupported Media Type** | `Content-Type` de la petición no es `application/json` | `"El cuerpo de la petición debe ser application/json."` |
| **422 Unprocessable Entity** | Errores de validación semántica (duración negativa, campos vacíos) | `"La duración debe ser un entero entre 1 y 1800 segundos."` |
| **500 Internal Server Error** | Error en lectura o guardado en el sistema de archivos | `"Error interno del servidor al procesar el catálogo."` |

## 5. Diferencia entre controles de acceso en páginas HTML vs APIs JSON
- **Página HTML (`canciones-ajax.php`)**: Si el usuario no tiene sesión iniciada, debe responder con `HTTP 303 See Other` y cabecera `Location: login.php` para que el navegador presente la pantalla de formulario de acceso.
- **API JSON (`api/catalogo.php`)**: Nunca debe redirigir con HTML. Si redirigiera a `login.php`, la función JavaScript `fetch()` recibiría el documento HTML y fallaría al ejecutar `response.json()` (`SyntaxError`). Por ello, la API responde con `401 Unauthorized` y un objeto JSON de error que el frontend puede interpretar limpiamente.
