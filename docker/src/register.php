<?php
require_once __DIR__ . '/lib/sesion.php';
require_once __DIR__ . '/lib/almacen-json.php';

$errors = [];
$alias = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validar token CSRF
    verificarCsrf();

    // 2. Validar Alias (2 a 30 caracteres)
    $rawAlias = $_POST['alias'] ?? '';
    if (!is_string($rawAlias) || trim($rawAlias) === '') {
        $errors['alias'] = 'El alias es obligatorio.';
    } else {
        $alias = trim($rawAlias);
        $lenAlias = mb_strlen($alias, 'UTF-8');
        if ($lenAlias < 2 || $lenAlias > 30) {
            $errors['alias'] = 'El alias debe tener entre 2 y 30 caracteres.';
        }
    }

    // 3. Validar Email
    $rawEmail = $_POST['email'] ?? '';
    if (!is_string($rawEmail) || trim($rawEmail) === '') {
        $errors['email'] = 'El correo electrónico es obligatorio.';
    } else {
        $email = strtolower(trim($rawEmail));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'El formato del correo electrónico no es válido.';
        }
    }

    // 4. Validar Contraseña (12 a 64 caracteres, max 72 bytes por bcrypt)
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (!is_string($password) || !is_string($passwordConfirm)) {
        $errors['password'] = 'Entrada de contraseña inválida.';
    } else {
        $lenPass = mb_strlen($password, 'UTF-8');
        $bytePass = strlen($password);

        if ($lenPass < 12 || $lenPass > 64) {
            $errors['password'] = 'La contraseña debe tener entre 12 y 64 caracteres.';
        } elseif ($bytePass > 72) {
            $errors['password'] = 'La contraseña supera el límite seguro de 72 bytes de bcrypt.';
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Las contraseñas no coinciden.';
        }
    }

    // 5. Si las validaciones básicas pasan, comprobamos duplicados y persistimos
    if (empty($errors)) {
        try {
            actualizarJson(RUTA_USUARIOS, function (array $usuarios) use ($alias, $email, $password, &$errors) {
                // Comprobar correo duplicado
                foreach ($usuarios as $u) {
                    if (isset($u['email']) && strtolower($u['email']) === $email) {
                        $errors['email'] = 'Este correo electrónico ya está registrado.';
                        return $usuarios; // Abortamos sin cambiar datos
                    }
                }

                // Calcular ID autoincremental seguro (máximo id + 1)
                $maxId = 0;
                foreach ($usuarios as $u) {
                    if (isset($u['id']) && $u['id'] > $maxId) {
                        $maxId = (int)$u['id'];
                    }
                }
                $newId = $maxId + 1;

                // Hash seguro con password_hash (PASSWORD_DEFAULT / bcrypt)
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $usuarios[] = [
                    'id' => $newId,
                    'alias' => $alias,
                    'email' => $email,
                    'password_hash' => $hash,
                ];

                return $usuarios;
            });

            if (empty($errors)) {
                // Redirección POST-Redirect-GET con estado 303
                header('Location: login.php?registrado=1', true, 303);
                exit;
            }
        } catch (Exception $e) {
            $errors['general'] = 'Error al guardar el usuario en el servidor.';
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
    <title>Registro de usuario - Jukebox</title>
    <style>
        .error { color: #d9534f; font-size: 0.9em; margin-left: 10px; }
        .form-group { margin-bottom: 15px; }
        label { display: inline-block; width: 180px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Crear cuenta de prueba</h1>

    <?php if (isset($errors['general'])): ?>
        <p class="error"><strong><?= htmlspecialchars($errors['general'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
    <?php endif; ?>

    <form method="post" action="register.php">
        <!-- Token CSRF obligatorio -->
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

        <div class="form-group">
            <label for="alias">Alias (2-30 car.):</label>
            <input type="text" id="alias" name="alias" value="<?= htmlspecialchars($alias, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php if (isset($errors['alias'])): ?>
                <span class="error"><?= htmlspecialchars($errors['alias'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Correo ficticio:</label>
            <input type="text" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="error"><?= htmlspecialchars($errors['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Contraseña (12-64 car.):</label>
            <input type="password" id="password" name="password" value="">
            <?php if (isset($errors['password'])): ?>
                <span class="error"><?= htmlspecialchars($errors['password'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password_confirm">Repite la contraseña:</label>
            <input type="password" id="password_confirm" name="password_confirm" value="">
            <?php if (isset($errors['password_confirm'])): ?>
                <span class="error"><?= htmlspecialchars($errors['password_confirm'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Registrar cuenta</button>
    </form>

    <p>¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
</body>
</html>
