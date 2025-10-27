<?php
// api/_test_full_pipeline.php
// Script de diagnóstico V4 para el pipeline completo de IA.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Test Pipeline IA</title>";
echo "<style>body { font-family: monospace; background: #111; color: #eee; padding: 20px; } 
    h1 { color: #f90; } .ok { color: #0f0; } .error { color: #f00; background: #300; padding: 5px; } 
    .info { color: #88f; } pre { background: #333; padding: 10px; border-radius: 5px; white-space: pre-wrap; word-wrap: break-word; }
    </style></head><body>";
echo "<h1>Diagnóstico Pipeline Completo IA V4</h1>";

function check($step, $condition, $errorMsg = '') {
    if ($condition) {
        echo "<p>$step: <span class='ok'>ÉXITO</span></p>";
        return true;
    } else {
        echo "<p>$step: <span class='error'>FALLO</span></pre>";
        if ($errorMsg) echo "<pre class='error'>$errorMsg</pre>";
        echo "</body></html>";
        die();
    }
}

// --- PASO 0: Validar Sorteo ID ---
$sorteoId = $_GET['id'] ?? null;
check("PASO 0: Obtener Sorteo ID", !empty($sorteoId), "No se proporcionó ID de sorteo. Añade ?id=XXX a la URL.");
$sorteoId = (int)$sorteoId;
echo "<p class='info'>Probando con Sorteo ID: $sorteoId</p><hr>";

// --- PASO 1: Cargar Configuración ---
$config_db_path = __DIR__ . '/../config/db.php';
$config_ai_path = __DIR__ . '/../config/ai_keys.php';

check("PASO 1a: Localizar config/db.php", file_exists($config_db_path));
check("PASO 1b: Localizar config/ai_keys.php", file_exists($config_ai_path));

try {
    // Lógica dual de carga de ai_keys.php (Formato define() o return[])
    $config_content = require $config_ai_path;
    if (is_array($config_content)) {
        // Formato return [...]
        define('GEMINI_API_KEY', $config_content['GEMINI_API_KEY'] ?? null);
        define('GEMINI_MODEL_PRO', $config_content['GEMINI_MODEL_PRO'] ?? 'gemini-2.5-pro');
        define('GEMINI_MODEL_FLASH', $config_content['GEMINI_MODEL_FLASH'] ?? 'gemini-2.5-flash');
        echo "<p class='info'>Config IA cargada (Formato return[])</p>";
    } else {
        // Formato define()
        echo "<p class='info'>Config IA cargada (Formato define())</p>";
    }
} catch (Exception $e) {
    check("PASO 1c: Cargar config/ai_keys.php", false, "Error al cargar: " . $e->getMessage());
}

check("PASO 1d: API Key definida", defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY), "GEMINI_API_KEY no está definida o está vacía en config/ai_keys.php");
echo "<p class='info'>API Key: " . substr(GEMINI_API_KEY, 0, 4) . "... (oculta)</p><hr>";

// --- PASO 2: Conectar a Base de Datos ---
$pdo = null;
try {
    require_once __DIR__ . '/_pdo_bootstrap.php';
} catch (Exception $e) {
    check("PASO 2: Conexión BD", false, "Excepción en _pdo_bootstrap.php: " . $e->getMessage());
}
check("PASO 2: Conexión BD", isset($pdo) && $pdo instanceof PDO, "El script _pdo_bootstrap.php no definió la variable \$pdo.");
echo "<p class='info'>Versión Servidor BD: " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . "</p><hr>";

// --- PASO 3: Cargar Prompt (Probaremos con 'extractor_datos') ---
$promptName = 'extractor_datos';
function getPromptContent($name) {
    $primaryPath = __DIR__ . '/../config/prompts/' . $name . '.txt';
    $fallbackPath = __DIR__ . '/prompts/' . $name . '.txt';
    if (file_exists($primaryPath)) return file_get_contents($primaryPath);
    if (file_exists($fallbackPath)) return file_get_contents($fallbackPath);
    return null;
}
$promptText = getPromptContent($promptName);
check("PASO 3: Cargar Prompt ($promptName.txt)", $promptText !== null, "No se encontró el prompt en config/prompts/ ni en api/prompts/");
echo "<p class='info'>Longitud del Prompt: " . mb_strlen($promptText) . " caracteres.</p><hr>";

// --- PASO 4: Obtener Imagen BLOB ---
function getImageData($pdo, $sorteoId) {
    $stmt_v4 = $pdo->prepare("SELECT imagen_blob, mime_type FROM sorteos_imagenes WHERE sorteo_id = ? ORDER BY id DESC LIMIT 1");
    $stmt_v4->execute([$sorteoId]);
    $img_v4 = $stmt_v4->fetch();
    if ($img_v4 && !empty($img_v4['imagen_blob'])) return ['blob' => $img_v4['imagen_blob'], 'mime' => $img_v4['mime_type']];
    $stmt_v3 = $pdo->prepare("SELECT imagen_blob, mime_type FROM sorteos WHERE id = ?");
    $stmt_v3->execute([$sorteoId]);
    $img_v3 = $stmt_v3->fetch();
    if ($img_v3 && !empty($img_v3['imagen_blob'])) return ['blob' => $img_v3['imagen_blob'], 'mime' => $img_v3['mime_type']];
    return null;
}
$imageData = getImageData($pdo, $sorteoId);
check("PASO 4: Obtener Imagen BLOB (ID: $sorteoId)", $imageData !== null && !empty($imageData['blob']), "No se encontró imagen BLOB (ni en sorteos_imagenes ni en sorteos).");
echo "<p class='info'>MIME Type: " . $imageData['mime'] . " | Tamaño BLOB: " . number_format(strlen($imageData['blob'])) . " bytes.</p><hr>";

// --- PASO 5: Preparar llamada cURL ---
$ia_model = GEMINI_MODEL_FLASH; // Usamos Flash para este test
$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $ia_model . ':generateContent?key=' . GEMINI_API_KEY;
$payload = [
    'contents' => [[
        'parts' => [
            ['text' => $promptText],
            ['inlineData' => [
                'mimeType' => $imageData['mime'],
                'data' => base64_encode($imageData['blob'])
            ]]
        ]
    ]],
    'generationConfig' => [
        'responseMimeType' => 'application/json',
        'temperature' => 0.1,
        'maxOutputTokens' => 8192
    ]
];
echo "<p>PASO 5: Preparación cURL</p>";
echo "<p class='info'>Modelo: $ia_model</p>";
echo "<p class='info'>URL (sin API Key): " . htmlspecialchars(substr($url, 0, strpos($url, '?'))) . "</p>";

// --- PASO 6: Ejecutar cURL ---
echo "<p>PASO 6: Ejecutando cURL... (esto puede tardar hasta 120s)</p>";
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 120);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Mantenemos el fix
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);     // Refuerzo del fix
curl_setopt($ch, CURLOPT_VERBOSE, true);         // Pedir más info
$verbose_log = fopen('php://temp', 'w+');
curl_setopt($ch, CURLOPT_STDERR, $verbose_log);

$apiResult = curl_exec($ch);
$curl_errno = curl_errno($ch);
$curl_error = curl_error($ch);
$curl_info = curl_getinfo($ch);

rewind($verbose_log);
$verbose_output = stream_get_contents($verbose_log);
fclose($verbose_log);

curl_close($ch);
echo "<p>PASO 6: cURL completado.</p><hr>";

// --- PASO 7: Diagnóstico cURL ---
echo "<p>PASO 7: Diagnóstico de cURL</p>";
echo "<p class='info'>cURL Error N.: $curl_errno</p>";
echo "<p class='info'>cURL Error: <span class='" . ($curl_errno ? 'error' : 'ok') . "'>" . ($curl_error ?: 'Ninguno') . "</span></p>";
echo "<p class='info'>HTTP Code: " . $curl_info['http_code'] . "</p>";
echo "<p class='info'>Tiempo Total: " . $curl_info['total_time'] . "s</p>";
echo "<p class='info'>Log Detallado de cURL:</p><pre>$verbose_output</pre>";
check("PASO 7: Ejecución cURL", $curl_errno === 0, "cURL falló. Revisa el error de arriba.");
check("PASO 7b: HTTP Status", $curl_info['http_code'] == 200, "La API de Gemini devolvió un error HTTP. Respuesta completa abajo.");

// --- PASO 8: Analizar Respuesta API ---
echo "<p>PASO 8: Analizar Respuesta API (HTTP " . $curl_info['http_code'] . ")</p>";
echo "<p class='info'>Respuesta cruda de la API:</p><pre>" . htmlspecialchars($apiResult) . "</pre>";
$apiResponse = json_decode($apiResult, true);
check("PASO 8b: Respuesta es JSON válido", json_last_error() === JSON_ERROR_NONE, "La respuesta de la API no es un JSON válido: " . json_last_error_msg());

// --- PASO 9: Parsear JSON de Gemini ---
$ia_text = $apiResponse['candidates'][0]['content']['parts'][0]['text'] ?? null;
check("PASO 9: Extraer texto de IA", $ia_text !== null, "La estructura del JSON de Gemini es inesperada. No se encontró '...parts[0].text'");
echo "<p class='info'>JSON de IA extraído (parseado):</p>";
$ia_json = json_decode($ia_text, true);
check("PASO 9b: Texto de IA es JSON válido", json_last_error() === JSON_ERROR_NONE, "El texto devuelto por la IA no es un JSON válido: " . json_last_error_msg());
echo "<pre>" . htmlspecialchars(json_encode($ia_json, JSON_PRETTY_PRINT)) . "</pre><hr>";

// --- PASO 10: Éxito ---
echo "<h2><span class='ok'>ÉXITO TOTAL: El pipeline de IA funciona correctamente.</span></h2>";
echo "</body></html>";
?>