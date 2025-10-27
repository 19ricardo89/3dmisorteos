<?php
// api/sorteo_guardar.php (v1.1 - Soporte para Publicación Directa)
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

try {
    // ========= CONEXIÓN (ajusta a tu bootstrap si es distinto) =========
    // (Asegúrate de que _pdo_bootstrap.php funciona correctamente)
    require_once __DIR__ . '/_pdo_bootstrap.php';
    /** @var PDO $pdo */
    if (!isset($pdo)) {
        if (function_exists('pdo')) { $pdo = pdo(); } // Intenta obtenerlo de la función pdo()
        else if(function_exists('get_pdo')) { $pdo = get_pdo(); } // Intenta obtenerlo de get_pdo()
        if (!isset($pdo) || !($pdo instanceof PDO)) {
            throw new RuntimeException('No se pudo inicializar PDO desde _pdo_bootstrap.php.');
        }
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ========= INPUT =========
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') throw new RuntimeException('JSON vacío.');
    $in  = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    $sorteo_id = isset($in['sorteo_id']) ? (int)$in['sorteo_id'] : 0;
    if ($sorteo_id <= 0) throw new InvalidArgumentException('sorteo_id inválido.');

    $publish = !empty($in['publish']); // Flag para indicar si se publica

    // ========= LECTURA PREVIA =========
    $stmt = $pdo->prepare("SELECT id, estado, status FROM sorteos WHERE id=:id LIMIT 1");
    $stmt->execute([':id'=>$sorteo_id]);
    $rowSorteo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$rowSorteo) throw new RuntimeException('Sorteo no encontrado.');

    // *** NUEVA LÓGICA: SI SOLO SE PIDE PUBLICAR ***
    if ($publish && count($in) <= 2) { // Si solo viene sorteo_id y publish=true
        if ($rowSorteo['estado'] === 'borrador' || $rowSorteo['estado'] === 'limbo') {
            $pdo->beginTransaction();
            $updateStmt = $pdo->prepare("UPDATE sorteos SET estado = 'publicado', status = 'active', updated_at = NOW() WHERE id = :id");
            $updateStmt->execute([':id' => $sorteo_id]);
            $pdo->commit();
            echo json_encode(['ok' => true, 'sorteo_id' => $sorteo_id, 'action' => 'published'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            exit;
        } else {
             // Si ya estaba publicado o descartado, simplemente confirmamos OK sin cambiar nada.
            echo json_encode(['ok' => true, 'sorteo_id' => $sorteo_id, 'action' => 'already_processed', 'current_estado' => $rowSorteo['estado']], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            exit;
        }
    }

    // *** LÓGICA ORIGINAL PARA GUARDAR DATOS COMPLETOS (Modo Manual/Edición) ***
    $premios    = $in['premios']    ?? null;
    $cuentasJ   = $in['cuentas']    ?? null;
    $fechas     = $in['fechas']     ?? null;
    $tasador    = $in['tasador']    ?? null;
    $requisitos = $in['requisitos'] ?? null;
    $extractor  = $in['extractor']  ?? null;
    $meta       = $in['meta']       ?? null;

    // redundancias planas opcionales
    $end_date   = $in['end_date']   ?? ($fechas['end_date']   ?? null);
    $end_time   = $in['end_time']   ?? ($fechas['end_time']   ?? null);

    // --- Lectura de datos AI existentes ---
    $stmt = $pdo->prepare("SELECT * FROM sorteos_ai WHERE sorteo_id=:id LIMIT 1");
    $stmt->execute([':id'=>$sorteo_id]);
    $rowAI = $stmt->fetch(PDO::FETCH_ASSOC);

    // helper json canon
    $canon = function($v){
        if ($v === null) return null;
        if (is_string($v)) {
            $tmp = json_decode($v, true);
            // Si no es JSON válido, lo guardamos como un objeto con 'value'
            if ($tmp === null && json_last_error() !== JSON_ERROR_NONE) {
                return json_encode(['value'=>$v], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            }
            // Si es JSON válido (o null/bool/num como string), re-codificamos canónicamente
            return json_encode($tmp, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        }
        // Si ya es array/objeto, lo codificamos
        return json_encode($v, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    };

    // ========= MAPEO A COLUMNAS DE `sorteos` (Igual que antes) =========
    $titulo = null;
    if (is_array($premios)) { $titulo = $premios['titulo'] ?? $premios['principal'] ?? $premios['premio'] ?? null; }

    $cuentas_str = null;
    if (is_array($cuentasJ)) {
        $arr = $cuentasJ['cuentasDetectadas'] ?? $cuentasJ['cuentas'] ?? [];
        if (is_array($arr) && $arr) $cuentas_str = implode(', ', $arr);
    }

    $mentions_required = null;
    $share_in_stories  = null;
    $hasOpcional = function($source) : bool { /* ... (misma función que antes) ... */
        if ($source === null) return false;
        if (is_array($source)) { $txt = implode(' ', array_map(function($x){ return is_string($x) ? $x : json_encode($x, JSON_UNESCAPED_UNICODE); }, $source));
        } else { $txt = (string)$source; }
        $txt = mb_strtolower($txt, 'UTF-8');
        return (bool)preg_match('/\bopcion(?:al|ales)?\b/u', $txt);
    };
    if (is_array($requisitos)) {
        if (isset($requisitos['menciones']) && is_numeric($requisitos['menciones'])) { $mentions_required = max(0, (int)$requisitos['menciones']); }
        elseif(isset($requisitos['mentions_required']) && is_numeric($requisitos['mentions_required'])) { $mentions_required = max(0, (int)$requisitos['mentions_required']); } // Añadido por si viene con este nombre

        if (isset($requisitos['compartir'])) { $share_in_stories = $requisitos['compartir'] ? 'si' : 'no'; }
        elseif(isset($requisitos['share_in_stories'])) { $share_in_stories = $requisitos['share_in_stories']; } // Añadido

        $detalles = $requisitos['detalle'] ?? $requisitos['detalles'] ?? null;
        $acciones = $requisitos['acciones'] ?? null;
        $listaReq = $requisitos['requisitos'] ?? null;
        if ($hasOpcional($detalles) || $hasOpcional($acciones) || $hasOpcional($listaReq)) { $share_in_stories = 'opcional'; }
    }
    if ($share_in_stories === null) {
        $extraTxt = null;
        if (is_array($extractor)) { $extraTxt = $extractor['texto_original'] ?? $extractor['texto'] ?? null; }
        if ($hasOpcional($extraTxt)) { $share_in_stories = 'opcional'; }
        else { $share_in_stories = 'desconocido'; }
    }
    // Asegurar valor válido para enum
    if (!in_array($share_in_stories, ['si', 'no', 'opcional', 'desconocido'])) {
        $share_in_stories = 'desconocido';
    }


    $categoria = null;
    // Prioridad: datos del editor; si no, extractor; si no, meta
    if (!empty($in['categoriaKey'])) { $categoria = (string)$in['categoriaKey']; }
    elseif (is_array($extractor) && !empty($extractor['categoria'])) { $categoria = (string)$extractor['categoria']; }
    elseif (is_array($meta) && !empty($meta['categoria_key'])) { $categoria = (string)$meta['categoria_key']; }


    $valor = null;
    if (is_array($tasador)) {
        if (isset($tasador['valor']) && is_numeric($tasador['valor'])) { $valor = (float)$tasador['valor']; }
        elseif (isset($tasador['valorEstimado']) && is_numeric($tasador['valorEstimado'])) { $valor = (float)$tasador['valorEstimado']; }
        elseif (isset($tasador['ValorEstimado']) && is_numeric($tasador['ValorEstimado'])) { $valor = (float)$tasador['ValorEstimado']; }
    }
    // Permitir override desde el input si viene
     if (isset($in['valor']) && is_numeric($in['valor'])) { $valor = (float)$in['valor']; }


    $end_date = $end_date ?: null; // Ya viene del input o de $fechas
    $end_time = $end_time ?: null; // Ya viene del input o de $fechas

    $end_original = null;
    if (is_array($fechas)) { $end_original = $fechas['end_original'] ?? null; }

    $end_at_utc = null;
    if (is_array($fechas) && !empty($fechas['end_at_utc'])) { $end_at_utc = (string)$fechas['end_at_utc']; }
    elseif ($end_date && $end_time) {
        try {
            // Asegurarse de que la hora tenga segundos
            $time_parts = explode(':', $end_time);
            $full_time = count($time_parts) === 2 ? $end_time . ':00' : $end_time;
            $dtLocal = new DateTime($end_date . ' ' . $full_time, new DateTimeZone('Europe/Madrid'));
            $dtLocal->setTimezone(new DateTimeZone('UTC'));
            $end_at_utc = $dtLocal->format('Y-m-d H:i:s');
        } catch (Throwable $e) { /* si falla, lo dejamos NULL */ }
    }


    $texto_original = null;
    $etiquetas     = null;
    if (is_array($extractor)) {
        $texto_original = $extractor['texto_original'] ?? $extractor['texto'] ?? null;
        $tags_array = $extractor['analisis_json']['hashtags'] ?? $extractor['hashtags'] ?? null;
        if (is_array($tags_array)) { $etiquetas = implode(', ', $tags_array); }
    }

    $status = $rowSorteo['status']; // Mantener status actual por defecto
    $estado = $rowSorteo['estado']; // Mantener estado actual por defecto
    if ($publish) {
        $status = 'active';
        $estado = 'publicado';
    } else {
        // Si no se publica explícitamente y estaba en borrador/limbo, se queda así.
        // Si ya estaba publicado/descartado, NO lo cambiamos a borrador.
        if ($estado !== 'publicado' && $estado !== 'descartado') {
             $estado = 'borrador'; // Guardado manual desde editor = borrador
             $status = 'hidden';   // O el status que uses para borradores
        }
    }


    $analisis_struct = ['premios'=>$premios, 'cuentas'=>$cuentasJ, 'fechas'=>$fechas, 'tasador'=>$tasador, 'requisitos'=>$requisitos, 'extractor'=>$extractor, 'meta'=>$meta ];
    $analisis_json = json_encode($analisis_struct, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

    // ========= UPSERT EN sorteos_ai (snapshot completo) =========
    $pdo->beginTransaction();

    if ($rowAI) { // UPDATE existente
        // Solo actualiza los campos que vienen en el payload $in (no sobrescribe con null si no vienen)
        $ai_sets = []; $ai_params = [':id' => $sorteo_id];
        if (isset($in['extractor']))  { $ai_sets[] = "extractor_json = :extractor_json";   $ai_params[':extractor_json'] = $canon($extractor); }
        if (isset($in['cuentas']))    { $ai_sets[] = "cuentas_json = :cuentas_json";       $ai_params[':cuentas_json'] = $canon($cuentasJ); }
        if (isset($in['fechas']))     { $ai_sets[] = "fechas_json = :fechas_json";         $ai_params[':fechas_json'] = $canon($fechas); }
        if (isset($in['requisitos'])) { $ai_sets[] = "requisitos_json = :requisitos_json"; $ai_params[':requisitos_json'] = $canon($requisitos); }
        if (isset($in['premios']))    { $ai_sets[] = "premios_json = :premios_json";       $ai_params[':premios_json'] = $canon($premios); }
        if (isset($in['tasador']))    { $ai_sets[] = "tasador_json = :tasador_json";       $ai_params[':tasador_json'] = $canon($tasador); }

        if (!empty($ai_sets)) {
            $ai_sets[] = "actualizado_en = NOW()";
            $sql = "UPDATE sorteos_ai SET " . implode(', ', $ai_sets) . " WHERE sorteo_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ai_params);
        }
    } else { // INSERT nuevo
        $sql = "INSERT INTO sorteos_ai
                (sorteo_id, extractor_json, cuentas_json, fechas_json, requisitos_json, premios_json, tasador_json, actualizado_en)
                VALUES
                (:id, :extractor_json, :cuentas_json, :fechas_json, :requisitos_json, :premios_json, :tasador_json, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id'              => $sorteo_id,
            ':extractor_json'  => $canon($extractor), ':cuentas_json'    => $canon($cuentasJ),
            ':fechas_json'     => $canon($fechas),    ':requisitos_json' => $canon($requisitos),
            ':premios_json'    => $canon($premios),   ':tasador_json'    => $canon($tasador),
        ]);
    }

    // ========= UPDATE `sorteos` (columnas planas) =========
    $sets = []; $params = [':id'=>$sorteo_id];
    $apply = function(string $col, $val) use (&$sets,&$params) {
        // Permitimos guardar NULL explícitamente si viene del mapeo
        if ($val !== null) { $sets[] = "$col = :$col"; $params[":$col"] = $val; }
        // Si quieres que solo actualice si $val no es '' (string vacío), añade: else if ($val === '') { ... }
    };

    // Aplicar valores mapeados (sobrescribirán los existentes si no son null)
    $apply('titulo', $titulo);
    $apply('cuentas', $cuentas_str);
    if ($mentions_required !== null) $apply('mentions_required', $mentions_required);
    $apply('share_in_stories', $share_in_stories); // Siempre tiene valor ('desconocido' como mínimo)
    $apply('categoria', $categoria);
    if ($valor !== null) $apply('valor', number_format((float)$valor, 2, '.', '')); else $apply('valor', null); // Permite poner valor a NULL
    $apply('end_date', $end_date);
    $apply('end_time', $end_time);
    $apply('end_original', $end_original);
    $apply('texto_original', $texto_original);
    $apply('etiquetas', $etiquetas);
    $apply('end_at_utc', $end_at_utc);
    $apply('status', $status); // Actualiza status según $publish
    $apply('estado', $estado); // Actualiza estado según $publish
    $apply('analisis_json', $analisis_json); // Siempre actualiza el resumen

    // Timestamps
    $sets[] = "updated_at = NOW()"; // Siempre actualiza updated_at
    if ($publish || empty($rowSorteo['analizado_en'])) { $sets[] = "analizado_en = NOW()"; } // Marcar como analizado si se publica o no lo estaba

    if (!empty($sets)) {
        $sql = "UPDATE sorteos SET ".implode(', ', $sets)." WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    $pdo->commit();

    echo json_encode(['ok' => true, 'sorteo_id' => $sorteo_id, 'action' => 'saved', 'publish' => $publish, 'applied_cols' => array_keys($params)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO) { if ($pdo->inTransaction()) $pdo->rollBack(); }
    // Devolver el error real para depuración
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage(), 'trace' => $e->getTraceAsString()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
?>