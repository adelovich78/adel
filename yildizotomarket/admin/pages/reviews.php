<?php
// Yorumlar : müşteri yorumlarının onayı, yayımlamama nedeni ve mağaza yanıtı.
defined('YOM_ADMIN') || exit;

function handle_reviews(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');
    $id = (string)($_POST['id'] ?? '');
    $y = yorum_bul($id);
    if (!$y) throw new RuntimeException('Yorum bulunamadı.');
    $yaz = static function (array $yeni) use ($id): void {
        yorumlar_degistir(static fn(array $l): array => array_map(static fn(array $x): array => $x['id'] === $id ? array_merge($x, $yeni) : $x, $l));
    };

    switch ($do) {

    case 'approve':
        $yaz(['status' => 'approved', 'reason' => '']);
        flash('Yorum yayımlandı.');
        break;

    case 'reject':
        $neden = (string)($_POST['reason'] ?? '');
        if (!isset(YORUM_RED[$neden])) throw new RuntimeException('Geri çevirme nedenini seçin; müşteriye bildirilmesi zorunludur.');
        $yaz(['status' => 'rejected', 'reason' => $neden]);
        $ok = mail_yorum_red(array_merge($y, ['reason' => $neden]));
        flash($ok ? 'Yorum yayımlanmadı, nedeni müşteriye e-posta ile bildirildi.' : 'Yorum yayımlanmadı ama <b>e-posta gönderilemedi</b>. Nedeni müşteriye siz bildirin.', $ok ? 'ok' : 'err');
        break;

    case 'reply':
        $t = mb_substr(trim((string)($_POST['reply'] ?? '')), 0, YORUM_UZUNLUK);
        $yaz(['reply' => $t, 'reply_at' => $t !== '' ? date('c') : '']);
        flash($t !== '' ? 'Yanıtınız kaydedildi.' : 'Yanıt kaldırıldı.');
        break;

    case 'delete':
        yorumlar_degistir(static fn(array $l): array => array_filter($l, static fn(array $x): bool => $x['id'] !== $id));
        log_event('review', $y['order'] . ' · ' . $y['product'] . ' yorumu silindi (yönetici)');
        flash('Yorum silindi.');
        break;
    }
    go('p=reviews' . (isset(yorum_durumlari()[$_GET['s'] ?? '']) ? '&s=' . $_GET['s'] : ''));
}

function render_reviews(array $CFG): void
{
    $hepsi = yorumlar_yukle();
    $say = array_count_values(array_column($hepsi, 'status'));
    // Bekleyen yorum varsa sayfa onlarla açılır.
    $s = (string)($_GET['s'] ?? (empty($say['pending']) ? '' : 'pending'));
    $l = isset(yorum_durumlari()[$s]) ? array_filter($hepsi, static fn(array $y): bool => $y['status'] === $s) : $hepsi;

    echo '<div class="bar"><h1>Yorumlar</h1></div>'
        . '<div class="flash info">Yorumu yalnızca siparişi <b>Teslim edildi</b> olan müşteriler yazabilir. Olumsuz yorum, olumsuz olduğu için geri çevrilemez: '
        . 'geri çevirmek için kural dışı bir içerik gerekir ve nedeni müşteriye bildirilir. Yayımlanan yorum en az bir yıl sitede kalmalıdır.</div>'
        . '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">'
        . '<a class="btn ' . (isset(yorum_durumlari()[$s]) ? 'ghost' : '') . ' sm" href="' . admin_url(['p' => 'reviews', 's' => 'all']) . '">Tümü (' . count($hepsi) . ')</a>';
    foreach (yorum_durumlari() as $k => [$ad]) echo '<a class="btn ' . ($s === $k ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'reviews', 's' => $k]) . '">' . h($ad) . ' (' . (int)($say[$k] ?? 0) . ')</a>';
    echo '</div>';

    $gizli = static fn(string $do, array $y): string => csrf_field() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . h($y['id']) . '">';
    foreach ($l as $y) {
        $p = product_get($y['product']);
        [$ad, $renk] = yorum_durumlari()[$y['status']];
        echo '<div class="card"><div class="bar" style="margin:0 0 6px"><div><b>' . ($p ? '<a href="' . h(urun_url($p['id'])) . '" target="_blank" rel="noopener">' . h($p['name']['tr']) . '</a>' : h($y['product'])) . '</b>'
            . '<div class="muted">' . h($y['name']) . ' · <a href="' . admin_url(['p' => 'order', 'no' => $y['order']]) . '">' . h($y['order']) . '</a> · ' . h(date('d.m.Y H:i', strtotime($y['created']))) . '</div></div>'
            . '<div>' . badge($ad, $renk, '#fff') . '</div></div>'
            . '<p style="margin:0 0 6px;color:#f2a516;font-size:20px;line-height:1" role="img" aria-label="' . $y['stars'] . ' / 5">' . str_repeat('★', $y['stars']) . '<span style="opacity:.3">' . str_repeat('★', 5 - $y['stars']) . '</span></p>'
            . ($y['text'] !== '' ? '<p style="margin:0 0 10px;white-space:pre-line;overflow-wrap:anywhere">' . h($y['text']) . '</p>' : '<p class="muted" style="margin:0 0 10px">Yalnızca puan verdi.</p>')
            . ($y['status'] === 'rejected' ? '<p class="muted">Neden: <span>' . h(YORUM_RED[$y['reason']] ?? '') . '</span></p>' : '')
            . '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">';
        if ($y['status'] !== 'approved') echo '<form method="post">' . $gizli('approve', $y) . '<button class="btn amber sm">Yayımla</button></form>';
        if ($y['status'] !== 'rejected') {
            echo '<form method="post" style="display:flex;gap:6px;flex-wrap:wrap">' . $gizli('reject', $y) . '<select name="reason" required aria-label="Geri çevirme nedeni" style="width:auto;max-width:100%"><option value="">Geri çevirme nedeni…</option>';
            foreach (YORUM_RED as $k => $n) echo '<option value="' . $k . '">' . h($n) . '</option>';
            echo '</select><button class="btn ghost sm">Geri çevir</button></form>';
        }
        echo '<form method="post" onsubmit="return confirm(\'Yorum tamamen silinsin mi? Yalnızca müşteri isterse silin.\')">' . $gizli('delete', $y) . '<button class="btn red sm">Sil</button></form></div>'
            . '<details style="margin-top:12px"' . ($y['reply'] !== '' ? ' open' : '') . '><summary style="cursor:pointer;font-weight:700">Mağaza yanıtı</summary><form method="post" style="margin-top:8px">' . $gizli('reply', $y)
            . '<textarea name="reply" maxlength="' . YORUM_UZUNLUK . '" placeholder="Yorumun altında herkese görünür.">' . h($y['reply']) . '</textarea><button class="btn ghost sm" style="margin-top:8px">Yanıtı kaydet</button></form></details></div>';
    }
    if (!$l) echo '<div class="card muted">Burada yorum yok. Müşteriler, siparişleri teslim edildi yapılınca gelen e-postadan yorum yazar.</div>';
}
