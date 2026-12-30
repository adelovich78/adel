# Yıldız Oto Market — v7 kurulum ve kullanım kılavuzu

Bu sürümde siteye **gerçek bir sipariş sistemi**, **genişletilmiş yönetim paneli**,
**VakıfBank sanal POS ile kart ödemesi**, **müşteri üyelik sistemi (hesabım)**,
**açık / koyu tema**, **panelde ikincil dil olarak İngilizce** ve
**Türk mevzuatına uygun yasal altyapı** eklendi. Veritabanı gerekmez; her şey cPanel’deki dosyalar üzerinde çalışır.

> **Mağazayı günlük kullanacak kişi için ayrı bir kılavuz vardır:**
> [`KULLANIM-KILAVUZU.md`](KULLANIM-KILAVUZU.md) — teknik bilgi gerektirmez,
> ürün ekleme, sipariş işleme, kargo ve ayarları adım adım anlatır.

---

## 1. Kurulum (cPanel)

1. Zip içeriğini `public_html` klasörüne açın (mevcut dosyaların üzerine yazın).
2. `shop-data/` klasörünü **silmeyin ve üzerine yazmayın** — ürünleriniz, siparişleriniz,
   aboneleriniz ve ayarlarınız orada durur. Klasör yoksa ilk kullanımda otomatik oluşur.
3. PHP sürümü **8.0 veya üzeri** olmalıdır (cPanel → MultiPHP Manager).
4. cPanel → SSL/TLS Status üzerinden **AutoSSL**’i açın. `http://` ve `www.` ile yazılan adresler
   `https://yildizotomarket.com` adresine kendiliğinden yönlendirilir (`.htaccess`). Alan adı
   değişirse `.htaccess`, `robots.txt`, `index.html` ve `api/lib/settings.php` içindeki adı da değiştirin.

5. `https://siteniz.com/admin/` adresinden giriş yapın ve **Şifre** sayfasından şifreyi değiştirin.
6. **Ayarlar** sayfasını baştan sona doldurun (ticaret unvanı, vergi dairesi/no, adres,
   ETBİS bağlantısı, IBAN, kargo ücreti). Bu bilgiler sözleşme metinlerine otomatik işlenir.

> Şifrenizi unutursanız: cPanel Dosya Yöneticisi’nden `shop-data/admin.json` dosyasını silin;
> şifre, `admin/config.php` içindeki başlangıç şifresine döner.

---

## 2. Yönetim paneli (`/admin/`)

| Sayfa | Ne yapar |
|---|---|
| **Özet** | Bekleyen sipariş, günlük sipariş, aylık ciro, stok uyarıları |
| **Ürünler** | Ürün ekleme/düzenleme/silme/kopyalama, fiyat ve stok, toplu fiyat ve toplu indirim, CSV dışa aktarma |
| **Kategoriler** | Kategori (domain) ve alt kategori (alt domain) ekleme, yeniden adlandırma, sıralama |
| **Siparişler** | Sipariş listesi ve detayı, durum güncelleme, Yurtiçi Kargo takip no, iade/iptal, stoğa geri ekleme, CSV |
| **Aboneler** | Bülten kayıtları, onay durumu, onay e-postasını yeniden gönderme, İYS için CSV, KVKK silme |
| **Ayarlar** | İşletme ve yasal bilgiler, kargo, ödeme yöntemleri, mağaza seçenekleri, sistem durumu |
| **Yasal metinler** | 12 belgenin önizlemesi, her belgeye ek hüküm yazma, zorunluluk kontrol listesi |

### Ürün formundaki alanlar
Ad (TR/EN), marka, hacim, stok kodu, barkod, açıklama (TR/EN), kategori + alt kategori,
**normal fiyat**, **indirimli fiyat** (başlangıç/bitiş tarihli), **stok takibi ve adedi**,
**“stokta yok” işareti**, desi, ürüne özel ücretsiz kargo, öne çıkarma,
**“ambalajı açılınca cayma hakkı dışı”** işareti ve ana + 5 ek fotoğraf.

- İndirim verdiğinizde mağazada eski fiyat üstü çizili, yanında **“%X indirim”** rozeti görünür.
- Stok sıfırlandığında ürün otomatik **“Stokta yok”** olur; sepete eklense bile sipariş sırasında reddedilir.
  İsterseniz Ayarlar’dan tükenen ürünleri mağazadan tamamen gizleyebilirsiniz.
- Sipariş geldikçe stok otomatik düşer; iptal/iade ederken “stoğa geri ekle” kutusunu işaretleyin.

---

## 3. Sipariş akışı (müşteri tarafı)

1. Müşteri mağazadan sepetine ürün ekler.
2. Sağ alttaki **“Siparişi tamamla”** düğmesiyle `/siparis/` sayfasına geçer.
3. Teslimat (Yurtiçi Kargo / mağazadan teslim), iletişim, adres ve ödeme yöntemini seçer.
4. **Ön Bilgilendirme Formu**, **Mesafeli Satış Sözleşmesi** ve **KVKK Aydınlatma Metni**
   kutularını işaretlemeden sipariş veremez (yasal zorunluluk).
5. Sipariş kaydedilir; müşteriye ve size e-posta gider. Müşterinin e-postası, sözleşmelerin
   “kalıcı veri saklayıcısı ile gönderimi” yükümlülüğünü karşılar.
6. Müşteri `/siparis-takip/` sayfasından sipariş no + e-posta/telefon ile durumu izler.

Ödeme yöntemleri: **kredi/banka kartı (3D Secure)**, **havale/EFT**, **kapıda ödeme**
(hizmet bedelli), **mağazada ödeme**. Kart ile ödeme, banka bilgileri girilene kadar
müşterilere gösterilmez (bkz. bölüm 4).

Kart ile ödemede akış: sipariş kaydedilir ve durumu **“Ödeme bekleniyor”** olur →
müşteri bankanın 3D Secure sayfasına yönlendirilir → banka onayı döndüğünde sipariş
**“Yeni sipariş”** olur, **stok o anda düşülür** ve e-postalar o anda gider. Ödeme
tamamlanmazsa stok düşmez, e-posta gitmez; sipariş panelde “Ödeme bekleniyor” olarak
kalır ve müşteri `/odeme/` bağlantısından tekrar deneyebilir.

---

## 4. Kart ile ödeme — VakıfBank Sanal POS

Kart bilgileri **hiçbir zaman sitenize girilmez**: müşteri bankanın kendi 3D Secure
“Ortak Ödeme Sayfası”na gider, siteye yalnızca sonuç döner. Bu nedenle sitede kart
verisi saklanmaz (PCI yükümlülüğü bankadadır).

### 4.1 Bankadan isteyecekleriniz

VakıfBank sanal POS başvurunuz onaylandığında şube/çağrı merkezinden şunları isteyin:

- **MerchantId** (üye işyeri numarası)
- **MerchantPassword**
- **TerminalNo**
- **MerchantType** (belgede yoksa `0`)
- Test ve canlı **3D adresleri** (MPI_Enrollment)

Bankaya bildirmeniz gerekenler:

- Başarılı dönüş adresi (OkUrl / SuccessUrl): `https://www.yildizotomarket.com/odeme/sonuc.php`
- Başarısız dönüş adresi (FailUrl / FailureUrl): `https://www.yildizotomarket.com/odeme/sonuc.php`
- **Sunucunuzun IP adresi** — bankanın beyaz listesine eklenmelidir
  (cPanel ana sayfasında “Shared IP Address” / “Dedicated IP” olarak görünür).
- Sitede **SSL (https)** açık olmalıdır: cPanel → *SSL/TLS Status* → AutoSSL.

### 4.2 Panele girme

**Ayarlar → Kart ile ödeme (sanal POS)** bölümüne bilgileri yazın:

1. Sağlayıcı: **VakıfBank Sanal POS**.
2. MerchantId, MerchantPassword, TerminalNo, MerchantType alanlarını doldurun.
3. **Test modu** işaretliyken bankanın test ortamı kullanılır — önce burada deneyin.
4. “Kredi / banka kartı ile online ödemeyi aç” kutusunu işaretleyin ve kaydedin.
5. Banka adresi alanı **boş bırakılabilir**: test modunda `3dsecuretest.vakifbank.com.tr`,
   canlıda `3dsecure.vakifbank.com.tr` kullanılır. Bankanın belgesinde başka bir adres
   varsa onu yazın.
6. Bilgilerden biri eksikse panel uyarır ve kart seçeneği müşterilere **gösterilmez**.

Şifre alanları panelde `********` olarak görünür; değiştirmek istemiyorsanız boş bırakın.

### 4.3 Test ve canlıya geçiş

1. Test modunda bankanın verdiği test kartıyla bir sipariş verin.
2. **Ayarlar → Sistem durumu → Ödeme kayıtları** bölümünden bankayla yapılan
   görüşmenin kaydını görebilirsiniz (kart ve şifre bilgileri maskelenir).
3. Sipariş detayında sağlayıcı, işlem no, onay kodu ve banka kodu görünmelidir.
4. Testler bittiğinde **test modunu kapatın** — aksi hâlde gerçek tahsilat yapılmaz.
5. Canlıda ilk siparişi kendi kartınızla düşük tutarlı deneyip iade alın.

### 4.4 Taksit

“Taksit sınırı” alanı 0 ise tek çekim uygulanır. Taksit açacaksanız bankanızın
taksit tablosunu da aktif ettirmeniz gerekir; vade farkı müşterinin kart hesabına
banka tarafından yansıtılır.

### 4.5 İade

Kart ile ödenen siparişlerin iadesi **bankanın sanal POS ekranından** yapılır
(panelde otomatik iade yoktur). Mevzuat gereği iade, cayma bildiriminden itibaren
**14 gün içinde** aynı ödeme yöntemiyle yapılmalıdır. İadeyi yaptıktan sonra sipariş
durumunu panelden “İade edildi / Bedel iade edildi” olarak güncelleyin.

### 4.6 PayTR ile çalışmak isterseniz

Sağlayıcı olarak **PayTR** seçilirse `merchant_id` (yukarıdaki MerchantId alanı),
`merchant_key` ve `merchant_salt` gerekir; PayTR paneline bildirim adresi olarak
`https://www.yildizotomarket.com/odeme/bildirim.php` yazılmalıdır.

---

## 5. Kargo (Yurtiçi Kargo)

- Kargo ücreti, ücretsiz kargo limiti ve tahmini teslim süresi Ayarlar’dan değiştirilir.
- Sipariş detayında **takip numarasını** girip kaydettiğinizde sipariş “Kargoya verildi” olur
  ve müşteriye takip bağlantısı e-posta ile gider.
- Takip adresi şablonu: `https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={code}`
  (başka kargo firmasına geçerseniz bu adresi değiştirin; `{code}` yer tutucusu kalmalıdır).

---

## 6. Aboneler ve ticari elektronik ileti (6563 / İYS)

- Sitenin alt kısmındaki bülten formu **çift onaylıdır**: kayıt sonrası e-postadaki bağlantıya
  tıklanmadan abone “onaylı” sayılmaz.
- Onay kaydı (tarih, IP özeti, onay metni) saklanır — ispat yükümlülüğü için gereklidir.
- **Onaylı listeyi indir (İYS)** düğmesiyle aldığınız CSV’yi iys.org.tr’ye yüklemelisiniz.
  İYS kaydı olmadan ticari elektronik ileti göndermek idari para cezasına tabidir.
- Her abonenin çıkış bağlantısı: `/abonelik/?cikis=TOKEN` — gönderdiğiniz her iletide bulunmalıdır.

---

## 7. Yasal metinler (`/yasal/`)

Otomatik üretilen ve sitenin altından erişilebilen belgeler:

Ön Bilgilendirme Formu · Mesafeli Satış Sözleşmesi · İptal, İade ve Cayma Hakkı ·
Teslimat ve Kargo Koşulları · Garanti ve Satış Sonrası · KVKK Aydınlatma Metni ·
KVKK Veri Sahibi Başvuru Formu · Açık Rıza ve Ticari Elektronik İleti Metni ·
Gizlilik Politikası · Çerez Politikası · Site Kullanım Koşulları · Satıcı ve İşletme Bilgileri

Ayrıca sitede **çerez/KVKK onay bandı** vardır; ziyaretçi “Kabul ediyorum” veya
“Sadece zorunlu olanlar” seçebilir, tercihini alt bardaki “Çerez tercihleri” ile değiştirebilir.

### Sizin tamamlamanız gerekenler
1. **ETBİS kaydı** (etbis.ticaret.gov.tr) — e-ticaret yapan işletmeler için zorunludur;
   aldığınız doğrulama bağlantısını Ayarlar’a yazın.
2. Ticaret unvanı, vergi dairesi/no (ve varsa MERSİS, KEP) bilgilerini girin.
3. Metinleri **bir hukuk danışmanına kontrol ettirin** — bunlar mevzuata göre hazırlanmış şablonlardır.
4. Satışlarınız için **e-arşiv fatura** düzenleme yükümlülüğünüzü mali müşavirinizle netleştirin.
5. Ticari elektronik ileti gönderecekseniz **İYS kaydı** yapın.
6. Kart ile ödeme açtığınızda yasal metinler otomatik güncellenir (3D Secure, kart
   bilgisinin saklanmaması, taksit vade farkı). Bankanızla imzaladığınız üye işyeri
   sözleşmesindeki ek yükümlülükleri (logo kullanımı, iade süreleri) ayrıca kontrol edin.

---

## 8. E-posta gönderimi

**Ayarlar → E-posta gönderimi** bölümünden iki yöntemden biri seçilir.

**a) Sunucunun `mail()` fonksiyonu (varsayılan).** Alan adının posta kutuları da
aynı hostingdeyse uygundur:

- cPanel → Email Accounts’tan gönderen adresini (`info@` veya `no-reply@`)
  gerçekten oluşturun ve Ayarlar → “Gönderen e-posta adresi” alanına yazın.
- Alan adınız için **SPF** ve **DKIM** kayıtlarını cPanel → Email Deliverability
  üzerinden etkinleştirin.

**b) SMTP.** Alan adının e-postaları başka bir firmadaysa (ör. TurkTicaret) bu
yöntem kullanılmalıdır; aksi hâlde e-postalar spam’e düşer veya hiç ulaşmaz:

- Gönderim yöntemi olarak **SMTP**’yi seçin; sağlayıcının sunucu adresi, portu
  (587 = STARTTLS, 465 = SSL), tam e-posta adresi ve şifresini girin.
- **Gönderen e-posta adresi** alanını boş bırakın: SMTP kullanıcı adı gönderen
  olarak kullanılır (çoğu sağlayıcının şartı).
- Şifre yalnızca `shop-data/settings.json` içinde tutulur; web üzerinden
  erişilemez ve panelde bir daha gösterilmez.
- Sağlayıcının sertifikası alan adıyla uyuşmuyorsa **Sunucu sertifikasını
  doğrula** kutusu kaldırılabilir; bağlantı yine şifreli kalır.

Ayarları kaydettikten sonra aynı sayfadaki **Test e-postası** bölümünden deneme
gönderin. Gönderim kayıtları ve hata ayrıntıları Ayarlar → **Sistem durumu →
Son e-posta kayıtları** bölümünde görünür (şifre asla yazılmaz).

---

## 9. Dosya yapısı

```
index.html             Vitrin (React) — stiller hız için <head> içindedir
site-extras.js         Çerez bandı, yasal alt bant, bülten formu, "Siparişi tamamla" ve tema düğmesi
assets/fonts/          Yazı tipleri (Manrope, Sora) — Google'dan değil, siteden yüklenir
api/kucuk.php          Ürün fotoğraflarının küçük kopyaları (shop-data/uploads/k/, kendiliğinden oluşur)
anasayfa.php           Ana sayfa: index.html + güncel ürünler, kategori bağlantıları ve Google verisi
kategori/              /kategori/… ve /marka/… sayfaları — katalogdan kendiliğinden oluşur
yorum/                 Müşterinin teslim aldığı ürünleri değerlendirdiği sayfa (api/lib/yorum.php)
404.php                Olmayan adresler için "Sayfa bulunamadı" sayfası
api/lib/seo.php        Kategori tanıtım metinleri, kalıcı adresler ve yapılandırılmış veri
sitemap.php            /sitemap.xml olarak sunulur — kategori, marka, araç ve ürün sayfaları
llms.php               /llms.txt (özet) ve /llms-full.txt (bütün ürünler) — yapay zekâ asistanları için
robots.txt             Arama motoru ve yapay zekâ botları için kurallar
api/lib.php            Ortak çekirdek
api/lib/               settings · products · orders · subscribers · accounts · adres · smtp · mailer · payment · legal · page
api/adres/             İl/ilçe/mahalle + posta kodu verisi (PTT, il başına bir JSON)
api/adres.php          Adres formlarının açılır listelerini veren uç nokta
assets/adres.js        İl → ilçe → mahalle seçimi, posta kodunu kendiliğinden doldurur
api/products.php       Mağaza kataloğu (JSON)
api/subscribe.php      Bülten kaydı
api/me.php             Vitrindeki üyelik düğmesi için giriş durumu
api/form-bilgi.php     Üyenin sepet formuna yazılacak ad, telefon ve adresi
siparis/               Sipariş tüneli (sepet → bilgiler → onay)
odeme/                 Kart ile ödeme (banka yönlendirme, sonuç, bildirim)
siparis-takip/         Müşteri sipariş takibi (üyelik gerektirmez)
hesap/                 Müşteri üyeliği: giriş, kayıt, siparişlerim, adreslerim, KVKK
abonelik/              Abonelik onay / çıkış
yasal/                 Yasal metinler
admin/                 Yönetim paneli (index.php + pages/)
admin/i18n.php         Panel dil katmanı (Türkçe ana dil, İngilizce ikincil)
admin/lang/en.php      İngilizce sözlük — Türkçe metin değişirse anahtarı da güncelleyin
KULLANIM-KILAVUZU.md   Mağaza sahibi için Türkçe kullanım kılavuzu
shop-data/             VERİLER — yedekleyin, silmeyin (web’den erişime kapalıdır)
```

---

## 10. Adres listeleri (il / ilçe / mahalle)

Sipariş ve hesap formlarında **il** açılır listeden seçilir; ilçe ve
mahalle/köy alanları seçime göre kendiliğinden listelenir, mahalle seçilince
**posta kodu otomatik dolar**.

- Veri PTT posta kodu listesinden alınmıştır: **81 il, 973 ilçe, 72.434
  mahalle/köy**. `api/adres/` klasöründe, il başına bir JSON dosyasında durur
  (toplam ~2,5 MB). Veritabanı gerekmez.
- Listeleri `api/adres.php` verir; tarayıcı yalnızca seçilen ilçenin
  mahallelerini indirir.
- JavaScript kapalıysa alanlar normal metin kutusu gibi çalışır, form yine
  doldurulabilir. Sunucu, girilen ilçenin seçilen ile ait olup olmadığını her
  hâlükârda denetler.
- Posta kodu alanı elle de değiştirilebilir; boş bırakılırsa ve mahalle
  seçilmişse sunucu kendisi tamamlar.
- Eski yazımlar (Elâzığ, Hakkâri) kaydederken resmî yazıma (Elazığ, Hakkari)
  çevrilir.

Veriyi güncellemek gerekirse `api/adres/` içindeki dosyaların biçimi şöyledir:
`{"il":"Antalya","p":7,"i":[["Kepez",[["Ahatlı","07090"], …]], …]}`

---

## 11. Müşteri üyeliği (hesabım)

Müşteriler `/hesap/` adresinden **ücretsiz** üye olur. Üyelik **zorunlu değildir**:
üye olmadan da sipariş verilebilir, sipariş `/siparis-takip/` üzerinden sorgulanabilir.

**Müşteri ne yapabilir?**

- Üye olur (ad soyad, e-posta, şifre; telefon isteğe bağlı), e-posta doğrulaması yapar.
- Şifresini unutursa e-postasına gelen, **2 saat geçerli, tek kullanımlık** bağlantıyla yeniler.
- Siparişlerini ve geçmiş siparişlerini görür. **Üyelikten önce aynı e-posta ile verdiği
  siparişler de hesabında görünür.**
- Adres defteri tutar (en fazla 10 adres); sipariş formunda tek tıkla doldurur.
- Bilgilerini ve kurumsal fatura bilgilerini günceller, şifresini değiştirir.
- Kampanya e-postası tercihini açıp kapatır (işlem e-postaları her zaman gönderilir).
- KVKK kapsamında **verilerini JSON olarak indirir** ve **hesabını kendisi siler**.

**Sizin tarafınızda (Yönetim paneli → Müşteriler):**

- Üye listesi, sipariş sayısı ve toplam harcama; e-posta, ad, telefon veya firmaya göre arama.
- Müşterinin siparişlerine tek tıkla geçiş; CSV olarak dışa aktarma.
- Şifre sıfırlama bağlantısı gönderme ve doğrulama e-postasını yeniden gönderme.
- Hesabı **askıya alma** (giriş yapamaz) veya KVKK talebi üzerine **silme**.

> **Şifreler panelde görünmez ve görünemez.** Bcrypt ile tek yönlü saklanır; siz de dâhil
> kimse okuyamaz. Müşteriye yalnızca kendi belirleyeceği şekilde sıfırlama bağlantısı
> gönderebilirsiniz. Hesap silinse bile fatura ve sipariş kayıtları yasal saklama süresi
> boyunca (10 yıl) durmaya devam eder.

Üyelik verileri `shop-data/accounts.json` dosyasındadır; oturum dosyaları gerekirse
`shop-data/sessions/` klasöründe tutulur (her ikisi de web'e kapalıdır).

---

## 12. Açık / koyu tema, mobil ve arama motorları

**Tema.** Sitenin her sayfasında (vitrin, sipariş, üyelik, yasal metinler ve yönetim paneli)
başlıktaki ay / güneş düğmesi koyu ile açık tema arasında geçiş yapar. Seçim tarayıcıda
`yom-theme` anahtarıyla saklanır, sayfa yenilense de korunur. Varsayılan **koyu** temadır.
Açık temanın renkleri `index.html` içindeki `<style id="yom-tema">` bölümündedir; yönetim panelininkiler
`admin/lib.php` içinde tanımlıdır.

**Panel dili.** Yönetim panelinin sağ üst köşesindeki **TR / EN** düğmesi paneli
Türkçe ile İngilizce arasında değiştirir; seçim oturumda saklanır. Bu seçim yalnızca
paneli ilgilendirir — müşterinin gördüğü mağaza, sipariş sayfası, e-postalar ve yasal
metinler her hâlde Türkçe kalır. Ürün, kategori ve müşteri adları gibi girdiğiniz
veriler de çevrilmez. Çeviriler `admin/lang/en.php` dosyasındaki sözlükten gelir:
anahtar Türkçe metnin kendisidir, bu yüzden panelde bir metni değiştirirseniz
sözlükteki anahtarı da aynı şekilde güncelleyin.

**Mobil.** Tüm sayfalar 320 piksel genişliğe kadar yatay kaydırma olmadan çalışır.
Telefonda üst menü sadeleşir, mağaza ve sipariş takibi bağlantıları başlığın altına iner.

**Arama motorları ve yapay zekâ.**

- `/sitemap.xml`: ana sayfa, kategoriler, markalar, araca göre silecek sayfaları ve ürünler.
  Katalog değiştikçe kendiliğinden güncellenir. Google Search Console’a
  `https://yildizotomarket.com/sitemap.xml` adresini ekleyin.
- `/kategori/…` ve `/marka/…` sayfaları en az 3 ürünü olan markalar ve alt kategoriler için
  kendiliğinden açılır. Tanıtım metinleri `api/lib/seo.php` dosyasındadır.
- Ürün adresleri `/urun/urun-kodu` biçimindedir; eski `/urun/?id=…` adresleri oraya yönlendirilir.
- `/llms.txt` (özet) ve `/llms-full.txt` (bütün ürünler ve fiyatlar) ChatGPT, Claude,
  Perplexity gibi asistanlar içindir; ayarlardan ve katalogdan otomatik üretilir.
- `robots.txt` yönetim paneli, sipariş ve ödeme klasörlerini kapatır; ürünleri, fotoğrafları
  (`/shop-data/uploads/`) ve yapay zekâ botlarını açık bırakır.
- Ürün sayfalarına Google’ın zengin sonuçlarda kullandığı **Product / Offer** veri
  işaretlemesi (JSON-LD) otomatik eklenir: fiyat, stok, kargo ve iade koşulları. Fiyatı girilmemiş
  üründe bu işaret bulunmaz; fiyat girilince eklenir.

> Bu adresler için sunucuda `mod_rewrite` açık olmalıdır (cPanel’de açıktır).

---

## 13. Yedekleme

Haftada bir cPanel Dosya Yöneticisi’nden `shop-data/` klasörünü sıkıştırıp indirin.
Bu klasörde ürünler, siparişler, müşteri hesapları, aboneler, ayarlar ve yüklenen
fotoğraflar bulunur.

> `shop-data/settings.json` içinde **banka sanal POS şifreniz** bulunur. Yedeği
> başkasıyla paylaşmayın; sunucu dışına çıkardığınız kopyaları şifreli saklayın.
