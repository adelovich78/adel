<?php
// Arama motorları ve yapay zekâ asistanları: kalıcı adresler, kategori / marka
// dizini, kategori metinleri ve yapılandırılmış veri (schema.org).
defined('YOM_LIB') || exit;

/** Kategori ya da marka sayfası açılması için gereken en az ürün sayısı. */
const SEO_EN_AZ = 3;

/** Adres parçası. slugify() ürün kodlarında kullanıldığı için değiştirilmez; büyük İ burada düzeltilir. */
function seo_slug(string $s): string
{
    return slugify(strtr($s, ['İ' => 'i', 'I' => 'i']));
}

function urun_url(string $id, bool $en = false): string { return '/urun/' . rawurlencode($id) . ($en ? '?lang=en' : ''); }
function kategori_url(string $k, string $a = '', bool $en = false): string { return '/kategori/' . $k . ($a !== '' ? '/' . $a : '') . ($en ? '?lang=en' : ''); }
function marka_url(string $m, bool $en = false): string { return '/marka/' . $m . ($en ? '?lang=en' : ''); }

/** Sitede görünen ürünler. */
function acik_urunler(): array
{
    static $l = null;
    if ($l !== null) return $l;
    $gizle = (bool)cfg('store.hide_out_of_stock', false);
    return $l = array_values(array_filter(load_products(),
        static fn(array $p): bool => $p['active'] && !($gizle && stock_state($p) === STOCK_OUT)));
}

/** [adres => ['tr','en','urun' => [...], 'alt' => [adres => ['tr','en','urun']]]] — sıra paneldeki gibi. */
function kategori_dizini(): array
{
    static $d = null;
    if ($d !== null) return $d;
    $d = [];
    foreach (load_categories(load_products()) as $c) {
        $alt = [];
        foreach ($c['subs'] as $s) $alt[seo_slug($s['tr'])] = ['tr' => $s['tr'], 'en' => $s['en'] ?: $s['tr'], 'urun' => []];
        $d[seo_slug($c['tr'])] = ['tr' => $c['tr'], 'en' => $c['en'] ?: $c['tr'], 'urun' => [], 'alt' => $alt];
    }
    foreach (acik_urunler() as $p) {
        if ($p['cat']['tr'] === '') continue;
        $k = seo_slug($p['cat']['tr']);
        $d[$k] ??= ['tr' => $p['cat']['tr'], 'en' => $p['cat']['en'] ?: $p['cat']['tr'], 'urun' => [], 'alt' => []];
        $d[$k]['urun'][] = $p;
        if ($p['sub']['tr'] === '') continue;
        $a = seo_slug($p['sub']['tr']);
        $d[$k]['alt'][$a] ??= ['tr' => $p['sub']['tr'], 'en' => $p['sub']['en'] ?: $p['sub']['tr'], 'urun' => []];
        $d[$k]['alt'][$a]['urun'][] = $p;
    }
    $d = array_filter($d, static fn(array $c): bool => $c['urun'] !== []);
    foreach ($d as &$c) {
        // Tek alt kategorisi olan ya da birkaç ürünlük gruplar ayrı sayfa olmaz: içerik yinelenirdi.
        $n = count($c['urun']);
        $c['alt'] = array_filter($c['alt'], static fn(array $a): bool => count($a['urun']) >= SEO_EN_AZ && count($a['urun']) < $n);
    }
    unset($c);
    return $d;
}

/** [adres => ['ad', 'urun' => [...]]] — çok ürünlü marka önce. */
function marka_dizini(): array
{
    static $d = null;
    if ($d !== null) return $d;
    $d = [];
    foreach (acik_urunler() as $p) {
        $m = trim($p['brand']);
        if ($m === '' || seo_slug($m) === 'universal') continue;
        $d[seo_slug($m)]['yazim'][$m] = ($d[seo_slug($m)]['yazim'][$m] ?? 0) + 1;
        $d[seo_slug($m)]['urun'][] = $p;
    }
    $d = array_filter($d, static fn(array $b): bool => count($b['urun']) >= SEO_EN_AZ);
    foreach ($d as &$b) { arsort($b['yazim']); $b = ['ad' => (string)array_key_first($b['yazim']), 'urun' => $b['urun']]; }
    unset($b);
    uasort($d, static fn(array $a, array $b): int => count($b['urun']) <=> count($a['urun']) ?: strcasecmp($a['ad'], $b['ad']));
    return $d;
}

/** Fiyatı girilmiş ürünlerin [en düşük, en yüksek] fiyatı; aküde eski akü verilince geçerli olan. */
function fiyat_araligi(array $urunler): ?array
{
    $f = [];
    foreach ($urunler as $p) if (satilabilir($p)) $f[] = pricing($p)['final'] - depozito($p);
    return $f ? [min($f), max($f)] : null;
}

/** Metni kelime ortasından kesmeden kısaltır. */
function kisalt(string $s, int $n): string
{
    $s = trim((string)preg_replace('/\s+/u', ' ', strip_tags($s)));
    if (mb_strlen($s) <= $n) return $s;
    $s = mb_substr($s, 0, $n - 1);
    $b = mb_strrpos($s, ' ');
    return rtrim($b ? mb_substr($s, 0, $b) : $s, " ,;:.–-") . '…';
}

/** Kategori sayfalarının tanıtım metni: [Türkçe, İngilizce]. Listede olmayan kategori metinsiz açılır. */
const KATEGORI_METNI = [
    'aku' => ['Binek araç, Start-Stop (EFB) ve ticari araç aküleri. Amper değeri (Ah), marş akımı (A) ve kutup yönü aracınıza uymalıdır; emin değilseniz akü bulucuyu kullanın ya da eski akünüzün fotoğrafını gönderin. Akü testi dükkânımızda ücretsizdir, montaj Kepez’de yapılır.',
        'Batteries for cars, Start-Stop (EFB) vehicles and commercial vehicles. Capacity (Ah), cranking current (A) and terminal side must match your car; if you are unsure, use the battery finder or send us a photo of your old battery. Battery testing is free at our shop and fitting is done in Kepez.'],
    'aku-sarj-takviye' => ['Akü boşaldığında aracı başka bir araçtan çalıştırmak için takviye kabloları ve akü maşaları. Kablonun kalınlığı ve boyu, aracın motor hacmine göre seçilir.',
        'Jump leads and battery clamps for starting a car from another vehicle when the battery is flat. Choose cable thickness and length to suit the engine size.'],
    'alternator-mars' => ['Marş otomatiği, alternatör regülatörü (konjektör) ve marş motoru parçaları. Parçayı araç modeline göre değil, üzerindeki koda göre seçin; kodu bize yazarsanız uygunluğunu birlikte kontrol ederiz.',
        'Starter solenoids, alternator regulators and starter motor parts. Choose by the code printed on the part rather than by car model; send us the code and we will check the fit with you.'],
    'ampul-lamba' => ['H1, H4, H7 far ampulleri, sinyal ve stop ampulleri ile xenon (HID) ampuller. Doğru ampul için duy tipi (H7 gibi), voltaj (12V / 24V) ve watt değeri eski ampulünüzle aynı olmalıdır.',
        'H1, H4 and H7 headlight bulbs, indicator and brake light bulbs, and xenon (HID) bulbs. The base type (such as H7), voltage (12V / 24V) and wattage must match your old bulb.'],
    'antifriz-sogutma' => ['Kırmızı, mavi ve organik (OAT) antifrizler, radyatör kapakları ve radyatör katkıları. Farklı tipte antifrizleri karıştırmayın; aracın kullanım kılavuzunda yazan tipi seçin.',
        'Red, blue and organic (OAT) antifreeze, radiator caps and radiator additives. Do not mix different types of antifreeze; use the type given in the owner’s manual.'],
    'bakim-spreyleri' => ['Kontak temizleyici, pas sökücü, silikon sprey ve motor temizleme spreyleri. Soket ve sigorta kutularında yağ bırakmayan kontak spreyi kullanılır.',
        'Contact cleaner, rust remover, silicone spray and engine cleaner. Use an oil-free contact spray on sockets and fuse boxes.'],
    'boya' => ['Rötuş ve küçük tamiratlar için sprey boyalar. Uygulamadan önce yüzeyi temizleyip kurutun ve görünmeyen bir yerde deneyin.',
        'Spray paints for touch-ups and small repairs. Clean and dry the surface first and test on a hidden spot.'],
    'el-aletleri-ekipman' => ['Elektrik arızası bulmaya ve araç altında çalışmaya yarayan el aletleri: test cihazları, çalışma lambaları ve sehpalar.',
        'Hand tools for finding electrical faults and working under the car: testers, work lights and stands.'],
    'far-stop-lambasi' => ['Sis farları, stop lambaları ve iç aydınlatma lambaları. Sağ / sol taraf ve soket tipi eski lambanızla aynı olmalıdır.',
        'Fog lights, tail lights and interior lights. The side (left / right) and connector type must match your old lamp.'],
    'fren' => ['DOT 3 ve DOT 4 fren hidrolikleri ile balata temizleme spreyleri. Kullanılacak hidrolik tipi, fren haznesinin kapağında yazar.',
        'DOT 3 and DOT 4 brake fluids and brake cleaner sprays. The required fluid type is printed on the brake reservoir cap.'],
    'kablo-soket' => ['Araç elektrik tesisatı için soket, fiş, ısıyla daralan makaron ve izole bantlar.',
        'Connectors, plugs, heat-shrink tubing and insulating tape for car wiring.'],
    'korna' => ['Tek ve çift düdük kornalar, 12V ve 24V. Çift düdüklü kornalarda akım yüksek olduğu için röle ile bağlanması önerilir.',
        'Single and twin-tone horns, 12V and 24V. Twin horns draw more current, so wiring them through a relay is recommended.'],
    'kumanda-kilit' => ['Merkezi kilit setleri, anahtar kumandaları, kontak anahtarları, cam kaldırma düğmeleri ve sinyal kolları. Sipariş vermeden önce soket yapısını ve parça kodunu eskisiyle karşılaştırın.',
        'Central locking kits, key remotes, ignition switches, window switches and indicator stalks. Compare the connector and part code with your old part before ordering.'],
    'lastik-jant' => ['Yolda ve garajda lastik şişirmek için 12V hava kompresörleri ve hava pompaları.',
        '12V air compressors and pumps for inflating tyres on the road or in the garage.'],
    'led-aydinlatma' => ['LED far ampulleri, çalışma lambaları, gündüz farları ve şerit LED’ler. LED far ampulü seçerken duy tipine ve soğutucunun far yuvasına sığmasına dikkat edin.',
        'LED headlight bulbs, work lights, daytime running lights and LED strips. When choosing LED headlight bulbs check the base type and that the heat sink fits inside the headlight.'],
    'motor-bakim-katkilar' => ['Enjektör temizleyiciler, motor yağı katkıları ve yağ eksiltme önleyiciler. Benzinli ve dizel motorların katkıları farklıdır.',
        'Injector cleaners, engine oil additives and oil stop-leak products. Petrol and diesel engines use different additives.'],
    'motor-mekanik-parcalar' => ['Kayış gergileri, kanallı kayışlar, alternatör kasnakları ve yakıt pompaları. Parça kodu ve ölçü, eski parçayla karşılaştırılarak seçilir.',
        'Belt tensioners, ribbed belts, alternator pulleys and fuel pumps. Choose by comparing the part code and dimensions with your old part.'],
    'motor-yagi' => ['Tam sentetik, yarı sentetik ve mineral motor yağları; 5W-30, 10W-40, 20W-50 gibi viskoziteler. Doğru viskozite ve üretici onayı aracın kullanım kılavuzunda yazar.',
        'Fully synthetic, semi-synthetic and mineral engine oils in grades such as 5W-30, 10W-40 and 20W-50. The right grade and manufacturer approval are given in the owner’s manual.'],
    'motosiklet' => ['Motosiklet ve scooter aküleri. Kasa kodu (YTX5L-BS, YTX7A-BS gibi) ve kutup yönü eski akünüzle aynı olmalıdır.',
        'Motorcycle and scooter batteries. The case code (such as YTX5L-BS or YTX7A-BS) and terminal side must match your old battery.'],
    'sensorler' => ['Radyatör fan müşürleri ve park sensörleri. Müşürde sıcaklık değeri, diş ölçüsü ve fiş sayısı eskisiyle aynı olmalıdır.',
        'Radiator fan switches and parking sensors. For fan switches the temperature rating, thread size and number of pins must match the old part.'],
    'sigorta-role' => ['Mini, midi ve maxi sigortalar, 12V / 24V röleler ve sinyal flaşörleri. Sigortayı her zaman aynı amperde bir sigortayla değiştirin; rölede ayak sayısı ve bağlantı şeması uymalıdır.',
        'Mini, midi and maxi fuses, 12V / 24V relays and flasher units. Always replace a fuse with one of the same amperage; for relays the number of pins and wiring diagram must match.'],
    'silecek-cam-suyu' => ['Silecek motorları, cam suyu pompaları, fıskiyeler ve yazlık / kışlık cam suları. Kışın donma noktası düşük, antifrizli cam suyu kullanın.',
        'Wiper motors, washer pumps, jets and summer / winter screen wash. In winter use an antifreeze screen wash.'],
    'silecek-supurgesi' => ['Araca özel muz tipi (flat) ön silecekler ve arka cam silecekleri. Ölçü ve kol bağlantısı araca göre değişir: silecek bulucuda marka, model ve yılı seçerek uyan silecekleri görebilirsiniz.',
        'Vehicle-specific flat front wiper blades and rear wiper blades. Size and arm fitting vary by car: choose make, model and year in the wiper finder to see the blades that fit.'],
    'sivilar-saf-su' => ['Saf su, şanzıman ve direksiyon yağları ile gresler. Direksiyon ve şanzıman yağının tipi aracın kullanım kılavuzunda yazar.',
        'Distilled water, transmission and power steering fluids, and greases. The fluid type is given in the owner’s manual.'],
    'yapistirici-mastik' => ['Poliüretan mastikler, sıvı contalar, silikonlar, epoksiler ve hızlı yapıştırıcılar. Motor çevresinde yüksek ısıya dayanıklı sıvı conta kullanılır.',
        'Polyurethane sealants, gasket makers, silicones, epoxies and instant adhesives. Use a high-temperature gasket maker around the engine.'],
];

/** Vitrindeki "Sık sorulan sorular" bölümünün aynısı (assets/routes-*.js). */
const SSS = [
    ['Kargo ile gönderim yapıyor musunuz?', 'Evet. Mağazadaki ürünleri kargo ile adresinize gönderiyoruz; kargo ücreti sipariş onayında bildirilir. Dilerseniz siparişinizi Kepez\'deki dükkânımızdan da teslim alabilirsiniz. Akü değişimi ve montaj yalnızca dükkânımızda yapılır.'],
    ['Akümün değişmesi gerektiğini nasıl anlarım?', 'Marşın geç basması, farların sönük yanması, panelde akü ışığı ve akünün 4 yaşından büyük olması başlıca işaretlerdir. Dükkânımızda ücretsiz dijital test ile kesin sonucu birkaç dakikada görürsünüz.'],
    ['AGM, EFB ve standart akü arasındaki fark nedir?', 'Standart (SLI) akü Start-Stop olmayan araçlar içindir. EFB, temel Start-Stop sistemleri için güçlendirilmiş aküdür. AGM ise gelişmiş Start-Stop, rejeneratif fren ve yüksek elektrik yükü olan araçlar için gereklidir. Start-Stop\'lu araca standart akü takılmamalıdır.'],
    ['Start-Stop\'lu araçta akü değişimi farklı mı?', 'Evet. Doğru teknoloji (EFB/AGM) seçilmeli ve bazı araçlarda akü değişimi sonrası sisteme tanıtılması gerekir.'],
    ['Adrese gelip akü değiştiriyor musunuz?', 'Hayır, mobil servisimiz yoktur. Akü değişimi ve montajı Kanal, Ahmet Vefik Paşa Cd. 26/A Kepez adresindeki dükkânımızda yapılır. Aracınızla gelmeniz yeterli, randevu gerekmez.'],
    ['Akü testi ücretli mi?', 'Hayır, akü ve şarj sistemi testi ücretsizdir.'],
    ['Eski aküme ne oluyor?', 'Eski aküler yasal mevzuata uygun şekilde geri dönüşüme gönderilir.'],
    ['Elektrikli ve hibrit araçlara akü var mı?', 'Evet, elektrikli ve hibrit araçlardaki 12 V yardımcı aküleri de temin edip dükkânımızda takıyoruz.'],
];

// ---------- Yapılandırılmış veri ----------

function ld_yaz(array $d): string
{
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $d,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
}

/** Sayfa yolu: [[ad, adres], ...] — son basamak bulunulan sayfadır. */
function ld_yol(array $adim): array
{
    $l = [];
    foreach ($adim as $i => [$ad, $url]) {
        $l[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $ad, 'item' => site_url($url)];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $l];
}

/** Cayma hakkı (yasal metindeki koşullar): anlaşmalı kargoyla iade ücretsizdir. */
function ld_iade(bool $iadesiz = false): array
{
    if ($iadesiz) return ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'TR', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted'];
    return [
        '@type' => 'MerchantReturnPolicy',
        'applicableCountry' => 'TR',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays' => (int)cfg('legal.return_days', 14),
        'returnMethod' => ['https://schema.org/ReturnByMail', 'https://schema.org/ReturnInStore'],
        'returnFees' => 'https://schema.org/FreeReturn',
        'merchantReturnLink' => site_url('/yasal/?s=iade'),
    ];
}

/** Türkiye içi kargo: ücret ve süre panel ayarlarından gelir. */
function ld_kargo(float $fiyat, bool $ucretsiz): array
{
    $sinir = (float)cfg('shipping.free_over', 0);
    $d = [
        '@type' => 'OfferShippingDetails',
        'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'TR'],
        'shippingRate' => ['@type' => 'MonetaryAmount', 'currency' => 'TRY',
            'value' => $ucretsiz || ($sinir > 0 && $fiyat >= $sinir) ? 0 : (float)cfg('shipping.fee', 0)],
    ];
    if (preg_match('/(\d+)\s*[–-]\s*(\d+)/u', (string)cfg('shipping.eta'), $m)) {
        $d['deliveryTime'] = ['@type' => 'ShippingDeliveryTime',
            'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => (int)$m[1], 'maxValue' => (int)$m[2], 'unitCode' => 'DAY']];
    }
    return $d;
}

/** Mağaza kaydı. Konum ve eski ad, Google Haritalar'daki kayıtla aynıdır. */
function ld_magaza(): array
{
    $c = cfg('company');
    $tel = preg_replace('/\D/', '', (string)$c['phone']);
    return [
        '@type' => 'AutoPartsStore',
        '@id' => site_url('/#magaza'),
        'name' => (string)$c['brand'],
        'alternateName' => 'Yıldız Oto Elektrik',
        'url' => site_url('/'),
        'description' => 'Kepez / Antalya’da oto elektrik, akü, aydınlatma, silecek ve oto bakım ürünleri mağazası. Türkiye geneline kargo, dükkânda ücretsiz akü testi ve akü montajı.',
        'image' => site_url('/icon-512.png'),
        'logo' => site_url('/icon-512.png'),
        'telephone' => $tel !== '' ? '+90' . ltrim($tel, '0') : null,
        'email' => (string)$c['email'],
        'priceRange' => '₺₺',
        'currenciesAccepted' => 'TRY',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Kanal Mah. Ahmet Vefik Paşa Cd. No: 26/A',
            'addressLocality' => 'Kepez', 'addressRegion' => 'Antalya', 'postalCode' => '07080', 'addressCountry' => 'TR'],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => 36.9313497, 'longitude' => 30.6635843],
        'hasMap' => 'https://www.google.com/maps/search/?api=1&query=Y%C4%B1ld%C4%B1z+Oto+Elektrik+Kepez+Antalya&query_place_id=ChIJT4Ebc02OwxQRjPnBfJKHB4s',
        'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], 'opens' => '08:00', 'closes' => '20:00']],
        'areaServed' => [['@type' => 'City', 'name' => 'Antalya'], ['@type' => 'Country', 'name' => 'Türkiye']],
        'hasMerchantReturnPolicy' => ld_iade(),
    ];
}

/** Vitrindeki ve PHP sayfalarının altındaki kategori / marka bağlantıları. */
function dizin_baglantilari(bool $en, int $kat = 99, int $mar = 0): string
{
    $h = '';
    foreach (array_slice(kategori_dizini(), 0, $kat, true) as $k => $c) {
        $h .= '<a href="' . e(kategori_url($k, '', $en)) . '" data-en="' . e($c['en']) . '">' . e($en ? $c['en'] : $c['tr']) . '</a>';
    }
    foreach (array_slice(marka_dizini(), 0, $mar, true) as $k => $b) $h .= '<a href="' . e(marka_url($k, $en)) . '">' . e($b['ad']) . '</a>';
    return $h;
}

/** Bulunamayan adres: 404 kodu ve işe yarar bağlantılar. */
function sayfa_yok(string $baslik, string $metin): never
{
    http_response_code(404);
    $en = page_lang() === 'en';
    page_head($baslik, '', true);
    echo '<div class="card"><h1>' . e($baslik) . '</h1><p class="muted">' . e($metin) . '</p>'
        . '<p><a class="btn amber" href="/#store">' . ($en ? 'Back to the store' : 'Mağazaya dön') . '</a></p></div>';
    page_foot();
    exit;
}

const URUN_KART_CSS = <<<'CSS'
.urn-yol{display:flex;flex-wrap:wrap;align-items:center;gap:7px;font-size:13px;color:var(--muted);margin:0 0 18px}
.urn-yol a{color:var(--muted);text-decoration:none;padding:3px 0}
.urn-yol a:hover{color:var(--link);text-decoration:underline}
.urn-yol b{color:var(--fg);font-weight:700}
.urn-benzer{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.urn-bk{display:flex;flex-direction:column;gap:8px;text-decoration:none;color:inherit;border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--card)}
.urn-bk:hover{border-color:var(--amber)}
.urn-bkf{display:block;background:var(--img-bg);border-radius:10px;padding:10px}
.urn-bkf img{width:100%;height:auto;aspect-ratio:1/1;object-fit:contain;display:block}
.urn-bka{font-size:13.5px;font-weight:700;line-height:1.35}
.urn-bkd{font-size:12px;font-weight:700;color:var(--ok)}
.urn-bkd i{display:block;font-style:normal;color:var(--muted)}
.urn-bkp{font-family:Sora,Manrope,sans-serif;font-weight:800;color:var(--fg);margin-top:auto}
@media(max-width:860px){.urn-benzer{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
CSS;

/** Ürün kartı: benzer ürünler, kategori ve marka sayfaları. */
function urun_karti(array $p, bool $en): string
{
    $ad = trim($p['name'][$en ? 'en' : 'tr']) ?: $p['name']['tr'];
    $f = pricing($p)['final'];
    $d = depozito($p);
    return '<a class="urn-bk" href="' . e(urun_url($p['id'], $en)) . '">'
        . '<span class="urn-bkf"><img src="' . e(kucuk_url($p['img'], '320')) . '" alt="' . e($ad) . '" width="320" height="320" loading="lazy" decoding="async"></span>'
        . '<span class="urn-bka">' . e($ad) . '</span>'
        . (stock_state($p) === STOCK_OUT ? '<span><span class="badge out">' . ($en ? 'Out of stock' : 'Stokta yok') . '</span></span>' : '')
        . '<span class="urn-bkp">' . (satilabilir($p) ? '₺' . money($f - $d) : ($en ? 'Call for price' : 'Fiyat için arayın')) . '</span>'
        . ($d > 0 && satilabilir($p) ? '<span class="urn-bkd">' . ($en ? 'With your old battery' : 'Eski akünüzü verirseniz')
            . '<i>' . ($en ? 'Without' : 'Vermezseniz') . ': +₺' . money($d) . ' ' . ($en ? 'deposit' : 'depozito') . ' (₺' . money($f) . ')</i></span>' : '')
        . '</a>';
}

/** Görünen sayfa yolu; ld_yol() ile aynı basamakları kullanır. */
function yol_cizgisi(array $adim, string $ek = ''): string
{
    $h = '';
    $son = count($adim) - 1;
    foreach ($adim as $i => [$ad, $url]) $h .= ($i ? '<span>/</span>' : '') . ($i === $son ? '<b>' . e($ad) . '</b>' : '<a href="' . e($url) . '">' . e($ad) . '</a>');
    return '<nav class="urn-yol" aria-label="' . (page_lang() === 'en' ? 'Breadcrumb' : 'Sayfa yolu') . '">' . $h . $ek . '</nav>';
}
