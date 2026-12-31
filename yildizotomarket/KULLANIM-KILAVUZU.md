# Yıldız Oto Market — Mağaza Yönetimi Kullanım Kılavuzu

Bu kılavuz, siteyi günlük olarak yöneten kişi içindir. Teknik bilgi gerektirmez.
Her işlem, panelde göreceğiniz düğme ve alan adlarıyla anlatılmıştır.

**Panelin adresi:** `https://www.yildizotomarket.com/admin/`

---

## İçindekiler

1. [Panele giriş](#1-panele-giriş)
2. [Panelin dili ve teması](#2-panelin-dili-ve-teması)
3. [Özet ekranı](#3-özet-ekranı)
4. [Ürünler](#4-ürünler)
5. [Kategoriler](#5-kategoriler)
6. [Siparişler](#6-siparişler)
7. [Müşteriler (üyelik hesapları)](#7-müşteriler-üyelik-hesapları)
8. [Aboneler ve İYS](#8-aboneler-ve-i̇ys)
9. [Ayarlar](#9-ayarlar)
10. [Yasal metinler](#10-yasal-metinler)
11. [Şifre](#11-şifre)
12. [Günlük iş akışı](#12-günlük-iş-akışı)
13. [Sık karşılaşılan sorunlar](#13-sık-karşılaşılan-sorunlar)
14. [Fotoğraf dönüştürücü](#14-fotoğraf-dönüştürücü-png--jpg--webp)
15. [Excel ile toplu güncelleme](#15-excel-ile-toplu-güncelleme)
16. [Yedekleme](#16-yedekleme)

---

## 1. Panele giriş

1. Tarayıcınızdan `https://www.yildizotomarket.com/admin/` adresine gidin.
2. Şifrenizi yazıp **Giriş yap** düğmesine basın.

**Başlangıç şifresi:** `YildizOto2026!`
İlk girişten sonra **Şifre** sayfasından mutlaka değiştirin (bkz. bölüm 11).

Bilmeniz gerekenler:

- Panel arama motorlarına kapalıdır; adresi bilmeyen kimse bulamaz.
- 5 kez hatalı şifre girilirse o bilgisayar 10 dakika boyunca engellenir.
- 8 saat boyunca işlem yapılmazsa oturum kendiliğinden kapanır.
- Bilgisayarınızda **çerezler açık olmalıdır**; kapalıysa giriş tamamlanmaz.
- İşiniz bittiğinde, özellikle ortak bir bilgisayardaysanız, sağ üstteki
  **Çıkış** düğmesine basın.

> **Şifrenizi unuttuysanız:** hosting (cPanel) Dosya Yöneticisi’nden
> `shop-data/admin.json` dosyasını silin. Şifre yukarıdaki başlangıç şifresine
> döner. Aynı klasördeki `login-attempts.json` dosyasını da silerseniz
> engelleme de kalkar.

---

## 2. Panelin dili ve teması

Sağ üst köşede iki küçük düğme vardır:

| Düğme | İşlevi |
|---|---|
| **TR / EN** | Panelin dilini Türkçe ve İngilizce arasında değiştirir. |
| ☀ / 🌙 | Açık ve koyu temayı değiştirir. |

**Dil hakkında önemli not:** TR/EN seçimi **yalnızca yönetim panelinin**
dilini değiştirir. Müşterilerin gördüğü mağaza, sipariş sayfası, e-postalar ve
yasal metinler bundan etkilenmez; onlar Türkçe kalır. Ürün adları, kategori
adları ve müşteri bilgileri de siz nasıl girdiyseniz öyle görünür — İngilizce
seçtiğinizde bunlar çevrilmez.

Seçiminiz tarayıcınıza kaydedilir; bir sonraki girişinizde aynı dil ve tema
açılır.

---

## 3. Özet ekranı

Panele girdiğinizde ilk gördüğünüz sayfadır. Günün durumunu tek bakışta verir:

- **İşlem bekleyen sipariş** — henüz kargoya verilmemiş siparişler.
- **Bugünkü sipariş** — bugün gelen sipariş sayısı.
- **Bu ayki ciro** — iptal ve iadeler hariç, bu ayın toplamı.
- **Üye müşteri** — sitede hesap açmış müşteri sayısı.
- **Onaylı abone** — bülten için onay vermiş kişi sayısı.

Altında **uyarı bantları** çıkar: havale bekleyen siparişler, stokta olmayan
ürünler, mağaza kapalıysa uyarı. Her bandın sonundaki bağlantı sizi doğrudan
ilgili listeye götürür.

Sayfanın altında **Sistem durumu** kutusu vardır: veri klasörünün yazılabilir
olup olmadığı, fotoğraf işleme ve e-posta gönderiminin çalışıp çalışmadığı.
Burada kırmızı bir ✖ görürseniz hosting firmanıza danışın.

---

## 4. Ürünler

> **Ürün sayfasındaki yol çizgisi** (Anasayfa / Kategori / Alt kategori)
> tıklanabilir: müşteri alt kategoriye basınca mağaza o alt kategoriye
> süzülmüş açılır, süzgeci kaldırmak için yanındaki **×** yeter.

> **Çok sayıda ürünün fiyatını veya stoğunu birden değiştirecekseniz**
> tek tek açmayın: **Excel ile güncelle** sayfasından katalogu indirip
> doldurun, geri yükleyin (bkz. [bölüm 15](#15-excel-ile-toplu-güncelleme)).
> Envanter (sayım) için de aynı yol kullanılır.

> **Yeni bir seri ya da marka geldiğinde** ürünleri tek tek yazmak yerine
> hepsini aynı Excel dosyasında hazırlayıp bir kerede ekleyebilirsiniz:
> bkz. [bölüm 15 — Excel ile toplu ürün ekleme](#excel-ile-toplu-ürün-ekleme).

> **Uzun listede çalışırken:** bir ürünü satışa alıp çıkardığınızda ya da
> sırasını değiştirdiğinizde sayfa başa dönmez; işlem yaptığınız satıra geri
> döner ve o satır kısa süre sarı renkte vurgulanır. Süzgeç de korunur.

### Markalar: ana sayfadaki kayan logo şeridi

Sol menüdeki **Markalar** sayfası, ana sayfada üstteki büyük fotoğrafın hemen
altında görünen **kayan marka şeridini** yönetir.

* **Birçok logoyu birden ekle**: en hızlı yol. Bilgisayarınızdaki bütün
  logoları hep birlikte seçin; **dosyanın adı marka adı olur**
  (`bosch.png` → Bosch, `petrol_ofisi.png` → Petrol Ofisi). Yanlış yazılan adı
  listede düzeltip *Kaydet* deyin.
* **Marka ekle** bölümüne markanın adını yazın, logosunu seçin, *Ekle* deyin.
* **Katalogdaki markalar** kutusu, ürünlerinizde geçen **bütün** markaları
  gösterir (tek ürünü olanlar dâhil), en çok ürünü olandan başlayarak.
  Üstündeki arama kutusuna birkaç harf yazarak markayı bulabilirsiniz.
  Adına tıklayınca yukarıdaki forma yazılır. Şeritte olan marka listede çıkmaz.
* Oklarla sırayı değiştirir, *Gizle* ile şeritten geçici olarak çıkarır,
  *Sil* ile tamamen kaldırırsınız.

> **Logoları nereden bulacaksınız?** En iyi kaynak tedarikçilerinizdir:
> çoğu bayilerine logo paketi verir, istemeniz yeterli. Markanın kendi
> sitesindeki “basın / press” sayfalarında da genellikle indirilebilir
> logo bulunur.

> **Logo nasıl olmalı?** Arka planı şeffaf **PNG** ya da **WEBP** en iyisidir.
> Logolar şeritte **zeminsiz ve kendi renkleriyle** durur. Zemini beyaz olan
> logoların beyazı kendiliğinden temizlenir, siyah, koyu gri ve
> koyu mavi yazılar koyu temada açılır, beyaz logolar açık temada koyulaşır.

Şerit, **logosu yüklenmiş ve açık** olan markaları gösterir. Hiç logo yoksa
şerit görünmez; bir tane bile eklerseniz görünmeye başlar. Fare şeridin üstüne
gelince kayma durur; fareyle ya da parmakla tutup sağa sola çekilebilir,
hızla bırakılırsa savrulur. **Logoya basan müşteri, mağazada o markanın ürünlerini
görür.** Bunun için markanın adı, ürünlerdeki marka adıyla aynı olmalıdır
(büyük/küçük harf fark etmez). *Bağlantı* alanına bir adres yazarsanız logo
oraya gider; boş bırakın ki ürünler açılsın.

### Silecek süpürgeleri ayrı kategoride

Silecek süpürgeleri artık kendi ana kategorisindedir: **Silecek süpürgesi**.
Tipine göre alt kategorilere ayrılır (muz tipi, hibrit, telli, arka cam,
adaptör). Böylece yüzlerce silecek, diğer ürünleri listede bastırmaz.

**Silecek & cam suyu** kategorisi ise cam suyu, silecek motoru, fıskiye ve
silecek koluna ayrılmıştır.

### Silecek bulucu: araca göre silecek

`yildizotomarket.com/silecek/` sayfasında müşteri **marka, model ve yıl** seçer, uyan ön ve arka
silecekleri görür. Bağlantısı mağazada, arama çubuğunun hemen üstündedir.

Ayrı bir liste doldurmanız gerekmez: sayfa, silecek ürünlerinin Türkçe açıklamasındaki
**“Uyumlu araçlar:”** bölümünü okur. Yeni bir silecek eklerken açıklamaya şu biçimde yazmanız yeter
(markalar arasında **;**, modeller arasında **,**, sonunda **nokta**, yıllar parantez içinde):

> Uyumlu araçlar: RENAULT CLIO 6 (2025-), CAPTUR 2 (2020-2024); DACIA JOGGER (2022-).

Yanlış bir eşleşme görürseniz ürünün açıklamasından o aracı silin; bulucudan da hemen kalkar.
Gizli ürünler bulucuda görünmez, stokta olmayanlar “Stokta yok” yazısıyla görünür.

### Akü bulucu: araca göre akü

`yildizotomarket.com/aku/` sayfasında müşteri **marka, model, yıl ve yakıt** seçer, mağazadaki uygun
aküleri fotoğrafı ve fiyatıyla görür. Menüdeki **Akü Bul** ve mağazadaki kutu bu sayfayı açar.

Sonuç, araç sınıfına göre **tahmindir**; sayfa müşteriden eski aküsünü ölçmesini ister. Ayrı bir liste
doldurmanız gerekmez: kategorisi **Akü** olan her ürün, adındaki değerlere göre kendiliğinden eklenir.
Bu yüzden akü adında şunlar yazmalıdır:

* kapasite: **60Ah** (yazmıyorsa akü bulucuda çıkmaz) ve marş akımı: **540A**,
* Start-Stop aküsüyse **EFB** ya da **AGM**,
* Japon tipi kasaysa **Japon** ya da **JIS** (yalnızca Uzak Doğu marka araçlarda önerilir).

### Fiyatı girilmemiş ürünler satışa kapalıdır

Fiyatı **0** olan bir ürün sitede görünür ama **satın alınamaz**:

* fiyat yerine **“Fiyat için arayın”** yazar (İngilizce sayfada *Call for price*),
* ürün sayfasında **telefon düğmesi** çıkar, “Sepete Ekle” düğmesi çıkmaz,
* müşteri ürünü başka yoldan sepete koysa bile sipariş adımında çıkarılır,
* Google'a “0 ₺” bilgisi gönderilmez.

Bu bir ayar değildir, kendiliğinden çalışır. **Fiyatı girdiğiniz anda ürün
normale döner**; başka bir şey yapmanız gerekmez.

Böylece bütün kataloğu fiyatsız olarak siteye yükleyebilir, fiyatları sonra
tek tek ya da Excel ile girebilirsiniz. Fiyatı girilmeyen hiçbir ürün yanlışlıkla
0 ₺'ye satılmaz.

> **Fiyatları toplu girmek:** *Excel indir* deyip **Normal fiyat** sütununu
> doldurun ve dosyayı geri yükleyin. Sadece **Kod** ve **Normal fiyat**
> sütunlarından oluşan bir dosya da yeterlidir.

### Sıralama: ürünü hızlıca yukarı taşıma

Her satırda dört düğme vardır:

| Düğme | Ne yapar |
|---|---|
| **⤒** | Ürünü listenin **en başına** taşır |
| **↑** | Bir yukarı |
| **↓** | Bir aşağı |
| **⤓** | Ürünü listenin **en sonuna** taşır |

Yeni eklenen ürün listenin sonunda çıkar. Yüzlerce ürün varken **↑** ile tek
tek çıkarmak yerine **⤒** ile bir hamlede başa alabilirsiniz.

> **Ürünü kendi kategorisinin başına almak için** önce üstteki **kategori
> süzgecinden** o kategoriyi seçin, sonra **⤒** deyin. Taşıma her zaman
> **ekranda gördüğünüz listeye** göre yapılır: süzgeç açıkken ürün o
> kategorinin başına gider, katalogun en başına değil. Diğer kategorilerin
> sırası bozulmaz. Oklar da aynı şekilde, bir alttaki/üstteki **görünen**
> ürünle yer değiştirir.

### 4.1 Yeni ürün ekleme

1. Üst menüden **Ürünler** → sağ üstteki **+ Yeni ürün** düğmesi.
2. Şu alanları doldurun:

| Alan | Açıklama |
|---|---|
| **Ürün adı (Türkçe)** | Zorunlu. Mağazada görünen ad. |
| Ürün adı (İngilizce) | İsteğe bağlı. Boş bırakırsanız Türkçesi kullanılır. |
| Açıklama (Türkçe / İngilizce) | Ürünün kısa tanıtımı. |
| **Kategori** | Zorunlu. Listeden seçin veya yeni bir ad yazın. |
| Alt kategori | İsteğe bağlı (örn. “Akü → AGM akü”). |
| Marka | Örn. Mutlu, Osram, Bosch. |
| Hacim / ağırlık | Örn. “1 L”, “60 Ah”. |
| Stok kodu (SKU), Barkod | Kendi takibiniz için. |
| **Normal fiyat (₺)** | Zorunlu. KDV dâhil satış fiyatı. |
| **Ana fotoğraf** | Zorunlu. JPG, PNG veya WEBP. |

3. **Kaydet**’e basın. Ürün o anda sitede yayına girer.

**Fotoğraf ipucu:** Beyaz veya şeffaf arka planlı fotoğraf en iyi sonucu verir.
Sistem fotoğrafı otomatik olarak küçültür ve WEBP biçimine çevirir; büyük
dosya yüklemeniz sorun olmaz. Ana fotoğrafın yanına **5 adede kadar ek
fotoğraf** ekleyebilirsiniz.

**Fotoğraf yüklenmiyorsa.** “Fotoğraf sunucunun izin verdiği boyutu aşıyor”
uyarısını görürseniz dosya, barındırma hesabınızın yükleme sınırından büyüktür.
Sistem artık **seçtiğiniz her fotoğrafı**, siz hiçbir şey yapmadan,
göndermeden önce tarayıcınızda küçültüp **WEBP’e çeviriyor**; bu yüzden normalde
bu uyarıyı hiç görmezsiniz. Fotoğrafı seçtikten sonra **Kaydet** düğmesi bir iki
saniye soluk kalır: dönüştürme biter bitmez yeniden etkinleşir. Yine de olursa
fotoğrafı **Fotoğraf dönüştürücü** sayfasından geçirin (bkz. bölüm 14) veya
cPanel → **MultiPHP INI Editor**’dan `upload_max_filesize` ve `post_max_size`
değerlerini 16 MB yapın.

**Ek fotoğraflar nerede görünür?** Mağaza listesinde yalnızca ana fotoğraf
görünür. Ek fotoğraflar, müşteri ürüne tıklayıp **ürün sayfasını** açtığında
ana fotoğrafın yanında küçük resim olarak sıralanır; müşteri birine tıklayınca
büyük fotoğraf değişir. Büyük fotoğrafa tıklayınca fotoğraf **tam ekran
açılır**: oklarla diğer fotoğraflara geçilir, telefonda parmakla kaydırılır,
**Esc** veya **×** ile kapatılır. Ürünü düzenlerken formun üstündeki **“Ürün sayfası:
sitede nasıl göründüğüne bakın ↗”** bağlantısıyla sonucu hemen
görebilirsiniz.

### 4.2 Fiyat ve stok değiştirme (hızlı yol)

**Ürünler** listesinde fiyat ve stok kutuları doğrudan satır üzerinde
düzenlenebilir. Değeri yazıp **Enter**’a basın ya da kutudan çıkın: hemen
kaydedilir (kutu kısa süre yeşil olur), sayfa yerinden oynamaz.

- Stok kutusuna adet yazılınca o ürünün **stok takibi kendiliğinden açılır**.
- Kutu boşaltılırsa takip kapanır (kutuda — görünür).
- **Düzenle** ile bir ürünü açıp kaydettiğinizde liste aynı ürünün satırına döner.

### 4.3 Stokta yok yapma

İki yolu vardır:

- **Stok adedini takip ediyorsanız:** listede stok kutusuna adedi yazın (ya da
  ürün formunda *Stok adedini takip et* kutusunu işaretleyip adedi girin). Her siparişte stok otomatik düşer;
  sıfıra inince ürün “stokta yok” olur ve sipariş verilemez.
- **Takip kullanmıyorsanız:** listede ürünün stok rozetine tıklayın ya da
  formdaki *Stokta yok olarak işaretle* kutusunu işaretleyin. Ürün sitede
  görünmeye devam eder ama sipariş verilemez.

> Tükenen ürünlerin mağazada hiç görünmemesini isterseniz:
> **Ayarlar → Mağaza → Tükenen ürünleri mağazada tamamen gizle**.

### Eski akü depozitosu

Akülerde **Normal fiyat** alanına depozito dâhil fiyatı, **Eski akü
depozitosu** alanına depozito tutarını yazın. Örnek: akü 3.350 ₺, depozito
750 ₺ ise fiyat **4.100**, depozito **750**. Mağazada büyük yazıyla
düşük fiyat (3.350 ₺, eski akü verilince), altında 4.100 ₺ görünür;
müşteri 4.100 ₺ öder, eski aküsünü getirince 750 ₺’yi siz iade edersiniz.

### 4.4 İndirim (kampanya) yapma

**Tek üründe:** ürünü açın, *İndirimli fiyat* alanına yeni fiyatı yazın.
İsterseniz başlangıç ve bitiş tarihi verin. Tarihleri boş bırakırsanız indirim
hemen başlar ve siz kaldırana kadar sürer. Sitede eski fiyat üstü çizili
gösterilir, yanında “%X indirim” rozeti çıkar.

**Toplu indirim:** **Ürünler** sayfasının üstündeki **Toplu indirim
(kampanya)** kutusunu kullanın. Kapsamı (tüm ürünler veya bir kategori) ve
indirim oranını seçip **İndirimi başlat**’a basın. Kampanyayı bitirmek için
aynı kutudaki **İndirimi kaldır** düğmesini kullanın.

**Toplu zam / indirim (kalıcı fiyat değişikliği):** **Toplu fiyat ayarı**
kutusundan kapsamı seçin, yüzdeyi yazın (zam için `10`, indirim için `-5`),
yuvarlamayı seçip **Uygula**’ya basın. Bu işlem normal fiyatları kalıcı olarak
değiştirir; geri alınamaz, bu yüzden onay sorar.

### 4.5 Diğer işlemler

- **Düzenle** — ürün formunu açar.
- **Kopyala** — benzer bir ürünü hızlı eklemek için ürünü çoğaltır; kopya
  önce yayından kalkmış olarak gelir, düzenleyip yayına alırsınız.
- **Yukarı / Aşağı** — mağazadaki sıralamayı değiştirir.
- **Sil** — ürünü tamamen siler (onay sorar).
- **CSV indir** — tüm ürün listesini Excel’de açılabilecek biçimde indirir.

### 4.6 Çeşitler: renk, amper, hacim

Aynı ürünün rengi, amperi ya da hacmi farklı olduğunda, her birini ayrı bir
kart olarak göstermek mağazayı kalabalıklaştırır. Poliüretan mastiğin beyaz,
gri ve siyahı yan yana üç kart olur; mini bıçak sigortanın beş amperi beş
kart olur.

**Çözüm:** bu ürünlere ortak bir **grup adı** verirsiniz. Mağazada yalnızca
bir kart görünür, üzerinde “3 seçenek” yazar. Müşteri karta tıklayınca ürün
sayfasında seçenek düğmelerini görür ve rengini seçer.

**Nasıl yapılır** — ürün formunda **Çeşit (renk, amper, hacim)** bölümü:

| Alan | Ne yazılır |
|---|---|
| **Grup adı** | Aynı gruba girecek bütün ürünlerde **birebir aynı** yazılır. Küçük harf ve tire önerilir: `dayson-pu-mastik` |
| **Seçenek adı (TR)** | Müşterinin göreceği kısa etiket: `Gri`, `10A`, `4 L`, `25 mm²` |
| **Seçenek adı (EN)** | İngilizce sayfadaki karşılığı. Sık renkler (beyaz, gri, siyah, sarı, kırmızı, mavi…) boş bırakılsa da kendiliğinden çevrilir; amper ve hacim iki dilde aynı yazılır. |

Grup adını elle yazmak yerine, alanın yanındaki listeden daha önce
kullandığınız bir grubu seçebilirsiniz. Liste, her grubun kaç ürünü
olduğunu da gösterir.

**Önemli:** her seçenek **ayrı bir ürün** olarak kalır. Kendi kodu, fiyatı,
stoğu, fotoğrafı ve barkodu vardır; sipariş, kargo ve Excel tarafında
hiçbir şey değişmez. Değişen tek şey, mağaza ızgarasında grubun tek kartla
görünmesidir.

**Nelere dikkat edilir**

- **Grubu temsil eden kart**, listede ilk sırada olan ve stokta bulunan
  üründür. Bu yüzden grup kartının adı o ürünün adıdır. Adın içinde renk
  geçiyorsa (“… Mastik-BEYAZ”) kart “beyaz” diye görünür. En temizi, grup
  üyelerinin adından rengi çıkarıp ortak ad bırakmaktır (“DAYSON EXTRA PU
  Sealant – Poliüretan Mastik”), rengi yalnızca **Seçenek adı** alanına
  yazmaktır.
- **Her seçeneğin kendi fotoğrafı olsun.** Bir ürünü “Kopyala” ile
  çoğaltırsanız kopya aynı fotoğrafı kullanır; gri mastiğin kartında beyaz
  kutu görünür. Kopyaladıktan sonra fotoğrafı değiştirin.
- **Arama kutusuna bir şey yazıldığında bütün seçenekler görünür.** Müşteri
  “gri mastik” yazarsa gri olanı doğrudan bulur.
- Gruptaki ürün sayısı **ikiden azsa** çeşit sayılmaz; tek ürün normal
  kartıyla görünür.
- **Akü gibi ürünlerde dikkatli olun.** 60 Ah ve 72 Ah aynı ürünün
  seçeneği gibi görünse de müşteri aküyü amperine göre arar. Bunları
  gruplamadan bırakmak genelde daha iyidir.

**Excel ile toplu çeşit verme:** Excel dosyasının son üç sütunu
**Grup (çeşitler için)**, **Seçenek (TR)** ve **Seçenek (EN)**’dir. Onlarca
ürünü tek tek açmak yerine bu sütunları doldurup dosyayı geri
yükleyebilirsiniz (bkz. 11. bölüm).

---

## 5. Kategoriler

**Kategoriler** sayfasından mağazanın menüsünü yönetirsiniz.

- **+ Yeni kategori / alt kategori oluştur** ile ekleme yaparsınız.
- Türkçe ad zorunludur; İngilizce ad boş kalırsa Türkçesi kullanılır.
- **Yukarı / Aşağı** düğmeleri mağazadaki sırayı belirler.
- İçinde ürün bulunan bir kategori silinemez — önce ürünleri başka bir
  kategoriye taşımanız gerekir.
- Bir kategoriyi yeniden adlandırdığınızda, o kategorideki bütün ürünler
  otomatik olarak güncellenir.

> **Kategoriler hazır gelir.** Oto elektrik, akü, aydınlatma, bakım ve
> aksesuar için 34 kategori ve 206 alt kategori sistemde tanımlıdır
> (akü, ampul & lamba, sigorta & röle, filtre, klima, lastik & jant,
> güvenlik ekipmanı, el aletleri, motosiklet ve diğerleri). Ürün
> eklerken bunları listeden seçersiniz; eksik olanı kendiniz
> eklersiniz, kullanmadıklarınız mağazada görünmez.

**Önemli:** Mağazada yalnızca **içinde ürün olan** kategoriler görünür.
Boş kategori müşteriye gösterilmez, bu yüzden listenin uzun olması
siteyi kalabalıklaştırmaz.

### 5.1 Taşı / birleştir

Ürünler yanlış rafa girdiyse tek tek düzeltmenize gerek yok. Sayfadaki
**Taşı / birleştir** kartında iki liste vardır: **Nereden** ve **Nereye**.
Her satırın yanında kaç ürün olduğu yazar.

- **İki alt kategoriyi birleştirmek için:** Nereden = eski alt kategori,
  Nereye = kalmasını istediğiniz alt kategori. Ürünler hedefin adını ve
  İngilizcesini alır, boşalan alt kategori listeden kalkar.
  _Örnek:_ “Far ampulü (H1 /H3/ H4 / H7)” → “Far ampulü (H1 / H4 / H7)”.
- **Bir alt kategoriyi başka kategoriye taşımak için:** Nereye kısmında
  **alt kategori değil, kategorinin kendisini** seçin. Alt kategori adı
  olduğu gibi korunur.
  _Örnek:_ “Elektrik ve Elektronik → Kontak anahtarı” → “Kumanda & kilit”.
- **Bütün bir kategoriyi eritmek için:** Nereden kısmında kategorinin
  “(tüm kategori)” satırını seçin.
- **Alt kategorisi boş kalmış ürünler için:** listede o kategorinin
  “(alt kategorisi yok)” satırı çıkar; onu seçip doğru alt kategoriye
  gönderirsiniz.

Hiçbir ürün silinmez; yalnızca kategorisi değişir. İşlem öncesi onay
sorulur.

### 5.2 Kullanılmayanları kaldırma

Listenin sağ üstündeki **Kullanılmayan … kaldır** düğmesi, içinde hiç ürün
olmayan bütün kategori ve alt kategorileri listeden çıkarır. Mağazada zaten
görünmüyorlardı; bu düğme panelin listelerini de kısaltır. Daha sonra aynı
adı tekrar eklerseniz geri gelir.

> **Katalog dolana kadar acele etmeyin.** Hazır gelen boş kategoriler
> müşteriye görünmez, yalnızca paneldeki listelerde durur. İleride
> satacağınız ürünün rafı (silecek süpürgesi, filtre, klima…) hazır
> beklesin diye, bu düğmeyi katalog tamamlandıktan sonra kullanmak daha
> rahattır. Tek tek kurtulmak istediğiniz kategori için satırındaki
> **Sil** düğmesi yeterlidir.

### 5.3 Excel ile toplu taşıma

Çok sayıda ürünü bir seferde doğru rafa göndermek için **Excel ile
güncelle** sayfası da kullanılabilir: indirilen dosyada yalnızca
**Kategori** ve **Alt kategori** sütunları değiştirilir, dosya geri
yüklenir. Önizlemede ne değişeceği satır satır görünür, onaylamadan
hiçbir şey kaydedilmez. Kategorisi değişen ürünün İngilizce kategori adı
da hedefin adını alır.

### 5.4 Aynı rafın iki kez açılmasını önleme

Yeni bir kategori veya alt kategori yazarken, var olan bir ada çok
benziyorsa panel uyarır ve eklemez. Böylece “Far ampulü (H1 / H4 / H7)”
dururken “Far ampulü (H1 /H3/ H4 / H7)” açılmaz. Gerçekten ayrı bir raf
ise **Benzeri olsa da ekle** kutusunu işaretleyip tekrar gönderin. Aynı
uyarı ürün formundaki **+ Yeni kategori / alt kategori oluştur** bölümünde
de çalışır.

---

## 6. Siparişler

### 6.1 Sipariş listesi

Üst menüdeki **Siparişler** yanındaki sarı rakam, işlem bekleyen sipariş
sayısını gösterir. Listeyi duruma göre süzebilir (Yeni sipariş, Hazırlanıyor,
Kargoya verildi …), sipariş numarası, ad, telefon, e-posta veya takip numarası
ile arayabilirsiniz.

### 6.2 Teslimat adresleri hakkında

Müşteri sipariş formunda **ili listeden** seçer; ilçe ve mahalle/köy alanları
seçime göre kendiliğinden listelenir ve mahalle seçilince **posta kodu
otomatik dolar**. Liste PTT verisinden gelir (81 il, 973 ilçe, 72.434
mahalle/köy), bu yüzden kargo etiketindeki ilçe ve posta kodu hatalı olmaz.

- Müşteri yine de elle yazabilir; ancak **ilçe, seçilen ile ait değilse** sipariş
  kaydedilmez, müşteriye uyarı gösterilir.
- Siparişte mahalle bilgisi varsa adresin içinde **ayrı satır** olarak görünür.
- Bu listeler için sizin bir şey yapmanıza gerek yoktur; ayar da gerekmez.

**Üye müşteriden bilgileri bir daha istenmez.** Giriş yapmış bir müşteri sipariş
verdiğinde ad, telefon ve e-posta formda hazır gelir; hesabında kayıtlı adres
varsa açık adres, il, ilçe, mahalle ve posta kodu da dolu gelir. Mağaza
sayfasındaki sepet penceresinde ise bu alanlar **hiç gösterilmez**: yerlerine
“Ad Soyad · telefon · adres” özeti ve bir **Değiştir** bağlantısı çıkar. Müşteri
Değiştir’e basarsa alanlar geri açılır ve istediğini yazabilir.

Üyelik zorunlu değildir: **giriş yapmadan da sipariş verilebilir**, o zaman
alanlar her zamanki gibi boş gelir. Yeni açılmış bir hesapta kayıtlı adres
bulunmadığı için yalnızca adres alanı açık kalır: müşteri ilk siparişinde adresi
yazıp **“Bu adresi hesabıma kaydet”** kutusunu işaretlerse, sonraki siparişlerde
adres de özete girer.

### 6.3 Bir siparişi işleme alma

Sipariş numarasına tıklayın. Açılan sayfada müşteri bilgileri, ürünler,
tutarlar, ödeme şekli ve onay kayıtları yer alır.

**Adım adım:**

1. **Ödeme kontrolü.** Havale/EFT ise, para hesabınıza geçtiğinde
   **Ödeme alındı olarak işaretle** düğmesine basın. Kartla ödemede bu
   otomatik olur.
2. **Durumu güncelle.** *Yeni durum* listesinden “Hazırlanıyor”u seçin.
   *Müşteriye bilgilendirme e-postası gönder* kutusu işaretliyse müşteriye
   otomatik bilgi gider. İsterseniz kısa bir not ekleyebilirsiniz.
3. **Kargoya verme.** Paketi kargoya verdikten sonra **Kargo firması** ve
   **Takip numarası** alanlarını doldurup **Kaydet ve kargoya verildi yap**
   düğmesine basın. Müşteriye takip numarası e-posta ile gönderilir ve sipariş
   durumu “Kargoya verildi” olur.
4. **Teslimat.** Kargo teslim ettiğinde durumu “Teslim edildi” yapabilirsiniz.

**Diğer düğmeler:**

- **Yazdır** — sevk/paket fişi olarak yazdırmak için.
- **Dahili not** — yalnızca sizin göreceğiniz not (müşteri görmez).
- **WhatsApp’tan yaz** — müşteriye doğrudan WhatsApp’tan ulaşır.
- **Siparişi sil** — yalnızca zorunlu hâllerde kullanın; fatura ve ticari
  defter saklama yükümlülüğünüz devam eder.

### 6.4 İptal ve iade

Durumu “İptal edildi”, “Ücret iade edildi” veya “İade / cayma” yaparsınız.
**Ayarlar → Yasal** bölümünde *İptal / iade durumunda ürünleri stoğa geri ekle*
kutusu işaretliyse, ürünler otomatik olarak stoğa döner.

Cayma hakkı süresi yasal olarak en az **14 gündür**; Ayarlar’dan artırabilir,
azaltamazsınız.

### 6.5 Muhasebe için dışa aktarma

**CSV indir** düğmesi, görüntülenen listeyi Excel’de açılabilecek bir dosya
olarak indirir. Mali müşavirinize göndermek için kullanabilirsiniz.

### 6.6 Ürün yorumları

Bir siparişi **Teslim edildi** yapıp e-posta kutusunu işaretli bırakırsanız müşteriye giden
e-postada aldığı her ürün için yıldızlar çıkar. Müşteri yıldıza dokunur, isterse birkaç cümle
yazar. E-postayı kaçıran müşteri aynı düğmeyi **Sipariş takibi** ve **Hesabım** sayfalarında bulur.

Yeni yorum size e-postayla bildirilir ve üst menüdeki **Yorumlar** sayfasında onayınızı bekler:

- **Yayımla** — yorum ürün sayfasında görünür, puan ortalamasına ve Google verisine katılır.
- **Geri çevir** — nedenini listeden seçin; müşteriye otomatik bildirilir, düzeltip yeniden yazabilir.
- **Mağaza yanıtı** — yorumun altında herkese görünür. Sorun çözüldüyse buraya yazın.

> **Olumsuz yorum, olumsuz olduğu için geri çevrilemez.** Yönetmelik (m.28/B) olumlu ve olumsuz
> yorumların ayrım yapılmadan en az bir yıl yayında kalmasını ister. Kendi ürününüze yorum
> yazmayın, yorum karşılığında indirim ya da hediye vermeyin.

---

## 7. Müşteriler (üyelik hesapları)

Müşteriler siteden `/hesap/` adresine girerek kendileri üye olur, siparişlerini
takip eder ve adreslerini yönetir. **Üyelik zorunlu değildir** — üye olmadan da
sipariş verilebilir.

**Müşteriler** sayfasında her üye için: ad, e-posta, telefon, kayıt tarihi,
sipariş sayısı ve toplam harcama görünür. Yapabilecekleriniz:

| Düğme | Ne yapar |
|---|---|
| **Siparişleri** | O müşterinin bütün siparişlerini listeler. |
| **Doğrulama gönder** | E-posta adresini doğrulamamış müşteriye yeni bağlantı yollar. |
| **Şifre sıfırla** | Müşteriye şifre belirleme bağlantısı gönderir. |
| **Askıya al / Aç** | Hesabı geçici olarak kapatır veya yeniden açar. |
| **Sil** | KVKK silme talebi için hesabı siler. |

> **Şifreler hakkında:** Müşteri şifreleri şifrelenmiş olarak saklanır; ne siz
> ne de başka biri bunları görebilir. Bir müşteri şifresini unuttuysa
> **Şifre sıfırla** düğmesini kullanın — yeni şifreyi yalnızca müşterinin
> kendisi belirler.

> **Hesap silmek siparişleri silmez.** Fatura ve sipariş kayıtları yasal
> saklama süresi boyunca (ticari defterler 10 yıl) durmaya devam eder.

---

## 8. Aboneler ve İYS

Sitedeki bülten formundan kaydolanlar burada listelenir. Durumlar:
**Onay bekliyor**, **Onaylı**, **Abonelikten çıktı**.

**Yasal zorunluluk (6563 sayılı Kanun):** Ticari elektronik ileti (toplu
e-posta, SMS) göndermeden önce onaylı alıcılarınızı **İleti Yönetim Sistemi’ne
(iys.org.tr)** yüklemeniz gerekir. Onay kaydı olmayan adreslere ileti
göndermeyin; her iletide çıkış (ret) bağlantısı bulunmalıdır.

- **Onaylı listeyi indir (İYS)** düğmesi, İYS’ye yüklenecek listeyi verir.
- Mağazada imzalı form alarak elle abone eklerseniz, onay kaydının bulunduğunu
  beyan eden kutuyu işaretlemeniz zorunludur.

---

## 9. Ayarlar

Buradaki bilgiler sipariş sayfasında, e-postalarda ve yasal metinlerde
**otomatik olarak** kullanılır. Eksik bırakmayın.

> **Kaydetme tek seferde olur.** Sayfadaki bütün bölümler (işletme, kargo,
> ödeme, mağaza, e-posta, yasal) tek bir **Ayarları kaydet** düğmesiyle birlikte
> kaydedilir. Herhangi bir bölümde eksik varsa **hiçbiri kaydedilmez**; sayfanın
> en üstünde kırmızı bir kutu çıkar ve eksiklerin tamamını madde madde yazar.
> Sayfa kendiliğinden o kutuya kayar, yazdıklarınız da formda kalır — sadece
> eksikleri tamamlayıp tekrar kaydedin. Güvenlik gereği yalnızca şifre alanları
> temizlenir; onları yeniden yazmanız gerekir.

### 9.1 İşletme ve yasal bilgiler

Ticaret unvanı, vergi dairesi ve numarası, adres, telefon ve e-posta
**mesafeli satış mevzuatı gereği zorunludur**. KEP adresi ve meslek odası
varsa doldurun.

**MERSİS no / Ticaret sicil no:** Mevzuat ikisinden **birini** ister.
Ticaret sicil numaranız yazar kasa fişinizin üstünde **“TİC SİC NO”** olarak
yazar ve hazır olarak girilmiştir (`07/171532`). 16 haneli MERSİS numaranız
varsa onu da ekleyebilirsiniz; yoksa MERSİS alanını boş bırakın.

**ETBİS:** E-ticaret yapan işletmelerin `etbis.ticaret.gov.tr` adresine kayıt
olması zorunludur. Aldığınız doğrulama bağlantısını ilgili alana yazın.

> **İşletme bilgileri hazır gelir.** Ticaret unvanı, yetkili, vergi dairesi,
> vergi numarası ve havale hesabı (banka, hesap sahibi, IBAN) vergi levhanıza
> göre önceden doldurulmuştur. Bu alanlardan birini boş bırakırsanız kayıtlı
> değer yerine bu hazır bilgi kullanılır; yazdığınız bir değer ise hiçbir zaman
> değiştirilmez.

> **Vergi / TC kimlik no alanı:** vergi levhanızdaki **vergi kimlik numarasını**
> yazın. Bu numara “Satıcı ve İşletme Bilgileri” sayfasında herkese açık olarak
> yayımlanır; vergi numaranız varken TC kimlik numaranızı yazmayın.

### 9.2 Mağaza

- **Mağaza sipariş alıyor** — kutunun işaretini kaldırırsanız site açık kalır
  ama sipariş alınmaz (tatil, sayım vb.). Gösterilecek mesajı da yazabilirsiniz.
- **Minimum sipariş tutarı**, **KDV oranı**, **“Stok azaldı” eşiği**.
- **Sipariş no ön eki** — sipariş numaralarının başındaki harfler (örn. `YOM`).

> **Mağazadaki arama kutusu.** Müşteri, mağaza bölümünün üstündeki kutuya
> yazarak ürün arar; marka, stok kodu (SKU) ve kategori adı da aranır.
> Bu yüzden ürün eklerken **Marka** ve **Stok kodu** alanlarını doldurmak
> aramayı belirgin şekilde güçlendirir. Marka alanı dolu ürün varsa,
> aramanın yanında bir **marka süzgeci** de otomatik olarak belirir.
> Müşteri ayrıca fiyata ve isme göre sıralayabilir, “Sadece stoktakiler”i
> seçebilir. Arama kutusuna yazıldığı anda kategori seçimi kendiliğinden
> “Tümü”ne döner, böylece bütün mağazada arama yapılır.

> **Ürün sayfası Türkçe ve İngilizce açılır.** Müşteri sitenin dilini İngilizce
> yaptıysa ürün sayfası da İngilizce açılır: ürün adı ve açıklaması için
> **İngilizce alanlar** kullanılır, boşsa Türkçesi gösterilir. Bu yüzden
> İngilizce ad ve açıklamayı doldurmanız sayfayı doğrudan iyileştirir. Sayfanın
> sağ üstündeki **English / Türkçe** bağlantısı dili değiştirir.

> **Ürün sayfası.** Müşteri mağazada bir ürüne tıkladığında o ürünün kendi
> sayfası açılır (`/urun/?id=...`). Bu sayfada ürünün bütün fotoğrafları,
> fiyatı, indirim oranı, stok durumu, **adet seçimi** (– / +), sepete ekleme
> düğmesi, kart taksit bilgisi, teslimat ve iade koşulları ile aynı
> kategoriden **benzer ürünler** yer alır. Sayfa kendiliğinden oluşur; ayrıca
> bir şey yapmanız gerekmez. Ürün sayfaları site haritasına da eklenir, yani
> Google ürünlerinizi tek tek bulabilir. Sayfayı zenginleştirmek için
> **Açıklama**, **Marka**, **Stok kodu**, **Hacim** alanlarını doldurun ve
> birkaç **ek fotoğraf** yükleyin.

> **“Şu an açık / Şu an kapalı” yazısı.** Sayfanın üstündeki bu bilgi
> çalışma saatlerine göre kendiliğinden değişir: Pazar hariç 08:00 – 20:00
> arasında yeşil yanıp söner, dışında kırmızı görünür. Elle açılıp
> kapatılmaz; saatleri değiştirmek için bize haber verin.

### 9.3 Kargo ve teslimat

- **Kargo ücreti** ve **ücretsiz kargo limiti** (0 yazarsanız ücretsiz kargo
  uygulanmaz).
- **Tahmini teslim süresi** — müşteriye gösterilen süre.
- **Kargo takip adresi** — içinde `{code}` yer tutucusu bulunmalıdır.
  Yurtiçi Kargo için:
  `https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={code}`
- **Mağazadan teslim alma** seçeneğini açıp açmamak size bağlıdır.
- **Ağır / tehlikeli ürün notu** — akü, antifriz gibi ürünlerde kargo ücretinin
  desiye göre değişebileceğini müşteriye bildirir.

### 9.4 Ödeme yöntemleri

| Yöntem | Ne gerekir |
|---|---|
| Havale / EFT | IBAN ve hesap sahibi unvanı zorunludur. |
| Kapıda ödeme | Hizmet bedelini yazabilirsiniz. |
| Mağazadan teslim alırken ödeme | Ek bilgi gerekmez. |
| **Kart ile ödeme (sanal POS)** | Banka onayı gerekir, aşağıya bakınız. |

**VakıfBank sanal POS kurulumu**

Banka başvurunuz onaylandığında:

1. **Sanal POS sağlayıcısı** olarak *VakıfBank Sanal POS* seçin.
2. Bankanın size verdiği **MerchantId**, **MerchantPassword**, **TerminalNo**
   ve **MerchantType** bilgilerini girin.
3. Önce **Test modu** işaretliyken bir deneme siparişi verin.
4. Her şey doğruysa test modunu kapatıp
   **Kredi / banka kartı ile online ödemeyi aç** kutusunu işaretleyin.

Bankaya vermeniz gereken adresler aynı sayfada yazılıdır (başarılı dönüş,
başarısız dönüş). Ayrıca **sunucu IP adresinizin bankada tanımlı olması** ve
sitede **SSL (https)** açık olması gerekir.

> Kart bilgileri **hiçbir zaman** sitede saklanmaz; müşteri kart bilgisini
> doğrudan bankanın sayfasına girer. Panelde kayıtlı banka şifresi de yıldızlı
> gösterilir.

### 9.5 E-posta adresleri

- **Sipariş bildirimlerinin gideceği e-posta** — yeni sipariş haberi buraya gelir.
- **Gönderen e-posta adresi** — müşterilere giden e-postalarda görünen adres.
  SMTP kullanıyorsanız **boş bırakın**: SMTP kullanıcı adınız gönderen olarak
  kullanılır. Çoğu sağlayıcı, gönderenin doğrulanmış posta kutusuyla aynı
  olmasını ister; farklı yazarsanız e-postalar reddedilebilir.

### 9.6 E-posta gönderimi (SMTP)

Sipariş onayları, kargo bildirimleri, üyelik ve bülten e-postaları buradaki
ayarla gönderilir. İki seçenek vardır.

**1) Sunucunun mail() fonksiyonu (varsayılan)**
E-postalar sitenin durduğu hosting sunucusundan çıkar. Alan adınızın posta
kutuları da aynı hostingdeyse genellikle sorunsuz çalışır.

**2) SMTP — posta sağlayıcınızın sunucusu**
Alan adınızın e-postaları **başka bir firmadaysa** (ör. TurkTicaret) bu seçeneği
kullanın. Aksi hâlde e-postalar çoğu zaman spam’e düşer veya hiç ulaşmaz.

Doldurulacak alanlar — hepsini **posta sağlayıcınızdan** isteyin:

| Alan | Açıklama |
|---|---|
| **Gönderim yöntemi** | “SMTP (posta sağlayıcınızın sunucusu)” seçin. |
| **SMTP sunucu adresi** | Sağlayıcınızın verdiği adres, ör. `mail.yildizotomarket.com`. |
| **Port** | 587 (STARTTLS) veya 465 (SSL). |
| **Güvenlik** | Port 587 ise STARTTLS, 465 ise SSL / TLS. |
| **Kullanıcı adı** | Posta kutusunun **tam adresi**, ör. `info@yildizotomarket.com`. |
| **Şifre** | O posta kutusunun şifresi. |
| **Bağlantı zaman aşımı** | 15 saniye yeterlidir. |
| **Sunucu sertifikasını doğrula** | İşaretli kalsın. Yalnızca sertifika hatası alırsanız kaldırın. |

**Şifre güvenliği:** şifre yalnızca sunucudaki `shop-data` klasöründe saklanır,
web üzerinden erişilemez ve kaydettikten sonra sayfada bir daha gösterilmez
(sadece `••••••••` görünür). Şifreyi değiştirmek istemiyorsanız alanı **boş
bırakın**, eski şifre korunur.

**Test:** ayarları kaydettikten sonra sayfanın altındaki **Test e-postası**
bölümünden bir adrese deneme mesajı gönderin. Gelmezse:

1. Spam klasörünü kontrol edin.
2. Aynı sayfadaki **Sistem durumu → Son e-posta kayıtları** bölümüne bakın;
   hatanın sebebi oraya yazılır (şifre asla yazılmaz).
3. Sık görülen hatalar:
   - *“Kullanıcı adı veya şifre reddedildi”* → kullanıcı adı tam e-posta adresi
     mi, şifre doğru mu?
   - *“Bağlanılamadı”* → sunucu adresi veya port yanlış.
   - *“TLS el sıkışması başarısız”* → port/güvenlik eşleşmiyor (587 ↔ STARTTLS,
     465 ↔ SSL) veya sağlayıcının sertifikası alan adınızla uyuşmuyor; ikinci
     durumda **Sunucu sertifikasını doğrula** kutusunu kaldırın.
   - *“Gönderen adresi reddedildi”* → “Gönderen e-posta adresi” alanını boşaltın.

### 9.7 Yasal

- **Cayma hakkı süresi (gün)** — en az 14.
- **Garanti açıklaması** — müşteriye gösterilen garanti metni.
- **İptal / iade durumunda ürünleri stoğa geri ekle**.

Değişiklikleri **Ayarları kaydet** düğmesiyle tamamlayın.

---

## 10. Yasal metinler

Ön Bilgilendirme Formu, Mesafeli Satış Sözleşmesi, İptal ve İade, Teslimat,
Garanti, KVKK Aydınlatma Metni, Çerez Politikası, Kullanım Koşulları ve
diğerleri **Ayarlar’daki bilgilerinizden otomatik üretilir**. Elle yazmanız
gerekmez.

Yapabilecekleriniz:

- Her belgeye **kendi ek hükümlerinizi** yazmak (metin kutusuna yazıp
  **Kaydet**).
- **Önizleme** bölümünden belgenin son hâlini görmek.
- **Sitede gör** ile müşterinin gördüğü sayfayı açmak.
- **Zorunlu kontrol listesi**nden eksiklerinizi görmek (✔ tamam, ✖ eksik).

> Bu metinler Türk mevzuatına göre hazırlanmış şablonlardır (6502 sayılı Kanun,
> Mesafeli Sözleşmeler Yönetmeliği, 6563 sayılı Kanun, 6698 sayılı KVKK).
> Yayına almadan önce bir hukuk danışmanına kontrol ettirmeniz önerilir.

---

## 11. Şifre

**Şifre** sayfasından mevcut şifrenizi ve iki kez yeni şifrenizi yazıp
**Şifreyi kaydet**’e basın.

Yeni şifre kuralları: **en az 10 karakter**, hem harf hem rakam içermeli.

Şifreniz yalnızca kendi hosting’inizde, geri döndürülemez biçimde şifrelenmiş
olarak saklanır. Kimse — biz de dâhil — şifrenizi okuyamaz.

---

## 12. Günlük iş akışı

**Her sabah (5 dakika):**

1. Panele girin, **Özet** ekranına bakın.
2. Havale bekleyen sipariş varsa banka hesabınızı kontrol edin; parası gelenleri
   **Ödeme alındı** yapın.
3. Yeni siparişleri “Hazırlanıyor” durumuna alın.

**Gün içinde:**

4. Paketleri hazırlayın, kargoya verin, **takip numaralarını** girin.
5. Tükenen ürünleri **stokta yok** yapın.

**Haftada bir:**

6. Fiyatları ve indirimleri gözden geçirin.
7. Yeni aboneleri İYS’ye yükleyin.
8. Sipariş CSV’sini indirip muhasebeye gönderin.

**Ayda bir / sezon başında:**

9. **Excel ile güncelle** sayfasından katalogu indirip depoda **sayım** yapın,
   sayılan adetleri girip geri yükleyin (bkz. bölüm 15).
10. Zam veya indirim dönemlerinde fiyatları yine aynı dosyadan toplu değiştirin.

---

## 13. Sık karşılaşılan sorunlar

**“Şifre hatalı” diyor ama şifrem doğru**
Hosting’deki `shop-data/admin.json` dosyası, daha önce değiştirilmiş bir şifreyi
tutuyor olabilir. cPanel Dosya Yöneticisi’nden bu dosyayı ve
`login-attempts.json` dosyasını silin; şifre `YildizOto2026!` olur.

**Ayarlar sayfasında yazdıklarım kaydedilmiyor**
Sayfanın **en üstüne** bakın: kırmızı kutuda “Ayarlar kaydedilmedi” yazıyorsa,
altındaki maddelerde eksiğin ne olduğu yazar. En sık görülenler:
- **Havale/EFT açıkken IBAN girilmelidir** — Ödeme yöntemleri bölümünde ya IBAN
  yazın ya da Havale/EFT kutusunun işaretini kaldırın.
- **En az bir ödeme yöntemi açık olmalı**.
- **SMTP seçiliyken sunucu adresi / kullanıcı adı / şifre zorunludur** — E-posta
  gönderimi bölümünü eksiksiz doldurun.
Eksikler düzeltilip tekrar kaydedildiğinde bütün bölümler birlikte kaydedilir.

**“Geçersiz istek” veya “Oturum çerezi saklanamadı”**
- Tarayıcınızda çerezleri açın, gizli sekme kullanmayın.
- Siteye hep aynı adresten girin: **www’li ve www’siz** adresleri karıştırmayın.
- Adresi `https://` ile açın.
- Sorun sürerse cPanel’den `shop-data/sessions` klasörünü silin.

**E-posta gitmiyor**
1. **Ayarlar** sayfasının altındaki **Test e-postası** bölümünden deneme
   gönderin; hemen altındaki **Son e-posta kayıtları** hatanın sebebini yazar.
2. Alan adınızın posta kutuları başka bir firmadaysa (ör. TurkTicaret)
   **Ayarlar → E-posta gönderimi** bölümünden **SMTP**’yi seçip sağlayıcınızın
   sunucu bilgilerini girin. Ayrıntılar için bkz. [9.6](#96-e-posta-gönderimi-smtp).
3. Gönderen adresini SMTP kullanıcı adınızdan farklı yazmayın; en iyisi
   **Gönderen e-posta adresi** alanını boş bırakmaktır.
4. E-postalar gidiyor ama spam’e düşüyorsa alan adınızın **SPF** kaydına
   gönderim yapan sunucuyu ekletin.

**Fotoğraf yüklenmiyor**
Dosya 8 MB’tan büyük olabilir veya biçimi desteklenmiyordur. Yalnızca JPG, PNG
ve WEBP kabul edilir.

**Ürün sitede görünmüyor**
Ürün formunda *Sitede göster (satışta)* kutusu işaretli mi? Stok sıfır mı?
*Stokta yok olarak işaretle* açık mı? Ayarlar’da *Tükenen ürünleri mağazada
tamamen gizle* açık mı?

**Kategori silinmiyor**
İçinde ürün vardır. Önce o ürünleri başka bir kategoriye taşıyın.

**Mağaza “sipariş almıyor” diyor**
**Ayarlar → Mağaza → Mağaza sipariş alıyor** kutusunu işaretleyin.

---

## 14. Fotoğraf dönüştürücü (PNG / JPG → WEBP)

Üst menüdeki **Fotoğraf dönüştürücü** sayfası, elinizdeki PNG ve JPG
fotoğrafları **WEBP** biçimine çevirir: aynı görüntü, çoğu zaman %90’dan fazla
küçük dosya. Böylece fotoğraflar hızlı açılır ve yükleme sınırına takılmaz.

1. **Fotoğraf dönüştürücü** sayfasını açın.
2. Fotoğrafları kutunun üzerine sürükleyin veya **Dosya seç** ile seçin.
3. İsterseniz **en uzun kenar** (varsayılan 1600 piksel) ve **kalite**
   (varsayılan %86) değerlerini değiştirin.
4. Her fotoğrafın altındaki **İndir** düğmesiyle tek tek, **Hepsini indir** ile
   topluca bilgisayarınıza kaydedin.
5. İndirdiğiniz WEBP dosyalarını ürün formunda fotoğraf olarak kullanın.

> **Fotoğraflarınız hiçbir yere gönderilmez.** Dönüştürme tamamen kendi
> bilgisayarınızda, tarayıcının içinde yapılır; sunucuya hiçbir dosya
> yüklenmez. İnternet bağlantınız yavaş olsa bile hızlı çalışır.

> Ürün eklerken fotoğraflar **zaten otomatik** olarak küçültülüp çevriliyor.
> Bu araç, fotoğrafları önceden hazırlamak için: örneğin tedarikçiden gelen
> büyük görselleri toplu çevirmek ya da kendi arşivinizi küçültmek.

## 15. Excel ile toplu güncelleme

Üstteki **Excel ile güncelle** sayfası iki işi yapar: bütün katalogu Excel
dosyası olarak indirir, doldurduğunuz dosyayı geri alıp **fiyat ve stokları
toplu olarak** günceller. Tek tek ürün açmanıza gerek kalmaz.

### Envanter (sayım) nasıl yapılır

1. **Excel ile güncelle** sayfasını açın, **Excel indir** düğmesine basın.
   `urunler-2026-12-19.xlsx` gibi bir dosya iner.
2. Dosyayı açın (Excel, LibreOffice veya Google E-Tablolar) ve **yazdırın**.
   Başlık satırı dondurulmuştur, her sayfada görünür.
3. Depoda sayımı yapın, saydığınız adetleri kâğıda yazın.
4. Dosyaya dönün, saydığınız adetleri **“Sayılan adet”** sütununa girin.
   Bu sütun sırf bunun için boş bırakılmıştır.
5. Dosyayı kaydedin, **Excel ile güncelle** sayfasından yükleyin.
6. Ekranda **değişiklik listesi** çıkar: hangi üründe ne eskiydi, ne olacak.
   **Değişiklikleri uygula** derseniz siteye yazılır, **Vazgeç** derseniz
   hiçbir şey değişmez.

> **“Sayılan adet” yazdığınız ürünlerde stok takibi kendiliğinden açılır.**
> Böylece her siparişte stok düşer ve sıfırlanınca ürün “stokta yok” olur.

### Toplu fiyat değişikliği

Aynı yol fiyat için de geçerli: dosyayı indirin, **Normal fiyat** (ve
isterseniz **İndirimli fiyat**) sütunlarını değiştirip yükleyin. Excel’in
kendi işlevlerini kullanabilirsiniz — örneğin bütün fiyatlara %10 zam için
boş bir sütuna `=J2*1,10` yazıp aşağı çekin, çıkan değerleri **Normal fiyat**
sütununa “değer olarak” yapıştırın.

### Hangi sütunlar değiştirilebilir

| Değiştirilebilir | Değiştirilemez |
|---|---|
| Ürün adı (TR/EN), marka, SKU, barkod, hacim | **Kod** — ürünün kimliği |
| Kategori, alt kategori | |
| Fotoğraf (yol) — bkz. aşağıdaki not | |
| Normal fiyat, indirimli fiyat, indirim tarihleri | |
| Stok takibi, stok adedi, sayılan adet | |
| Stokta yok, sitede, öne çıkan, kargo bedava, cayma hakkı dışı | |
| Desi, açıklama (TR/EN) | |
| Grup, seçenek (TR/EN) — çeşitler, bkz. 4.6 | |

### Bilinmesi gerekenler

- **Boş hücre “değiştirme” demektir.** Yalnızca **İndirimli fiyat** sütununu
  boşaltırsanız o üründeki indirim kaldırılır.
- **Kod sütununu değiştirmeyin.** Ürünler bu kodla bulunur; kodu tanınmayan
  satırlar atlanır ve size liste hâlinde bildirilir.
- **Başlık satırını silmeyin.** Gereksiz sütunları silebilir, sütunların
  yerini değiştirebilirsiniz; başlıklar aynı kaldıkça sistem onları tanır.
- Fiyatı `1250` ya da `1.250,50` biçiminde yazabilirsiniz; `₺` yazmanız
  gerekmez. “evet / hayır” yerine `1 / 0` veya `var / yok` da olur.
- **Bu sayfa ürün silmez.** Silme işlemi yalnızca **Ürünler** sayfasından
  yapılır. Ürün *ekleme* ise artık buradan da yapılabilir — bkz. aşağıdaki
  “Excel ile toplu ürün ekleme”.
- Anlaşılmayan bir hücre (örneğin fiyat yerine yazı) o hücre atlanarak
  bildirilir; satırın geri kalanı yine de uygulanır.
- Excel yerine **CSV** de yükleyebilirsiniz. Eski `.xls` dosyalarını önce
  Excel’de açıp **.xlsx** olarak kaydedin.

> **Hiçbir şey siz onaylamadan değişmez.** Dosyayı yükledikten sonra önce
> karşılaştırma listesini görürsünüz; **Uygula** demeden katalog olduğu gibi
> kalır.

### Excel ile toplu ürün ekleme

Yeni bir marka ya da bütün bir seri geldiğinde ürünleri tek tek yazmak yerine
hepsini Excel’de hazırlayıp bir kerede ekleyebilirsiniz.

**Nasıl yapılır**

1. **Excel indir** ile katalogu indirin; başlık satırı hazır gelsin.
2. Alttaki boş satırlara yeni ürünleri yazın. Her satırda **en az** şu üç
   sütun dolu olmalı:
   - **Kod** — ürünün kimliği. Kendiniz verirsiniz; örneğin `rbw-90108`.
     Küçük harf, rakam ve kısa çizgi kullanın.
   - **Ürün adı (TR)**
   - **Kategori**
3. Geri kalan sütunları (fiyat, marka, SKU, açıklama, alt kategori…)
   doldurabildiğiniz kadar doldurun; boş bıraktıklarınız sonra panelden
   tamamlanabilir.
4. Dosyayı yükleyin. Listenin başında **“… yeni ürün açılacak”** uyarısı ve
   açılacak ürünlerin adları görünür. Yeni satırlar listede **YENİ**
   etiketiyle işaretlenir.
5. Listeyi gözden geçirip **Uygula** deyin.

**Bilmeniz gerekenler**

- **Yeni ürünler “sitede değil” olarak açılır.** Fotoğrafını ve fiyatını
  ekleyip **Ürünler** sayfasından yayına almadan müşteri göremez. Böylece
  yarım kalmış bir kayıt yanlışlıkla satışa çıkmaz.
- **Fotoğraf Excel’den eklenemez.** Ürünler sayfasından tek tek yüklenir.
- **Kodu yanlış yazarsanız yeni ürün açılır.** Var olan bir ürünü
  güncellemek isterken kodda harf hatası yaparsanız, sistem onu yeni ürün
  sanar. Bu yüzden uygulamadan önce **“yeni ürün açılacak”** listesine mutlaka
  bakın: tanımadığınız bir ad varsa dosyada kod hatası vardır.
- **Kod yazmazsanız** ürün adından bir kod üretilir. Yine de kodu kendiniz
  yazmanız daha güvenlidir.
- **Adı veya kategorisi boş olan satır açılmaz**, atlanan satırlar arasında
  nedeniyle birlikte bildirilir.
- Çeşitli ürünler (renk, amper, ölçü) için **Grup** ve **Seçenek**
  sütunlarını da aynı dosyada doldurabilirsiniz; bkz. 4.6.

### Aynı fotoğrafı birçok ürüne vermek

Fotoğraf dosyası **panelden yüklenir**; Excel’e dosya konulmaz. Ama yüklenmiş
bir fotoğrafın **yolunu** Excel’deki **Fotoğraf (yol)** sütununa yazabilirsiniz.
Böylece aynı görseli yüzlerce ürüne tek dosyada verirsiniz.

1. Fotoğrafı bir ürüne normal yoldan yükleyin (**Ürünler → ürünü açın**).
2. **Excel indir** deyip o ürünün satırındaki **Fotoğraf (yol)** hücresini
   kopyalayın — `/shop-data/uploads/...webp` gibi bir yoldur.
3. Aynı görseli isteyeceğiniz bütün satırlara yapıştırın ve dosyayı yükleyin.

> Yalnızca **sitenizde gerçekten duran** bir resim dosyasının yolu kabul edilir.
> Olmayan bir dosya, site dışındaki bir adres veya resim olmayan bir dosya
> yazarsanız o hücre atlanır ve size bildirilir; ürünün fotoğrafı değişmez.

## 16. Yedekleme

Bütün verileriniz (ürünler, siparişler, müşteriler, ayarlar, fotoğraflar)
hosting’inizdeki tek bir klasörde durur:

```
shop-data/
```

**Ayda bir** bu klasörü cPanel Dosya Yöneticisi’nden sıkıştırıp (ZIP)
bilgisayarınıza indirin. Bir sorun olduğunda yedeği geri yüklemek yeterlidir.

Bu klasörü asla silmeyin ve içeriğini elle düzenlemeyin.

---

*Yıldız Oto Market · Kanal Mah. Ahmet Vefik Paşa Cd. No: 26/A, 07080 Kepez /
Antalya · 0242 332 00 55 · info@yildizotomarket.com*
