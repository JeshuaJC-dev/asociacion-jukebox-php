# Bloque 20 · Entrega final y guión de defensa técnica (RA2)

## 1. Resumen de la ampliación
Se ha completado la transición hacia una gestión reactiva del catálogo musical mediante AJAX (`fetch`), manteniendo la interoperabilidad total con la arquitectura preexistente de RA1 (login, sesiones seguras, reproductor Jukebox y CRUD clásico con recarga completa).

---

## 2. Guión para la demostración práctica ante el profesor

1. **Paso 1: Inicio de sesión y recorrido inicial**:
   - Abrir `http://localhost:8091/login.php` e iniciar sesión con una cuenta de prueba (`tester_ajax@asociacion.local` o `mpvincit@gmail.com`).
   - Mostrar la **Home**: comprobar que el Jukebox reproduce la música llamando a `api/canciones.php`.
2. **Paso 2: Navegación a la gestión con AJAX**:
   - Pulsar en el enlace «⚡ Gestión AJAX» para entrar en `canciones-ajax.php`.
   - Abrir las **Herramientas de Desarrollador (F12) -> Pestaña Red / Network**, filtrando por `Fetch/XHR`.
3. **Paso 3: Alta sin recarga de página**:
   - Rellenar el formulario con una nueva canción (ej. «Jazz Asíncrono», artista «Fetch Band», duración «195»).
   - Pulsar «Añadir canción».
   - **Señalar en Network**: Petición `POST api/catalogo.php?action=create`, cabecera `X-CSRF-Token`, cuerpo JSON, respuesta `HTTP 201 Created` y cómo la fila aparece en la tabla de inmediato sin recargar la página (`Document`).
4. **Paso 4: Edición conservando ID**:
   - Pulsar el botón «Editar» de la pista recién creada.
   - Mostrar cómo los campos se rellenan automáticamente, el botón cambia a «Guardar cambios», aparece el botón «Cancelar» y el foco se sitúa en el título.
   - Modificar el título (ej. «Jazz Asíncrono (Remaster)») y guardar.
   - Comprobar que el `id` se mantiene inmutable y no se crean filas duplicadas.
5. **Paso 5: Demostración de validación rechazada**:
   - Intentar guardar una duración negativa (ej. `-20`).
   - Mostrar el error `HTTP 422 Unprocessable Entity` en Network y el mensaje en pantalla, verificando que los campos no se borran y que el archivo JSON en el servidor no se altera.
6. **Paso 6: Eliminación con confirmación**:
   - Pulsar «Eliminar» en una canción.
   - Mostrar el cuadro de diálogo de confirmación `window.confirm`.
   - Al aceptar, señalar la petición `POST action=delete`, la respuesta `HTTP 200 OK` y la desaparición de la fila.
7. **Paso 7: Comprobación de integración multiplataforma**:
   - Abrir en otra pestaña `canciones.php` (CRUD clásico) y comprobar que los cambios están reflejados.
   - Abrir `home.php` y comprobar que el reproductor recibe el catálogo actualizado.
8. **Paso 8: Cierre de sesión y bloqueo de API**:
   - Cerrar sesión con el botón «Salir».
   - Demostrar que cualquier intento de consultar `api/catalogo.php?action=list` devuelve `HTTP 401 Unauthorized` en JSON.

---

## 3. Preguntas clave de examen y respuestas razonadas

| Pregunta del profesor | Respuesta técnica razonada |
| :--- | :--- |
| **¿Dónde se ejecuta PHP y dónde JavaScript?** | PHP se ejecuta exclusivamente en el servidor (contenedor Docker) procesando la lógica de negocio y accediendo a los archivos privados. JavaScript se ejecuta en el motor del navegador del cliente manipulando el DOM y emitiendo peticiones de red asíncronas con `fetch`. |
| **¿Qué hace exactamente la instrucción `await`?** | Pausa de forma no bloqueante la ejecución de una función `async` hasta que la `Promise` devuelta por `fetch` o `response.json()` se resuelve o rechaza, permitiendo escribir código asíncrono con sintaxis secuencial y limpia. |
| **¿Por qué `response.ok` no es lo mismo que `contenido.ok`?** | `response.ok` es una propiedad nativa de la respuesta HTTP que evalúa si el código de estado devuelto está en el rango de éxito 200–299. `contenido.ok` es un campo booleano propio de nuestro contrato de API (`{"ok": true, ...}`) que indica si la operación solicitada se completó satisfactoriamente a nivel de aplicación. |
| **¿Por qué se debe validar de nuevo en el servidor si ya valida HTML5?** | Porque los controles de cliente (HTML5/JS) son fácilmente manipulables o puenteables mediante herramientas externas (`curl`, Postman, desactivando JS). La validación en el servidor es el único límite de seguridad inquebrantable que garantiza la integridad del sistema. |
| **¿Qué diferencia hay entre la cookie de sesión y el token CSRF?** | La cookie de sesión (`JUKEBOXSESSID`) identifica la identidad del usuario y el navegador la adjunta de forma automática en todas las peticiones al dominio. El token CSRF es un valor secreto aleatorio transmitido manualmente en una cabecera (`X-CSRF-Token`), demostrando que la petición se originó legítimamente desde un formulario de nuestra propia aplicación y no desde un sitio malicioso externo. |
| **¿Por qué el `id` no es el número de fila de la tabla?** | El número de fila es una posición visual transitoria en el DOM que cambia al eliminar, ordenar o filtrar elementos. El `id` es la clave primaria persistente de la entidad en el almacenamiento, garantizando que las modificaciones y borrados actúen siempre sobre la canción correcta. |

---

## 4. Autoevaluación del prototipo
- **Qué funciona**: El CRUD completo sin recarga de página, validación estricta de tipos y formatos, persistencia atómica con bloqueo `flock`, control de concurrencia y prevención de doble clic, respuestas HTTP semánticas y sincronización con el reproductor de música.
- **Limitación que conserva el prototipo**: Los datos se almacenan en archivos JSON locales (adecuados para un entorno formativo y de aprendizaje); en un entorno productivo de gran escala se migraría hacia un motor relacional transaccional (como PostgreSQL o MariaDB, cuyas conexiones ya fueron validadas en el Bloque 7).
