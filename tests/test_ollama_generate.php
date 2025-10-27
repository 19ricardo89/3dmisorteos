<?php
require_once __DIR__ . '/../lib/ollama_client.php';

// Usa un modelo que YA tengas descargado en Ollama.
// Ejemplos ligeros: "phi3:mini", "qwen2.5:1.5b-instruct", "mistral:7b-instruct".
// Si no estás seguro, en PowerShell: docker exec -it ollama ollama list
$model = getenv('OLLAMA_TEST_MODEL') ?: 'phi3:mini';

$payload = [
  'model' => $model,
  'prompt' => 'Dime en una frase breve que esta petición ha llegado desde PHP en Windows.',
  'stream' => false
];

try {
  $res = ollama_post('/api/generate', $payload, 60);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>true, 'endpoint'=>OLLAMA_BASE_URL, 'model'=>$model, 'response'=>$res], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>false, 'endpoint'=>OLLAMA_BASE_URL, 'error'=>$e->getMessage()], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
}
