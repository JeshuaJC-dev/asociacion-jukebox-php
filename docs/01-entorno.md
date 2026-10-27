# Bloque 1: Levantar el primer servicio y distinguir errores de acceso

## 1. Encargo del cliente
La asociación necesita comprobar que su futura infraestructura web es capaz de ejecutar código PHP en un entorno controlado y reproducible antes de gestionar usuarios o canciones.

## 2. Archivos creados / modificados
- `compose.yaml`: Configuración del servicio web Apache + PHP 8.5 en el puerto `8090` con montaje tipo bind mount (`./src:/var/www/html`).
- `src/01-bienvenida.php`: Script de prueba con sentencia `echo` para verificar la ejecución de código en servidor.
- `docs/01-entorno.md`: Registro documental de la arquitectura, pruebas y diagnóstico de errores.

## 3. Arquitectura del servicio
```
[Navegador / Cliente Windows]
           │
           │ Petición HTTP a http://127.0.0.1:8090
           ▼
[Docker Port Forwarding: 8090 -> 80]
           │
           ▼
[Contenedor Docker (php:8.5-apache-bookworm)]
    ├── Servidor Apache (escuchando en :80)
    ├── Intérprete PHP 8.5
    └── DocumentRoot: /var/www/html
           ▲
           └── Bind Mount directo desde Windows: ./src
```

## 4. Matriz de pruebas y diagnóstico de fallos

| Prueba | Acción / Comando | Resultado Esperado | Resultado Observado | Interpretación Técnica |
| :--- | :--- | :--- | :--- | :--- |
| **Prueba válida** | `curl.exe -i http://localhost:8090/01-bienvenida.php` | `HTTP/1.1 200 OK` + texto de bienvenida | `HTTP/1.1 200 OK` ("Bienvenido al jukebox...") | Apache recibe la petición, invoca al intérprete PHP, procesa el script y envía la respuesta HTTP 200 con el texto generado. |
| **Recurso no existente** | `curl.exe -i http://localhost:8090/no-existe.php` | `HTTP/1.1 404 Not Found` | `HTTP/1.1 404 Not Found` | El servidor Apache funciona correctamente y atiende la conexión TCP, pero no encuentra el archivo solicitado en `/var/www/html/`. |
| **Servicio detenido** | `docker compose stop`<br>`curl.exe -i http://localhost:8090/01-bienvenida.php` | Conexión rechazada (`Failed to connect`) | `curl: (7) Failed to connect to localhost port 8090: Could not connect to server` | Ningún proceso está escuchando en el socket `127.0.0.1:8090`. No existe comunicación HTTP ni cabeceras de respuesta. |
| **Error de sintaxis PHP** | Omitir `;` tras `echo`<br>`docker compose exec web php -l /var/www/html/01-bienvenida.php` | `PHP Parse error` señalando la línea | `PHP Parse error: syntax error, unexpected token "echo"` | El analizador léxico/sintáctico de PHP detecta una sentencia inconclusa antes de la siguiente instrucción. Demuestra que `php -l` valida gramática sin ejecutar el script. |
| **Verificación sintáctica limpia** | Restaurar `;`<br>`docker compose exec web php -l /var/www/html/01-bienvenida.php` | `No syntax errors detected` | `No syntax errors detected in /var/www/html/01-bienvenida.php` | El archivo cumple la gramática formal de PHP. |

## 5. Respuestas técnicas para defensa / examen
1. **Diferencia entre 404 y fallo de conexión**: Un 404 es una respuesta HTTP legítima emitida por un servidor web activo indicando que el recurso solicitado no existe. Un fallo de conexión ocurre a nivel de transporte/red (TCP) porque no hay ningún proceso escuchando en el puerto.
2. **Alcance de `php -l`**: Un resultado positivo (`No syntax errors detected`) no garantiza que la aplicación no falle en tiempo de ejecución (por ejemplo, errores lógicos, acceso a variables no definidas o bases de datos inaccesibles).
3. **Uso de `127.0.0.1` frente a `0.0.0.0`**: Aislar el puerto en la interfaz de loopback (`127.0.0.1`) impide que otros equipos del aula o de la red local puedan acceder al contenedor mientras se desarrolla.
