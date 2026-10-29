<?php
// Middleware de verificación de autenticación para páginas privadas

require_once __DIR__ . '/sesion.php';

if (empty($_SESSION['usuario_id'])) {
    // Si no hay sesión activa, redirige inmediatamente al login
    header('Location: login.php', true, 303);
    exit;
}
