<?php
// /api/test_img.php  (no pongas nada antes de <?php y guarda SIN BOM)
@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) { @ob_end_clean(); }

header('Content-Type: image/png');
header('Cache-Control: no-cache');

// PNG 1x1 transparente
echo base64_decode(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQImWNgYGBgAAAABQAB'
. 'JACfKgAAAABJRU5ErkJggg=='
);
exit;
