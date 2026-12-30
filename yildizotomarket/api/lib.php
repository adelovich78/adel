<?php
// ============================================================
//  Yıldız Oto Market — noyau commun (API publique + admin)
//  Les données vivent dans /shop-data (hors du zip du site),
//  elles sont donc conservées lors des mises à jour.
// ============================================================
declare(strict_types=1);

define('YOM_LIB', 1);
define('YOM_VERSION', '9.28');

define('SITE_ROOT', dirname(__DIR__));
define('DATA_DIR', SITE_ROOT . '/shop-data');
define('UPLOAD_DIR', DATA_DIR . '/uploads');
define('UPLOAD_URL', '/shop-data/uploads');

define('PRODUCTS_FILE',    DATA_DIR . '/products.json');
define('CUSTOM_CATS_FILE', DATA_DIR . '/categories.json');
define('HIDDEN_CATS_FILE', DATA_DIR . '/categories-hidden.json');
define('ORDERS_FILE',      DATA_DIR . '/orders.json');
define('SUBSCRIBERS_FILE', DATA_DIR . '/subscribers.json');
define('REVIEWS_FILE',     DATA_DIR . '/reviews.json');
define('ACCOUNTS_FILE',    DATA_DIR . '/accounts.json');
define('SETTINGS_FILE',    DATA_DIR . '/settings.json');
define('COUNTERS_FILE',    DATA_DIR . '/counters.json');
define('LEGAL_FILE',       DATA_DIR . '/legal.json');
define('MAIL_LOG',         DATA_DIR . '/mail.log');
define('EVENT_LOG',        DATA_DIR . '/events.log');

define('SEED_FILE',       __DIR__ . '/seed.json');
define('CATEGORIES_FILE', __DIR__ . '/categories.json');

// ---------------------------------------------------------------
//  Dossier de données + protections
// ---------------------------------------------------------------
function ensure_data_dir(): void
{
    foreach ([DATA_DIR, UPLOAD_DIR] as $d) {
        if (!is_dir($d) && !mkdir($d, 0755, true) && !is_dir($d)) {
            throw new RuntimeException('Veri klasörü oluşturulamadı: ' . $d);
        }
    }
    $ht = DATA_DIR . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, "Options -Indexes\n"
            . "<FilesMatch \"\\.(json|log|php|phtml|phar|php[0-9]|pl|py|cgi|sh|ini|htaccess)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n"
            . "<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n");
    }
    $up = UPLOAD_DIR . '/.htaccess';
    if (!is_file($up)) {
        file_put_contents($up, "Options -Indexes -ExecCGI\nAddHandler cgi-script .php .phtml .phar .pl .py .cgi .sh\n"
            . "<FilesMatch \"\\.(php|phtml|phar|php[0-9])$\">\n  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n</FilesMatch>\n");
    }
    if (!is_file(DATA_DIR . '/index.html')) file_put_contents(DATA_DIR . '/index.html', '');
}

function read_json(string $file)
{
    if (!is_file($file)) return null;
    $raw = file_get_contents($file);
    if ($raw === false) return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

/** Écriture atomique (fichier temporaire + renommage). */
function write_json(string $file, $data): void
{
    ensure_data_dir();
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Kayıt yapılamadı (dosya izinlerini kontrol edin).');
    }
}

/** Verrou inter-processus pour les opérations lecture→écriture (stock, compteurs). */
function with_lock(string $name, callable $fn)
{
    ensure_data_dir();
    $fh = fopen(DATA_DIR . '/.lock-' . $name, 'c');
    if ($fh === false) return $fn();
    try {
        flock($fh, LOCK_EX);
        return $fn();
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function next_counter(string $key, string $period = ''): int
{
    return with_lock('counters', function () use ($key, $period) {
        $c = read_json(COUNTERS_FILE) ?? [];
        $k = $key . ($period !== '' ? ':' . $period : '');
        $n = (int)($c[$k] ?? 0) + 1;
        $c[$k] = $n;
        write_json(COUNTERS_FILE, $c);
        return $n;
    });
}

function log_event(string $type, string $msg): void
{
    try {
        ensure_data_dir();
        @file_put_contents(EVENT_LOG, sprintf("[%s] %s: %s\n", date('c'), $type, str_replace("\n", ' ', $msg)), FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) { /* journal facultatif */ }
}

function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? ''); }
function client_ip_hash(): string { return substr(hash('sha256', client_ip() . '|yom'), 0, 24); }
function new_token(int $bytes = 16): string { return bin2hex(random_bytes($bytes)); }

/** Limitation de débit simple, par action + IP. */
function rate_limit(string $action, int $max, int $windowSec): bool
{
    return with_lock('rate', function () use ($action, $max, $windowSec) {
        $f = DATA_DIR . '/rate-' . preg_replace('/[^a-z0-9_-]/', '', $action) . '.json';
        $all = read_json($f) ?? [];
        $ip = client_ip_hash();
        $now = time();
        foreach ($all as $k => $v) if (($v['t'] ?? 0) < $now - $windowSec) unset($all[$k]);
        $rec = $all[$ip] ?? ['n' => 0, 't' => $now];
        if ($rec['t'] < $now - $windowSec) $rec = ['n' => 0, 't' => $now];
        if ($rec['n'] >= $max) { write_json($f, $all); return false; }
        $rec['n']++;
        $all[$ip] = $rec;
        write_json($f, $all);
        return true;
    });
}

// ---------------------------------------------------------------
//  Formatage
// ---------------------------------------------------------------
function money(float $v): string { return number_format($v, (abs($v - floor($v)) < 0.005) ? 0 : 2, ',', '.'); }
function money_tl(float $v): string { return money($v) . ' ₺'; }

/** IBAN'ı okunur yazar: TR84 0001 5001 5800 7312 4924 22. Yanlış kopyalamayı önler. */
function iban_yaz(string $iban): string
{
    $x = strtoupper(preg_replace('/\s+/', '', $iban) ?? '');
    return $x === '' ? '' : trim(chunk_split($x, 4, ' '));
}

function price_in(string $s): ?float
{
    $s = trim(str_replace([' ', "\xc2\xa0", '₺', 'TL', 'tl'], '', $s));
    if ($s === '') return null;
    // Panel 1500'ü “1.500” diye gösterir; bu nokta binlik ayracıdır, ondalık
    // değil. Yoksa liste her kaydedildiğinde 1.500 ₺ → 1,5 ₺ oluyordu.
    if (str_contains($s, ',')) $s = str_replace(['.', ','], ['', '.'], $s);
    elseif (preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
    if (!is_numeric($s)) return null;
    $v = round((float)$s, 2);
    return ($v >= 0 && $v < 1000000) ? $v : null;
}

function slugify(string $s): string
{
    $s = strtr(mb_strtolower($s, 'UTF-8'), [
        'ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c',
        'â' => 'a', 'î' => 'i', 'û' => 'u', 'İ' => 'i', 'Ğ' => 'g', 'Ü' => 'u', 'Ş' => 's', 'Ö' => 'o', 'Ç' => 'c',
    ]);
    $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return substr($s ?: 'kayit', 0, 60);
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

require __DIR__ . '/lib/settings.php';
require __DIR__ . '/lib/products.php';
require __DIR__ . '/lib/kucuk.php';
require __DIR__ . '/lib/seo.php';
require __DIR__ . '/lib/silecek.php';
require __DIR__ . '/lib/aku.php';
require __DIR__ . '/lib/bulucu.php';
require __DIR__ . '/lib/orders.php';
require __DIR__ . '/lib/yorum.php';
require __DIR__ . '/lib/subscribers.php';
require __DIR__ . '/lib/accounts.php';
require __DIR__ . '/lib/adres.php';
require __DIR__ . '/lib/smtp.php';
require __DIR__ . '/lib/mailer.php';
require __DIR__ . '/lib/payment.php';
require __DIR__ . '/lib/legal.php';
require __DIR__ . '/lib/page.php';
