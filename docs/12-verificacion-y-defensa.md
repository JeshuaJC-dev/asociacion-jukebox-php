# Bloque 12: Verificación de Entrega y Guía de Defensa ante el Profesor

## 1. Matriz de Pruebas de Aceptación (Verificación Completa)

| Área de Aceptación | Prueba Ejecutada | Preparación / Comando | Resultado Esperado | Resultado Observado | Estado |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **1. Entorno** | Coexistencia de etapas | `curl.exe http://localhost:8090/01-bienvenida.php`<br>`curl.exe http://localhost:8091/11-conexiones.php` | 8090 responde etapa inicial (200).<br>8091 responde multiservicio PDO con PostgreSQL y MariaDB healthy. | Ambos puertos responden de forma independiente sin interferencias. | ✅ SUPERADA |
| **2. Registro** | Cuenta válida, rechazo de duplicados y campos array | `POST /register.php` con datos válidos, y posterior reenvío con mismo email | Registro único con ID autoincremental, redirección 303. El duplicado rechaza con 400. Contraseñas guardadas en `password_hash`. | Usuario registrado correctamente en `usuarios.json`. Contraseña cifrada en bcrypt. No descargable vía web (`404`). | ✅ SUPERADA |
| **3. Acceso** | Protección de rutas privadas y logout | Abrir `home.php` en ventana privada sin cookie; enviar logout por POST | `home.php` sin sesión redirige 303 a `login.php`. Logout por POST invalida sesión y borra cookie. | Acceso privado totalmente bloqueado para usuarios no autenticados. | ✅ SUPERADA |
| **4. CRUD** | Operaciones Create, Read, Update, Delete | Crear pista 5, editar pista 3, borrar pista 2 | ID autoincremental `max+1`. Búsqueda por ID. `array_values()` tras `unset` mantiene lista JSON `[...]`. POST sin CSRF devuelve `403`. | Catálogo persistido sin huecos en claves. Peticiones no autorizadas rechazadas. | ✅ SUPERADA |
| **5. Persistencia** | Supervivencia a reinicio de contenedores | `docker compose stop web` y `docker compose start web` | Datos en `docker/data/canciones.json` y `usuarios.json` intactos tras el reinicio. | Persistencia confirmada al estar almacenados en el *bind mount* del host. | ✅ SUPERADA |
| **6. Integración** | Reproductor conectado a API REST | Abrir `home.php`, reproducir pista, cambiar pista | `fetch('./api/canciones.php')` carga lista de canciones. Howler reproduce audio sin errores en consola. | Interfaz dinámica conectada a la fuente de datos PHP. | ✅ SUPERADA |

---

## 2. Guía de Argumentos Técnicos para la Presentación / Examen de RA1

### A. Arquitectura e Infraestructura
* **¿Por qué utilizamos Docker Compose?**  
  Permite definir y ejecutar entornos multicontenedor reproducibles de forma declarativa (`compose.yaml`), aislando dependencias (PHP 8.5, Apache, PostgreSQL, MariaDB) sin instalar nada directamente en el sistema operativo anfitrión (Windows).
* **¿Qué hace el Dockerfile?**  
  Construye una imagen personalizada sobre `php:8.5-apache-bookworm`, instalando librerías del sistema operativo (`libpq-dev`, `libmariadb-dev`), compilando extensiones de PHP (`pdo_pgsql`, `pdo_mysql`) y activando la configuración del VirtualHost en Apache.
* **¿Qué función cumple Apache frente a Nginx + PHP-FPM?**  
  En nuestra configuración, Apache utiliza el módulo `libphp` integrado (proceso único que recibe HTTP y ejecuta PHP directamente en el mismo hilo). En arquitecturas Nginx + PHP-FPM, Nginx actúa como servidor web proxy inverso rápido y delega la ejecución de scripts a un demonio independiente (PHP-FPM) mediante el protocolo FastCGI a través de un socket UNIX o de red.

---

### B. Ciclo de Vida de Petición y Respuesta
* **Recorrido de una petición típica**:
  1. El navegador envía `GET /home.php HTTP/1.1` al puerto `8091`.
  2. Docker redirige del puerto `8091` al puerto `80` del contenedor web.
  3. Apache recibe la petición, consulta su VirtualHost `jukebox.conf` y ubica el script en `/var/www/html/home.php`.
  4. PHP ejecuta `lib/acceso.php`, comprueba la cookie `JUKEBOXSESSID`.
  5. Si hay sesión, procesa el archivo y emite cabeceras (`HTTP/1.1 200 OK`, `Content-Type: text/html`) y el cuerpo HTML resultante.

---

### C. Manejo de Datos, Concurrencia y Seguridad
* **¿Por qué los datos privados están fuera de `DocumentRoot`?**  
  Al situar `canciones.json` y `usuarios.json` en `/var/www/data`, Apache (cuyo `DocumentRoot` es `/var/www/html`) no tiene forma de servirlos directamente por HTTP. Cualquier intento de descarga desde el navegador da `404 Not Found`. Sólo PHP puede leerlos mediante rutas del sistema de archivos local.
* **¿Por qué usamos `flock(LOCK_EX)` y no `file_put_contents`?**  
  `file_put_contents(..., LOCK_EX)` sólo bloquea durante la escritura final en disco. No protege el intervalo anterior donde se lee el archivo y se calcula la modificación. Si dos usuarios envían formularios concurrentemente, ambos leerían la misma versión previa y el segundo sobreescribiría al primero perdiéndose datos. Nuestro procedimiento bloquea exclusivamente desde la apertura (`fopen 'r+'`) hasta la finalización (`fclose`).
* **¿Qué diferencia hay entre `id` y `posición` en el array?**  
  La posición (`0, 1, 2...`) es la clave interna en memoria, que cambia dinámicamente si se eliminan elementos previos. El `id` es el identificador persistente de la entidad en el dominio de negocio. Las búsquedas de edición o borrado se realizan siempre por `id`.
* **¿Por qué es obligatorio `array_values()` tras `unset`?**  
  Al hacer `unset($array[1])`, los índices quedan discontinuos (`0, 2, 3`). PHP serializaría esto como un **objeto JSON asociativo** (`{"0":..., "2":...}`). Al aplicar `array_values()`, se reordenan las claves consecutivamente (`0, 1, 2`), asegurando que `json_encode` genere una **lista JSON (`[...]`)**, que es lo que espera el JavaScript del reproductor.

---

### D. Preguntas Modelo tipo Examen Propuestas para el Grupo

#### Pregunta 1
> **Situación:** *«Una canción sigue apareciendo en el reproductor del jukebox después de haberla borrado desde el panel de administración de catálogo. ¿Qué comprobarías y por qué?»*  
> **Respuesta razonada:**  
> Hay que distinguir tres capas de datos:
> 1. **El archivo JSON del servidor (`canciones.json`)**: Comprobar si la función de borrado guardó los cambios correctamente en disco o si falló el bloqueo/permisos.
> 2. **El endpoint de la API (`/api/canciones.php`)**: Realizar una petición directa para comprobar si la API responde con la lista actualizada o si existe una cabecera de caché HTTP que esté sirviendo una respuesta antigua.
> 3. **La memoria del cliente JavaScript**: El reproductor almacena las canciones en el array `songs` en memoria del navegador. Si la página no se ha recargado o el script no vuelve a invocar `fetch('./api/canciones.php')`, la interfaz continuará mostrando las canciones que tenía en memoria en el momento de la carga inicial.

#### Pregunta 2
> **Situación:** *«Al intentar iniciar sesión, el sistema siempre muestra "Credenciales no válidas", pero sabemos con certeza que el correo existe y la contraseña es correcta en el formulario. ¿Qué fallo técnico en el código PHP puede causar esto?»*  
> **Respuesta razonada:**  
> Puede deberse a dos causas:
> 1. Que se esté comparando la contraseña mediante `password_hash($pass, PASSWORD_DEFAULT) === $hashGuardado`. Como `password_hash()` genera una sal aleatoria distinta en cada ejecución, dos hashes de la misma contraseña nunca serán idénticos. La comprobación debe realizarse obligatoriamente con `password_verify($password, $hashGuardado)`.
> 2. Que no se haya normalizado el correo con `strtolower(trim($email))` tanto en el registro como en el login, provocando que diferencias de mayúsculas o espacios accidentales impidan localizar el usuario en el JSON.
