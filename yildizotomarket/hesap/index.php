<?php
// ============================================================
//  Espace client : inscription, connexion, commandes, adresses,
//  informations, mot de passe, droits KVKK.
// ============================================================
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

shop_session_start();
$csrf = (string)$_SESSION['csrf'];

function ck(): void
{
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}
function fl(string $msg, string $type = 'ok'): void { $_SESSION['aflash'][] = [$type, $msg]; }
function go(string $q = ''): never { header('Location: /hesap/' . $q, true, 303); exit; }

$errors = [];
$me = acc_current();
$p  = (string)($_GET['p'] ?? '');
$do = (string)($_POST['do'] ?? '');

// =============================================================
//  Actions
// =============================================================

// ---------- Connexion ----------
if ($do === 'login') {
    ck();
    $email = trim((string)($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    if (trim((string)($_POST['website'] ?? '')) !== '') $errors[] = 'İstek doğrulanamadı.';
    elseif (!rate_limit('login', 10, 900)) $errors[] = 'Çok fazla giriş denemesi yapıldı. 15 dakika sonra tekrar deneyin.';
    else {
        $acc = acc_find_email($email);
        if (!$acc || !acc_check_password($acc, $pw)) {
            $errors[] = 'E-posta veya şifre hatalı.';
            log_event('account', 'başarısız giriş · ' . mb_substr($email, 0, 60));
        } elseif (($acc['status'] ?? 'active') !== 'active') {
            $errors[] = 'Hesabınız askıya alınmış. Lütfen bizimle iletişime geçin.';
        } else {
            acc_login($acc);
            fl('Hoş geldiniz, ' . ($acc['name'] ?: $acc['email']) . '.');
            $next = (string)($_POST['next'] ?? '');
            if ($next === 'siparis') { header('Location: /siparis/', true, 303); exit; }
            go('');
        }
    }
    $p = 'giris';
}

// ---------- Inscription ----------
if ($do === 'register') {
    ck();
    $email = trim((string)($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password2'] ?? '');
    $name  = trim((string)($_POST['name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $phoneN = $phone === '' ? '' : (phone_tr($phone) ?? '');

    if (trim((string)($_POST['website'] ?? '')) !== '') $errors[] = 'İstek doğrulanamadı.';
    if (!rate_limit('register', 6, 3600)) $errors[] = 'Çok fazla kayıt denemesi yapıldı. Daha sonra tekrar deneyin.';
    if (mb_strlen($name) < 3) $errors[] = 'Ad ve soyadınızı yazın.';
    if (!valid_email($email)) $errors[] = 'Geçerli bir e-posta adresi girin.';
    if (!acc_password_ok($pw)) $errors[] = 'Şifre en az 8 karakter olmalı.';
    if ($pw !== $pw2) $errors[] = 'İki şifre birbirini tutmuyor.';
    if ($phone !== '' && $phoneN === '') $errors[] = 'Geçerli bir cep telefonu girin (örn. 0532 123 45 67).';
    if (empty($_POST['c_kvkk'])) $errors[] = 'Üyelik için KVKK aydınlatma metnini onaylamanız gerekiyor.';
    if (empty($_POST['c_terms'])) $errors[] = 'Üyelik için kullanım koşullarını kabul etmeniz gerekiyor.';
    if (!$errors && acc_find_email($email)) $errors[] = 'Bu e-posta adresiyle zaten bir hesap var. Şifrenizi unuttuysanız sıfırlayabilirsiniz.';

    if (!$errors) {
        try {
            $acc = acc_create([
                'email' => $email, 'password' => $pw, 'name' => $name, 'phone' => $phoneN,
                'marketing' => !empty($_POST['c_marketing']),
            ]);
            if (!empty($_POST['c_marketing'])) {
                $s = sub_upsert([
                    'email' => acc_norm_email($email), 'name' => $name, 'phone' => $phoneN,
                    'status' => 'confirmed', 'confirmed_at' => date('c'), 'source' => 'üyelik formu',
                    'ip' => client_ip_hash(), 'consent' => 'Üyelik formunda ticari elektronik ileti onayı verildi.',
                    'token' => new_token(16),
                ]);
                log_event('subscribe', $s['email'] . ' (üyelik)');
            }
            mail_account_welcome($acc);
            acc_login($acc);
            fl('Hesabınız oluşturuldu. Doğrulama bağlantısı e-posta adresinize gönderildi.');
            go('');
        } catch (Throwable $ex) {
            $errors[] = $ex->getMessage();
        }
    }
    $p = 'kayit';
}

// ---------- Mot de passe oublié ----------
if ($do === 'forgot') {
    ck();
    $email = trim((string)($_POST['email'] ?? ''));
    if (!rate_limit('forgot', 6, 3600)) {
        $errors[] = 'Çok fazla istek gönderildi. Daha sonra tekrar deneyin.';
        $p = 'sifremi-unuttum';
    } else {
        $acc = acc_find_email($email);
        if ($acc) {
            $tok = acc_start_reset((string)$acc['id']);
            mail_account_reset($acc, $tok);
            log_event('account', 'şifre sıfırlama istendi · ' . $acc['email']);
        }
        // Réponse identique, que le compte existe ou non (pas d'énumération d'adresses).
        fl('Bu adresle bir hesap varsa, şifre sıfırlama bağlantısı gönderildi. Gelen kutunuzu ve gereksiz (spam) klasörünü kontrol edin.', 'info');
        go('?p=giris');
    }
}

// ---------- Nouveau mot de passe depuis le lien ----------
if ($do === 'reset') {
    ck();
    $tok = (string)($_POST['t'] ?? '');
    $acc = acc_find_token('reset_token', $tok);
    $pw  = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');
    if (!$acc || !acc_reset_valid($acc)) $errors[] = 'Bağlantı geçersiz veya süresi dolmuş. Yeniden sıfırlama isteyin.';
    if (!acc_password_ok($pw)) $errors[] = 'Şifre en az 8 karakter olmalı.';
    if ($pw !== $pw2) $errors[] = 'İki şifre birbirini tutmuyor.';
    if (!$errors && $acc) {
        acc_set_password((string)$acc['id'], $pw);
        mail_account_password_changed($acc);
        log_event('account', 'şifre sıfırlandı · ' . $acc['email']);
        fl('Şifreniz güncellendi, giriş yapabilirsiniz.');
        go('?p=giris');
    }
    $p = 'sifre-sifirla';
}

// ---------- Déconnexion ----------
if ($do === 'logout') { ck(); acc_logout(); fl('Çıkış yapıldı.', 'info'); go('?p=giris'); }

// ---------- Actions nécessitant une connexion ----------
if ($me && $do !== '') {
    if ($do === 'profile') {
        ck();
        $name  = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $phoneN = $phone === '' ? '' : (phone_tr($phone) ?? '');
        $type  = ($_POST['type'] ?? 'bireysel') === 'kurumsal' ? 'kurumsal' : 'bireysel';
        if (mb_strlen($name) < 3) $errors[] = 'Ad ve soyadınızı yazın.';
        if ($phone !== '' && $phoneN === '') $errors[] = 'Geçerli bir cep telefonu girin.';
        if ($type === 'kurumsal') {
            if (trim((string)($_POST['company'] ?? '')) === '') $errors[] = 'Kurumsal fatura için firma unvanı gerekli.';
            if (trim((string)($_POST['tax_no'] ?? '')) === '') $errors[] = 'Kurumsal fatura için vergi numarası gerekli.';
        }
        if (!$errors) {
            $me = acc_update((string)$me['id'], function (array $a) use ($name, $phoneN, $type) {
                $a['name'] = $name;
                $a['phone'] = $phoneN;
                $a['type'] = $type;
                $a['company']    = mb_substr(trim((string)($_POST['company'] ?? '')), 0, 120);
                $a['tax_office'] = mb_substr(trim((string)($_POST['tax_office'] ?? '')), 0, 60);
                $a['tax_no']     = mb_substr(trim((string)($_POST['tax_no'] ?? '')), 0, 20);
                return $a;
            });
            fl('Bilgileriniz güncellendi.');
            go('?p=bilgiler');
        }
        $p = 'bilgiler';
    }

    if ($do === 'password') {
        ck();
        $cur = (string)($_POST['current'] ?? '');
        $pw  = (string)($_POST['password'] ?? '');
        $pw2 = (string)($_POST['password2'] ?? '');
        if (!acc_check_password($me, $cur)) $errors[] = 'Mevcut şifreniz hatalı.';
        if (!acc_password_ok($pw)) $errors[] = 'Yeni şifre en az 8 karakter olmalı.';
        if ($pw !== $pw2) $errors[] = 'İki şifre birbirini tutmuyor.';
        if (!$errors) {
            acc_set_password((string)$me['id'], $pw);
            mail_account_password_changed($me);
            fl('Şifreniz değiştirildi.');
            go('?p=sifre');
        }
        $p = 'sifre';
    }

    if ($do === 'addr') {
        ck();
        $ad = [
            'id'       => preg_replace('/[^a-zA-Z0-9]/', '', (string)($_POST['aid'] ?? '')) ?? '',
            'label'    => mb_substr(trim((string)($_POST['label'] ?? '')), 0, 40),
            'name'     => mb_substr(trim((string)($_POST['aname'] ?? '')), 0, 80),
            'phone'    => '',
            'address'  => mb_substr(trim((string)($_POST['address'] ?? '')), 0, 400),
            'city'     => mb_substr(trim((string)($_POST['city'] ?? '')), 0, 40),
            'district' => mb_substr(trim((string)($_POST['district'] ?? '')), 0, 60),
            'mahalle'  => mb_substr(trim((string)($_POST['mahalle'] ?? '')), 0, 80),
            'zip'      => mb_substr(trim((string)($_POST['zip'] ?? '')), 0, 10),
            'default'  => !empty($_POST['is_default']),
        ];
        $ph = trim((string)($_POST['aphone'] ?? ''));
        $ad['phone'] = $ph === '' ? '' : (phone_tr($ph) ?? '');
        if ($ad['label'] === '') $errors[] = 'Adrese bir başlık verin (Ev, İş gibi).';
        if (mb_strlen($ad['name']) < 3) $errors[] = 'Teslim alacak kişinin adını yazın.';
        if ($ph !== '' && $ad['phone'] === '') $errors[] = 'Geçerli bir cep telefonu girin.';
        if (mb_strlen($ad['address']) < 12) $errors[] = 'Açık adresi eksiksiz yazın (mahalle, cadde, no, daire).';
        if ($ad['city'] === '') $errors[] = 'İl seçin.';
        if ($ad['district'] === '') $errors[] = 'İlçe seçin.';
        elseif (!adres_ilce_gecerli($ad['city'], $ad['district'])) {
            $errors[] = '“' . $ad['district'] . '” ilçesi ' . $ad['city'] . ' iline ait değil. Listeden seçin.';
        }
        $ad['city'] = adres_il_duzelt($ad['city']);
        if ($ad['zip'] === '' && $ad['mahalle'] !== '') {
            $ad['zip'] = adres_posta_kodu($ad['city'], $ad['district'], $ad['mahalle']);
        }
        if (count((array)($me['addresses'] ?? [])) >= 10 && $ad['id'] === '') $errors[] = 'En fazla 10 adres kaydedebilirsiniz.';
        if (!$errors) {
            acc_addr_save((string)$me['id'], $ad);
            fl('Adres kaydedildi.');
            go('?p=adresler');
        }
        $p = 'adres';
    }

    if ($do === 'addr-del') {
        ck();
        acc_addr_delete((string)$me['id'], (string)($_POST['aid'] ?? ''));
        fl('Adres silindi.', 'info');
        go('?p=adresler');
    }

    if ($do === 'marketing') {
        ck();
        $on = !empty($_POST['on']);
        acc_update((string)$me['id'], function (array $a) use ($on) {
            $a['consents']['marketing'] = $on;
            $a['consents']['marketing_at'] = date('c');
            return $a;
        });
        if ($on) {
            sub_upsert([
                'email' => acc_norm_email((string)$me['email']), 'name' => (string)$me['name'], 'phone' => (string)$me['phone'],
                'status' => 'confirmed', 'confirmed_at' => date('c'), 'source' => 'hesabım sayfası',
                'ip' => client_ip_hash(), 'consent' => 'Üyelik hesabından ticari elektronik ileti onayı verildi.',
                'token' => new_token(16),
            ]);
        } else {
            $s = sub_find((string)$me['email']);
            if ($s) sub_set_status((string)$s['token'], 'unsubscribed');
        }
        fl($on ? 'Kampanya e-postalarına abone oldunuz.' : 'Kampanya e-postaları durduruldu.');
        go('?p=bulten');
    }

    if ($do === 'resend') {
        ck();
        if (!rate_limit('verify', 5, 3600)) { fl('Çok fazla istek gönderildi, daha sonra tekrar deneyin.', 'err'); go(''); }
        $me = acc_update((string)$me['id'], function (array $a) {
            if (($a['verify_token'] ?? '') === '') $a['verify_token'] = new_token(16);
            return $a;
        });
        mail_account_verify($me);
        fl('Doğrulama e-postası yeniden gönderildi.', 'info');
        go('');
    }

    if ($do === 'delete') {
        ck();
        if (!acc_check_password($me, (string)($_POST['password'] ?? ''))) {
            $errors[] = 'Hesabı silmek için şifrenizi doğru girmelisiniz.';
            $p = 'sil';
        } else {
            $copy = $me;
            sub_delete((string)$me['email']);
            acc_delete((string)$me['id']);
            acc_logout();
            mail_account_deleted($copy);
            log_event('account', 'hesap silindi · ' . $copy['email']);
            fl('Hesabınız silindi. Yasal saklama yükümlülüğü nedeniyle fatura ve sipariş kayıtları saklanmaya devam eder.', 'info');
            go('?p=giris');
        }
    }
}

// ---------- Vérification de l'adresse e-mail ----------
if ($p === 'dogrula') {
    $tok = (string)($_GET['t'] ?? '');
    $acc = acc_find_token('verify_token', $tok);
    if ($acc) {
        acc_update((string)$acc['id'], function (array $a) {
            $a['verified_at'] = date('c');
            $a['verify_token'] = '';
            return $a;
        });
        if ($me && (string)$me['id'] === (string)$acc['id']) $me = acc_find_id((string)$acc['id']);
        fl('E-posta adresiniz doğrulandı.');
    } else {
        fl('Doğrulama bağlantısı geçersiz veya daha önce kullanılmış.', 'err');
    }
    go($me ? '' : '?p=giris');
}

// ---------- Export des données (KVKK) ----------
if ($me && $p === 'veriler' && (string)($_GET['indir'] ?? '') === '1') {
    $json = json_encode(acc_export($me), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="verilerim-' . date('Ymd') . '.json"');
    header('X-Robots-Tag: noindex');
    echo $json;
    exit;
}

// =============================================================
//  Rendu
// =============================================================
$flashes = (array)($_SESSION['aflash'] ?? []);
unset($_SESSION['aflash']);

$PAGES_GUEST = ['giris', 'kayit', 'sifremi-unuttum', 'sifre-sifirla'];
if (!$me && !in_array($p, $PAGES_GUEST, true)) $p = 'giris';
if ($me && in_array($p, $PAGES_GUEST, true)) $p = '';

$titles = [
    ''            => 'Hesabım',
    'giris'       => 'Giriş yap',
    'kayit'       => 'Üye ol',
    'sifremi-unuttum' => 'Şifremi unuttum',
    'sifre-sifirla'   => 'Yeni şifre belirle',
    'siparisler'  => 'Siparişlerim',
    'siparis'     => 'Sipariş detayı',
    'adresler'    => 'Adreslerim',
    'adres'       => 'Adres',
    'bilgiler'    => 'Bilgilerim',
    'sifre'       => 'Şifre değiştir',
    'bulten'      => 'E-posta tercihleri',
    'veriler'     => 'Verilerim (KVKK)',
    'sil'         => 'Hesabımı sil',
];
page_head($titles[$p] ?? 'Hesabım', 'Siparişlerinizi takip edin, adreslerinizi yönetin.', true);

foreach ($flashes as [$ty, $msg]) echo '<div class="flash ' . e($ty) . '">' . e($msg) . '</div>';
foreach ($errors as $m) echo '<div class="flash err">' . e($m) . '</div>';

// ---------- Pages publiques (non connecté) ----------
if (!$me) {
    echo '<div class="authbox">';

    if ($p === 'kayit') {
        $old = fn(string $k) => e((string)($_POST[$k] ?? ''));
        echo '<div class="card"><h1>Üye ol</h1>'
            . '<p class="muted">Üyelik ücretsizdir. Siparişlerinizi takip eder, adreslerinizi kaydeder ve daha hızlı sipariş verirsiniz.</p>'
            . '<form method="post" novalidate>'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="register">'
            . '<div style="position:absolute;left:-9999px"><label>Web sitesi</label><input type="text" name="website" tabindex="-1" autocomplete="off"></div>'
            . '<label for="name">Ad soyad *</label><input id="name" type="text" name="name" required maxlength="80" autocomplete="name" value="' . $old('name') . '">'
            . '<label for="email" style="margin-top:12px">E-posta *</label><input id="email" type="email" name="email" required maxlength="120" autocomplete="email" value="' . $old('email') . '">'
            . '<label for="phone" style="margin-top:12px">Cep telefonu</label><input id="phone" type="tel" name="phone" maxlength="20" placeholder="0532 123 45 67" autocomplete="tel" value="' . $old('phone') . '">'
            . '<div class="grid g2" style="margin-top:12px">'
            . '<div><label for="pw">Şifre *</label><input id="pw" type="password" name="password" required minlength="8" autocomplete="new-password"><div class="muted">En az 8 karakter.</div></div>'
            . '<div><label for="pw2">Şifre (tekrar) *</label><input id="pw2" type="password" name="password2" required minlength="8" autocomplete="new-password"></div>'
            . '</div>'
            . '<div style="margin-top:16px">'
            . '<label class="chk"><input type="checkbox" name="c_kvkk" value="1" required><span><a href="/yasal/?s=kvkk" target="_blank" rel="noopener">KVKK Aydınlatma Metni</a>’ni okudum. *</span></label>'
            . '<label class="chk"><input type="checkbox" name="c_terms" value="1" required><span><a href="/yasal/?s=kullanim" target="_blank" rel="noopener">Kullanım Koşulları</a>’nı kabul ediyorum. *</span></label>'
            . '<label class="chk"><input type="checkbox" name="c_marketing" value="1"><span>Kampanya ve yeni ürün duyurularını e-posta ile almak istiyorum (<a href="/yasal/?s=acik-riza" target="_blank" rel="noopener">açık rıza metni</a>). İsteğe bağlıdır.</span></label>'
            . '</div>'
            . '<button class="btn amber" style="margin-top:14px;width:100%">Hesap oluştur</button>'
            . '</form>'
            . '<p class="muted" style="margin-top:16px;text-align:center">Zaten üye misiniz? <a href="/hesap/?p=giris">Giriş yapın</a></p>'
            . '</div>';
    } elseif ($p === 'sifremi-unuttum') {
        echo '<div class="card"><h1>Şifremi unuttum</h1>'
            . '<p class="muted">Hesabınızın e-posta adresini yazın; şifre belirleme bağlantısını gönderelim.</p>'
            . '<form method="post"><input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="forgot">'
            . '<label for="email">E-posta</label><input id="email" type="email" name="email" required maxlength="120" autocomplete="email">'
            . '<button class="btn amber" style="margin-top:14px;width:100%">Sıfırlama bağlantısı gönder</button></form>'
            . '<p class="muted" style="margin-top:16px;text-align:center"><a href="/hesap/?p=giris">Giriş sayfasına dön</a></p></div>';
    } elseif ($p === 'sifre-sifirla') {
        $tok = (string)($_REQUEST['t'] ?? '');
        $acc = acc_find_token('reset_token', $tok);
        if (!$acc || !acc_reset_valid($acc)) {
            echo '<div class="card"><h1>Bağlantı geçersiz</h1>'
                . '<p>Şifre sıfırlama bağlantısının süresi dolmuş veya daha önce kullanılmış.</p>'
                . '<p><a class="btn amber" href="/hesap/?p=sifremi-unuttum">Yeniden gönder</a></p></div>';
        } else {
            echo '<div class="card"><h1>Yeni şifre belirle</h1>'
                . '<p class="muted">' . e((string)$acc['email']) . ' hesabı için yeni bir şifre yazın.</p>'
                . '<form method="post"><input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="reset">'
                . '<input type="hidden" name="t" value="' . e($tok) . '">'
                . '<label for="pw">Yeni şifre</label><input id="pw" type="password" name="password" required minlength="8" autocomplete="new-password">'
                . '<label for="pw2" style="margin-top:12px">Yeni şifre (tekrar)</label><input id="pw2" type="password" name="password2" required minlength="8" autocomplete="new-password">'
                . '<button class="btn amber" style="margin-top:14px;width:100%">Şifreyi kaydet</button></form></div>';
        }
    } else {
        $next = (string)($_GET['devam'] ?? '');
        echo '<div class="card"><h1>Giriş yap</h1>'
            . ($next === 'siparis' ? '<div class="flash info">Siparişinizi hesabınıza bağlamak için giriş yapın. Üye olmadan da sipariş verebilirsiniz.</div>' : '')
            . '<form method="post" novalidate><input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="login">'
            . '<input type="hidden" name="next" value="' . e($next) . '">'
            . '<div style="position:absolute;left:-9999px"><label>Web sitesi</label><input type="text" name="website" tabindex="-1" autocomplete="off"></div>'
            . '<label for="email">E-posta</label><input id="email" type="email" name="email" required maxlength="120" autocomplete="email" value="' . e((string)($_POST['email'] ?? '')) . '">'
            . '<label for="pw" style="margin-top:12px">Şifre</label><input id="pw" type="password" name="password" required autocomplete="current-password">'
            . '<button class="btn amber" style="margin-top:16px;width:100%">Giriş yap</button></form>'
            . '<p class="muted" style="margin-top:14px;text-align:center"><a href="/hesap/?p=sifremi-unuttum">Şifremi unuttum</a></p>'
            . '<hr style="border:0;border-top:1px solid var(--line);margin:18px 0">'
            . '<p style="text-align:center;margin:0">Henüz üye değil misiniz?<br><a class="btn ghost" style="margin-top:10px" href="/hesap/?p=kayit">Ücretsiz üye ol</a></p>'
            . '<p class="muted" style="margin-top:16px;text-align:center">Üye olmadan verdiğiniz siparişleri <a href="/siparis-takip/">sipariş takibi</a> sayfasından sorgulayabilirsiniz.</p>'
            . '</div>';
    }

    echo '</div>';
    page_foot();
    exit;
}

// ---------- Espace connecté ----------
$stats = acc_stats($me);
$nav = [
    ''           => ['Özet', ''],
    'siparisler' => ['Siparişlerim', $stats['count'] ? ' (' . $stats['count'] . ')' : ''],
    'adresler'   => ['Adreslerim', ''],
    'bilgiler'   => ['Bilgilerim', ''],
    'sifre'      => ['Şifre değiştir', ''],
    'bulten'     => ['E-posta tercihleri', ''],
    'veriler'    => ['Verilerim (KVKK)', ''],
];
$cur = in_array($p, ['siparis', 'adres'], true) ? ($p === 'siparis' ? 'siparisler' : 'adresler') : $p;

echo '<div class="acc"><aside class="accnav">';
foreach ($nav as $k => [$lbl, $suf]) {
    echo '<a class="' . ($cur === $k ? 'on' : '') . '" href="/hesap/' . ($k !== '' ? '?p=' . e($k) : '') . '">' . e($lbl . $suf) . '</a>';
}
echo '<hr>'
    . '<form method="post"><input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="logout">'
    . '<button class="accnav-out" style="all:unset;display:block;width:100%;padding:10px 12px;border-radius:10px;cursor:pointer;font-weight:600;font-size:14.5px;color:var(--err)">Çıkış yap</button></form>'
    . '</aside><div>';

// Rappel de vérification d'adresse
if (trim((string)($me['verified_at'] ?? '')) === '') {
    echo '<div class="flash info">E-posta adresiniz henüz doğrulanmadı. Gelen kutunuzdaki bağlantıya tıklayın. '
        . '<form method="post" style="display:inline"><input type="hidden" name="csrf" value="' . e($csrf) . '">'
        . '<input type="hidden" name="do" value="resend">'
        . '<button class="btn ghost sm" style="margin-left:8px">Yeniden gönder</button></form></div>';
}

// ===== Özet =====
if ($p === '') {
    echo '<div class="card"><h1 style="margin-bottom:4px">Merhaba, ' . e((string)($me['name'] ?: $me['email'])) . '</h1>'
        . '<p class="muted">' . e((string)$me['email']) . ' · Üyelik: ' . e(date('d.m.Y', strtotime((string)$me['created']))) . '</p></div>';
    echo '<div class="kpis">'
        . '<div class="kpi"><span>Toplam sipariş</span><b>' . (int)$stats['count'] . '</b></div>'
        . '<div class="kpi"><span>Devam eden sipariş</span><b>' . (int)$stats['open'] . '</b></div>'
        . '<div class="kpi"><span>Toplam harcama</span><b>' . e(money_tl((float)$stats['spent'])) . '</b></div>'
        . '</div>';
    $orders = acc_orders($me);
    echo '<div class="card"><h2>Son siparişleriniz</h2>';
    if (!$orders) {
        echo '<p class="muted">Henüz siparişiniz yok.</p><p><a class="btn amber" href="/#store">Mağazaya git</a></p>';
    } else {
        echo '<table class="olist"><tr><th>Sipariş</th><th>Tarih</th><th>Durum</th><th style="text-align:right">Tutar</th></tr>';
        foreach (array_slice($orders, 0, 5) as $o) {
            echo '<tr><td><a href="/hesap/?p=siparis&no=' . e(rawurlencode((string)$o['no'])) . '"><b>' . e((string)$o['no']) . '</b></a></td>'
                . '<td class="muted">' . e(date('d.m.Y', strtotime((string)$o['created']))) . '</td>'
                . '<td><span class="badge" style="background:' . e(status_color((string)$o['status'])) . ';color:#fff">' . e(status_label((string)$o['status'])) . '</span></td>'
                . '<td style="text-align:right"><b>' . e(money_tl((float)$o['totals']['total'])) . '</b></td></tr>';
        }
        echo '</table>';
        if (count($orders) > 5) echo '<p style="margin-top:12px"><a class="btn ghost sm" href="/hesap/?p=siparisler">Tüm siparişlerim</a></p>';
    }
    echo '</div>';
    $def = acc_addr_default($me);
    echo '<div class="card"><h2>Varsayılan teslimat adresi</h2>'
        . ($def
            ? '<p><b>' . e((string)$def['label']) . '</b><br>' . e((string)$def['name']) . '<br>' . nl2br(e((string)$def['address']))
              . '<br>' . e(trim((string)($def['mahalle'] ?? '')) !== '' ? (string)$def['mahalle'] . ' · ' : '')
              . e($def['district'] . ' / ' . $def['city']) . '</p>'
            : '<p class="muted">Kayıtlı adresiniz yok. Adres eklerseniz siparişlerinizde otomatik dolar.</p>')
        . '<p><a class="btn ghost sm" href="/hesap/?p=adresler">Adreslerimi yönet</a></p></div>';
}

// ===== Siparişlerim =====
if ($p === 'siparisler') {
    $orders = acc_orders($me);
    echo '<div class="card"><h1>Siparişlerim</h1>';
    if (!$orders) {
        echo '<p class="muted">Henüz siparişiniz yok. Üye olmadan önce verdiğiniz siparişler, aynı e-posta adresi kullanıldıysa burada görünür.</p>'
            . '<p><a class="btn amber" href="/#store">Mağazaya git</a></p>';
    } else {
        echo '<table class="olist"><tr><th>Sipariş</th><th>Tarih</th><th>Ürün</th><th>Durum</th><th style="text-align:right">Tutar</th></tr>';
        foreach ($orders as $o) {
            $n = 0;
            foreach ((array)$o['items'] as $it) $n += (int)$it['qty'];
            echo '<tr><td><a href="/hesap/?p=siparis&no=' . e(rawurlencode((string)$o['no'])) . '"><b>' . e((string)$o['no']) . '</b></a></td>'
                . '<td class="muted">' . e(date('d.m.Y', strtotime((string)$o['created']))) . '</td>'
                . '<td class="muted">' . $n . ' adet</td>'
                . '<td><span class="badge" style="background:' . e(status_color((string)$o['status'])) . ';color:#fff">' . e(status_label((string)$o['status'])) . '</span></td>'
                . '<td style="text-align:right"><b>' . e(money_tl((float)$o['totals']['total'])) . '</b></td></tr>';
        }
        echo '</table>';
    }
    echo '</div>';
}

// ===== Détail d'une commande =====
if ($p === 'siparis') {
    $no = (string)($_GET['no'] ?? '');
    $o = null;
    foreach (acc_orders($me) as $x) if ((string)$x['no'] === $no) { $o = $x; break; }
    if (!$o) {
        echo '<div class="card"><h1>Sipariş bulunamadı</h1><p>Bu sipariş hesabınıza bağlı değil. '
            . '<a href="/hesap/?p=siparisler">Siparişlerime dön</a></p></div>';
    } else {
        echo order_detail_html($o);
        echo '<p><a class="btn ghost sm" href="/hesap/?p=siparisler">← Siparişlerime dön</a> '
            . '<a class="btn ghost sm" href="' . e(order_public_url($o)) . '">Takip sayfası</a></p>';
    }
}

// ===== Adreslerim =====
if ($p === 'adresler') {
    $list = (array)($me['addresses'] ?? []);
    echo '<div class="card"><h1>Adreslerim</h1>'
        . '<p class="muted">Kayıtlı adresleriniz sipariş formunda tek tıkla doldurulur. En fazla 10 adres kaydedebilirsiniz.</p>';
    foreach ($list as $ad) {
        echo '<div class="addrbox' . (!empty($ad['default']) ? ' def' : '') . '">'
            . '<b>' . e((string)$ad['label']) . '</b>'
            . (!empty($ad['default']) ? ' <span class="badge sale">Varsayılan</span>' : '')
            . '<div class="muted" style="margin-top:6px">' . e((string)$ad['name'])
            . ((string)$ad['phone'] !== '' ? ' · ' . e((string)$ad['phone']) : '') . '</div>'
            . '<div style="margin-top:6px">' . nl2br(e((string)$ad['address'])) . '<br>'
            . e(trim((string)($ad['mahalle'] ?? '')) !== '' ? (string)$ad['mahalle'] . ' · ' : '')
            . e($ad['district'] . ' / ' . $ad['city']) . ((string)$ad['zip'] !== '' ? ' ' . e((string)$ad['zip']) : '') . '</div>'
            . '<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">'
            . '<a class="btn ghost sm" href="/hesap/?p=adres&aid=' . e(rawurlencode((string)$ad['id'])) . '">Düzenle</a>'
            . '<form method="post" onsubmit="return confirm(\'Bu adres silinsin mi?\')"><input type="hidden" name="csrf" value="' . e($csrf) . '">'
            . '<input type="hidden" name="do" value="addr-del"><input type="hidden" name="aid" value="' . e((string)$ad['id']) . '">'
            . '<button class="btn ghost sm">Sil</button></form>'
            . '</div></div>';
    }
    if (!$list) echo '<p class="muted">Henüz adres eklemediniz.</p>';
    echo '<p style="margin-top:12px"><a class="btn amber" href="/hesap/?p=adres">+ Yeni adres ekle</a></p></div>';
}

// ===== Formulaire d'adresse =====
if ($p === 'adres') {
    $aid = (string)($_GET['aid'] ?? ($_POST['aid'] ?? ''));
    $ad = $aid !== '' ? (acc_addr_find($me, $aid) ?? acc_addr_blank()) : acc_addr_blank();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ad = array_merge($ad, [
            'label' => (string)($_POST['label'] ?? ''), 'name' => (string)($_POST['aname'] ?? ''),
            'phone' => (string)($_POST['aphone'] ?? ''), 'address' => (string)($_POST['address'] ?? ''),
            'city' => (string)($_POST['city'] ?? ''), 'district' => (string)($_POST['district'] ?? ''),
            'mahalle' => (string)($_POST['mahalle'] ?? ''),
            'zip' => (string)($_POST['zip'] ?? ''), 'default' => !empty($_POST['is_default']),
        ]);
    }
    $av = fn(string $k) => e((string)($ad[$k] ?? ''));
    echo '<form method="post" class="card" data-adres novalidate><h1>' . ($aid !== '' ? 'Adresi düzenle' : 'Yeni adres') . '</h1>'
        . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="addr">'
        . '<input type="hidden" name="aid" value="' . e((string)($ad['id'] ?? '')) . '">'
        . '<div class="grid g2">'
        . '<div><label for="label">Adres başlığı *</label><input id="label" type="text" name="label" required maxlength="40" placeholder="Ev / İş" value="' . $av('label') . '"></div>'
        . '<div><label for="aname">Teslim alacak kişi *</label><input id="aname" type="text" name="aname" required maxlength="80" autocomplete="name" value="' . $av('name') . '"></div>'
        . '</div>'
        . '<div style="margin-top:12px"><label for="aphone">Cep telefonu</label><input id="aphone" type="tel" name="aphone" maxlength="20" placeholder="0532 123 45 67" value="' . $av('phone') . '"></div>'
        . '<div style="margin-top:12px"><label for="address">Açık adres *</label><textarea id="address" name="address" maxlength="400" placeholder="Mahalle, cadde/sokak, bina no, daire no">' . $av('address') . '</textarea></div>'
        . '<div class="grid g2" style="margin-top:12px">'
        . '<div><label for="city">İl *</label><select id="city" name="city" autocomplete="address-level1"><option value="">Seçiniz…</option>';
    $selIl = adres_il_duzelt((string)($ad['city'] ?? ''));
    foreach (tr_cities() as $city) echo '<option value="' . e($city) . '"' . ($selIl === $city ? ' selected' : '') . '>' . e($city) . '</option>';
    echo '</select></div>'
        . '<div><label for="district">İlçe *</label><input id="district" type="text" name="district" maxlength="60" autocomplete="address-level2" placeholder="Yazmaya başlayın veya listeden seçin" value="' . $av('district') . '"></div>'
        . '</div>'
        . '<div class="grid g2" style="margin-top:12px">'
        . '<div><label for="mahalle">Mahalle / köy</label><input id="mahalle" type="text" name="mahalle" maxlength="80" placeholder="Listeden seçin — posta kodu kendiliğinden dolar" value="' . $av('mahalle') . '"></div>'
        . '<div><label for="zip">Posta kodu</label><input id="zip" type="text" name="zip" maxlength="10" inputmode="numeric" autocomplete="postal-code" value="' . $av('zip') . '"></div>'
        . '</div>'
        . '<label class="chk" style="margin-top:12px"><input type="checkbox" name="is_default" value="1" ' . (!empty($ad['default']) ? 'checked' : '') . '><span>Varsayılan teslimat adresim olsun</span></label>'
        . '<div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">'
        . '<button class="btn amber">Adresi kaydet</button>'
        . '<a class="btn ghost" href="/hesap/?p=adresler">Vazgeç</a></div>'
        . '</form>'
        . '<script src="/assets/adres.js?v=' . YOM_VERSION . '" defer></script>';
}

// ===== Bilgilerim =====
if ($p === 'bilgiler') {
    $mv = fn(string $k) => e((string)($_POST[$k] ?? ($me[$k] ?? '')));
    $type = (string)($_POST['type'] ?? $me['type'] ?? 'bireysel');
    echo '<form method="post" class="card" novalidate><h1>Bilgilerim</h1>'
        . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="profile">'
        . '<div class="grid g2">'
        . '<div><label for="name">Ad soyad *</label><input id="name" type="text" name="name" required maxlength="80" autocomplete="name" value="' . $mv('name') . '"></div>'
        . '<div><label for="phone">Cep telefonu</label><input id="phone" type="tel" name="phone" maxlength="20" placeholder="0532 123 45 67" autocomplete="tel" value="' . $mv('phone') . '"></div>'
        . '</div>'
        . '<div style="margin-top:12px"><label>E-posta</label><input type="text" value="' . e((string)$me['email']) . '" disabled>'
        . '<div class="muted">E-posta adresinizi değiştirmek için bizimle iletişime geçin: ' . e((string)cfg('company.email')) . '</div></div>'
        . '<div style="margin-top:12px"><label for="type">Fatura tipi</label>'
        . '<select id="type" name="type" onchange="document.getElementById(\'kur\').style.display=this.value===\'kurumsal\'?\'\':\'none\'">'
        . '<option value="bireysel"' . ($type === 'bireysel' ? ' selected' : '') . '>Bireysel</option>'
        . '<option value="kurumsal"' . ($type === 'kurumsal' ? ' selected' : '') . '>Kurumsal (e-arşiv fatura)</option></select></div>'
        . '<div id="kur" class="grid g3" style="margin-top:12px;' . ($type === 'kurumsal' ? '' : 'display:none') . '">'
        . '<div><label>Firma unvanı</label><input type="text" name="company" maxlength="120" value="' . $mv('company') . '"></div>'
        . '<div><label>Vergi dairesi</label><input type="text" name="tax_office" maxlength="60" value="' . $mv('tax_office') . '"></div>'
        . '<div><label>Vergi no</label><input type="text" name="tax_no" maxlength="20" value="' . $mv('tax_no') . '"></div>'
        . '</div>'
        . '<button class="btn amber" style="margin-top:16px">Kaydet</button></form>';
}

// ===== Şifre =====
if ($p === 'sifre') {
    echo '<form method="post" class="card" novalidate style="max-width:480px"><h1>Şifre değiştir</h1>'
        . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="password">'
        . '<label for="cur">Mevcut şifre</label><input id="cur" type="password" name="current" required autocomplete="current-password">'
        . '<label for="pw" style="margin-top:12px">Yeni şifre</label><input id="pw" type="password" name="password" required minlength="8" autocomplete="new-password">'
        . '<label for="pw2" style="margin-top:12px">Yeni şifre (tekrar)</label><input id="pw2" type="password" name="password2" required minlength="8" autocomplete="new-password">'
        . '<button class="btn amber" style="margin-top:16px">Şifreyi değiştir</button></form>';
}

// ===== E-posta tercihleri =====
if ($p === 'bulten') {
    $on = !empty($me['consents']['marketing']);
    $sub = sub_find((string)$me['email']);
    if ($sub) $on = ((string)($sub['status'] ?? '')) === 'confirmed';
    echo '<div class="card"><h1>E-posta tercihleri</h1>'
        . '<p class="muted">Sipariş onayı, kargo bildirimi gibi <b>işlem e-postaları</b> her zaman gönderilir; '
        . 'bunlar ticari elektronik ileti değildir. Aşağıdaki tercih yalnızca kampanya duyuruları içindir.</p>'
        . '<p><b>Durum:</b> ' . ($on ? 'Kampanya e-postalarına abonesiniz.' : 'Kampanya e-postası almıyorsunuz.') . '</p>'
        . '<form method="post"><input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="marketing">'
        . '<input type="hidden" name="on" value="' . ($on ? '' : '1') . '">'
        . '<button class="btn ' . ($on ? 'ghost' : 'amber') . '">' . ($on ? 'Aboneliği durdur' : 'Kampanyalara abone ol') . '</button></form>'
        . '<p class="muted" style="margin-top:14px">Ticari elektronik iletileri dilediğiniz zaman buradan, iletilerdeki bağlantıdan '
        . 'veya <a href="https://iys.org.tr" target="_blank" rel="noopener">İleti Yönetim Sistemi (İYS)</a> üzerinden reddedebilirsiniz.</p></div>';
}

// ===== Verilerim (KVKK) =====
if ($p === 'veriler') {
    echo '<div class="card"><h1>Verilerim (KVKK)</h1>'
        . '<p>6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında hesabınızdaki tüm verileri indirebilir '
        . 'veya hesabınızı silebilirsiniz.</p>'
        . '<p><a class="btn ghost" href="/hesap/?p=veriler&indir=1">Verilerimi indir (JSON)</a></p>'
        . '<h3>Hangi veriler işleniyor?</h3><ul class="muted">'
        . '<li>Kimlik ve iletişim: ad soyad, e-posta, telefon</li>'
        . '<li>Teslimat ve fatura bilgileri: adres, il/ilçe, kurumsal fatura bilgileri</li>'
        . '<li>İşlem güvenliği: giriş tarihleri, onay kayıtları, IP adresinin şifrelenmiş özeti</li>'
        . '<li>Sipariş geçmişi ve ödeme yöntemi (kart bilgileri sitemizde <b>hiçbir zaman</b> saklanmaz)</li>'
        . '</ul>'
        . '<p class="muted">Ayrıntılar: <a href="/yasal/?s=kvkk">KVKK Aydınlatma Metni</a> · '
        . '<a href="/yasal/?s=gizlilik">Gizlilik Politikası</a> · <a href="/yasal/?s=basvuru">Veri Sahibi Başvuru Formu</a></p>'
        . '<hr style="border:0;border-top:1px solid var(--line);margin:20px 0">'
        . '<h3 style="margin-top:0">Hesabımı sil</h3>'
        . '<p class="muted">Hesabınız ve kayıtlı adresleriniz kalıcı olarak silinir. Vergi Usul Kanunu gereği '
        . 'fatura ve sipariş kayıtları 10 yıl boyunca saklanmaya devam eder.</p>'
        . '<p><a class="btn ghost" style="color:var(--err)" href="/hesap/?p=sil">Hesabımı silmek istiyorum</a></p>'
        . '</div>';
}

// ===== Suppression du compte =====
if ($p === 'sil') {
    echo '<form method="post" class="card" style="max-width:480px"><h1>Hesabımı sil</h1>'
        . '<div class="flash err">Bu işlem geri alınamaz.</div>'
        . '<p class="muted">Onaylamak için şifrenizi girin.</p>'
        . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="delete">'
        . '<label for="dpw">Şifreniz</label><input id="dpw" type="password" name="password" required autocomplete="current-password">'
        . '<div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">'
        . '<button class="btn" style="background:var(--err);color:#fff">Hesabımı kalıcı olarak sil</button>'
        . '<a class="btn ghost" href="/hesap/?p=veriler">Vazgeç</a></div></form>';
}

echo '</div></div>';
page_foot();
