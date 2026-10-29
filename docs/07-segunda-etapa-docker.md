# Bloque 7: Preparar la segunda etapa de Docker (Multiservicio)

## 1. Encargo del cliente
Antes de persistir datos, el equipo necesita aislar los datos privados del catálogo y usuarios fuera de la carpeta pública (`DocumentRoot`) y evaluar dos motores de bases de datos relacionales (PostgreSQL 17 y MariaDB 11.4) para una futura evolución arquitectónica mediante PDO.

## 2. Archivos creados / modificados
- `docker/Dockerfile`: Imagen personalizada basada en `php:8.5-apache-bookworm` con dependencias nativas y extensiones `pdo_pgsql` y `pdo_mysql`, activando el VirtualHost `jukebox.conf`.
- `docker/apache/jukebox.conf`: Configuración del VirtualHost de Apache con `DocumentRoot /var/www/html` y `ServerName jukebox.test`.
- `docker/compose.yaml`: Orquestación multi-servicio con `web` (puerto `8091`), `postgres` (17) y `mariadb` (11.4) con sus respectivos *healthchecks*.
- `docker/.env` y `docker/.env.example`: Configuración desacoplada de credenciales mediante variables de entorno.
- `.dockerignore`: Exclusión de `.env`, `docker/data/` y `.git` del contexto de construcción.
- `docker/src/11-conexiones.php`: Diagnóstico de conectividad PDO que consulta `current_database()` y `DATABASE()` devolviendo JSON sin exponer credenciales.
- `docs/07-segunda-etapa-docker.md`: Documentación de la infraestructura.

## 3. Esquema de arquitectura multi-servicio (Puerto 8091)

```
[ Navegador / Host Windows ]
           │
           │ Petición HTTP a http://127.0.0.1:8091
           ▼
[ Contenedor WEB (Apache 2.4 + PHP 8.5) ]
    ├── DocumentRoot: /var/www/html  ◄── Bind Mount: ./src (Público)
    ├── Datos Privados: /var/www/data ◄── Bind Mount: ./data (Privado)
    └── Extensiones PHP: pdo_pgsql, pdo_mysql
           │                   │
  (Red interna Docker)  (Red interna Docker)
           │                   │
           ▼                   ▼
  [ Contenedor PostgreSQL ] [ Contenedor MariaDB ]
    Puerto: 5432 (interno)    Puerto: 3306 (interno)
    Volumen: postgres_data    Volumen: mariadb_data
    Healthcheck: pg_isready   Healthcheck: healthcheck.sh
```

## 4. Matriz de pruebas y verificación de seguridad

| Prueba | Comando / URL | Resultado Esperado | Resultado Observado | Interpretación Técnica |
| :--- | :--- | :--- | :--- | :--- |
| **Sintaxis Apache** | `docker compose exec web apache2ctl -t` | `Syntax OK` | `Syntax OK` | El archivo `jukebox.conf` no tiene errores de sintaxis en sus directivas. |
| **Controladores PHP** | `docker compose exec web php -m` | Aparecen `pdo_pgsql` y `pdo_mysql` | Módulos presentes en la lista | El `Dockerfile` compiló e instaló correctamente las extensiones sobre PHP 8.5. |
| **Diagnóstico PDO** | `curl.exe -i http://localhost:8091/11-conexiones.php` | `HTTP/1.1 200 OK` con JSON `status: ok` en ambos motores | `HTTP/1.1 200 OK`, `postgresql: ok (jukebox_pg)`, `mariadb: ok (jukebox_maria)` | Ambas conexiones PDO se abrieron, autenticaron con variables de entorno y leyeron el catálogo activo sin revelar contraseñas. |
| **Aislamiento de datos privados** | `curl.exe -i http://localhost:8091/data/canciones.json` | `HTTP/1.1 404 Not Found` | `HTTP/1.1 404 Not Found` | Al estar montado en `/var/www/data` fuera de `/var/www/html`, Apache no sirve ese directorio. Se garantiza que los JSON no son descargables por la web. |

## 5. Conceptos clave para la defensa ante el profesor
1. **Bind Mounts vs Named Volumes**:
   - *Bind Mounts* (`./src:/var/www/html`, `./data:/var/www/data`): Mapean rutas exactas de tu Windows al contenedor. Permiten edición directa de código y persistencia local de archivos JSON.
   - *Named Volumes* (`postgres_data`, `mariadb_data`): Zonas administradas por el motor de Docker optimizadas para los motores de bases de datos. No deben destruirse con `down -v`.
2. **Por qué los puertos 5432 y 3306 no se publican en el host**:
   - Porque sólo el contenedor PHP necesita hablar con PostgreSQL y MariaDB. Exponerlos a Windows aumentaría la superficie de ataque sin ninguna necesidad funcional.
3. **Rol de `depends_on` con `condition: service_healthy`**:
   - Evita fallos de arranque donde PHP intenta conectarse antes de que la base de datos haya inicializado sus tablas internas y abierto el socket de escucha.
