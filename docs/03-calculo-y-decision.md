# Bloque 3: Calcular y decidir sobre una canción

## 1. Encargo del cliente
El cliente necesita presentar la duración de las canciones en un formato legible para las personas (minutos y segundos a partir de segundos enteros) y clasificarlas automáticamente según su duración para destacar canciones cortas frente a largas.

## 2. Archivos creados / modificados
- `src/04-duracion.php`: Cálculo matemático de minutos completos con `intdiv($duration, 60)` y segundos restantes con `$duration % 60`.
- `src/05-estado-cancion.php`: Estructura condicional (`if`, `elseif`, `else`) con llaves obligatorias para clasificar pistas según los umbrales del cliente y comparación estricta de tipos.
- `docs/03-calculo-y-decision.md`: Documentación técnica, tabla de pruebas de valores frontera y diagrama de decisiones.

## 3. Diagrama de flujo de decisión

```
        ┌─────────────────────────┐
        │   $duration (segundos)  │
        └────────────┬────────────┘
                     │
             ¿$duration === 0?
             ├─────────────► SÍ ───► "Sin duración"
             │ NO
             ▼
   ¿$duration > 0 && <= 240?
             ├─────────────► SÍ ───► "Hasta cuatro minutos"
             │ NO
             ▼
      ¿$duration > 240?
             └─────────────► SÍ ───► "Más de cuatro minutos"
```

## 4. Tabla de comprobación de valores frontera (Límites de duración)

| Duración ($duration) | intdiv(d, 60) | d % 60 | Texto resultante / Estado obtenido | Clasificación esperada | Justificación técnica |
| :---: | :---: | :---: | :--- | :--- | :--- |
| **0** | 0 | 0 | 0 min y 0 s / «Sin duración» | Caso base nulo | Evalúa `$duration === 0`. Evita divisiones innecesarias o mensajes erróneos. |
| **1** | 0 | 1 | 0 min y 1 s / «Hasta cuatro minutos» | Límite inferior corto | Primera duración válida mayor que cero. Entra en el rango `1..240`. |
| **59** | 0 | 59 | 0 min y 59 s / «Hasta cuatro minutos» | Último segundo antes de minuto | Comprueba que el cociente no redondea hacia arriba (`intdiv` trunca). |
| **60** | 1 | 0 | 1 min y 0 s / «Hasta cuatro minutos» | Minuto exacto | Cociente exacto con resto 0. |
| **185** | 3 | 5 | 3 min y 5 s / «Hasta cuatro minutos» | Caso general | $3 \times 60 + 5 = 185$. Demuestra consistencia de la descomposición. |
| **239** | 3 | 59 | 3 min y 59 s / «Hasta cuatro minutos» | Límite previo al corte | Sigue perteneciendo a la rama `elseif ($duration <= 240)`. |
| **240** | 4 | 0 | 4 min y 0 s / «Hasta cuatro minutos» | **Límite frontera exacto** | 240 segundos son exactamente 4 minutos. Condición `<= 240` se cumple (true). |
| **241** | 4 | 1 | 4 min y 1 s / «Más de cuatro minutos» | **Frontera superada** | 240 + 1 s. La condición `<= 240` es false, cae en la rama `else`. |

## 5. Conceptos clave para la defensa ante el profesor
1. **Asignación (`=`) vs Comparación estricta (`===`)**:
   - `$duration = 240` asigna el valor 240 a la variable.
   - `$duration === 240` evalúa si el valor es 240 y si su tipo es entero (`int`).
   - `0 === '0'` evalúa a **`false`** porque uno es `int` y el otro es `string`. El uso de `===` previene conversiones implícitas que pueden provocar fallos de seguridad en validaciones.
2. **Por qué no convertir la duración a texto**:
   - Si la duración se convirtiera a cadena para buscar palabras o caracteres, se perdería la capacidad de ordenación numérica y se introducirían errores al comparar valores como `'240' < '30'` (que en comparación lexicográfica de texto daría true erróneamente).
