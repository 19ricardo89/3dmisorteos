<?php
// migracion.php (Script de un solo uso para importar datos)

// 1. --- CONFIGURACIÓN Y CONEXIÓN ---
set_time_limit(300); // Aumentamos el tiempo de ejecución a 5 minutos por si hay muchos datos.
header('Content-Type: text/plain; charset=utf-8');

echo "--- INICIO DEL SCRIPT DE MIGRACIÓN DE SORTEOS ---\n\n";

require_once 'api/configuracion_db.php'; // Nos conectamos a la BD.

// 2. --- LECTURA Y PROCESAMIENTO DEL ARCHIVO JAVASCRIPT ---
echo "1. Leyendo el archivo 'giveaways_new.js'...\n";
$js_content = file_get_contents('giveaways_new.js');
if ($js_content === false) {
    die("   -> ¡ERROR! No se pudo leer el archivo giveaways_new.js. Asegúrate de que está en la misma carpeta que este script.\n");
}

// Limpiamos el contenido para quedarnos solo con el JSON.
$json_content = str_replace('window.giveaways = ', '', $js_content);
$json_content = rtrim($json_content, ';');
$data = json_decode($json_content, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die("   -> ¡ERROR! El archivo giveaways_new.js no contiene un formato JSON válido.\n");
}
echo "   -> Archivo leído y procesado correctamente.\n\n";

// 3. --- FILTRADO E INSERCIÓN EN LA BASE DE DATOS ---
echo "2. Empezando la inserción en la base de datos...\n";
$hoy = new DateTime('now', new DateTimeZone('Europe/Madrid'));
$hoy->setTime(0, 0, 0); // Comparamos solo con la fecha, sin la hora.

$sorteos_insertados = 0;
$sorteos_descartados = 0;

$pdo->beginTransaction(); // Iniciamos una transacción para mayor seguridad.

try {
    // Preparamos la sentencia SQL una sola vez para mayor eficiencia.
    $sql = "
        INSERT INTO sorteos (
            titulo, estado, end_date, end_time, end_at_utc, categoria, valor, cuentas, legacy_id, created_at, updated_at
        ) VALUES (
            :titulo, 'publicado', :end_date, :end_time, :end_at_utc, :categoria, :valor, :cuentas, :legacy_id, NOW(), NOW()
        )
    ";
    $stmt = $pdo->prepare($sql);

    // Recorremos todos los sorteos del archivo.
    foreach ($data as $fecha => $sorteos_del_dia) {
        foreach ($sorteos_del_dia as $sorteo) {
            $fecha_sorteo = new DateTime($fecha);

            // La condición clave: solo importamos si la fecha es hoy o futura.
            if ($fecha_sorteo >= $hoy) {
                // Adaptamos los nombres de los campos del JS a los de la BD.
                $titulo = $sorteo['prize'] ?? 'Sorteo sin título';
                $end_date = $sorteo['date'] ?? $fecha;
                
                $end_time = null;
                if (!empty($sorteo['ends_at_time']) && preg_match('/(\d{2}:\d{2})/', $sorteo['ends_at_time'], $matches)) {
                    $end_time = $matches[1] . ':00';
                }

                $end_at_utc = $end_date . ' ' . ($end_time ?? '23:59:59');
                
                // Convertimos el precio a un formato numérico.
                $valor = null;
                if (isset($sorteo['price'])) {
                    $valor = floatval(str_replace(['€', ',', '~'], ['', '.', ''], $sorteo['price']));
                }
                
                $cuentas = isset($sorteo['accounts']) ? implode(',', $sorteo['accounts']) : null;
                $legacy_id = $sorteo['id'] ?? null; // Guardamos el ID antiguo por si sirve de referencia.
                $categoria = $sorteo['prize_category'] ?? null;

                // Ejecutamos la inserción.
                $stmt->execute([
                    ':titulo' => $titulo,
                    ':end_date' => $end_date,
                    ':end_time' => $end_time,
                    ':end_at_utc' => $end_at_utc,
                    ':categoria' => $categoria,
                    ':valor' => $valor,
                    ':cuentas' => $cuentas,
                    ':legacy_id' => $legacy_id
                ]);

                $sorteos_insertados++;
            } else {
                $sorteos_descartados++;
            }
        }
    }

    $pdo->commit(); // Si todo ha ido bien, confirmamos los cambios.
    echo "   -> Proceso finalizado.\n\n";

} catch (Exception $e) {
    $pdo->rollBack(); // Si algo falla, deshacemos todo.
    die("   -> ¡ERROR FATAL DURANTE LA INSERCIÓN! Se han deshecho todos los cambios. Error: " . $e->getMessage() . "\n");
}

// 4. --- RESUMEN FINAL ---
echo "--- RESULTADO DE LA MIGRACIÓN ---\n";
echo "✅ Sorteos insertados (fecha >= hoy): " . $sorteos_insertados . "\n";
echo "❌ Sorteos descartados (fecha < hoy): " . $sorteos_descartados . "\n";
echo "-------------------------------------\n\n";
echo "IMPORTANTE: Si el resultado es correcto, ya puedes ELIMINAR este archivo 'migracion.php' del servidor.\n";

?>