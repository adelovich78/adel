<?php
// Küçük fotoğrafın ilk isteği buraya düşer (.htaccess); sonrakiler düz dosyadır.
declare(strict_types=1);
require __DIR__ . '/lib.php';

$d = kucuk_dosya((string)($_GET['b'] ?? ''), (string)($_GET['f'] ?? ''));
if ($d === null) { http_response_code(404); exit; }
$tur = @getimagesize($d)['mime'] ?? 'application/octet-stream';
header('Content-Type: ' . $tur);
header('Content-Length: ' . filesize($d));
header('X-Content-Type-Options: nosniff');
readfile($d);
