# Bloque 16 · Preparar un alta segura, recibir y validar JSON

## 1. Qué cambia y por qué
Se implementa la operación Create (`POST api/catalogo.php?action=create`) enviando un cuerpo con formato `application/json` y procesándolo en PHP mediante `php://input`.

## 2. Recepción de JSON frente a formularios clásicos
- En formularios tradicionales, PHP procesa automáticamente pares clave-valor codificados en `x-www-form-urlencoded` o `multipart/form-data` y los rellena en `$_POST`.
- Al enviar `application/json` vía AJAX, `$_POST` permanece vacío. PHP debe acceder al flujo de entrada crudo mediante `file_get_contents('php://input')` y deserializarlo con `json_decode($cuerpo, false, 512, JSON_THROW_ON_ERROR)`.

## 3. Seguridad y doble validación
- **Token CSRF**: Se publica en `<meta name="csrf-token" content="...">` en la vista privada y JavaScript lo incluye en la cabecera `X-CSRF-Token`. El servidor compara con `hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'])`. Si falta o no coincide, responde `403 Forbidden`.
- **Validación en Servidor (Defensa en Profundidad)**: Aunque HTML5 valide en cliente con `required` y `maxlength`, PHP valida exhaustivamente:
  - Longitudes máximas (80 caracteres).
  - Pertenencia de categoría a lista blanca (`electronica`, `rock`, `bandas-sonoras`).
  - Duración entera en rango 1–1800 s (rechaza valores negativos con `422 Unprocessable Entity`).
  - Audio perteneciente a lista cerrada local (`demo-01.mp3`, `demo-02.mp3`).
- **Asignación de ID**: El servidor calcula de forma autónoma el nuevo identificador (`max(id) + 1`) bajo el bloqueo exclusivo de archivo `flock(LOCK_EX)`. Nunca se acepta un ID propuesto por el cliente.

## 4. Gestión de interfaz y estados
- **Prevención de doble clic**: Al iniciar la petición `fetch`, se activa la bandera `operacionEnCurso = true` y se deshabilitan el botón de envío y los botones de la tabla. En el bloque `finally`, se vuelven a reactivar.
- **Vaciado condicional del formulario**: El formulario sólo se reinicia (`formulario.reset()`) cuando el servidor confirma la creación exitosa con código `201 Created` y `contenido.ok === true`. Ante cualquier error (400, 422, fallo de red), los campos conservan los datos introducidos por el usuario para permitir su corrección inmediata.
