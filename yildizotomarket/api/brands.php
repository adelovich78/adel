<?php
// Vitrindeki kayan marka şeridini besler. Yalnızca açık ve logosu olanlar.
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
// Kısa önbellek: panelden bir marka gizlenince ziyaretçi uzun süre eskisini görmesin.
header('Cache-Control: public, max-age=30, must-revalidate');
header('X-Content-Type-Options: nosniff');

$f = DATA_DIR . '/brands.json';
$liste = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
$out = [];
if (is_array($liste)) {
    foreach ($liste as $b) {
        if (!is_array($b)) continue;
        $logo = trim((string)($b['logo'] ?? ''));
        $ad   = trim((string)($b['name'] ?? ''));
        if ($logo === '' || $ad === '' || !($b['active'] ?? true)) continue;
        $out[] = ['name' => $ad, 'logo' => $logo, 'url' => (string)($b['url'] ?? '')];
    }
}
echo json_encode(['brands' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
