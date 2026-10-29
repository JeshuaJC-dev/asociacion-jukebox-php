# Bloque 10: Consultar, Añadir, Editar y Eliminar Canciones (CRUD Completo)

## 1. Encargo del cliente
La asociación necesita un panel de administración web completo para gestionar las canciones del jukebox musical. Toda operación del CRUD debe requerir autenticación de sesión, y cualquier modificación (alta, edición, baja) debe ejecutarse obligatoriamente por el método POST protegido con tokens anti-CSRF, persistiendo los cambios de forma atómica en el archivo JSON privado.

## 2. Archivos creados / modificados
- `docker/src/canciones.php`: Vista de consulta (Read) en formato de tabla con listado de pistas y enlaces de acción protegidos por `acceso.php`.
- `docker/src/cancion-nueva.php`: Creación (Create) con cálculo de nuevo identificador en servidor (`max(id) + 1`), validación estricta y redirección POST-Redirect-GET (`303`).
- `docker/src/cancion-editar.php`: Edición (Update) por identificador numérico persistente, localizando la ficha bajo bloqueo de escritura.
- `docker/src/cancion-eliminar.php`: Eliminación (Delete) segura mediante confirmación previa y borrado exclusivo por POST con `array_values()` tras `unset` para preservar la estructura de lista JSON.
- `docs/10-crud-canciones.md`: Documentación técnica del CRUD.

## 3. Matriz de operaciones CRUD y códigos HTTP

| Operación | Script | Método | Validación de entrada / Parámetros | Código HTTP | Resultado en datos |
| :--- | :--- | :---: | :--- | :---: | :--- |
| **Read** | `canciones.php` | GET | Sesión activa verificada | `200 OK` | Carga las canciones desde `canciones.json` bajo `LOCK_SH`. |
| **Create** | `cancion-nueva.php` | POST | Título, artista, categoría en lista blanca, duración 1-1800 s, audio en lista cerrada, token CSRF | `303 See Other` | Calcula nuevo ID autoincremental y añade la canción al JSON bajo `LOCK_EX`. |
| **Create (Fallido)** | `cancion-nueva.php` | POST | Título vacío o duración no numérica | `400 Bad Request` | Muestra errores en el formulario y no toca el archivo JSON. |
| **Update** | `cancion-editar.php` | POST | ID válido, campos saneados y token CSRF | `303 See Other` | Localiza la canción por `id` en el array y actualiza los campos manteniendo su `id`. |
| **Update (No existe)** | `cancion-editar.php` | GET/POST | `id=9999` (inexistente) | `404 Not Found` | Aborta sin alterar ningún registro del catálogo. |
| **Delete** | `cancion-eliminar.php` | POST | ID válido y token CSRF | `303 See Other` | Ejecuta `unset()` sobre el elemento y `array_values()` antes de serializar a JSON. |
| **Delete por GET** | `cancion-eliminar.php` | GET | `id=X` | `200 OK` (Vista confirmación) | Carga pantalla de confirmación; **nunca borra por GET**. |

## 4. Conceptos clave para la defensa ante el profesor
1. **Diferencia entre ID y posición en el array**:
   - La **posición** (`0, 1, 2...`) es temporal y depende del orden en el array. Si se borra la canción 2, la canción 3 pasa a la posición 1.
   - El **ID** es la clave primaria lógica e inmutable de la canción. Todas las operaciones de edición y borrado buscan por `$song['id'] === $id`, nunca por `$songs[$pos]`.
2. **Uso obligatorio de `array_values()` tras `unset`**:
   - En PHP, `unset($songs[1])` elimina el índice 1, dejando las claves como `0, 2, 3...`.
   - Si se ejecuta `json_encode()` sobre un array con claves discontinuas, PHP lo convierte en un **objeto asociativo JSON** (`{"0":{...},"2":{...}}`).
   - Al aplicar `array_values($songs)`, las claves se reindexan a `0, 1, 2...`, garantizando que JSON continúe siendo una **lista estándar (`[...]`)** compatible con el reproductor frontend.
3. **Persistencia del archivo físico de audio frente a la ficha**:
   - La operación de borrado sólo quita la ficha del catálogo en `canciones.json`. Nunca se invoca `unlink($song['src'])` para no borrar el archivo de audio real en el servidor.
