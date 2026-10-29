<?php
// Configuración centralizada de sesiones y protección CSRF

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_name('JUKEBOXSESSID');

    // Configuración de la cookie de sesión
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false // false para entorno HTTP de desarrollo local
    ]);

    session_start();
}

// Generación del token CSRF si no existe en la sesión
if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/**
 * Valida el token CSRF recibido en una petición POST.
 * Si no coincide o no es válido, responde con HTTP 403 Forbidden y aborta.
 */
function verificarCsrf(): void
{
    $tokenRecibido = $_POST['csrf'] ?? '';
    if (!is_string($tokenRecibido) || !hash_equals($_SESSION['csrf'], $tokenRecibido)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>403 Prohibido</title></head>';
        echo '<body><h1>Error 403: Token CSRF no válido</h1><p>La solicitud no proviene de un formulario autorizado.</p>';
        echo '<p><a href="login.php">Volver al inicio de sesión</a></p></body></html>';
        exit;
    }
}
