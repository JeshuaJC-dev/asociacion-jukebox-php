# Bloque 13 · Preparar la ampliación

## 1. Qué cambia y por qué
Se añade una nueva pantalla privada (`canciones-ajax.php`) y un endpoint API (`api/catalogo.php`) para gestionar el catálogo musical mediante peticiones asíncronas (`fetch`) sin recargar la página.
Se conserva el CRUD clásico desarrollado en RA1 (`canciones.php`, `cancion-nueva.php`, etc.) para permitir la comparación técnica entre una arquitectura basada en recarga completa y una basada en actualización parcial del DOM mediante AJAX. Ambas etapas comparten el mismo origen de datos persistente en `/var/www/data/canciones.json`.

## 2. Punto de recuperación del proyecto
- Repositorio Git limpio con 14 commits previos correspondientes a los bloques 1 a 12 de RA1.
- Hash de referencia base: `0bc9042` / `main`.
- La etapa inicial (8090) y la segunda etapa (8091) se conservan plenamente funcionales.

## 3. Estructura de archivos añadida
```text
docker/
├── src/
│   ├── canciones-ajax.php        # Nueva interfaz de gestión con AJAX
│   ├── api/
│   │   ├── canciones.php         # Endpoint original del reproductor
│   │   └── catalogo.php          # Nuevo endpoint REST para operaciones CRUD
│   ├── scripts/
│   │   ├── jukebox.js            # Reproductor Howler.js
│   │   └── catalogo-ajax.js      # Controlador frontend AJAX y renderizado del DOM
│   └── lib/                      # Reutilización de sesion.php, almacen-json.php, etc.
├── data/
│   ├── canciones.json            # Fuente única compartida de catálogo
│   └── usuarios.json             # Cuentas registradas
```

## 4. Verificación del entorno y servicios
- Contenedores activos en puerto 8091:
  - `asociacion-jukebox-multiservicio-web-1` (Apache 2.4 + PHP 8.5)
  - `asociacion-jukebox-multiservicio-mariadb-1` (MariaDB 11.4 - Healthy)
  - `asociacion-jukebox-multiservicio-postgres-1` (PostgreSQL 17 - Healthy)
- Verificación previa del CRUD clásico en `http://localhost:8091/canciones.php` y reproductor en `http://localhost:8091/home.php`: ambos operativos antes de iniciar la ampliación.
