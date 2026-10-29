# Bloque 9: Sesiones, Protección CSRF, Registro y Autenticación

## 1. Encargo del cliente
La asociación necesita un sistema de control de acceso que permita registrar cuentas de prueba ficticias, autenticar usuarios verificando credenciales, gestionar sesiones de forma segura y proteger las peticiones de modificación contra ataques CSRF, manteniendo las contraseñas cifradas y los datos persistidos en JSON privado mediante bloqueos concurrentes.

## 2. Archivos creados / modificados
- `docker/data/usuarios.json`: Almacén persistente de usuarios inicializado como lista JSON `[]`.
- `docker/src/lib/almacen-json.php`: Ampliado con la función `actualizarJson()` para realizar el ciclo completo de lectura, validación, modificación y escritura bajo bloqueo exclusivo `flock(..., LOCK_EX)`.
- `docker/src/lib/sesion.php`: Configuración estricta de sesión (`JUKEBOXSESSID`, HttpOnly, SameSite=Lax, use_strict_mode) y generación/validación de tokens anti-CSRF con `hash_equals()`.
- `docker/src/lib/acceso.php`: Middleware de control de acceso que verifica la existencia de `$_SESSION['usuario_id']` y redirige con HTTP 303 a `login.php` en caso contrario.
- `docker/src/register.php`: Formulario de alta con validación estricta de alias (2-30 caracteres con `mb_strlen`), email normalizado con `filter_var`, contraseñas (12-64 caracteres, límite bcrypt 72 bytes) y almacenamiento protegido con `password_hash()`.
- `docker/src/login.php`: Autenticación de credenciales con `password_verify()`, regeneración de ID de sesión (`session_regenerate_id(true)`) para prevenir fijación de sesión y mensajes de error genéricos.
- `docker/src/home.php`: Panel privado con saludo personalizado usando `$_SESSION['alias']` y enlaces al catálogo y cierre de sesión.
- `docker/src/logout.php`: Cierre de sesión seguro aceptando exclusivamente el método POST con token CSRF válido, destruyendo la sesión y borrando la cookie.
- `docs/09-sesiones-y-seguridad.md`: Documentación del bloque.

## 3. Matriz de pruebas de seguridad y códigos HTTP

| Escenario de prueba | Acción / Comando | Resultado Esperado | Resultado Observado | Interpretación Técnica |
| :--- | :--- | :--- | :--- | :--- |
| **Acceso no autenticado** | `GET http://localhost:8091/home.php` | `HTTP 303 See Other` hacia `login.php` | `HTTP 303`, `Location: login.php` | `lib/acceso.php` intercepta la petición al no existir `$_SESSION['usuario_id']` y redirige al login sin exponer contenido privado. |
| **Petición sin token CSRF** | `POST http://localhost:8091/register.php` (sin campo `csrf`) | `HTTP 403 Forbidden` | `HTTP 403 Forbidden` ("Token CSRF no válido") | La función `verificarCsrf()` rechaza el envío protegiendo al usuario contra ataques de falsificación de petición en sitios cruzados. |
| **Logout por método GET** | `GET http://localhost:8091/logout.php` | `HTTP 405 Method Not Allowed` | `HTTP 405 Method Not Allowed` | El cierre de sesión modifica el estado del servidor; exigir POST impide que etiquetas `<img>` o enlaces externos cierren la sesión del usuario. |
| **Atributos de Cookie de Sesión** | Cabecera `Set-Cookie` en respuestas | `HttpOnly; SameSite=Lax` | Presentes en `Set-Cookie` | `HttpOnly` impide que scripts maliciosos de JavaScript accedan a la cookie de sesión; `SameSite=Lax` mitiga el envío no intencionado de cookies desde sitios externos. |
| **Descarga directa de usuarios** | `GET http://localhost:8091/data/usuarios.json` | `HTTP 404 Not Found` | `HTTP 404 Not Found` | Los archivos residen en `/var/www/data`, fuera del `DocumentRoot` `/var/www/html` de Apache. |

## 4. Conceptos clave para la defensa ante el profesor
1. **Diferencia entre `password_hash()` y `password_verify()`**:
   - `password_hash()` genera una sal aleatoria (*salt*) y crea un hash irreversible utilizando algoritmos seguros (como bcrypt). Por esta razón, dos llamadas sucesivas para la misma contraseña devuelven cadenas distintas.
   - `password_verify($password, $hash)` extrae la sal del hash guardado, recalcula la función y comprueba si la contraseña introducida coincide, de forma segura contra ataques de temporización (*timing attacks*).
2. **Por qué se usa `session_regenerate_id(true)` al hacer login**:
   - Para prevenir el ataque de **Fijación de Sesión** (*Session Fixation*). Al asignar un nuevo identificador de sesión y destruir el anterior tras autenticarse, un atacante que hubiera intentado fijar una cookie previa no puede suplantar la sesión del usuario autenticado.
3. **Manejo de errores genéricos en Login**:
   - Se muestra siempre «*Credenciales no válidas*» tanto si el correo no existe como si la contraseña es incorrecta. Diferenciar «El usuario no existe» de «Contraseña incorrecta» permitiría a un atacante enumerar qué correos están registrados en el sistema.
