<?php
// MISORTEOS/api/test_ollama_conexion_maestro.php v1.2
// Script de Diagnóstico Avanzado para Conexión PHP -> Ollama (CON SOPORTE DOCKER)

header('Content-Type: text/html; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);
set_time_limit(180); // Aumentar a 3 minutos por si acaso

// --- Configuración ---
$ollama_hosts_to_test = [
    'localhost',        // Acceso estándar desde el host
    '127.0.0.1',        // Acceso estándar desde el host (IP)
    'host.docker.internal', // Nombre especial para acceder al host DESDE un contenedor Docker (Docker Desktop)
    'ollama'            // Nombre del servicio si PHP y Ollama estuvieran en la MISMA red Docker Compose
];
$ollama_ports_to_test = [11435]; // <<--- SOLO probamos el puerto mapeado$model_a_probar = 'gemma3:12b';
$prompt_simple = 'Responde solo con: OK';

// --- Estilos para la Salida (Igual que antes) ---
echo <<<HTML
<style>
    body { font-family: sans-serif; background-color: #f8f9fa; color: #212529; padding: 20px; }
    .test-section { margin-bottom: 25px; border: 1px solid #dee2e6; border-radius: 5px; background-color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    .test-title { background-color: #e9ecef; padding: 10px 15px; border-bottom: 1px solid #dee2e6; font-weight: bold; font-size: 1.1em; }
    .test-content { padding: 15px; }
    .status { padding: 3px 8px; border-radius: 4px; font-weight: bold; display: inline-block; margin-left: 10px; }
    .status-ok { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
    .status-fail { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
    .status-warn { background-color: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
    .status-info { background-color: #cff4fc; color: #055160; border: 1px solid #b6effb; }
    pre { background-color: #f1f1f1; padding: 10px; border-radius: 4px; border: 1px solid #ced4da; white-space: pre-wrap; word-wrap: break-word; font-family: monospace; font-size: 0.9em; }
    code { background-color: #e9ecef; padding: 2px 4px; border-radius: 3px; font-family: monospace; }
</style>
<h1>🧪 Diagnóstico Maestro v1.2: Conexión PHP a Ollama (Docker Aware)</h1>
HTML;

// --- Función Auxiliar para Ejecutar cURL (Igual que antes) ---
function test_curl_request($url, $post_data_json = null, $timeout = 30) {
    // ... (El código de la función test_curl_request es idéntico al anterior v1.1) ...
    echo "<p><strong>Intentando conectar a:</strong> <code>" . htmlspecialchars($url) . "</code></p>";
    if ($post_data_json) {
        echo "<p><strong>Método:</strong> POST</p>";
        echo "<p><strong>Payload (primeros 200 chars):</strong></p><pre>" . htmlspecialchars(substr($post_data_json, 0, 200)) . "...</pre>";
    } else {
        echo "<p><strong>Método:</strong> GET</p>";
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5, // Timeout corto para conexión inicial
        CURLOPT_TIMEOUT => $timeout, // Timeout total
        CURLOPT_FAILONERROR => false, // No fallar automáticamente en HTTP >= 400
        CURLOPT_SSL_VERIFYPEER => false, // Relajar verificación SSL (por si acaso, aunque es localhost)
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    if ($post_data_json) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data_json);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Content-Length: ' . strlen($post_data_json)]);
    } else {
        curl_setopt($ch, CURLOPT_HTTPGET, true);
    }

    $response_raw = curl_exec($ch);
    $curl_errno = curl_errno($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $total_time = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
    $connect_time = curl_getinfo($ch, CURLINFO_CONNECT_TIME);
    $primary_ip = curl_getinfo($ch, CURLINFO_PRIMARY_IP);
    $primary_port = curl_getinfo($ch, CURLINFO_PRIMARY_PORT);
    curl_close($ch);

    echo "<p><strong>Resultados cURL:</strong></p>";
    echo "<ul>";
    echo "<li>Código Error cURL: <code>" . $curl_errno . "</code>" . ($curl_errno === 0 ? "<span class='status status-ok'>OK</span>" : "<span class='status status-fail'>FALLO</span>") . "</li>";
    echo "<li>Mensaje Error cURL: <code>" . ($curl_error ?: 'Ninguno') . "</code></li>";
    echo "<li>Código HTTP: <code>" . $http_code . "</code>" . ($http_code >= 200 && $http_code < 300 ? "<span class='status status-ok'>OK</span>" : ($http_code == 0 ? "<span class='status status-fail'>NO RECIBIDO</span>" : "<span class='status status-warn'>INESPERADO</span>")) . "</li>";
    echo "<li>Tiempo Total: <code>" . round($total_time, 3) . " s</code></li>";
    echo "<li>Tiempo Conexión: <code>" . round($connect_time, 3) . " s</code></li>";
    echo "<li>IP Conectada: <code>" . ($primary_ip ?: 'N/A') . "</code></li>"; // Añadido check por si no conecta
    echo "<li>Puerto Conectado: <code>" . ($primary_port ?: 'N/A') . "</code></li>"; // Añadido check por si no conecta
    echo "</ul>";

    echo "<p><strong>Respuesta Cruda (Raw):</strong></p>";
    if ($response_raw === false) {
        echo "<pre style='color: #842029;'>[cURL no devolvió respuesta debido al error]</pre>";
    } elseif ($response_raw === '') {
        echo "<pre>[Respuesta vacía]</pre>";
    } else {
        echo "<pre>" . htmlspecialchars($response_raw) . "</pre>";
    }

    return [
        'errno' => $curl_errno,
        'error' => $curl_error,
        'http_code' => $http_code,
        'raw_response' => $response_raw
    ];
}


// --- Test 1: Comprobaciones de PHP (Igual que antes) ---
echo '<div class="test-section"><div class="test-title">Test 1: Comprobaciones del Entorno PHP</div><div class="test-content">';
// ... (Código Test 1 idéntico) ...
$curl_enabled = function_exists('curl_init');
echo "<p>Extensión cURL habilitada: " . ($curl_enabled ? "<span class='status status-ok'>Sí</span>" : "<span class='status status-fail'>NO - ¡Necesitas habilitar la extensión cURL en tu php.ini!</span>") . "</p>";

$allow_url_fopen = ini_get('allow_url_fopen');
echo "<p>Directiva <code>allow_url_fopen</code>: " . ($allow_url_fopen ? "<span class='status status-ok'>Activada</span>" : "<span class='status status-warn'>Desactivada (No debería afectar a cURL, pero es bueno saberlo)</span>") . "</p>";

$php_version = phpversion();
echo "<p>Versión de PHP: <code>" . $php_version . "</code>" . (version_compare($php_version, '7.4.0', '>=') ? "<span class='status status-ok'>OK (>= 7.4)</span>" : "<span class='status status-warn'>Antigua (< 7.4)</span>") . "</p>";
echo '</div></div>';

if (!$curl_enabled) {
    echo "<p style='color:red; font-weight:bold;'>Diagnóstico detenido: La extensión cURL de PHP es indispensable y no está habilitada.</p>";
    exit;
}

// --- Test 2: Ping Básico a Ollama (GET /) - Probando todas las combinaciones ---
$ping_success_host = null;
$ping_success_port = null;

echo '<div class="test-section"><div class="test-title">Test 2: Ping Básico a Ollama (GET /) - Múltiples Hosts y Puertos</div><div class="test-content">';
echo "<p>Intentando conectar a Ollama usando diferentes hosts y los puertos: " . implode(', ', $ollama_ports_to_test) . "</p>";
echo "<ul>";

foreach ($ollama_hosts_to_test as $host) {
    foreach ($ollama_ports_to_test as $port) {
        $url_ping = "http://" . $host . ":" . $port . "/";
        echo "<li>Probando <code>" . htmlspecialchars($url_ping) . "</code> ... ";
        $result_ping = test_curl_request($url_ping, null, 5); // Timeout corto para ping
        $is_ok = ($result_ping['errno'] === 0 && $result_ping['http_code'] === 200 && strpos($result_ping['raw_response'], 'Ollama is running') !== false);

        if ($is_ok) {
            echo "<span class='status status-ok'>ÉXITO</span></li>";
            // Guardamos el primer éxito que encontremos
            if ($ping_success_host === null) {
                $ping_success_host = $host;
                $ping_success_port = $port;
                echo "<li><span class='status status-info'>¡Ping exitoso detectado! Usando esta combinación para el siguiente test.</span></li>";
            }
        } else {
            echo "<span class='status status-fail'>FALLO</span> (cURL Errno: " . $result_ping['errno'] . " - HTTP: " . $result_ping['http_code'] . ")</li>";
        }
    }
}
echo "</ul>";

if ($ping_success_host === null) {
     echo "<p style='color:red; font-weight:bold;'>Diagnóstico detenido: No se pudo conectar con Ollama en ninguna combinación de host/puerto probada. Causas probables:</p>";
     echo "<ul><li>Ollama no está corriendo en Docker.</li>";
     echo "<li>Los puertos en <code>docker-compose.yml</code> no están correctamente mapeados al host (ej. <code>ports: - 11434:11434</code>).</li>";
     echo "<li>Si PHP también corre en Docker, no están en la misma red Docker o el nombre del servicio 'ollama' es incorrecto.</li>";
     echo "<li>Un firewall (quizás el de Docker o el del host) está bloqueando la conexión.</li></ul>";
     exit;
} else {
    echo "<p><span class='status status-info'>Se usará <code>" . $ping_success_host . ":" . $ping_success_port . "</code> para el Test 3.</span></p>";
}
echo '</div></div>';


// --- Test 3: Llamada a /api/generate (POST) con Payload Mínimo ---
echo '<div class="test-section"><div class="test-title">Test 3: Llamada a /api/generate (POST Texto Simple)</div><div class="test-content">';
$url_generate = "http://" . $ping_success_host . ":" . $ping_success_port . "/api/generate";
$payload_generate = json_encode(['model' => $model_a_probar, 'prompt' => $prompt_simple, 'stream' => false]);
$result_generate = test_curl_request($url_generate, $payload_generate, 120); // Timeout más largo aquí

if ($result_generate['errno'] === 0 && $result_generate['http_code'] === 200) {
    $response_json = json_decode($result_generate['raw_response'], true);
    if (json_last_error() === JSON_ERROR_NONE && isset($response_json['response']) && isset($response_json['model']) && $response_json['model'] === $model_a_probar) {
        echo "<p>Resultado: <span class='status status-ok'>ÉXITO - Ollama procesó el prompt y devolvió una respuesta JSON válida para el modelo correcto.</span></p>";
        echo "<p><strong>Respuesta del Modelo:</strong></p><pre>" . htmlspecialchars($response_json['response']) . "</pre>";
        echo "<p><span class='status status-info'>¡La conexión PHP -> Ollama funciona! Deberías configurar <code>OLLAMA_ENDPOINT</code> en <code>analizar_prompt.php</code> a: <code>" . htmlspecialchars($url_generate) . "</code>.</span></p>";
    } elseif (json_last_error() === JSON_ERROR_NONE && isset($response_json['error']) && strpos($response_json['error'], 'model') !== false && strpos($response_json['error'], 'not found') !== false) {
         echo "<p>Resultado: <span class='status status-fail'>FALLO - Ollama respondió, pero indica que el modelo <code>" . htmlspecialchars($model_a_probar) . "</code> no está disponible en el contenedor.</span></p>";
         echo "<p><strong>Sugerencia:</strong> Asegúrate de que el modelo esté descargado DENTRO del contenedor de Ollama. Puede que necesites ejecutar <code>docker compose exec ollama ollama pull " . htmlspecialchars($model_a_probar) . "</code>.</p>";
    } else {
        echo "<p>Resultado: <span class='status status-warn'>ADVERTENCIA - Se recibió HTTP 200, pero la respuesta JSON no tiene la estructura esperada (falta 'response' o 'model'). Revisa la respuesta Raw.</span></p>";
    }
} elseif ($result_generate['errno'] !== 0) {
     echo "<p>Resultado: <span class='status status-fail'>FALLO - cURL no pudo completar la petición a /api/generate.</span> Error: " . htmlspecialchars($result_generate['error']) . "</p>";
     echo "<p><strong>Posible Causa:</strong> Aunque el ping funcionó, algo podría estar bloqueando específicamente las peticiones POST o el endpoint /api/generate (firewall, configuración de Ollama dentro del contenedor).</p>";
} else {
    echo "<p>Resultado: <span class='status status-fail'>FALLO - Ollama devolvió un código HTTP inesperado en /api/generate: " . $result_generate['http_code'] . ". Revisa la respuesta Raw.</span></p>";
}
echo '</div></div>';

echo "<h2>🏁 Diagnóstico Maestro Finalizado 🏁</h2>";
echo "<p>Revisa los resultados de cada test. El mensaje <span class='status status-ok'>ÉXITO</span> en el Test 3 indica que la conexión funciona. Fíjate en la URL que se usó con éxito.</p>";

?>