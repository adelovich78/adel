<?php
// Inscription au bülten (double opt-in, preuve de consentement conservée).
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function out(bool $ok, string $msg, int $code = 200): never
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(false, 'Yalnızca POST.', 405);

$body = $_POST;
if (!$body) {
    $raw = file_get_contents('php://input') ?: '';
    $j = json_decode($raw, true);
    if (is_array($j)) $body = $j;
}

$email = trim((string)($body['email'] ?? ''));
$name  = trim((string)($body['name'] ?? ''));
$hp    = trim((string)($body['website'] ?? ''));
$consent = !empty($body['consent']);

if ($hp !== '') out(true, 'Teşekkürler.');                                   // pot de miel
if (!valid_email($email)) out(false, 'Geçerli bir e-posta adresi girin.');
if (!$consent) out(false, 'Ticari elektronik ileti onayını işaretlemeniz gerekiyor.');
if (!rate_limit('subscribe', 5, 3600)) out(false, 'Çok fazla deneme yapıldı. Lütfen daha sonra tekrar deneyin.');

$exist = sub_find($email);
if ($exist && ($exist['status'] ?? '') === 'confirmed') out(true, 'Bu e-posta adresi zaten kayıtlı. Teşekkürler!');

$rec = sub_upsert([
    'email'   => $email,
    'name'    => mb_substr($name, 0, 80),
    'status'  => 'pending',
    'source'  => 'site bülten formu',
    'ip'      => client_ip_hash(),
    'ua'      => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
    'consent' => 'Site üzerindeki bülten formunda ticari elektronik ileti onayı verildi (çift onay bekleniyor).',
    'consent_at' => date('c'),
    'token'   => $exist['token'] ?? new_token(16),
]);

mail_sub_confirm($rec);
log_event('subscribe', $email . ' · onay bekliyor');
out(true, 'Son bir adım: e-posta adresinize gönderdiğimiz onay bağlantısına tıklayın.');
