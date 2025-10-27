<?php
@ini_set('display_errors', '1');
@error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

echo "=== DEBUG probe ===\n\n";

try {
    require_once __DIR__ . '/_pdo_bootstrap.php';
    echo "Archivo _pdo_bootstrap.php cargado ✅\n";

    if (!function_exists('get_pdo')) {
        throw new Exception("❌ No se definió get_pdo()");
    }

    $pdo = get_pdo();
    echo "✅ get_pdo() ejecutado.\n";

    if ($pdo instanceof PDO) {
        echo "✅ Obtenido PDO con éxito.\n";
        $ver = $pdo->query("SELECT VERSION()")->fetchColumn();
        echo "Versión MySQL: $ver\n";
        echo "Prueba SELECT 1...\n";
        $pdo->query("SELECT 1");
        echo "SELECT OK ✅\n";
    } else {
        throw new Exception("get_pdo() devolvió tipo: " . gettype($pdo));
    }

} catch (Throwable $e) {
    echo "\n--- ERROR CAPTURADO ---\n";
    echo $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}
