<?php
/**
 * imagen.php — MISORTEOS
 * Sirve una imagen almacenada en BD por ?id (sorteos_imagenes.id)
 * o por ?sorteo_id (última imagen asociada al sorteo).
 *
 * Tabla esperada: sorteos_imagenes(id, sorteo_id, mime, size_bytes, created_at, data [BLOB])
 * No existe updated_at en tu esquema → usamos created_at como timestamp.
 */

declare(strict_types=1);

// ---------- 0) CONFIG & GUARD RAILS ----------
@error_reporting(E_ALL & ~E_NOTICE);
@ini_set('display_errors', '0');

// Apaga buffers previos
while (ob_get_level() > 0) { @ob_end_clean(); }

// Desactiva compresión/reescrituras del hosting
@ini_set('zlib.output_compression', 'Off');
@ini_set('output_buffering', 'Off');
if (function_exists('apache_setenv')) { @apache_setenv('no-gzip', '1'); }
if (function_exists('header_remove')) {
    @header_remove('Content-Encoding');
    @header_remove('Content-Type'); // lo fijaremos nosotros
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ---------- 1) PARÁMETROS ----------
$id        = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sorteo_id = isset($_GET['sorteo_id']) ? (int)$_GET['sorteo_id'] : 0;

if ($id <= 0 && $sorteo_id <= 0) {
    responderPNG1x1(400, 'Falta id o sorteo_id');
    exit;
}

// ---------- 2) CONEXIÓN PDO ----------
$pdo = null;
try {
    // Dos rutas típicas en tu proyecto; ajusta si hiciera falta
    $cfg1 = __DIR__ . '/configuracion_db.php';
    $cfg2 = dirname(__DIR__) . '/config/db.php';

    if (is_file($cfg1)) {
        require_once $cfg1;
        if (!(isset($pdo) && $pdo instanceof PDO) && function_exists('db')) { $pdo = db(); }
    } elseif (is_file($cfg2)) {
        require_once $cfg2;
        if (!(isset($pdo) && $pdo instanceof PDO) && function_exists('db')) { $pdo = db(); }
    }

    if (!$pdo instanceof PDO) { throw new RuntimeException('No hay conexión PDO'); }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    responderPNG1x1(500, 'Error de conexión');
    exit;
}

// ---------- 3) LECTURA DEL BLOB ----------
try {
    if ($id > 0) {
        $sql = "SELECT id, sorteo_id, COALESCE(mime, '') AS mime, data, created_at AS ts
                  FROM sorteos_imagenes
                 WHERE id = :id
                 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    } else {
        // Última imagen del sorteo
        $sql = "SELECT id, sorteo_id, COALESCE(mime, '') AS mime, data, created_at AS ts
                  FROM sorteos_imagenes
                 WHERE sorteo_id = :sid
              ORDER BY id DESC
                 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':sid', $sorteo_id, PDO::PARAM_INT);
    }

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { responderPNG1x1(404, 'No encontrada'); exit; }

    $bytes = $row['data'];

    // Normalizar LOB (stream) a string
    if (is_resource($bytes)) { $bytes = stream_get_contents($bytes); }
    if (!is_string($bytes))   { $bytes = (string)$bytes; }
    if ($bytes === '' || $bytes === null) { responderPNG1x1(404, 'Vacía'); exit; }

    // Detectar MIME si falta
    $mime = trim((string)$row['mime']);
    if ($mime === '') {
        $fi   = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fi->buffer($bytes) ?: 'application/octet-stream';
    }

    // ETag y Last-Modified (solo con created_at)
    $etag    = '"' . sha1($bytes) . '"';
    $lastMod = !empty($row['ts']) ? gmdate('D, d M Y H:i:s', strtotime((string)$row['ts'])) . ' GMT'
                                  : gmdate('D, d M Y H:i:s') . ' GMT';

    // Condicionales HTTP
    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        header('HTTP/1.1 304 Not Modified');
        header('ETag: ' . $etag);
        exit;
    }
    if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && $_SERVER['HTTP_IF_MODIFIED_SINCE'] === $lastMod) {
        header('HTTP/1.1 304 Not Modified');
        header('Last-Modified: ' . $lastMod);
        exit;
    }

    // ---------- 4) ENVÍO SEGURO ----------
    while (ob_get_level() > 0) { @ob_end_clean(); }
    @ini_set('zlib.output_compression', 'Off');
    if (function_exists('apache_setenv')) { @apache_setenv('no-gzip', '1'); }
    if (function_exists('header_remove')) { @header_remove('Content-Encoding'); }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($bytes));
    header('Accept-Ranges: bytes');
    header('Cache-Control: private, max-age=31536000');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . $lastMod);
    header('Content-Disposition: inline; filename="image"');

    echo $bytes;
    exit;

} catch (Throwable $e) {
    // Si algo falla, respondemos con PNG 1x1 para no romper la UI
    responderPNG1x1(500, 'Error interno');
    exit;
}

// ---------- Helpers ----------
function responderPNG1x1(int $httpCode, string $reason = ''): void
{
    while (ob_get_level() > 0) { @ob_end_clean(); }
    @ini_set('zlib.output_compression', 'Off');
    if (function_exists('apache_setenv')) { @apache_setenv('no-gzip', '1'); }
    if (function_exists('header_remove')) {
        @header_remove('Content-Encoding');
        @header_remove('Content-Type');
    }

    // PNG 1x1 transparente
    $tiny = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=');

    http_response_code($httpCode);
    header('Content-Type: image/png');
    header('Content-Length: ' . strlen($tiny));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Content-Disposition: inline; filename="empty.png"');

    echo $tiny;
}
