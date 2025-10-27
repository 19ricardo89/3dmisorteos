<?php
declare(strict_types=1);

/**
 * MISORTEOS · Tester IA — _test_upload_and_analyze.php (v1.2)
 * -----------------------------------------------------------
 * - PHP 7.4 compatible. Captura errores y NO deja caer 500.
 * - Subir imagen o leer desde BD por sorteo_id (usa data/mime reales).
 * - Carga prompts desde config/prompts/*.txt
 * - Modelo auto: Fechas => gemini-2.5-pro ; resto => gemini-2.5-flash
 * - Fuerza salida JSON y evita “pensamientos” consumiendo tokens.
 * - Extractor robusto: intenta parseo directo y, si falla, extrae el primer JSON válido del texto.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

$startedAt = microtime(true);

// ---------- Utilidades UI ----------
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function box($title, $html, $type='info'){
    $colors = [
        'ok'   => '#0e7c3a',
        'warn' => '#b88700',
        'err'  => '#b00020',
        'info' => '#2563eb',
        'muted'=> '#6b7280'
    ];
    $border = $colors[$type] ?? '#2563eb';
    echo '<div style="border:2px solid '.$border.';border-radius:10px;padding:12px;margin:12px 0;line-height:1.35">';
    echo '<div style="font-weight:700;color:'.$border.';margin-bottom:6px">'.h($title).'</div>';
    echo '<div>'.$html.'</div>';
    echo '</div>';
}
function pre($title, $data, $type='muted'){
    $json = is_string($data) ? $data : json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    box($title, '<pre style="white-space:pre-wrap;margin:0">'.h($json).'</pre>', $type);
}
function extract_first_json_object(string $text): ?array {
    // extrae el primer {...} que sea JSON válido
    $start = strpos($text, '{');
    while ($start !== false) {
        $end = strrpos($text, '}');
        if ($end !== false && $end > $start) {
            $candidate = substr($text, $start, $end - $start + 1);
            $decoded = json_decode($candidate, true);
            if (is_array($decoded)) return $decoded;
            // si el último } no vale, acorta
            $end = $start;
            while (($end = strpos($text, '}', $end + 1)) !== false) {
                $candidate = substr($text, $start, $end - $start + 1);
                $decoded = json_decode($candidate, true);
                if (is_array($decoded)) return $decoded;
            }
        }
        $start = strpos($text, '{', $start + 1);
    }
    return null;
}

// ---------- Clave IA ----------
$GEMINI_API_KEY = null;
try {
    $aiKeysPath = __DIR__ . '/../config/ai_keys.php';
    if (is_file($aiKeysPath)) {
        require_once $aiKeysPath;
        if (defined('GEMINI_API_KEY')) {
            $GEMINI_API_KEY = constant('GEMINI_API_KEY');
        } elseif (isset($GEMINI_API_KEY) && is_string($GEMINI_API_KEY)) {
            // ya asignada por include
        }
    }
} catch (Throwable $e) {}
$hasKey = is_string($GEMINI_API_KEY) && strlen(trim($GEMINI_API_KEY)) > 10;

// ---------- PDO (opcional) ----------
$pdo = null;
$pdoError = null;

$pdoBootstrap = __DIR__ . '/_pdo_bootstrap.php';
if (is_file($pdoBootstrap)) {
    try {
        require_once $pdoBootstrap;
        if (function_exists('pdo')) {
            $pdo = pdo();
            if (!($pdo instanceof PDO)) {
                $pdo = null;
                $pdoError = '_pdo_bootstrap.php cargado, pero pdo() no devolvió un PDO.';
            }
        }
    } catch (Throwable $e) {
        $pdoError = '_pdo_bootstrap.php lanzó: '.$e->getMessage();
    }
}
if (!$pdo) {
    $dbCfg = __DIR__ . '/../config/db.php';
    if (is_file($dbCfg)) {
        try {
            require_once $dbCfg;
            $host = $dbname = $user = $pass = null;
            if (defined('DB_HOST')) $host = constant('DB_HOST');
            if (defined('DB_NAME')) $dbname = constant('DB_NAME');
            if (defined('DB_USER')) $user = constant('DB_USER');
            if (defined('DB_PASS')) $pass = constant('DB_PASS');
            if ($host && $dbname && $user) {
                $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
                $pdo = new PDO($dsn, $user, (string)$pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } else {
                $pdoError = 'config/db.php no expone credenciales usables para PDO. (No es crítico: modo BD desactivado.)';
            }
        } catch (Throwable $e) {
            $pdoError = 'Error creando PDO desde config/db.php: '.$e->getMessage();
        }
    } else {
        $pdoError = 'No se encontró _pdo_bootstrap.php ni config/db.php. Modo BD desactivado.';
    }
}

// ---------- Prompts ----------
$PROMPT_FILES = [
    'extractor_datos'     => 'extractor_datos.txt',
    'experto_cuentas'     => 'experto_cuentas.txt',
    'experto_fechas'      => 'experto_fechas.txt',
    'experto_requisitos'  => 'experto_requisitos.txt',
    'experto_premios'     => 'experto_premios.txt',
    'tasador_precios'     => 'tasador_precios.txt',
];

// ---------- Imagen desde BD ----------
function getImageFromDB(PDO $pdo, int $sorteoId): ?array {
    $sql1 = "
        SELECT si.data AS blob, si.mime AS mime
        FROM sorteos s
        JOIN sorteos_imagenes si ON si.id = s.imagen_principal_id
        WHERE s.id = ?
        LIMIT 1
    ";
    $st = $pdo->prepare($sql1);
    $st->execute([$sorteoId]);
    $row = $st->fetch();
    if ($row && !empty($row['blob'])) return $row;

    $sql2 = "
        SELECT data AS blob, mime AS mime
        FROM sorteos_imagenes
        WHERE sorteo_id = ?
        ORDER BY is_principal DESC, id DESC
        LIMIT 1
    ";
    $st = $pdo->prepare($sql2);
    $st->execute([$sorteoId]);
    $row = $st->fetch();
    if ($row && !empty($row['blob'])) return $row;

    $sql3 = "
        SELECT data AS blob, mime AS mime
        FROM v_sorteos_imagenes
        WHERE sorteo_id = ?
        ORDER BY is_principal DESC, id DESC
        LIMIT 1
    ";
    try {
        $st = $pdo->prepare($sql3);
        $st->execute([$sorteoId]);
        $row = $st->fetch();
        if ($row && !empty($row['blob'])) return $row;
    } catch (Throwable $e) {}
    return null;
}

function loadPromptText(string $key, array $PROMPT_FILES): string {
    if (!isset($PROMPT_FILES[$key])) throw new RuntimeException('Prompt no soportado: '.$key);
    $path = __DIR__ . '/../config/prompts/' . $PROMPT_FILES[$key];
    if (!is_file($path)) throw new RuntimeException('No se encontró el prompt: config/prompts/'.basename($path));
    $txt = (string)@file_get_contents($path);
    if (trim($txt) === '') throw new RuntimeException('El prompt está vacío: '.basename($path));
    return $txt;
}
function pickModel(string $promptKey, ?string $forced = null): string {
    if ($forced) return $forced;
    return $promptKey === 'experto_fechas' ? 'gemini-2.5-pro' : 'gemini-2.5-flash';
}
function geminiEndpoint(string $model): string {
    return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
}

// ---------- POST ----------
$result = null;
$errorBlocks = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $promptKey   = isset($_POST['prompt_key']) ? (string)$_POST['prompt_key'] : '';
        $forceModel  = isset($_POST['force_model']) ? trim((string)$_POST['force_model']) : '';
        $sourceMode  = isset($_POST['source_mode']) ? (string)$_POST['source_mode'] : 'upload';
        $sorteoId    = isset($_POST['sorteo_id']) ? (int)$_POST['sorteo_id'] : 0;

        if (!$hasKey) throw new RuntimeException('Falta GEMINI_API_KEY en config/ai_keys.php');
        if (!array_key_exists($promptKey, $PROMPT_FILES)) throw new InvalidArgumentException('Prompt inválido');

        $promptText = loadPromptText($promptKey, $PROMPT_FILES);

        // Imagen
        $imageBlob = null; $imageMime = null;
        if ($sourceMode === 'db') {
            if (!$pdo) throw new RuntimeException('Modo BD seleccionado pero no hay conexión PDO utilizable.');
            if ($sorteoId <= 0) throw new RuntimeException('Debes indicar un sorteo_id válido.');
            $row = getImageFromDB($pdo, $sorteoId);
            if (!$row) throw new RuntimeException('No se encontró ninguna imagen para sorteo_id='.$sorteoId);
            $imageBlob = (string)$row['blob'];
            $imageMime = (string)$row['mime'];
        } else {
            if (empty($_FILES['image']['tmp_name']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
                throw new RuntimeException('Debes subir una imagen.');
            }
            $imageBlob = (string)@file_get_contents($_FILES['image']['tmp_name']);
            $imageMime = (string)($_FILES['image']['type'] ?? 'application/octet-stream');
            if (!$imageBlob) throw new RuntimeException('No se pudo leer el archivo subido.');
        }

        // Modelo + endpoint
        $model = pickModel($promptKey, $forceModel ?: null);
        $endpoint = geminiEndpoint($model) . '?key=' . urlencode($GLOBALS['GEMINI_API_KEY']);

        // Instrucción de sistema: SOLO JSON (sin razonamientos)
        $systemText = "Devuelve EXCLUSIVAMENTE un único objeto JSON válido. 
No incluyas razonamientos, explicaciones, listas, ni texto fuera del JSON. 
No uses markdown. 
Si hay dudas, deja campos en null o vacío. 
Tu salida debe ser sólo JSON.";

        // Payload
        $payload = [
            'systemInstruction' => [
                'role'  => 'system',
                'parts' => [['text' => $systemText]]
            ],
            'contents' => [[
                'parts' => [
                    ['text' => $promptText],
                    ['inline_data' => [
                        'mime_type' => $imageMime,
                        'data'      => base64_encode($imageBlob),
                    ]],
                ]
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'maxOutputTokens'  => 2048,    // +tokens para evitar MAX_TOKENS
                'temperature'      => 0.2,
                'topK'             => 30,
                'topP'             => 0.95,
            ],
            'safetySettings' => [
                ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_HATE_SPEECH',      'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_HARASSMENT',        'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_CIVIC_INTEGRITY',   'threshold' => 'BLOCK_NONE'],
            ],
        ];

        // Llamada
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST            => true,
            CURLOPT_HTTPHEADER      => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS      => json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_TIMEOUT         => 90,
            CURLOPT_SSL_VERIFYPEER  => true,
            CURLOPT_SSL_VERIFYHOST  => 2,
        ]);
        $apiStart = microtime(true);
        $raw = curl_exec($ch);
        $apiMs = (int)round((microtime(true) - $apiStart) * 1000);

        if ($raw === false) {
            $cerr = curl_error($ch);
            $errno = curl_errno($ch);
            curl_close($ch);
            throw new RuntimeException('cURL error '.$errno.': '.$cerr);
        }
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($raw, true);
        if ($http < 200 || $http >= 300) {
            $errMsg = isset($decoded['error']['message']) ? $decoded['error']['message'] : 'HTTP '.$http.' sin cuerpo JSON estándar';
            pre('Respuesta RAW inesperada', $decoded, 'warn');
            throw new RuntimeException('Gemini devolvió HTTP '.$http.': '.$errMsg);
        }

        // Extraer texto (idealmente JSON plano)
        $text = null;
        if (isset($decoded['candidates'][0]['content']['parts']) && is_array($decoded['candidates'][0]['content']['parts'])) {
            $parts = $decoded['candidates'][0]['content']['parts'];
            foreach ($parts as $p) {
                if (isset($p['text']) && is_string($p['text'])) {
                    $text = (string)$p['text'];
                    break;
                }
            }
        }
        if ($text === null && isset($decoded['candidates'][0]['content']['parts'][0]['inline_data']['data'])) {
            $text = base64_decode((string)$decoded['candidates'][0]['content']['parts'][0]['inline_data']['data']);
        }

        if ($text === null) {
            // sin texto: mostramos RAW para diagnóstico (p.ej. MAX_TOKENS)
            pre('Respuesta RAW inesperada', $decoded, 'warn');
            throw new RuntimeException('No pude encontrar texto de salida en la respuesta de Gemini.');
        }

        // Intento 1: parseo directo
        $asJson = json_decode($text, true);
        if ($asJson === null) {
            // Intento 2: extraer primer objeto JSON del texto
            $asJson = extract_first_json_object($text);
        }

        if ($asJson === null) {
            $result = [
                'ok' => false,
                'ms' => $apiMs,
                'note' => 'El modelo respondió, pero el cuerpo no es JSON parseable. Revisa prompt/imagen o aumenta tokens.',
                'raw_text' => $text,
            ];
        } else {
            $result = [
                'ok' => true,
                'ms' => $apiMs,
                'json' => $asJson
            ];
        }
    }
} catch (Throwable $e) {
    $errorBlocks[] = $e->getMessage();
}

// ---------- HTML ----------
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Tester IA — _test_upload_and_analyze.php</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Helvetica,Arial,sans-serif;max-width:980px;margin:24px auto;padding:0 12px">
    <h1 style="margin:8px 0">MISORTEOS · Tester IA (sin 500)</h1>

    <?php
    if ($hasKey) {
        box('Clave IA', '<code>GEMINI_API_KEY</code> detectada ✔', 'ok');
    } else {
        box('Clave IA', 'No se encontró <code>GEMINI_API_KEY</code> en <code>config/ai_keys.php</code>. El test fallará al llamar a la API.', 'err');
    }

    if ($pdo instanceof PDO) {
        box('BD (PDO)', 'Conexión PDO activa ✔ — Puedes usar el modo "BD por sorteo_id".', 'ok');
    } else {
        box('BD (PDO)', 'Sin conexión PDO utilizable. '.$pdoError.'<br>Usa el modo "Subir imagen".', 'warn');
    }
    ?>
    <form method="post" enctype="multipart/form-data" style="border:1px solid #ddd;border-radius:10px;padding:12px;margin-top:12px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
                <label style="font-weight:600">Prompt</label>
                <select name="prompt_key" required style="width:100%;padding:6px">
                    <option value="">-- elegir prompt --</option>
                    <option value="extractor_datos">Extractor (metadatos)</option>
                    <option value="experto_cuentas">Cuentas</option>
                    <option value="experto_fechas">Fechas (usa Pro)</option>
                    <option value="experto_requisitos">Requisitos</option>
                    <option value="experto_premios">Premios</option>
                    <option value="tasador_precios">Tasador</option>
                </select>
                <div style="color:#6b7280;font-size:12px;margin-top:6px">Carga desde <code>config/prompts/*.txt</code></div>
            </div>
            <div>
                <label style="font-weight:600">Modelo (opcional)</label>
                <select name="force_model" style="width:100%;padding:6px">
                    <option value="">Auto (Fechas→Pro, resto→Flash)</option>
                    <option value="gemini-2.5-flash">gemini-2.5-flash</option>
                    <option value="gemini-2.5-pro">gemini-2.5-pro</option>
                </select>
            </div>
        </div>

        <fieldset style="margin-top:12px;border:1px dashed #ccc;border-radius:8px;padding:10px">
            <legend style="padding:0 6px">Fuente de imagen</legend>
            <label style="display:block;margin-bottom:6px">
                <input type="radio" name="source_mode" value="upload" checked>
                Subir imagen
            </label>
            <input type="file" name="image" accept="image/*" style="width:100%;padding:6px">

            <div style="height:10px"></div>

            <label style="display:block;margin-bottom:6px">
                <input type="radio" name="source_mode" value="db" <?php echo $pdo ? '' : 'disabled'; ?>>
                Desde BD por <code>sorteo_id</code>
            </label>
            <input type="number" name="sorteo_id" min="1" placeholder="Ej. 123" style="width:100%;padding:6px" <?php echo $pdo ? '' : 'disabled'; ?>>
            <div style="color:#6b7280;font-size:12px;margin-top:6px">Usa <code>sorteos.imagen_principal_id</code>, si no la última en <code>sorteos_imagenes</code>, y como último recurso <code>v_sorteos_imagenes</code>.</div>
        </fieldset>

        <button type="submit" style="margin-top:12px;padding:10px 14px;border:0;border-radius:8px;background:#2563eb;color:white;font-weight:700;cursor:pointer">
            Probar IA
        </button>
    </form>

    <?php
    foreach ($errorBlocks as $err) {
        box('ERROR', h($err), 'err');
    }

    if ($result !== null) {
        if (!empty($result['ok'])) {
            box('Resultado IA', '<strong>OK</strong> en '.$result['ms'].' ms', 'ok');
            if (isset($result['json'])) {
                pre('JSON parseado', $result['json'], 'info');
            }
        } else {
            box('Resultado IA', '<strong>Respuesta no-JSON</strong> en '.$result['ms'].' ms. Ajusta el prompt/imagen o aumenta tokens.', 'warn');
            if (isset($result['raw_text'])) {
                pre('Texto devuelto (no JSON)', $result['raw_text'], 'muted');
            }
        }
    }

    $totalMs = (int)round((microtime(true) - $startedAt) * 1000);
    box('Tiempo total', $totalMs.' ms', 'muted');
    ?>

    <div style="color:#6b7280;font-size:12px;margin-top:16px">
        Este tester captura y muestra cualquier fallo (clave, cURL, modelo, JSON) <em>sin</em> lanzar 500. 
        Si vieras <code>MAX_TOKENS</code> de nuevo, sube <code>maxOutputTokens</code> a 4096.
    </div>
</body>
</html>
