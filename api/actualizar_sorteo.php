<?php
// api/actualizar_sorteo.php

header('Content-Type: application/json; charset=utf-8');
require_once 'configuracion_db.php';

// Solo aceptamos peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido.']);
    exit;
}

// Leemos los datos JSON enviados desde el frontend
$json_input = file_get_contents('php://input');
$data = json_decode($json_input, true);

// Validamos que los datos necesarios estén presentes
if (!isset($data['id']) || !isset($data['titulo']) || !isset($data['fecha_fin'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos. Se requiere id, título y fecha.']);
    exit;
}

// Preparamos los datos para la actualización
$id = $data['id'];
$titulo = $data['titulo'];
$fecha_fin = $data['fecha_fin'];
$hora_fin = !empty($data['hora_fin']) ? $data['hora_fin'] : null;
$cuentas = !empty($data['cuentas']) ? implode(',', $data['cuentas']) : null;
$categoria = !empty($data['categoria']) ? $data['categoria'] : null;
$valor = !empty($data['valor']) ? $data['valor'] : null;
$end_at_utc = $fecha_fin . ' ' . ($hora_fin ? $hora_fin . ':00' : '23:59:59');

try {
    // Creamos la sentencia SQL para actualizar el sorteo
    $sql = "
        UPDATE sorteos SET
            titulo = ?,
            status = 'publicado',
            end_at_utc = ?,
            cuentas = ?,
            categoria = ?,
            valor_premio = ?,
            updated_at = NOW()
        WHERE id = ?
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $titulo,
        $end_at_utc,
        $cuentas,
        $categoria,
        $valor,
        $id
    ]);

    // Verificamos si la actualización fue exitosa
    if ($stmt->rowCount() > 0) {
        http_response_code(200); // OK
        echo json_encode(['status' => 'ok', 'message' => 'Sorteo actualizado y publicado con éxito.']);
    } else {
        http_response_code(404); // Not Found
        echo json_encode(['status' => 'error', 'message' => 'No se encontró el sorteo para actualizar o no hubo cambios.']);
    }

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Error al actualizar el sorteo: ' . $e->getMessage()]);
}
?>