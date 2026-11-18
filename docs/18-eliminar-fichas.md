# Bloque 18 · Eliminar sin confundir fichas

## 1. Qué cambia y por qué
Se implementa la operación Delete (`POST api/catalogo.php?action=delete`) con diálogo de confirmación previa y borrado seguro en el servidor.

## 2. Flujo de eliminación
1. El usuario pulsa el botón «Eliminar» de una canción.
2. JavaScript solicita confirmación mediante `window.confirm('¿Estás seguro/a de eliminar "[Título]"?')`.
   - Si el usuario cancela, no se emite ninguna petición de red y los datos permanecen inalterados.
3. Si el usuario confirma:
   - Se deshabilitan los controles de la interfaz para evitar peticiones duplicadas.
   - Se envía una petición `POST` a `api/catalogo.php?action=delete` con el cuerpo JSON `{"id": <id>}` y la cabecera `X-CSRF-Token`.
4. El servidor localiza la ficha por `id` bajo bloqueo `flock(LOCK_EX)`.
   - Si no existe: Responde `HTTP 404 Not Found`.
   - Si existe: Elimina el elemento con `unset($canciones[$pos])` y reconstruye los índices con `array_values($canciones)`.
   - **Nota de seguridad**: Nunca se invoca `unlink()` sobre el archivo MP3 (`src`), ya que los audios son recursos compartidos reutilizables; únicamente se borra la ficha del catálogo.
5. El servidor devuelve `HTTP 200 OK` con la lista actualizada en `data`.
6. En el frontend, JavaScript actualiza la tabla con los datos confirmados. Si el usuario estaba editando la pista recién eliminada, el formulario se reinicia automáticamente al modo alta.

## 3. Identificador frente a posición del array
- La posición en el array (índice 0, 1, 2...) varía cada vez que se elimina una ficha precedente.
- El `id` es la clave primaria lógica e inmutable de la pista musical.
- **Por qué la tabla cambia solo tras la confirmación del servidor**: Para evitar inconsistencias de estado. Si la interfaz eliminara la fila antes de que el servidor confirme el guardado y luego ocurriera un fallo de red o de permisos en disco, la pantalla mostraría una información falsa que no coincide con la realidad del servidor.
