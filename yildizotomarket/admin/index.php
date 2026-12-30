<?php
// ============================================================
//  Yıldız Oto Market — Mağaza yönetimi (admin)
//  Ürünler · Kategoriler · Siparişler · Aboneler · Ayarlar · Yasal metinler
// ============================================================
declare(strict_types=1);
define('YOM_ADMIN', 1);
require dirname(__DIR__) . '/api/lib.php';
require __DIR__ . '/lib.php';
require __DIR__ . '/xlsx.php';
require __DIR__ . '/i18n.php';
$CFG = require __DIR__ . '/config.php';

// ---------- Session sécurisée ----------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
// Certains hébergements cPanel ont un session.save_path inutilisable : dans ce cas
// les sessions sont stockées dans shop-data/sessions (dossier fermé au web).
$sp = (string)ini_get('session.save_path');
if ($sp === '' || !is_dir($sp) || !is_writable($sp)) {
    $own = dirname(__DIR__) . '/shop-data/sessions';
    if (!is_dir($own)) @mkdir($own, 0700, true);
    if (is_dir($own) && !is_file($own . '/.htaccess')) {
        @file_put_contents($own . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    if (is_dir($own) && is_writable($own)) session_save_path($own);
}
session_name('yoe_admin');
// SameSite=Lax : Strict empêche l'envoi du cookie quand on arrive d'un lien externe,
// ce qui faisait échouer le jeton CSRF dès la première connexion.
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

// Tampon de sortie : traduit la page quand l'anglais est choisi (bkz. i18n.php).
ob_start('i18n_html');

// Expiration automatique de la session après 8 h d'inactivité
if (!empty($_SESSION['admin']) && (time() - (int)($_SESSION['seen'] ?? 0)) > 28800) {
    $_SESSION = []; session_destroy(); session_start();
    flash('Oturum süresi doldu, tekrar giriş yapın.', 'info');
}
$_SESSION['seen'] = time();

$authed = !empty($_SESSION['admin']);
$ip = hash('sha256', client_ip());

// ---------- Connexion ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['do'] ?? '') === 'login') {
    check_csrf();
    ensure_data_dir();
    if (too_many($ip)) { flash('Çok fazla hatalı deneme. 10 dakika sonra tekrar deneyin.', 'err'); go(); }
    if (password_verify((string)($_POST['password'] ?? ''), password_hash_current($CFG))) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['seen'] = time();
        log_event('admin', 'giriş yapıldı');
        go();
    }
    note_fail($ip);
    usleep(600000);
    flash('Şifre hatalı.', 'err');
    go();
}

if (!$authed) {
    ensure_data_dir();
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    echo '<!doctype html><html lang="' . admin_lang() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>Giriş — Mağaza Yönetimi</title><link rel="icon" href="/favicon.png">'
        . '<style>' . admin_css() . '</style>' . theme_boot_script() . '</head><body><div class="wrap login"><div class="card">'
        . '<div class="logo" style="margin-bottom:18px"><img src="/favicon.png" width="40" height="40" alt=""><div><b>' . h((string)cfg('company.brand')) . '</b><div class="muted">Mağaza yönetimi</div></div></div>'
        . '<div style="display:flex;justify-content:flex-end;margin:-4px 0 14px">' . lang_switch() . '</div>';
    foreach ($flash as [$t, $m]) echo '<div class="flash ' . h($t) . '">' . $m . '</div>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="login">'
        . '<label for="pw">Şifre</label><input id="pw" type="password" name="password" autocomplete="current-password" required autofocus>'
        . '<button class="btn amber" style="width:100%;justify-content:center;margin-top:14px">Giriş yap</button></form>'
        . '<p class="muted" style="margin-top:16px">Bu sayfa arama motorlarına kapalıdır. Şifrenizi unuttuysanız hosting panelinden <code>shop-data/admin.json</code> dosyasını silerek başlangıç şifresine dönebilirsiniz.</p>'
        . '</div></div></body></html>';
    exit;
}

// ---------- Déconnexion ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['do'] ?? '') === 'logout') {
    check_csrf();
    $_SESSION = [];
    session_destroy();
    header('Location: ./', true, 303);
    exit;
}

// ---------- Routage ----------
$pages = ['dashboard', 'products', 'product', 'categories', 'orders', 'order', 'reviews', 'customers', 'subscribers', 'settings', 'legal', 'password', 'excel', 'webp', 'brands'];
$page = (string)($_GET['p'] ?? 'dashboard');
if (!in_array($page, $pages, true)) $page = 'dashboard';
$module = in_array($page, ['product', 'products'], true) ? 'products'
    : (in_array($page, ['order', 'orders'], true) ? 'orders' : $page);
require __DIR__ . '/pages/' . $module . '.php';

// ---------- Traitement des formulaires ----------
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        // Gönderi post_max_size'ı aşarsa PHP $_POST ve $_FILES'ı boşaltır: form
        // hiç ulaşmamış gibi görünür. Bunu "geçersiz istek" yerine açık bir
        // mesajla bildir, yoksa büyük fotoğrafta sebep anlaşılmaz.
        if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new RuntimeException('Gönderdiğiniz dosyalar sunucunun izin verdiği toplam boyutu aştı (en fazla '
                . upload_limit_mb((int)$CFG['max_upload_mb']) . ' MB). Daha küçük bir fotoğraf seçin.');
        }
        check_csrf();
        $fn = 'handle_' . $module;
        if (function_exists($fn)) $fn($CFG);
    }
} catch (Throwable $ex) {
    flash($ex->getMessage(), 'err');
    $back = $_POST['back'] ?? '';
    go(is_string($back) && $back !== '' ? $back : 'p=' . $page);
}

// ---------- Export CSV / Excel (avant tout affichage) ----------
if (isset($_GET['csv'])) {
    $fn = 'export_' . $module;
    if (function_exists($fn)) $fn();
}
if (isset($_GET['xlsx'])) {
    $fn = 'export_xlsx_' . $module;
    if (function_exists($fn)) $fn();
}

// ---------- Affichage ----------
$titles = [
    'dashboard' => 'Özet', 'products' => 'Ürünler', 'product' => 'Ürün', 'categories' => 'Kategoriler',
    'orders' => 'Siparişler', 'order' => 'Sipariş', 'reviews' => 'Yorumlar', 'customers' => 'Müşteriler', 'subscribers' => 'Aboneler',
    'settings' => 'Ayarlar', 'legal' => 'Yasal metinler', 'password' => 'Şifre',
    'excel' => 'Excel ile güncelle', 'webp' => 'Fotoğraf dönüştürücü', 'brands' => 'Markalar',
];
admin_head($page, $titles[$page] ?? 'Yönetim');

// Avertissements de configuration
if (password_is_default($CFG)) {
    echo '<div class="flash err">Hâlâ başlangıç şifresi kullanılıyor. <a href="' . admin_url(['p' => 'password']) . '">Hemen değiştirin</a>.</div>';
}
if ($page !== 'settings' && trim((string)cfg('company.legal_name')) === '') {
    echo '<div class="flash info">Yasal metinlerin eksiksiz olması için <a href="' . admin_url(['p' => 'settings']) . '">Ayarlar</a> sayfasından ticaret unvanı, vergi ve ETBİS bilgilerinizi girin.</div>';
}

$render = 'render_' . $page;
if (!function_exists($render)) $render = 'render_' . $module;
$render($CFG);
admin_foot();
