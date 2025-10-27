<?php
// lib/ia_modules.php
require_once __DIR__ . '/../config/ia_client.php';
require_once __DIR__ . '/ia_prompts.php';

/**
 * Cada función recibe el texto del sorteo (caption/OCR) y devuelve
 * el JSON estructurado correspondiente, listo para BD.
 */

function ia_extractor_datos(string $texto): array {
    $prompt = build_prompt_with_text('extractor_datos', $texto);
    return ia_call_ollama_json($prompt);
}

function ia_experto_requisitos(string $texto): array {
    $prompt = build_prompt_with_text('experto_requisitos', $texto);
    return ia_call_ollama_json($prompt);
}

function ia_experto_cuentas(string $texto): array {
    $prompt = build_prompt_with_text('experto_cuentas', $texto);
    return ia_call_ollama_json($prompt);
}

function ia_experto_fechas(string $texto): array {
    // IMPORTANTE: tu prompt usa ${fechaFormateada}. Sustitúyelo si procede.
    $hoy = (new DateTime('now', new DateTimeZone('Europe/Madrid')))->format('Y-m-d');
    $tpl = load_prompt('experto_fechas');
    $tpl = str_replace('${fechaFormateada}', $hoy, $tpl);
    $prompt = $tpl . "\n\n# TEXTO DEL SORTEO\n" . $texto;
    return ia_call_ollama_json($prompt);
}

function ia_tasador_precios(string $texto): array {
    $prompt = build_prompt_with_text('tasador_precios', $texto);
    return ia_call_ollama_json($prompt);
}

function ia_experto_premios(string $texto): array {
    $prompt = build_prompt_with_text('experto_premios', $texto);
    return ia_call_ollama_json($prompt);
}
