<?php
require_once __DIR__ . '/lib/canciones.php';

$allowedCategories = ['electronica', 'rock', 'bandas-sonoras'];
$allowedAudios = ['audio/demo-01.mp3', 'audio/demo-02.mp3'];

$errors = [];
$preview = null;

// Valores iniciales
$title = '';
$artist = '';
$category = '';
$duration = '';
$src = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validar Title
    $rawTitle = $_POST['title'] ?? '';
    if (!is_string($rawTitle) || trim($rawTitle) === '') {
        $errors['title'] = 'El título es obligatorio.';
    } elseif (mb_strlen(trim($rawTitle)) > 80) {
        $errors['title'] = 'El título no puede superar los 80 caracteres.';
    } else {
        $title = trim($rawTitle);
    }

    // 2. Validar Artist
    $rawArtist = $_POST['artist'] ?? '';
    if (!is_string($rawArtist) || trim($rawArtist) === '') {
        $errors['artist'] = 'El artista es obligatorio.';
    } elseif (mb_strlen(trim($rawArtist)) > 80) {
        $errors['artist'] = 'El artista no puede superar los 80 caracteres.';
    } else {
        $artist = trim($rawArtist);
    }

    // 3. Validar Category
    $rawCategory = $_POST['category'] ?? '';
    if (!is_string($rawCategory) || !in_array($rawCategory, $allowedCategories, true)) {
        $errors['category'] = 'Selecciona una categoría válida.';
    } else {
        $category = $rawCategory;
    }

    // 4. Validar Duration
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

    // 5. Validar Src (Audio permitido)
    $rawSrc = $_POST['src'] ?? '';
    if (!is_string($rawSrc) || !in_array($rawSrc, $allowedAudios, true)) {
        $errors['src'] = 'Selecciona un archivo de audio admitido.';
    } else {
        $src = $rawSrc;
    }

    // Si hay errores, respondemos 400 Bad Request
    if (!empty($errors)) {
        http_response_code(400);
    } else {
        // Todo válido: preparamos la vista previa
        $preview = [
            'title' => $title,
            'artist' => $artist,
            'category' => $category,
            'duration' => $duration,
            'src' => $src,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Formulario de canción - Jukebox</title>
    <style>
        .error { color: #d9534f; font-size: 0.9em; margin-left: 10px; }
        .preview-box { border: 2px dashed #0275d8; background: #f7faff; padding: 15px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: inline-block; width: 140px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Nueva canción (Vista previa)</h1>

    <?php if ($preview !== null): ?>
        <div class="preview-box">
            <h2>Vista previa, canción no guardada</h2>
            <p><strong>Título:</strong> <?= htmlspecialchars($preview['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p><strong>Artista:</strong> <?= htmlspecialchars($preview['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p><strong>Categoría:</strong> <?= htmlspecialchars($preview['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p><strong>Duración:</strong> <?= htmlspecialchars(duracionLegible($preview['duration']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= $preview['duration'] ?> s)</p>
            <p><strong>Archivo de audio:</strong> <code><?= htmlspecialchars($preview['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></p>
            <p><em>(El catálogo aún no se ha modificado; este paso valida los datos antes de persistir).</em></p>
        </div>
    <?php endif; ?>

    <form method="post" action="10-formulario.php">
        <div class="form-group">
            <label for="title">Título:</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars((string)($title !== '' ? $title : ($_POST['title'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php if (isset($errors['title'])): ?>
                <span class="error"><?= htmlspecialchars($errors['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="artist">Artista:</label>
            <input type="text" id="artist" name="artist" value="<?= htmlspecialchars((string)($artist !== '' ? $artist : ($_POST['artist'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php if (isset($errors['artist'])): ?>
                <span class="error"><?= htmlspecialchars($errors['artist'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="category">Categoría:</label>
            <select id="category" name="category">
                <option value="">-- Seleccionar --</option>
                <?php foreach ($allowedCategories as $cat): ?>
                    <option value="<?= $cat ?>" <?= ((string)($_POST['category'] ?? '') === $cat) ? 'selected' : '' ?>>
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
            <input type="text" id="duration" name="duration" value="<?= htmlspecialchars((string)($_POST['duration'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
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
                    <option value="<?= $aud ?>" <?= ((string)($_POST['src'] ?? '') === $aud) ? 'selected' : '' ?>>
                        <?= $aud ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['src'])): ?>
                <span class="error"><?= htmlspecialchars($errors['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Previsualizar canción</button>
    </form>

    <p><a href="07-catalogo.php">Volver al catálogo</a></p>
</body>
</html>
