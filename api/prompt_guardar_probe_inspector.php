<?php
@ini_set('display_errors', '1');
@error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

echo "=== INSPECTOR DE CONFIGURACIÓN ===\n\n";

function listar_vars(): array {
    $vars = get_defined_vars();
    unset($vars['_SERVER'], $vars['_ENV'], $vars['_FILES'], $vars['_GET'], $vars['_POST']);
    return array_keys($vars);
}

try {
    $root = dirname(__DIR__);
    $cfgNew = $root . '/config/db.php';
    $cfgOld = __DIR__ . '/configuracion_db.php';

    echo "→ Incluyendo posibles configs...\n";
    if (is_file($cfgNew)) echo "Incluido: $cfgNew\n";
    if (is_file($cfgOld)) echo "Incluido: $cfgOld\n";

    // Capturamos variables antes y después
    $antes = array_keys($GLOBALS);
    if (is_file($cfgNew)) require_once $cfgNew;
    if (is_file($cfgOld)) require_once $cfgOld;
    $despues = array_keys($GLOBALS);

    $nuevas = array_diff($despues, $antes);
    echo "\n=== VARIABLES DEFINIDAS NUEVAS ===\n";
    print_r($nuevas);

    echo "\n=== TIPOS DE ESAS VARIABLES ===\n";
    foreach ($nuevas as $v) {
        if (in_array($v, ['GLOBALS','_SERVER','_ENV','_GET','_POST','_FILES','_COOKIE'])) continue;
        $val = $GLOBALS[$v];
        echo '$'.$v.' → '.gettype($val);
        if (is_object($val)) echo ' ('.get_class($val).')';
        echo "\n";
    }

} catch (Throwable $e) {
    echo "\n--- ERROR ---\n";
    echo $e->getMessage()."\n";
}
