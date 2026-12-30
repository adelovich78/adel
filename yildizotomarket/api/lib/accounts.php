<?php
// ============================================================
//  Comptes clients : inscription, connexion, adresses, commandes.
//  Stockage JSON dans shop-data/accounts.json (hors web).
//  Les mots de passe ne sont jamais stockés en clair (password_hash).
// ============================================================
defined('YOM_LIB') || exit;

// ---------------------------------------------------------------
//  Session partagée boutique (/siparis, /hesap, /odeme)
// ---------------------------------------------------------------
function shop_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    // Certains hébergements cPanel ont un session.save_path inutilisable.
    $sp = (string)ini_get('session.save_path');
    if ($sp === '' || !is_dir($sp) || !is_writable($sp)) {
        $own = DATA_DIR . '/sessions';
        if (!is_dir($own)) @mkdir($own, 0700, true);
        if (is_dir($own) && !is_file($own . '/.htaccess')) {
            @file_put_contents($own . '/.htaccess', "Require all denied\nDeny from all\n");
        }
        if (is_dir($own) && is_writable($own)) session_save_path($own);
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('yom_shop');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
    $_SESSION['csrf'] ??= new_token(16);
}

// ---------------------------------------------------------------
//  Lecture / écriture
// ---------------------------------------------------------------
function acc_load(): array { return array_values(array_filter(read_json(ACCOUNTS_FILE) ?? [], 'is_array')); }
function acc_save(array $l): void { write_json(ACCOUNTS_FILE, array_values($l)); }

function acc_norm_email(string $e): string { return mb_strtolower(trim($e)); }

function acc_find_email(string $email): ?array
{
    $email = acc_norm_email($email);
    if ($email === '') return null;
    foreach (acc_load() as $a) if (acc_norm_email((string)($a['email'] ?? '')) === $email) return $a;
    return null;
}

function acc_find_id(string $id): ?array
{
    if ($id === '') return null;
    foreach (acc_load() as $a) if ((string)($a['id'] ?? '') === $id) return $a;
    return null;
}

/** Recherche par jeton (vérification e-mail ou réinitialisation). */
function acc_find_token(string $field, string $token): ?array
{
    if ($token === '' || !in_array($field, ['verify_token', 'reset_token'], true)) return null;
    foreach (acc_load() as $a) {
        $v = (string)($a[$field] ?? '');
        if ($v !== '' && hash_equals($v, $token)) return $a;
    }
    return null;
}

/** Modifie un compte via un callback, sous verrou. */
function acc_update(string $id, callable $fn): ?array
{
    return with_lock('accounts', function () use ($id, $fn) {
        $list = acc_load();
        foreach ($list as $i => $a) {
            if ((string)($a['id'] ?? '') !== $id) continue;
            $list[$i] = $fn($a);
            acc_save($list);
            return $list[$i];
        }
        return null;
    });
}

function acc_create(array $data): array
{
    return with_lock('accounts', function () use ($data) {
        $email = acc_norm_email((string)$data['email']);
        foreach (acc_load() as $a) {
            if (acc_norm_email((string)($a['email'] ?? '')) === $email) {
                throw new RuntimeException('Bu e-posta adresiyle zaten bir hesap var.');
            }
        }
        $acc = [
            'id'            => 'c' . date('ymd') . '-' . new_token(5),
            'email'         => $email,
            'password_hash' => password_hash((string)$data['password'], PASSWORD_DEFAULT),
            'name'          => trim((string)($data['name'] ?? '')),
            'phone'         => trim((string)($data['phone'] ?? '')),
            'type'          => ($data['type'] ?? 'bireysel') === 'kurumsal' ? 'kurumsal' : 'bireysel',
            'company'       => trim((string)($data['company'] ?? '')),
            'tax_office'    => trim((string)($data['tax_office'] ?? '')),
            'tax_no'        => trim((string)($data['tax_no'] ?? '')),
            'addresses'     => [],
            'status'        => 'active',
            'created'       => date('c'),
            'last_login'    => '',
            'verified_at'   => '',
            'verify_token'  => new_token(16),
            'reset_token'   => '',
            'reset_expires' => 0,
            'consents'      => [
                'kvkk'      => ['at' => date('c'), 'ip' => client_ip_hash()],
                'terms'     => ['at' => date('c'), 'ip' => client_ip_hash()],
                'marketing' => !empty($data['marketing']),
            ],
        ];
        $list = acc_load();
        array_unshift($list, $acc);
        acc_save($list);
        log_event('account', 'yeni hesap · ' . $email);
        return $acc;
    });
}

function acc_delete(string $id): void
{
    with_lock('accounts', function () use ($id) {
        $list = array_values(array_filter(acc_load(), fn($a) => (string)($a['id'] ?? '') !== $id));
        acc_save($list);
    });
}

// ---------------------------------------------------------------
//  Mot de passe
// ---------------------------------------------------------------
function acc_password_ok(string $pw): bool { return mb_strlen($pw) >= 8 && mb_strlen($pw) <= 200; }

function acc_check_password(array $acc, string $pw): bool
{
    return password_verify($pw, (string)($acc['password_hash'] ?? ''));
}

function acc_set_password(string $id, string $pw): void
{
    acc_update($id, function (array $a) use ($pw) {
        $a['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        $a['reset_token'] = '';
        $a['reset_expires'] = 0;
        $a['password_changed'] = date('c');
        return $a;
    });
}

/** Crée un jeton de réinitialisation valable 2 heures. */
function acc_start_reset(string $id): string
{
    $tok = new_token(20);
    acc_update($id, function (array $a) use ($tok) {
        $a['reset_token'] = $tok;
        $a['reset_expires'] = time() + 7200;
        return $a;
    });
    return $tok;
}

function acc_reset_valid(array $acc): bool
{
    return (string)($acc['reset_token'] ?? '') !== '' && (int)($acc['reset_expires'] ?? 0) > time();
}

// ---------------------------------------------------------------
//  Session du client connecté
// ---------------------------------------------------------------
function acc_login(array $acc): void
{
    shop_session_start();
    session_regenerate_id(true);
    $_SESSION['uid'] = (string)$acc['id'];
    $_SESSION['csrf'] ??= new_token(16);
    acc_update((string)$acc['id'], function (array $a) { $a['last_login'] = date('c'); return $a; });
}

function acc_logout(): void
{
    shop_session_start();
    unset($_SESSION['uid']);
    session_regenerate_id(true);
}

/** Compte connecté, ou null. */
function acc_current(): ?array
{
    shop_session_start();
    $id = (string)($_SESSION['uid'] ?? '');
    if ($id === '') return null;
    $a = acc_find_id($id);
    if (!$a || ($a['status'] ?? 'active') !== 'active') { unset($_SESSION['uid']); return null; }
    return $a;
}

// ---------------------------------------------------------------
//  Adresses enregistrées
// ---------------------------------------------------------------
function acc_addr_blank(): array
{
    return ['id' => '', 'label' => '', 'name' => '', 'phone' => '', 'address' => '',
            'city' => '', 'district' => '', 'mahalle' => '', 'zip' => '', 'default' => false];
}

function acc_addr_find(array $acc, string $aid): ?array
{
    foreach ((array)($acc['addresses'] ?? []) as $ad) if ((string)($ad['id'] ?? '') === $aid) return $ad;
    return null;
}

function acc_addr_default(array $acc): ?array
{
    $list = (array)($acc['addresses'] ?? []);
    foreach ($list as $ad) if (!empty($ad['default'])) return $ad;
    return $list ? $list[0] : null;
}

function acc_addr_save(string $id, array $addr): ?array
{
    return acc_update($id, function (array $a) use ($addr) {
        $list = (array)($a['addresses'] ?? []);
        $addr['id'] = (string)($addr['id'] ?? '');
        if ($addr['id'] === '') $addr['id'] = 'a' . new_token(4);
        $found = false;
        foreach ($list as $i => $ad) {
            if ((string)($ad['id'] ?? '') !== $addr['id']) continue;
            $list[$i] = $addr; $found = true; break;
        }
        if (!$found) $list[] = $addr;
        if (!empty($addr['default'])) {
            foreach ($list as $i => $ad) $list[$i]['default'] = ((string)$ad['id'] === $addr['id']);
        } elseif (count($list) === 1) {
            $list[0]['default'] = true;
        }
        $a['addresses'] = array_values($list);
        return $a;
    });
}

function acc_addr_delete(string $id, string $aid): void
{
    acc_update($id, function (array $a) use ($aid) {
        $list = array_values(array_filter((array)($a['addresses'] ?? []), fn($ad) => (string)($ad['id'] ?? '') !== $aid));
        if ($list && !array_filter($list, fn($ad) => !empty($ad['default']))) $list[0]['default'] = true;
        $a['addresses'] = $list;
        return $a;
    });
}

// ---------------------------------------------------------------
//  Commandes rattachées au compte
//  (par identifiant de compte, et par e-mail pour les commandes
//   passées avant la création du compte)
// ---------------------------------------------------------------
function acc_orders(array $acc): array
{
    $id = (string)($acc['id'] ?? '');
    $email = acc_norm_email((string)($acc['email'] ?? ''));
    $out = [];
    foreach (orders_load() as $o) {
        $byId = (string)($o['account_id'] ?? '') !== '' && (string)$o['account_id'] === $id;
        $byMail = $email !== '' && acc_norm_email((string)($o['customer']['email'] ?? '')) === $email;
        if ($byId || $byMail) $out[] = $o;
    }
    return $out;
}

function acc_stats(array $acc): array
{
    $orders = acc_orders($acc);
    $spent = 0.0; $open = 0;
    foreach ($orders as $o) {
        if (in_array((string)($o['status'] ?? ''), ['cancelled', 'returned', 'refunded'], true)) continue;
        $spent += (float)($o['totals']['total'] ?? 0);
        if (!in_array((string)($o['status'] ?? ''), ['delivered'], true)) $open++;
    }
    return ['count' => count($orders), 'spent' => round($spent, 2), 'open' => $open];
}

/** Export KVKK : toutes les données du client dans un tableau. */
function acc_export(array $acc): array
{
    $a = $acc;
    unset($a['password_hash'], $a['verify_token'], $a['reset_token'], $a['reset_expires']);
    $orders = [];
    foreach (acc_orders($acc) as $o) {
        unset($o['token'], $o['admin_note']);
        if (isset($o['payment'])) unset($o['payment']['gateway_raw'], $o['payment']['raw']);
        $orders[] = $o;
    }
    $sub = sub_find((string)$acc['email']);
    if ($sub) unset($sub['token']);
    $no = array_column($orders, 'no');
    $yorum = array_values(array_filter(yorumlar_yukle(), static fn(array $y): bool => in_array($y['order'], $no, true)));
    return ['hesap' => $a, 'siparisler' => $orders, 'yorumlar' => $yorum, 'bulten' => $sub, 'olusturma' => date('c')];
}

/**
 * Comme acc_current(), mais sans ouvrir de session pour un visiteur qui n'en a pas.
 * Utilisé par l'en-tête des pages publiques (aucun cookie inutile).
 */
function acc_current_soft(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE && empty($_COOKIE['yom_shop'])) return null;
    return acc_current();
}

function acc_url(string $q = ''): string { return '/hesap/' . $q; }
