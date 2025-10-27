<?php
// api/ingestor_analitico.php
// Análisis IA V4 — v1beta + modelo configurable, multipart/dataURL, logs.
// Max tokens: auto (hasta el límite del modelo) o override por ?max_tokens=NUM.

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// === Config ===
$keys     = @include __DIR__ . '/../config/ai_keys.php';
$API_KEY  = is_array($keys) && !empty($keys['GEMINI_API_KEY']) ? $keys['GEMINI_API_KEY'] : null;
$MODELDEF = is_array($keys) && !empty($keys['GEMINI_MODEL'])    ? $keys['GEMINI_MODEL']    : 'gemini-2.5-flash';
if (!$API_KEY) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Falta GEMINI_API_KEY en /config/ai_keys.php']);
  exit;
}

// Overrides por query: /api/ingestor_analitico.php?model=gemini-2.5-pro&max_tokens=auto
$overrideModel = isset($_GET['model']) ? trim((string)$_GET['model']) : '';
$MODEL = $overrideModel !== '' ? $overrideModel : $MODELDEF;

// === Helpers ===
function log_msg(string $msg, ?string $file = null): void {
  if (!$file) return;
  @file_put_contents($file, '['.date('Y-m-d H:i:s')."] $msg\n", FILE_APPEND);
}
function json_fail(int $http, string $msg, array $extra = []): void {
  http_response_code($http);
  echo json_encode(array_merge(['ok'=>false,'error'=>$msg], $extra), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
function clean_base64(string $b64): string {
  return preg_replace('#^data:[^;]+;base64,#', '', $b64);
}
function ext_to_mime(string $name): string {
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  return match($ext) {
    'jpg','jpeg' => 'image/jpeg',
    'png'        => 'image/png',
    'webp'       => 'image/webp',
    'gif'        => 'image/gif',
    default      => 'application/octet-stream'
  };
}
/** Devuelve info del modelo (incluye outputTokenLimit). */
function get_model_info(string $apiKey, string $model): ?array {
  if (strpos($model, 'models/') !== 0) $model = 'models/' . $model;
  $url = 'https://generativelanguage.googleapis.com/v1beta/' . $model . '?key=' . urlencode($apiKey);
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20
  ]);
  $res = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($res === false || $http >= 400) return null;
  $j = json_decode($res, true);
  return is_array($j) ? $j : null;
}

// === Logs ===
$LOG_DIR  = __DIR__ . '/../logs';
$LOG_FILE = $LOG_DIR . '/ia_analizador.log';
if (!is_dir($LOG_DIR)) { @mkdir($LOG_DIR, 0775, true); }

// === Prompt base ===
$DEFAULT_PROMPT = 'Analiza el sorteo de Instagram de la imagen adjunta y devuelve un JSON con campos: 
{
 "plataforma": "instagram",
 "valido": true|false,
 "motivo_invalidez": "",
 "organizadores": [],
 "fecha_publicacion_iso": "",
 "fecha_fin_iso": "",
 "premios": [],
 "hashtags": [],
 "menciones": [],
 "idioma_probable": "",
 "nota_riesgos": ""
}
Respóndelo SOLO como JSON válido.';

// === Método ===
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_fail(405, 'Use POST');

// === Entrada ===
$prompt = $DEFAULT_PROMPT;
$mime   = null;
$base64 = null;
$ct     = $_SERVER['CONTENT_TYPE'] ?? '';

if (stripos($ct, 'multipart/form-data') !== false) {
  if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
    json_fail(400, 'No se recibió archivo en "imagen" o llegó con error');
  }
  $tmp  = $_FILES['imagen']['tmp_name'];
  $name = $_FILES['imagen']['name'] ?? 'upload.bin';

  $mime = mime_content_type($tmp) ?: ext_to_mime($name);
  $raw  = file_get_contents($tmp);
  if ($raw === false || strlen($raw) < 2048) { // evita miniaturas (algunos modelos las rechazan)
    json_fail(400, 'Archivo demasiado pequeño. Sube una captura real (>= 2 KB).');
  }
  $base64 = base64_encode($raw);

  if (!empty($_POST['prompt'])) $prompt = trim((string)$_POST['prompt']);
} else {
  $json = file_get_contents('php://input');
  $in = json_decode($json, true);
  if (!is_array($in)) json_fail(400, 'Payload JSON inválido');

  if (!empty($in['prompt'])) $prompt = trim((string)$in['prompt']);
  if (!empty($in['image_data_url'])) {
    $base64 = clean_base64((string)$in['image_data_url']);
    if (preg_match('#^data:([^;]+);base64,#', (string)$in['image_data_url'], $m)) $mime = $m[1];
  } elseif (!empty($in['image_base64'])) {
    $base64 = clean_base64((string)$in['image_base64']);
  }
  if (empty($mime) && !empty($in['mime'])) $mime = (string)$in['mime'];
}

if (!$base64) json_fail(400, 'Falta imagen (image_base64 / image_data_url / multipart "imagen")');
if (!$mime)   $mime = 'image/png';

// === Máximo de tokens ===
// ?max_tokens=auto (por defecto) → consulta el límite del modelo y usa (límite - margen)
// ?max_tokens=NUM                → usa min(NUM, límite) si conocemos el límite, si no, usa NUM.
$maxTokensParam = isset($_GET['max_tokens']) ? trim((string)$_GET['max_tokens']) : 'auto';
$modelInfo = get_model_info($API_KEY, $MODEL);
$modelLimit = $modelInfo['outputTokenLimit'] ?? null;

// margen de seguridad para evitar clavar justo el límite (algunos modelos devuelven MAX_TOKENS)
$SAFE_MARGIN = 64;

if ($maxTokensParam === '' || strtolower($maxTokensParam) === 'auto') {
  if ($modelLimit !== null && $modelLimit > $SAFE_MARGIN) {
    $maxTokens = $modelLimit - $SAFE_MARGIN;
  } else {
    // fallback razonable si no pudimos leer el modelo
    $maxTokens = 2048;
  }
} else {
  $req = max(1, (int)$maxTokensParam);
  if ($modelLimit !== null) {
    $maxTokens = max(1, min($req, (int)$modelLimit - $SAFE_MARGIN));
  } else {
    $maxTokens = $req;
  }
}

// === Endpoint REST v1beta ===
$URL = 'https://generativelanguage.googleapis.com/v1beta/models/' . $MODEL . ':generateContent?key=' . urlencode($API_KEY);

// === Payload ===
$payload = [
  "contents" => [[
    "role"  => "user",
    "parts" => [
      [ "inline_data" => [ "mime_type" => $mime, "data" => $base64 ] ],
      [ "text" => $prompt ]
    ]
  ]],
  "generationConfig" => [
    "responseMimeType" => "application/json",
    "temperature"      => 0.2,
    "maxOutputTokens"  => $maxTokens
  ]
];

$body = json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

// === Llamada ===
$ch = curl_init($URL);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST           => true,
  CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS     => $body,
  CURLOPT_TIMEOUT        => 70
]);
$res  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

log_msg("MODEL:$MODEL maxOut:$maxTokens (limit:".($modelLimit ?? 'NA').") HTTP:$http ERR:$err\nREQ:" . substr($body, 0, 400) . "\nRES:" . substr((string)$res, 0, 800) . "\n---", $LOG_FILE);

if ($res === false || $http >= 400) {
  json_fail(500, 'Gemini request failed', [
    'http'=>$http, 'curl_error'=>$err, 'res_raw'=>$res, 'model'=>$MODEL,
    'max_tokens'=>$maxTokens, 'model_limit'=>$modelLimit
  ]);
}

$decoded = json_decode($res, true);
if (!is_array($decoded)) json_fail(500, 'Respuesta de Gemini no es JSON');

$outText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
if ($outText === null) {
  json_fail(500, 'Gemini no devolvió contenido esperado', [
    'res_excerpt'=>substr((string)$res, 0, 400)
  ]);
}

// Si devuelve texto con JSON dentro, intenta parsearlo:
$parsed = json_decode($outText, true);
if (!is_array($parsed)) {
  echo json_encode([
    'ok'=>true,'modelo'=>$MODEL,'formato'=>'texto',
    'max_tokens'=>$maxTokens,'model_limit'=>$modelLimit,
    'salida'=>$outText
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

echo json_encode([
  'ok'=>true,'modelo'=>$MODEL,'formato'=>'json',
  'max_tokens'=>$maxTokens,'model_limit'=>$modelLimit,
  'salida'=>$parsed
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
