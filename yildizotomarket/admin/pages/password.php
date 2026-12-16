<?php
// Changement du mot de passe de l'administration.
defined('YOM_ADMIN') || exit;

function handle_password(array $CFG): void
{
    if (($_POST['do'] ?? '') !== 'password') return;
    $cur = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify($cur, password_hash_current($CFG))) throw new RuntimeException('Mevcut şifre hatalı.');
    if (mb_strlen($new) < 10) throw new RuntimeException('Yeni şifre en az 10 karakter olmalı.');
    if (!preg_match('/[A-Za-zÇĞİÖŞÜçğıöşü]/u', $new) || !preg_match('/[0-9]/', $new)) throw new RuntimeException('Yeni şifre hem harf hem rakam içermeli.');
    if ($new !== ($_POST['new2'] ?? '')) throw new RuntimeException('Yeni şifreler eşleşmiyor.');
    write_json(DATA_DIR . '/admin.json', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'changed' => date('c')]);
    log_event('admin', 'şifre değiştirildi');
    flash('Şifre değiştirildi.');
    go('p=password');
}

function render_password(array $CFG): void
{
    echo '<h1>Şifre değiştir</h1><p class="muted" style="margin:0 0 18px">Şifreniz yalnızca sizde saklanır; unutulması hâlinde hosting panelinden <code>shop-data/admin.json</code> silinerek sıfırlanır.</p>'
        . '<form method="post" class="card" style="max-width:480px">' . csrf_field() . '<input type="hidden" name="do" value="password">'
        . '<label>Mevcut şifre</label><input type="password" name="current" required autocomplete="current-password">'
        . '<label style="margin-top:12px">Yeni şifre (en az 10 karakter, harf + rakam)</label><input type="password" name="new" required minlength="10" autocomplete="new-password">'
        . '<label style="margin-top:12px">Yeni şifre (tekrar)</label><input type="password" name="new2" required minlength="10" autocomplete="new-password">'
        . '<button class="btn amber" style="margin-top:16px">Şifreyi kaydet</button></form>';
}
