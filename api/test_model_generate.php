<?php
// /api/test_model_generate.php
// Tester v1beta con texto o multimodal (acepta multipart 'imagen') + max_tokens (auto o número).

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// API key
$keys = @include __DIR__ . '/../config/ai_keys.php';
$API_KEY = is_array($keys) && !empty($keys['GEMINI_API_KEY']) ? $keys['GEMINI_API_KEY'] : null;
if (!$API_KEY) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Falta GEMINI_API_KEY en /config/ai_keys.php']);
  exit;
}

// Params
$model = isset($_GET['model']) ? trim((string)$_GET['model']) : '';
$mode  = isset($_GET['mode'])  ? trim((string)$_GET['mode'])  : 'text';
$max   = isset($_GET['max_tokens']) ? trim((string)$_GET['max_tokens']) : 'auto';

if ($model === '') {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Falta ?model= (p.ej. gemini-2.5-flash o models/gemini-2.5-flash)']);
  exit;
}
if (strpos($model, 'models/') !== 0) $model = 'models/' . $model;

function get_model_info(string $apiKey, string $model): ?array {
  $url = 'https://generativelanguage.googleapis.com/v1beta/' . $model . '?key=' . urlencode($apiKey);
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20]);
  $res = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($res === false || $http >= 400) return null;
  $j = json_decode($res, true);
  return is_array($j) ? $j : null;
}

$info = get_model_info($API_KEY, $model);
$limit = $info['outputTokenLimit'] ?? null;
$SAFE_MARGIN = 64;
if ($max === '' || strtolower($max) === 'auto') {
  $maxTokens = ($limit && $limit > $SAFE_MARGIN) ? ($limit - $SAFE_MARGIN) : 2048;
} else {
  $req = max(1, (int)$max);
  $maxTokens = ($limit) ? max(1, min($req, (int)$limit - $SAFE_MARGIN)) : $req;
}

$url = 'https://generativelanguage.googleapis.com/v1beta/' . $model . ':generateContent?key=' . urlencode($API_KEY);

// 1x1 fallback
$png_b64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=';

// Parts
$parts = [];
if ($mode === 'multimodal') {
  $mime = 'image/png'; $b64 = $png_b64;
  if (!empty($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['imagen']['tmp_name'];
    $mime = mime_content_type($tmp) ?: 'image/png';
    $raw = file_get_contents($tmp);
    if ($raw !== false && strlen($raw) > 2048) $b64 = base64_encode($raw);
  }
  $parts[] = [ "inline_data" => [ "mime_type" => $mime, "data" => $b64 ] ];
  $parts[] = [ "text" => "Devuélveme SOLO este JSON: {\"ok\":true,\"mode\":\"multimodal\"}" ];
} else {
  $parts[] = [ "text" => "Devuélveme SOLO este JSON: {\"ok\":true,\"mode\":\"text\"}" ];
}

$payload = [
  "contents" => [[ "role" => "user", "parts" => $parts ]],
  "generationConfig" => [
    "responseMimeType" => "application/json",
    "temperature"      => 0.0,
    "maxOutputTokens"  => $maxTokens
  ]
];

$body = json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

// Request
$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST           => true,
  CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS     => $body,
  CURLOPT_TIMEOUT        => 45
]);
$res  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

$out = [
  'ok' => ($res !== false && $http < 400),
  'http' => $http,
  'curl_err' => $err,
  'model' => $model,
  'mode'  => $mode,
  'max_tokens' => $maxTokens,
  'model_limit' => $limit,
  'req' => json_decode($body, true),
  'res_raw' => $res
];

$decoded = json_decode((string)$res, true);
if (is_array($decoded)) {
  $out['res_json'] = $decoded;
  $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
  if ($text !== null) $out['text'] = $text;
}

echo json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
