<?php
// /api/test_post_echo.php
// Diagnóstico puro de entrada: imprime método, headers, tamaños, $_FILES y primeros bytes del body.
// No llama a Gemini. Útil para detectar 500 por límites de PHP o payload mal formado.

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Mostrar errores en este script de diagnóstico
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

function bytes_human($b) {
  $u = ['B','KB','MB','GB']; $i=0;
  while ($b >= 1024 && $i < count($u)-1) { $b/=1024; $i++; }
  return sprintf('%.2f %s', $b, $u[$i]);
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
$ct     = $_SERVER['CONTENT_TYPE']   ?? '';
$cl     = $_SERVER['CONTENT_LENGTH'] ?? '';

$raw = file_get_contents('php://input');
$raw_len = $raw !== false ? strlen($raw) : 0;

$out = [
  'ok'                => true,
  'method'            => $method,
  'content_type'      => $ct,
  'content_length'    => $cl ? (int)$cl : null,
  'content_length_h'  => $cl ? bytes_human((int)$cl) : null,
  'php_raw_len'       => $raw_len,
  'php_raw_len_h'     => bytes_human($raw_len),
  'post_max_size'     => ini_get('post_max_size'),
  'upload_max_filesize'=> ini_get('upload_max_filesize'),
  'memory_limit'      => ini_get('memory_limit'),
  '_FILES'            => [],
  '_POST_keys'        => array_keys($_POST),
  '_GET'              => $_GET,
];

// Info de archivos si viene multipart
if (!empty($_FILES)) {
  foreach ($_FILES as $key => $f) {
    $out['_FILES'][$key] = [
      'name'     => $f['name']     ?? null,
      'type'     => $f['type']     ?? null,
      'size'     => isset($f['size']) ? ($f['size'].' bytes') : null,
      'size_h'   => isset($f['size']) ? bytes_human((int)$f['size']) : null,
      'tmp_name' => $f['tmp_name'] ?? null,
      'error'    => $f['error']    ?? null,
      'mime_real'=> isset($f['tmp_name']) && is_file($f['tmp_name']) ? (mime_content_type($f['tmp_name']) ?: null) : null,
      'is_readable_tmp' => isset($f['tmp_name']) ? is_readable($f['tmp_name']) : null
    ];
  }
}

// Muestra un excerpt del cuerpo para no petar
$excerpt = '';
if ($raw_len) {
  $excerpt = substr($raw, 0, 400);
  // Si es dataURL, limpia cabecera para ver sólo comienzo del base64
  $excerpt = preg_replace('#^data:[^;]+;base64,#', '', $excerpt);
}
$out['raw_excerpt_first_400'] = $excerpt;

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
