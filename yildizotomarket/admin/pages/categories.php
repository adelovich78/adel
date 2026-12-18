<?php
// Kategoriler ve alt kategoriler (domain / alt domain).
defined('YOM_ADMIN') || exit;

function handle_categories(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');
    $cats = load_categories();
    $find = function (string $tr) use (&$cats): ?int {
        foreach ($cats as $i => $c) if ($c['tr'] === $tr) return $i;
        return null;
    };

    switch ($do) {

    case 'add':
        $tr = trim((string)($_POST['tr'] ?? ''));
        $en = trim((string)($_POST['en'] ?? ''));
        if ($tr === '') throw new RuntimeException('Kategori adı (Türkçe) zorunludur.');
        if ($find($tr) !== null) throw new RuntimeException('Bu kategori zaten var.');
        add_category($tr, $en);
        flash('“' . h($tr) . '” kategorisi eklendi.');
        go('p=categories');

    case 'addsub':
        $cat = trim((string)($_POST['cat'] ?? ''));
        $tr = trim((string)($_POST['sub_tr'] ?? ''));
        $en = trim((string)($_POST['sub_en'] ?? ''));
        if ($cat === '' || $tr === '') throw new RuntimeException('Kategori ve alt kategori adı gerekli.');
        add_category($cat, category_en($cat, $cats), $tr, $en);
        flash('“' . h($cat) . ' → ' . h($tr) . '” alt kategorisi eklendi.');
        go('p=categories');

    case 'rename':
        $old = trim((string)($_POST['old'] ?? ''));
        $new = trim((string)($_POST['new'] ?? ''));
        $en = trim((string)($_POST['new_en'] ?? ''));
        $i = $find($old);
        if ($i === null) throw new RuntimeException('Kategori bulunamadı.');
        if ($new === '') throw new RuntimeException('Yeni ad boş olamaz.');
        $cats[$i]['tr'] = $new;
        if ($en !== '') $cats[$i]['en'] = $en;
        save_categories($cats);
        // Ürünlerdeki kategori adını da güncelle
        $list = load_products();
        $n = 0;
        foreach ($list as &$p) {
            if ($p['cat']['tr'] === $old) { $p['cat'] = ['tr' => $new, 'en' => $cats[$i]['en']]; $n++; }
        }
        unset($p);
        save_products($list);
        flash('Kategori yeniden adlandırıldı' . ($n ? ' ve ' . $n . ' üründe güncellendi' : '') . '.');
        go('p=categories');

    case 'rensub':
        $cat = trim((string)($_POST['cat'] ?? ''));
        $old = trim((string)($_POST['old'] ?? ''));
        $new = trim((string)($_POST['new'] ?? ''));
        $en = trim((string)($_POST['new_en'] ?? ''));
        $i = $find($cat);
        if ($i === null || $new === '') throw new RuntimeException('Alt kategori güncellenemedi.');
        foreach ($cats[$i]['subs'] as $k => $s) {
            if ($s['tr'] !== $old) continue;
            $cats[$i]['subs'][$k] = ['tr' => $new, 'en' => $en ?: $s['en']];
        }
        save_categories($cats);
        $list = load_products();
        foreach ($list as &$p) if ($p['cat']['tr'] === $cat && $p['sub']['tr'] === $old) $p['sub'] = ['tr' => $new, 'en' => $en ?: $new];
        unset($p);
        save_products($list);
        flash('Alt kategori güncellendi.');
        go('p=categories');

    case 'delete':
        $tr = trim((string)($_POST['tr'] ?? ''));
        $list = load_products();
        $used = count(array_filter($list, fn($p) => $p['cat']['tr'] === $tr));
        if ($used > 0) throw new RuntimeException('Bu kategoride ' . $used . ' ürün var. Önce ürünleri başka kategoriye taşıyın.');
        $cats = array_values(array_filter($cats, fn($c) => $c['tr'] !== $tr));
        save_categories($cats);
        flash('“' . h($tr) . '” kategorisi silindi.');
        go('p=categories');

    case 'delsub':
        $cat = trim((string)($_POST['cat'] ?? ''));
        $sub = trim((string)($_POST['sub'] ?? ''));
        $i = $find($cat);
        if ($i === null) throw new RuntimeException('Kategori bulunamadı.');
        $list = load_products();
        $used = count(array_filter($list, fn($p) => $p['cat']['tr'] === $cat && $p['sub']['tr'] === $sub));
        if ($used > 0) throw new RuntimeException('Bu alt kategoride ' . $used . ' ürün var.');
        $cats[$i]['subs'] = array_values(array_filter($cats[$i]['subs'], fn($s) => $s['tr'] !== $sub));
        save_categories($cats);
        flash('Alt kategori silindi.');
        go('p=categories');

    case 'move':
        $tr = trim((string)($_POST['tr'] ?? ''));
        $i = $find($tr);
        $j = $i === null ? null : $i + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($i !== null && isset($cats[$j])) { [$cats[$i], $cats[$j]] = [$cats[$j], $cats[$i]]; save_categories($cats); }
        go('p=categories');
    }
}

function render_categories(array $CFG): void
{
    $list = load_products();
    $cats = load_categories($list);
    $used = array_count_values(array_map(fn($p) => $p['cat']['tr'], $list));

    echo '<h1>Kategoriler</h1><p class="muted" style="margin:0 0 18px">Mağazadaki sıralama buradaki sıraya göre oluşur. Alt kategoriler ürün formunda seçilebilir.</p>';

    echo '<div class="grid g2">'
        . '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="add"><h2>Yeni kategori</h2>'
        . '<div class="grid g2"><div><label>Kategori (Türkçe) *</label><input type="text" name="tr" maxlength="40" required placeholder="örn. Aydınlatma"></div>'
        . '<div><label>Kategori (İngilizce)</label><input type="text" name="en" maxlength="40" placeholder="e.g. Lighting"></div></div>'
        . '<button class="btn amber" style="margin-top:14px">Ekle</button></form>'
        . '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="addsub"><h2>Yeni alt kategori</h2>'
        . '<div class="grid g3"><div><label>Üst kategori *</label><select name="cat" required>';
    foreach ($cats as $c) echo '<option value="' . h($c['tr']) . '">' . h($c['tr']) . '</option>';
    echo '</select></div><div><label>Alt kategori (TR) *</label><input type="text" name="sub_tr" maxlength="40" required placeholder="örn. LED far"></div>'
        . '<div><label>Alt kategori (EN)</label><input type="text" name="sub_en" maxlength="40"></div></div>'
        . '<button class="btn amber" style="margin-top:14px">Ekle</button></form></div>';

    echo '<div class="card"><h2>' . count($cats) . ' kategori</h2><div style="overflow-x:auto"><table><thead><tr><th>Kategori</th><th>İngilizce</th><th>Ürün</th><th>Alt kategoriler</th><th>İşlemler</th></tr></thead><tbody>';
    foreach ($cats as $i => $c) {
        echo '<tr><td><form method="post" style="display:flex;gap:6px;align-items:center">' . csrf_field()
            . '<input type="hidden" name="do" value="rename"><input type="hidden" name="old" value="' . h($c['tr']) . '">'
            . '<input type="text" name="new" value="' . h($c['tr']) . '" style="min-width:140px">'
            . '<input type="text" name="new_en" value="' . h($c['en']) . '" style="min-width:120px" placeholder="EN">'
            . '<button class="btn ghost sm">Kaydet</button></form></td>'
            . '<td class="muted">' . h($c['en']) . '</td>'
            . '<td>' . (int)($used[$c['tr']] ?? 0) . '</td>'
            . '<td>';
        if ($c['subs']) {
            foreach ($c['subs'] as $s) {
                // Ad alanı, ✓ ve ✕ tek parça kalsın: satır sonunda ✕ ayrı düşüp
                // bir sonraki alt kategorinin yanında görünmesin.
                echo '<span style="display:inline-flex;gap:4px;align-items:center;margin:0 10px 6px 0;white-space:nowrap">'
                    . '<form method="post" style="display:inline-flex;gap:4px;align-items:center">' . csrf_field()
                    . '<input type="hidden" name="do" value="rensub"><input type="hidden" name="cat" value="' . h($c['tr']) . '"><input type="hidden" name="old" value="' . h($s['tr']) . '">'
                    . '<input type="text" name="new" value="' . h($s['tr']) . '" style="width:168px;max-width:100%;padding:5px 8px;font-size:13px">'
                    . '<button class="btn ghost sm" title="Adı kaydet">✓</button></form>'
                    . '<form method="post" style="display:inline" onsubmit="return confirm(\'Alt kategori silinsin mi?\')">' . csrf_field()
                    . '<input type="hidden" name="do" value="delsub"><input type="hidden" name="cat" value="' . h($c['tr']) . '"><input type="hidden" name="sub" value="' . h($s['tr']) . '">'
                    . '<button class="btn red sm" title="Sil">✕</button></form></span> ';
            }
        } else {
            echo '<span class="muted">—</span>';
        }
        echo '</td><td><div class="row-actions">'
            . '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="move"><input type="hidden" name="tr" value="' . h($c['tr']) . '"><input type="hidden" name="dir" value="up"><button class="btn ghost sm" ' . ($i === 0 ? 'disabled' : '') . '>↑</button></form>'
            . '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="move"><input type="hidden" name="tr" value="' . h($c['tr']) . '"><input type="hidden" name="dir" value="down"><button class="btn ghost sm" ' . ($i === count($cats) - 1 ? 'disabled' : '') . '>↓</button></form>'
            . '<a class="btn ghost sm" href="' . admin_url(['p' => 'products', 'cat' => $c['tr']]) . '">Ürünler</a>'
            . '<form method="post" onsubmit="return confirm(\'Kategori silinsin mi?\')">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="tr" value="' . h($c['tr']) . '"><button class="btn red sm" ' . (!empty($used[$c['tr']]) ? 'disabled title="Önce ürünleri taşıyın"' : '') . '>Sil</button></form>'
            . '</div></td></tr>';
    }
    echo '</tbody></table></div></div>';
}
