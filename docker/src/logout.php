<?php
require_once __DIR__ . '/lib/sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Rechaza intentos de cerrar sesión por GET con 405
    http_response_code(405);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>405</title></head>';
    echo '<body><h1>405 Método no permitido</h1><p>El cierre de sesión debe realizarse por POST.</p></body></html>';
    exit;
}

verificarCsrf();

// 1. Vaciar el array de sesión en memoria
$_SESSION = [];

// 2. Destruir la cookie en el navegador con los mismos parámetros
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'] ?? '',
        $params['secure'] ?? false,
        $params['httponly'] ?? true
    );
}

// 3. Destruir la sesión en el servidor
session_destroy();

// 4. Redirigir a login
header('Location: login.php', true, 303);
exit;
