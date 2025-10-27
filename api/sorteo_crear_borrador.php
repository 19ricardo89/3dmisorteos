<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0'); error_reporting(E_ALL);

function out($a,$c=200){ http_response_code($c); echo json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
set_exception_handler(function(Throwable $e){ out(['ok'=>false,'error'=>'Fatal: '.$e->getMessage()],500); });

/* === helpers === */
function base_url(): string {
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
  $root   = rtrim(dirname($_SERVER['SCRIPT_NAME']),'/\\');
  // asumimos que /api está justo bajo la raiz del sitio
  $root = preg_replace('~/api$~','',$root);
  return $scheme.'://'.$host.$root.'/';
}

$UPLOADS_DIR = realpath(__DIR__.'/..').'/uploads/sorteos';

/* === entrada === */
if ($_SERVER['REQUEST_METHOD']!=='POST') out(['ok'=>false,'error'=>'Método no permitido'],405);

$hasFile = isset($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name']);
if(!$hasFile) out(['ok'=>false,'error'=>'Falta archivo "image"'],400);

/* === DB === */
try{
  $pdo=null; $boot=__DIR__.'/_pdo_bootstrap.php';
  if(is_file($boot)){ require_once $boot; if(function_exists('pdo')) $pdo=pdo(); }
  if(!$pdo){
    $cfg=__DIR__.'/../config/db.php'; if(!is_file($cfg)) out(['ok'=>false,'error'=>'No se encontró config/db.php'],500);
    require_once $cfg; $dsn="mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
    $pdo=new PDO($dsn, DB_USER, DB_PASS??'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  }
}catch(Throwable $e){ out(['ok'=>false,'error'=>'Error PDO: '.$e->getMessage()],500); }

/* === crear sorteo borrador mínimo (ajusta si tienes NOT NULL obligatorios) === */
try{
  $pdo->beginTransaction();

  // Intenta con status; si falla (por schema), prueba sin él.
  try{
    $pdo->exec("INSERT INTO sorteos (status, created_at, updated_at) VALUES ('draft', NOW(), NOW())");
  }catch(Throwable $e){
    $pdo->exec("INSERT INTO sorteos (created_at) VALUES (NOW())");
  }

  $sorteoId = (int)$pdo->lastInsertId();
  if($sorteoId<=0) throw new RuntimeException('No se pudo crear el sorteo');

  // === guardar fichero ===
  if(!is_dir($UPLOADS_DIR) && !@mkdir($UPLOADS_DIR,0775,true)){
    throw new RuntimeException('No se pudo crear el directorio de uploads');
  }
  $dir = $UPLOADS_DIR.'/'.$sorteoId;
  if(!is_dir($dir) && !@mkdir($dir,0775,true)){
    throw new RuntimeException('No se pudo crear el directorio del sorteo');
  }

  $tmp  = $_FILES['image']['tmp_name'];
  $name = $_FILES['image']['name'];
  $fi   = new finfo(FILEINFO_MIME_TYPE);
  $mime = $fi->file($tmp) ?: ($_FILES['image']['type'] ?: 'image/jpeg');

  $map = [
    'image/jpeg' => 'jpg',
    'image/jpg'  => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
  ];
  $ext = $map[strtolower($mime)] ?? strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: 'jpg');

  $bytes = @file_get_contents($tmp);
  if($bytes===false) throw new RuntimeException('No se pudo leer el tmp file');
  $sha1  = sha1($bytes);

  $destRel = "uploads/sorteos/{$sorteoId}/original.$ext";
  $destAbs = realpath(__DIR__.'/..')."/$destRel";

  if(file_put_contents($destAbs, $bytes)===false){
    throw new RuntimeException('No se pudo mover el archivo');
  }

  $urlAbs = rtrim(base_url(),'/').'/'.$destRel;

  // === actualizar metadatos en sorteos ===
  $stmt=$pdo->prepare("UPDATE sorteos SET imagen_path_rel=?, imagen_url_abs=?, imagen_mime=?, imagen_ext=?, imagen_sha1=?, updated_at=NOW() WHERE id=?");
  $stmt->execute([$destRel,$urlAbs,$mime,$ext,$sha1,$sorteoId]);

  $pdo->commit();

  out(['ok'=>true,'sorteo_id'=>$sorteoId,'url_abs'=>$urlAbs,'mime'=>$mime,'ext'=>$ext]);
}catch(Throwable $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  out(['ok'=>false,'error'=>'Crear borrador falló: '.$e->getMessage()],500);
}
