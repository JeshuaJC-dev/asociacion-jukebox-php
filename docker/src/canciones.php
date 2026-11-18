<?php
require_once __DIR__ . '/lib/acceso.php';
require_once __DIR__ . '/lib/canciones.php';
require_once __DIR__ . '/lib/almacen-json.php';

$error = null;
$songs = [];

try {
    $songs = leerJson(RUTA_CANCIONES);
} catch (Exception $e) {
    $error = 'No se pudo cargar el catálogo de canciones.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gestión del Catálogo - Jukebox</title>
    <style>
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; }
        .actions a, .actions button { margin-right: 5px; }
        .btn-new { display: inline-block; background: #5cb85c; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; margin-bottom: 15px; }
        .danger-btn { background: #d9534f; color: white; border: none; padding: 5px 10px; cursor: pointer; border-radius: 3px; }
    </style>
</head>
<body>
    <header>
        <h1>Administración del Catálogo Musical</h1>
        <p>Usuario activo: <strong><?= htmlspecialchars($_SESSION['alias'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong> | <a href="home.php">Ir a la Home</a> | <a href="canciones-ajax.php" style="color: #198754; font-weight: bold;">⚡ Ir a Gestión AJAX</a></p>
    </header>

    <main>
        <p><a href="cancion-nueva.php" class="btn-new">+ Añadir nueva canción</a></p>

        <?php if ($error !== null): ?>
            <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php elseif (empty($songs)): ?>
            <p><em>Todavía no hay canciones registradas en el catálogo.</em></p>
        <?php else: ?>
            <p>Total de canciones en el catálogo: <strong><?= count($songs) ?></strong></p>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Artista</th>
                        <th>Categoría</th>
                        <th>Duración</th>
                        <th>Archivo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($songs as $song): ?>
                        <tr>
                            <td><?= (int)$song['id'] ?></td>
                            <td><?= htmlspecialchars($song['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($song['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($song['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(duracionLegible($song['duration']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><code><?= htmlspecialchars($song['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></td>
                            <td class="actions">
                                <a href="cancion-editar.php?id=<?= (int)$song['id'] ?>">Editar</a> |
                                <a href="cancion-eliminar.php?id=<?= (int)$song['id'] ?>" style="color: #d9534f;">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
