<?php
// Carga la función desde la biblioteca común
require_once __DIR__ . '/lib/canciones.php';

$prueba60 = duracionLegible(60);
$prueba185 = duracionLegible(185);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Prueba de funciones modulares</title>
</head>
<body>
    <h1>Función modular desde src/lib/canciones.php</h1>
    <p>Para 60 s: <strong><?= htmlspecialchars($prueba60, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
    <p>Para 185 s: <strong><?= htmlspecialchars($prueba185, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
</body>
</html>
