<?php
declare(strict_types=1);
@ini_set('display_errors', '1');
@error_reporting(E_ALL);
@ini_set('zlib.output_compression','Off');
header('Content-Type: text/plain; charset=utf-8');

echo "=== PROBE VERBOSE ===\n\n";

require_once __DIR__ . '/_pdo_bootstrap.php';

try {
    $pdo = get_pdo();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Conexión PDO OK ✅\n";
    $ver = $pdo->query("SELECT VERSION()")->fetchColumn();
    echo "Version MySQL/MariaDB: $ver\n\n";

    // Helpers
    $exists = function(string $t) use($pdo){
        $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t");
        $q->execute([':t'=>$t]);
        return (int)$q->fetchColumn() > 0;
    };
    $getEngine = function(string $t) use($pdo){
        $q = $pdo->prepare("SELECT ENGINE FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t");
        $q->execute([':t'=>$t]);
        return (string)$q->fetchColumn();
    };

    // 1) Verificar existencia y ENGINE de 'sorteos'
    if (!$exists('sorteos')) {
        throw new RuntimeException("No existe tabla 'sorteos' en esta BD.");
    }
    $engineSorteos = $getEngine('sorteos');
    echo "ENGINE de 'sorteos': {$engineSorteos}\n";
    $canFK = (strtoupper($engineSorteos) === 'INNODB');

    // 2) Crear tablas destino con compatibilidad
    //    - Columnas INT(10) UNSIGNED para sorteo_id
    //    - JSON como LONGTEXT + CHECK JSON_VALID (best-effort)
    //    - FK solo si 'sorteos' es InnoDB (para evitar error 150)

    // 2.1 sorteos_prompts_historial
    if (!$exists('sorteos_prompts_historial')) {
        echo "Creando tabla 'sorteos_prompts_historial'...\n";
        $sql = "
            CREATE TABLE sorteos_prompts_historial (
              id               INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
              sorteo_id        INT(10) UNSIGNED NOT NULL,
              prompt           ENUM('extractor','cuentas','fechas','requisitos','premios','tasador') NOT NULL,
              ok               TINYINT(1) NOT NULL DEFAULT 0,
              modelo           VARCHAR(100) DEFAULT NULL,
              latencia_ms      INT(10) UNSIGNED DEFAULT NULL,
              resultado_json   LONGTEXT NOT NULL,
              creado_en        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              KEY idx_sorteo_prompt (sorteo_id, prompt)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        $pdo->exec($sql);
        echo "Tabla creada.\n";

        // Añadir FK si se puede
        if ($canFK) {
            echo "Añadiendo FK a 'sorteos_prompts_historial'...\n";
            try {
                $pdo->exec("
                    ALTER TABLE sorteos_prompts_historial
                    ADD CONSTRAINT fk_hist_sorteo
                    FOREIGN KEY (sorteo_id) REFERENCES sorteos(id)
                    ON DELETE CASCADE
                ");
                echo "FK añadido ✅\n";
            } catch (Throwable $e) {
                echo "Aviso: no se pudo añadir FK (continuo sin FK): ".$e->getMessage()."\n";
            }
        } else {
            echo "ENGINE de 'sorteos' no es InnoDB → creo sin FK.\n";
        }

        // CHECK JSON_VALID (best-effort)
        try {
            $pdo->exec("
                ALTER TABLE sorteos_prompts_historial
                ADD CONSTRAINT chk_hist_json CHECK (JSON_VALID(resultado_json))
            ");
            echo "CHECK JSON_VALID añadido.\n";
        } catch (Throwable $e) {
            echo "Aviso: no se pudo añadir CHECK JSON_VALID (ok en versiones antiguas): ".$e->getMessage()."\n";
        }
    } else {
        echo "Tabla 'sorteos_prompts_historial' ya existe.\n";
    }

    // 2.2 sorteos_ai
    if (!$exists('sorteos_ai')) {
        echo "Creando tabla 'sorteos_ai'...\n";
        $sql = "
            CREATE TABLE sorteos_ai (
              sorteo_id        INT(10) UNSIGNED NOT NULL,
              extractor_json   LONGTEXT NULL,
              cuentas_json     LONGTEXT NULL,
              fechas_json      LONGTEXT NULL,
              requisitos_json  LONGTEXT NULL,
              premios_json     LONGTEXT NULL,
              tasador_json     LONGTEXT NULL,
              actualizado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (sorteo_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        $pdo->exec($sql);
        echo "Tabla creada.\n";

        if ($canFK) {
            echo "Añadiendo FK a 'sorteos_ai'...\n";
            try {
                $pdo->exec("
                    ALTER TABLE sorteos_ai
                    ADD CONSTRAINT fk_ai_sorteo
                    FOREIGN KEY (sorteo_id) REFERENCES sorteos(id)
                    ON DELETE CASCADE
                ");
                echo "FK añadido ✅\n";
            } catch (Throwable $e) {
                echo "Aviso: no se pudo añadir FK (continuo sin FK): ".$e->getMessage()."\n";
            }
        } else {
            echo "ENGINE de 'sorteos' no es InnoDB → creo sin FK.\n";
        }

        foreach (['extractor_json','cuentas_json','fechas_json','requisitos_json','premios_json','tasador_json'] as $c) {
            try {
                $pdo->exec("ALTER TABLE sorteos_ai ADD CONSTRAINT chk_ai_{$c} CHECK (JSON_VALID({$c}))");
                echo "CHECK JSON_VALID {$c} añadido.\n";
            } catch (Throwable $e) {
                echo "Aviso: no se pudo añadir CHECK para {$c}: ".$e->getMessage()."\n";
            }
        }
    } else {
        echo "Tabla 'sorteos_ai' ya existe.\n";
    }

    // 3) Obtener sorteo_id válido
    $sid = (int)$pdo->query("SELECT id FROM sorteos ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($sid <= 0) {
        throw new RuntimeException("No hay filas en 'sorteos'. Sube una imagen para crear borrador y reintenta.");
    }
    echo "sorteo_id elegido: {$sid}\n";

    // 4) Inserciones de prueba
    $data = ['probe'=>true,'ts'=>time()];
    $json = json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

    echo "Insertando en 'sorteos_prompts_historial' y actualizando 'sorteos_ai'...\n";
    $pdo->beginTransaction();
    $pdo->prepare("
        INSERT INTO sorteos_prompts_historial
            (sorteo_id, prompt, ok, modelo, latencia_ms, resultado_json)
        VALUES (:sid, 'extractor', 1, 'probe', 123, :json)
    ")->execute([':sid'=>$sid, ':json'=>$json]);

    $pdo->exec("INSERT IGNORE INTO sorteos_ai (sorteo_id) VALUES ($sid)");
    $pdo->prepare("UPDATE sorteos_ai SET extractor_json = :json WHERE sorteo_id = :sid")
        ->execute([':json'=>$json, ':sid'=>$sid]);
    $pdo->commit();

    echo "INSERTs OK ✅\n\n";
    echo "Consulta rápida:\n";
    $r1 = $pdo->query("SELECT id, sorteo_id, prompt, modelo, creado_en FROM sorteos_prompts_historial ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    print_r($r1);
    $r2 = $pdo->query("SELECT sorteo_id, LENGTH(extractor_json) len_ext, actualizado_en FROM sorteos_ai WHERE sorteo_id = {$sid}")->fetch(PDO::FETCH_ASSOC);
    print_r($r2);

    echo "\nPROBE COMPLETADO ✅\n";

} catch (Throwable $e) {
    http_response_code(500);
    echo "\n--- ERROR CAPTURADO ---\n";
    echo $e->getMessage()."\n";
    echo "Archivo: ".$e->getFile()."\n";
    echo "Línea: ".$e->getLine()."\n";
    echo "Trace:\n".$e->getTraceAsString()."\n";
}
