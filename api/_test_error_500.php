<?php
// api/_test_error_500.php
// Script de diagnóstico para forzar la visualización de Errores Fatales (Error 500)

// --- PASO 1: Forzar que PHP muestre todos los errores ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Diagnóstico de Error 500</h1>";
echo "<p>Si ves esta línea, 'display_errors' funciona.</p>";
echo "<hr>";

// --- PASO 2: Probar la primera dependencia (Bootstrap de BD) ---
try {
    echo "<p>Probando 'require_once __DIR__ . /_pdo_bootstrap.php'...</p>";
    
    $bootstrap_path = __DIR__ . '/_pdo_bootstrap.php';
    if (!file_exists($bootstrap_path)) {
        echo "<p style='color:red; font-weight:bold;'>FALLO: El archivo no existe en: $bootstrap_path</p>";
    } else {
        require_once $bootstrap_path;
        echo "<p style='color:green; font-weight:bold;'>ÉXITO: _pdo_bootstrap.php cargado.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red; font-weight:bold;'>EXCEPCIÓN al cargar _pdo_bootstrap.php: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// --- PASO 3: Probar la segunda dependencia (Config de IA) ---
// Esta es la que probablemente esté fallando por permisos (open_basedir)
try {
    echo "<p>Probando 'require_once __DIR__ . /../config/ai_keys.php'...</p>";
    
    $ai_keys_path = __DIR__ . '/../config/ai_keys.php';
    
    // Verificamos si podemos "ver" el archivo
    if (!file_exists($ai_keys_path)) {
        echo "<p style='color:red; font-weight:bold;'>FALLO: El archivo no existe en: $ai_keys_path</p>";
    } elseif (!is_readable($ai_keys_path)) {
        echo "<p style='color:red; font-weight:bold;'>FALLO: El archivo existe PERO NO SE PUEDE LEER (¡Problema de permisos 'open_basedir'!).</p>";
    } else {
        // Intentamos incluirlo
        require_once $ai_keys_path;
        echo "<p style='color:green; font-weight:bold;'>ÉXITO: config/ai_keys.php cargado.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red; font-weight:bold;'>EXCEPCIÓN al cargar config/ai_keys.php: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Diagnóstico finalizado.</h2>";

?>