# Bloque 11: Conectar el Jukebox a la Home

## 1. Encargo del cliente
Integrar el reproductor interactivo en la pantalla privada principal (`home.php`), consumiendo las canciones directamente desde un endpoint API JSON seguro en el servidor (`/api/canciones.php`), permitiendo reproducción, pausa y cambio de pista con Howler.js.

## 2. Archivos creados / modificados
- `docker/src/api/canciones.php`: Endpoint REST que exige sesión activa (responde `401 Unauthorized` si no hay sesión) y sirve el catálogo privado en JSON plano (lista `[...]`) bajo bloqueo compartido `LOCK_SH`.
- `docker/src/scripts/jukebox.js`: Controlador JavaScript que realiza `fetch('./api/canciones.php')`, valida la respuesta, dibuja la lista con `textContent` y gestiona la cola de audio con Howler.
- `docker/src/home.php`: Interfaz unificada con barra de navegación, panel de reproducción interactivo y lista dinámica de temas.
- `docker/src/audio/`: Carpeta con audios de prueba admitidos (`demo-01.mp3`, `demo-02.mp3`).
- `docs/11-integracion-jukebox.md`: Documentación del bloque.

## 3. Flujo completo de la petición e integración cliente-servidor

```
1. Usuario abre http://localhost:8091/home.php
   └── Servidor PHP valida sesión en lib/acceso.php y envía el HTML base.

2. El navegador carga scripts/jukebox.js
   └── JavaScript ejecuta: await fetch('./api/canciones.php')

3. Endpoint api/canciones.php en el servidor:
   ├── Comprueba $_SESSION['usuario_id'] (si no existe -> 401 Unauthorized JSON).
   ├── Lee canciones.json con flock(LOCK_SH).
   └── Envía JSON con Content-Type: application/json; charset=utf-8.

4. JavaScript recibe el array de canciones:
   ├── Pinta la lista en el DOM de forma segura.
   └── Instancia Howl({ src: [song.src] }) permitiendo reproducir, pausar y cambiar pista.
```

## 4. Conceptos clave para la defensa ante el profesor
1. **Por qué la API no redirige al login con HTTP 303**:
   - Una petición `fetch()` espera recibir datos estructurados (JSON). Si el servidor devolviera una redirección a `login.php`, el navegador recibiría el código HTML de la pantalla de login, provocando un error sintáctico en JavaScript al intentar parsearlo como JSON (`Unexpected token '<'`). Devolver un código de estado `401 Unauthorized` permite al código JavaScript detectar la falta de sesión y mostrar un mensaje limpio o controlar la interfaz.
2. **Uso de `textContent` frente a `innerHTML` en JavaScript**:
   - Al inyectar el título y artista recibidos de la API en la lista del reproductor, se utiliza siempre `textContent`. Esto garantiza que cualquier carácter especial no sea interpretado por el navegador como código HTML, mitigando inyecciones XSS en el cliente.
3. **Consistencia de datos (una sola fuente de verdad)**:
   - El cliente no mantiene ningún archivo local `songsData.json`. Cualquier canción añadida, editada o eliminada desde el CRUD en PHP se refleja inmediatamente en el reproductor al recargar `home.php`.
