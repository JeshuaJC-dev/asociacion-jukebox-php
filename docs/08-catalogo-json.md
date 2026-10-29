# Bloque 8: Leer el catálogo desde un archivo JSON

## 1. Encargo del cliente
El catálogo de canciones debe desacoplarse del código fuente PHP, permitiendo que las pistas se almacenen y carguen desde un archivo de datos persistente privado (`/var/www/data/canciones.json`) fuera del alcance público del servidor web.

## 2. Archivos creados / modificados
- `docker/data/canciones.json`: Archivo de datos JSON con las 4 pistas iniciales en formato de lista.
- `docker/src/lib/almacen-json.php`: Módulo centralizado de lectura segura utilizando bloqueo de lectura compartido (`flock(LOCK_SH)`), lectura de flujo (`stream_get_contents`) y decodificación estricta (`JSON_THROW_ON_ERROR`).
- `docker/src/12-catalogo-json.php`: Vista de catálogo que consume los datos de `canciones.json` manejando excepciones de formato (`JsonException`) y errores de archivo (`RuntimeException`).
- `docs/08-catalogo-json.md`: Documentación del bloque.

## 3. Flujo de datos y ciclo de vida de la información

```
[ Archivo en disco: /var/www/data/canciones.json ] (Texto plano JSON)
                         │
                         ▼  (fopen 'rb' + flock LOCK_SH + stream_get_contents)
[ Cadena de texto PHP: $contenido ]
                         │
                         ▼  (json_decode($contenido, true, 512, JSON_THROW_ON_ERROR))
[ Array asociativo PHP: $songs ]
                         │
                         ▼  (foreach + duracionLegible() + htmlspecialchars())
[ Documento HTML renderizado ] (Enviado al navegador del cliente)
```

## 4. Matriz de pruebas y gestión de fallos

| Prueba | Preparación / Entrada | Resultado Esperado | Resultado Observado | Justificación técnica |
| :--- | :--- | :--- | :--- | :--- |
| **Carga válida** | `canciones.json` bien formado (4 pistas) | `HTTP 200 OK` y 4 fichas renderizadas | `HTTP 200 OK`, 4 pistas mostradas | La lectura bajo `LOCK_SH` lee el archivo completo y `json_decode` genera el array asociativo. |
| **Añadir pista manual** | Añadir 5ª pista a `canciones.json` | Aparecen 5 pistas inmediatamente | Aparecen 5 pistas | No requiere reiniciar el contenedor ni modificar código PHP. |
| **Catálogo vacío** | Archivo con `[]` | `HTTP 200 OK` con aviso «Todavía no hay canciones» | Mensaje amigable de catálogo vacío | Una lista vacía es un JSON válido; `empty($songs)` detecta la ausencia de elementos sin errores. |
| **JSON mal formado** | Coma sobrante o comilla rota en JSON | Mensaje de error controlado; no pérdida de datos | Caja de error visible avisando de archivo dañado | `JSON_THROW_ON_ERROR` lanza `JsonException`. El bloque `catch` captura el error sin vaciar ni sobreescribir el archivo en disco. |
| **Seguridad de ruta** | `curl.exe http://localhost:8091/data/canciones.json` | `HTTP 404 Not Found` | `HTTP 404 Not Found` | Los datos están fuera de `/var/www/html`; Apache no expone la carpeta `/data`. |

## 5. Conceptos clave para la defensa ante el profesor
1. **Reglas estrictas de JSON**:
   - Claves y cadenas de texto siempre delimitadas por comillas dobles (`"`).
   - No se permiten comas finales tras el último elemento (`trailing commas`).
   - No se permiten comentarios en el estándar JSON.
2. **Uso de `JSON_THROW_ON_ERROR`**:
   - Por defecto, `json_decode()` devuelve `null` en caso de error y requiere llamar a `json_last_error()`. Al pasar el flag `JSON_THROW_ON_ERROR`, PHP lanza una `JsonException`, lo que permite una captura limpia mediante bloques `try / catch` evitando que datos corruptos se propaguen silenciosamente en la aplicación.
3. **Rol del bloqueo `LOCK_SH`**:
   - El bloqueo compartido permite que múltiples clientes lean el archivo a la vez, pero impide que un cliente lea datos a medio escribir si otro proceso está ejecutando una escritura con bloqueo exclusivo (`LOCK_EX`).
