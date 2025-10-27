<?php
declare(strict_types=1);

/**
 * MISORTEOS · IA Local (Ollama) — analizar_prompt.php (v1.0 - Gemma 3 12B)
 * - Llama a Ollama local (http://localhost:11434).
 * - Usa el modelo 'gemma3:12b'.
 * - Prompt 'extractor': multimodal (imagen + prompt).
 * - Otros prompts: solo texto (texto_original + prompt).
 * - Extracción robusta de JSON de la respuesta.
 * - Persiste historial + upsert en sorteos_ai.
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '1'); // Mostrar errores durante la adaptación
error_reporting(E_ALL);
ob_start();

$__t0 = microtime(true);

/* ---------- Constantes de Ollama ---------- */
define('OLLAMA_ENDPOINT', 'http://localhost:11434/api/generate'); // Endpoint de Ollama
define('OLLAMA_MODEL', 'gemma3:12b'); // Modelo a usar

/* ---------- salida/errores ---------- */
function json_out($arr, int $code = 200)
{
    try {
        while (ob_get_level()) ob_end_clean();
    } catch (Throwable $e) {
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
set_exception_handler(function (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Fatal: ' . $e->getMessage(), 'where' => $e->getFile() . ':' . $e->getLine()], 500);
});
set_error_handler(function ($sev, $msg, $file, $line) {
    json_out(['ok' => false, 'error' => "PHP Error: $msg", 'where' => "$file:$line"], 500);
});

/* ---------- utilidades (simplificadas) ---------- */
function readJsonBodyLoose(): array { $raw=@file_get_contents('php://input'); if(!$raw) return []; $j=json_decode($raw,true); return is_array($j)?$j:[]; }
function getParam(array $json,$keys,$def=null){ foreach((array)$keys as $k){ if(isset($_GET[$k])) return $_GET[$k]; if(isset($_POST[$k])) return $_POST[$k]; if(isset($json[$k])) return $json[$k]; } return $def; }
function normalizePrompt(string $p): string { /* ... (igual que antes) ... */
    $p=strtolower(trim($p));
    $map=[
      'extractor_datos'=>'extractor','experto_cuentas'=>'cuentas','experto_fechas'=>'fechas',
      'experto_requisitos'=>'requisitos','experto_premios'=>'premios','tasador_precios'=>'tasador',
      'extractor'=>'extractor','cuentas'=>'cuentas','fechas'=>'fechas','requisitos'=>'requisitos',
      'premios'=>'premios','tasador'=>'tasador','p'=>'extractor'
    ];
    return $map[$p]??'';
 }
function loadPromptText(string $key): string { /* ... (igual que antes) ... */
     $files=[
        'extractor'=>'extractor_datos.txt','cuentas'=>'experto_cuentas.txt','fechas'=>'experto_fechas.txt',
        'requisitos'=>'experto_requisitos.txt','premios'=>'experto_premios.txt','tasador'=>'tasador_precios.txt'
      ];
      if(!isset($files[$key])) throw new InvalidArgumentException('Prompt no soportado: '.$key);
      $path=__DIR__.'/../config/prompts/'.$files[$key];
      if(!is_file($path)) throw new RuntimeException('No se encontró el prompt: '.basename($path));
      $txt=(string)@file_get_contents($path);
      if(trim($txt)==='') throw new RuntimeException('Prompt vacío: '.basename($path));
      return $txt;
 }
function extract_first_json_object(string $text): ?array { /* ... (igual que antes) ... */
    $start=strpos($text,'{');
    while($start!==false){
      $depth=0;
      for($i=$start,$len=strlen($text); $i<$len; $i++){
        $ch=$text[$i];
        if($ch==='{' ) $depth++;
        if($ch==='}' ) $depth--;
        if($depth===0){
          $cand=substr($text,$start,$i-$start+1);
          $dec=json_decode($cand,true);
          if(is_array($dec)) return $dec;
          break;
        }
      }
      $start=strpos($text,'{',$start+1);
    }
    return null;
 }

/* ---------- entrada ---------- */
$body = readJsonBodyLoose();
$promptKey = normalizePrompt((string) getParam($body, ['prompt', 'p'], ''));
if ($promptKey === '') json_out(['ok' => false, 'error' => 'Parámetro "prompt" inválido.'], 400);

$sorteoId = (int) getParam($body, ['sorteo_id', 'id', 'sid'], 0);
if ($sorteoId <= 0) json_out(['ok' => false, 'error' => 'Falta o es inválido "sorteo_id".'], 400);

/* ---------- PDO ---------- */
try {
    $pdo = null; $boot = __DIR__ . '/_pdo_bootstrap.php';
    if (is_file($boot)) { require_once $boot; if (function_exists('pdo')) $pdo = pdo(); elseif(function_exists('getPDOConnection')) $pdo = getPDOConnection();}
    if (!$pdo) { /* ... (código fallback db.php igual que antes) ... */
         $cfg=__DIR__.'/../config/db.php'; if(!is_file($cfg)) json_out(['ok'=>false,'error'=>'No se encontró config/db.php'],500);
         require_once $cfg; $dsn="mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
         $pdo=new PDO($dsn, DB_USER, DB_PASS??'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
     }
} catch (Throwable $e) { json_out(['ok' => false, 'error' => 'Error creando PDO: ' . $e->getMessage()], 500); }

/* ---------- obtener imagen (solo para extractor) / texto (para los demás) ---------- */
$bytes = null;
$mime = null;
$textoOriginalPrevio = null;

if ($promptKey === 'extractor') {
    // Para extractor, obtenemos la imagen como antes
    $st = $pdo->prepare("SELECT imagen_path_rel, imagen_url_abs, imagen_mime FROM sorteos WHERE id=? LIMIT 1");
    $st->execute([$sorteoId]);
    $row = $st->fetch();
    if (!$row) json_out(['ok' => false, 'error' => 'No existe el sorteo_id'], 404);

    $pathRel = $row['imagen_path_rel'] ?? null;
    $urlAbs = $row['imagen_url_abs'] ?? null;
    $mimeDB = $row['imagen_mime'] ?? null;

    if ($pathRel) {
        $baseDir = realpath(__DIR__ . '/../');
        $absPath = realpath($baseDir . DIRECTORY_SEPARATOR . $pathRel);
        if (!$absPath || strpos($absPath, $baseDir) !== 0 || !is_file($absPath)) json_out(['ok' => false, 'error' => 'Ruta local inválida: ' . $pathRel], 404);
        $bytes = @file_get_contents($absPath);
        if ($bytes === false) json_out(['ok' => false, 'error' => 'No se pudo leer el fichero local'], 500);
        $fi = new finfo(FILEINFO_MIME_TYPE); $mime = $mimeDB ?: ($fi->buffer($bytes) ?: 'image/jpeg');
    } elseif ($urlAbs && preg_match('~^https?://~i', $urlAbs)) {
        // ... (código cURL para descargar imagen, igual que antes) ...
        $ch=curl_init($urlAbs);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $bytes=curl_exec($ch); $http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if($bytes===false || $http<200 || $http>=300) json_out(['ok'=>false,'error'=>'No se pudo descargar la imagen','http'=>$http],502);
        $fi=new finfo(FILEINFO_MIME_TYPE); $mime=$mimeDB ?: ($fi->buffer($bytes) ?: 'image/jpeg');
    } else {
        json_out(['ok' => false, 'error' => 'No hay imagen asociada al sorteo para el extractor'], 404);
    }
} else {
    // Para otros prompts, obtenemos el texto original
    $stTxt = $pdo->prepare("SELECT texto_original FROM sorteos WHERE id=? LIMIT 1");
    $stTxt->execute([$sorteoId]);
    $rowTxt = $stTxt->fetch();
    if (!$rowTxt || empty($rowTxt['texto_original'])) {
        json_out(['ok' => false, 'error' => 'No se encontró texto original. Ejecuta "extractor" primero.'], 400);
    }
    $textoOriginalPrevio = $rowTxt['texto_original'];
}

/* ---------- Cargar texto del prompt ---------- */
try {
    $promptText = loadPromptText($promptKey);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 400);
}

/* ---------- Construir Payload para Ollama ---------- */
$ollamaPayload = [
    'model'  => OLLAMA_MODEL,
    'format' => 'json', // Pedimos directamente JSON
    'stream' => false, // No queremos streaming
    // 'system' => "Eres un asistente experto en extraer datos de sorteos y devolver SOLO JSON válido.", // Puedes añadir instrucción de sistema si lo prefieres
    'options' => [
        'temperature' => 0.2,
        // Puedes añadir más opciones si es necesario: top_k, top_p, num_predict (tokens máximos)
        // 'num_predict' => 2048
    ]
];

// --- Lógica Multimodal / Texto ---
if ($promptKey === 'extractor' && $bytes) {
    // Payload multimodal para extractor
    $ollamaPayload['prompt'] = $promptText; // El prompt va separado
    $ollamaPayload['images'] = [base64_encode($bytes)]; // Array de imágenes en base64
} elseif ($textoOriginalPrevio) {
    // Payload de texto para otros prompts
    $ollamaPayload['prompt'] = $promptText . "\n\n--- TEXTO DEL SORTEO ---\n" . $textoOriginalPrevio;
    // No incluimos 'images'
} else {
    // Situación de error (ya controlada antes, pero por si acaso)
    json_out(['ok' => false, 'error' => 'Faltan datos de imagen o texto para procesar.'], 400);
}
// --- Fin Lógica ---


/* ---------- Llamada a Ollama con cURL ---------- */
$t_api = microtime(true);
$ch = curl_init(OLLAMA_ENDPOINT);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($ollamaPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 180, // Aumentar timeout para ejecución local
]);

$rawResponse = curl_exec($ch);
$apiMs = (int) round((microtime(true) - $t_api) * 1000);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

/* ---------- Procesar Respuesta de Ollama ---------- */
if ($rawResponse === false) {
    json_out(['ok' => false, 'error' => 'Error de cURL llamando a Ollama: ' . $curlError, 'http' => $httpCode, 'ms' => $apiMs], 502);
}

$ollamaResult = json_decode($rawResponse, true);

if ($httpCode !== 200 || !isset($ollamaResult['response'])) {
     // Log detallado del error
     error_log("[analizar_prompt_ollama] Error Sorteo ID: $sorteoId, Prompt: $promptKey - Ollama devolvió HTTP $httpCode o respuesta inválida. Raw: ".substr($rawResponse ?? 'N/A', 0, 500));
    json_out([
        'ok' => false,
        'error' => 'Respuesta inesperada de Ollama (HTTP ' . $httpCode . ')',
        'http' => $httpCode,
        'ms' => $apiMs,
        'ollama_raw' => $ollamaResult // Devolver la respuesta cruda para depurar
    ], 502);
}

// Ollama (con format=json) debería devolver un string que ES el JSON
$jsonString = $ollamaResult['response'] ?? '';
$json = json_decode($jsonString, true);

// Si el parseo falla, intentamos extraer el primer JSON (fallback)
if ($json === null && json_last_error() !== JSON_ERROR_NONE) {
    $json = extract_first_json_object($jsonString);
}

if ($json === null) {
     error_log("[analizar_prompt_ollama] Error Sorteo ID: $sorteoId, Prompt: $promptKey - La respuesta de Ollama no contenía JSON válido. Raw response string: ".substr($jsonString ?? 'N/A', 0, 500));
    json_out([
        'ok' => false,
        'error' => 'La respuesta de Ollama no contenía un JSON válido.',
        'http' => $httpCode,
        'ms' => $apiMs,
        'ollama_response_string' => $jsonString // Devolver el string para depurar
    ], 502);
}

/* ---------- GUARDAR TEXTO ORIGINAL (si es extractor) ---------- */
if ($promptKey === 'extractor' && isset($json['texto_original']) && is_string($json['texto_original'])) {
    try {
        $stUpdate = $pdo->prepare("UPDATE sorteos SET texto_original = ?, updated_at = NOW() WHERE id = ?");
        $stUpdate->execute([$json['texto_original'], $sorteoId]);
    } catch (Throwable $e) {
        // No hacemos fatal el error, pero lo registramos
        error_log("Error al guardar texto_original para sorteo $sorteoId: " . $e->getMessage());
    }
}

/* ---------- persistencia historial + sorteos_ai (igual que antes) ---------- */
try {
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO sorteos_prompts_historial (sorteo_id,prompt,ok,modelo,latencia_ms,resultado_json) VALUES (?,?,?,?,?,?)")
        ->execute([$sorteoId, $promptKey, 1, OLLAMA_MODEL, $apiMs, json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

    $map = ['extractor' => 'extractor_json', 'cuentas' => 'cuentas_json', 'fechas' => 'fechas_json', 'requisitos' => 'requisitos_json', 'premios' => 'premios_json', 'tasador' => 'tasador_json'];
    $col = $map[$promptKey];

    $u = $pdo->prepare("UPDATE sorteos_ai SET {$col}=?, actualizado_en=NOW() WHERE sorteo_id=?");
    $u->execute([json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $sorteoId]);
    if ($u->rowCount() === 0) {
        $i = $pdo->prepare("INSERT INTO sorteos_ai (sorteo_id, {$col}) VALUES (?,?) ON DUPLICATE KEY UPDATE {$col}=VALUES({$col}), actualizado_en=NOW()");
        $i->execute([$sorteoId, json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Loggear el error real para depuración
    error_log("[analizar_prompt_ollama] Error DB Sorteo ID: $sorteoId, Prompt: $promptKey - " . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Persistencia en BD falló. Revisa los logs. Detalle: '.$e->getMessage()], 500);
}


/* ---------- respuesta ---------- */
$totalMs = (int) round((microtime(true) - $__t0) * 1000);
json_out([
    'ok' => true,
    'ms' => $apiMs,
    'total_ms' => $totalMs,
    'modelo' => OLLAMA_MODEL,
    'prompt' => $promptKey,
    'sorteo_id' => $sorteoId,
    'json' => $json
]);

?>