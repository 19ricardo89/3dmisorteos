<?php
// misorteos-main/api/test_ollama_conexion.php
// Script simple para probar la conexión con Ollama local

header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

echo "--- Iniciando Test de Conexión a Ollama --- \n\n";

// --- Configuración ---
$ollama_url = 'http://localhost:11434/api/generate'; // Endpoint de Ollama
$model_a_usar = 'gemma3:12b'; // Modelo que intentaremos usar
$prompt_simple = 'Hola Ollama, ¿estás ahí? Responde solo con OK.';

echo "Endpoint de Ollama: " . $ollama_url . "\n";
echo "Modelo a usar: " . $model_a_usar . "\n\n";

// --- Payload Mínimo ---
$payload = [
    'model'  => $model_a_usar,
    'prompt' => $prompt_simple,
    'stream' => false // Queremos la respuesta completa
];
$payload_json = json_encode($payload);

echo "Payload JSON que se enviará:\n" . $payload_json . "\n\n";

// --- Petición cURL ---
echo "Intentando conectar con cURL...\n";
$ch = curl_init($ollama_url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload_json,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 10, // Timeout de conexión (10 segundos)
    CURLOPT_TIMEOUT => 60,       // Timeout total (60 segundos)
]);

$response_raw = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_errno = curl_errno($ch);
$curl_error = curl_error($ch);
curl_close($ch);

echo "\n--- Resultados de cURL --- \n";
echo "Código de Error cURL (0 si OK): " . $curl_errno . "\n";
echo "Mensaje de Error cURL: " . ($curl_error ?: 'Ninguno') . "\n";
echo "Código HTTP recibido: " . $http_code . "\n\n";

echo "Respuesta Cruda (Raw) de Ollama:\n";
if ($response_raw === false) {
    echo "[cURL no devolvió respuesta]\n";
} else {
    echo $response_raw . "\n\n";
}

// --- Análisis Básico de la Respuesta ---
echo "--- Análisis de la Respuesta --- \n";
if ($curl_errno !== 0) {
    echo "🔴 FALLO: cURL no pudo completar la petición. Causa más probable: Ollama no está corriendo o el firewall está bloqueando.\n";
} elseif ($http_code == 0) {
    echo "🔴 FALLO: No se recibió un código HTTP. Puede que la URL sea incorrecta o haya un problema de red local.\n";
} elseif ($http_code == 200) {
    $response_json = json_decode($response_raw, true);
    if (json_last_error() === JSON_ERROR_NONE && isset($response_json['response'])) {
        echo "✅ ÉXITO: Conexión establecida y Ollama respondió correctamente.\n";
        echo "Respuesta del modelo: " . $response_json['response'] . "\n";
    } else {
        echo "🟡 ADVERTENCIA: Se recibió HTTP 200, pero la respuesta no es el JSON esperado de Ollama. Respuesta Raw arriba.\n";
    }
} elseif ($http_code == 404 && strpos($response_raw, 'model not found') !== false) {
     echo "🔴 FALLO: Ollama respondió, pero no encuentra el modelo '". $model_a_usar ."'. Asegúrate de haberlo descargado ('ollama pull ". $model_a_usar ."').\n";
} else {
    echo "🔴 FALLO: Ollama devolvió un código HTTP inesperado: " . $http_code . ". Revisa la respuesta Raw.\n";
}

echo "\n--- Test Finalizado --- \n";

?>