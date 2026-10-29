<?php
// Duración total en segundos (prueba con 0, 59, 60 y 185)
$duration = 185;

// intdiv calcula el cociente entero (cuántos minutos completos caben)
$minutes = intdiv($duration, 60);

// % (módulo) calcula los segundos restantes que no llegan a formar otro minuto
$seconds = $duration % 60;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cálculo de duración</title>
</head>
<body>
    <h1>Cálculo de duración de una pista</h1>
    <p>Duración original: <strong><?= $duration ?></strong> segundos.</p>
    <p>Resultado calculado: <strong><?= $minutes ?></strong> minutos y <strong><?= $seconds ?></strong> segundos.</p>
</body>
</html>
