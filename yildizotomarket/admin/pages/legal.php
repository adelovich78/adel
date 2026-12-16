<?php
// Yasal metinler : önizleme + her belgeye ek hüküm yazma.
defined('YOM_ADMIN') || exit;

function handle_legal(array $CFG): void
{
    if (($_POST['do'] ?? '') !== 'save') return;
    $slug = (string)($_POST['slug'] ?? '');
    if (!isset(legal_docs()[$slug])) throw new RuntimeException('Belge bulunamadı.');
    legal_set_extra($slug, mb_substr(trim((string)($_POST['extra'] ?? '')), 0, 6000));
    flash('“' . h(legal_docs()[$slug]) . '” için ek hükümler kaydedildi.');
    go('p=legal&s=' . urlencode($slug));
}

function render_legal(array $CFG): void
{
    $docs = legal_docs();
    $slug = (string)($_GET['s'] ?? '');
    if (!isset($docs[$slug])) $slug = array_key_first($docs);

    echo '<h1>Yasal metinler</h1>'
        . '<p class="muted" style="margin:0 0 14px">Metinler, Ayarlar sayfasındaki işletme, kargo ve ödeme bilgilerinizden otomatik oluşturulur. '
        . 'Aşağıdan her belgeye kendi ek hükümlerinizi ekleyebilirsiniz.</p>'
        . '<div class="flash info"><b>Önemli:</b> Bu metinler, Türk mevzuatına göre hazırlanmış şablonlardır (6502 sayılı Kanun, Mesafeli Sözleşmeler Yönetmeliği, 6563 sayılı Kanun, 6698 sayılı KVKK). '
        . 'Yayına almadan önce bir hukuk danışmanına kontrol ettirmeniz ve ETBİS kaydınızı tamamlamanız önerilir.</div>';

    echo '<div class="card" style="padding:14px 16px"><div style="display:flex;gap:6px;flex-wrap:wrap">';
    foreach ($docs as $k => $label) {
        echo '<a class="btn ' . ($k === $slug ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'legal', 's' => $k]) . '">' . h($label) . '</a>';
    }
    echo '</div></div>';

    $extra = legal_extra($slug);
    echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="save"><input type="hidden" name="slug" value="' . h($slug) . '">'
        . '<h2>' . h($docs[$slug]) . ' — ek hükümler</h2>'
        . '<textarea name="extra" maxlength="6000" placeholder="Bu belgeye eklemek istediğiniz maddeleri yazın (boş bırakabilirsiniz)…">' . h($extra) . '</textarea>'
        . '<div style="display:flex;gap:10px;margin-top:12px"><button class="btn amber">Kaydet</button>'
        . '<a class="btn ghost" href="/yasal/?s=' . h($slug) . '" target="_blank" rel="noopener">Sitede gör ↗</a></div></form>';

    $doc = legal_html($slug);
    echo '<div class="card"><h2>Önizleme</h2><div class="muted" style="margin-bottom:10px">Son güncelleme: ' . h(legal_updated()) . '</div>'
        . '<div style="max-height:620px;overflow:auto;border:1px solid var(--line);border-radius:12px;padding:18px;font-size:14.5px;line-height:1.65">'
        . '<style>.lt h3{margin:18px 0 8px;font-size:15px}.ltable{width:100%;border-collapse:collapse;margin:10px 0}.ltable th,.ltable td{border:1px solid #e3e7ef;padding:7px 9px;text-align:left;vertical-align:top;font-size:13.5px}.ltable tbody th{background:#f8fafd;width:36%}.ltable thead th{background:#f1f4fa}</style>'
        . '<div class="lt"><h1 style="font-size:19px">' . h($doc['title']) . '</h1>' . $doc['html'] . '</div></div></div>';

    echo '<div class="card"><h2>Zorunlu kontrol listesi</h2><table>'
        . '<tr><th>Ticaret unvanı, adres, vergi bilgileri</th><td>' . (trim((string)cfg('company.legal_name')) !== '' && trim((string)cfg('company.tax_no')) !== '' ? '✔ girildi' : '✖ eksik — Ayarlar sayfasından doldurun') . '</td></tr>'
        . '<tr><th>ETBİS kaydı</th><td>' . (trim((string)cfg('company.etbis')) !== '' ? '✔ girildi' : '✖ eksik — etbis.ticaret.gov.tr üzerinden kayıt zorunludur') . '</td></tr>'
        . '<tr><th>IBAN / ödeme bilgisi</th><td>' . (trim((string)cfg('payment.iban')) !== '' || !cfg('payment.transfer') ? '✔ tamam' : '✖ havale açık ama IBAN yok') . '</td></tr>'
        . '<tr><th>Cayma hakkı süresi</th><td>' . (int)cfg('legal.return_days', 14) . ' gün (kanuni asgari 14)</td></tr>'
        . '<tr><th>Sipariş onay e-postası</th><td>✔ ön bilgilendirme + sözleşme müşteriye otomatik gönderilir</td></tr>'
        . '<tr><th>Çerez bilgilendirmesi</th><td>✔ sitede onay bandı etkin</td></tr>'
        . '<tr><th>İYS (İleti Yönetim Sistemi)</th><td>Ticari elektronik ileti gönderecekseniz onaylı alıcıları iys.org.tr’ye yüklemelisiniz.</td></tr>'
        . '</table></div>';
}
