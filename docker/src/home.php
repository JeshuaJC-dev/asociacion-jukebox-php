<?php
require_once __DIR__ . '/lib/acceso.php'; // Protege la página exigiendo usuario_id
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Home privada - Jukebox</title>
</head>
<body>
    <header>
        <h1>Bienvenido/a, <?= htmlspecialchars($_SESSION['alias'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>!</h1>
        <p>Sesión privada activa en el Jukebox de la asociación.</p>
    </header>

    <nav>
        <ul>
            <li><a href="12-catalogo-json.php">Ver catálogo musical (JSON)</a></li>
        </ul>

        <!-- Cierre de sesión sólo permitido por POST con token CSRF -->
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit">Cerrar sesión</button>
        </form>
    </nav>
</body>
</html>
