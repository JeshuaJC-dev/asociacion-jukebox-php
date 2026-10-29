<?php
// Carga la biblioteca de funciones y la colección de datos iniciales
require_once __DIR__ . '/lib/canciones.php';
$songs = require __DIR__ . '/lib/catalogo-inicial.php';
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
                    <p><strong>Duración:</strong> <?= htmlspecialchars(duracionLegible($song['duration']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><small>ID único: <?= (int)$song['id'] ?> | Archivo: <?= htmlspecialchars($song['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <p><a href="02-portada.php">Volver a la portada</a></p>
</body>
</html>
