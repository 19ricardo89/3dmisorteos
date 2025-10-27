<?php
declare(strict_types=1);

/**
 * MISORTEOS · IA V4 — prompt_guardar.php (v2.2 - Categorías Fijas)
 * - Fusiona resultado por prompt en `sorteos.prompts_json`.
 * - Normaliza y rellena: fechas, requisitos, cuentas, título/premio, categoría (VALIDADA a lista fija), valor.
 * - CORREGIDO: Usa lista fija de categorías en lugar de tabla BD inexistente.
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0'); error_reporting(E_ALL);
ob_start();

/* ------------ helpers salida/errores ------------ */
function jout(array $data, int $code=200): void {
  try { while (ob_get_level()) ob_end_clean(); } catch(Throwable $e){}
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
set_exception_handler(function(Throwable $e){ jout(['ok'=>false,'error'=>'Fatal: '.$e->getMessage(),'where'=>$e->getFile().':'.$e->getLine()],500); });
set_error_handler(function($s,$m,$f,$l){ jout(['ok'=>false,'error'=>"PHP: $m",'where'=>"$f:$l"],500); });

/* ------------ entrada ------------ */
function read_json_body(): array { $raw=@file_get_contents('php://input'); if(!$raw) return []; $j=json_decode($raw,true); return is_array($j)?$j:[]; }
function hdrs(): array {
  $h=function_exists('getallheaders')?getallheaders():[];
  if(!$h){ foreach($_SERVER as $k=>$v){ if(strpos($k,'HTTP_')===0){ $n=str_replace(' ','-',ucwords(strtolower(str_replace('_',' ',substr($k,5))))); $h[$n]=$v; } } }
  $n=[]; foreach($h as $k=>$v) $n[strtolower($k)]=$v; return $n;
}
function param($json,$keys,$def=null){
  $H=hdrs();
  foreach((array)$keys as $k){
    if(isset($_GET[$k]))  return $_GET[$k];
    if(isset($_POST[$k])) return $_POST[$k];
    if(isset($json[$k]))  return $json[$k];
    $lk=strtolower($k); $alts=[$lk,'x-'.$lk,str_replace('_','-',$lk),'x-'.str_replace('_','-',$lk)];
    foreach($alts as $hk){ if(isset($H[$hk])) return $H[$hk]; }
  }
  return $def;
}

/* ------------ DB (PDO) ------------ */
try{
  $pdo=null; $boot=__DIR__.'/_pdo_bootstrap.php';
  if(is_file($boot)){ require_once $boot; if(function_exists('pdo')) $pdo=pdo(); }
  if(!$pdo){
    $cfg=__DIR__.'/../config/db.php';
    if(!is_file($cfg)) jout(['ok'=>false,'error'=>'Falta config/db.php'],500);
    require_once $cfg;
    $dsn="mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
    $pdo=new PDO($dsn, DB_USER, DB_PASS??'', [
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
  }
}catch(Throwable $e){ jout(['ok'=>false,'error'=>'PDO: '.$e->getMessage()],500); }

/* ------------ leer & validar ------------ */
$body = read_json_body();
$sorteoId = (int) param($body, ['sorteo_id','sorteoId','id','sid','X-Sorteo-Id'], 0);
$prompt   = strtolower(trim((string)param($body, ['prompt','X-Prompt'], '')));
$okFlag   = (bool)($body['ok'] ?? true);
$model    = (string)($body['modelo'] ?? $body['model'] ?? 'gemini-2.5-flash');
$ms       = (int)  ($body['ms'] ?? 0);
$result   =         $body['result'] ?? $body['data'] ?? $body['json'] ?? null;

if($sorteoId<=0) jout(['ok'=>false,'error'=>'Falta sorteo_id'],400);
$validPrompts=['extractor','cuentas','fechas','requisitos','premios','tasador'];
if(!in_array($prompt,$validPrompts,true)) jout(['ok'=>false,'error'=>'Prompt inválido'],400);
if(!is_array($result)) $result=[];

/* ------------ obtener sorteo ------------ */
$st=$pdo->prepare("SELECT id, titulo, prompts_json FROM sorteos WHERE id=? LIMIT 1");
$st->execute([$sorteoId]);
$row=$st->fetch();
if(!$row) jout(['ok'=>false,'error'=>'No existe sorteo_id'],404);

/* ------------ fusionar prompts_json ------------ */
$prompts = [];
if(!empty($row['prompts_json'])){ $dec=json_decode($row['prompts_json'],true); if(is_array($dec)) $prompts=$dec; }
$prompts[$prompt]=['ok'=>$okFlag,'modelo'=>$model,'ms'=>$ms,'data'=>$result,'saved_at'=>gmdate('c')];

/* ------------ helpers normalización ------------ */
function toDateYmd(?string $s): ?string {
  if(!$s) return null; $s=trim($s);
  if(preg_match('~^\d{4}-\d{2}-\d{2}$~',$s)) return $s;
  $ts=@strtotime($s); return $ts===false?null:gmdate('Y-m-d',$ts); // Usar @ para suprimir warnings
}
function toTimeHms(?string $s): ?string {
  if(!$s) return null; $s=trim(strtolower($s)); $s=str_replace('h','',$s);
  if(preg_match('~^\d{2}:\d{2}(:\d{2})?$~',$s)) return strlen($s)===5?($s.':00'):$s;
  if(preg_match('~^\d{1,2}(:\d{2})?$~',$s)){ $p=explode(':',$s); $h=str_pad((string)min(23,(int)$p[0]),2,'0',STR_PAD_LEFT); $m=str_pad((string)($p[1]??'0'),2,'0',STR_PAD_LEFT); return "$h:$m:00"; }
  $ts=@strtotime($s); return $ts===false?null:gmdate('H:i:s',$ts); // Usar @ para suprimir warnings
}
function isoToUtc(?string $s): ?array {
  if(!$s) return null; $ts=@strtotime($s); if($ts===false) return null; // Usar @
  return ['dt'=>gmdate('Y-m-d H:i:s',$ts),'d'=>gmdate('Y-m-d',$ts),'t'=>gmdate('H:i:s',$ts)];
}
// ****** ¡CAMBIO IMPORTANTE AQUÍ! ******
// Eliminamos fetchAllowedCategories y definimos la lista directamente
function getAllowedCategories(): array {
    // Esta lista debe coincidir EXACTAMENTE con las claves de window.CATEGORY_INFO
    return [
        'viajes-internacionales', 'viajes-nacionales', 'escapadas', 'restauracion',
        'entradas-conciertos', 'entradas-eventos', 'parques-tematicos', 'actividades',
        'telefonia', 'wearables', 'gaming', 'informatica', 'sonido', 'imagen',
        'software', 'componentes', 'cocina', 'electrodomesticos', 'muebles',
        'descanso', 'decoracion', 'limpieza', 'bricolaje', 'moda-femenina',
        'moda-masculina', 'calzado-moda', 'calzado-deportivo', 'bolsos-mochilas',
        'equipaje-viaje', 'joyeria-relojes', 'gafas-accesorios', 'maquillaje-perfumeria',
        'cuidado-personal', 'cuidado-capilar', 'gourmet', 'supermercado',
        'dulces-snacks', 'bebidas', 'padel', 'futbol', 'fitness', 'deportes-varios',
        'frikis', 'juegos-mesa', 'libros-comics', 'papeleria', 'moda-infantil',
        'juguetes', 'bebes', 'mascotas', 'vales-regalo', 'otros'
    ];
}
function normalizeStr($s){ $s=mb_strtolower(trim((string)$s),'UTF-8'); $s=strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']); return $s; }

/* ------------ columnas a actualizar ------------ */
$cols=[];

/* ---- extractor ---- */
if($prompt==='extractor'){
  if(isset($result['texto_original']) && is_string($result['texto_original'])){
    $cols['texto_original']=$result['texto_original'];
  }
  if(isset($result['analisis_json']) && is_array($result['analisis_json'])){
    $cols['analisis_json']=json_encode($result['analisis_json'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  }
}

/* ---- cuentas ---- */
if($prompt==='cuentas'){
  $arr=$result['cuentasDetectadas'] ?? $result['cuentas'] ?? null;
  if(is_array($arr) && $arr){
    $flat=implode(', ', array_slice(array_map('strval',$arr),0,10));
    $cols['cuentas']=mb_substr($flat,0,255);
  }
}

/* ---- fechas ---- */
if($prompt==='fechas'){
  $dateRaw  = $result['end_date'] ?? $result['date'] ?? null;
  $timeRaw  = $result['end_time'] ?? $result['ends_at_time'] ?? $result['time'] ?? null;
  $isoRaw   = $result['end_at_utc'] ?? $result['end_at'] ?? null;
  $origRaw  = $result['end_original'] ?? $result['fecha_original'] ?? null;

  $endDate = toDateYmd(is_string($dateRaw)?$dateRaw:null);
  $endTime = toTimeHms(is_string($timeRaw)?$timeRaw:null);
  $endAtUtc= null;

  if($isoRaw && is_string($isoRaw)){
    $z=isoToUtc($isoRaw);
    if($z){ $endAtUtc=$z['dt']; $endDate=$endDate ?? $z['d']; $endTime=$endTime ?? $z['t']; }
  }
  if($endDate && !$endTime) $endTime='23:59:59';
  if($endDate && $endTime && !$endAtUtc){ $endAtUtc=$endDate.' '.$endTime; }

  if($endDate)              $cols['end_date']=$endDate;
  if($endTime)              $cols['end_time']=$endTime;
  if($endAtUtc)             $cols['end_at_utc']=$endAtUtc;
  if($origRaw && is_string($origRaw)) $cols['end_original']=mb_substr($origRaw,0,64);
}

/* ---- requisitos ---- */
if($prompt==='requisitos'){
  if(isset($result['mentions_required']) || isset($result['menciones']['minimo'])){
    $min=$result['mentions_required'] ?? $result['menciones']['minimo'] ?? 0;
    $min=is_numeric($min)?(int)$min:0;
    $cols['mentions_required']=max(0,min(255,$min));
  }
  if(isset($result['share_in_stories']) || isset($result['stories'])){
    $raw=strtolower((string)($result['share_in_stories'] ?? $result['stories'] ?? 'desconocido'));
    if(in_array($raw,['si','sí','yes','true','obligatorio'],true))        $cols['share_in_stories']='si';
    elseif(in_array($raw,['no','false','nunca'],true))                     $cols['share_in_stories']='no';
    elseif(in_array($raw,['opcional','optional','maybe'],true))            $cols['share_in_stories']='opcional';
    else                                                                   $cols['share_in_stories']='desconocido';
  }
}

/* ---- premios / categoría / titulo ---- */
if($prompt==='premios'){
  if(!empty($result['titulo']) && is_string($result['titulo'])){
    $cur=$pdo->prepare("SELECT titulo FROM sorteos WHERE id=?");
    $cur->execute([$sorteoId]);
    $tActual=(string)($cur->fetch()['titulo'] ?? '');
    // Solo actualiza título si el actual está vacío para no sobrescribir ediciones manuales
    if($tActual==='') $cols['titulo']=mb_substr($result['titulo'],0,255);
  }

  $rawCat = $result['categoria'] ?? $result['category'] ?? null;
  if(is_string($rawCat) && trim($rawCat)!==''){
    // ****** ¡CAMBIO IMPORTANTE AQUÍ! ******
    // Usamos la lista fija en lugar de la BD
    $allowed = getAllowedCategories();
    $rawNorm = normalizeStr($rawCat); // Normalizar la categoría recibida

    // Comprobar si la categoría normalizada existe en la lista permitida
    if (in_array($rawNorm, $allowed, true)) {
        $cols['categoria'] = $rawNorm; // Guardar la categoría validada
    } else {
        // Fallback: Si no está en la lista, intentar mapear sinónimos (opcional, podrías quitar esto)
        $syn = [
            'tecno'=>'telefonia','electronica'=>'telefonia','photo'=>'imagen',
            'cosmetica'=>'maquillaje-perfumeria','maquillaje'=>'maquillaje-perfumeria',
            'snacks'=>'dulces-snacks','super'=>'supermercado', 'viajes'=>'viajes-nacionales' // Añadido mapeo genérico de viajes
        ];
        if (isset($syn[$rawNorm]) && in_array($syn[$rawNorm], $allowed, true)) {
             $cols['categoria'] = $syn[$rawNorm];
        } else {
            // Si sigue sin coincidir, usar 'otros' si existe en la lista, si no, null
            if (in_array('otros', $allowed, true)) {
                $cols['categoria'] = 'otros';
            } else {
                 $cols['categoria'] = null; // O dejar null si prefieres no guardar nada inválido
            }
        }
    }
     // Log para depuración (puedes quitarlo en producción)
     error_log("[prompt_guardar] Sorteo ID: $sorteoId, Prompt: $prompt, Categoria Recibida: '$rawCat', Categoria Guardada: '".($cols['categoria'] ?? 'NULL')."'");
  } else {
      error_log("[prompt_guardar] Sorteo ID: $sorteoId, Prompt: $prompt, No se recibió categoría válida del prompt.");
  }
}

/* ---- tasador / valor ---- */
if($prompt==='tasador'){
  $v = $result['valor'] ?? $result['valorEstimado'] ?? null;
  if($v!==null && is_numeric($v)){
    $cols['valor'] = (float)$v;
  }
}

/* ------------ terminar UPDATE ------------ */
$cols['prompts_json']=json_encode($prompts,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$cols['analizado_en']=gmdate('Y-m-d H:i:s');

$sets=[]; $params=[];
foreach($cols as $c=>$v){
    // Asegurarse de no intentar guardar NULL en columnas NOT NULL sin default (si las hubiera)
    // Ejemplo: if ($c === 'titulo' && $v === null) continue;
    $sets[]="`$c`=?";
    $params[]=$v;
}

// Solo ejecutar UPDATE si hay algo que cambiar
if (!empty($sets)) {
    $params[]=$sorteoId; // Añadir el ID al final para el WHERE
    try{
      $pdo->beginTransaction();

        $sql="UPDATE sorteos SET ".implode(', ',$sets).", updated_at=CURRENT_TIMESTAMP WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

      $pdo->commit();
    }catch(Throwable $e){
      if($pdo->inTransaction()) $pdo->rollBack();
      // Loggear el error real para depuración
      error_log("[prompt_guardar] Error DB Sorteo ID: $sorteoId - " . $e->getMessage());
      jout(['ok'=>false,'error'=>'Persistencia en BD falló. Revisa los logs.'],500);
    }
} else {
     error_log("[prompt_guardar] Sorteo ID: $sorteoId, Prompt: $prompt - No hubo columnas para actualizar.");
}


/* ------------ respuesta ------------ */
jout([
  'ok'=>true,
  'sorteo_id'=>$sorteoId,
  'prompt'=>$prompt,
  'updated_cols'=>array_keys($cols), // Devolver qué columnas se intentaron actualizar
  'categoria_debug' => $cols['categoria'] ?? 'No procesada', // Añadir debug
]);

?>