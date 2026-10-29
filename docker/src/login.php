<?php
require_once __DIR__ . '/lib/sesion.php';
require_once __DIR__ . '/lib/almacen-json.php';

$error = null;
$email = '';

// Si ya tiene sesión, va a la home directamente
if (!empty($_SESSION['usuario_id'])) {
    header('Location: home.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $rawEmail = $_POST['email'] ?? '';
    $rawPassword = $_POST['password'] ?? '';

    if (is_string($rawEmail) && is_string($rawPassword)) {
        $email = strtolower(trim($rawEmail));
        $password = $rawPassword;

        try {
            $usuarios = leerJson(RUTA_USUARIOS);
            $usuarioEncontrado = null;

            foreach ($usuarios as $u) {
                if (isset($u['email']) && strtolower($u['email']) === $email) {
                    $usuarioEncontrado = $u;
                    break;
                }
            }

            // Comprobación de credenciales con password_verify
            if ($usuarioEncontrado !== null && password_verify($password, $usuarioEncontrado['password_hash'])) {
                // Regenera el ID de sesión para prevenir Session Fixation
                session_regenerate_id(true);

                $_SESSION['usuario_id'] = $usuarioEncontrado['id'];
                $_SESSION['alias'] = $usuarioEncontrado['alias'];

                header('Location: home.php', true, 303);
                exit;
            } else {
                // Mensaje genérico para no filtrar si falló el correo o la clave
                $error = 'Credenciales no válidas.';
                http_response_code(400);
            }
        } catch (Exception $e) {
            $error = 'Error en el servidor al autenticar.';
            http_response_code(500);
        }
    } else {
        $error = 'Credenciales no válidas.';
        http_response_code(400);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Iniciar sesión - Jukebox</title>
    <style>
        .error { color: #d9534f; font-weight: bold; margin-bottom: 15px; }
        .success { color: #5cb85c; font-weight: bold; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        label { display: inline-block; width: 120px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Iniciar sesión en Jukebox</h1>

    <?php if (isset($_GET['registrado'])): ?>
        <p class="success">¡Cuenta creada correctamente! Ya puedes iniciar sesión.</p>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

        <div class="form-group">
            <label for="email">Correo:</label>
            <input type="text" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Contraseña:</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Entrar</button>
    </form>

    <p>¿No tienes cuenta? <a href="register.php">Regístrate aquí</a></p>
</body>
</html>
