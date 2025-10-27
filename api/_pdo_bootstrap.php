<?php
// api/_pdo_bootstrap.php
// Gestor de conexión PDO V4 (Robusto)

// Aseguramos que los errores se muestren si algo falla (útil para _db_diag.php)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cargar configuración de BD
$configPath = __DIR__ . '/../config/db.php';
if (!file_exists($configPath)) {
    // Error fatal si no existe config/db.php
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'ok' => false,
        'error' => 'Error crítico: config/db.php no encontrado en ' . $configPath,
    ]);
    exit;
}
require_once $configPath;

/**
 * Intenta establecer la conexión PDO.
 * Basado en la Hoja de Ruta V4 (Prueba Socket y TCP).
 *
 * @return PDO
 * @throws PDOException
 */
function getPDOConnection() {
    
    // Opciones comunes de PDO
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 10 // 10 segundos de timeout
    ];

    $pdo = null;
    $errors = [];

    // --- INTENTO 1: SOCKET (Opción B de la Hoja de Ruta) ---
    if (defined('DB_SOCKET_PATH') && !empty(DB_SOCKET_PATH)) {
        try {
            $dsn_socket = sprintf(
                'mysql:unix_socket=%s;dbname=%s;charset=%s',
                DB_SOCKET_PATH,
                DB_NAME,
                DB_CHARSET
            );
            $pdo = new PDO($dsn_socket, DB_USER, DB_PASS, $options);
            return $pdo; // Éxito con Socket
        } catch (PDOException $e) {
            $errors[] = '[Socket] ' . $e->getMessage();
        }
    }

    // --- INTENTO 2: TCP (Opción A de la Hoja de Ruta) ---
    if (defined('DB_HOST') && !empty(DB_HOST)) {
        try {
            $dsn_tcp = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );
            $pdo = new PDO($dsn_tcp, DB_USER, DB_PASS, $options);
            return $pdo; // Éxito con TCP
        } catch (PDOException $e) {
            $errors[] = '[TCP] ' . $e->getMessage();
        }
    }

    // --- INTENTO 3: FALLBACK (Prueba 127.0.0.1 si DB_HOST no lo era) ---
    // (Mencionado en la Hoja de Ruta como prueba realizada)
    if (defined('DB_HOST') && DB_HOST !== '127.0.0.1' && DB_HOST !== 'localhost') {
         try {
            $dsn_tcp_local = sprintf(
                'mysql:host=127.0.0.1;port=%d;dbname=%s;charset=%s',
                DB_PORT, 
                DB_NAME, 
                DB_CHARSET
            );
            $pdo = new PDO($dsn_tcp_local, DB_USER, DB_PASS, $options);
            return $pdo; // Éxito con 127.0.0.1
        } catch (PDOException $e) {
            $errors[] = '[TCP-Fallback 127.0.0.1] ' . $e->getMessage();
        }
    }

    // Si todos los intentos fallan
    throw new PDOException("Fallaron todos los intentos de conexión: " . implode(' | ', $errors));
}

// Exponer la conexión (si no se incluye desde otro script que ya la define)
if (!isset($pdo)) {
    try {
        $pdo = getPDOConnection();
    } catch (PDOException $e) {
        // Error fatal si el bootstrap falla
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => false,
            'error' => 'Error de conexión PDO (Bootstrap)',
            'details' => $e->getMessage(),
            'config_host' => defined('DB_HOST') ? DB_HOST : 'NO_DEF',
            'config_port' => defined('DB_PORT') ? DB_PORT : 'NO_DEF',
            'config_socket' => defined('DB_SOCKET_PATH') ? DB_SOCKET_PATH : 'NO_DEF'
        ]);
        exit; // Detener ejecución si el bootstrap no conecta
    }
}
?>