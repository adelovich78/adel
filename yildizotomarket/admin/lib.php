<?php
// Fonctions communes du panneau d'administration.
defined('YOM_ADMIN') || exit;

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Geçersiz istek. Sayfayı yenileyip tekrar deneyin.');
    }
}
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function go(string $q = ''): never { header('Location: ./' . ($q !== '' ? (str_starts_with($q, '?') ? $q : '?' . $q) : ''), true, 303); exit; }
function admin_url(array $params = []): string { return './?' . http_build_query($params); }

function password_hash_current(array $cfg): string
{
    $a = read_json(DATA_DIR . '/admin.json');
    return (string)($a['password_hash'] ?? $cfg['default_password_hash']);
}
function password_is_default(array $cfg): bool
{
    $a = read_json(DATA_DIR . '/admin.json');
    return empty($a['password_hash']);
}

function attempts_file(): string { return DATA_DIR . '/login-attempts.json'; }
function too_many(string $ip): bool
{
    $a = read_json(attempts_file()) ?? [];
    $r = $a[$ip] ?? null;
    return $r && $r['n'] >= 5 && time() - $r['t'] < 600;
}
function note_fail(string $ip): void
{
    $a = read_json(attempts_file()) ?? [];
    foreach ($a as $k => $r) if (time() - ($r['t'] ?? 0) > 600) unset($a[$k]);
    $r = $a[$ip] ?? ['n' => 0, 't' => time()];
    $a[$ip] = ['n' => $r['n'] + 1, 't' => time()];
    write_json(attempts_file(), $a);
}

/** Traitement d'une image importée : redimensionnement + conversion WEBP. */
function handle_upload(array $f, string $id, int $maxMb): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Fotoğraf yüklenemedi (hata ' . $f['error'] . ').');
    if ($f['size'] > $maxMb * 1024 * 1024) throw new RuntimeException("Fotoğraf en fazla {$maxMb} MB olabilir.");
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Sadece JPG, PNG veya WEBP fotoğraf yüklenebilir.');
    ensure_data_dir();
    $name = $id . '-' . bin2hex(random_bytes(3));

    if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if ($src) {
            [$w, $hh] = [imagesx($src), imagesy($src)];
            $k = min(1, 900 / $w, 1200 / $hh);
            [$nw, $nh] = [max(1, (int)round($w * $k)), max(1, (int)round($hh * $k))];
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
            $ok = imagewebp($dst, UPLOAD_DIR . "/$name.webp", 85);
            imagedestroy($src); imagedestroy($dst);
            if ($ok) return UPLOAD_URL . "/$name.webp";
        }
    }
    $ext = $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . "/$name.$ext")) throw new RuntimeException('Fotoğraf kaydedilemedi.');
    return UPLOAD_URL . "/$name.$ext";
}

function delete_upload(?string $url): void
{
    if ($url && str_starts_with($url, UPLOAD_URL . '/')) {
        $file = UPLOAD_DIR . '/' . basename($url);
        if (is_file($file)) @unlink($file);
    }
}

/** Fichier importé sous forme de tableau simple, depuis un champ multiple. */
function files_from(string $field): array
{
    $out = [];
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $out;
    foreach (array_keys($_FILES[$field]['name']) as $i) {
        $out[] = [
            'name' => $_FILES[$field]['name'][$i], 'type' => $_FILES[$field]['type'][$i],
            'tmp_name' => $_FILES[$field]['tmp_name'][$i], 'error' => $_FILES[$field]['error'][$i],
            'size' => $_FILES[$field]['size'][$i],
        ];
    }
    return $out;
}

function csv_download(string $filename, array $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                        // BOM : Excel lit correctement l'UTF-8
    foreach ($rows as $r) fputcsv($out, $r, ';');
    fclose($out);
    exit;
}

function badge(string $text, string $color = '#eef1f7', string $fg = '#22355f'): string
{
    return '<span class="tag" style="background:' . h($color) . ';color:' . h($fg) . '">' . h($text) . '</span>';
}

function admin_nav(string $page): string
{
    $items = [
        'dashboard'   => 'Özet',
        'products'    => 'Ürünler',
        'categories'  => 'Kategoriler',
        'orders'      => 'Siparişler',
        'subscribers' => 'Aboneler',
        'settings'    => 'Ayarlar',
        'legal'       => 'Yasal metinler',
    ];
    $new = count(array_filter(orders_load(), fn($o) => ($o['status'] ?? '') === 'new'));
    $out = '';
    foreach ($items as $k => $label) {
        $cnt = ($k === 'orders' && $new > 0) ? ' <i class="n">' . $new . '</i>' : '';
        $cur = str_starts_with($page, $k) || ($k === 'products' && $page === 'product') || ($k === 'orders' && $page === 'order');
        $out .= '<a class="' . ($cur ? 'on' : '') . '" href="' . admin_url(['p' => $k]) . '">' . h($label) . $cnt . '</a>';
    }
    return $out;
}

function admin_head(string $page, string $title): void
{
    $brand = (string)cfg('company.brand');
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . h($title) . ' — Mağaza Yönetimi</title>'
        . '<link rel="icon" href="/favicon.png" type="image/png"><style>' . admin_css() . '</style></head><body>'
        . '<div class="top"><div class="logo"><img src="/favicon.png" width="36" height="36" alt=""><div><b>Mağaza Yönetimi</b><small>' . h($brand) . '</small></div></div>'
        . '<nav class="mainnav">' . admin_nav($page) . '</nav>'
        . '<div class="sp"></div>'
        . '<a href="/" target="_blank" rel="noopener">Siteyi gör ↗</a>'
        . '<a href="' . admin_url(['p' => 'password']) . '">Şifre</a>'
        . '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="do" value="logout"><button class="link">Çıkış</button></form>'
        . '</div><div class="wrap">';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="flash ' . h($t) . '">' . $m . '</div>';
    unset($_SESSION['flash']);
}

function admin_foot(): void { echo '</div></body></html>'; }

function admin_css(): string
{
    return <<<'CSS'
*,*::before,*::after{box-sizing:border-box}
:root{--navy:#1b2a4f;--navy2:#2c4178;--amber:#f2a516;--bg:#f4f6fa;--card:#fff;--line:#e3e7ef;--muted:#6b7590;--red:#d93838;--green:#16a34a}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:#141a2b;font-size:15px}
a{color:var(--navy2)}
.top{background:var(--navy);color:#fff;padding:10px 18px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;position:sticky;top:0;z-index:20}
.top b{font-size:16px}.top small{opacity:.65;display:block;font-size:12px}
.top .sp{flex:1}
.top>a,.top button.link{color:#fff;opacity:.85;text-decoration:none;font-size:14px;background:none;border:0;cursor:pointer;padding:6px 8px}
.top>a:hover,.top button.link:hover{opacity:1}
.logo{display:flex;align-items:center;gap:10px}.logo img{border-radius:8px}
.mainnav{display:flex;gap:4px;flex-wrap:wrap}
.mainnav a{color:#cfd7e8;text-decoration:none;padding:7px 12px;border-radius:9px;font-size:14px;font-weight:600}
.mainnav a:hover{background:rgba(255,255,255,.1);color:#fff}
.mainnav a.on{background:#fff;color:var(--navy)}
.mainnav .n{font-style:normal;background:var(--amber);color:#1b1300;border-radius:99px;padding:1px 7px;font-size:12px;margin-left:4px}
.wrap{max-width:1240px;margin:0 auto;padding:22px 16px 70px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:18px;box-shadow:0 1px 2px rgba(20,30,60,.04)}
h1{font-size:23px;margin:0 0 4px}h2{font-size:17px;margin:0 0 14px}h3{font-size:15px;margin:18px 0 10px}
.muted{color:var(--muted);font-size:13px}
.btn{display:inline-flex;align-items:center;gap:6px;border:0;border-radius:10px;padding:10px 16px;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none;background:var(--navy);color:#fff}
.btn:hover{background:var(--navy2)}
.btn.amber{background:var(--amber);color:#1b1300}
.btn.ghost{background:#fff;color:var(--navy);border:1px solid var(--line)}
.btn.red{background:#fff;color:var(--red);border:1px solid #f3c9c9}
.btn.sm{padding:6px 10px;font-size:13px}
.btn[disabled]{opacity:.45;cursor:not-allowed}
input[type=text],input[type=password],input[type=number],input[type=date],input[type=email],input[type=url],select,textarea{width:100%;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font:inherit;background:#fff}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--navy2);box-shadow:0 0 0 4px rgba(44,65,120,.12)}
textarea{min-height:96px;resize:vertical}
label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
.grid{display:grid;gap:16px}.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}.g4{grid-template-columns:repeat(4,1fr)}
@media(max-width:860px){.g2,.g3,.g4{grid-template-columns:1fr}}
.flash{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}
.flash.ok{background:#e8f7ee;color:#11602f}.flash.err{background:#fde8e8;color:#9b1c1c}.flash.info{background:#eef3ff;color:#23407a}
.flash a{color:inherit}
table{width:100%;border-collapse:collapse}
th,td{padding:10px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
td.img img{width:52px;height:64px;object-fit:contain;background:#f6f7fa;border-radius:8px}
.pin{width:110px!important;text-align:right;font-weight:700}
.tag{display:inline-block;padding:3px 9px;border-radius:99px;font-size:12px;font-weight:700;background:#eef1f7;color:var(--navy)}
.off{opacity:.45}
.st{border:0;border-radius:99px;padding:5px 10px;font-weight:700;font-size:12px;cursor:pointer}
.st.on{background:#e8f7ee;color:var(--green)}.st.no{background:#f1f1f1;color:#888}
.row-actions{display:flex;gap:4px;flex-wrap:wrap}.row-actions form{margin:0}
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:14px}
.preview{width:140px;height:175px;object-fit:contain;border:1px solid var(--line);border-radius:12px;background:#f6f7fa}
.login{max-width:390px;margin:10vh auto}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px}
@media(max-width:860px){.kpis{grid-template-columns:1fr 1fr}}
.kpi{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px}
.kpi b{display:block;font-size:26px;line-height:1.2}
.kpi span{color:var(--muted);font-size:13px}
.chk{display:flex;gap:9px;align-items:flex-start;font-weight:600;font-size:14px;margin:8px 0}
.chk input{margin-top:3px;width:17px;height:17px;flex:none;accent-color:#f2a516}
fieldset{border:1px solid var(--line);border-radius:14px;padding:16px;margin:0 0 16px}
legend{font-weight:700;font-size:14px;padding:0 8px}
.hint{font-size:12px;color:var(--muted);margin-top:4px}
.sticky-actions{position:sticky;bottom:0;background:#fff;border-top:1px solid var(--line);padding:14px 0;margin-top:18px;display:flex;gap:10px}
@media(max-width:760px){.hide-m{display:none}td,th{padding:8px 4px}}
CSS;
}
