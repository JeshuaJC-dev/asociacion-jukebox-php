# Bloque 6: Recibir peticiones del navegador (GET y POST)

## 1. Encargo del cliente
La asociación necesita interactuar con el usuario desde el navegador mediante dos mecanismos:
1. **Peticiones GET**: Filtrado de canciones por categoría en la URL (`?category=...`).
2. **Peticiones POST**: Envío seguro de datos para validar y previsualizar una nueva pista antes de persistirla.

## 2. Archivos creados / modificados
- `src/09-filtro.php`: Filtro de canciones por categoría con validación estricta de lista blanca (`in_array`) y tipo de dato (`is_string`).
- `src/10-formulario.php`: Formulario POST con validación en servidor de cadenas, longitud máxima (80 caracteres), saneamiento con `trim`, validación numérica con `filter_var(..., FILTER_VALIDATE_INT)` en rango 1-1800 s, y lista cerrada de archivos de audio.
- `docs/06-peticiones-navegador.md`: Documentación técnica y tabla de pruebas de entrada.

## 3. Matriz de pruebas de entrada y códigos de estado HTTP

| Recurso | Método | Parámetros / Cuerpo | Código HTTP | Resultado y comportamiento | Justificación técnica |
| :--- | :--- | :--- | :---: | :--- | :--- |
| `09-filtro.php` | GET | Ninguno | `200 OK` | Muestra las 4 canciones | Toma categoría por defecto `'todas'`. |
| `09-filtro.php` | GET | `?category=rock` | `200 OK` | Muestra 1 canción | Categoría autorizada; filtra sin alterar el array original. |
| `09-filtro.php` | GET | `?category=desconocida` | `400 Bad Request` | Mensaje de error controlado | Rechaza valores no presentes en la lista blanca `$allowed`. |
| `09-filtro.php` | GET | `?category[]=rock` | `400 Bad Request` | Mensaje de error controlado | La comprobación `is_string()` detecta que se ha enviado un array malicioso y aborta antes de invocar funciones de cadena. |
| `10-formulario.php` | GET | Ninguno | `200 OK` | Formulario limpio | Al abrir la página por GET no hay intento de validación ni mensajes de error. |
| `10-formulario.php` | POST | Datos inválidos (`duration=abc`, vacíos) | `400 Bad Request` | Errores junto a campos | `filter_var` devuelve `false`, se señalan los campos fallidos y se conservan los valores válidos escapados. |
| `10-formulario.php` | POST | Datos válidos con `<b>` | `200 OK` | «Vista previa, canción no guardada» | Valida el intervalo, calcula `duracionLegible()`, no modifica el catálogo y escapa el HTML con `htmlspecialchars`. |

## 4. Conceptos clave para la defensa ante el profesor
1. **GET vs POST**:
   - `GET` envía los datos en la URL (Query String), es visible en el historial y se utiliza para operaciones idempotentes de lectura o consulta (como filtrar o buscar).
   - `POST` envía los datos en el cuerpo (body) de la petición HTTP, no aparece en la URL y se utiliza para enviar datos de formularios. Sin embargo, POST no hace que los datos sean seguros por sí mismo; requiere validación estricta en el servidor.
2. **Validación en cliente vs Validación en servidor**:
   - Los atributos HTML (`required`, `type="number"`) ayudan a la experiencia de usuario, pero pueden ser esquivados fácilmente desactivando JavaScript o usando herramientas como `curl` o Postman. **Toda validación de negocio y seguridad debe repetirse obligatoriamente en PHP en el servidor**.
3. **Uso de `filter_var` frente a casting directo `(int)'abc'`**:
   - Hacer `(int)'abc'` convierte la cadena silenciosamente al número `0`, enmascarando el error del usuario.
   - `filter_var('abc', FILTER_VALIDATE_INT)` devuelve exactamente `false`, lo que permite detectar que la entrada no era un número y mostrar un mensaje de error específico.
