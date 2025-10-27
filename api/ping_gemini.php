<?php
// /api/ping_gemini.php
// Ping REST v1beta usando el modelo gemini-2.0-flash (multimodal).

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Carga de clave
$keys = @include __DIR__ . '/../config/ai_keys.php';
$API_KEY = is_array($keys) && !empty($keys['GEMINI_API_KEY']) ? $keys['GEMINI_API_KEY'] : null;
if (!$API_KEY) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Falta GEMINI_API_KEY en /config/ai_keys.php']);
  exit;
}

// Modelo/URL correctos en REST v1beta
$MODEL = 'gemini-2.0-flash';
$URL   = 'https://generativelanguage.googleapis.com/v1beta/models/' . $MODEL . ':generateContent?key=' . urlencode($API_KEY);

// PNG 1x1 para test
$png_b64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=';

// Payload (generationConfig camelCase)
$payload = [
  "contents" => [[
    "role"  => "user",
    "parts" => [
      [ "inline_data" => [ "mime_type" => "image/png", "data" => $png_b64 ] ],
      [ "text" => "Devuélveme SOLO este JSON: {\"ok\":true,\"msg\":\"ping\"}" ]
    ]
  ]],
  "generationConfig" => [
    "responseMimeType" => "application/json",
    "temperature"      => 0.0,
    "maxOutputTokens"  => 64
  ]
];

$body = json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

$ch = curl_init($URL);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST           => true,
  CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS     => $body,
  CURLOPT_TIMEOUT        => 30,
]);
$res  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

$out = [
  'ok'       => ($res !== false && $http < 400),
  'http'     => $http,
  'curl_err' => $err,
  'model'    => $MODEL,
  'req'      => json_decode($body, true),
  'res_raw'  => $res
];

$decoded = json_decode((string)$res, true);
if (is_array($decoded)) {
  $out['res_json'] = $decoded;
  $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
  if ($text !== null) $out['text'] = $text;
}

echo json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
