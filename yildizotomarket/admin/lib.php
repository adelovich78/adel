<?php
// Fonctions communes du panneau d'administration.
defined('YOM_ADMIN') || exit;

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void
{
    if (hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) return;
    http_response_code(400);
    header('Content-Type: text/html; charset=utf-8');
    // POST tamamen boşsa ama gövde doluysa istek post_max_size sınırını aşmıştır:
    // PHP bu durumda $_POST'u da $_FILES'ı da siler, jeton kaybolmuş gibi görünür.
    $gelen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $tavan = ini_bytes((string)ini_get('post_max_size'));
    // Jeton hiç gelmediyse ve gövde sınıra yakınsa, gövde yolda kesilmiştir.
    $buyuk = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $gelen > 0
        && !isset($_POST['csrf'])
        && (!$_POST || ($tavan > 0 && $gelen > $tavan * 0.9));
    // Oturum boşsa sorun jeton değil, çerezin saklanmamasıdır: ayrı mesaj verilir.
    $lost = !$buyuk && empty($_SESSION['csrf']);
    $sinir = max(1, (int)floor($tavan / (1024 * 1024)));
    $msg = $buyuk
        ? 'Gönderdiğiniz veri sunucunun izin verdiği boyutu aştı (en fazla ' . $sinir . ' MB).'
        : ($lost
            ? 'Oturum çerezi tarayıcınızda saklanamadı, bu yüzden giriş tamamlanamıyor.'
            : 'Geçersiz istek. Sayfayı yenileyip tekrar deneyin.');
    $tip = $buyuk
        ? '<ul style="line-height:1.8">'
          . '<li>Daha az fotoğraf seçin: önce ana fotoğrafı kaydedin, ek fotoğrafları sonra ekleyin.</li>'
          . '<li>Çok büyük fotoğraflar yerine telefonunuzun normal çözünürlüğünü kullanın.</li>'
          . '</ul>'
        : ($lost
        ? '<ul style="line-height:1.8">'
          . '<li>Tarayıcınızda çerezleri açın (gizli sekme veya çerez engelleyici kullanmayın).</li>'
          . '<li>Siteye her zaman aynı adresten girin: <b>www</b> ile ve <b>www</b> olmadan karışık kullanmayın.</li>'
          . '<li>Sitede SSL (https) varsa adresi <b>https://</b> ile açın.</li>'
          . '<li>Sorun sürerse cPanel Dosya Yöneticisi\'nden <code>shop-data/sessions</code> klasörünü silin.</li>'
          . '</ul>'
        : '');
    exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<div style="max-width:620px;margin:60px auto;padding:0 20px;font:16px/1.6 system-ui,sans-serif;color:#1b2335">'
        . '<h1 style="font-size:20px;margin:0 0 12px">' . $msg . '</h1>' . $tip
        . '<p><a href="./" style="color:#1f4f9c">Giriş sayfasına dön</a></p>'
        // Sorun sürerse bu satırı bize iletin: sebebi buradan anlaşılır.
        . '<p style="margin-top:28px;font-size:12px;color:#7b8498">Teknik bilgi · gönderilen '
        . ($gelen < 1024 ? $gelen . ' B' : number_format($gelen / 1024, 0, ',', '.') . ' KB')
        . ' · sunucu sınırı ' . $sinir . ' MB · alan '
        . count($_POST) . ' · dosya ' . count($_FILES) . ' · jeton '
        . (isset($_POST['csrf']) ? 'var' : 'yok') . ' · oturum '
        . (empty($_SESSION['csrf']) ? 'yok' : 'var') . '</p></div>');
}
/** Ad karşılaştırması için sadeleştirme: büyük/küçük harf, noktalama ve fazla boşluk atılır. */
function sade_ad(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    $s = (string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);
    return trim((string)preg_replace('/\s+/u', ' ', $s));
}

/**
 * Listede, sadeleştirilince birebir aynı olan adı döndürür.
 * "Akü" ile "akü " aynı raftır: yenisi açılmaz, var olan kullanılır.
 */
function ayni_ad(string $ad, array $liste): ?string
{
    $a = sade_ad($ad);
    if ($a === '') return null;
    foreach ($liste as $b) if (sade_ad((string)$b) === $a) return (string)$b;
    return null;
}

/**
 * Aynı değil ama çok benzeyen bir ad varsa onu döndürür.
 * Amaç: "Far ampulü (H1 / H4 / H7)" varken "Far ampulü (H1 /H3/ H4 / H7)" açılmasını önlemek.
 */
function benzer_ad(string $ad, array $liste): ?string
{
    $a = sade_ad($ad);
    if ($a === '') return null;
    foreach ($liste as $b) {
        $bb = sade_ad((string)$b);
        if ($bb === '' || $bb === $a) continue;
        similar_text($a, $bb, $yuzde);
        if ($yuzde >= 85) return (string)$b;
    }
    return null;
}

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function go(string $q = ''): never { header('Location: ./' . ($q !== '' ? (str_starts_with($q, '?') ? $q : '?' . $q) : ''), true, 303); exit; }
/**
 * Ürünler sayfasının süzgeci, tek yerde.
 * Hem listeyi süzmek hem de sıra düğmelerinin hangi ürünü “komşu” sayacağını
 * belirlemek için kullanılır; ikisi ayrı yerde tanımlanırsa biri değişince
 * taşıma ekranda görünenden farklı davranır.
 */
function urun_suzgeci(string $fcat, string $fsub, string $filter): callable
{
    return static function (array $p) use ($fcat, $fsub, $filter): bool {
        if ($fcat !== '' && $p['cat']['tr'] !== $fcat) return false;
        if ($fsub !== '' && $p['sub']['tr'] !== $fsub) return false;
        $st = stock_state($p);
        return match ($filter) {
            'sale'   => pricing($p)['on_sale'],
            'out'    => $st === STOCK_OUT,
            'low'    => $st === STOCK_LOW,
            'hidden' => !$p['active'],
            'live'   => $p['active'],
            default  => true,
        };
    };
}

/**
 * Ürün listesindeki sıra düğmelerinden biri (⤒ ↑ ↓ ⤓).
 * Dördü de aynı formu kuruyor; yalnızca yön, simge ve başlık değişiyor.
 */
function tasi_dugmesi(string $id, string $backQ, string $dir, string $simge,
                      string $baslik, bool $pasif): string
{
    return '<form method="post">' . csrf_field()
        . '<input type="hidden" name="do" value="move">'
        . '<input type="hidden" name="back_q" value="' . h($backQ) . '">'
        . '<input type="hidden" name="id" value="' . h($id) . '">'
        . '<input type="hidden" name="dir" value="' . h($dir) . '">'
        . '<button class="btn ghost sm"' . ($pasif ? ' disabled' : '')
        . ' title="' . h($baslik) . '" aria-label="' . h($baslik) . '">' . $simge . '</button></form>';
}

/**
 * İşlem yapılan ürünün satır çapası (#u-kod).
 * Listeyi yeniden yükleyen işlemlerden sonra tarayıcının o satıra dönmesini
 * sağlar; uzun listede her tıklamada sayfa başa sıçramaz.
 */
function satir_capasi(string $alan = 'id'): string
{
    $id = trim((string)($_POST[$alan] ?? ''));
    if ($id === '' || !preg_match('~^[A-Za-z0-9._-]{1,80}$~', $id)) return '';
    return '#u-' . rawurlencode($id);
}

function admin_url(array $params = []): string { return './?' . http_build_query($params); }

function password_hash_current(array $cfg): string
{
    $a = read_json(DATA_DIR . '/admin.json');
    return (string)($a['password_hash'] ?? $cfg['default_password_hash']);
}
function password_is_default(array $cfg): bool
{
    $a = read_json(DATA_DIR . '/admin.json');
    return empty($a['password_hash']);
}

function attempts_file(): string { return DATA_DIR . '/login-attempts.json'; }
function too_many(string $ip): bool
{
    $a = read_json(attempts_file()) ?? [];
    $r = $a[$ip] ?? null;
    return $r && $r['n'] >= 5 && time() - $r['t'] < 600;
}
function note_fail(string $ip): void
{
    $a = read_json(attempts_file()) ?? [];
    foreach ($a as $k => $r) if (time() - ($r['t'] ?? 0) > 600) unset($a[$k]);
    $r = $a[$ip] ?? ['n' => 0, 't' => time()];
    $a[$ip] = ['n' => $r['n'] + 1, 't' => time()];
    write_json(attempts_file(), $a);
}

/** "8M", "2048K" gibi php.ini değerlerini bayta çevirir. */
function ini_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '') return 0;
    $n = (int)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': return $n * 1024 * 1024 * 1024;
        case 'm': return $n * 1024 * 1024;
        case 'k': return $n * 1024;
    }
    return $n;
}

/**
 * Sunucunun izin verdiği gerçek yükleme sınırı (MB).
 * Paneldeki sınır daha büyük olsa bile PHP'nin upload_max_filesize /
 * post_max_size değerlerini aşan dosya sunucuya hiç ulaşmaz.
 */
function upload_limit_mb(int $panelMb): int
{
    $lim = [$panelMb * 1024 * 1024];
    foreach (['upload_max_filesize', 'post_max_size'] as $k) {
        $b = ini_bytes((string)ini_get($k));
        if ($b > 0) $lim[] = $b;
    }
    return max(1, (int)floor(min($lim) / (1024 * 1024)));
}

/**
 * Seçilen her fotoğrafı, gönderilmeden önce tarayıcıda küçültüp WEBP'e çevirir.
 * Kullanıcının hiçbir şey yapması gerekmez: fotoğrafı seçer, dönüştürme kendi
 * kendine olur. Sonuç orijinalden küçük değilse dosya olduğu gibi gönderilir.
 * Telefonla çekilen fotoğraflar 5–10 MB olabiliyor ve sunucunun yükleme
 * sınırına takılıyor; burada en uzun kenar 1600 piksele indirilip WEBP'e
 * çevrilerek dosya birkaç yüz KB'a düşüyor. WEBP'i kodlayamayan eski bir
 * tarayıcıda JPEG'e düşülür; ikisi de olmazsa dosya olduğu gibi gönderilir.
 */
function upload_shrink_script(): string
{
    return '<script>(function(){'
        . 'var ENBOY=1600,bekleyen=0;'
        . 'function kilit(){var b=document.querySelector(".sticky-actions button.amber")'
        . '||document.querySelector("form button[type=submit]");if(!b)return;'
        . 'b.disabled=bekleyen>0;b.style.opacity=bekleyen>0?.6:\'\';}'
        . 'function kucult(f,cb){'
        . 'if(!window.HTMLCanvasElement||!/^image\\/(jpeg|png|webp)$/.test(f.type))return cb(f);'
        . 'var url=URL.createObjectURL(f),im=new Image();'
        . 'im.onerror=function(){URL.revokeObjectURL(url);cb(f);};'
        . 'im.onload=function(){'
        . 'var k=Math.min(1,ENBOY/im.width,ENBOY/im.height);'
        . 'var w=Math.max(1,Math.round(im.width*k)),h=Math.max(1,Math.round(im.height*k));'
        . 'var c=document.createElement("canvas");c.width=w;c.height=h;'
        . 'var x=c.getContext("2d");x.fillStyle="#fff";x.fillRect(0,0,w,h);x.drawImage(im,0,0,w,h);'
        . 'URL.revokeObjectURL(url);'
        . 'if(!c.toBlob)return cb(f);'
        . 'var ad=f.name.replace(/\\.[^.]+$/,"");'
        . 'function bitir(b,tur,uzanti){'
        . 'if(!b||b.size>=f.size)return cb(f);'
        . 'try{cb(new File([b],ad+uzanti,{type:tur}));}catch(e){cb(f);}}'
        . 'c.toBlob(function(b){'
        . 'if(b&&b.type==="image/webp")return bitir(b,"image/webp",".webp");'
        . 'c.toBlob(function(j){bitir(j,"image/jpeg",".jpg");},"image/jpeg",0.85);'
        . '},"image/webp",0.86);};'
        . 'im.src=url;}'
        . 'function imza(inp){var o="",l=inp.files||[];'
        . 'for(var i=0;i<l.length;i++)o+=l[i].name+":"+l[i].size+";";return o;}'
        // Her fotoğrafın bir kopyası gizli alana yazılır: sunucu dosyayı geçici
        // klasöre yazamazsa (hata 6/7) kayıt bu kopyadan tamamlanır.
        . 'function yedekTemizle(inp){var f=inp.form;if(!f)return;'
        . 'var e=f.querySelectorAll(\'input[data-yedek="\'+inp.id+\'"]\');'
        . 'for(var i=0;i<e.length;i++)e[i].parentNode.removeChild(e[i]);}'
        . 'function yedekYaz(inp,ds,bitti){var f=inp.form;'
        . 'if(!f||!window.FileReader)return bitti(false);'
        . 'yedekTemizle(inp);'
        . 'var ad=inp.id==="gallery"?"gallery_b64[]":"photo_b64";'
        . 'var kalan=ds.length,cik=[];if(!kalan)return bitti(false);'
        . 'function koy(){var tam=true;for(var j=0;j<ds.length;j++){'
        . 'var el=document.createElement("input");el.type="hidden";el.name=ad;'
        . 'el.value=cik[j]||"";if(!cik[j])tam=false;'
        . 'el.setAttribute("data-yedek",inp.id);f.appendChild(el);}bitti(tam);}'
        . 'ds.forEach(function(d,i){var r=new FileReader();'
        . 'function son(){if(--kalan>0)return;koy();}'
        . 'r.onerror=son;'
        . 'r.onload=function(){var v=String(r.result||"");'
        . 'if(/^data:image\\/(jpeg|png|webp);base64,/.test(v))cik[i]=v;son();};'
        . 'r.readAsDataURL(d);});}'
        // Kopya hazır olunca dosya alanı boşaltılır: istek iki kat değil,
        // tek kopya taşır ve sunucunun yükleme sınırına hiç takılmaz.
        . 'function durum(inp,yazi){var f=inp.form;if(!f)return;'
        . 'var d=f.querySelector(\'[data-durum="\'+inp.id+\'"]\');'
        . 'if(!d){d=document.createElement("div");d.className="hint";'
        . 'd.setAttribute("data-durum",inp.id);d.style.color="#1b7f4b";d.style.fontWeight="600";'
        . 'inp.parentNode.insertBefore(d,inp.nextSibling);}d.textContent=yazi;d.style.display=yazi?"":"none";}'
        . 'function koru(f){if(!f||f.dataset.koruma)return;f.dataset.koruma="1";'
        . 'f.addEventListener("submit",function(ev){var ph=document.getElementById("photo");'
        . 'if(ph&&ph.getAttribute("data-zorunlu")&&!(ph.files||[]).length'
        . '&&!f.querySelector(\'input[name="photo_b64"]\')){ev.preventDefault();'
        . 'alert("Yeni ürün için bir fotoğraf seçin.");}});}'
        . 'function bagla(inp){'
        . 'if(!inp||!window.DataTransfer||!window.File)return;'
        . 'koru(inp.form);'
        . 'inp.addEventListener("change",function(){'
        . 'if(inp.dataset.imza&&inp.dataset.imza===imza(inp))return;'
        . 'var liste=Array.prototype.slice.call(inp.files||[]);'
        . 'if(!liste.length){yedekTemizle(inp);durum(inp,"");inp.dataset.imza="";return;}'
        . 'bekleyen++;kilit();'
        . 'var sonuc=[],kalan=liste.length;'
        . 'liste.forEach(function(f,i){kucult(f,function(y){sonuc[i]=y;if(--kalan===0){'
        . 'try{var dt=new DataTransfer();sonuc.forEach(function(z){dt.items.add(z);});'
        . 'inp.files=dt.files;inp.dataset.imza=imza(inp);}catch(e){}'
        . 'var pv=document.getElementById("pv");'
        . 'if(pv&&inp.id==="photo"&&inp.files[0])pv.src=URL.createObjectURL(inp.files[0]);'
        . 'yedekYaz(inp,Array.prototype.slice.call(inp.files||[]),function(tam){'
        . 'var n=(inp.files||[]).length;'
        . 'if(tam){try{inp.files=new DataTransfer().files;inp.dataset.imza="";}catch(e){tam=false;}}'
        . 'durum(inp,tam?(inp.id==="gallery"?"\u2713 Ek fotoğraflar hazır":"\u2713 Fotoğraf hazır"):"");'
        . 'bekleyen--;kilit();});'
        . '}});});});}'
        . 'bagla(document.getElementById("photo"));bagla(document.getElementById("gallery"));'
        . '})();</script>';
}

/**
 * Tarayıcının hazırladığı data:image/... dizesini çözer.
 * Sunucu geçici yükleme klasörüne yazamadığında (hata 6 ve 7) fotoğraf buradan gelir.
 */
function b64_image(string $s, int $maxMb): ?string
{
    if (!preg_match('~^data:image/(?:jpeg|png|webp);base64,~i', $s, $m)) return null;
    $veri = base64_decode(substr($s, strlen($m[0])), true);
    if ($veri === false || strlen($veri) < 64) return null;
    if (strlen($veri) > $maxMb * 1024 * 1024) throw new RuntimeException("Fotoğraf en fazla {$maxMb} MB olabilir.");
    return $veri;
}

/** Bellekteki bir fotoğrafı küçültüp WEBP olarak kaydeder, adresini döndürür. */
function save_image_bytes(string $veri, string $id, bool $saydam = false): string
{
    $info = @getimagesizefromstring($veri);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Sadece JPG, PNG veya WEBP fotoğraf yüklenebilir.');
    ensure_data_dir();
    $name = $id . '-' . bin2hex(random_bytes(3));

    if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        $src = @imagecreatefromstring($veri);
        if ($src) {
            [$w, $hh] = [imagesx($src), imagesy($src)];
            $k = min(1, 900 / $w, 1200 / $hh);
            [$nw, $nh] = [max(1, (int)round($w * $k)), max(1, (int)round($hh * $k))];
            $dst = imagecreatetruecolor($nw, $nh);
            if ($saydam) {
                // Marka logosu: saydam zemin korunur. Beyaza yapıştırılırsa hem
                // kutu gibi görünür hem de logodaki beyaz yazılar kaybolur.
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
            } else {
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
            $ok = imagewebp($dst, UPLOAD_DIR . "/$name.webp", 85);
            imagedestroy($src); imagedestroy($dst);
            if ($ok) return UPLOAD_URL . "/$name.webp";
        }
    }
    $ext = $types[$info[2]];
    if (@file_put_contents(UPLOAD_DIR . "/$name.$ext", $veri) === false) {
        throw new RuntimeException('Fotoğraf kaydedilemedi. Disk alanınız dolmuş olabilir.');
    }
    return UPLOAD_URL . "/$name.$ext";
}

/** Traitement d'une image importée : redimensionnement + conversion WEBP. */
function handle_upload(array $f, string $id, int $maxMb, string $yedek = '', bool $saydam = false): ?string
{
    $hata = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    // Dosya sunucuya ulaşamadıysa tarayıcının hazırladığı kopya kullanılır:
    // böylece geçici klasör sorunlarında (hata 6/7) yükleme yine de tamamlanır.
    if ($hata !== UPLOAD_ERR_OK && $yedek !== '') {
        $veri = b64_image($yedek, $maxMb);
        if ($veri !== null) return save_image_bytes($veri, $id, $saydam);
    }
    if ($hata === UPLOAD_ERR_NO_FILE) return null;
    // 1 ve 2: dosya sunucunun sınırını aşıyor. Kullanıcıya gerçek sınırı söyle.
    if ($hata === UPLOAD_ERR_INI_SIZE || $hata === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Fotoğraf sunucunun izin verdiği boyutu aşıyor (en fazla '
            . upload_limit_mb($maxMb) . ' MB). Fotoğrafı küçültüp tekrar deneyin.');
    }
    if ($hata === UPLOAD_ERR_PARTIAL) throw new RuntimeException('Fotoğraf eksik yüklendi, tekrar deneyin.');
    if ($hata === UPLOAD_ERR_NO_TMP_DIR || $hata === UPLOAD_ERR_CANT_WRITE) {
        throw new RuntimeException('Sunucu, gönderilen dosyayı geçici klasöre yazamadı (hata ' . $hata . '). '
            . 'Hosting firmanızdan PHP geçici yükleme klasörünü (upload_tmp_dir) ve disk kotanızı kontrol etmesini isteyin.');
    }
    if ($hata !== UPLOAD_ERR_OK) throw new RuntimeException('Fotoğraf yüklenemedi (hata ' . $hata . ').');
    if ($f['size'] > $maxMb * 1024 * 1024) throw new RuntimeException("Fotoğraf en fazla {$maxMb} MB olabilir.");
    if (!is_uploaded_file((string)$f['tmp_name'])) throw new RuntimeException('Fotoğraf yüklenemedi, tekrar deneyin.');
    $veri = @file_get_contents($f['tmp_name']);
    if ($veri === false || $veri === '') throw new RuntimeException('Fotoğraf okunamadı, tekrar deneyin.');
    return save_image_bytes($veri, $id, $saydam);
}

function delete_upload(?string $url): void
{
    if ($url && str_starts_with($url, UPLOAD_URL . '/')) {
        $file = UPLOAD_DIR . '/' . basename($url);
        if (is_file($file)) @unlink($file);
        kucuk_sil($file);
    }
}

/**
 * Bir üründen çıkan fotoğrafları siler; ama başka bir ürün hâlâ kullanıyorsa
 * dosyaya dokunmaz. “Kopyala” ile açılan ürün aslının fotoğrafını paylaşır:
 * kopyanın fotoğrafı değişince aslınınki kaybolmamalı.
 * $list, değişiklik kaydedildikten sonraki ürün listesidir.
 */
function delete_product_uploads(array $urls, array $list): void
{
    $kullanilan = [];
    foreach ($list as $u) foreach ([$u['img'], ...$u['gallery']] as $f) $kullanilan[basename((string)$f)] = true;
    foreach (array_unique($urls) as $url) {
        if (!isset($kullanilan[basename((string)$url)])) delete_upload($url);
    }
}

/** Fichier importé sous forme de tableau simple, depuis un champ multiple. */
function files_from(string $field): array
{
    $out = [];
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $out;
    foreach (array_keys($_FILES[$field]['name']) as $i) {
        $out[] = [
            'name' => $_FILES[$field]['name'][$i], 'type' => $_FILES[$field]['type'][$i],
            'tmp_name' => $_FILES[$field]['tmp_name'][$i], 'error' => $_FILES[$field]['error'][$i],
            'size' => $_FILES[$field]['size'][$i],
        ];
    }
    return $out;
}

function csv_download(string $filename, array $rows): never
{
    // Le tampon de traduction est fermé : un CSV ne doit pas passer par le filtre HTML.
    while (ob_get_level() > 0) ob_end_clean();
    if ($rows && admin_lang() !== 'tr') {
        $rows[0] = array_map(fn($c) => t((string)$c), (array)$rows[0]);
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                        // BOM : Excel lit correctement l'UTF-8
    foreach ($rows as $r) fputcsv($out, $r, ';');
    fclose($out);
    exit;
}

function badge(string $text, string $color = '#eef1f7', string $fg = '#22355f'): string
{
    return '<span class="tag" style="background:' . h($color) . ';color:' . h($fg) . '">' . h($text) . '</span>';
}

function admin_nav(string $page): string
{
    $items = [
        'dashboard'   => 'Özet',
        'products'    => 'Ürünler',
        'categories'  => 'Kategoriler',
        'brands'      => 'Markalar',
        'orders'      => 'Siparişler',
        'reviews'     => 'Yorumlar',
        'customers'   => 'Müşteriler',
        'subscribers' => 'Aboneler',
        'settings'    => 'Ayarlar',
        'legal'       => 'Yasal metinler',
        'excel'       => 'Excel ile güncelle',
        'webp'        => 'Fotoğraf dönüştürücü',
    ];
    $new = ['orders' => count(array_filter(orders_load(), fn($o) => ($o['status'] ?? '') === 'new')),
        'reviews' => count(array_filter(yorumlar_yukle(), fn($y) => $y['status'] === 'pending'))];
    $out = '';
    foreach ($items as $k => $label) {
        $cnt = !empty($new[$k]) ? ' <i class="n">' . $new[$k] . '</i>' : '';
        $cur = str_starts_with($page, $k) || ($k === 'products' && $page === 'product') || ($k === 'orders' && $page === 'order');
        $out .= '<a class="' . ($cur ? 'on' : '') . '" href="' . admin_url(['p' => $k]) . '">' . h($label) . $cnt . '</a>';
    }
    return $out;
}

/** Tema (açık/koyu) başlangıç betiği — yanıp sönmeyi önler. */
function theme_boot_script(): string
{
    return '<script>(function(){try{var d=document.documentElement,t=localStorage.getItem("yom-theme");'
        . 'if(t!=="light"&&t!=="dark"){t="dark";}d.setAttribute("data-theme",t);d.style.colorScheme=t;}catch(e){}})();</script>';
}

/** Tema düğmesi ve davranışı (admin paneli site-extras.js yüklemez). */
function theme_button_admin(): string
{
    return '<button type="button" class="yom-theme-btn" id="yom-theme" aria-label="Tema değiştir" title="Tema değiştir">'
        . '<svg class="yom-ico-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"></path></svg>'
        . '<svg class="yom-ico-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>'
        . '</button>'
        . '<script>(function(){var b=document.getElementById("yom-theme");if(!b)return;'
        . 'b.addEventListener("click",function(){var d=document.documentElement,'
        . 'v=d.getAttribute("data-theme")==="light"?"dark":"light";'
        . 'd.setAttribute("data-theme",v);d.style.colorScheme=v;'
        . 'try{localStorage.setItem("yom-theme",v);}catch(e){}});})();</script>';
}

function admin_head(string $page, string $title): void
{
    $brand = (string)cfg('company.brand');
    echo '<!doctype html><html lang="' . admin_lang() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . h($title) . ' — Mağaza Yönetimi</title>'
        . '<link rel="icon" href="/favicon.png" type="image/png"><style>' . admin_css() . '</style>'
        . theme_boot_script() . '</head><body>'
        . '<div class="top"><div class="logo"><img src="/favicon.png" width="36" height="36" alt=""><div><b>Mağaza Yönetimi</b><small>' . h($brand) . '</small></div></div>'
        . '<nav class="mainnav">' . admin_nav($page) . '</nav>'
        . '<div class="sp"></div>'
        . lang_switch()
        . theme_button_admin()
        . '<a href="/" target="_blank" rel="noopener">Siteyi gör ↗</a>'
        . '<a href="' . admin_url(['p' => 'password']) . '">Şifre</a>'
        . '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="do" value="logout"><button class="link">Çıkış</button></form>'
        . '</div><div class="wrap">';
    // Uzun sayfalarda tarayıcı eski kaydırma konumunu geri getirir ve üstteki
    // hata mesajı gözden kaçar; ilk hataya işaret koyup oraya kaydırıyoruz.
    $errSeen = false;
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $first = ($t === 'err' && !$errSeen);
        if ($first) $errSeen = true;
        echo '<div class="flash ' . h($t) . '"' . ($first ? ' id="flash-err"' : '') . '>' . $m . '</div>';
    }
    unset($_SESSION['flash']);
    if ($errSeen) {
        echo '<script>history.scrollRestoration="manual";addEventListener("load",function(){'
           . 'var e=document.getElementById("flash-err");if(e)e.scrollIntoView({block:"center"});});</script>';
    }
}

function admin_foot(): void
{
    // Üst menü sabit (sticky) ve yüksekliği ekran genişliğine göre değişiyor.
    // Satır çapasına (#u-kod) dönüldüğünde satırın menünün altında kalmaması
    // için gerçek yükseklik ölçülüp CSS'e verilir; scroll-margin-top bunu kullanır.
    echo '<script>(function(){var t=document.querySelector(".top");if(!t)return;'
       . 'function o(){document.documentElement.style.setProperty("--top-h",t.offsetHeight+"px");}'
       . 'o();addEventListener("resize",o);'
       . 'if(window.ResizeObserver){new ResizeObserver(o).observe(t);}'
       . '})();</script>';
    echo '</div></body></html>';
}

function admin_css(): string
{
    return <<<'CSS'
*,*::before,*::after{box-sizing:border-box}
:root{color-scheme:light;
  --navy:#1b2a4f;--navy2:#2c4178;--amber:#f2a516;--bg:#f4f6fa;--card:#fff;--line:#e3e7ef;--muted:#6b7590;--red:#d93838;--green:#16a34a;
  --fg:#141a2b;--field-bg:#fff;--chip-bg:#fff;--soft:#f6f7fa;--tag-bg:#eef1f7;--tag-fg:var(--navy);
  --top-bg:var(--navy);--top-fg:#fff;--nav-fg:#cfd7e8;--nav-on-bg:#fff;--nav-on-fg:var(--navy);
  --btn-bg:var(--navy);--btn-fg:#fff;--red-bd:#f3c9c9;
  --ok-bg:#e8f7ee;--ok-fg:#11602f;--err-bg:#fde8e8;--err-fg:#9b1c1c;--info-bg:#eef3ff;--info-fg:#23407a;
  --off-bg:#f1f1f1;--off-fg:#888;--shadow:0 1px 2px rgba(20,30,60,.04)}
html[data-theme="dark"]{color-scheme:dark;
  --navy:#0f1a30;--navy2:#8fc0ff;--bg:#0a1322;--card:#111c31;--line:#243350;--muted:#93a1bd;--red:#ff8d8d;--green:#4ade80;
  --fg:#e8ecf5;--field-bg:#0d1829;--chip-bg:#152139;--soft:#0d1829;--tag-bg:#1b2843;--tag-fg:#b9c8e6;
  --top-bg:#060e1c;--top-fg:#fff;--nav-fg:#9fb0cd;--nav-on-bg:var(--amber);--nav-on-fg:#1b1300;
  --btn-bg:var(--amber);--btn-fg:#1b1300;--red-bd:#5a2a2a;
  --ok-bg:#10301d;--ok-fg:#8ce0a8;--err-bg:#36161a;--err-fg:#ffb4b4;--info-bg:#15243f;--info-fg:#a9c8ff;
  --off-bg:#222b3c;--off-fg:#8b93a5;--shadow:0 1px 2px rgba(0,0,0,.3)}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--fg);font-size:15px}
a{color:var(--navy2)}
.top{background:var(--top-bg);color:var(--top-fg);padding:10px 18px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;position:sticky;top:0;z-index:20}
.top b{font-size:16px}.top small{opacity:.65;display:block;font-size:12px}
.top .sp{flex:1}
.top>a,.top button.link{color:var(--top-fg);opacity:.85;text-decoration:none;font-size:14px;background:none;border:0;cursor:pointer;padding:6px 8px}
.top>a:hover,.top button.link:hover{opacity:1}
.logo{display:flex;align-items:center;gap:10px}.logo img{border-radius:8px}
.mainnav{display:flex;gap:4px;flex-wrap:wrap}
.mainnav a{color:var(--nav-fg);text-decoration:none;padding:7px 12px;border-radius:9px;font-size:14px;font-weight:600}
.mainnav a:hover{background:rgba(255,255,255,.1);color:#fff}
.mainnav a.on{background:var(--nav-on-bg);color:var(--nav-on-fg)}
.mainnav .n{font-style:normal;background:var(--amber);color:#1b1300;border-radius:99px;padding:1px 7px;font-size:12px;margin-left:4px}
.wrap{max-width:1240px;margin:0 auto;padding:22px 16px 70px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:18px;box-shadow:var(--shadow)}
h1{font-size:23px;margin:0 0 4px}h2{font-size:17px;margin:0 0 14px}h3{font-size:15px;margin:18px 0 10px}
.muted{color:var(--muted);font-size:13px}
.btn{display:inline-flex;align-items:center;gap:6px;border:0;border-radius:10px;padding:10px 16px;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none;background:var(--btn-bg);color:var(--btn-fg)}
.btn:hover{background:var(--navy2);color:var(--btn-fg)}
html[data-theme="dark"] .btn:hover{filter:brightness(1.08);background:var(--btn-bg)}
.btn.ghost:hover{border-color:var(--muted)}
.btn.amber{background:var(--amber);color:#1b1300}
.btn.ghost{background:var(--chip-bg);color:var(--fg);border:1px solid var(--line)}
.btn.red{background:var(--chip-bg);color:var(--red);border:1px solid var(--red-bd)}
.btn.sm{padding:6px 10px;font-size:13px}
.btn[disabled]{opacity:.45;cursor:not-allowed}
input[type=text],input[type=password],input[type=number],input[type=date],input[type=email],input[type=url],select,textarea{width:100%;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font:inherit;background:var(--field-bg);color:var(--fg)}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--navy2);box-shadow:0 0 0 4px rgba(44,65,120,.12)}
textarea{min-height:96px;resize:vertical}
label{display:block;font-weight:600;font-size:13px;margin-bottom:6px}
.grid{display:grid;gap:16px}.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}.g4{grid-template-columns:repeat(4,1fr)}
@media(max-width:860px){.g2,.g3,.g4{grid-template-columns:1fr}}
.flash{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}
.flash.ok{background:var(--ok-bg);color:var(--ok-fg)}.flash.err{background:var(--err-bg);color:var(--err-fg)}.flash.info{background:var(--info-bg);color:var(--info-fg)}
.flash a{color:inherit}
table{width:100%;border-collapse:collapse}
th,td{padding:10px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
td.img img{width:52px;height:64px;object-fit:contain;background:var(--soft);border-radius:8px}
.pin{width:110px!important;text-align:right;font-weight:700}
.tag{display:inline-block;padding:3px 9px;border-radius:99px;font-size:12px;font-weight:700;background:var(--tag-bg);color:var(--tag-fg)}
.off{opacity:.45}
/* Satir islemlerinden sonra tarayici #u-<kod> capasina doner. Ust menu sabit
   oldugu icin satir onun altinda kalmasin diye bosluk birakilir; donulen satir
   kisa sure vurgulanir ki hangi urune islem yapildigi gozden kacmasin. */
tr[id^="u-"]{scroll-margin-top:calc(var(--top-h,106px) + 14px)}
tr:target>td{background:var(--amber-soft,rgba(245,166,35,.16))}
tr:target>td:first-child{box-shadow:inset 3px 0 0 var(--amber,#f5a623)}
@media (prefers-reduced-motion:no-preference){
  tr:target>td{animation:satirVurgu 2.4s ease-out 1}
}
@keyframes satirVurgu{
  0%,55%{background:var(--amber-soft,rgba(245,166,35,.28))}
  100%{background:transparent}
}
.st{border:0;border-radius:99px;padding:5px 10px;font-weight:700;font-size:12px;cursor:pointer}
.st.on{background:var(--ok-bg);color:var(--green)}.st.no{background:var(--off-bg);color:var(--off-fg)}
.row-actions{display:flex;gap:4px;flex-wrap:wrap}.row-actions form{margin:0}
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:14px}
.preview{width:140px;height:175px;object-fit:contain;border:1px solid var(--line);border-radius:12px;background:var(--soft)}
.login{max-width:390px;margin:10vh auto}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px}
@media(max-width:860px){.kpis{grid-template-columns:1fr 1fr}}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px}
.kpi b{display:block;font-size:26px;line-height:1.2}
.kpi span{color:var(--muted);font-size:13px}
.chk{display:flex;gap:9px;align-items:flex-start;font-weight:600;font-size:14px;margin:8px 0}
.chk input{margin-top:3px;width:17px;height:17px;flex:none;accent-color:#f2a516}
fieldset{border:1px solid var(--line);border-radius:14px;padding:16px;margin:0 0 16px}
legend{font-weight:700;font-size:14px;padding:0 8px}
.hint{font-size:12px;color:var(--muted);margin-top:4px}
.sticky-actions{position:sticky;bottom:0;background:var(--card);border-top:1px solid var(--line);padding:14px 0;margin-top:18px;display:flex;gap:10px}
@media(max-width:760px){.hide-m{display:none}td,th{padding:8px 4px}}
.yom-theme-btn{display:inline-flex;align-items:center;justify-content:center;height:34px;width:34px;flex:none;border-radius:9px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.1);color:var(--top-fg);cursor:pointer;padding:0}
.yom-theme-btn:hover{background:rgba(255,255,255,.18)}
.yom-theme-btn:focus-visible{outline:2px solid var(--amber);outline-offset:2px}
.yom-theme-btn svg{width:17px;height:17px}
.yom-theme-btn .yom-ico-sun{display:none}
html[data-theme="light"] .yom-theme-btn .yom-ico-sun{display:block}
html[data-theme="light"] .yom-theme-btn .yom-ico-moon{display:none}
@media print{.yom-theme-btn,.langsw{display:none}}
.langsw{display:inline-flex;gap:2px;flex:none;border:1px solid rgba(255,255,255,.25);border-radius:9px;overflow:hidden}
.langsw a{color:var(--top-fg);opacity:.7;text-decoration:none;font-size:12px;font-weight:700;letter-spacing:.04em;padding:8px 9px;line-height:1}
.langsw a:hover{opacity:1;background:rgba(255,255,255,.12)}
.langsw a.on{background:var(--amber);color:#1b1300;opacity:1}
.login .langsw{border-color:var(--line)}
.login .langsw a{color:var(--muted)}
.login .langsw a.on{color:#1b1300}
CSS;
}
