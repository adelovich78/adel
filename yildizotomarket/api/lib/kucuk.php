<?php
/**
 * Küçük fotoğraflar: kartta 150-260 piksel görünen ürün için 900 piksellik
 * özgün dosya indirilmez. Küçük kopya ilk istekte bir kez üretilir, sonra
 * Apache onu düz dosya olarak verir (PHP çalışmaz).
 *   /shop-data/uploads/x.webp  →  /shop-data/uploads/k/320/x.webp
 *   /products/x.webp           →  /shop-data/uploads/k/320/p--x.webp
 */
declare(strict_types=1);

const KUCUK_KUTU = ['320' => [320, 320], '560' => [560, 560], 'logo' => [420, 260]];

/** Bir fotoğrafın küçük kopyasının adresi; tanınmayan adres olduğu gibi döner. */
function kucuk_url(string $url, string $boy = '320'): string
{
    if (!isset(KUCUK_KUTU[$boy]) || !preg_match('~^/(products|shop-data/uploads)/([A-Za-z0-9._-]+)$~', $url, $m)) return $url;
    return UPLOAD_URL . "/k/$boy/" . ($m[1] === 'products' ? 'p--' : '') . $m[2];
}

/** Küçük kopyanın dosya yolu; yoksa üretir. Üretilemezse özgün dosya, o da yoksa null. */
function kucuk_dosya(string $boy, string $ad): ?string
{
    if (!isset(KUCUK_KUTU[$boy]) || !preg_match('~^[A-Za-z0-9][A-Za-z0-9._-]*\.(webp|png|jpe?g)$~i', $ad)) return null;
    $asil = str_starts_with($ad, 'p--') ? dirname(__DIR__, 2) . '/products/' . substr($ad, 3) : UPLOAD_DIR . '/' . $ad;
    if (!is_file($asil)) return null;
    $hedef = UPLOAD_DIR . "/k/$boy/$ad";
    if (is_file($hedef)) return $hedef;
    if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) return $asil;

    $src = @imagecreatefromstring((string)file_get_contents($asil));
    if (!$src) return $asil;
    [$w, $h] = [imagesx($src), imagesy($src)];
    [$kw, $kh] = KUCUK_KUTU[$boy];
    $k = min(1, $kw / $w, $kh / $h);
    [$nw, $nh] = [max(1, (int)round($w * $k)), max(1, (int)round($h * $k))];
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    // Yarım dosya hiç görünmesin: önce geçici ada yazılır, sonra taşınır.
    $kls = dirname($hedef);
    if (!is_dir($kls) && !@mkdir($kls, 0755, true) && !is_dir($kls)) return $asil;
    $gecici = $hedef . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok = @imagewebp($dst, $gecici, $boy === 'logo' ? 86 : 78);
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok || !@filesize($gecici) || !@rename($gecici, $hedef)) { @unlink($gecici); return $asil; }
    return $hedef;
}

/** Özgün fotoğraf silinince küçük kopyaları da silinir. */
function kucuk_sil(string $ad): void
{
    foreach (array_keys(KUCUK_KUTU) as $boy) @unlink(UPLOAD_DIR . "/k/$boy/" . basename($ad));
}
