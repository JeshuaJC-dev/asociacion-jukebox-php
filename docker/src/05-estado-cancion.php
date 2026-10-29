<?php
// Cambia este valor para probar: 0, 1, 239, 240, 241
$duration = 240;

// Determinamos el estado según las reglas del cliente
if ($duration === 0) {
    $estado = 'Sin duración';
} elseif ($duration > 0 && $duration <= 240) {
    $estado = 'Hasta cuatro minutos';
} else {
    $estado = 'Más de cuatro minutos';
}

// Comprobación adicional de tipos para el informe
$comparacionEstricta = (0 === '0'); // false: mismo valor aparente, distinto tipo (int vs string)
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Estado de la canción</title>
</head>
<body>
    <h1>Clasificación de la canción</h1>
    <p>Duración evaluada: <strong><?= $duration ?></strong> segundos.</p>
    <p>Estado asignado: <strong>«<?= $estado ?>»</strong></p>

    <hr>
    <h2>Comprobación de tipos (para la defensa ante el profesor)</h2>
    <p>¿Es <code>0 === '0'</code> idéntico?: <strong><?= $comparacionEstricta ? 'Sí' : 'No (falso)' ?></strong></p>
    <p><em>Explicación: <code>0</code> es de tipo entero (int) y <code>'0'</code> es texto (string). El operador <code>===</code> exige que coincidan tanto el valor como el tipo.</em></p>
</body>
</html>
