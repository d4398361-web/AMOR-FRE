<?php
header('Content-Type: application/json; charset=utf-8');
function out($a){ echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function fail($m){ out(['ok'=>false,'error'=>$m]); }
$pf = __DIR__.'/pass.php';
$hash = file_exists($pf) ? include $pf : password_hash('5566', PASSWORD_DEFAULT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST only');
if (!password_verify($_POST['key'] ?? '', $hash)) { sleep(2); fail('كلمة السر غلط، أو الملف أكبر من حد الاستضافة'); }
$a = $_GET['action'] ?? '';
if ($a === 'login') out(['ok'=>true]);
if ($a === 'pass') {
  $n = $_POST['new'] ?? '';
  if (strlen($n) < 4) fail('كلمة السر قصيرة');
  if (file_put_contents($pf, '<?php return '.var_export(password_hash($n, PASSWORD_DEFAULT), true).';') === false) fail('مفيش صلاحية كتابة');
  out(['ok'=>true]);
}
if ($a === 'save') {
  $d = $_POST['data'] ?? '';
  if (!is_array(json_decode($d, true))) fail('بيانات ناقصة');
  if (file_put_contents(__DIR__.'/data.tmp', $d) === false || !rename(__DIR__.'/data.tmp', __DIR__.'/data.json')) fail('مفيش صلاحية كتابة');
  out(['ok'=>true]);
}
if ($a === 'upload') {
  $f = $_FILES['file'] ?? null;
  if (!$f || $f['error'] !== 0) fail('الملف أكبر من حد الاستضافة');
  $types = ['image/webp'=>'webp','image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov'];
  $m = mime_content_type($f['tmp_name']);
  if (!isset($types[$m])) fail('نوع الملف غير مسموح');
  if (!is_dir(__DIR__.'/media')) mkdir(__DIR__.'/media', 0755);
  $n = 'media/'.bin2hex(random_bytes(8)).'.'.$types[$m];
  if (!move_uploaded_file($f['tmp_name'], __DIR__.'/'.$n)) fail('فشل الرفع');
  out(['ok'=>true,'url'=>$n]);
}
fail('unknown');
