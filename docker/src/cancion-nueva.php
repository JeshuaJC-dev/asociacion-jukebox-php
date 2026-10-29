<?php
require_once __DIR__ . '/lib/acceso.php';
require_once __DIR__ . '/lib/almacen-json.php';
require_once __DIR__ . '/lib/canciones.php';

$allowedCategories = ['electronica', 'rock', 'bandas-sonoras'];
$allowedAudios = ['audio/demo-01.mp3', 'audio/demo-02.mp3'];

$errors = [];
$title = '';
$artist = '';
$category = '';
$duration = '';
$src = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    // Validar Título
    $rawTitle = $_POST['title'] ?? '';
    if (!is_string($rawTitle) || trim($rawTitle) === '') {
        $errors['title'] = 'El título es obligatorio.';
    } elseif (mb_strlen(trim($rawTitle), 'UTF-8') > 80) {
        $errors['title'] = 'El título no puede superar los 80 caracteres.';
    } else {
        $title = trim($rawTitle);
    }

    // Validar Artista
    $rawArtist = $_POST['artist'] ?? '';
    if (!is_string($rawArtist) || trim($rawArtist) === '') {
        $errors['artist'] = 'El artista es obligatorio.';
    } elseif (mb_strlen(trim($rawArtist), 'UTF-8') > 80) {
        $errors['artist'] = 'El artista no puede superar los 80 caracteres.';
    } else {
        $artist = trim($rawArtist);
    }

    // Validar Categoría
    $rawCategory = $_POST['category'] ?? '';
    if (!is_string($rawCategory) || !in_array($rawCategory, $allowedCategories, true)) {
        $errors['category'] = 'Selecciona una categoría válida.';
    } else {
        $category = $rawCategory;
    }

    // Validar Duración
    $rawDuration = $_POST['duration'] ?? '';
    if (!is_string($rawDuration) || $rawDuration === '') {
        $errors['duration'] = 'La duración es obligatoria.';
    } else {
        $validDuration = filter_var($rawDuration, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1800]
        ]);
        if ($validDuration === false) {
            $errors['duration'] = 'La duración debe ser un entero entre 1 y 1800 segundos.';
        } else {
            $duration = $validDuration;
        }
    }

    // Validar Archivo de audio
    $rawSrc = $_POST['src'] ?? '';
    if (!is_string($rawSrc) || !in_array($rawSrc, $allowedAudios, true)) {
        $errors['src'] = 'Selecciona un archivo de audio admitido.';
    } else {
        $src = $rawSrc;
    }

    if (empty($errors)) {
        try {
            // Guardar bajo bloqueo exclusivo en canciones.json
            actualizarJson(RUTA_CANCIONES, function (array $canciones) use ($title, $artist, $category, $duration, $src) {
                // Calcular el nuevo ID: max(id) + 1 (o 1 si está vacío)
                $maxId = 0;
                foreach ($canciones as $c) {
                    if (isset($c['id']) && (int)$c['id'] > $maxId) {
                        $maxId = (int)$c['id'];
                    }
                }
                $newId = $maxId + 1;

                $canciones[] = [
                    'id' => $newId,
                    'title' => $title,
                    'artist' => $artist,
                    'category' => $category,
                    'duration' => $duration,
                    'src' => $src
                ];

                return $canciones;
            });

            // Redirección POST-Redirect-GET con 303
            header('Location: canciones.php', true, 303);
            exit;
        } catch (Exception $e) {
            $errors['general'] = 'Error al guardar la canción en el archivo JSON.';
        }
    }

    if (!empty($errors)) {
        http_response_code(400);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Añadir Canción - Jukebox</title>
    <style>
        .error { color: #d9534f; font-size: 0.9em; margin-left: 10px; }
        .form-group { margin-bottom: 15px; }
        label { display: inline-block; width: 160px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Añadir nueva canción al catálogo</h1>

    <?php if (isset($errors['general'])): ?>
        <p class="error"><strong><?= htmlspecialchars($errors['general'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
    <?php endif; ?>

    <form method="post" action="cancion-nueva.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

        <div class="form-group">
            <label for="title">Título:</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php if (isset($errors['title'])): ?>
                <span class="error"><?= htmlspecialchars($errors['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="artist">Artista:</label>
            <input type="text" id="artist" name="artist" value="<?= htmlspecialchars($artist, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php if (isset($errors['artist'])): ?>
                <span class="error"><?= htmlspecialchars($errors['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="category">Categoría:</label>
            <select id="category" name="category">
                <option value="">-- Seleccionar --</option>
                <?php foreach ($allowedCategories as $cat): ?>
                    <option value="<?= $cat ?>" <?= ($category === $cat) ? 'selected' : '' ?>>
                        <?= ucfirst($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?>
                <span class="error"><?= htmlspecialchars($errors['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="duration">Duración (segundos):</label>
            <input type="text" id="duration" name="duration" value="<?= htmlspecialchars((string)$duration, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <small>(1 a 1800)</small>
            <?php if (isset($errors['duration'])): ?>
                <span class="error"><?= htmlspecialchars($errors['duration'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="src">Archivo de audio:</label>
            <select id="src" name="src">
                <option value="">-- Seleccionar audio --</option>
                <?php foreach ($allowedAudios as $aud): ?>
                    <option value="<?= $aud ?>" <?= ($src === $aud) ? 'selected' : '' ?>>
                        <?= $aud ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['src'])): ?>
                <span class="error"><?= htmlspecialchars($errors['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Guardar canción</button>
        <a href="canciones.php">Cancelar</a>
    </form>
</body>
</html>
