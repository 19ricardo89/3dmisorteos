<?php
// /api/list_gemini_models.php
// Lista modelos disponibles para TU API key (v1beta) y qué métodos soportan.

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Carga API key
$keys = @include __DIR__ . '/../config/ai_keys.php';
$API_KEY = is_array($keys) && !empty($keys['GEMINI_API_KEY']) ? $keys['GEMINI_API_KEY'] : null;
if (!$API_KEY) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Falta GEMINI_API_KEY en /config/ai_keys.php']);
  exit;
}

$url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($API_KEY);

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 30
]);
$res  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($res === false || $http >= 400) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'http'=>$http,'curl_error'=>$err,'res_raw'=>$res]);
  exit;
}

$data = json_decode($res, true);

// Normalizamos salida
$out = ['ok'=>true,'http'=>$http,'count'=>0,'models'=>[]];

foreach (($data['models'] ?? []) as $m) {
  $out['models'][] = [
    'name' => $m['name'] ?? null,                 // p.ej. "models/gemini-1.5-flash"
    'display_name' => $m['displayName'] ?? null,  // p.ej. "Gemini 1.5 Flash"
    'description' => $m['description'] ?? null,
    'methods' => $m['supportedGenerationMethods'] ?? [], // buscamos "generateContent"
    'inputTokenLimit' => $m['inputTokenLimit'] ?? null,
    'outputTokenLimit' => $m['outputTokenLimit'] ?? null
  ];
}
$out['count'] = count($out['models']);

echo json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
