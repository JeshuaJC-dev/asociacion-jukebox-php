# Jukebox Musical - Práctica Acumulativa DWES (RA1 y RA2)

Aplicación web desarrollada en **PHP 8.5** para la gestión y reproducción musical de un Jukebox asociativo, desarrollada de forma incremental y desplegada en contenedores **Docker**, con soporte para CRUD clásico y gestión dinámica asíncrona mediante **AJAX (Fetch API)**.

---

## 1. Requisitos previos
- **Docker Desktop** (con soporte para Linux Containers y WSL 2).
- **Docker Compose** v2+.
- **Git** (opcional para control de versiones).
- Navegador web moderno (Chrome, Firefox o Edge).

---

## 2. Estructura de carpetas del proyecto

```text
asociacion-jukebox-php/
├── compose.yaml              # Etapa 1: Servicio inicial en puerto 8090
├── src/                      # Código fuente de la Etapa 1 (Pasos 01 al 10 y lib/)
├── docs/                     # Documentación técnica por bloques e informe de aceptación
├── data-ejemplo/             # Plantillas JSON limpias para instalaciones nuevas
│   ├── canciones.json
│   └── usuarios.json
└── docker/                   # Etapa 2: Multiservicio en puerto 8091
    ├── compose.yaml          # Orquestación de Web, PostgreSQL 17 y MariaDB 11.4
    ├── Dockerfile            # Imagen PHP con extensiones pdo_pgsql y pdo_mysql
    ├── .env.example          # Plantilla pública de variables de entorno
    ├── .env                  # Variables locales (ignorado por Git)
    ├── apache/
    │   └── jukebox.conf      # VirtualHost Apache con DocumentRoot en /var/www/html
    ├── data/                 # JSON privados (/var/www/data, fuera de DocumentRoot)
    │   ├── canciones.json
    │   └── usuarios.json
    └── src/                  # Aplicación de producción (CRUD, Auth, API, Reproductor)
        ├── api/              # Endpoints REST privados
        │   ├── canciones.php # Endpoint plano para el reproductor Howler
        │   └── catalogo.php  # Endpoint estructurado para el CRUD AJAX
        ├── audio/            # Archivos de audio locales autorizados
        ├── lib/              # Módulos: sesion.php, almacen-json.php, acceso.php, canciones.php
        ├── scripts/          # Lógica JavaScript: jukebox.js y catalogo-ajax.js
        ├── login.php         # Autenticación con password_verify
        ├── register.php      # Registro seguro con password_hash
        ├── home.php          # Panel privado con reproductor Howler.js integrado
        ├── canciones.php     # Gestión clásica del catálogo (con recarga)
        ├── canciones-ajax.php# Nueva gestión dinámica asíncrona del catálogo (AJAX)
        ├── cancion-nueva.php # Alta clásica de pista
        ├── cancion-editar.php# Modificación clásica por ID
        └── cancion-eliminar.php# Borrado clásico por POST
```

---

## 3. Instrucciones de arranque

### A. Etapa Inicial (Bloques 1 al 6 - Puerto `8090`)
Para comprobar el entorno de aprendizaje inicial:
```powershell
cd C:\server\asociacion-jukebox-php
docker compose up -d
```
- **URL de acceso**: [http://localhost:8090/02-portada.php](http://localhost:8090/02-portada.php)
- **Catálogo de aprendizaje**: [http://localhost:8090/07-catalogo.php](http://localhost:8090/07-catalogo.php)

---

### B. Etapa Definitiva Multiservicio (Bloques 7 al 12 - Puerto `8091`)

1. **Configurar el entorno**:
   ```powershell
   cd C:\server\asociacion-jukebox-php\docker
   Copy-Item .env.example .env
   ```
2. **Inicializar datos si es una copia limpia**:
   Si la carpeta `docker/data/` está vacía, copia los datos de ejemplo:
   ```powershell
   Copy-Item ..\data-ejemplo\*.json .\data\
   ```
3. **Construir y arrancar los contenedores**:
   ```powershell
   docker compose up -d --build
   ```
4. **Comprobar la salud de los servicios**:
   ```powershell
   docker compose ps
   ```
   *(Los contenedores `mariadb` y `postgres` deben mostrar estado `healthy`)*.

---

## 4. Direcciones de uso (Etapa 2 - Puerto `8091`)

| Recurso | URL | Descripción |
| :--- | :--- | :--- |
| **Diagnóstico PDO** | [http://localhost:8091/11-conexiones.php](http://localhost:8091/11-conexiones.php) | Diagnóstico de conexión a PostgreSQL y MariaDB sin exponer claves. |
| **Registro** | [http://localhost:8091/register.php](http://localhost:8091/register.php) | Alta de nueva cuenta de prueba. |
| **Inicio de sesión** | [http://localhost:8091/login.php](http://localhost:8091/login.php) | Verificación de credenciales con regeneración de sesión. |
| **Home y Jukebox** | [http://localhost:8091/home.php](http://localhost:8091/home.php) | Reproductor interactivo integrado con Howler.js y API REST. |
| **Gestión AJAX (RA2)** | [http://localhost:8091/canciones-ajax.php](http://localhost:8091/canciones-ajax.php) | Gestión reactiva de canciones sin recargas (Fetch API). |
| **Catálogo Clásico** | [http://localhost:8091/canciones.php](http://localhost:8091/canciones.php) | Consultar, añadir, editar y eliminar con recargas POST. |
| **API Reproductor** | [http://localhost:8091/api/canciones.php](http://localhost:8091/api/canciones.php) | Catálogo en lista JSON plano para Howler.js. |
| **API CRUD AJAX** | [http://localhost:8091/api/catalogo.php](http://localhost:8091/api/catalogo.php) | Endpoint REST JSON estructurado para operaciones CRUD. |

---

## 5. Cómo crear la primera cuenta ficticia y completar el recorrido

1. Abre [http://localhost:8091/register.php](http://localhost:8091/register.php).
2. Introduce:
   - **Alias**: `Melomano`
   - **Correo**: `socio@asociacion.local`
   - **Contraseña**: `ContraseñaSegura123!` (mínimo 12 caracteres).
   - **Confirmar contraseña**: `ContraseñaSegura123!`.
3. Haz clic en **Registrar cuenta**. El sistema valida, genera el hash con `password_hash()` y redirige automáticamente al login con código HTTP 303.
4. En [http://localhost:8091/login.php](http://localhost:8091/login.php), introduce el correo y la contraseña para acceder a la **Home privada** con el Jukebox interactivo.
5. Haz clic en **⚙ Administrar Catálogo** para añadir, modificar o borrar canciones y observa cómo el reproductor actualiza la lista en vivo.

---

## 6. Consideraciones de Seguridad y Buenas Prácticas
- **Datos privados fuera de DocumentRoot**: `/var/www/data` no es accesible vía web (cualquier intento de descarga devuelve `404 Not Found`).
- **Protección anti-CSRF**: Todos los formularios de mutación llevan un token criptográfico validado con `hash_equals()`.
- **Prevención de XSS**: Todos los textos imprimibles se escapan con `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` y en JavaScript con `textContent`.
- **Consistencia JSON**: Se utiliza `flock` exclusivo en escritura y `array_values()` tras cualquier eliminación para evitar convertir listas JSON en objetos asociativos.
- **Git Hygiene**: Los archivos locales `.env` y los datos activos en `docker/data/` están excluidos mediante `.gitignore` y `.dockerignore`.
