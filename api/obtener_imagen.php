<?php
// api/obtener_imagen.php

require_once 'configuracion_db.php';

// Verificamos que se nos pida una imagen asociada a un ID de sorteo.
if (!isset($_GET['sorteo_id']) || !is_numeric($_GET['sorteo_id'])) {
    http_response_code(400); // Bad Request
    // Opcional: podrías mostrar una imagen de "no encontrado" por defecto.
    exit;
}

$id_sorteo = intval($_GET['sorteo_id']);

try {
    // 1. Primero, obtenemos el ID de la imagen principal desde la tabla 'sorteos'.
    $sql_get_img_id = "SELECT imagen_principal_id FROM sorteos WHERE id = ?";
    $stmt_get_img_id = $pdo->prepare($sql_get_img_id);
    $stmt_get_img_id->execute([$id_sorteo]);
    $resultado = $stmt_get_img_id->fetch();

    if (!$resultado || !$resultado['imagen_principal_id']) {
        http_response_code(404); // Not Found
        exit;
    }

    $id_imagen = $resultado['imagen_principal_id'];

    // 2. Ahora, obtenemos los datos binarios de la imagen desde la tabla 'sorteos_imagenes'.
    $sql_get_img_data = "SELECT datos_imagen FROM sorteos_imagenes WHERE id = ?";
    $stmt_get_img_data = $pdo->prepare($sql_get_img_data);
    $stmt_get_img_data->execute([$id_imagen]);
    
    // Vinculamos la columna de datos binarios a una variable.
    $stmt_get_img_data->bindColumn(1, $datos_imagen, PDO::PARAM_LOB);
    
    if ($stmt_get_img_data->fetch(PDO::FETCH_BOUND)) {
        // 3. Enviamos la cabecera correcta para que el navegador interprete la respuesta como una imagen.
        header('Content-Type: image/jpeg'); // Asumimos que todas las imágenes son JPEG.
        // 4. Imprimimos los datos binarios de la imagen.
        echo $datos_imagen;
    } else {
        http_response_code(404); // Not Found
        exit;
    }

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    // En caso de error, no enviamos JSON, sino que simplemente terminamos la ejecución.
    error_log('Error al obtener la imagen: ' . $e->getMessage());
    exit;
}
?>