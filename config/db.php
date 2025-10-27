<?php
// config/db.php
// Configuración de la Base de Datos V4 (Compatible con IONOS)

/* ------------------------------------------------------------------------- */
/* OPCIÓN A: CONEXIÓN TCP (Recomendada para IONOS)                       */
/* (Rellena estos 5 valores con los datos de tu panel de IONOS)         */
/* ------------------------------------------------------------------------- */

define('DB_HOST', 'db5018730203.hosting-data.io'); // <-- ¡REEMPLAZAR! (El "Servidor" o "Host" de IONOS)
define('DB_PORT', 3306);                     // <-- REEMPLAZAR (El "Puerto", usualmente 3306)
define('DB_NAME', 'dbs14818859');             // <-- ¡REEMPLAZAR! (El "Nombre de la base de datos")
define('DB_USER', 'dbu3705396');               // <-- ¡REEMPLAZAR! (El "Usuario")
define('DB_PASS', 'SaulRE31322');     // <-- ¡REEMPLAZAR! (Tu contraseña de la BD)
define('DB_CHARSET', 'utf8mb4');


/* ------------------------------------------------------------------------- */
/* OPCIÓN B: CONEXIÓN POR SOCKET (Alternativa)                           */
/* (Solo si IONOS te proporciona una ruta de socket específica)         */
/* ------------------------------------------------------------------------- */

/**
 * Si IONOS te obliga a usar un Socket:
 * 1. Comenta todas las líneas de la OPCIÓN A (de DB_HOST a DB_CHARSET).
 * 2. Descomenta la línea de DB_SOCKET_PATH y pon la ruta correcta.
 * 3. Descomenta las líneas DB_NAME, DB_USER, DB_PASS y DB_CHARSET de abajo.
 */

// define('DB_SOCKET_PATH', '/path/to/mysql.sock'); // <-- REEMPLAZAR (Ruta del socket si aplica)
// define('DB_NAME', 'dbs14818859');             
// define('DB_USER', 'dbuXXXXXX');               
// define('DB_PASS', 'TuPasswordSecreto');     
// define('DB_CHARSET', 'utf8mb4');

?>