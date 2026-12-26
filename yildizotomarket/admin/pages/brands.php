<?php
// Markalar: ana sayfada kayan marka logoları şeridi.
// Logolar buradan yüklenir; vitrindeki şerit /api/brands.php'den beslenir.
defined('YOM_ADMIN') || exit;

/** Marka listesi dosyası. Ürünlerden ayrı tutulur: marka şeridi bir vitrin öğesidir. */
function brands_file(): string { return DATA_DIR . '/brands.json'; }

function load_brands(): array
{
    $f = brands_file();
    if (!is_file($f)) return [];
    $d = json_decode((string)file_get_contents($f), true);
    if (!is_array($d)) return [];
    $out = [];
    foreach ($d as $b) {
        if (!is_array($b)) continue;
        $ad = trim((string)($b['name'] ?? ''));
        if ($ad === '') continue;
        $out[] = [
            'id'     => (string)($b['id'] ?? slugify($ad)),
            'name'   => $ad,
            'logo'   => (string)($b['logo'] ?? ''),
            'url'    => (string)($b['url'] ?? ''),
            'active' => (bool)($b['active'] ?? true),
        ];
    }
    return $out;
}

function save_brands(array $list): void
{
    write_json(brands_file(), array_values($list));
}

/** Katalogdaki marka adları: logosu olmayanları önermek için. */
function katalog_markalari(): array
{
    $say = [];
    foreach (load_products() as $p) {
        $m = trim((string)($p['brand'] ?? ''));
        if ($m === '') continue;
        // Büyük/küçük harf farkı aynı marka sayılır (NIKEN / Niken).
        $k = mb_strtolower($m, 'UTF-8');
        if (!isset($say[$k])) $say[$k] = ['ad' => $m, 'n' => 0];
        $say[$k]['n']++;
    }
    uasort($say, fn($a, $b) => $b['n'] <=> $a['n']);
    return $say;
}

/**
 * Dosya adından okunabilir bir marka adı çıkarır.
 * "bosch-logo.png" -> "Bosch", "rbw_raincraft.webp" -> "Rbw Raincraft".
 * Panelden sonradan düzeltilebilir.
 */
function marka_adi_dosyadan(string $dosya): string
{
    $ad = pathinfo($dosya, PATHINFO_FILENAME);
    $ad = preg_replace('/[_\-]+/u', ' ', (string)$ad);
    // "logo" gibi taşıyıcı kelimeler ve sondaki sayılar atılır.
    $ad = preg_replace('/\b(logo|logosu|brand|marka|vector|transparent)\b/iu', ' ', (string)$ad);
    $ad = preg_replace('/\s+/u', ' ', (string)$ad);
    // Yalnızca noktalama kırpılır: baştaki rakam markanın parçası olabilir (3M).
    $ad = trim((string)$ad, " .-_");
    if ($ad === '') return '';
    // Her kelimenin ilk harfi büyük (Türkçe harfler için mb ile).
    $parca = explode(' ', $ad);
    foreach ($parca as &$k) {
        if ($k === '') continue;
        $k = mb_strtoupper(mb_substr($k, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($k, 1, null, 'UTF-8');
    }
    return mb_substr(implode(' ', array_filter($parca)), 0, 60, 'UTF-8');
}

function handle_brands(array $CFG): void
{
    $list = load_brands();
    $idx = function (string $id) use ($list): ?int {
        foreach ($list as $i => $b) if ($b['id'] === $id) return $i;
        return null;
    };

    switch ((string)($_POST['do'] ?? '')) {
        case 'add':
            $ad = trim((string)($_POST['name'] ?? ''));
            if ($ad === '') throw new RuntimeException('Marka adı boş olamaz.');
            $id = slugify($ad);
            if ($idx($id) !== null) throw new RuntimeException('“' . $ad . '” zaten listede.');
            $logo = '';
            if (!empty($_FILES['logo']['name'])) {
                $logo = (string)handle_upload($_FILES['logo'], 'marka-' . $id, (int)$CFG['max_upload_mb'], '', true);
            }
            $list[] = ['id' => $id, 'name' => $ad, 'logo' => $logo,
                       'url' => trim((string)($_POST['url'] ?? '')), 'active' => true];
            save_brands($list);
            flash('“' . $ad . '” eklendi.' . ($logo === '' ? ' Logo yüklemeyi unutmayın.' : ''));
            break;

        case 'logo':
            $i = $idx((string)($_POST['id'] ?? ''));
            if ($i === null) throw new RuntimeException('Marka bulunamadı.');
            if (empty($_FILES['logo']['name'])) throw new RuntimeException('Dosya seçilmedi.');
            $yeni = (string)handle_upload($_FILES['logo'], 'marka-' . $list[$i]['id'], (int)$CFG['max_upload_mb'], '', true);
            if ($yeni !== '') {
                if ($list[$i]['logo'] !== '' && $list[$i]['logo'] !== $yeni) delete_upload($list[$i]['logo']);
                $list[$i]['logo'] = $yeni;
                save_brands($list);
                flash('“' . $list[$i]['name'] . '” logosu güncellendi.');
            }
            break;

        case 'toplu':
            // Birçok logoyu tek seferde: dosya adı marka adı olur.
            // 20 markayı tek tek eklemek yerine hepsi bir hamlede girer.
            $dosyalar = files_from('logolar');
            if (!$dosyalar) throw new RuntimeException('Dosya seçilmedi.');
            $eklenen = 0; $atlanan = [];
            foreach ($dosyalar as $f) {
                if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $ad = marka_adi_dosyadan((string)$f['name']);
                if ($ad === '') { $atlanan[] = (string)$f['name']; continue; }
                $id = slugify($ad);
                if ($idx($id) !== null) { $atlanan[] = $ad; continue; }
                $logo = (string)handle_upload($f, 'marka-' . $id, (int)$CFG['max_upload_mb'], '', true);
                if ($logo === '') { $atlanan[] = $ad; continue; }
                $list[] = ['id' => $id, 'name' => $ad, 'logo' => $logo, 'url' => '', 'active' => true];
                $eklenen++;
            }
            if ($eklenen) save_brands($list);
            $mesaj = $eklenen . ' marka eklendi.';
            if ($atlanan) $mesaj .= ' Atlananlar: ' . implode(', ', array_slice($atlanan, 0, 8))
                . (count($atlanan) > 8 ? '…' : '') . ' (zaten listede ya da okunamadı).';
            flash($mesaj, $eklenen ? 'ok' : 'err');
            break;

        case 'ad':
            $i = $idx((string)($_POST['id'] ?? ''));
            $yeniAd = trim((string)($_POST['name'] ?? ''));
            if ($i === null) throw new RuntimeException('Marka bulunamadı.');
            if ($yeniAd === '') throw new RuntimeException('Marka adı boş olamaz.');
            $list[$i]['name'] = $yeniAd;
            save_brands($list);
            flash('Marka adı “' . $yeniAd . '” olarak değiştirildi.');
            break;

        case 'toggle':
            $i = $idx((string)($_POST['id'] ?? ''));
            if ($i !== null) { $list[$i]['active'] = !$list[$i]['active']; save_brands($list); }
            break;

        case 'move':
            $i = $idx((string)($_POST['id'] ?? ''));
            $dir = (string)($_POST['dir'] ?? '');
            if ($i !== null) {
                $hedef = $dir === 'up' ? $i - 1 : $i + 1;
                if (isset($list[$hedef])) {
                    [$list[$i], $list[$hedef]] = [$list[$hedef], $list[$i]];
                    save_brands($list);
                }
            }
            break;

        case 'del':
            $i = $idx((string)($_POST['id'] ?? ''));
            if ($i !== null) {
                delete_upload($list[$i]['logo']);
                $ad = $list[$i]['name'];
                array_splice($list, $i, 1);
                save_brands($list);
                flash('“' . $ad . '” listeden çıkarıldı.');
            }
            break;
    }
    go('p=brands');
}

function render_brands(array $CFG): void
{
    $list = load_brands();
    $gorunen = array_filter($list, fn($b) => $b['active'] && $b['logo'] !== '');

    echo '<h1>Markalar</h1>'
        . '<p class="muted" style="margin:0 0 18px;max-width:780px">'
        . 'Ana sayfada, en üstteki fotoğrafın hemen altında <b>kayan bir marka şeridi</b> görünür. '
        . 'Buraya eklediğiniz logolar oraya çıkar. Şerit, <b>logosu yüklenmiş ve açık</b> olan markaları gösterir; '
        . 'hiç logo yoksa şerit görünmez. Logo için şeffaf zeminli <b>PNG</b> veya <b>WEBP</b> en iyisidir.</p>';

    if (count($gorunen) > 0 && count($gorunen) < 4) {
        echo '<div class="flash err">Şeritte şu an ' . count($gorunen) . ' logo var. '
            . 'Daha düzgün görünmesi için birkaç marka daha ekleyin.</div>';
    }

    // Ekleme formu
    echo '<fieldset><legend>Marka ekle</legend>'
        . '<form method="post" enctype="multipart/form-data">' . csrf_field()
        . '<input type="hidden" name="do" value="add">'
        . '<div class="grid g3">'
        . '<div><label for="mk-ad">Marka adı</label>'
        . '<input id="mk-ad" name="name" required maxlength="60" placeholder="Bosch"></div>'
        . '<div><label for="mk-logo">Logo (PNG / WEBP)</label>'
        . '<input id="mk-logo" name="logo" type="file" accept="image/png,image/webp,image/jpeg"></div>'
        . '<div><label for="mk-url">Bağlantı (isteğe bağlı)</label>'
        . '<input id="mk-url" name="url" type="url" placeholder="https://..."></div>'
        . '</div>'
        . '<p style="margin:14px 0 0"><button class="btn amber">Ekle</button></p>'
        . '</form></fieldset>';

    // Toplu yükleme
    echo '<fieldset><legend>Birçok logoyu birden ekle</legend>'
        . '<p class="muted" style="margin:0 0 12px">Bilgisayarınızdaki logoları hep birlikte seçin. '
        . '<b>Dosyanın adı marka adı olur</b>: <code>bosch.png</code> → Bosch, '
        . '<code>rbw-raincraft.webp</code> → Rbw Raincraft. Adı sonradan düzeltebilirsiniz.</p>'
        . '<form method="post" enctype="multipart/form-data">' . csrf_field()
        . '<input type="hidden" name="do" value="toplu">'
        . '<input name="logolar[]" type="file" accept="image/png,image/webp,image/jpeg" multiple required>'
        . '<p style="margin:14px 0 0"><button class="btn">Hepsini ekle</button></p>'
        . '</form></fieldset>';

    // Katalogdaki markalardan öneri
    $kat = katalog_markalari();
    $eklenmis = [];
    foreach ($list as $b) $eklenmis[mb_strtolower($b['name'], 'UTF-8')] = 1;
    // Tek ürünlü marka da listelenir: Bosch gibi az ürünlü ama tanınmış
    // markalar eksik kalmasın. Liste uzun olabilir, kutu kendi içinde kayar.
    $oneri = [];
    foreach ($kat as $k => $v) {
        if (isset($eklenmis[$k])) continue;
        $oneri[] = $v;
    }
    if ($oneri) {
        echo '<fieldset><legend>Katalogdaki markalar</legend>'
            . '<p class="muted" style="margin:0 0 12px">Ürünlerinizde geçen ve henüz şeritte olmayan '
            . 'bütün markalar (' . count($oneri) . '), en çok ürünü olandan başlayarak. '
            . 'Adına tıklayınca yukarıdaki forma yazılır; logosunu seçip ekleyin.</p>'
            . '<input id="mk-suz" type="search" placeholder="Marka ara…" '
            . 'style="max-width:280px;margin:0 0 12px" aria-label="Marka ara">'
            . '<div id="mk-liste" style="display:flex;flex-wrap:wrap;gap:8px;max-height:230px;overflow:auto;'
            . 'padding:4px;border:1px solid var(--line);border-radius:10px">';
        foreach ($oneri as $v) {
            echo '<button type="button" class="btn ghost sm" data-mk="' . h($v['ad']) . '">'
                . h($v['ad']) . ' <span class="muted">· ' . (int)$v['n'] . '</span></button>';
        }
        echo '</div></fieldset>'
            . '<script>(function(){var s=document.getElementById("mk-suz"),l=document.getElementById("mk-liste");'
            . 'if(!s||!l)return;s.addEventListener("input",function(){'
            . 'var q=s.value.toLocaleLowerCase("tr");'
            . 'var d=l.querySelectorAll("[data-mk]");'
            . 'for(var i=0;i<d.length;i++){'
            . 'var ad=d[i].getAttribute("data-mk").toLocaleLowerCase("tr");'
            . 'd[i].style.display=ad.indexOf(q)<0?"none":"";}});})();</script>'
            . '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-mk]");'
            . 'if(!b)return;var i=document.getElementById("mk-ad");i.value=b.getAttribute("data-mk");'
            . 'i.scrollIntoView({block:"center"});i.focus();});</script>';
    }

    // Liste
    echo '<fieldset><legend>Şerittekiler (' . count($list) . ')</legend>';
    if (!$list) {
        echo '<p class="muted" style="margin:0">Henüz marka eklenmedi. Yukarıdaki formla başlayın.</p></fieldset>';
        return;
    }
    echo '<table class="tbl"><thead><tr><th style="width:110px">Logo</th><th>Marka</th>'
        . '<th style="width:140px">Durum</th><th style="width:230px">İşlem</th></tr></thead><tbody>';
    $son = count($list) - 1;
    foreach ($list as $i => $b) {
        echo '<tr><td>';
        if ($b['logo'] !== '') {
            echo '<img src="' . h($b['logo']) . '" alt="' . h($b['name']) . '" '
                . 'style="max-width:92px;max-height:46px;object-fit:contain;background:#fff;border-radius:6px;padding:3px">';
        } else {
            echo '<span class="muted">logo yok</span>';
        }
        echo '</td><td>'
            . '<form method="post" style="display:flex;gap:5px;align-items:center">' . csrf_field()
            . '<input type="hidden" name="do" value="ad">'
            . '<input type="hidden" name="id" value="' . h($b['id']) . '">'
            . '<input name="name" value="' . h($b['name']) . '" maxlength="60" required'
            . ' style="width:190px;font-weight:700">'
            . '<button class="btn ghost sm" title="Adı kaydet">Kaydet</button></form>';
        if ($b['url'] !== '') echo '<div class="muted" style="font-size:12px">' . h($b['url']) . '</div>';
        echo '</td><td>';
        if ($b['logo'] === '')      echo badge('Logo bekliyor', '#fdecc8', '#7a5300');
        elseif (!$b['active'])      echo badge('Kapalı', '#eef1f7', '#5b6b8c');
        else                        echo badge('Şeritte', '#dcf5e4', '#15663a');
        echo '</td><td><div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">';

        echo '<form method="post" enctype="multipart/form-data" style="display:flex;gap:4px;align-items:center">'
            . csrf_field() . '<input type="hidden" name="do" value="logo">'
            . '<input type="hidden" name="id" value="' . h($b['id']) . '">'
            . '<input name="logo" type="file" accept="image/png,image/webp,image/jpeg" required'
            . ' style="width:120px;font-size:12px">'
            . '<button class="btn ghost sm">Yükle</button></form>';

        foreach ([['up', '↑', 'Yukarı', $i === 0], ['down', '↓', 'Aşağı', $i === $son]] as [$d, $s, $t, $pasif]) {
            echo '<form method="post">' . csrf_field()
                . '<input type="hidden" name="do" value="move">'
                . '<input type="hidden" name="id" value="' . h($b['id']) . '">'
                . '<input type="hidden" name="dir" value="' . h($d) . '">'
                . '<button class="btn ghost sm"' . ($pasif ? ' disabled' : '') . ' title="' . h($t) . '">' . $s . '</button></form>';
        }
        echo '<form method="post">' . csrf_field()
            . '<input type="hidden" name="do" value="toggle">'
            . '<input type="hidden" name="id" value="' . h($b['id']) . '">'
            . '<button class="btn ghost sm">' . ($b['active'] ? 'Gizle' : 'Göster') . '</button></form>';
        echo '<form method="post" onsubmit="return confirm(\'“' . h($b['name']) . '” listeden çıkarılsın mı?\')">'
            . csrf_field() . '<input type="hidden" name="do" value="del">'
            . '<input type="hidden" name="id" value="' . h($b['id']) . '">'
            . '<button class="btn ghost sm">Sil</button></form>';
        echo '</div></td></tr>';
    }
    echo '</tbody></table></fieldset>';
}
