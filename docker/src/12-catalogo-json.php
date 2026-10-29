<?php
require_once __DIR__ . '/lib/canciones.php';
require_once __DIR__ . '/lib/almacen-json.php';

$error = null;
$songs = [];

try {
    // Leemos siempre desde la ruta fija del contenedor (/var/www/data/canciones.json)
    $songs = leerJson(RUTA_CANCIONES);
} catch (JsonException $e) {
    $error = 'Error crítico: El archivo de datos JSON está dañado o mal formado.';
} catch (RuntimeException $e) {
    $error = 'Error de lectura: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Catálogo desde JSON - Jukebox</title>
</head>
<body>
    <h1>Catálogo musical (Fuente: canciones.json)</h1>

    <?php if ($error !== null): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; margin-bottom: 20px;">
            <strong><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
            <p>Se ha protegido el archivo original sin sobreescribir datos vacíos.</p>
        </div>
    <?php elseif (empty($songs)): ?>
        <p><em>Todavía no hay canciones.</em></p>
    <?php else: ?>
        <p>Canciones cargadas desde JSON: <strong><?= count($songs) ?></strong></p>
        <section>
            <?php foreach ($songs as $song): ?>
                <article style="border: 1px solid #ccc; margin-bottom: 15px; padding: 10px;">
                    <h2><?= htmlspecialchars($song['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <p><strong>Artista:</strong> <?= htmlspecialchars($song['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><strong>Categoría:</strong> <?= htmlspecialchars($song['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><strong>Duración:</strong> <?= htmlspecialchars(duracionLegible($song['duration']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><small>ID único: <?= (int)$song['id'] ?> | Audio: <?= htmlspecialchars($song['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <p><a href="07-catalogo.php">Ver catálogo PHP en memoria</a></p>
</body>
</html>
