<?php
require_once __DIR__ . '/lib/canciones.php';
$songs = require __DIR__ . '/lib/catalogo-inicial.php';

// Categorías permitidas (lista blanca)
$allowed = ['todas', 'electronica', 'rock', 'bandas-sonoras'];

// 1. Obtener y validar el parámetro 'category'
$rawCategory = $_GET['category'] ?? 'todas';

// Si no es un string (por ejemplo, si nos envían un array como ?category[]=rock)
// o si es una categoría desconocida no permitida: respondemos con error 400 Bad Request
if (!is_string($rawCategory) || !in_array($rawCategory, $allowed, true)) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Error</title></head><body>';
    echo '<h1>Error 400: Categoría no válida</h1>';
    echo '<p>La categoría solicitada no está reconocida en el sistema.</p>';
    echo '<p><a href="09-filtro.php">Volver al catálogo completo</a></p>';
    echo '</body></html>';
    exit;
}

$category = $rawCategory;

// 2. Filtrar la colección en memoria (los datos originales no se tocan)
if ($category === 'todas') {
    $filteredSongs = $songs;
} else {
    $filteredSongs = array_filter($songs, function ($song) use ($category) {
        return $song['category'] === $category;
    });
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Filtro de catálogo por categoría</title>
</head>
<body>
    <h1>Catálogo filtrado por categoría</h1>

    <nav style="margin-bottom: 20px;">
        <strong>Filtrar por:</strong>
        <a href="09-filtro.php?category=todas">Todas</a> |
        <a href="09-filtro.php?category=electronica">Electrónica</a> |
        <a href="09-filtro.php?category=rock">Rock</a> |
        <a href="09-filtro.php?category=bandas-sonoras">Bandas Sonoras</a>
    </nav>

    <p>Categoría activa: <strong><?= htmlspecialchars($category, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>

    <?php if (empty($filteredSongs)): ?>
        <p><em>No hay canciones en esta categoría.</em></p>
    <?php else: ?>
        <p>Canciones encontradas: <strong><?= count($filteredSongs) ?></strong></p>
        <section>
            <?php foreach ($filteredSongs as $song): ?>
                <article style="border: 1px solid #ccc; margin-bottom: 15px; padding: 10px;">
                    <h2><?= htmlspecialchars($song['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <p><strong>Artista:</strong> <?= htmlspecialchars($song['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><strong>Categoría:</strong> <?= htmlspecialchars($song['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p><strong>Duración:</strong> <?= htmlspecialchars(duracionLegible($song['duration']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <p><a href="07-catalogo.php">Ver catálogo general</a></p>
</body>
</html>
