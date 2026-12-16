<?php
// ============================================================
//  Paiement par carte (3D Secure) — couche multi-passerelles.
//  Pilote principal : VakıfBank Sanal POS « Ortak Ödeme Sayfası »
//  (la carte est saisie sur la page de la banque : aucune donnée
//  carte ne transite ni n'est stockée sur le site).
//  Pilote secondaire : PayTR (iFrame API).
// ============================================================
defined('YOM_LIB') || exit;

define('PAYLOG_FILE', DATA_DIR . '/payments.log');

function pay_gateways(): array
{
    return [
        'vakifbank' => 'VakıfBank Sanal POS (Ortak Ödeme Sayfası)',
        'paytr'     => 'PayTR (sanal POS sağlayıcısı)',
    ];
}

/** Le paiement par carte est-il utilisable (activé + paramétré) ? */
function pay_enabled(): bool
{
    if (!cfg('card.enabled', false)) return false;
    return pay_config_missing() === [];
}

/** Champs obligatoires encore vides pour la passerelle choisie. */
function pay_config_missing(): array
{
    $g = (string)cfg('card.gateway', 'vakifbank');
    $need = $g === 'paytr'
        ? ['merchant_id' => 'Mağaza no (merchant_id)', 'merchant_key' => 'merchant_key', 'merchant_salt' => 'merchant_salt']
        : ['merchant_id' => 'MerchantId (üye işyeri no)', 'merchant_password' => 'MerchantPassword', 'terminal_no' => 'TerminalNo'];
    $missing = [];
    foreach ($need as $k => $label) if (trim((string)cfg('card.' . $k)) === '') $missing[$k] = $label;
    return $missing;
}

function pay_log(string $msg, array $data = []): void
{
    try {
        ensure_data_dir();
        $line = '[' . date('c') . '] ' . $msg;
        if ($data) $line .= ' ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @file_put_contents(PAYLOG_FILE, $line . "\n", FILE_APPEND | LOCK_EX);
        // Le journal reste court : 400 dernières lignes
        $all = @file(PAYLOG_FILE, FILE_IGNORE_NEW_LINES) ?: [];
        if (count($all) > 400) @file_put_contents(PAYLOG_FILE, implode("\n", array_slice($all, -400)) . "\n", LOCK_EX);
    } catch (Throwable $e) { /* journal facultatif */ }
}

function pay_log_tail(int $n = 60): array
{
    $all = @file(PAYLOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_slice($all, -$n);
}

/** Les données de carte ne doivent jamais être journalisées. */
function pay_scrub(array $d): array
{
    $out = [];
    foreach ($d as $k => $v) {
        $lk = strtolower((string)$k);
        if (preg_match('/(pan|card|cvv|cvc|expiry|expire|password|sifre|key|salt|token|sessioninfo)/', $lk)) { $out[$k] = '***'; continue; }
        $val = is_scalar($v) ? (string)$v : '[...]';
        // Les URL de retour portent le jeton de suivi du client : on le retire du journal.
        if ($val !== '' && preg_match('#^https?://#i', $val)) $val = (string)preg_replace('/([?&]t=)[^&]*/', '$1***', $val);
        $out[$k] = mb_substr($val, 0, 160);
    }
    return $out;
}

/** POST HTTP simple (cURL, repli sur les flux PHP). */
function http_post(string $url, array $fields, int $timeout = 25): array
{
    $body = http_build_query($fields);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $res !== false && $code < 400, 'body' => (string)$res, 'error' => $err, 'status' => $code];
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $body, 'timeout' => $timeout, 'ignore_errors' => true,
    ]]);
    $res = @file_get_contents($url, false, $ctx);
    return ['ok' => $res !== false, 'body' => (string)$res, 'error' => $res === false ? 'HTTP isteği başarısız' : '', 'status' => 0];
}

/** Première valeur non vide parmi plusieurs noms de champ possibles (insensible à la casse). */
function pick(array $arr, array $names, string $default = ''): string
{
    $low = [];
    foreach ($arr as $k => $v) $low[strtolower((string)$k)] = is_scalar($v) ? (string)$v : '';
    foreach ($names as $n) {
        $n = strtolower($n);
        if (isset($low[$n]) && trim($low[$n]) !== '') return trim($low[$n]);
    }
    return $default;
}

function pay_amount(array $order): float { return round((float)$order['totals']['total'], 2); }

function pay_return_url(array $order, string $r): string
{
    return site_url('/odeme/sonuc.php?no=' . rawurlencode((string)$order['no']) . '&t=' . rawurlencode((string)$order['token']) . '&r=' . $r);
}

// ---------------------------------------------------------------
//  Démarrage du paiement
//  Renvoie ['mode'=>'post'|'redirect'|'iframe', 'url'=>, 'fields'=>[], 'error'=>]
// ---------------------------------------------------------------
function pay_start(array $order): array
{
    $g = (string)cfg('card.gateway', 'vakifbank');
    return $g === 'paytr' ? paytr_start($order) : vakifbank_start($order);
}

/** Vérifie le retour de la banque. Renvoie ['ok','code','message','txn','auth','raw']. */
function pay_verify(array $order, array $post): array
{
    $g = (string)cfg('card.gateway', 'vakifbank');
    return $g === 'paytr' ? paytr_verify($order, $post) : vakifbank_verify($order, $post);
}

function pay_success_codes(): array
{
    $raw = (string)cfg('card.success_codes', '0000,00');
    $out = [];
    foreach (explode(',', $raw) as $c) { $c = trim($c); if ($c !== '') $out[] = strtoupper($c); }
    return $out ?: ['0000', '00'];
}

// ===============================================================
//  VakıfBank — Ortak Ödeme Sayfası (Common Payment Page, 3D Secure)
// ===============================================================
function vakifbank_enrollment_url(): string
{
    $u = trim((string)cfg('card.enrollment_url'));
    if ($u !== '') return $u;
    return cfg('card.test_mode', true)
        ? 'https://3dsecuretest.vakifbank.com.tr:4443/MPIAPI/MPI_Enrollment.aspx'
        : 'https://3dsecure.vakifbank.com.tr:4443/MPIAPI/MPI_Enrollment.aspx';
}

function vakifbank_start(array $order): array
{
    $missing = pay_config_missing();
    if ($missing) return ['error' => 'Sanal POS bilgileri eksik: ' . implode(', ', $missing)];

    $amount = number_format(pay_amount($order), 2, '.', '');
    $req = [
        'MerchantId'                => (string)cfg('card.merchant_id'),
        'MerchantPassword'          => (string)cfg('card.merchant_password'),
        'MerchantType'              => (string)cfg('card.merchant_type', '0'),
        'PurchaseAmount'            => $amount,
        'Currency'                  => (string)cfg('card.currency', '949'),
        'VerifyEnrollmentRequestId' => (string)$order['no'],
        'OrderId'                   => (string)$order['no'],
        'SessionInfo'               => (string)$order['token'],
        'TransactionType'           => 'Sale',
        'InstallmentCount'          => '',
        'SuccessUrl'                => pay_return_url($order, 'ok'),
        'FailureUrl'                => pay_return_url($order, 'fail'),
        'OkUrl'                     => pay_return_url($order, 'ok'),
        'FailUrl'                   => pay_return_url($order, 'fail'),
        'IsFullAddress'             => 'false',
        'HostAddress'               => client_ip(),
        'TerminalNo'                => (string)cfg('card.terminal_no'),
        'Pan'                       => '',
        'ExpiryDate'                => '',
        'BrandName'                 => '',
    ];
    // Les champs vides ne sont pas envoyés (la banque les refuse)
    $req = array_filter($req, fn($v) => $v !== '');

    pay_log('vakifbank/enrollment →', pay_scrub($req + ['no' => $order['no'], 'amount' => $amount]));
    $res = http_post(vakifbank_enrollment_url(), $req);
    pay_log('vakifbank/enrollment ←', ['status' => $res['status'], 'error' => $res['error'], 'body' => mb_substr($res['body'], 0, 900)]);

    if (!$res['ok'] || trim($res['body']) === '') {
        return ['error' => 'Bankaya bağlanılamadı. Lütfen birkaç dakika sonra tekrar deneyin veya havale/kapıda ödeme seçeneğini kullanın.'];
    }

    $x = vakifbank_parse_xml($res['body']);
    $url = pick($x, ['CommonPaymentUrl', 'ACSUrl', 'PaymentUrl']);
    $tkn = pick($x, ['PaymentToken', 'Ptkn', 'Token']);
    $errCode = pick($x, ['ErrorCode', 'MessageErrorCode', 'ResponseCode', 'Rc']);
    $errMsg = pick($x, ['ErrorMessage', 'ResponseMessage', 'Message', 'ResponseInfo']);

    if ($url === '' || $tkn === '') {
        return ['error' => 'Banka ödeme sayfası açılamadı' . ($errCode !== '' ? ' (kod ' . $errCode . ')' : '') . '. ' . $errMsg];
    }
    return [
        'mode'   => 'post',
        'url'    => $url,
        'fields' => ['Ptkn' => $tkn],
        'token'  => $tkn,
    ];
}

/** Aplatit la réponse XML de la banque en couples nom → valeur. */
function vakifbank_parse_xml(string $body): array
{
    $out = [];
    $prev = libxml_use_internal_errors(true);
    $xml = simplexml_load_string(trim($body));
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if ($xml !== false) {
        $walk = function ($node) use (&$walk, &$out) {
            foreach ($node->children() as $name => $child) {
                if (count($child->children()) > 0) $walk($child);
                else $out[(string)$name] = trim((string)$child);
            }
        };
        $walk($xml);
        if (!$out) $out[$xml->getName()] = trim((string)$xml);
    }
    if (!$out) {   // repli : extraction par expression régulière
        if (preg_match_all('#<([A-Za-z0-9_]+)>([^<]*)</\1>#', $body, $m, PREG_SET_ORDER)) {
            foreach ($m as $set) $out[$set[1]] = trim($set[2]);
        }
    }
    return $out;
}

function vakifbank_verify(array $order, array $post): array
{
    pay_log('vakifbank/return ←', pay_scrub($post) + ['no' => $order['no']]);

    $code   = strtoupper(pick($post, ['Rc', 'ResponseCode', 'ErrorCode', 'ProcReturnCode']));
    $status = strtoupper(pick($post, ['Status', 'TxnStatus', 'Result']));
    $auth   = pick($post, ['AuthCode', 'HostRefNum', 'ReferenceNumber']);
    $txn    = pick($post, ['TransactionId', 'TransactionID', 'Xid', 'RetrefNum', 'HostDate'], (string)$order['no']);
    $msg    = pick($post, ['Message', 'ResponseMessage', 'ErrorMessage', 'ResponseInfo'], '');
    $oid    = pick($post, ['OrderId', 'VerifyEnrollmentRequestId', 'MerchantOrderId']);
    $amt    = pick($post, ['Amount', 'PurchAmount', 'PurchaseAmount', 'CurrencyAmount']);

    $ok = in_array($code, pay_success_codes(), true)
        || in_array($status, ['Y', '1', 'SUCCESS', 'BASARILI', 'APPROVED'], true);

    // Contrôles de cohérence : commande et montant
    if ($ok && $oid !== '' && $oid !== (string)$order['no']) {
        $ok = false;
        $msg = 'Sipariş numarası eşleşmedi.';
        pay_log('vakifbank/mismatch order', ['beklenen' => $order['no'], 'gelen' => $oid]);
    }
    if ($ok && $amt !== '') {
        $got = (float)str_replace(',', '.', preg_replace('/[^0-9,.]/', '', $amt) ?? '0');
        $exp = pay_amount($order);
        // Certaines bankalar tutarı kuruş cinsinden gönderir
        if (abs($got - $exp) > 0.02 && abs($got / 100 - $exp) > 0.02) {
            $ok = false;
            $msg = 'Ödeme tutarı sipariş tutarıyla eşleşmedi.';
            pay_log('vakifbank/mismatch amount', ['beklenen' => $exp, 'gelen' => $got]);
        }
    }
    return ['ok' => $ok, 'code' => $code ?: $status, 'message' => $msg, 'txn' => $txn, 'auth' => $auth];
}

// ===============================================================
//  PayTR — iFrame API
// ===============================================================
function paytr_start(array $order): array
{
    $missing = pay_config_missing();
    if ($missing) return ['error' => 'PayTR bilgileri eksik: ' . implode(', ', $missing)];

    $mid  = (string)cfg('card.merchant_id');
    $key  = (string)cfg('card.merchant_key');
    $salt = (string)cfg('card.merchant_salt');
    $oid  = preg_replace('/[^A-Za-z0-9]/', '', (string)$order['no']) ?? '';
    $amount = (string)(int)round(pay_amount($order) * 100);
    $ip = client_ip() ?: '127.0.0.1';
    $test = cfg('card.test_mode', true) ? '1' : '0';

    $basket = [];
    foreach ((array)$order['items'] as $it) {
        $basket[] = [mb_substr((string)$it['name'], 0, 60), number_format((float)$it['unit'], 2, '.', ''), (int)$it['qty']];
    }
    if ((float)$order['totals']['shipping'] > 0) $basket[] = ['Kargo', number_format((float)$order['totals']['shipping'], 2, '.', ''), 1];
    $basketB64 = base64_encode(json_encode($basket, JSON_UNESCAPED_UNICODE));
    $noInst = '0'; $maxInst = (string)(int)cfg('card.max_installment', 0); $cur = 'TL';

    $hashStr = $mid . $ip . $oid . (string)$order['customer']['email'] . $amount . $basketB64 . $noInst . $maxInst . $cur . $test;
    $token = base64_encode(hash_hmac('sha256', $hashStr . $salt, $key, true));

    $fields = [
        'merchant_id' => $mid, 'user_ip' => $ip, 'merchant_oid' => $oid,
        'email' => (string)$order['customer']['email'], 'payment_amount' => $amount,
        'paytr_token' => $token, 'user_basket' => $basketB64,
        'debug_on' => cfg('card.test_mode', true) ? '1' : '0',
        'no_installment' => $noInst, 'max_installment' => $maxInst,
        'user_name' => (string)$order['customer']['name'],
        'user_address' => trim((string)($order['delivery']['address'] ?: (string)cfg('company.address'))),
        'user_phone' => (string)$order['customer']['phone'],
        'merchant_ok_url' => pay_return_url($order, 'ok'),
        'merchant_fail_url' => pay_return_url($order, 'fail'),
        'timeout_limit' => '30', 'currency' => $cur, 'test_mode' => $test, 'lang' => 'tr',
    ];
    pay_log('paytr/get-token →', pay_scrub($fields));
    $res = http_post('https://www.paytr.com/odeme/api/get-token', $fields);
    pay_log('paytr/get-token ←', ['status' => $res['status'], 'body' => mb_substr($res['body'], 0, 500)]);

    $j = json_decode($res['body'], true);
    if (!is_array($j) || ($j['status'] ?? '') !== 'success') {
        return ['error' => 'Ödeme sayfası açılamadı. ' . (string)($j['reason'] ?? $res['error'])];
    }
    return ['mode' => 'iframe', 'url' => 'https://www.paytr.com/odeme/guvenli/' . rawurlencode((string)$j['token'])];
}

/** Notification serveur PayTR (source de vérité) ou retour navigateur. */
function paytr_verify(array $order, array $post): array
{
    pay_log('paytr/callback ←', pay_scrub($post) + ['no' => $order['no']]);
    $key  = (string)cfg('card.merchant_key');
    $salt = (string)cfg('card.merchant_salt');
    $oid  = (string)($post['merchant_oid'] ?? '');
    $status = (string)($post['status'] ?? '');
    $total = (string)($post['total_amount'] ?? '');
    $hash = (string)($post['hash'] ?? '');

    if ($oid === '' || $hash === '') return ['ok' => false, 'code' => '', 'message' => 'Eksik bildirim verisi.', 'txn' => '', 'auth' => ''];
    $calc = base64_encode(hash_hmac('sha256', $oid . $salt . $status . $total, $key, true));
    if (!hash_equals($calc, $hash)) {
        pay_log('paytr/bad hash', ['oid' => $oid]);
        return ['ok' => false, 'code' => 'HASH', 'message' => 'Bildirim imzası doğrulanamadı.', 'txn' => '', 'auth' => ''];
    }
    $expected = (int)round(pay_amount($order) * 100);
    if ($status === 'success' && (int)$total !== $expected) {
        pay_log('paytr/amount mismatch', ['beklenen' => $expected, 'gelen' => $total]);
        return ['ok' => false, 'code' => 'AMOUNT', 'message' => 'Ödeme tutarı eşleşmedi.', 'txn' => '', 'auth' => ''];
    }
    return [
        'ok' => $status === 'success',
        'code' => $status === 'success' ? '0000' : (string)($post['failed_reason_code'] ?? 'FAIL'),
        'message' => (string)($post['failed_reason_msg'] ?? ''),
        'txn' => (string)($post['payment_type'] ?? '') . ' ' . $oid,
        'auth' => '',
    ];
}

// ===============================================================
//  Application du résultat à la commande (idempotent)
// ===============================================================
function pay_apply_result(string $no, array $v): ?array
{
    return with_lock('orders', function () use ($no, $v) {
        $list = orders_load();
        foreach ($list as $i => $o) {
            if (($o['no'] ?? '') !== $no) continue;
            if (!empty($o['payment']['paid'])) return $list[$i];                    // déjà traité

            if ($v['ok']) {
                $list[$i]['payment']['paid'] = true;
                $list[$i]['payment']['state'] = 'paid';
                $list[$i]['payment']['txn'] = (string)$v['txn'];
                $list[$i]['payment']['auth'] = (string)$v['auth'];
                $list[$i]['payment']['code'] = (string)$v['code'];
                $list[$i]['payment']['at'] = date('c');
                unset($list[$i]['payment']['error']);                              // ancien échec effacé
                $list[$i]['status'] = 'new';
                $list[$i]['history'][] = ['at' => date('c'), 'status' => 'new',
                    'note' => 'Kart ile ödeme alındı (3D Secure) · onay kodu ' . ($v['auth'] ?: '-') . ' · işlem ' . ($v['txn'] ?: '-')];
            } else {
                $list[$i]['payment']['state'] = 'failed';
                $list[$i]['payment']['code'] = (string)$v['code'];
                $list[$i]['payment']['error'] = mb_substr((string)$v['message'], 0, 300);
                $list[$i]['history'][] = ['at' => date('c'), 'status' => $list[$i]['status'],
                    'note' => 'Kart ödemesi başarısız' . ($v['code'] !== '' ? ' (kod ' . $v['code'] . ')' : '') . '. ' . $v['message']];
            }
            orders_save($list);
            return $list[$i];
        }
        return null;
    });
}

/** Après un paiement réussi : stock + e-mails, une seule fois. */
function pay_finalize(array $order): array
{
    if (!empty($order['stock_done'])) return $order;
    $products = load_products();
    $changed = false;
    foreach ((array)$order['items'] as $it) {
        $i = product_index($products, (string)$it['id']);
        if ($i === null || !$products[$i]['track_stock']) continue;
        $products[$i]['stock'] = max(0, $products[$i]['stock'] - (int)$it['qty']);
        $changed = true;
    }
    if ($changed) save_products($products);
    $order = order_update((string)$order['no'], function (array $o) { $o['stock_done'] = true; return $o; }) ?? $order;

    mail_order_customer($order);
    mail_order_shop($order);
    log_event('order', $order['no'] . ' · kart ödemesi onaylandı');
    return $order;
}
