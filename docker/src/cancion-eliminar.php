<?php
require_once __DIR__ . '/lib/acceso.php';
require_once __DIR__ . '/lib/almacen-json.php';

// 1. Obtener y validar el ID
$rawId = $_REQUEST['id'] ?? null;
if (!is_numeric($rawId) || (int)$rawId <= 0) {
    http_response_code(400);
    exit('Error 400: Identificador no válido.');
}
$id = (int)$rawId;

// 2. Verificar existencia de la canción
$canciones = leerJson(RUTA_CANCIONES);
$cancionActual = null;
foreach ($canciones as $c) {
    if ((int)$c['id'] === $id) {
        $cancionActual = $c;
        break;
    }
}

if ($cancionActual === null) {
    http_response_code(404);
    exit('Error 404: La canción no existe en el catálogo.');
}

// 3. Procesar eliminación (ÚNICAMENTE si el método es POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    try {
        actualizarJson(RUTA_CANCIONES, function (array $canciones) use ($id) {
            $encontrada = false;
            foreach ($canciones as $pos => $c) {
                if ((int)$c['id'] === $id) {
                    // Quitamos el elemento del array
                    unset($canciones[$pos]);
                    $encontrada = true;
                    break;
                }
            }

            if (!$encontrada) {
                throw new RuntimeException("La canción con ID {$id} no existe.");
            }

            // CRÍTICO PARA EL EXAMEN: array_values reconstruye índices consecutivos (0, 1, 2...)
            // para que json_encode serialice una lista JSON ([]) y no un objeto ({})
            return array_values($canciones);
        });

        // NOTA DE SEGURIDAD: Nunca usamos unlink($cancionActual['src']) porque los audios
        // son recursos compartidos reutilizables, sólo borramos la ficha.
        header('Location: canciones.php', true, 303);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        exit('Error interno al eliminar la canción: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Confirmar Eliminación - Jukebox</title>
</head>
<body>
    <h1>Confirmar eliminación de canción</h1>
    <p>¿Estás seguro/a de que deseas eliminar la canción <strong>"<?= htmlspecialchars($cancionActual['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"</strong> (ID: <?= $id ?>)?</p>
    <p><em>Esta acción borrará la ficha del catálogo, pero no eliminará el archivo de audio.</em></p>

    <!-- La eliminación se ejecuta EXCLUSIVAMENTE mediante un formulario POST -->
    <form method="post" action="cancion-eliminar.php?id=<?= $id ?>">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" style="background: #d9534f; color: white; border: none; padding: 8px 14px; cursor: pointer;">Sí, eliminar definitivamente</button>
        <a href="canciones.php" style="margin-left: 10px;">Cancelar</a>
    </form>
</body>
</html>
