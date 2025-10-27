<?php
// config/ia_client.php
require_once __DIR__ . '/ia.php';

function ia_call_ollama_json(string $prompt, ?string $model = null, ?float $temperature = null, int $timeout = IA_TIMEOUT): array {
    $url   = rtrim(OLLAMA_URL, '/') . '/api/generate';
    $model = $model ?: OLLAMA_MODEL;

    $payload = [
        'model'  => $model,
        'prompt' => $prompt,
        'format' => 'json',
        'stream' => false, // <-- una única respuesta
        'options' => [
            'temperature'    => $temperature ?? IA_TEMPERATURE,
            'num_ctx'        => IA_NUM_CTX,
            'repeat_penalty' => IA_REPEAT_PENALTY
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        throw new RuntimeException("Ollama HTTP error: $err");
    }
    $j = json_decode($raw, true);
    if (!is_array($j) || !isset($j['response'])) {
        throw new RuntimeException("Respuesta inesperada de Ollama: $raw");
    }

    // 'response' debe ser JSON válido gracias a format:'json'
    $out = json_decode($j['response'], true);
    if (!is_array($out)) {
        // Reintento 1 con instrucción dura de formato
        $payload['prompt'] = "Devuelve SOLO JSON válido. Nada de texto fuera del JSON.\n\n".$prompt;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $raw2 = curl_exec($ch);
        $err2 = curl_error($ch);
        curl_close($ch);
        if ($raw2 === false) throw new RuntimeException("Ollama HTTP error (reintento): $err2");
        $j2 = json_decode($raw2, true);
        $out = json_decode($j2['response'] ?? '', true);
        if (!is_array($out)) throw new RuntimeException("JSON inválido tras reintento. Respuesta: ".($j2['response'] ?? $raw2));
    }
    return $out;
}
