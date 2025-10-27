<?php
// tests/smoke_all_modules.php
// Ejecuta: php tests/smoke_all_modules.php

require_once __DIR__ . '/../config/ia_client.php';

$tests = [
  'extractor_datos' => [
    'prompt' => <<<P
Devuelve SOLO JSON válido con la estructura:
{
  "texto_original": "string o null",
  "analisis_json": {}
}
Texto del sorteo (conserva TODO):
"SORTEO!! Síguenos y etiqueta a dos amigos. Fin el 30/10 a las 22:00. #giveaway https://misorteos.es"
P,
    'validate' => function($out){ return isset($out['texto_original']); }
  ],

  'experto_requisitos' => [
    'prompt' => <<<P
Devuelve SOLO JSON válido:
{"mentions_required": number|null, "share_in_stories": "si"|"no"|"opcional"|"desconocido"}
Texto: "Menciona a tres amigos y comparte en stories (opcional)."
P,
    'validate' => function($o){
      return isset($o['mentions_required'],$o['share_in_stories']) && in_array($o['share_in_stories'],['si','no','opcional','desconocido'],true);
    }
  ],

  'experto_cuentas' => [
    'prompt' => <<<P
Devuelve SOLO JSON válido:
{"cuentas": ["@usuario1","@usuario2"] | null}
Texto: "Participa con @Misorteos_ES y @MarcaOficial. Síguenos."
P,
    'validate' => function($o){ return array_key_exists('cuentas',$o); }
  ],

  'experto_fechas' => [
    'prompt' => <<<P
Devuelve SOLO JSON válido:
{
  "date": "YYYY-MM-DD" | null,
  "ends_at_time": "HH:MMh" | null,
  "is_priority_time": boolean,
  "end_original": "string|null",
  "end_at_utc": "string|null"
}
Texto: "Finaliza el 30/10 a las 22:00, ganador el 31/10."
P,
    'validate' => function($o){
      return isset($o['date'],$o['is_priority_time']) && array_key_exists('end_at_utc',$o);
    }
  ],

  'tasador_precios' => [
    'prompt' => <<<P
Devuelve SOLO JSON válido: {"valor": number|null}
Texto: "Premio valorado entre 1000€ y 1500€."
P,
    'validate' => function($o){ return array_key_exists('valor',$o); }
  ],

  'experto_premios' => [
    'prompt' => <<<P
Devuelve SOLO JSON válido:
{"titulo": string|null, "categoria": string|null}
Texto: "Regalamos una Nintendo Switch OLED."
P,
    'validate' => function($o){ return isset($o['titulo']) && array_key_exists('categoria',$o); }
  ],
];

$fail = 0;
foreach ($tests as $name => $conf) {
  echo "=== $name ===\n";
  try {
    $out = ia_call_ollama_json($conf['prompt'], 'gemma3:4b-it-qat', 0.25, 30);
    $ok  = ($conf['validate'])($out);
    echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
    echo $ok ? "✅ OK\n\n" : "❌ FAIL (esquema)\n\n";
    if (!$ok) $fail++;
  } catch (Throwable $e) {
    echo "❌ ERROR: ".$e->getMessage()."\n\n";
    $fail++;
  }
}

exit($fail > 0 ? 1 : 0);
