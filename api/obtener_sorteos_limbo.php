<?php
// api/obtener_sorteos_limbo.php

header('Content-Type: application/json; charset=utf-8');
require_once 'configuracion_db.php';

try {
    // Buscamos todos los sorteos cuyo estado sea 'limbo' y los ordenamos por el más reciente primero.
    $sql = "
        SELECT 
            id, titulo, cuentas, categoria, valor, texto_original
        FROM sorteos 
        WHERE estado = 'limbo'
        ORDER BY created_at DESC
    ";
    
    $stmt = $pdo->query($sql);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Reorganizamos las cuentas para que sean un array de JavaScript
    foreach ($resultados as &$sorteo) {
        $sorteo['cuentas'] = $sorteo['cuentas'] ? explode(',', $sorteo['cuentas']) : [];
    }

    http_response_code(200);
    echo json_encode($resultados);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Error al obtener los sorteos del limbo: ' . $e->getMessage()]);
}
?>