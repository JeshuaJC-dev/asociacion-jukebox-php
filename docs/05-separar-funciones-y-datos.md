# Bloque 5: Separar funciones y datos

## 1. Encargo del cliente
El equipo de desarrollo necesita reutilizar la lógica de cálculo de duraciones legibles y la colección inicial de canciones en múltiples vistas del sistema sin duplicar definiciones ni mezclar presentación con lógica de negocio.

## 2. Archivos creados / modificados
- `src/lib/canciones.php`: Biblioteca de funciones puras (`duracionLegible(int $total): string`).
- `src/lib/catalogo-inicial.php`: Fuente de datos desacoplada que retorna el array de canciones inicial.
- `src/08-funciones.php`: Script de prueba unitaria de la función modular utilizando `require_once`.
- `src/07-catalogo.php`: Refactorizado para cargar los datos mediante `require` y formatear duraciones con `duracionLegible()`.
- `docs/05-separar-funciones-y-datos.md`: Documentación del bloque y análisis de dependencias.

## 3. Arquitectura modular de dependencias

```
src/
├── lib/
│   ├── canciones.php          (Definición de funciones del dominio)
│   └── catalogo-inicial.php   (Array estructurado de datos)
├── 07-catalogo.php            (Requiere lib/canciones.php y lib/catalogo-inicial.php)
└── 08-funciones.php           (Requiere lib/canciones.php para pruebas)
```

## 4. Conceptos clave para la defensa ante el profesor
1. **Diferencia entre `require`, `require_once`, `include` e `include_once`**:
   - `require`: Si el archivo no existe, detiene la ejecución inmediatamente con un **Fatal Error** (`E_COMPILE_ERROR`).
   - `include`: Si el archivo no existe, emite un aviso (**Warning**) pero continúa ejecutando el resto de la página.
   - `require_once`: Igual que `require`, pero comprueba si el archivo ya fue cargado previamente en la petición actual. Esto evita errores fatales por redefinición de funciones (`Cannot redeclare function duracionLegible()`).
2. **Definición, llamada y retorno**:
   - **Definición**: `function duracionLegible(int $total): string { ... return ...; }` en `src/lib/canciones.php`.
   - **Llamada**: `$prueba = duracionLegible(185);` en `src/08-funciones.php`.
   - **Retorno**: La función devuelve la cadena calculada sin imprimir nada directamente con `echo`, permitiendo que el consumidor decida cómo y dónde mostrarla o escaparla.
3. **¿Por qué `php -l` acepta un archivo aunque la ruta del `require` no exista?**:
   - `php -l` es un análisis puramente léxico y sintáctico (tiempo de compilación). No ejecuta el código ni resuelve rutas dinámicas en el sistema de archivos; sólo comprueba que la estructura del lenguaje sea válida. El fallo ocurre en tiempo de ejecución al intentar resolver el archivo.
