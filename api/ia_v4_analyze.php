<?php
// api/ia_v4_analyze.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../lib/ia_modules.php';

// Entrada: POST { "texto": "..."}  (en tu flujo real lo construyes tras OCR / caption)
$input = json_decode(file_get_contents('php://input'), true);
$texto = trim($input['texto'] ?? '');

if ($texto === '') {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Falta texto del sorteo']);
    exit;
}

try {
    // 1) Extraer texto “bruto” (por si en el futuro mezclas OCR y caption)
    $extractor = ia_extractor_datos($texto);

    // 2) Ejecutar el resto con el mismo texto (puedes pasar $extractor['texto_original'] si te conviene)
    $req     = ia_experto_requisitos($texto);
    $cuentas = ia_experto_cuentas($texto);
    $fechas  = ia_experto_fechas($texto);
    $valor   = ia_tasador_precios($texto);
    $premio  = ia_experto_premios($texto);

    // 3) Empaquetar respuesta
    $resp = [
        'ok' => true,
        'modelo' => OLLAMA_MODEL,
        'extractor_datos' => $extractor,                // texto_original, analisis_json
        'experto_requisitos' => $req,                   // mentions_required, share_in_stories
        'experto_cuentas' => $cuentas,                  // cuentas[]
        'experto_fechas' => $fechas,                    // date, ends_at_time, ...
        'tasador_precios' => $valor,                    // valor
        'experto_premios' => $premio,                   // titulo, categoria
    ];

    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
