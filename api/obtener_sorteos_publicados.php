<?php
// api/obtener_sorteos_publicados.php

header('Content-Type: application/json; charset=utf-8');
require_once 'configuracion_db.php';

try {
    // CORRECCIÓN FINAL BASADA EN EL ARCHIVO sorteos.sql:
    // 1. Usamos 'estado' para filtrar.
    // 2. Usamos 'valor' para el precio del premio y lo renombramos a 'price'.
    $sql = "
        SELECT 
            id, 
            titulo AS prize, 
            cuentas AS accounts, 
            valor AS price,
            categoria AS prize_category,
            DATE(end_at_utc) AS date,
            TIME(end_at_utc) AS ends_at_time
        FROM sorteos 
        WHERE estado = 'publicado'
    ";
    
    $stmt = $pdo->query($sql);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Reorganizamos los datos en el formato que espera el JavaScript del calendario.
    $sorteos_agrupados = [];
    foreach ($resultados as $sorteo) {
        $fecha = $sorteo['date'];
        if (!isset($sorteos_agrupados[$fecha])) {
            $sorteos_agrupados[$fecha] = [];
        }
        
        $sorteo['accounts'] = $sorteo['accounts'] ? explode(',', $sorteo['accounts']) : [];
        
        $hora_fin_24h = (int) substr($sorteo['ends_at_time'], 0, 2);
        $sorteo['is_priority_time'] = ($hora_fin_24h < 23);

        $sorteos_agrupados[$fecha][] = $sorteo;
    }

    http_response_code(200); // OK
    echo json_encode($sorteos_agrupados);

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Error al obtener los sorteos: ' . $e->getMessage()]);
}
?>