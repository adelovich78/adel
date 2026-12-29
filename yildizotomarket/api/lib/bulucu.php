<?php
// Araç bulucu sayfalarının (/silecek/ ve /aku/) ortak görünümü.
declare(strict_types=1);

const BULUCU_CSS = <<<'CSS'
.slc-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) auto;gap:14px;align-items:end}
.slc-form select{height:50px}
.slc-form .btn{height:50px;white-space:nowrap}
.slc-h{margin:30px 0 14px}
.slc-l{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.slc-k{display:flex;gap:16px;border:1px solid var(--line);border-radius:16px;padding:16px;background:var(--card);box-shadow:var(--shadow);color:inherit;text-decoration:none}
.slc-k:hover,.slc-k:focus-visible{border-color:var(--amber);outline:none}
.slc-f{flex:none;width:112px;height:140px;background:var(--img-bg);border-radius:12px;padding:8px}
.slc-f img{width:100%;height:100%;object-fit:contain;display:block}
.slc-b{min-width:0;display:flex;flex-direction:column;gap:6px;font-size:14px;line-height:1.45}
.slc-b b{font:700 15.5px/1.35 Sora,Manrope,sans-serif}
.slc-b .muted{font-size:13.5px}
.slc-p{margin-top:auto;font:800 20px Sora,Manrope,sans-serif}
.slc-u{font-size:13px;font-weight:700;color:var(--bd-sale-fg);background:var(--bd-sale-bg);border-radius:9px;padding:6px 10px}
.slc-n{margin-top:22px}
.slc-n p:last-child{margin:0}
.slc-d{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}
.slc-t{margin-top:22px}.slc-t h3{margin:16px 0 4px;font-size:15px}
.slc-t p{display:flex;flex-wrap:wrap;gap:2px 16px;margin:0;font-size:14px}.slc-t a{padding:4px 0}
@media(max-width:860px){.slc-form{grid-template-columns:1fr}.slc-l{grid-template-columns:1fr}}
@media(max-width:420px){.slc-f{width:88px;height:116px}.slc-k{padding:13px;gap:13px}}
CSS;

/** Etiketli seçim kutusu. $bos = '' ise boş satır yazılmaz. */
function bulucu_sec(string $ad, string $etiket, string $bos, array $sec, string $deger, bool $zorunlu = false): string
{
    $o = $bos !== '' ? '<option value="">' . e($bos) . '</option>' : '';
    foreach ($sec as $k => $v) $o .= '<option value="' . e($k) . '"' . ((string)$k === $deger ? ' selected' : '') . '>' . e($v) . '</option>';
    return '<div><label for="slc-' . $ad . '">' . e($etiket) . '</label><select id="slc-' . $ad . '" name="' . $ad . '"' . ($zorunlu ? ' required' : '') . '>' . $o . '</select></div>';
}

/** WhatsApp ve telefon düğmeleri; $mesaj WhatsApp'ta hazır yazılır. */
function bulucu_iletisim(string $mesaj): string
{
    $c = cfg('company');
    $wa = preg_replace('/\D/', '', (string)($c['whatsapp'] ?? ''));
    $tel = trim((string)($c['phone'] ?? ''));
    return '<div class="slc-d">'
        . ($wa !== '' ? '<a class="btn sm" href="https://wa.me/' . e($wa) . '?text=' . e(rawurlencode($mesaj)) . '" target="_blank" rel="noopener">WhatsApp</a>' : '')
        . ($tel !== '' ? '<a class="btn ghost sm" href="tel:' . e(preg_replace('/\s+/', '', $tel)) . '">' . e($tel) . '</a>' : '')
        . '</div>';
}
