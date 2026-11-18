<?php
require_once __DIR__ . '/lib/acceso.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Jukebox Musical - Asociación</title>
    <!-- Librería Howler.js vía CDN para reproducción y control de audio -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/howler/2.2.4/howler.min.js"></script>
    <script src="scripts/jukebox.js" defer></script>
    <style>
        body { font-family: sans-serif; margin: 30px; background: #f9f9f9; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .player-box { border: 2px solid #0275d8; border-radius: 6px; padding: 20px; background: #f0f7ff; margin-bottom: 25px; }
        .player-controls button { padding: 10px 18px; margin-right: 8px; font-size: 1rem; cursor: pointer; border-radius: 4px; border: 1px solid #ccc; }
        .playlist-box { margin-top: 20px; }
        ul { list-style: none; padding: 0; }
        .navbar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <header class="navbar">
            <div>
                <h2>Jukebox de la Asociación</h2>
                <small>Autenticado como: <strong><?= htmlspecialchars($_SESSION['alias'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></small>
            </div>
            <div>
                <a href="canciones-ajax.php" style="margin-right: 15px; font-weight: bold; text-decoration: none; color: #198754;">⚡ Gestión AJAX</a>
                <a href="canciones.php" style="margin-right: 15px; font-weight: bold; text-decoration: none; color: #0275d8;">⚙ Catálogo Clásico</a>
                <form method="post" action="logout.php" style="display: inline;">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button type="submit" style="padding: 6px 12px; background: #d9534f; color: white; border: none; border-radius: 4px; cursor: pointer;">Cerrar sesión</button>
                </form>
            </div>
        </header>

        <main>
            <div class="player-box">
                <h3 id="current-title" style="margin-top: 0;">Cargando catálogo...</h3>
                <h4 id="current-artist" style="color: #555; margin-bottom: 15px;">-</h4>
                <p id="status-msg" style="font-size: 0.9em; color: #666;">Consultando ./api/canciones.php...</p>

                <div class="player-controls">
                    <button id="prev-btn" type="button">⏮ Anterior</button>
                    <button id="play-btn" type="button" style="background: #5cb85c; color: white; border-color: #4cae4c;">▶ Reproducir</button>
                    <button id="pause-btn" type="button" style="background: #f0ad4e; color: white; border-color: #eea236;" disabled>⏸ Pausar</button>
                    <button id="next-btn" type="button">⏭ Siguiente</button>
                </div>
            </div>

            <div class="playlist-box">
                <h3>Lista de canciones disponibles</h3>
                <ul id="track-list">
                    <li><em>Cargando lista...</em></li>
                </ul>
            </div>
        </main>
    </div>
</body>
</html>
