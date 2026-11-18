<?php
// Endpoint API REST para la gestión del catálogo mediante AJAX

require_once __DIR__ . '/../lib/sesion.php';
require_once __DIR__ . '/../lib/almacen-json.php';

/**
 * Emite una respuesta JSON unificada con el código HTTP correspondiente y finaliza.
 */
function responderJson(int $codigoHttp, array $cuerpo, array $headers = []): void
{
    http_response_code($codigoHttp);
    header('Content-Type: application/json; charset=utf-8');
    foreach ($headers as $h) {
        header($h);
    }
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

// 1. Control de acceso: La API responde siempre 401 JSON si no hay sesión (nunca redirige a HTML)
if (empty($_SESSION['usuario_id'])) {
    responderJson(401, [
        'ok' => false,
        'error' => 'Debes iniciar sesión para realizar esta operación.'
    ]);
}

// 2. Comprobar parámetro action
$rawAction = $_GET['action'] ?? 'list';
$accionesPermitidas = ['list', 'create', 'update', 'delete'];

if (!is_string($rawAction) || !in_array($rawAction, $accionesPermitidas, true)) {
    responderJson(400, [
        'ok' => false,
        'error' => 'Cuerpo JSON mal formado o acción no reconocida.'
    ]);
}

$action = $rawAction;
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$allowedCategories = ['electronica', 'rock', 'bandas-sonoras'];
$allowedAudios = ['audio/demo-01.mp3', 'audio/demo-02.mp3'];

// 3. Manejo de la acción: list (solo GET)
if ($action === 'list') {
    if ($metodo !== 'GET') {
        responderJson(405, [
            'ok' => false,
            'error' => 'Método no permitido para list.'
        ], ['Allow: GET']);
    }

    try {
        $canciones = leerJson(RUTA_CANCIONES);
        responderJson(200, [
            'ok' => true,
            'data' => array_values($canciones)
        ]);
    } catch (Exception $e) {
        responderJson(500, [
            'ok' => false,
            'error' => 'No se puede leer o guardar el catálogo.'
        ]);
    }
}

// 4. Para operaciones de modificación (create, update, delete) se exige POST
if ($metodo !== 'POST') {
    responderJson(405, [
        'ok' => false,
        'error' => 'Método HTTP no permitido para esta acción.'
    ], ['Allow: POST']);
}

// 5. Verificación de token CSRF para peticiones POST (enviado en cabecera X-CSRF-Token)
$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($tokenRecibido) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $tokenRecibido)) {
    responderJson(403, [
        'ok' => false,
        'error' => 'Token de seguridad CSRF ausente o no válido.'
    ]);
}

// 6. Verificación de Content-Type: application/json
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') === false) {
    responderJson(415, [
        'ok' => false,
        'error' => 'El cuerpo de la petición debe ser application/json.'
    ]);
}

// 7. Leer y decodificar el cuerpo JSON desde php://input
$cuerpo = file_get_contents('php://input');
if ($cuerpo === false || trim($cuerpo) === '') {
    responderJson(400, [
        'ok' => false,
        'error' => 'El cuerpo de la petición no contiene datos JSON.'
    ]);
}

try {
    $objeto = json_decode($cuerpo, false, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    responderJson(400, [
        'ok' => false,
        'error' => 'Cuerpo JSON mal formado o con sintaxis inválida.'
    ]);
}

if (!is_object($objeto)) {
    responderJson(400, [
        'ok' => false,
        'error' => 'El cuerpo de la petición debe ser un objeto JSON.'
    ]);
}

$datos = get_object_vars($objeto);

// ==========================================
// 8. ACCIÓN: create
// ==========================================
if ($action === 'create') {
    // Validación de campos
    $rawTitle = $datos['title'] ?? null;
    $rawArtist = $datos['artist'] ?? null;
    $rawCategory = $datos['category'] ?? null;
    $rawDuration = $datos['duration'] ?? null;
    $rawSrc = $datos['src'] ?? null;

    if (!is_string($rawTitle) || trim($rawTitle) === '') {
        responderJson(422, ['ok' => false, 'error' => 'El título es obligatorio y no puede estar vacío.']);
    }
    $title = trim($rawTitle);
    if (mb_strlen($title, 'UTF-8') > 80) {
        responderJson(422, ['ok' => false, 'error' => 'El título no puede superar los 80 caracteres.']);
    }

    if (!is_string($rawArtist) || trim($rawArtist) === '') {
        responderJson(422, ['ok' => false, 'error' => 'El artista es obligatorio y no puede estar vacío.']);
    }
    $artist = trim($rawArtist);
    if (mb_strlen($artist, 'UTF-8') > 80) {
        responderJson(422, ['ok' => false, 'error' => 'El artista no puede superar los 80 caracteres.']);
    }

    if (!is_string($rawCategory) || !in_array($rawCategory, $allowedCategories, true)) {
        responderJson(422, ['ok' => false, 'error' => 'La categoría seleccionada no es admitida.']);
    }
    $category = $rawCategory;

    if (!is_int($rawDuration) && (!is_numeric($rawDuration) || (int)$rawDuration != $rawDuration)) {
        responderJson(422, ['ok' => false, 'error' => 'La duración debe ser un número entero.']);
    }
    $duration = (int)$rawDuration;
    if ($duration < 1 || $duration > 1800) {
        responderJson(422, ['ok' => false, 'error' => 'La duración debe ser un entero entre 1 y 1800 segundos.']);
    }

    if (!is_string($rawSrc) || !in_array($rawSrc, $allowedAudios, true)) {
        responderJson(422, ['ok' => false, 'error' => 'El archivo de audio no pertenece a la lista autorizada.']);
    }
    $src = $rawSrc;

    try {
        $nuevasCanciones = actualizarJson(RUTA_CANCIONES, function (array $canciones) use ($title, $artist, $category, $duration, $src) {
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

            return array_values($canciones);
        });

        responderJson(201, [
            'ok' => true,
            'data' => array_values($nuevasCanciones)
        ]);
    } catch (Exception $e) {
        responderJson(500, ['ok' => false, 'error' => 'No se puede leer o guardar el catálogo.']);
    }
}

// ==========================================
// 9. ACCIÓN: update
// ==========================================
if ($action === 'update') {
    $rawId = $datos['id'] ?? null;
    if (!is_int($rawId) && (!is_numeric($rawId) || (int)$rawId != $rawId)) {
        responderJson(422, ['ok' => false, 'error' => 'El identificador de la canción debe ser un entero válido.']);
    }
    $id = (int)$rawId;
    if ($id <= 0) {
        responderJson(422, ['ok' => false, 'error' => 'El identificador de la canción debe ser positivo.']);
    }

    $rawTitle = $datos['title'] ?? null;
    $rawArtist = $datos['artist'] ?? null;
    $rawCategory = $datos['category'] ?? null;
    $rawDuration = $datos['duration'] ?? null;
    $rawSrc = $datos['src'] ?? null;

    if (!is_string($rawTitle) || trim($rawTitle) === '') {
        responderJson(422, ['ok' => false, 'error' => 'El título es obligatorio y no puede estar vacío.']);
    }
    $title = trim($rawTitle);
    if (mb_strlen($title, 'UTF-8') > 80) {
        responderJson(422, ['ok' => false, 'error' => 'El título no puede superar los 80 caracteres.']);
    }

    if (!is_string($rawArtist) || trim($rawArtist) === '') {
        responderJson(422, ['ok' => false, 'error' => 'El artista es obligatorio y no puede estar vacío.']);
    }
    $artist = trim($rawArtist);
    if (mb_strlen($artist, 'UTF-8') > 80) {
        responderJson(422, ['ok' => false, 'error' => 'El artista no puede superar los 80 caracteres.']);
    }

    if (!is_string($rawCategory) || !in_array($rawCategory, $allowedCategories, true)) {
        responderJson(422, ['ok' => false, 'error' => 'La categoría seleccionada no es admitida.']);
    }
    $category = $rawCategory;

    if (!is_int($rawDuration) && (!is_numeric($rawDuration) || (int)$rawDuration != $rawDuration)) {
        responderJson(422, ['ok' => false, 'error' => 'La duración debe ser un número entero.']);
    }
    $duration = (int)$rawDuration;
    if ($duration < 1 || $duration > 1800) {
        responderJson(422, ['ok' => false, 'error' => 'La duración debe ser un entero entre 1 y 1800 segundos.']);
    }

    if (!is_string($rawSrc) || !in_array($rawSrc, $allowedAudios, true)) {
        responderJson(422, ['ok' => false, 'error' => 'El archivo de audio no pertenece a la lista autorizada.']);
    }
    $src = $rawSrc;

    try {
        $encontrada = false;
        $nuevasCanciones = actualizarJson(RUTA_CANCIONES, function (array $canciones) use ($id, $title, $artist, $category, $duration, $src, &$encontrada) {
            foreach ($canciones as $pos => $c) {
                if (isset($c['id']) && (int)$c['id'] === $id) {
                    $canciones[$pos]['title'] = $title;
                    $canciones[$pos]['artist'] = $artist;
                    $canciones[$pos]['category'] = $category;
                    $canciones[$pos]['duration'] = $duration;
                    $canciones[$pos]['src'] = $src;
                    $encontrada = true;
                    break;
                }
            }

            if (!$encontrada) {
                // No modificamos nada
                return $canciones;
            }

            return array_values($canciones);
        });

        if (!$encontrada) {
            responderJson(404, ['ok' => false, 'error' => 'La canción solicitada no existe en el catálogo.']);
        }

        responderJson(200, [
            'ok' => true,
            'data' => array_values($nuevasCanciones)
        ]);
    } catch (Exception $e) {
        responderJson(500, ['ok' => false, 'error' => 'No se puede leer o guardar el catálogo.']);
    }
}

// ==========================================
// 10. ACCIÓN: delete
// ==========================================
if ($action === 'delete') {
    $rawId = $datos['id'] ?? null;
    if (!is_int($rawId) && (!is_numeric($rawId) || (int)$rawId != $rawId)) {
        responderJson(422, ['ok' => false, 'error' => 'El identificador de la canción debe ser un entero válido.']);
    }
    $id = (int)$rawId;
    if ($id <= 0) {
        responderJson(422, ['ok' => false, 'error' => 'El identificador de la canción debe ser positivo.']);
    }

    try {
        $encontrada = false;
        $nuevasCanciones = actualizarJson(RUTA_CANCIONES, function (array $canciones) use ($id, &$encontrada) {
            foreach ($canciones as $pos => $c) {
                if (isset($c['id']) && (int)$c['id'] === $id) {
                    unset($canciones[$pos]);
                    $encontrada = true;
                    break;
                }
            }

            if (!$encontrada) {
                return $canciones;
            }

            // CRÍTICO: array_values para mantener lista JSON indexada
            return array_values($canciones);
        });

        if (!$encontrada) {
            responderJson(404, ['ok' => false, 'error' => 'La canción solicitada no existe en el catálogo.']);
        }

        responderJson(200, [
            'ok' => true,
            'data' => array_values($nuevasCanciones)
        ]);
    } catch (Exception $e) {
        responderJson(500, ['ok' => false, 'error' => 'No se puede leer o guardar el catálogo.']);
    }
}
