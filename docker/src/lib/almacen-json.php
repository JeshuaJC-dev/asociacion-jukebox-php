<?php
// Gestor de persistencia y lectura controlada de archivos JSON

const RUTA_CANCIONES = '/var/www/data/canciones.json';
const RUTA_USUARIOS  = '/var/www/data/usuarios.json';

/**
 * Lee un archivo JSON con bloqueo compartido (LOCK_SH) para evitar leer escrituras incompletas.
 *
 * @param string $ruta Ruta absoluta al archivo en el servidor.
 * @return array Colección decodificada como array asociativo.
 * @throws RuntimeException Si el archivo no existe o falla la lectura.
 * @throws JsonException Si el formato JSON es inválido.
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

    // Bloqueo compartido (lectura)
    flock($handle, LOCK_SH);
    $contenido = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($contenido === false || trim($contenido) === '') {
        return [];
    }

    // Decodifica a array asociativo (true) lanzando excepción si está mal formado
    $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);

    if (!is_array($datos)) {
        throw new RuntimeException("El contenido de {$ruta} no es una lista válida.");
    }

    return $datos;
}
