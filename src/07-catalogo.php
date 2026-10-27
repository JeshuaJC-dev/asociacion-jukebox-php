<?php
// Colección de canciones (array de arrays asociativos)
$songs = [
    [
        'id' => 1,
        'title' => 'Sesión de prueba',
        'artist' => 'Grupo del aula',
        'category' => 'electronica',
        'duration' => 185,
        'src' => 'audio/demo-01.mp3',
    ],
    [
        'id' => 2,
        'title' => 'Riff del amanecer',
        'artist' => 'Los Rockeros',
        'category' => 'rock',
        'duration' => 230,
        'src' => 'audio/demo-02.mp3',
    ],
    [
        'id' => 3,
        'title' => 'Viaje interestelar',
        'artist' => 'Orquesta Sintética',
        'category' => 'bandas-sonoras',
        'duration' => 295,
        'src' => 'audio/demo-01.mp3',
    ],
    [
        'id' => 4,
        'title' => 'Noche de sintetizadores',
        'artist' => 'Beat Maker',
        'category' => 'electronica',
        'duration' => 140,
        'src' => 'audio/demo-02.mp3',
    ],
];

// Prueba de catálogo vacío: descomentar la siguiente línea para comprobar el caso límite:
// $songs = [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Catálogo musical - Jukebox</title>
</head>
<body>
    <h1>Catálogo de canciones de la asociación</h1>

    <?php if (empty($songs)): ?>
        <p><em>Todavía no hay canciones.</em></p>
    <?php else: ?>
        <p>Total de canciones disponibles: <strong><?= count($songs) ?></strong></p>
        <section>
            <?php foreach ($songs as $song): ?>
                <article style="border: 1px solid #ccc; margin-bottom: 15px; padding: 10px;">
                    <h2><?= htmlspecialchars($song['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <p><strong>Artista:</strong> <?= htmlspecialchars($song['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><strong>Categoría:</strong> <?= htmlspecialchars($song['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><strong>Duración:</strong> <?= (int)$song['duration'] ?> segundos</p>
                    <p><small>ID único: <?= (int)$song['id'] ?> | Archivo: <?= htmlspecialchars($song['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <p><a href="02-portada.php">Volver a la portada</a></p>
</body>
</html>
