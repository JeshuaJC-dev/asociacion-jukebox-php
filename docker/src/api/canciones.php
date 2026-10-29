<?php
// Endpoint API JSON para el reproductor Jukebox

require_once __DIR__ . '/../lib/sesion.php';
require_once __DIR__ . '/../lib/almacen-json.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Control de acceso: Si falta sesión, devolvemos 401 Unauthorized en JSON puro
// (Nunca redirigir con HTML a un fetch que espera JSON)
if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        'error' => 'No autorizado',
        'message' => 'Se requiere una sesión activa para acceder al catálogo musical.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Leer canciones con bloqueo compartido (LOCK_SH)
try {
    $songs = leerJson(RUTA_CANCIONES);

    // Devolvemos la lista directa de canciones (sin envolver en clave songs)
    // para que el cliente acceda a songs[i].src directamente
    echo json_encode($songs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error interno',
        'message' => 'No se pudieron recuperar las canciones del almacén.'
    ], JSON_UNESCAPED_UNICODE);
}
