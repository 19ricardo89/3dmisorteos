<?php
// tests/smoke_experto_requisitos.php
// Ejecuta: php tests/smoke_experto_requisitos.php

require_once __DIR__ . '/../config/ia_client.php';

// Prompt mínimo para test (puedes sustituir por el contenido real de config/prompts/experto_requisitos.txt)
$promptSchema = <<<PROMPT
# ROL
Eres un analista que devuelve SOLO JSON válido con esta estructura exactamente:

{
  "mentions_required": number|null,
  "share_in_stories": "si"|"no"|"opcional"|"desconocido"
}

# REGLAS
- Solo JSON, sin texto extra.
- Si pone "menciona a tres amigos" => 3.
- Si no dice número pero pide mencionar => 2 por defecto.
- Stories: "si" / "no" / "opcional" / "desconocido".
- Si no hay info, usa null y "desconocido".

# TEXTO
"Menciona a tres amigos y comparte en stories (opcional). Suerte!"
PROMPT;

try {
    $out = ia_call_ollama_json($promptSchema, 'gemma3:4b-it-qat', 0.25, 30);

    // Validación mínima de esquema
    $ok = true;
    $errors = [];

    if (!array_key_exists('mentions_required', $out)) { $ok = false; $errors[] = 'Falta mentions_required'; }
    if (!array_key_exists('share_in_stories', $out))  { $ok = false; $errors[] = 'Falta share_in_stories'; }

    if (!is_null($out['mentions_required']) && !is_int($out['mentions_required'])) {
        $ok = false; $errors[] = 'mentions_required debe ser number|null';
    }

    $validStories = ['si','no','opcional','desconocido'];
    if (!in_array($out['share_in_stories'], $validStories, true)) {
        $ok = false; $errors[] = 'share_in_stories debe ser si|no|opcional|desconocido';
    }

    echo "Respuesta IA:\n".json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n\n";
    if ($ok) {
        echo "✅ TEST OK\n";
        exit(0);
    } else {
        echo "❌ TEST FAIL: ".implode(' | ', $errors)."\n";
        exit(1);
    }

} catch (Throwable $e) {
    echo "❌ ERROR: ".$e->getMessage()."\n";
    exit(2);
}
