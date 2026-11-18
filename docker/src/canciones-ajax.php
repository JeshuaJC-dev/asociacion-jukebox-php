<?php
require_once __DIR__ . '/lib/acceso.php';
require_once __DIR__ . '/lib/sesion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión Dinámica del Catálogo (AJAX) - Jukebox</title>
    <!-- Token CSRF publicado para su lectura desde JavaScript -->
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">
    <script src="scripts/catalogo-ajax.js" defer></script>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 25px; background: #f8f9fa; color: #212529; }
        .container { max-width: 1000px; margin: 0 auto; background: #ffffff; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .header-nav { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 20px; }
        .header-nav a { text-decoration: none; color: #0d6efd; margin-right: 15px; font-weight: 500; }
        .header-nav a:hover { text-decoration: underline; }
        
        /* Área de notificaciones y mensajes accesibles */
        #mensaje-estado { min-height: 40px; margin-bottom: 20px; padding: 10px 15px; border-radius: 4px; display: none; font-weight: 500; }
        .msg-info { background-color: #cff4fc; color: #055160; border: 1px solid #b6effb; display: block !important; }
        .msg-success { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; display: block !important; }
        .msg-error { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; display: block !important; }

        /* Formulario */
        .form-panel { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 20px; margin-bottom: 30px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        .form-group input, .form-group select { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 0.95rem; }
        .form-group input:focus, .form-group select:focus { border-color: #86b7fe; outline: none; box-shadow: 0 0 0 3px rgba(13,110,253,0.15); }
        .form-actions { margin-top: 15px; display: flex; gap: 10px; align-items: center; }

        /* Botones */
        button { cursor: pointer; padding: 8px 16px; border-radius: 4px; font-size: 0.95rem; font-weight: 500; border: 1px solid transparent; transition: all 0.2s; }
        button:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-primary { background: #0d6efd; color: white; }
        .btn-primary:hover:not(:disabled) { background: #0b5ed7; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover:not(:disabled) { background: #5c636a; }
        .btn-danger { background: #dc3545; color: white; padding: 5px 10px; font-size: 0.85rem; }
        .btn-danger:hover:not(:disabled) { background: #bb2d3b; }
        .btn-edit { background: #ffc107; color: #000; padding: 5px 10px; font-size: 0.85rem; }
        .btn-edit:hover:not(:disabled) { background: #ffca2c; }

        /* Tabla */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
        th { background: #f8f9fa; font-weight: 600; }
        tr:hover td { background-color: #f1f3f5; }
        .empty-row td { text-align: center; color: #6c757d; font-style: italic; padding: 25px; }
    </style>
</head>
<body>
<div class="container">
    <header class="header-nav">
        <div>
            <h1 style="margin: 0; font-size: 1.5rem;">Gestión del Catálogo con AJAX</h1>
            <small>Usuario: <strong><?= htmlspecialchars($_SESSION['alias'], ENT_QUOTES, 'UTF-8') ?></strong> (Sesión activa)</small>
        </div>
        <div>
            <a href="home.php">🎵 Ir a la Home / Jukebox</a>
            <a href="canciones.php">📋 CRUD Clásico (con recarga)</a>
            <form method="post" action="logout.php" style="display: inline;">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn-secondary" style="padding: 5px 10px; font-size: 0.85rem;">Salir</button>
            </form>
        </div>
    </header>

    <main>
        <!-- Área de mensajes accesible -->
        <div id="mensaje-estado" role="status" aria-live="polite"></div>

        <!-- Formulario unificado de Alta y Edición -->
        <section class="form-panel">
            <h2 id="form-modo-titulo" style="margin-top: 0; font-size: 1.2rem;">Añadir nueva canción</h2>
            <form id="formulario-cancion">
                <input type="hidden" id="song-id" name="id" value="">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="campo-title">Título <span style="color:red">*</span></label>
                        <input type="text" id="campo-title" name="title" required maxlength="80" placeholder="Ej. Balada digital">
                    </div>

                    <div class="form-group">
                        <label for="campo-artist">Artista <span style="color:red">*</span></label>
                        <input type="text" id="campo-artist" name="artist" required maxlength="80" placeholder="Ej. Orquesta de bits">
                    </div>

                    <div class="form-group">
                        <label for="campo-category">Categoría <span style="color:red">*</span></label>
                        <select id="campo-category" name="category" required>
                            <option value="">-- Seleccionar --</option>
                            <option value="electronica">Electrónica</option>
                            <option value="rock">Rock</option>
                            <option value="bandas-sonoras">Bandas Sonoras</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="campo-duration">Duración (segundos) <span style="color:red">*</span></label>
                        <input type="number" id="campo-duration" name="duration" required min="1" max="1800" step="1" placeholder="1 a 1800">
                    </div>

                    <div class="form-group">
                        <label for="campo-src">Archivo de audio <span style="color:red">*</span></label>
                        <select id="campo-src" name="src" required>
                            <option value="">-- Seleccionar audio --</option>
                            <option value="audio/demo-01.mp3">audio/demo-01.mp3</option>
                            <option value="audio/demo-02.mp3">audio/demo-02.mp3</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" id="btn-guardar" class="btn-primary">Añadir canción</button>
                    <button type="button" id="btn-cancelar" class="btn-secondary" style="display: none;">Cancelar edición</button>
                </div>
            </form>
        </section>

        <!-- Tabla dinámica de catálogo -->
        <section>
            <h2 style="font-size: 1.2rem;">Canciones en el Catálogo</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th>Título</th>
                        <th>Artista</th>
                        <th>Categoría</th>
                        <th>Duración</th>
                        <th>Archivo</th>
                        <th style="width: 160px; text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-canciones-body">
                    <tr class="empty-row"><td colspan="7">Cargando catálogo musical...</td></tr>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>
