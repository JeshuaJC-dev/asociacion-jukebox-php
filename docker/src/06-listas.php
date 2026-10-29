<?php
// Títulos de ejemplo para probar arrays indexados
$titulos = ['Sintetizador inicial', 'Guitarra distorsionada', 'Banda sonora épica'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Pruebas de bucles - Listas</title>
</head>
<body>
    <h1>Recorrido con bucles en PHP</h1>

    <h2>1. Lista con bucle FOR (posiciones del 1 al 4)</h2>
    <ul>
        <?php
        for ($i = 1; $i <= 4; $i++) {
            echo "<li>Posición: {$i} (contador: \$i = {$i})</li>";
        }
        ?>
    </ul>

    <h2>2. Lista con bucle WHILE (posiciones del 1 al 4)</h2>
    <ul>
        <?php
        $j = 1;
        while ($j <= 4) {
            echo "<li>Posición: {$j} (contador: \$j = {$j})</li>";
            $j++;
        }
        ?>
    </ul>

    <h2>3. Recorrido con bucle FOREACH (Array indexado)</h2>
    <ol>
        <?php foreach ($titulos as $indice => $titulo): ?>
            <li>
                Elemento: <?= htmlspecialchars($titulo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                <small>(Índice interno en el array: <?= $indice ?>)</small>
            </li>
        <?php endforeach; ?>
    </ol>
</body>
</html>
