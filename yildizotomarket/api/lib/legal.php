<?php
// Documents légaux (droit turc) générés à partir des informations de la boutique.
// Les textes servent de modèle : l'exploitant doit les faire valider par son conseil juridique.
defined('YOM_LIB') || exit;

function legal_docs(): array
{
    return [
        'on-bilgilendirme' => 'Ön Bilgilendirme Formu',
        'mesafeli-satis'   => 'Mesafeli Satış Sözleşmesi',
        'iade'             => 'İptal, İade ve Cayma Hakkı',
        'teslimat'         => 'Teslimat ve Kargo Koşulları',
        'garanti'          => 'Garanti ve Satış Sonrası Hizmetler',
        'kvkk'             => 'KVKK Aydınlatma Metni',
        'basvuru'          => 'KVKK Veri Sahibi Başvuru Formu',
        'acik-riza'        => 'Açık Rıza ve Ticari Elektronik İleti Metni',
        'gizlilik'         => 'Gizlilik Politikası',
        'cerez'            => 'Çerez Politikası',
        'kullanim'         => 'Site Kullanım Koşulları',
        'satici'           => 'Satıcı ve İşletme Bilgileri',
    ];
}

function legal_extra(string $slug): string
{
    $l = read_json(LEGAL_FILE) ?? [];
    return trim((string)($l['extras'][$slug] ?? ''));
}

function legal_set_extra(string $slug, string $text): void
{
    $l = read_json(LEGAL_FILE) ?? [];
    $l['extras'][$slug] = $text;
    $l['updated'] = date('c');
    write_json(LEGAL_FILE, $l);
}

function legal_updated(): string
{
    $l = read_json(LEGAL_FILE) ?? [];
    $d = (string)(cfg('legal.updated') ?: ($l['updated'] ?? ''));
    $ts = $d !== '' ? strtotime($d) : false;
    return $ts ? date('d.m.Y', $ts) : date('d.m.Y');
}

/** Ligne « à compléter » bien visible tant que l'information manque. */
function lv(string $v, string $what = 'Doldurulması gerekiyor'): string
{
    $v = trim($v);
    return $v !== '' ? e($v) : '<em style="color:#b45309">[' . e($what) . ']</em>';
}

/** Tableau d'identité du vendeur, utilisé par plusieurs documents. */
function seller_table(): string
{
    $c = cfg('company');
    $rows = [
        'Satıcı unvanı'        => lv((string)$c['legal_name'], 'Ticaret unvanı girilmeli'),
        'Marka / işletme adı'  => e((string)$c['brand']),
        'Adres'                => e((string)$c['address']),
        'Telefon'              => e((string)$c['phone']),
        'E-posta'              => e((string)$c['email']),
        'İnternet sitesi'      => e((string)$c['web']),
        'Vergi dairesi / no'   => lv(trim((string)$c['tax_office'] . ' / ' . (string)$c['tax_no'], ' /'), 'Vergi bilgisi girilmeli'),
        'MERSİS no'            => lv((string)$c['mersis'], 'Varsa girilmeli'),
        'Ticaret sicil no'     => lv((string)$c['trade_reg'], 'Ticaret sicil numarası girilmeli'),
        'ETBİS kayıt'          => lv((string)$c['etbis'], 'ETBİS doğrulama bağlantısı girilmeli'),
        'KEP adresi'           => lv((string)$c['kep'], 'Varsa girilmeli'),
        'Meslek odası'         => e((string)$c['chamber']),
        'Çalışma saatleri'     => e((string)$c['hours']),
    ];
    $h = '<table class="ltable"><tbody>';
    foreach ($rows as $k => $v) $h .= '<tr><th>' . e($k) . '</th><td>' . $v . '</td></tr>';
    return $h . '</tbody></table>';
}

function shipping_table(): string
{
    $s = cfg('shipping'); $p = cfg('payment');
    $rows = [
        'Anlaşmalı kargo firması' => e((string)$s['carrier']),
        'Kargo ücreti'            => money_tl((float)$s['fee']) . ((float)$s['free_over'] > 0 ? ' · ' . money_tl((float)$s['free_over']) . ' ve üzeri siparişlerde ücretsiz' : ''),
        'Tahmini teslim süresi'   => e((string)$s['eta']),
        'Kargoya veriliş'         => e((string)$s['cutoff']),
        'Mağazadan teslim'        => !empty($s['pickup']) ? 'Mümkün · ' . e((string)$s['pickup_note']) : 'Sunulmuyor',
        'Kapıda ödeme'            => !empty($p['cod']) ? 'Mümkün · hizmet bedeli ' . money_tl((float)$p['cod_fee']) : 'Sunulmuyor',
        'Kart ile online ödeme'   => pay_enabled() ? 'Mümkün · banka 3D Secure sayfası üzerinden' . ((int)cfg('card.max_installment') > 0 ? ' · en fazla ' . (int)cfg('card.max_installment') . ' taksit' : ' · tek çekim') : 'Sunulmuyor',
    ];
    $h = '<table class="ltable"><tbody>';
    foreach ($rows as $k => $v) $h .= '<tr><th>' . e($k) . '</th><td>' . $v . '</td></tr>';
    return $h . '</tbody></table>';
}

/** Tableau de la commande (pour le formulaire d'information préalable et le contrat). */
function order_legal_table(?array $o): string
{
    if (!$o) return '';
    $rows = '';
    foreach ((array)$o['items'] as $it) {
        $rows .= '<tr><td>' . e($it['name']) . ($it['size'] !== '' ? ' <span class="muted">(' . e($it['size']) . ')</span>' : '')
            . (($dn = depozito_notu((float)($it['deposit'] ?? 0))) !== '' ? '<div class="muted">' . e($dn) . '</div>' : '')
            . '</td><td style="text-align:center">' . (int)$it['qty'] . '</td><td style="text-align:right">' . money_tl((float)$it['unit'])
            . '</td><td style="text-align:right">' . money_tl((float)$it['line']) . '</td></tr>';
    }
    $t = $o['totals'];
    return '<table class="ltable"><thead><tr><th>Ürün</th><th>Adet</th><th>Birim fiyat</th><th>Tutar</th></tr></thead><tbody>' . $rows
        . '<tr><td colspan="3">Ara toplam</td><td style="text-align:right">' . money_tl((float)((($t['discount'] ?? 0) > 0) ? ($t['items_list'] ?? $t['items']) : $t['items'])) . '</td></tr>'
        . (($t['discount'] ?? 0) > 0 ? '<tr><td colspan="3">İndirim</td><td style="text-align:right">−' . money_tl((float)$t['discount']) . '</td></tr>' : '')
        . '<tr><td colspan="3">Kargo bedeli</td><td style="text-align:right">' . money_tl((float)$t['shipping']) . '</td></tr>'
        . (($t['cod_fee'] ?? 0) > 0 ? '<tr><td colspan="3">Kapıda ödeme hizmet bedeli</td><td style="text-align:right">' . money_tl((float)$t['cod_fee']) . '</td></tr>' : '')
        . '<tr><td colspan="3"><b>Toplam (KDV dahil)</b></td><td style="text-align:right"><b>' . money_tl((float)$t['total']) . '</b></td></tr>'
        . '</tbody></table>';
}

function buyer_table(?array $o): string
{
    if (!$o) return '';
    $cu = $o['customer']; $d = $o['delivery'];
    $addr = $d['method'] === 'pickup' ? 'Mağazadan teslim alma — ' . (string)cfg('company.address')
        : adres_satiri($d, ', ');
    $rows = [
        'Alıcı'              => $cu['name'],
        'Teslimat adresi'    => $addr,
        'Teslim edilecek kişi'=> $cu['name'],
        'Fatura adresi'      => ($cu['invoice_address'] ?? '') !== '' ? $cu['invoice_address'] : $addr,
        'Telefon'            => $cu['phone'],
        'E-posta'            => $cu['email'],
        'Sipariş no'         => $o['no'],
        'Sipariş tarihi'     => date('d.m.Y H:i', strtotime($o['created'])),
        'Ödeme şekli'        => payment_label($o['payment']['method']),
        'Teslimat şekli'     => delivery_label($d['method']),
    ];
    if (($cu['type'] ?? '') === 'kurumsal') {
        $rows['Firma / vergi'] = trim(($cu['company'] ?? '') . ' · ' . ($cu['tax_office'] ?? '') . ' / ' . ($cu['tax_no'] ?? ''), ' ·/');
    }
    $h = '<table class="ltable"><tbody>';
    foreach ($rows as $k => $v) if (trim((string)$v) !== '') $h .= '<tr><th>' . e($k) . '</th><td>' . e($v) . '</td></tr>';
    return $h . '</tbody></table>';
}

/**
 * Renvoie ['title' => ..., 'html' => ...] pour un document.
 * $o : commande, pour personnaliser le formulaire d'information et le contrat.
 */
function legal_html(string $slug, ?array $o = null): array
{
    $c = cfg('company'); $s = cfg('shipping'); $pay = cfg('payment');
    $seller = seller_name();
    $days = (int)cfg('legal.return_days', 14);
    $titles = legal_docs();
    $title = $titles[$slug] ?? '';
    $extra = legal_extra($slug);
    $x = $extra !== '' ? '<h3>Ek hükümler</h3>' . nl2br(e($extra)) : '';
    $body = '';

    switch ($slug) {

    case 'satici':
        $body = '<p>Aşağıdaki bilgiler 6563 sayılı Elektronik Ticaretin Düzenlenmesi Hakkında Kanun ve Elektronik Ticarette Hizmet Sağlayıcı ve Aracı Hizmet Sağlayıcılar Hakkında Yönetmelik uyarınca yayımlanmaktadır.</p>'
            . seller_table()
            . '<h3>Faaliyet konusu</h3><p>Oto elektrik malzemeleri, akü, aydınlatma ürünleri, oto bakım kimyasalları ve aksesuarlarının perakende satışı; oto elektrik servis hizmetleri.</p>'
            . '<h3>Şikâyet ve başvuru</h3><p>Her türlü talep, şikâyet ve başvurunuzu yukarıdaki telefon, e-posta veya adrese iletebilirsiniz. Başvurularınız en geç 30 gün içinde yanıtlanır. '
            . 'Uyuşmazlıklarda, Ticaret Bakanlığınca her yıl ilan edilen parasal sınırlar dâhilinde tüketicinin yerleşim yerindeki <b>Tüketici Hakem Heyetleri</b>, sınırın üzerindeki uyuşmazlıklarda <b>Tüketici Mahkemeleri</b> yetkilidir.</p>';
        break;

    case 'on-bilgilendirme':
        $body = '<p class="lead">Bu form, 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği’nin 5. maddesi uyarınca, siparişiniz kesinleşmeden önce bilgilendirilmeniz amacıyla düzenlenmiştir.</p>'
            . '<h3>1. Satıcı bilgileri</h3>' . seller_table()
            . ($o ? '<h3>2. Alıcı ve sipariş bilgileri</h3>' . buyer_table($o) : '<h3>2. Alıcı bilgileri</h3><p>Sipariş formunda beyan ettiğiniz ad, soyad, adres ve iletişim bilgileri bu formun ayrılmaz parçasıdır.</p>')
            . '<h3>3. Sözleşme konusu mal ve temel nitelikleri</h3>'
            . ($o ? order_legal_table($o) : '<p>Sözleşme konusu ürünlerin temel nitelikleri (marka, hacim/ağırlık, kullanım alanı) mağaza sayfasındaki ürün açıklamalarında yer alır. Tüm fiyatlar Türk Lirası cinsinden ve KDV dâhildir.</p>')
            . '<h3>4. Toplam bedel, ödeme ve teslimat</h3>'
            . '<p>Ürün bedeline KDV dâhildir. Kargo bedeli ve varsa kapıda ödeme hizmet bedeli sipariş özetinde ayrıca gösterilir; toplam bedel bunların toplamıdır.</p>'
            . shipping_table()
            . '<p>Ödeme seçenekleri: ' . e(implode(', ', payment_methods())) . '. '
            . (!empty($pay['transfer']) ? 'Havale/EFT ile ödemede sipariş, ödemenin hesabımıza geçmesiyle işleme alınır; 3 iş günü içinde ödemesi ulaşmayan siparişler iptal edilir. ' : '')
            . (pay_enabled()
                ? 'Kredi/banka kartı ile ödemede, sipariş onayının ardından bankanın <b>3D Secure</b> sayfasına yönlendirilirsiniz; kart bilgileriniz doğrudan bankaya iletilir, tarafımızca görülmez ve saklanmaz. Sipariş, tahsilatın banka tarafından onaylanmasıyla kurulur; onaylanmayan ödemelerde sipariş oluşmaz ve bedel tahsil edilmez. Taksitli ödemelerde banka tarafından uygulanan vade farkı kart hesabınıza yansıtılır. '
                : e((string)$pay['card_note']) . ' ')
            . '</p>'
            . '<p>Teslimat, alıcının beyan ettiği adrese ' . e((string)$s['carrier']) . ' ile yapılır. Yasal teslim süresi, siparişin kurulmasından itibaren <b>en geç 30 gündür</b>; öngörülen süre ' . e((string)$s['eta']) . '’dür. '
            . 'Kargo firmasının teslimat yapmadığı yerlerde teslimat, alıcının bildireceği en yakın şubeye yapılır. Teslimat sırasında paketin hasarlı olması hâlinde, kargo görevlisine tutanak tutturulması ve ürünün teslim alınmaması gerekir.</p>'
            . '<h3>5. Cayma hakkı</h3>'
            . '<p>Alıcı, malı teslim aldığı tarihten itibaren <b>' . $days . ' gün</b> içinde hiçbir gerekçe göstermeden ve cezai şart ödemeden sözleşmeden cayma hakkına sahiptir. '
            . 'Cayma bildirimi, bu formdaki e-posta adresine veya yazılı olarak adrese iletilebilir; <a href="?s=iade">İptal, İade ve Cayma Hakkı</a> sayfasındaki form kullanılabilir. '
            . 'Cayma bildiriminin ulaşmasından itibaren 14 gün içinde toplam bedel ve varsa teslim masrafları alıcıya iade edilir. '
            . 'Alıcı, cayma süresi içinde malı iade için anlaşmalı kargo firmamız olan <b>' . e((string)$s['carrier']) . '</b> ile göndermekle yükümlüdür; bu durumda iade kargo bedeli ' . e($seller !== '' ? $seller : (string)$c['brand']) . ' tarafından karşılanır. '
            . 'Malın anlaşmalı kargo firması dışında bir firma ile gönderilmesi hâlinde iade masrafı alıcıya aittir.</p>'
            . '<h4>Cayma hakkının kullanılamayacağı hâller</h4>'
            . '<ul><li>Tesliminden sonra ambalaj, bant, mühür veya paket gibi koruyucu unsurları açılmış olan; iadesi sağlık ve hijyen açısından uygun olmayan ürünler (akü elektroliti, antifriz, fren hidroliği, sprey ve kimyasal ürünler dâhil),</li>'
            . '<li>Tesliminden sonra başka ürünlerle karışan ve doğası gereği ayrıştırılması mümkün olmayan ürünler,</li>'
            . '<li>Alıcının isteği veya açıkça kişisel ihtiyaçları doğrultusunda hazırlanan, kesilerek veya ölçüye göre üretilen ürünler (kablo, tesisat, özel sipariş parçalar),</li>'
            . '<li>Çabuk bozulabilen veya son kullanma tarihi geçme ihtimali olan ürünler,</li>'
            . '<li>Fiyatı finansal piyasalardaki dalgalanmalara bağlı olarak değişen ve satıcının kontrolünde olmayan ürünler,</li>'
            . '<li>Araca monte edilmiş ve kullanılmış ürünler ile kurulumu yapılmış aküler.</li></ul>'
            . '<p>Cayma hakkı kapsamındaki ürünlerin kutusu, ambalajı, varsa standart aksesuarları ve faturası ile birlikte eksiksiz ve hasarsız iade edilmesi gerekir. Malın değerinin, alıcının kullanım hatasından kaynaklanan sebeplerle azalması hâlinde alıcı bu değişiklikten sorumludur.</p>'
            . '<h3>6. Şikâyet ve uyuşmazlıklar</h3>'
            . '<p>Şikâyetlerinizi ' . e((string)$c['email']) . ' veya ' . e((string)$c['phone']) . ' üzerinden iletebilirsiniz. Uyuşmazlıklarda, Ticaret Bakanlığınca ilan edilen parasal sınırlar çerçevesinde tüketicinin yerleşim yerindeki Tüketici Hakem Heyetleri ve Tüketici Mahkemeleri yetkilidir.</p>'
            . '<h3>7. Onay</h3>'
            . '<p>Alıcı, siparişi onaylamakla bu ön bilgilendirme formunun tamamını okuduğunu, anladığını ve bilgilendirildiğini; ödeme yükümlülüğü altına girdiğini kabul eder. Bu form, sipariş onayının ardından e-posta ile kalıcı veri saklayıcısı aracılığıyla alıcıya gönderilir.</p>';
        break;

    case 'mesafeli-satis':
        $body = '<h3>Madde 1 — Taraflar</h3><p><b>SATICI</b></p>' . seller_table()
            . '<p><b>ALICI</b></p>' . ($o ? buyer_table($o) : '<p>Sipariş formunda beyan edilen ad, soyad, adres ve iletişim bilgilerine sahip tüketici.</p>')
            . '<h3>Madde 2 — Konu</h3><p>İşbu sözleşmenin konusu, ALICI’nın SATICI’ya ait ' . e((string)$c['web']) . ' adresli internet sitesinden elektronik ortamda siparişini verdiği, nitelikleri ve satış fiyatı aşağıda belirtilen ürünlerin satışı ve teslimi ile ilgili olarak 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği hükümleri gereğince tarafların hak ve yükümlülüklerinin belirlenmesidir.</p>'
            . '<h3>Madde 3 — Sözleşme konusu ürün, ödeme ve teslimat</h3>'
            . ($o ? order_legal_table($o) : '<p>Ürünlerin cinsi, türü, miktarı, marka/modeli, satış bedeli ve ödeme şekli sipariş özetinde gösterilmiştir.</p>')
            . '<p>Teslimat, ALICI’nın bildirdiği adrese ' . e((string)$s['carrier']) . ' ile yapılır. Kargo bedeli ' . money_tl((float)$s['fee'])
            . ((float)$s['free_over'] > 0 ? ' olup ' . money_tl((float)$s['free_over']) . ' ve üzeri siparişlerde SATICI tarafından karşılanır' : '') . '.</p>'
            . '<h3>Madde 4 — Ön bilgilendirme ve kabul</h3>'
            . '<p>ALICI; satıcının isim, unvan, açık adres, telefon ve diğer erişim bilgileri, satışa konu malın temel nitelikleri, vergiler dâhil satış fiyatı, ödeme ve teslimat bilgileri ile cayma hakkı ve bu hakkın kullanım şekline ilişkin ön bilgileri okuyup bilgi sahibi olduğunu ve elektronik ortamda gerekli teyidi verdiğini kabul ve beyan eder.</p>'
            . '<h3>Madde 5 — SATICI’nın yükümlülükleri</h3>'
            . '<ul><li>SATICI, sözleşme konusu ürünü sağlam, eksiksiz, siparişte belirtilen niteliklere uygun ve varsa garanti belgesi ve kullanım kılavuzu ile teslim etmekle yükümlüdür.</li>'
            . '<li>Sözleşme konusu ürün, ALICI’dan başka bir kişiye teslim edilecek ise, teslim edilecek kişinin teslimatı kabul etmemesinden SATICI sorumlu tutulamaz.</li>'
            . '<li>SATICI, siparişin kendisine ulaşmasından itibaren en geç <b>30 gün</b> içinde edimini yerine getirir. Bu sürenin aşılacağının anlaşılması hâlinde ALICI bilgilendirilir ve ALICI siparişi iptal edebilir; bu durumda tüm ödemeler 14 gün içinde iade edilir.</li>'
            . '<li>Ürünün stokta bulunmaması veya temin edilememesi hâlinde SATICI, durumu 3 gün içinde ALICI’ya bildirir ve ödenen bedeli 14 gün içinde iade eder.</li></ul>'
            . '<h3>Madde 6 — ALICI’nın yükümlülükleri</h3>'
            . '<ul><li>ALICI, sipariş formunda verdiği bilgilerin doğru ve eksiksiz olduğunu kabul eder. Hatalı adres veya iletişim bilgisi nedeniyle yapılamayan teslimatlardan SATICI sorumlu değildir.</li>'
            . '<li>ALICI, teslim sırasında paketi kontrol eder; hasar hâlinde kargo görevlisine tutanak tutturur ve ürünü teslim almaz.</li>'
            . '<li>Havale/EFT ile ödemelerde ALICI, açıklama kısmına sipariş numarasını yazar.</li>'
            . '<li>ALICI, kapıda ödeme seçeneğinde ödemeyi teslim anında eksiksiz yapmakla yükümlüdür.</li></ul>'
            . '<h3>Madde 7 — Cayma hakkı</h3>'
            . '<p>ALICI, malın kendisine veya gösterdiği kişiye teslim tarihinden itibaren <b>' . $days . ' gün</b> içinde cayma hakkına sahiptir. Cayma hakkının kullanımı, usulü ve istisnaları <a href="?s=iade">İptal, İade ve Cayma Hakkı</a> ile <a href="?s=on-bilgilendirme">Ön Bilgilendirme Formu</a> metinlerinde ayrıntılı olarak düzenlenmiştir ve işbu sözleşmenin ayrılmaz parçasıdır.</p>'
            . '<h3>Madde 8 — Temerrüt ve hukuki sonuçlar</h3>'
            . '<p>ALICI, ödeme işlemlerini kredi kartı/banka havalesi ile yaptığı durumlarda temerrüde düşmesi hâlinde, kart sahibi banka ile arasındaki sözleşme çerçevesinde faiz ödeyeceğini ve bankaya karşı sorumlu olacağını kabul eder.</p>'
            . '<h3>Madde 9 — Yetkili mahkeme</h3>'
            . '<p>İşbu sözleşmeden doğan uyuşmazlıklarda, Ticaret Bakanlığınca ilan edilen parasal sınırlar dâhilinde ALICI’nın veya SATICI’nın yerleşim yerindeki Tüketici Hakem Heyetleri, bu sınırın üzerindeki uyuşmazlıklarda Tüketici Mahkemeleri yetkilidir.</p>'
            . '<h3>Madde 10 — Yürürlük</h3>'
            . '<p>ALICI, site üzerinden verdiği siparişe ait ödemeyi gerçekleştirdiğinde / siparişi onayladığında işbu sözleşmenin tüm koşullarını kabul etmiş sayılır. Sözleşme, sipariş onayı ile kurulur ve bir örneği ALICI’nın e-posta adresine gönderilir.</p>'
            . ($o ? '<p class="muted">Bu sözleşme, ' . e($o['no']) . ' numaralı sipariş için ' . e(date('d.m.Y H:i', strtotime($o['created']))) . ' tarihinde elektronik ortamda kurulmuştur.</p>' : '');
        break;

    case 'iade':
        $body = '<h3>Cayma hakkı</h3>'
            . '<p>Mesafeli Sözleşmeler Yönetmeliği uyarınca, satın aldığınız ürünü teslim aldığınız tarihten itibaren <b>' . $days . ' gün</b> içinde, gerekçe göstermeksizin ve cezai şart ödemeksizin iade edebilirsiniz.</p>'
            . '<h3>Nasıl iade edilir?</h3>'
            . '<ol><li>' . e((string)$c['email']) . ' adresine sipariş numaranız, iade etmek istediğiniz ürün ve iletişim bilgilerinizle bir e-posta gönderin; dilerseniz ' . e((string)$c['phone']) . ' numaralı telefondan da bildirebilirsiniz.</li>'
            . '<li>Ürünü faturası, kutusu, ambalajı ve varsa standart aksesuarları ile birlikte eksiksiz hazırlayın.</li>'
            . '<li>Gönderiyi anlaşmalı kargo firmamız <b>' . e((string)$s['carrier']) . '</b> ile, tarafımızca bildirilecek iade kodu üzerinden gönderin. Anlaşmalı kargo ile yapılan iadelerde kargo bedelini biz karşılarız.</li>'
            . '<li>Ürün tarafımıza ulaştıktan sonra incelenir; cayma bildiriminizin bize ulaşmasından itibaren <b>14 gün</b> içinde ödemeniz iade edilir.</li></ol>'
            . '<h3>Cayma hakkının kullanılamadığı ürünler</h3>'
            . '<p>Yönetmeliğin 15. maddesi gereği aşağıdaki ürünlerde cayma hakkı kullanılamaz:</p>'
            . '<ul><li>Ambalajı, bandı, mührü açılmış; iadesi sağlık ve hijyen açısından uygun olmayan kimyasal ürünler (antifriz, fren hidroliği, sprey, yapıştırıcı, akü elektroliti vb.),</li>'
            . '<li>Araca monte edilmiş, kullanılmış veya kurulumu yapılmış ürünler ve aküler,</li>'
            . '<li>Ölçüye göre kesilerek hazırlanan kablo, tesisat ve özel sipariş parçalar,</li>'
            . '<li>Çabuk bozulabilen veya son kullanma tarihi geçebilecek ürünler.</li></ul>'
            . '<p>Bu ürünlerde ayıplı mal hükümleri saklıdır: ürün arızalı veya ayıplı ise 6502 sayılı Kanun kapsamındaki seçimlik haklarınızı (ücretsiz onarım, ayıpsız misli ile değişim, bedel indirimi, sözleşmeden dönme) kullanabilirsiniz.</p>'
            . '<h3>Sipariş iptali</h3>'
            . '<p>Kargoya verilmemiş siparişlerinizi ücretsiz iptal edebilirsiniz. Ödemesi alınmış iptallerde bedel, iptal tarihinden itibaren 14 gün içinde aynı ödeme yöntemiyle iade edilir.</p>'
            . '<h3>Hasarlı teslimat</h3>'
            . '<p>Kargo paketi hasarlı ise ürünü teslim almayın ve kargo görevlisine tutanak tutturun. Tutanaklı iadelerde ürün tarafımıza ulaştığında yenisi ücretsiz gönderilir.</p>'
            . '<h3>Cayma bildirimi örneği</h3>'
            . '<blockquote>Kime: ' . e($seller !== '' ? $seller : (string)$c['brand']) . ' — ' . e((string)$c['email']) . '<br>'
            . '… tarihli sipariş (no: …) ile satın aldığım … ürününe ilişkin sözleşmeden cayıyorum.<br>'
            . 'Sipariş tarihi / teslim tarihi: …<br>Ad, soyad ve adres: …<br>IBAN (iade için): …<br>Tarih ve imza: …</blockquote>';
        break;

    case 'teslimat':
        $body = '<p>Siparişleriniz ' . e((string)$s['carrier']) . ' ile Türkiye’nin her yerine gönderilir. Kepez / Antalya’daki dükkânımızdan ücretsiz teslim alma seçeneği de sunulmaktadır.</p>'
            . shipping_table()
            . '<h3>Kargoya veriliş ve teslim süresi</h3>'
            . '<p>' . e((string)$s['cutoff']) . ' Tahmini teslim süresi ' . e((string)$s['eta']) . '’dür. Yasal azami teslim süresi, siparişin kurulmasından itibaren 30 gündür. '
            . 'Resmî tatiller, olumsuz hava koşulları ve kargo firmasından kaynaklanan gecikmeler bu sürelere dâhil değildir.</p>'
            . '<h3>Ağır ve tehlikeli ürünler</h3>'
            . '<p>' . e((string)$s['bulky_note']) . ' Akü, yanıcı/kimyasal sıvılar ve basınçlı spreyler, kargo firmalarının taşıma kurallarına tabidir; bazı ürünler yalnızca mağazadan teslim edilebilir.</p>'
            . '<h3>Teslim sırasında dikkat edilecekler</h3>'
            . '<ul><li>Paketi kargo görevlisinin yanında kontrol edin.</li><li>Hasar varsa ürünü teslim almayın, tutanak tutturun ve bizi arayın.</li>'
            . '<li>Adreste bulunulmaması hâlinde kargo firması şubeye yönlendirme yapar; şubede bekleme süresi dolan gönderiler tarafımıza iade edilir.</li></ul>'
            . '<h3>Montaj</h3><p>Akü değişimi, montaj ve oto elektrik işlemleri yalnızca Kepez / Antalya’daki atölyemizde yapılmaktadır; adrese montaj hizmeti verilmemektedir.</p>';
        break;

    case 'garanti':
        $body = '<p>' . e((string)cfg('legal.warranty')) . '</p>'
            . '<h3>Garanti kapsamı</h3>'
            . '<ul><li>Garanti süresi, malın teslim tarihinden itibaren başlar ve üretici/ithalatçı tarafından belirlenir; mevzuat gereği asgari süre 2 yıldan az olamaz (garanti belgesi ile satılması zorunlu ürünlerde).</li>'
            . '<li>Garanti kapsamındaki arızalarda ücretsiz onarım veya ayıpsız misli ile değişim talep edebilirsiniz.</li>'
            . '<li>Tüketicinin malı tanıtma ve kullanma kılavuzuna aykırı kullanmasından doğan arızalar, aşırı deşarj, yanlış kutup bağlantısı, darbe, su/donma hasarı ve araçtaki şarj sistemi arızasından kaynaklanan akü hasarları garanti dışıdır.</li></ul>'
            . '<h3>Ayıplı mal</h3>'
            . '<p>Malın ayıplı olduğunun anlaşılması hâlinde 6502 sayılı Kanun’un 11. maddesindeki seçimlik haklardan birini kullanabilirsiniz: sözleşmeden dönme, bedel indirimi, ücretsiz onarım veya ayıpsız misli ile değişim. Teslim tarihinden itibaren 6 ay içinde ortaya çıkan ayıpların teslim anında var olduğu kabul edilir.</p>'
            . '<h3>Satış sonrası hizmet</h3>'
            . '<p>Akü testi, şarj kontrolü ve montaj hizmetlerimizden dükkânımızda ücretsiz yararlanabilirsiniz. Eski aküleriniz lisanslı geri dönüşüm firmalarına teslim edilir (Atık Yönetimi Yönetmeliği).</p>';
        break;

    case 'kvkk':
        $body = '<p class="lead">İşbu aydınlatma metni, 6698 sayılı Kişisel Verilerin Korunması Kanunu’nun (“KVKK”) 10. maddesi ile Aydınlatma Yükümlülüğünün Yerine Getirilmesinde Uyulacak Usul ve Esaslar Hakkında Tebliğ uyarınca, veri sorumlusu sıfatıyla ' . lv($seller, 'Ticaret unvanı girilmeli') . ' tarafından hazırlanmıştır.</p>'
            . '<h3>1. Veri sorumlusu</h3>' . seller_table()
            . '<h3>2. İşlenen kişisel veriler</h3>'
            . '<table class="ltable"><tbody>'
            . '<tr><th>Kimlik</th><td>Ad, soyad; kurumsal siparişlerde firma unvanı, vergi dairesi ve numarası</td></tr>'
            . '<tr><th>İletişim</th><td>Telefon, e-posta, teslimat ve fatura adresi</td></tr>'
            . '<tr><th>Müşteri işlem</th><td>Sipariş ve iade kayıtları, sipariş notu, talep ve şikâyet kayıtları</td></tr>'
            . '<tr><th>Finans</th><td>Havale/EFT dekont bilgisi, iade için IBAN (ödeme kartı bilgileri tarafımızca saklanmaz)</td></tr>'
            . '<tr><th>İşlem güvenliği</th><td>IP adresi, tarayıcı bilgisi, işlem zaman damgası, onay kayıtları (log)</td></tr>'
            . '<tr><th>Pazarlama</th><td>Bülten aboneliği ve ticari elektronik ileti onayı (yalnızca açık rıza verilmişse)</td></tr>'
            . '<tr><th>Ürün yorumları</th><td>Yazmayı seçerseniz: puan, yorum metni, tarih ve yorumun ait olduğu sipariş. Sitede adınız “A*** Y***” biçiminde kısaltılarak yayımlanır.</td></tr>'
            . '<tr><th>Üyelik hesabı</th><td>Üye olmayı seçerseniz: e-posta adresi, şifrenin geri döndürülemez özeti (hash), kayıtlı teslimat adresleri, kayıt ve son giriş tarihleri. Şifreniz düz metin olarak saklanmaz ve tarafımızca görülemez.</td></tr>'
            . '</tbody></table>'
            . '<h3>3. İşleme amaçları</h3>'
            . '<ul><li>Siparişin alınması, sözleşmenin kurulması ve ifası, teslimat ve iade süreçlerinin yürütülmesi,</li>'
            . '<li>Faturalandırma ve muhasebe kayıtlarının tutulması, yasal saklama yükümlülüklerinin yerine getirilmesi,</li>'
            . '<li>Müşteri talep, şikâyet ve garanti süreçlerinin yönetimi,</li>'
            . '<li>Sipariş güvenliğinin sağlanması, hukuki yükümlülüklerin ve ispat yükümlülüğünün yerine getirilmesi,</li>'
            . '<li>Üyelik hesabı oluşturulması hâlinde; siparişlerin görüntülenmesi, adres defterinin saklanması ve hesap güvenliğinin sağlanması,</li>'
            . '<li>Açık rıza verilmesi hâlinde kampanya ve yeni ürün duyurularının iletilmesi.</li></ul>'
            . '<h3>4. Hukuki sebepler</h3>'
            . '<ul><li><b>KVKK m.5/2-c:</b> Sözleşmenin kurulması veya ifası için veri işlemenin zorunlu olması (sipariş, teslimat, iade),</li>'
            . '<li><b>KVKK m.5/2-ç:</b> Veri sorumlusunun hukuki yükümlülüğü (vergi, ticaret ve tüketici mevzuatı),</li>'
            . '<li><b>KVKK m.5/2-e:</b> Hakların tesisi, kullanılması veya korunması,</li>'
            . '<li><b>KVKK m.5/2-f:</b> Meşru menfaat (işlem güvenliği, kayıt tutma),</li>'
            . '<li><b>KVKK m.5/1:</b> Açık rıza (yalnızca ticari elektronik ileti ve zorunlu olmayan çerezler için).</li></ul>'
            . '<h3>5. Aktarım</h3>'
            . '<p>Kişisel verileriniz, yalnızca amaçla sınırlı olarak; kargo ve taşıma şirketlerine (' . e((string)$s['carrier']) . '), mali müşavir/muhasebe hizmeti sağlayıcısına, e-fatura/e-arşiv entegratörüne, internet sitesinin barındırıldığı hizmet sağlayıcıya, bankalara ve talep hâlinde yetkili kamu kurum ve kuruluşlarına KVKK m.8 kapsamında aktarılır. '
            . 'Ana sayfanın iletişim bölümündeki harita Google LLC tarafından sunulur (google.com/maps); harita görüntülendiğinde IP adresiniz yurt dışına aktarılabilir ve bu aktarım KVKK m.9 kapsamında değerlendirilir. Yazı tipleri ve görseller kendi sunucumuzdan yüklenir.</p>'
            . '<h3>6. Toplama yöntemi</h3>'
            . '<p>Veriler; internet sitesindeki sipariş, üyelik ve abonelik formları, e-posta, telefon ve WhatsApp üzerinden, otomatik ve kısmen otomatik yollarla toplanır. Üyelik isteğe bağlıdır; üye olmadan da sipariş verebilirsiniz.</p>'
            . '<h3>7. Saklama süreleri</h3>'
            . '<ul><li>Sipariş, fatura ve muhasebe kayıtları: ilgili mevzuat gereği <b>10 yıl</b> (TTK m.82, VUK m.253 asgari 5 yıl),</li>'
            . '<li>Tüketici talep ve şikâyet kayıtları: 3 yıl,</li>'
            . '<li>Ticari elektronik ileti onay kayıtları: onayın geri alınmasından itibaren <b>3 yıl</b> (6563 sayılı Kanun ve Yönetmelik),</li>'
            . '<li>Ürün yorumları: yayında kaldığı sürece, en az <b>1 yıl</b> (Ticari Reklam ve Haksız Ticari Uygulamalar Yönetmeliği m.28/B),</li>'
            . '<li>İşlem güvenliği kayıtları: 2 yıl,</li>'
            . '<li>Üyelik hesabı verileri: hesap silinene kadar; hesabınızı <a href="/hesap/?p=veriler">Hesabım → Verilerim</a> sayfasından dilediğiniz zaman kendiniz silebilirsiniz. Hesap silinse de fatura ve sipariş kayıtları yukarıdaki yasal süreler boyunca saklanır,</li>'
            . '<li>Süre dolduğunda veriler silinir, yok edilir veya anonim hâle getirilir.</li></ul>'
            . '<h3>8. Haklarınız (KVKK m.11)</h3>'
            . '<p>Kişisel verilerinizin işlenip işlenmediğini öğrenme; işlenmişse buna ilişkin bilgi talep etme; işlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenme; yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme; eksik veya yanlış işlenmişse düzeltilmesini isteme; silinmesini veya yok edilmesini isteme; düzeltme/silme işlemlerinin aktarıldığı üçüncü kişilere bildirilmesini isteme; münhasıran otomatik sistemlerle analiz edilmesi suretiyle aleyhinize bir sonucun ortaya çıkmasına itiraz etme ve kanuna aykırı işleme sebebiyle zarara uğramanız hâlinde zararın giderilmesini talep etme haklarına sahipsiniz.</p>'
            . '<p>Başvurularınızı, Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ uyarınca <a href="?s=basvuru">KVKK Veri Sahibi Başvuru Formu</a> ile yazılı olarak adresimize, KEP adresimize veya sistemimizde kayıtlı e-posta adresinizden ' . e((string)$c['email']) . ' adresine iletebilirsiniz. Başvurular en geç <b>30 gün</b> içinde ücretsiz olarak sonuçlandırılır; işlemin ayrıca maliyet gerektirmesi hâlinde Kurul tarifesi uygulanır. Başvurunuzun reddi hâlinde Kişisel Verileri Koruma Kurulu’na şikâyette bulunabilirsiniz.</p>'
            . '<p>Üyelik hesabınız varsa, verilerinizin bir kopyasını <a href="/hesap/?p=veriler">Hesabım → Verilerim (KVKK)</a> sayfasından anında indirebilir, hesabınızı aynı sayfadan silebilirsiniz.</p>';
        break;

    case 'basvuru':
        $body = '<p>Bu formu doldurup imzalayarak adresimize elden/iadeli taahhütlü posta ile, noter aracılığıyla ya da sistemimizde kayıtlı e-posta adresinizden ' . e((string)$c['email']) . ' adresine iletebilirsiniz.</p>'
            . '<h3>1. Başvuru sahibi bilgileri</h3>'
            . '<table class="ltable"><tbody>'
            . '<tr><th>Ad, soyad</th><td>…</td></tr><tr><th>T.C. kimlik / pasaport no</th><td>…</td></tr>'
            . '<tr><th>Tebligata esas adres</th><td>…</td></tr><tr><th>Telefon</th><td>…</td></tr>'
            . '<tr><th>E-posta</th><td>…</td></tr>'
            . '<tr><th>İlişki</th><td>□ Müşteri □ Ziyaretçi □ Eski müşteri □ Diğer: …</td></tr>'
            . '</tbody></table>'
            . '<h3>2. Talep konusu</h3>'
            . '<p>Aşağıdaki KVKK m.11 haklarından talebinizi işaretleyin ve açıklayın:</p>'
            . '<ul><li>□ Kişisel verilerimin işlenip işlenmediğini öğrenmek istiyorum.</li>'
            . '<li>□ İşlenmişse buna ilişkin bilgi talep ediyorum.</li>'
            . '<li>□ İşlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenmek istiyorum.</li>'
            . '<li>□ Yurt içinde / yurt dışında aktarıldığı üçüncü kişileri bilmek istiyorum.</li>'
            . '<li>□ Eksik / yanlış işlenen verilerimin düzeltilmesini istiyorum.</li>'
            . '<li>□ Verilerimin silinmesini / yok edilmesini istiyorum.</li>'
            . '<li>□ Yapılan işlemlerin aktarıldığı üçüncü kişilere bildirilmesini istiyorum.</li>'
            . '<li>□ Otomatik sistemlerle analiz sonucu aleyhime çıkan sonuca itiraz ediyorum.</li>'
            . '<li>□ Kanuna aykırı işleme nedeniyle uğradığım zararın giderilmesini talep ediyorum.</li></ul>'
            . '<p>Açıklama: ……………………………………………………………………………………</p>'
            . '<h3>3. Yanıt yöntemi</h3><p>□ Adresime posta ile □ E-posta adresime □ Elden teslim (vekâletname gerekir)</p>'
            . '<p>Beyan: Yukarıdaki bilgilerin doğru ve güncel olduğunu, başvurumun değerlendirilmesi için gereken kişisel verilerin işlenmesine muvafakat ettiğimi beyan ederim.</p>'
            . '<p>Tarih: …… / …… / ………… &nbsp;&nbsp; Ad, soyad ve imza: ……………………………</p>';
        break;

    case 'acik-riza':
        $body = '<h3>Ticari elektronik ileti onayı</h3>'
            . '<p>6563 sayılı Elektronik Ticaretin Düzenlenmesi Hakkında Kanun ve Ticari İletişim ve Ticari Elektronik İletiler Hakkında Yönetmelik uyarınca, kampanya, indirim ve yeni ürün duyurularını içeren ticari elektronik iletiler yalnızca <b>önceden onay vermiş</b> alıcılara gönderilir.</p>'
            . '<ul><li>Onayınız, bülten formunda veya sipariş sırasında ayrı bir kutucuğu işaretlemenizle alınır; kutucuk önceden işaretli gelmez.</li>'
            . '<li>Onay kaydınız (tarih, saat, IP adresi, onay metni) ispat yükümlülüğü gereği saklanır ve İleti Yönetim Sistemi’ne (İYS) yüklenir.</li>'
            . '<li>Onayı dilediğiniz zaman, iletinin içindeki bağlantıdan, ' . e((string)$c['email']) . ' adresine e-posta göndererek veya <b>iys.org.tr</b> üzerinden ücretsiz olarak geri alabilirsiniz. Ret talebiniz 3 iş günü içinde işleme alınır.</li>'
            . '<li>Mevcut bir mal veya hizmet ilişkisine dair bilgilendirmeler (sipariş onayı, kargo bildirimi, iade süreci) ticari elektronik ileti sayılmaz ve onay gerektirmez.</li></ul>'
            . '<h3>Açık rıza metni</h3>'
            . '<blockquote>' . lv($seller, 'Ticaret unvanı girilmeli') . ' tarafından, kampanya ve yeni ürün duyurularının tarafıma e-posta ve/veya SMS ile gönderilmesi amacıyla ad, soyad, e-posta adresi ve telefon numarama ilişkin kişisel verilerimin işlenmesine ve bu amaçla ileti gönderimi için hizmet alınan tedarikçilere aktarılmasına; KVKK Aydınlatma Metni’ni okuduğumu beyan ederek <b>açık rıza</b> veriyorum.</blockquote>'
            . '<p class="muted">Açık rıza vermemeniz, siparişinizin alınmasına veya hizmetlerimizden yararlanmanıza engel değildir.</p>';
        break;

    case 'gizlilik':
        $body = '<p>' . lv($seller, 'Ticaret unvanı girilmeli') . ' olarak, internet sitemizi ziyaret eden ve sipariş veren kullanıcıların gizliliğine önem veriyoruz. Bu politika, hangi verileri hangi amaçla topladığımızı ve nasıl koruduğumuzu açıklar. Kişisel verilerin işlenmesine ilişkin ayrıntılı bilgi için <a href="?s=kvkk">KVKK Aydınlatma Metni</a>’ni inceleyiniz.</p>'
            . '<h3>Hangi verileri topluyoruz?</h3>'
            . '<ul><li><b>Sipariş verileri:</b> ad soyad, telefon, e-posta, teslimat ve fatura adresi, sipariş içeriği.</li>'
            . '<li><b>Teknik veriler:</b> IP adresi, tarayıcı ve cihaz bilgisi, işlem zamanı (güvenlik ve kötüye kullanımın önlenmesi amacıyla).</li>'
            . '<li><b>Tarayıcı depolaması:</b> sepetiniz, dil ve tema tercihiniz cihazınızın yerel deposunda (localStorage) tutulur; bu veriler sunucularımıza gönderilmez, siparişi tamamladığınızda yalnızca sipariş içeriği iletilir.</li>'
            . '<li><b>Üyelik hesabı (isteğe bağlı):</b> üye olmayı seçerseniz e-posta adresiniz, şifrenizin geri döndürülemez özeti, kayıtlı adresleriniz ve giriş tarihleriniz saklanır. Üye olmadan da sipariş verebilirsiniz.</li></ul>'
            . '<h3>Ödeme güvenliği</h3>'
            . '<p>Kart bilgileriniz (kart numarası, son kullanma tarihi, CVV) <b>hiçbir aşamada sitemize girilmez ve saklanmaz</b>. Kart ile ödeme seçildiğinde, bankanın 3D Secure ile korunan ortak ödeme sayfasına yönlendirilirsiniz; kart bilgileri yalnızca banka ve kart kuruluşu arasında işlenir. Bize yalnızca işlemin başarılı olup olmadığı, banka işlem/onay numarası ve tutar bilgisi döner. Havale/EFT ile ödemelerde yalnızca ödemenin doğrulanması için gerekli bilgiler işlenir; kapıda ödeme tahsilatı kargo firması tarafından yapılır.</p>'
            . '<h3>Veri güvenliği</h3>'
            . '<ul><li>Site trafiği SSL/TLS ile şifrelenir.</li><li>Yönetim paneline erişim şifre ile korunur, hatalı giriş denemeleri sınırlandırılır.</li>'
            . '<li>Sipariş ve abone kayıtlarına yalnızca yetkili personel erişir.</li>'
            . '<li>Üyelik şifreleri endüstri standardı tek yönlü algoritma (bcrypt) ile saklanır; düz metin olarak tutulmaz, personel tarafından görülemez ve şifre sıfırlama yalnızca kayıtlı e-posta adresine gönderilen, 2 saat geçerli tek kullanımlık bağlantı ile yapılır.</li>'
            . '<li>Veriler düzenli olarak yedeklenir ve saklama süresi dolanlar imha edilir.</li></ul>'
            . '<h3>Üçüncü taraflar</h3>'
            . '<p>Teslimat için kargo firması, muhasebe için mali müşavir ve site barındırma için hosting sağlayıcısı ile veri paylaşımı yapılır. Bu taraflar verileri yalnızca kendilerine verilen talimat doğrultusunda işler.</p>'
            . '<h3>Çocukların gizliliği</h3><p>Sitemiz 18 yaşından küçüklere yönelik değildir; bilerek çocuklara ait veri toplamayız.</p>'
            . '<h3>Değişiklikler</h3><p>Bu politika güncellendiğinde yayım tarihi değiştirilir. Son güncelleme: ' . e(legal_updated()) . '.</p>';
        break;

    case 'cerez':
        $body = '<p>Bu politika, Kişisel Verileri Koruma Kurumu’nun Çerez Uygulamaları Hakkında Rehberi dikkate alınarak hazırlanmıştır.</p>'
            . '<h3>Çerez nedir?</h3><p>Çerezler, ziyaret ettiğiniz siteler tarafından cihazınıza kaydedilen küçük metin dosyalarıdır. Sitemiz ayrıca tarayıcınızın yerel deposunu (localStorage) kullanır.</p>'
            . '<h3>Kullandığımız çerez ve depolama türleri</h3>'
            . '<table class="ltable"><thead><tr><th>Ad</th><th>Tür</th><th>Amaç</th><th>Süre</th></tr></thead><tbody>'
            . '<tr><td>yildiz-cart</td><td>Zorunlu (localStorage)</td><td>Sepetinizdeki ürünleri saklar</td><td>Siz silene kadar</td></tr>'
            . '<tr><td>yildiz-lang</td><td>İşlevsel (localStorage + çerez)</td><td>Dil tercihinizi (TR/EN) hatırlar; ürün sayfasının doğru dilde açılması için aynı tercih çerez olarak da saklanır</td><td>12 ay</td></tr>'
            . '<tr><td>yom_consent</td><td>Zorunlu</td><td>Çerez tercihlerinizi saklar</td><td>12 ay</td></tr>'
            . '<tr><td>yom-theme</td><td>İşlevsel (localStorage)</td><td>Açık / koyu tema tercihinizi hatırlar</td><td>Siz silene kadar</td></tr>'
            . '<tr><td>yom_shop</td><td>Zorunlu (oturum)</td><td>Sipariş adımları ve üyelik girişi; yalnızca sipariş verirken veya üye girişi yaptığınızda oluşturulur</td><td>Tarayıcı kapanana kadar</td></tr>'
            . '<tr><td>yoe_admin</td><td>Zorunlu (oturum)</td><td>Yönetim paneli oturumu (yalnızca site sahibi)</td><td>Oturum süresi</td></tr>'
            . '<tr><td>Google Haritalar</td><td>Üçüncü taraf</td><td>İletişim bölümündeki harita; görüntülendiğinde IP adresiniz Google sunucularına iletilir</td><td>Google tarafından belirlenir</td></tr>'
            . '</tbody></table>'
            . '<p>Sitemizde reklam veya profilleme amaçlı izleme çerezi, piksel ya da üçüncü taraf analitik aracı kullanılmamaktadır. Böyle bir araç eklenirse bu politika güncellenir ve açık rızanız alınır.</p>'
            . '<h3>Tercihlerinizi nasıl yönetirsiniz?</h3>'
            . '<p>Zorunlu olmayan çerezler ancak onayınızla çalışır. Onayınızı sitenin alt kısmındaki <b>Çerez tercihleri</b> bağlantısından dilediğiniz zaman değiştirebilir, tarayıcı ayarlarınızdan çerezleri silebilir veya engelleyebilirsiniz. Zorunlu çerezleri engellemeniz hâlinde sepet gibi temel işlevler çalışmayabilir.</p>';
        break;

    case 'kullanim':
        $body = '<h3>1. Kapsam</h3><p>Bu internet sitesini kullanarak aşağıdaki koşulları kabul etmiş sayılırsınız. Site, ' . lv($seller, 'Ticaret unvanı girilmeli') . ' tarafından işletilmektedir.</p>'
            . '<h3>2. Fikrî mülkiyet</h3><p>Sitedeki metin, görsel, logo ve tasarımların tüm hakları saklıdır; izinsiz kopyalanamaz ve ticari amaçla kullanılamaz. Ürün marka ve logoları ilgili hak sahiplerine aittir.</p>'
            . '<h3>3. Ürün bilgileri ve fiyatlar</h3><p>Ürün görselleri temsilidir; ambalaj ve içerik üretici tarafından değiştirilebilir. Fiyatlar KDV dâhil olup güncelleme ve maddi hata hâlleri saklıdır. Stok hatası veya bariz fiyat hatası durumunda sipariş iptal edilerek ödeme iade edilir.</p>'
            . '<h3>4. Kullanım kuralları</h3><p>Siteye zarar verecek, otomatik veri toplayan ya da güvenliği tehdit eden kullanım yasaktır. Oto elektrik ve kimyasal ürünler, üretici talimatlarına uygun şekilde kullanılmalıdır; hatalı kullanımdan doğan zararlardan işletmemiz sorumlu değildir.</p>'
            . '<h3>5. Üyelik hesabı</h3>'
            . '<p>Üyelik ücretsiz ve isteğe bağlıdır; üye olmadan da sipariş verebilirsiniz. Üye olurken verdiğiniz bilgilerin doğru ve güncel olmasından siz sorumlusunuz. '
            . 'Şifrenizin gizliliğini korumak size aittir; şifreniz en az 8 karakter olmalı ve başka sitelerde kullandığınız bir şifre olmamalıdır. '
            . 'Hesabınızın izinsiz kullanıldığını düşünüyorsanız derhal şifrenizi değiştirin ve bize bildirin. '
            . 'Sahte bilgiyle açılan, başkası adına kullanılan veya sistemi kötüye kullanan hesaplar askıya alınabilir ya da silinebilir. '
            . 'Hesabınızı dilediğiniz zaman <a href="/hesap/?p=veriler">Hesabım → Verilerim</a> sayfasından kendiniz silebilirsiniz; '
            . 'hesabın silinmesi, tamamlanmış siparişlerinize ilişkin yasal kayıtları ortadan kaldırmaz.</p>'
            . '<h3>6. Bağlantılar</h3><p>Site, üçüncü taraf sitelere bağlantı içerebilir; bu sitelerin içeriğinden sorumlu değiliz.</p>'
            . '<h3>7. Uygulanacak hukuk</h3><p>Bu koşullara Türk hukuku uygulanır. Uyuşmazlıklarda Tüketici Hakem Heyetleri ve Tüketici Mahkemeleri yetkilidir.</p>';
        break;

    default:
        $body = '<p>Belge bulunamadı.</p>';
    }

    return ['title' => $title, 'html' => $body . $x];
}
