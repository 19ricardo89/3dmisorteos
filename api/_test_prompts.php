<?php
// api/_test_prompts.php
// Diagnóstico de lectura de prompts (Hoja de Ruta V4)

header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "--- DIAGNÓSTICO DE LECTURA DE PROMPTS V4 --- \n\n";

$prompts_a_buscar = [
    'extractor_datos',
    'experto_cuentas',
    'experto_fechas',
    'experto_requisitos',
    'experto_premios',
    'tasador_precios'
];

$ruta_primaria = __DIR__ . '/../config/prompts/';
$ruta_fallback = __DIR__ . '/prompts/';

echo "Ruta Primaria (config): " . realpath($ruta_primaria) . "\n";
echo "Ruta Fallback (api):   " . realpath($ruta_fallback) . "\n\n";

$todo_ok = true;

foreach ($prompts_a_buscar as $prompt) {
    $nombre_archivo = $prompt . '.txt';
    $path_primario = $ruta_primaria . $nombre_archivo;
    $path_fallback = $ruta_fallback . $nombre_archivo;
    
    echo "Buscando '$prompt'...\n";
    
    if (file_exists($path_primario)) {
        $contenido = file_get_contents($path_primario);
        $longitud = mb_strlen($contenido);
        echo "  [OK] Encontrado en (Primaria) config/prompts/$nombre_archivo (Longitud: $longitud chars)\n";
    } elseif (file_exists($path_fallback)) {
        $contenido = file_get_contents($path_fallback);
        $longitud = mb_strlen($contenido);
        echo "  [OK] Encontrado en (Fallback) api/prompts/$nombre_archivo (Longitud: $longitud chars)\n";
    } else {
        echo "  [ERROR] NO ENCONTRADO. Ni en config/prompts/ ni en api/prompts/.\n";
        $todo_ok = false;
    }
}

echo "\n--- RESULTADO ---\n";
if ($todo_ok) {
    echo "ÉXITO: Todos los 6 prompts V4 fueron localizados.\n";
} else {
    echo "FALLO: Faltan uno o más archivos de prompts. Revisa las rutas.\n";
}

?>