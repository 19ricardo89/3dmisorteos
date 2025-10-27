<?php
// api/_db_diag.php
// Herramienta de diagnóstico V4 (Paso 3.1)

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate'); // No cachear resultados

$configPath = __DIR__ . '/../config/db.php';
$bootstrapPath = __DIR__ . '/_pdo_bootstrap.php';
$report = ['ok' => false];

// 1. Verificar config/db.php
if (!file_exists($configPath)) {
    $report['error'] = 'FATAL: config/db.php no existe.';
    echo json_encode($report);
    exit;
}
require_once $configPath; // Cargar credenciales para mostrarlas (sin pass)

$report['config_check'] = 'config/db.php cargado.';
$report['config_host'] = defined('DB_HOST') ? DB_HOST : 'NO_DEFINIDO (Usará Socket)';
$report['config_port'] = defined('DB_PORT') ? DB_PORT : 'NO_DEFINIDO';
$report['config_db'] = defined('DB_NAME') ? DB_NAME : 'NO_DEFINIDO';
$report['config_user'] = defined('DB_USER') ? DB_USER : 'NO_DEFINIDO';
$report['config_charset'] = defined('DB_CHARSET') ? DB_CHARSET : 'NO_DEFINIDO';
$report['config_socket'] = defined('DB_SOCKET_PATH') ? DB_SOCKET_PATH : 'NO_DEFINIDO (Usará TCP)';

// 2. Verificar _pdo_bootstrap.php
if (!file_exists($bootstrapPath)) {
    $report['error'] = 'FATAL: api/_pdo_bootstrap.php no existe.';
    echo json_encode($report);
    exit;
}

// 3. Intentar conexión usando el bootstrap
// Usamos ob_start/ob_get_clean para capturar cualquier 'echo' de error
// que el bootstrap pueda generar (como el JSON de 'die()')
ob_start();
$pdo_connection = null;
$bootstrap_error = null;

try {
    // Incluir el bootstrap
    require_once $bootstrapPath; 
    
    // Si $pdo está definido y es un objeto PDO, la conexión fue exitosa
    if (isset($pdo) && $pdo instanceof PDO) {
        $pdo_connection = $pdo;
    } else {
        $bootstrap_error = 'Error: _pdo_bootstrap.php cargado pero no definió $pdo.';
    }

} catch (Exception $e) {
    // Capturar cualquier excepción que el bootstrap no haya manejado
    $bootstrap_error = 'Excepción capturada durante el bootstrap: ' . $e->getMessage();
    $report['error_trace'] = $e->getTraceAsString();
}

$output = ob_get_clean();

// 4. Analizar resultados
if ($pdo_connection) {
    $report['ok'] = true;
    $report['connection_status'] = 'Conexión PDO exitosa.';
    
    // Obtener info del servidor
    try {
        $report['server_version'] = $pdo_connection->getAttribute(PDO::ATTR_SERVER_VERSION);
        $report['client_version'] = $pdo_connection->getAttribute(PDO::ATTR_CLIENT_VERSION);
        $report['connection_type'] = $pdo_connection->getAttribute(PDO::ATTR_CONNECTION_STATUS);

        // Prueba de consulta simple
        $stmt = $pdo_connection->query('SELECT 1 + 1 AS result');
        $report['query_test'] = $stmt->fetch();
    } catch (PDOException $e) {
        $report['ok'] = false;
        $report['error'] = 'Conectado, pero falló la consulta de prueba.';
        $report['error_message'] = $e->getMessage();
    }
    
} else {
    // Falló la conexión
    $report['error'] = $bootstrap_error ?: 'Error de conexión desconocido.';
    
    // Si el bootstrap hizo 'echo' de un JSON de error
    if (!empty($output)) {
        $json_output = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($json_output['error'])) {
            // Es un JSON de error del bootstrap, fusionamos
            $report = array_merge($report, $json_output);
            $report['error'] = 'Error detectado por _pdo_bootstrap: ' . $json_output['error'];
        } else {
            // No es JSON, es un warning de PHP u otro
            $report['raw_output_bootstrap'] = $output;
        }
    }
}

// Devolver el reporte de diagnóstico
echo json_encode($report);
?>