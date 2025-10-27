<?php
// test_conexion.php (Archivo temporal para verificar la conexión)

// Establece la cabecera para que la respuesta sea más legible en el navegador.
header('Content-Type: text/plain; charset=utf-8');

echo "--- Script de Verificación de Conexión a la Base de Datos ---\n\n";

// 1. Incluimos nuestro archivo de configuración.
//    Si hay algún error en las credenciales (en configuracion_db.php),
//    el script se detendrá allí y mostrará un mensaje de error JSON.
echo "1. Intentando incluir 'api/configuracion_db.php'...\n";
require_once 'api/configuracion_db.php';
echo "   -> Archivo incluido correctamente.\n\n";

// 2. Verificamos si la variable $pdo se creó con éxito.
echo "2. Comprobando si el objeto de conexión PDO existe...\n";
if (isset($pdo) && $pdo instanceof PDO) {
    echo "   -> ¡Éxito! El objeto PDO se ha creado.\n\n";
} else {
    echo "   -> ¡Error! El objeto PDO no se ha creado. Revisa 'configuracion_db.php'.\n";
    exit;
}

// 3. Realizamos una consulta de prueba simple.
echo "3. Ejecutando una consulta de prueba (SELECT 1)...\n";
try {
    $statement = $pdo->query('SELECT 1');
    $resultado = $statement->fetchColumn();

    if ($resultado == 1) {
        echo "   -> ¡Éxito! La consulta devolvió el valor esperado (1).\n\n";
        echo "------------------------------------------------------------------\n";
        echo "✅ ¡FELICIDADES! La conexión con la base de datos funciona perfectamente.\n";
        echo "------------------------------------------------------------------\n";
    } else {
        echo "   -> ¡Error! La consulta no devolvió el resultado esperado.\n";
    }
} catch (PDOException $e) {
    echo "   -> ¡Error al ejecutar la consulta!: " . $e->getMessage() . "\n";
}

echo "\n\n--- Fin del script de verificación ---\n";
echo "IMPORTANTE: Ahora que has verificado la conexión, puedes eliminar este archivo 'test_conexion.php' por seguridad.";

?>