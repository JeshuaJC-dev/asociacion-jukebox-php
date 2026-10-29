<?php
// Constante de la aplicación (no se reasigna)
const APP_NAME = 'Jukebox de la asociación';

// Variables con distintos tipos de datos primitivos
$title = '<b>Demo</b>';     // String (texto ficticio con etiquetas HTML para probar escape)
$artist = 'Grupo del aula';   // String
$duration = 185;              // Integer (segundos enteros)
$volume = 0.5;                // Float (decimal)
$available = true;            // Boolean (booleano)
$src = 'audio/demo-01.mp3';   // String (ruta web relativa, NO ruta local C:\)

// Escapado seguro para HTML
$safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeArtist = htmlspecialchars($artist, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars(APP_NAME, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
</head>
<body>
    <header>
        <p><small><?= htmlspecialchars(APP_NAME, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></p>
        <h1>Canción destacada: <?= $safeTitle ?></h1>
    </header>

    <main>
        <p>Estás escuchando la pista titulada "<?= $safeTitle ?>" interpretada por <strong><?= $safeArtist ?></strong>.</p>
        <p>Duración en segundos: <?= $duration ?> s.</p>
    </main>

    <nav>
        <p><a href="02-portada.php">Volver a la portada</a></p>
    </nav>
</body>
</html>
