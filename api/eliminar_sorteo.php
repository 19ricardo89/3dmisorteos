<?php
// api/eliminar_sorteo.php

header('Content-Type: application/json; charset=utf-8');
require_once 'configuracion_db.php';

// Solo aceptamos peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido.']);
    exit;
}

$json_input = file_get_contents('php://input');
$data = json_decode($json_input, true);

if (!isset($data['id']) || !is_numeric($data['id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID de sorteo no proporcionado o inválido.']);
    exit;
}

$id_sorteo = intval($data['id']);

$pdo->beginTransaction();

try {
    // 1. Obtenemos el ID de la imagen asociada al sorteo
    $stmt_get_img = $pdo->prepare("SELECT imagen_principal_id FROM sorteos WHERE id = ?");
    $stmt_get_img->execute([$id_sorteo]);
    $imagen = $stmt_get_img->fetch();
    $id_imagen = $imagen ? $imagen['imagen_principal_id'] : null;

    // 2. Eliminamos el sorteo de la tabla 'sorteos'
    $stmt_del_sorteo = $pdo->prepare("DELETE FROM sorteos WHERE id = ?");
    $stmt_del_sorteo->execute([$id_sorteo]);
    $filas_afectadas = $stmt_del_sorteo->rowCount();

    // 3. Si tenía imagen asociada y el sorteo se borró, la eliminamos también
    if ($id_imagen && $filas_afectadas > 0) {
        $stmt_del_img = $pdo->prepare("DELETE FROM sorteos_imagenes WHERE id = ?");
        $stmt_del_img->execute([$id_imagen]);
    }
    
    $pdo->commit();

    if ($filas_afectadas > 0) {
        http_response_code(200); // OK
        echo json_encode(['status' => 'ok', 'message' => 'Borrador de sorteo eliminado correctamente.']);
    } else {
        http_response_code(404); // Not Found
        echo json_encode(['status' => 'error', 'message' => 'No se encontró el sorteo para eliminar.']);
    }

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Error al eliminar el sorteo: ' . $e->getMessage()]);
}
?>