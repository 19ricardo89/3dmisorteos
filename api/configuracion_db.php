<?php
// api/configuracion_db.php

// ======== ▼▼▼ AÑADE LA LÍNEA AQUÍ ▼▼▼ ========
define('GEMINI_API_KEY', 'AIzaSyDn0sXYLceyx8zpFumjrPCZQtQpLrG-hsk');
// ===============================================


// 1. --- DATOS DE CONEXIÓN A LA BASE DE DATOS ---
//    Reemplaza los valores de abajo con tus credenciales de la base de datos de Ionos.
define('DB_HOST', 'db5018730203.hosting-data.io');
define('DB_USER', 'dbu3705396');
define('DB_PASS', 'SaulRE31322');
define('DB_NAME', 'dbs14818859');
define('DB_PORT', '3306'); // Puerto estándar de MySQL/MariaDB

// 2. --- CONFIGURACIÓN DE LA CONEXIÓN (PDO) ---
//    Esta parte establece cómo nos conectaremos y manejaremos los errores.
$opciones_pdo = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
];

// 3. --- CREACIÓN DE LA INSTANCIA DE PDO ---
//    Este bloque `try-catch` intenta conectarse. Si falla, mostrará un error claro.
try {
    // === CAMBIO REALIZADO AQUÍ ===
    // Hemos añadido ';port=' . DB_PORT para asegurarnos de que se usa el puerto correcto.
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        $opciones_pdo
    );
} catch (PDOException $e) {
    // En un entorno de producción, sería mejor registrar este error en un archivo
    // en lugar de mostrarlo en pantalla por seguridad.
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'status' => 'error',
        'message' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]);
    exit;
}

// La variable $pdo ya está lista para ser usada en otros scripts que incluyan este archivo.