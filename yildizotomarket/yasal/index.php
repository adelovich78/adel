<?php
// Pages légales (KVKK, mesafeli satış, iade, çerez…).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$docs = legal_docs();
$slug = (string)($_GET['s'] ?? '');
if (!isset($docs[$slug])) $slug = '';

if ($slug === '') {
    page_head('Yasal bilgiler', 'KVKK aydınlatma metni, mesafeli satış sözleşmesi, iade ve teslimat koşulları.', false, '', site_url('/yasal/'));
    echo '<div class="card"><h1>Yasal bilgiler</h1>'
        . '<p class="lead">Mağazamızdan yapılan satışlar 6502 sayılı Tüketicinin Korunması Hakkında Kanun, Mesafeli Sözleşmeler Yönetmeliği, 6563 sayılı Elektronik Ticaret Kanunu ve 6698 sayılı KVKK hükümlerine tabidir.</p>'
        . '<div class="toc">';
    foreach ($docs as $k => $label) echo '<a href="?s=' . e($k) . '">' . e($label) . '</a>';
    echo '</div><p class="muted">Son güncelleme: ' . e(legal_updated()) . '</p></div>';
    page_foot();
    exit;
}

$doc = legal_html($slug);
page_head($doc['title'], $doc['title'] . ' — ' . (string)cfg('company.brand'), false, '', site_url('/yasal/?s=' . rawurlencode($slug)));
echo '<div class="toc">';
foreach ($docs as $k => $label) echo '<a href="?s=' . e($k) . '"' . ($k === $slug ? ' class="on"' : '') . '>' . e($label) . '</a>';
echo '</div>';
echo '<div class="card doc"><h1>' . e($doc['title']) . '</h1>'
    . '<p class="muted">Son güncelleme: ' . e(legal_updated()) . ' · <a href="#" onclick="window.print();return false">Yazdır / PDF olarak kaydet</a></p>'
    . $doc['html']
    . '<hr style="border:0;border-top:1px solid var(--line);margin:26px 0">'
    . '<p class="muted">Bu metinlerle ilgili sorularınız için: ' . e((string)cfg('company.email')) . ' · ' . e((string)cfg('company.phone')) . '</p>'
    . '</div>';
page_foot();
