# Yıldız Oto Market — v4 kurulum ve kullanım kılavuzu

Bu sürümde siteye **gerçek bir sipariş sistemi**, **genişletilmiş yönetim paneli** ve
**Türk mevzuatına uygun yasal altyapı** eklendi. Veritabanı gerekmez; her şey cPanel’deki
dosyalar üzerinde çalışır.

---

## 1. Kurulum (cPanel)

1. Zip içeriğini `public_html` klasörüne açın (mevcut dosyaların üzerine yazın).
2. `shop-data/` klasörünü **silmeyin ve üzerine yazmayın** — ürünleriniz, siparişleriniz,
   aboneleriniz ve ayarlarınız orada durur. Klasör yoksa ilk kullanımda otomatik oluşur.
3. PHP sürümü **8.0 veya üzeri** olmalıdır (cPanel → MultiPHP Manager).
4. cPanel → SSL/TLS Status üzerinden **AutoSSL**’i açın. Ardından `.htaccess` dosyasındaki
   şu iki satırın başındaki `#` işaretlerini kaldırın:

   ```
   RewriteCond %{HTTPS} off
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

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

Ödeme yöntemleri: **Havale/EFT**, **kapıda ödeme** (hizmet bedelli), **mağazada ödeme**.
Kredi kartı ile online ödeme için sanal POS (iyzico, PayTR veya banka POS’u) anlaşması gerekir;
anlaşma yapıldığında entegrasyon eklenebilir.

---

## 4. Kargo (Yurtiçi Kargo)

- Kargo ücreti, ücretsiz kargo limiti ve tahmini teslim süresi Ayarlar’dan değiştirilir.
- Sipariş detayında **takip numarasını** girip kaydettiğinizde sipariş “Kargoya verildi” olur
  ve müşteriye takip bağlantısı e-posta ile gider.
- Takip adresi şablonu: `https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={code}`
  (başka kargo firmasına geçerseniz bu adresi değiştirin; `{code}` yer tutucusu kalmalıdır).

---

## 5. Aboneler ve ticari elektronik ileti (6563 / İYS)

- Sitenin alt kısmındaki bülten formu **çift onaylıdır**: kayıt sonrası e-postadaki bağlantıya
  tıklanmadan abone “onaylı” sayılmaz.
- Onay kaydı (tarih, IP özeti, onay metni) saklanır — ispat yükümlülüğü için gereklidir.
- **Onaylı listeyi indir (İYS)** düğmesiyle aldığınız CSV’yi iys.org.tr’ye yüklemelisiniz.
  İYS kaydı olmadan ticari elektronik ileti göndermek idari para cezasına tabidir.
- Her abonenin çıkış bağlantısı: `/abonelik/?cikis=TOKEN` — gönderdiğiniz her iletide bulunmalıdır.

---

## 6. Yasal metinler (`/yasal/`)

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

---

## 7. E-posta gönderimi

Sistem cPanel’in `mail()` fonksiyonunu kullanır. Spam’e düşmemesi için:

- cPanel → Email Accounts’tan `no-reply@alanadiniz.com` hesabı açın ve bu adresi
  Ayarlar → “Gönderen e-posta adresi” alanına yazın.
- Alan adınız için **SPF** ve **DKIM** kayıtlarını cPanel → Email Deliverability üzerinden etkinleştirin.
- Gönderim kayıtlarını Ayarlar → Sistem durumu bölümünden görebilirsiniz.

---

## 8. Dosya yapısı

```
index.html             Vitrin (React) — değiştirilmedi, yalnızca <head>’e eklenti yapıldı
site-extras.js         Çerez bandı, yasal alt bant, bülten formu, "Siparişi tamamla" düğmesi
api/lib.php            Ortak çekirdek
api/lib/               settings · products · orders · subscribers · mailer · legal · page
api/products.php       Mağaza kataloğu (JSON)
api/subscribe.php      Bülten kaydı
siparis/               Sipariş tüneli (sepet → bilgiler → onay)
siparis-takip/         Müşteri sipariş takibi
abonelik/              Abonelik onay / çıkış
yasal/                 Yasal metinler
admin/                 Yönetim paneli (index.php + pages/)
shop-data/             VERİLER — yedekleyin, silmeyin (web’den erişime kapalıdır)
```

## 9. Yedekleme

Haftada bir cPanel Dosya Yöneticisi’nden `shop-data/` klasörünü sıkıştırıp indirin.
Bu klasörde ürünler, siparişler, aboneler, ayarlar ve yüklenen fotoğraflar bulunur.
