<?php
// api/obtener_sorteo.php

header('Content-Type: application/json; charset=utf-8');
require_once 'configuracion_db.php';

// Validamos que se haya proporcionado un ID.
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'ID de sorteo no válido.']);
    exit;
}

$id_sorteo = (int)$_GET['id'];

try {
    // Preparamos la consulta para obtener todos los detalles de un sorteo específico.
    // CORRECCIÓN: Usamos 'status', que es el nombre correcto en la BD.
    $sql = "
        SELECT 
            id,
            titulo,
            cuentas,
            plataforma,
            link_publicacion,
            end_at_utc,
            categoria,
            status, 
            valor_premio,
            requisitos_json,
            prompts_json
        FROM sorteos 
        WHERE id = :id_sorteo
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id_sorteo', $id_sorteo, PDO::PARAM_INT);
    $stmt->execute();
    
    $sorteo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($sorteo) {
        // Para no romper el código del editor (JavaScript), que espera recibir 'estado',
        // renombramos aquí el campo antes de enviar la respuesta.
        if (isset($sorteo['status'])) {
            $sorteo['estado'] = $sorteo['status'];
            unset($sorteo['status']);
        }

        // Aseguramos que los campos JSON se devuelvan como objetos/arrays y no como strings.
        if ($sorteo['requisitos_json']) {
            $sorteo['requisitos_json'] = json_decode($sorteo['requisitos_json'], true);
        } else {
            $sorteo['requisitos_json'] = (object)[];
        }

        if ($sorteo['prompts_json']) {
            $sorteo['prompts_json'] = json_decode($sorteo['prompts_json'], true);
        } else {
            $sorteo['prompts_json'] = (object)[];
        }

        http_response_code(200); // OK
        echo json_encode($sorteo);
    } else {
        http_response_code(404); // Not Found
        echo json_encode(['status' => 'error', 'message' => 'Sorteo no encontrado.']);
    }

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>