<?php
declare(strict_types=1);

/**
 * MISORTEOS · IA V4 — sorteo_leer.php
 * Lee un sorteo por id y devuelve los campos necesarios para el editor.
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0'); error_reporting(E_ALL);

function out($arr, int $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

try{
  $pdo=null; 
  $boot=__DIR__.'/_pdo_bootstrap.php';
  if(is_file($boot)){ require_once $boot; if(function_exists('pdo')) $pdo=pdo(); }

  if(!$pdo){
    $cfg=__DIR__.'/../config/db.php';
    if(!is_file($cfg)) out(['ok'=>false,'error'=>'Falta config/db.php'],500);
    require_once $cfg;
    $dsn="mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
    $pdo=new PDO($dsn, DB_USER, DB_PASS??'', [
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
  }
}catch(Throwable $e){
  out(['ok'=>false,'error'=>'PDO: '.$e->getMessage()],500);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($id<=0) out(['ok'=>false,'error'=>'Falta id'],400);

$st=$pdo->prepare("
  SELECT
    id, titulo, cuentas, categoria, valor,
    end_date, end_time, end_at_utc, end_original,
    mentions_required, share_in_stories,
    texto_original, prompts_json
  FROM sorteos
  WHERE id=? LIMIT 1
");
$st->execute([$id]);
$row=$st->fetch();
if(!$row) out(['ok'=>false,'error'=>'No existe sorteo'],404);

/* formateos ligeros para el editor */
function ddmmyyyy(?string $ymd): ?string {
  if(!$ymd) return null;
  if(!preg_match('~^\d{4}-\d{2}-\d{2}$~',$ymd)) return null;
  [$y,$m,$d]=explode('-',$ymd);
  return $d.'/'.$m.'/'.$y;
}
function hhmm(?string $hms): ?string {
  if(!$hms) return null;
  if(!preg_match('~^\d{2}:\d{2}(:\d{2})?$~',$hms)) return null;
  return substr($hms,0,5);
}

$payload = [
  'id'                => (int)$row['id'],
  'titulo'            => (string)($row['titulo'] ?? ''),
  'cuentas'           => (string)($row['cuentas'] ?? ''),
  'categoria'         => $row['categoria'] ?? null,     // slug
  'valor'             => is_null($row['valor']) ? null : (float)$row['valor'],
  'end_date'          => $row['end_date'] ?? null,
  'end_time'          => $row['end_time'] ?? null,
  'end_at_utc'        => $row['end_at_utc'] ?? null,
  'end_original'      => $row['end_original'] ?? null,
  'end_date_ui'       => ddmmyyyy($row['end_date'] ?? null), // dd/mm/aaaa
  'end_time_ui'       => hhmm($row['end_time'] ?? null),     // hh:mm
  'mentions_required' => is_null($row['mentions_required']) ? 0 : (int)$row['mentions_required'],
  'share_in_stories'  => $row['share_in_stories'] ?? 'desconocido',
  'texto_original'    => $row['texto_original'] ?? null,
  'prompts_json'      => $row['prompts_json'] ? json_decode($row['prompts_json'],true) : new stdClass(),
];

out(['ok'=>true,'sorteo'=>$payload]);
