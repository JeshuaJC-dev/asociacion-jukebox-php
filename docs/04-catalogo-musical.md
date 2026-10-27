# Bloque 4: Construir el catálogo musical

## 1. Encargo del cliente
La asociación necesita evolucionar desde una única ficha de canción a un catálogo completo con múltiples canciones sin duplicar código HTML para cada una, manejando colecciones y estados vacíos.

## 2. Archivos creados / modificados
- `src/06-listas.php`: Ejercicios de iteración mediante bucles `for`, `while` y `foreach` diferenciando posición visual (humana) de índice base 0 del array.
- `src/07-catalogo.php`: Colección de canciones modelada como array de arrays asociativos (`id`, `title`, `artist`, `category`, `duration`, `src`), plantilla reutilizable con `foreach` y tratamiento de catálogo vacío (`empty($songs)`).
- `docs/04-catalogo-musical.md`: Documentación técnica y justificación de arquitectura de datos.

## 3. Relación de presentación vs datos

```
[ Array en memoria ($songs) ]
  ├── [0] => id: 1, title: 'Sesión de prueba'    ───► Vuelta 1 del foreach ───► <article> Ficha 1 </article>
  ├── [1] => id: 2, title: 'Riff del amanecer'   ───► Vuelta 2 del foreach ───► <article> Ficha 2 </article>
  ├── [2] => id: 3, title: 'Viaje interestelar'   ───► Vuelta 3 del foreach ───► <article> Ficha 3 </article>
  └── [3] => id: 4, title: 'Noche sintetizadores'───► Vuelta 4 del foreach ───► <article> Ficha 4 </article>
```

## 4. Conceptos clave para la defensa ante el profesor
1. **Diferencia entre ID y posición/índice del array**:
   - La **posición** (`0, 1, 2...`) es la ubicación interna en memoria. Cambia si se eliminan elementos precedentes.
   - El **`id`** es el identificador único del recurso en el dominio. Permanece inmutable durante todo el ciclo de vida de la canción.
2. **Escalabilidad de la plantilla**:
   - Añadir una nueva canción sólo requiere añadir un elemento al array de datos; el bloque `<article>` del HTML no se modifica ni se duplica.
3. **Control del estado vacío**:
   - Si `$songs = []`, la condición `empty($songs)` muestra el mensaje amigable «*Todavía no hay canciones*» en lugar de generar errores de bucle o dejar la pantalla en blanco.
