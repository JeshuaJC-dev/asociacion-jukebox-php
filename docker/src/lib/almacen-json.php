<?php
// Gestor de persistencia y lectura/escritura controlada de archivos JSON

const RUTA_CANCIONES = '/var/www/data/canciones.json';
const RUTA_USUARIOS  = '/var/www/data/usuarios.json';

/**
 * Lee un archivo JSON con bloqueo compartido (LOCK_SH).
 */
function leerJson(string $ruta): array
{
    if (!file_exists($ruta)) {
        throw new RuntimeException("El archivo de datos no existe: {$ruta}");
    }

    $handle = fopen($ruta, 'rb');
    if ($handle === false) {
        throw new RuntimeException("No se pudo abrir el archivo para lectura: {$ruta}");
    }

    flock($handle, LOCK_SH);
    $contenido = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($contenido === false || trim($contenido) === '') {
        return [];
    }

    $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($datos)) {
        throw new RuntimeException("El contenido de {$ruta} no es una lista válida.");
    }

    return $datos;
}

/**
 * Procedimiento de actualización atómica bajo bloqueo exclusivo (LOCK_EX).
 * Ejecuta una función callback que recibe los datos actuales y devuelve la lista modificada.
 *
 * @param string $ruta Ruta del archivo JSON a modificar.
 * @param callable $operacion function(array $registrosActuales): array
 * @return array Los nuevos registros guardados.
 */
function actualizarJson(string $ruta, callable $operacion): array
{
    if (!file_exists($ruta)) {
        throw new RuntimeException("El archivo no existe: {$ruta}");
    }

    // Modo r+: permite leer y escribir sin vaciar el archivo al abrirlo
    $handle = fopen($ruta, 'r+b');
    if ($handle === false) {
        throw new RuntimeException("No se pudo abrir el archivo para actualización: {$ruta}");
    }

    // 1. Bloqueo exclusivo
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        throw new RuntimeException("No se pudo adquirir el bloqueo exclusivo.");
    }

    try {
        // 2. Leer estado fresco mientras se mantiene el bloqueo
        $contenido = stream_get_contents($handle);
        $registros = [];
        if ($contenido !== false && trim($contenido) !== '') {
            $registros = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($registros)) {
                $registros = [];
            }
        }

        // 3. Modificar los datos mediante el callback
        $nuevosRegistros = $operacion($registros);

        // 4. Codificar a JSON antes de tocar el disco
        $json = json_encode(
            $nuevosRegistros,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        // 5. Rebobinar, escribir, truncar sobrante y confirmar volcado a disco
        rewind($handle);
        $bytes = fwrite($handle, $json);
        if ($bytes === false || $bytes < strlen($json)) {
            throw new RuntimeException("Error escribiendo los datos en disco.");
        }
        ftruncate($handle, $bytes);
        fflush($handle);

        return $nuevosRegistros;
    } finally {
        // 6. Liberar bloqueo y cerrar siempre, incluso ante excepciones
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}
