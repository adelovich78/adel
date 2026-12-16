<?php
// Gabarit des pages publiques servies par PHP (commande, suivi, pages légales).
defined('YOM_LIB') || exit;

function page_head(string $title, string $desc = '', bool $noindex = false): void
{
    $c = cfg('company');
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $full = $title . ' — ' . $c['brand'];
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($full) . '</title>'
        . ($desc !== '' ? '<meta name="description" content="' . e($desc) . '">' : '')
        . ($noindex ? '<meta name="robots" content="noindex, nofollow">' : '')
        . '<meta name="theme-color" content="#0a1630">'
        . '<link rel="icon" href="/favicon.png" type="image/png">'
        . '<link rel="apple-touch-icon" href="/apple-touch-icon.png">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap">'
        . '<style>' . page_css() . '</style></head><body>'
        . '<header class="hd"><div class="wrap hdin">'
        . '<a class="brand" href="/"><img src="/assets/logo-vfdLcLwj.png" width="320" height="320" alt=""><span><b>YILDIZ</b><i>OTO MARKET</i></span></a>'
        . '<nav class="hdnav"><a href="/#store">Mağaza</a><a href="/siparis-takip/">Sipariş takibi</a>'
        . (trim((string)$c['phone']) !== '' ? '<a href="tel:' . e(preg_replace('/\s+/', '', (string)$c['phone'])) . '" class="tel">' . e($c['phone']) . '</a>' : '')
        . '</nav>'
        . '</div></header><main class="wrap main">';
}

function page_foot(): void
{
    $c = cfg('company');
    $docs = legal_docs();
    $links = '';
    foreach ($docs as $slug => $label) $links .= '<a href="/yasal/?s=' . e($slug) . '">' . e($label) . '</a>';
    echo '</main><footer class="ft"><div class="wrap">'
        . '<div class="ftcols">'
        . '<div><b>' . e($c['brand']) . '</b><p>' . e($c['address']) . '<br>' . e($c['phone']) . ' · ' . e($c['email']) . '<br>' . e($c['hours']) . '</p></div>'
        . '<div><b>Yasal bilgiler</b><div class="ftlinks">' . $links . '<a href="#" data-cookie-prefs>Çerez tercihleri</a></div></div>'
        . '</div>'
        . '<p class="ftc">© ' . date('Y') . ' ' . e(seller_name() ?: $c['brand']) . ' · Tüm hakları saklıdır. Bu site üzerinden yapılan satışlar 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği hükümlerine tabidir.</p>'
        . '</div></footer><script src="/site-extras.js?v=' . YOM_VERSION . '" defer></script></body></html>';
}

function page_css(): string
{
    return <<<'CSS'
*,*::before,*::after{box-sizing:border-box}
:root{--navy:#0a1630;--navy2:#22355f;--amber:#f2a516;--bg:#f5f7fb;--card:#fff;--line:#e3e7ef;--muted:#64708c;--ok:#16a34a;--err:#d93838}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:#121829;font:400 16px/1.6 Manrope,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
h1,h2,h3,h4{font-family:Sora,Manrope,sans-serif;line-height:1.25;margin:0 0 10px}
h1{font-size:clamp(24px,4vw,34px);letter-spacing:-.02em}h2{font-size:20px}h3{font-size:17px;margin-top:26px}h4{font-size:15px;margin-top:18px}
p{margin:0 0 12px}ul,ol{margin:0 0 14px;padding-left:22px}li{margin-bottom:6px}
a{color:#22355f}
.wrap{max-width:1060px;margin:0 auto;padding:0 16px}
.hd{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.hdin{display:flex;align-items:center;gap:16px;height:68px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit}
.brand img{width:40px;height:40px}
.brand b{display:block;font:800 18px/1 Sora;letter-spacing:.06em}
.brand i{display:block;font:700 10px/1 Sora;letter-spacing:.3em;color:var(--amber);font-style:normal;margin-top:4px}
.hdnav{margin-left:auto;display:flex;align-items:center;gap:18px;font-size:14px;font-weight:600}
.hdnav a{text-decoration:none;color:var(--muted)}.hdnav a:hover{color:var(--navy)}
.hdnav .tel{background:var(--navy);color:#fff;padding:9px 14px;border-radius:10px}
.main{padding:28px 16px 56px}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;margin-bottom:18px;box-shadow:0 1px 2px rgba(20,30,60,.04)}
.lead{font-size:17px;color:#3a4769}
.muted{color:var(--muted);font-size:14px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:12px;padding:13px 20px;font:700 15px Manrope;cursor:pointer;text-decoration:none;background:var(--navy);color:#fff}
.btn:hover{background:var(--navy2)}
.btn.amber{background:var(--amber);color:#1b1300}.btn.amber:hover{filter:brightness(.95)}
.btn.ghost{background:#fff;color:var(--navy);border:1px solid var(--line)}
.btn.sm{padding:8px 14px;font-size:14px;border-radius:10px}
.btn[disabled]{opacity:.5;pointer-events:none}
label{display:block;font-weight:700;font-size:13px;margin-bottom:6px}
input[type=text],input[type=email],input[type=tel],input[type=number],input[type=password],select,textarea{width:100%;border:1px solid var(--line);border-radius:11px;padding:12px 13px;font:inherit;background:#fff}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--navy2);box-shadow:0 0 0 4px rgba(34,53,95,.12)}
textarea{min-height:92px;resize:vertical}
.grid{display:grid;gap:14px}.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}
@media(max-width:760px){.g2,.g3{grid-template-columns:1fr}}
.flash{padding:13px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}
.flash.ok{background:#e8f7ee;color:#11602f}.flash.err{background:#fde8e8;color:#9b1c1c}.flash.info{background:#eef3ff;color:#23407a}
.ltable{width:100%;border-collapse:collapse;margin:12px 0;font-size:15px}
.ltable th,.ltable td{border:1px solid var(--line);padding:9px 11px;text-align:left;vertical-align:top}
.ltable thead th{background:#f1f4fa;font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
.ltable tbody th{background:#f8fafd;width:38%;font-weight:700}
blockquote{margin:12px 0;padding:14px 16px;background:#f8fafd;border-left:4px solid var(--amber);border-radius:0 12px 12px 0}
.chk{display:flex;gap:10px;align-items:flex-start;font-weight:500;font-size:14px;margin-bottom:10px;line-height:1.5}
.chk input{margin-top:3px;width:18px;height:18px;flex:none;accent-color:#f2a516}
.steps{display:flex;gap:8px;list-style:none;padding:0;margin:0 0 20px;font-size:13px;font-weight:700;flex-wrap:wrap}
.steps li{padding:7px 13px;border-radius:99px;background:#fff;border:1px solid var(--line);color:var(--muted)}
.steps li.on{background:var(--navy);color:#fff;border-color:var(--navy)}
.steps li.done{background:#e8f7ee;color:#11602f;border-color:#bfe6cd}
.items{width:100%;border-collapse:collapse}
.items td,.items th{padding:12px 8px;border-bottom:1px solid var(--line);vertical-align:middle}
.items img{width:56px;height:68px;object-fit:contain;background:#f6f7fa;border-radius:9px}
.sum{display:flex;justify-content:space-between;padding:5px 0;font-size:15px}
.sum b{font-size:19px}
.badge{display:inline-block;padding:3px 9px;border-radius:99px;font-size:12px;font-weight:800;background:#eef1f7;color:var(--navy2)}
.badge.sale{background:#fff1d6;color:#92400e}.badge.out{background:#f1f1f1;color:#777}.badge.low{background:#e8f7ee;color:#11602f}
.ft{background:var(--navy);color:#cfd6e6;padding:34px 0 24px;font-size:14px;margin-top:40px}
.ft b{color:#fff;display:block;margin-bottom:8px;font-family:Sora}
.ftcols{display:grid;grid-template-columns:1fr 1.2fr;gap:28px}
@media(max-width:760px){.ftcols{grid-template-columns:1fr}}
.ftlinks{display:flex;flex-wrap:wrap;gap:6px 16px}
.ft a{color:#cfd6e6;text-decoration:none}.ft a:hover{color:#fff;text-decoration:underline}
.ftc{border-top:1px solid rgba(255,255,255,.12);margin-top:22px;padding-top:16px;color:#95a2bd;font-size:12.5px}
.toc{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px}
.toc a{background:#fff;border:1px solid var(--line);border-radius:99px;padding:7px 13px;font-size:13px;font-weight:600;text-decoration:none}
.toc a.on{background:var(--navy);color:#fff;border-color:var(--navy)}
.doc{font-size:15.5px}
.doc h3{border-top:1px solid var(--line);padding-top:18px}
@media print{.hd,.ft,.toc,.btn{display:none}body{background:#fff}.card{border:0;box-shadow:none;padding:0}}
CSS;
}
