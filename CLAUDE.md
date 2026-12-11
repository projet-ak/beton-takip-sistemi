# CLAUDE.md — Proje Hafızası & Geliştirme Rehberi

Bu dosya, gelecekteki Claude oturumları için projenin tam haritasını, iş akışlarını,
konvansiyonları ve dağıtım sürecini içerir. Yeni bir görevden önce **bunu oku**.

---

## 1. Proje Özeti

**ERN Holding — Beton & Demir Takip Sistemi.** Saf PHP (PDO/MySQL) + Bootstrap 5.3
tabanlı, **çok modüllü** irsaliye/sevkiyat takip uygulaması.

- **Beton modülü** = kök dizin (`/`). Hazır beton irsaliyeleri, raporlar. ⚠ **Onay akışı 2026-10-26'da KALDIRILDI** (bkz. §4 başı).
- **Demir modülü** = `demir/` alt klasörü. İnşaat demiri (rebar) sipariş→sevkiyat→kantar→
  taşerona teslim (tutanak)→icmal zinciri. **Ayrı veritabanı** kullanır.
- **Seramik modülü** = `seramik/` alt klasörü. Seramik ambar giriş/çıkış + canlı stok.
  **Ayrı veritabanı** (`takbulut_seramik`, `SERAMIK_DB_NAME`). Tablolar `seramik_` önekli.
  Stok = **AMBAR MEVCUT'a sabit** (SAYIM−GİDEN) + elle giriş − elle çıkış (Excel log'ları
  SAYIM/GİDEN'de zaten sayılı olduğundan stoka eklenmez). `includes/db_seramik.php` → `$pdoSeramik`.
  Sayfalar: index(dashboard + aylık giriş/çıkış Chart.js trendi) · girisler/giris_form · cikislar/cikis_form · stok · paletler ·
  import (Giriş/Çıkış/Mevcut/Palet tam yenileme) · malzemeler/firmalar/taseronlar · kurulum_seramik · **zayiat** (malzeme bazlı teorik m² vs ambar çıkışı; limit varsayılan %7; tablo `seramik_metraj` runtime). raporlar'a **PDF/Yazdır** (ERN Taahhüt logolu) eklendi. raporlar (Chart.js + Excel: tür/malzeme stok, aylık giriş/çıkış).
  Malzeme eşleşmesi `sr_norm()` (I/İ katlama, *→X). `seramik/_ortak.php` ortak yardımcılar.
- **Depo modülü** = `depo/` alt klasörü. Sarf malzeme + demirbaş + el aletleri stok/zimmet takibi.
  **Ayrı veritabanı** (`takbulut_depo`, `DEPO_DB_NAME`). Tek tablo `depo_kalemler` (kategori ENUM
  `demirbas`/`sarf`/`el_aleti`). **Stok = SAYIM + GELEN − GİDEN** (kalem defteri modeli; ayrı log yok).
  `includes/db_depo.php` → `$pdoDepo`. **Hareket defteri** `depo_hareketler` (tur giris/cikis × kaynak depo/taseron;
  tarih, belge_tarihi, belge_no [irsaliye no / fiş no], malzeme, ozellik, birim, miktar, firma [gönderen/çıkış
  yapılan/taşeron], teslim_alan, onay, lokasyon, aciklama, elle [günlük kayıt], kalem_id [stok bağı], hurda [hurdaya ayırma çıkışı — Hurdalar filtresi/rozeti/KPI; hurda satırında **imzalı evrak yükleme** `evrak_url` → `uploads/depo_hareket/{id}/`]) — `depo_kalemler` stoğun FOTOĞRAFI, `depo_hareketler`
  o stoğu oluşturan TEK TEK HAREKETLER. Sayfalar: index(dashboard: kategori kartları + mali değer KPI +
  tükenen liste + **hareket özeti/son hareketler/en çok hareket gören firmalar**) · kalemler(kategori bazlı liste,
  ?k=demirbas|sarf|el_aleti, arama, stok/tutar) · kalem_form(ekle/düzenle; düzenlemede **Hurdaya Ayır** butonu → sebep/miktar/teslim alan formu → hurda çıkışı + stok düşümü + HURDAYA AYIRMA TUTANAĞI) · **hareketler**(giriş/çıkış defteri:
  tür/kaynak/firma/tarih aralığı/serbest metin filtreleri + KPI + sayfalama + Excel; elle kayıtlarda düzenle/sil;
  **her harekete belge ekleme** [girişte irsaliye/fatura, çıkışta imzalı fiş — evrak_url artık hurdaya özel değil];
  malzeme adı tıklanır → malzeme_ekstre) · **malzeme_ekstre**(malzeme kartı/İZAH: sayım bazı + tarih sıralı hareketler
  + yürüyen bakiye; bakiye eksiye düşerse kırmızı satır + "sayım öncesi stok VEYA giriş kaydı eksik" açıklama bandı —
  "olmayan ürünü nereden verdiniz?" sorusunun cevabı; stok kartı eşleşmesi dp_mal_norm ile, benzer ad önerileri) ·
  **lokasyonlar**(alan/raf bazlı stok akordeonu [kalem+stok+mali değer] + sahaya çıkışların lokasyon özeti) ·
  **firma_ekstre**(firma/taşeron seç → firmadan gelen / firmaya verilen; malzeme bazlı net + tarihli döküm) · **hareket_form**(günlük elle giriş/çıkış: `elle=1` işaretli — Excel tam yenilemesinde KORUNUR [import `elle=0` siler];
  **aranabilir malzeme açılır menüsü** — sayfanın kendi JSON ucu `?kalem_ara=` → `dp_kalem_ara()`: süzme SQL LIKE ile DEĞİL
  PHP'de `dp_mal_norm` ile (Türkçe harf duyarsız: "ampul"→"Ampül"; LIKE'ta 'İ' i/ı ile eşleşmediğinden kayıtlar sessizce
  düşüyordu), kelime sırası serbest ("salter kompakt 200"→"Tmş Kompakt Şalter 200 A"), ad başı→ad içi→özellik/kod sıralı,
  satırda stok+birim rozeti · kategori · lokasyon; ok tuşları/Enter/Esc, ⌄ düğmesi en çok stoklu 25 kalemi açar. Seçimde
  özellik/birim/lokasyon boşsa otomatik dolar, `kalem_id` gizli alana yazılır, **"stok kalemine işle"** onay kutusu
  etkinleşir (kapatılırsa yalnız deftere yazılır) ve çıkışta **"bu çıkıştan sonra kalan"** canlı hesaplanır — eksiye
  düşerse kırmızı uyarı. Kayıt → **hareket_sonuc.php**) ·
  **hareket_sonuc**(İŞLEM SONU ekranı: kayıt özeti + **fişin tüm kalemleri** tablosu, "Çıkış Fişini Yazdır",
  **"Aynı fişe malzeme ekle"** [fiş no/tarih/firma/teslim alan/onay/lokasyon URL ile forma taşınır → yalnız malzeme+miktar
  girilir; formda bilgi bandı], **imzalı fişi GERİ YÜKLE** (`dp_evrak_kaydet` → `uploads/depo_hareket/{id}/`, belge fişin
  TÜM satırlarına bağlanır) ve fişin iframe ön izlemesi) ·
  **hareket_tutanak**(A4 belge, **ERN Taahhüt** logolu: giriş=TESLİM ALMA TUTANAĞI, çıkış=**DEPO MALZEME ÇIKIŞ FİŞİ**,
  hurda=HURDAYA AYIRMA TUTANAĞI. **Bir fiş = bir belge**: `dp_fis_satirlari()` [tür+kaynak+hurda+belge no+tarih+firma]
  ile aynı fişin bütün kalemleri tek sayfada listelenir + TOPLAM satırı + sahada elle yazmak için 8'e kadar boş satır;
  fiş no yoksa belge no DEP-C-00001 üretilir; `gomulu=1` araç çubuğunu gizler [ön izleme çerçevesi]) · import(**ÇOKLU DOSYA** `dosya[]` multiple — 7 sayfa/bölüm: DEMİRBAŞLAR/
  SARF MALZEME/EL ALETLERİ → stok, MALZEME GİRİŞ-ÇIKIŞ + TAŞERON MALZEME GİRİŞ-TESLİMAT → hareket; her biri kendi
  türünde tam yenileme, dosyada olmayan sayfaya dokunulmaz — takip 2026-08'den beri **4 AYRI dosya** geliyor
  [Demirbaş Takip / Sarf Malzeme Stok (sarf+el aletleri) / Malzeme Takip (giriş+çıkış) / Sarf Taşeron Teslimat],
  **4'ü birden seçilip tek seferde yüklenir**; her dosya `dp_import_dosya()` ile kendi transaction'ında işlenir (çekirdek `depo/_import.php` — kök `toplu_yukleme.php` da bunu çağırır; sarf sayfası adı kesik gelir: "…SARF MALZ") (biri
  bozuksa diğerleri yine aktarılır), aynı bölüm iki dosyada varsa son işlenen esas + uyarı. Dosya başına **veri
  doğrulama raporu** (`kontrol`: ok/uyari/bilgi + satır listesi `<details>`): Excel özet hücreleri sağlaması
  [DEMİRBAŞLAR "STOK MALİ DEĞERİ", SARF "KALEM SAYISI"], **STOK sütunu = SAYIM+GELEN−GİDEN** satır satır, eksi stok,
  sarf/el aleti mükerrer ad+özellik kartı (demirbaşta yapılmaz — aynı adlı 20 ayakkabılık gerçektir, MALZEME KODU da
  benzersiz değil), boş birim/birim fiyat, hareketlerde okunamayan miktar ("1X5", "PALET" → 0 yazılır, ham değer
  açıklamaya `[Miktar: 1X5]` eklenir) / tarih, boş firma-fiş no-onay sayıları, **aynı tarih+belge+malzeme+miktar tekrarı**
  (Excel'de çift giriş şüphesi; hepsi aktarılır, Excel esas). Bölüm bazında son yükleme `depo_import_log`
  (bolum/dosya/satir/kullanici/created; `dp_import_log_kur` _ortak + kurulum) — sayfadaki "Bölümler ve son yükleme"
  tablosu hangi dosyanın ne zaman yüklendiğini gösterir, bu yüklemede yenilenenler yeşil. 2026-09-03 dosyalarıyla
  doğrulandı: 1809 demirbaş (mali 14.664.437,90 TL Excel'le birebir) / 609 sarf (fiyat girilmemiş, mali 0) / 26 el aleti /
  1449+1955 depo giriş-çıkış / 511+854 taşeron giriş-teslimat; taşeron teslimatta 2025 tarihli mekanik ekipman satırları gerçektir) · raporlar (KPI'lar [kalem/mali değer/tükenen/hurda/zimmet] + kategori/disiplin mali değer grafikleri + **aylık giriş-çıkış hareket trendi** + firma bazlı çıkış + en değerli / **en çok çıkan** malzemeler + **el aletleri zimmet dağılımı** + tükenenler; **4 ayrı Excel** [özet/değerli/çok çıkan/tükenen] + **ERN Taahhüt logolu PDF/Yazdır**) · kurulum_depo. El aletleri: fiyat/disiplin yok, **Seri No + Zimmetli Kişi** var. Demirbaş/
  sarf: birim fiyat → **mali değer** (STOK × B.Fiyat). `depo/_ortak.php` (dp_sayi, DP_KATEGORI, dp_ozet, dp_mal_norm, **dp_kalem_ara** [malzeme açılır menüsü aramasi],
  **dp_fis_satirlari** [aynı fişin satırları], **dp_evrak_kaydet** [imzalı belgeyi fişin tüm satırlarına bağlar],
  **dp_evrak_bagi_kaldir/dp_evrak_dosya_temizle** [dosya birden çok satıra bağlı olabildiğinden diskten yalnız
  SON bağ koptuğunda silinir], dp_import_log_kur).
- **Akaryakıt modülü** = `akaryakit/` alt klasörü. Şantiye mazot (dizel) stok + araç/makine bazında
  aylık tüketim takibi. **Ayrı veritabanı** (`takbulut_akaryakit`, `AKARYAKIT_DB_NAME`).
  `includes/db_akaryakit.php` → `$pdoAkaryakit`. Tablolar: `akaryakit_araclar` (araç/makine kaydı,
  anahtar = **Şoför + Cinsi** normalize, get-or-create), `akaryakit_donemler` (ay bazlı stok:
  **Devir + Gelen = Toplam; Toplam − Kullanılan = Kalan**; her ayın Kalan'ı sonraki ayın Devir'i =
  zincir; + `gunluk` JSON: üst bloktan günlük seriler `{gelen:{gün:Lt}, kullanilan:{gün:Lt}}` —
  YENİ GELEN satırının gün hücreleri mazotun geldiği günü, KULLANILAN satırınınki o günün toplam
  tüketimini verir [gün d → col 7+2d 0-based]; stok.php'de **Günlük Akış** modali gün gün
  gelen/kullanılan/kalan gösterir, günlük gelen toplamı aylıktan farklıysa uyarır — Excel'de geliş
  günleri çoğu ay girilmemiş), `akaryakit_tuketim` (dönem×araç: aylık tüketim/çalışma/ortalama/okumalar + **günlük 31
  günün Mazot/Km detayı JSON** `gunluk`), `akaryakit_tutanak` (aylık imzalı tüketim raporu satırları).
  Sayfalar: index(dashboard: stok KPI + aylık tüketim/kalan grafik + firma doughnut + en çok tüketen) ·
  **hareketler**(GÜNLÜK HAREKET DEFTERİ — "bugün tanka ne geldi, hangi araca ne verildi" tek ekranda.
  **ÜÇ kaynak birleşir, veri kopyalanmaz**: (1) **EXCEL günlük hücreleri** `ak_excel_gunluk()` — çıkış =
  `akaryakit_tuketim.gunluk` `[{g,mz,km}]` × araç (tarih = dönem yıl-ay + gün; **km=0 Excel'de
  "girilmemiş"** → sayaç "—"), giriş = `akaryakit_donemler.gunluk.gelen` `{gün:Lt}`; (2) ELLE giriş →
  yeni tablo `akaryakit_girisler` (tarih, belge_no [irsaliye/fiş], tedarikci, plaka [tanker], miktar_lt,
  birim_fiyat, tutar [boşsa miktar×fiyat], teslim_alan, aciklama, **evrak_url** → `uploads/akaryakit_giris/{id}/`);
  (3) ELLE çıkış → `akaryakit_cikislar` (cikislar.php'nin tablosu, olduğu yerden okunur).
  **Excel esastır → elle↔Excel EŞLEŞTİRME**: elle satır aynı tarih + aynı araç (girişte aynı tarih) +
  aynı miktar (±0,5) Excel satırıyla eşleşirse `sayilir=false` olur — listede soluk, "Excel'e işlendi ✓"
  rozeti, toplama/bakiyeye GİRMEZ (aynı litre iki kez sayılmaz); eşleşmeyen elle satır sayılır ve
  "Excel'de yok" rozetiyle ay sonunda Excel'e aktarılacaklar listesini verir (KPI + bantta adet/Lt).
  **SENTETİK "Excel özet" satırları**: Excel'de çoğu ay YENİ GELEN'in geliş günü yazılmaz (yalnız aylık
  toplam) ve araç satırlarında detayı olmayan tüketim olabilir; aylık özet − günlük hücreler farkı satır
  olarak eklenir (geliş ayın 1'ine, açıklanamayan tüketim ayın sonuna; `sentetik=1`, italik, mavi rozet)
  — aksi halde ay sonu bakiyesi Excel KALAN'ından sapıyordu (Ağustos −689 görünüyordu, Excel 9.272).
  Gerçek dosyayla doğrulandı: **Ocak–Ağustos 2026'nın 8 ayında defter sonu = Excel KALAN birebir**.
  **Yürüyen bakiye** açılışı `ak_defter_acilis()`: ay seçili + Excel dönemi → **Excel DEVRİ**; serbest
  tarih aralığı → başlangıç ayının Excel devri + ay başından başlangıca kadarki hareketler (dönem yoksa
  defterin tamamı). ⚠ Tür/araç süzgeci açıkken **bakiye sütunu gizlenir** (hareketlerin bir kısmı
  listede olmadığından yanıltırdı). **Mutabakat bandı**: Excel aylık özet ↔ Excel günlük hücreler
  (tutmuyorsa kırmızı + sentetik satır açıklaması) + Excel'de olmayan elle kayıt sayısı.
  **Varsayılan görünüm TÜMÜ** (zincir en eski Excel döneminin devriyle başlar, her ay sonu Excel KALAN'a iner);
  **Dönem** açılır menüsü = Excel dönem adları (OCAK 2026…) + yalnız elle kaydı olan aylar ("… (yalnız elle)"),
  `?ay=YYYY-MM` ile taşınır. Filtreler dönem | tarih aralığı / tür / araç / serbest arama (Excel satırlarında ak_norm ile) + KPI +
  Excel dışa aktarma [Kaynak/Durum sütunlu, bakiye yalnız sayılanla ilerler]. ⚠ Kaynak dosyada
  "EYLÜL 2026" sayfasının A1 başlığı "AĞUSTOS 2026" kalmış (kopyalanıp düzeltilmemiş) — import dönemi
  **sayfa adından** aldığı için sorun çıkarmaz) ·
  aylik(dönem seçmeli araç tüketim tablosu + günlük detay modal) · stok(dönem zinciri, uyuşmayan geçiş
  kırmızı, elle düzelt) · **cikislar**(günlük mazot çıkışı: araç seçimi otomatik doldurur, ay filtresi + KPI;
  tablo `akaryakit_cikislar` runtime+kurulum, **imzalı evrak yükleme** `evrak_url` → `uploads/akaryakit_cikis/{id}/`; stok zincirine KARIŞMAZ — Excel esastır, ay sonunda Excel'e işlenir) ·
  **cikis_tutanak**(sahadaki basılı AKARYAKIT ÇIKIŞ FİŞİ'nin [EYS.ABR.01.FR.05] birebir kopyası: Projesi satırı=açıklama, şirket/kiralık/taşeron kutucukları=arac_tipi, sayaç plakalıysa KİLOMETRE değilse Ç.SAATİ satırına; ERN Taahhüt logolu, AKY-C-00001 no) ·
  araclar/arac_form(CRUD; listede Toplam Tüketim'e tıklayınca **Yakıt Geçmişi modali** — AJAX `?gecmis=arac_id`, dönem dönem + gün gün "kim ne zaman ne kadar aldı" tarihli döküm, günlük detay girilmemiş aylar not düşülür) · tutanaklar + tutanak_pdf(A4) · raporlar (Chart.js + Excel: aylık tüketim, firma/araç bazlı) · import · kurulum_akaryakit.
  Import: aylık sayfalar (OCAK 2026…) + TUTANAK sayfaları **dönem bazlı tam yenileme**; sayfa altındaki **imza bloğu** (DEPO ŞEFİ…/MALİ İŞLER ŞEFİ:/İMZA:/TARİH:) `ak_imza_satiri()` ile atlanır — aksi halde 'İMZA:' adlı araçlar oluşuyordu; `ak_imza_temizle()` eski çöp araç/tüketim/tutanak kayıtlarını import sonunda siler; **Excel'in
  TOPLAM hücreleri bayat olduğundan stok hesaplanır** (devir+gelen, −kullanılan). Gün d → Mazot col
  `7+2d`, Km col `8+2d` (gün 1=col9…31=col69); özet col 71 aylık/72 çalışma/73 ortalama/74-76 okuma.
  `akaryakit/_ortak.php` (ak_sayi, **ak_sayi_form**, ak_norm, ak_donemSira TR ay→sıra, ak_aracId,
  ak_donemler, ak_giris_semasi_kur, ak_defter_filtre, **ak_excel_gunluk**, **ak_defter**, ak_defter_acilis, ak_donem_ay).
  ⚠ **`ak_sayi` Excel içindir, `ak_sayi_form` FORM içindir**: Excel'de "6.000" ondalıktır, elle
  yazılan alanda ise Türkçe binlik ayracıdır — "6.000 Lt" 6 litre olarak kaydediliyordu (hem
  hareketler hem cikislar'da). `ak_sayi_form` noktayı yalnız **üçerli gruplar** biçimindeyse
  (1.234 · 1.234.567) binlik sayar, "6.5" ondalık kalır.
- **CRM modülü** = `crm/` alt klasörü. **Üretim Arızaları** (konut teslim sonrası eksik/kusur) takibi.
  **Ayrı veritabanı** (`takbulut_crm`, `CRM_DB_NAME`), tablolar `crm_` önekli. `includes/db_crm.php` → `$pdoCrm`.
  **Kaynak: CRM'den GÜNLÜK alınan "UretimArizalari" Excel raporu** — rapor o anda AÇIK olan arızaların anlık
  görüntüsüdür (tüm satırlar "Etkin", Çözümlenme Tarihi `1.01.0001` = boş). Bu yüzden içe aktarma **tam yenileme
  DEĞİL BİRLEŞTİRME**: dosyada olup sistemde olmayan → yeni arıza · her ikisinde olan → güncellenir ·
  **sistemde açık ama dosyada yok → arıza kapanmış sayılır** (otomatik "çözüldü"; kısmi rapor gelirse kutu kapatılır) ·
  kapatılmış kayıt raporda yine görünürse **yeniden açılır** (hatalı kapanış kendini düzeltir) · raporun kendi
  Çözümlenme Tarihi doluysa kapanış oradan alınır. Böylece tek dosyadan "kaç yeni geldi / kaç kapandı / ne kadar
  bekledi" çıkar. ⚠ Excel'de **ID kolonu yok**: kimlik `crm_anahtar()` ile içerikten üretilir
  (konut + açılış anı + şikayet zinciri + açıklama → md5, `kayit_anahtari` UNIQUE) — **aynı dosya defalarca
  yüklense de mükerrer kayıt oluşmaz**. Excel alanları her aktarımda ezilir; sistem içi `ic_not` ve `evrak_url`
  KORUNUR. Tablolar: `crm_arizalar` (konut/ada/parsel/blok/kat[+`kat_sira`: bodrum<zemin<kat sıralaması]/daire
  no+tipi, dönem, kaynak, eksik-kusur, ölçek, aciliyet, şikayet türü→konusu→açıklaması, arıza tipi, açıklama,
  sorumlu, sonlandıran, olusturma/cozumlenme, durum ENUM acik/cozuldu, kapanis_kaynagi excel|otomatik|elle,
  ilk_gorulme/son_gorulme) · `crm_import_log` (dosya/rapor tarihi/satır/yeni/güncellenen/kapanan/kullanıcı).
  Sayfalar: **index** (dashboard: rapor güncellik bandı [son yükleme + kaç yeni/kaç kapandı, 2 günden eskiyse
  uyarı] + KPI'lar [açık · bu ay yeni · bu ay çözülen · ort. açık kalma · 30+ gün bekleyen · toplam] + **aylık
  gelen/çözülen çubuk + "birikmiş açık" çizgisi** (`crm_aylik_seri()`: kaydı olmayan aylar da doldurulur —
  sorgu yalnız dolu ayları verdiğinden zaman ekseni çarpılıyordu; seri bugüne kadar uzar, çizgi ay sonundaki
  kümülatif açık yükü sağ eksende gösterir. İlk raporda hiç kapanış olmadığından yalnız gelen/çözülen çizgileri
  boş görünüyordu; bant "çözülen serisi ikinci rapordan itibaren dolar" der. ⚠ **Chart.js canvas'ları sabit
  yükseklikli `<div style="height:…">` içinde** olmalı — `maintainAspectRatio:false` yükseklik veren bir kutu
  ister, yoksa grafik ezilir/şişer) + **bugün / bu hafta açılan KPI'ları (2026-09-11, kullanıcı isteği)** — `crm_ozet()`
  `bugunYeni` · `buHaftaYeni` (+ link için `bugunTarih` · `haftaBas`); hafta **PAZARTESİ** başlar
  (`strtotime('monday this week')`, pazar önceki pazartesiye düşer). ⚠ Eşikler **PHP'de hesaplanıp
  BAĞLANIR** (`SUM(olusturma >= ?)`) — `DATE_SUB(NOW(), INTERVAL …)` gibi MySQL'e özel sözdizimi
  SQLite'lı duman testinde parse edilemiyordu. Kartlar `arizalar.php?bas=&bit=` ile KENDİ sayısını
  veren listeyi açar (sayı ↔ liste birebir doğrulandı: 2 / 4 / 5). Kartlara **alt açıklama satırı**
  eklendi; "Bugün açılan" kartı raporun bugün yüklenip yüklenmediğini yazar — **rapor günlük
  yüklendiği için bugünün raporu gelmeden bu sayı 0 kalır**, 0'a bakıp "arıza gelmemiş" sanılmasın.
  Türkçe ek yıla göre değiştiğinden ("2026'dan" / "2027'den") alt satırlar **aralık** yazar:
  "Pzt 07.09.2026 → bugün". Satır 6 → **8 kart**, `col-xl-2` → `col-xl-3` (4'erli iki sıra)
  + şikayet türü doughnut + blok yığılmış bar + en sık arıza tipleri + en uzun süredir açık /
  en çok arızalı daireler / son gelen arızalar) · **arizalar** (filtreler: durum/blok/kat/tür/konu/detay/sorumlu/
  tarih aralığı/serbest arama, whitelist sıralama, sayfalama, **Excel dışa aktarma**, toplu çöz/yeniden aç, 90+
  gün açık satır sarı) · **ariza_detay** (tüm CRM alanları + aynı dairenin diğer arızaları + elle çöz/yeniden aç +
  **iç not** + **çoklu belge/fotoğraf**: her arızaya sınırsız dosya, tablo `crm_ariza_belgeler`
  (ariza_id/dosya_url/ad/mime/boyut/kullanıcı), dosyalar **`uploads/crm_ariza/{ariza_id}/` klasöründe**,
  DB'de yalnız göreli URL; görsellerde küçük önizleme, tek tek silme [dosya başka kayıtta kullanılmıyorsa
  diskten de silinir], listede ataç rozeti. ⚠ Eski tek-belgelik `crm_arizalar.evrak_url` yeni belge **en
  yenisini** gösterir; şema kurulumunda eski değerler belge tablosuna taşınır (idempotent). Önceki sürüm her
  yüklemede eski dosyayı SİLİYORDU — artık silmez) · **raporlar** (tarih aralığı filtresi + KPI + aylık
  trend [tarih filtresinden BAĞIMSIZ — filtre yalnız gelen tarafını kesip çözülenle uyumsuz grafik üretiyordu]
  + açık arıza yaş dağılımı [0-7/8-30/31-90/90+] + tür/konu/detay/arıza tipi/blok/kat/daire tipi/sorumlu
  kırılımları [toplam·açık·çözülen·ort. çözüm günü] + en çok arızalı daireler; **ERN_RAPOR** ile Excel'e Aktar +
  PDF İndir + Yazdır) · **import** (çoklu dosya; dosya adındaki tarih rapor tarihi sayılır; kapanan arızaların
  listesi `<details>` ile gösterilir; **her satırın hesabı verilir** — `okunan = yeni + güncellenen + atlanan`
  eşitliği ekranda gösterilir, tutmazsa uyarı. **Atlanan satırlar sebebiyle listelenir** (Excel satır no +
  içerik): 'aynı dosyada birebir tekrar' · 'konut ve şikayet konusu boş — arıza satırı değil'. **Aynı kimlik
  farklı içerik artık ATLANMAZ**: `md5(anahtar#n)` ile ayrı kayıt açılır (veri kaybı olmaz; dosya sırası sabit
  olduğundan tekrar yüklemede yine aynı kimlik üretilir, mükerrer oluşmaz)) · kurulum_crm. Çekirdek: `crm/_ortak.php` (crm_norm, crm_tarih, crm_anahtar,
  crm_kat_sira, crm_semasi_kur, crm_ozet, crm_filtre, crm_secenekler) + `crm/_import.php` (CRM_ALAN başlık
  haritası — "Aciklama" EN SONA, yoksa "Sikayet/Durum Aciklamasi" sütununu kapar; crm_sayfa/crm_harita/crm_import).
  İlk dosya (2026-09-03) ile doğrulandı: 610 açık arıza, 211 daire, 7 blok, 2025-07-30 → 2026-08-31.
  **Duman testi**: scratchpad `csmoke/` (SQLite; `includes/db_crm.php` DATE_FORMAT/DATEDIFF/NOW
  taklitleri) + **`csmoke/sync.php`** — repodaki crm dosyalarını kopyalarken MySQL'e özel tarih SQL'ini
  SQLite karşılığıyla değiştirir (`DATE_SUB(NOW(), INTERVAL 30 DAY)` → `datetime('now','-30 day')`,
  `DATE_FORMAT(NOW(),'%Y-%m-01')` → `strftime(...)`) ve `crm_semasi_kur`'u no-op yapar; **test hep
  güncel kodu koşar** (elle yamalı kopya bayatlıyordu).
- **Prekast modülü** = `prekast/` alt klasörü. Cephe prekast (T profil) **montaj iş takibi + hakkediş**.
  ⭐ **2026-11-01'DEN BERİ KENDİ VERİTABANINDA** (`takbulut_prekast`, `PREKAST_DB_NAME`) — önceden
  CRM'in veritabanını paylaşıyordu (§0'ın tek istisnasıydı); aşağıdaki taşıma aracıyla canlıda ayrıldı.
  Tablolar `prekast_` önekli, `includes/db_prekast.php` → `$pdoPrekast` (PREKAST_DB_NAME tanımsızsa CRM DB'sine düşer).
  ⭐ **TAŞIMA ARACI HAZIR (2026-11-01, kullanıcı: "Prekast'ı kendi veritabanına taşıyalım")** —
  `prekast/veritabani_tasi.php` (yalnız admin; Prekast Kurulum ekranındaki sarı banttan açılır) + çekirdek
  `prekast/_tasi.php` (pkt_*). 4 adım: ① hedef DB (öneri `takbulut_prekast`; DB kullanıcısının yetkisi varsa
  ekran `CREATE DATABASE` yapar — kaynakla AYNI charset/collation; yetmezse aaPanel'den açılır ve config'e
  YALNIZ `PREKAST_DB_USER`/`PREKAST_DB_PASS` yazılır, `PREKAST_DB_NAME` HENÜZ değil) ② **Kopyala**:
  `SHOW CREATE TABLE` birebir (AUTO_INCREMENT dahil) + 200'erli INSERT, sonra her tablo satır sayısı + **içerik
  özeti** (birincil anahtar sıralı md5; iki bağlantı da `ATTR_STRINGIFY_FETCHES`) ile karşılaştırılır; hedefe
  **`prekast_tasima`** işaret satırı (zaman + tablo özetleri) yazılır, kaynağa yalnız OKUMA ③ config.php'ye
  `define('PREKAST_DB_NAME', …)` (elle) ④ **Eski kopyaları kaldır**: yalnız kaynak kopyadan beri DEĞİŞMEDİYSE,
  önce CRM DB'nin tam yedeği (`manual_crm_…`), sonra `prekast_*` DROP + audit_log. ⚠ **Canlı veriyi ezmeme
  kuralı** `pkt_kopya_izni()`: hedefte veri varsa kopya yalnız son kopyadan beri değişmemişse; geçişten SONRA
  hedef yeni kayıt almışsa üzerine ASLA yazılmaz ("üzerine yaz" kutusu yalnız geçişten önce). 2. ve 3. adım
  arasında eskiye çizelge yüklenirse 4. adım fark eder ve "Yeniden kopyala" der; iki taraf da değiştiyse kutulu
  zorla silme (önce o günkü çizelge yeniden yüklenir — içe aktarma birleştirme yapar). Ekran `db_prekast.php`'yi
  YÜKLEMEZ (PREKAST_DB_NAME tanımlı ama DB yokken 503 vermesin), bağlantıları kendisi açar. ⚠ audit_log `islem`
  ENUM('INSERT','UPDATE','DELETE') — başka değer yazılamaz. Test (MariaDB + gerçek sayfa koşucusu): 1044 yetki
  hatası → aaPanel yolu · ayrı kullanıcıyla kopya 137/2/2 satır birebir, Türkçe metin ve AUTO_INCREMENT korunuyor ·
  geçiş öncesi eskiye yazma → algılandı, yeniden kopya · yanlış onay reddi · silmede yedek + yalnız prekast_
  tabloları gitti, crm tabloları duruyor · 4 prekast sayfası yeni DB'den uyarısız · `pkt_kopya_izni` 16 sağlama ·
  yedek listesi prekast'ı ayrı kullanıcıyla alıyor. **CANLIDA ÇALIŞTIRILDI (2026-11-01)**: 165 iş · 14 günlük ·
  64 icmal satırı birebir kopyalandı, config'e `PREKAST_DB_NAME` eklendi, CRM'deki eski kopyalar yedek alınarak
  silindi — 4 adım da yeşil. Ekran durum bilgisi için açık kalır (yeniden kopyalamaya izin vermez).
  **"PREKAST VERİLER GARİP" (2026-11-01, taşımadan hemen sonra; taşıma DEĞİL, eski iki sorun)** — panoda
  114 iş · 97 tamamlanan · 144,20 m · 272.538 TL + "51 iş son çizelgede yok" bandı. (1) ⚠⚠ **Tahmini hakkediş
  ortalaması yanlıştı**: `pk_ozet` `ortMetraj = metraj ÷ tamamlanan` hesaplıyordu; HESAPLAMA'dan gelen,
  silikonu yapılmış ama metrajı ÖLÇÜLMEMİŞ (0) işler paydaya girip ortalamayı ~6 m'den 1,49 m'ye düşürüyordu.
  Artık payda **metrajı ölçülmüş iş sayısı** (`olculen` = metraj>0); `olculmemis` (silikon=1 ve metraj=0)
  "Tamamlanan" kartının altında "N tanesinin metrajı ölçülmemiş" diye yazar. (2) **Arşivdeki işlerin hakkedişi
  görünmüyordu**: `dosyada=0` satırlar toplamlara girmez (doğru) ama bant yalnız adet söylüyordu. `pk_ozet`
  artık `dusenTamam/dusenMetraj/dusenHakkedis` döndürür; bant hakkediş varsa SARI olur ve "X m · Y TL hakkediş
  toplamlara girmiyor — genelde sebep kitabın iş sayfasının eski olması" der. Bu 51 iş, `dusen_koru` kutusu
  (2026-09-17) gelmeden ÖNCE eski iş sayfalı bir kitap yüklenince arşive düşmüştü; kutu yeni düşüşü engeller ama
  eskiden düşenleri geri ALMAZ. **"Çizelgeye geri al"** düğmesi (`index.php` `islem=arsiv_geri`,
  `yetki_var('duzenle')`, onaylı, `audit_log` ana DB'ye) seçili çizelgenin `dosyada=0` satırlarını `1` yapar —
  kayıtlar zaten silinmemişti. Kimlik anahtarı tekil olduğundan mükerrer oluşmaz. Test (MariaDB, pkt): bant
  "51 tamamlanmış iş · 366,18 m · 692.080 TL", ort. 4,81 m (30 ölçülen) · geri alma → 165 iş, audit 1 satır.
  Canlıda geri alındı: **165 iş · 148 tamamlanan (70'inin metrajı ölçülmemiş) · 499,20 m · 943.488 TL**, ort. 6,40 m.
  (3) ⚠ **"Toplam tamamlanan" çizgisi AŞAĞI iniyordu** (73 → 26): `pk_gunluk_seri` her yüklemenin ANLIK
  fotoğrafını (`prekast_gunluk.silikon`) çiziyordu, eski iş sayfalı kitap yüklenince fotoğraf düşüyordu.
  Artık çizgi **bugünkü kayıtlardan birikimli** (`silikon_tarih`'e göre, `dosyada=1` — KPI ile aynı küme;
  tarihsiz tamamlanmışlar açılış) → yalnız artar, sonu "Tamamlanan" KPI'ına eşit. Çubuklar da `dosyada=1`.
  `prekast_gunluk` yalnız gün eksenini genişletir (geri-gitme kontrolü `cz_*` sütunlarını kullanmaya devam eder).
  Test: 58 gün, monoton, son = KPI = 148; index + raporlar uyarısız.
  **Kaynak: sahadan GÜNLÜK gelen "İŞ TAKİP / HAKKEDİŞ ÇİZELGESİ" Excel'i.** Çizelge SABİT bir iş
  listesidir; her gün aynı satırlar gelir, yalnız **durumlar dolar**: Kesim → Silikon → Metraj →
  Hakkediş (= metraj × birim fiyat). Bu yüzden içe aktarma tam yenileme DEĞİL **BİRLEŞTİRME**
  (CRM ile aynı mantık): dosyada olup sistemde olmayan → yeni iş · her ikisinde olan → güncellenir ·
  **sistemde olup dosyada olmayan → SİLİNMEZ**, `dosyada=0` ile "çizelgede yok" işaretlenir (arşiv).
  Bir satır **ilk kez "Yapıldı"** olduğunda o günün rapor tarihi damgalanır (`kesim_tarih`/`silikon_tarih`)
  — ilerleme takvimi ve günlük trend buradan çıkar. ⚠ Excel'de **ID kolonu yok** ve **blok+daire tekrar
  ediyor** (aynı dairede birden çok cephe işi: B/61 iki satır, F/21 üç satır): kimlik `pk_anahtar()` ile
  çizelge + blok + daire + **o gruptaki tekrar sırası**ndan üretilir (`kayit_anahtari` UNIQUE) — aynı dosya
  defalarca yüklense de mükerrer kayıt oluşmaz. Sistem içi `ic_not` aktarımda KORUNUR. Tablolar:
  `prekast_isler` (cizelge/is_tipi/sira/blok/daire[+`daire_sira`]/tekrar, kesim+kesim_metin+kesim_tarih,
  silikon+silikon_metin+silikon_tarih, metraj, birim_fiyat, hakkedis, durum ENUM bekliyor/kesim/tamam,
  dosyada, ilk/son_gorulme, ic_not) · `prekast_gunluk` (rapor_tarihi+cizelge UNIQUE: o günün anlık toplamı
  satır/kesim/silikon/metraj/hakkediş + yeni_satir/yeni_kesim/yeni_silikon/dosya/kullanıcı — **trend grafiği
  bundan çizilir**). Sayfalar: **index** (canlı dashboard: çizelge güncellik bandı [son yükleme + kaç yeni
  iş/kesim/silikon] + KPI'lar [toplam iş · tamamlanan · silikon bekleyen · kesim bekleyen · metraj · hakkediş]
  + genel tamamlanma çubuğu [+ bekleyen işlerin **tahmini hakkedişi** = ort. metraj × birim fiyat] +
  **günlük ilerleme grafiği** (`pk_gunluk_seri()`: gün gün tamamlanan/kesilen çubuk + birikmiş toplam çizgi,
  sağ eksen; boş günler doldurulur) + iş durumu doughnut + blok bazında ilerleme/hakkediş +
  silikon bekleyenler [kesimden bu yana geçen gün, 14 günü aşan kırmızı] / son tamamlananlar / en yüksek
  metrajlı daireler) · **isler** (filtreler: durum/blok/daire/çizelge/serbest arama/tamamlanma tarih aralığı/
  **kapsam** [çizelgede duranlar · çizelgeden düşenler · hepsi], whitelist sıralama, sayfalama, **Excel dışa
  aktarma**) · **is_detay** (çizelge alanları + **ilerleme takvimi** [kesim/silikon damgaları, kesimden
  silikona kaç gün] + aynı dairedeki diğer işler + **iç not**; hakkediş metraj × birim fiyatla tutmuyorsa
  rozet — Excel esas) · **raporlar** (tarih aralığı **tamamlanma tarihine** uygulanır [dönem hakkedişi] +
  KPI + aylık tamamlanan iş & hakkediş + silikon bekleyenlerin yaş dağılımı + blok/çizelge/iş tipi/daire
  kırılımları [iş·kesim·tamamlanan·%·metraj·hakkediş] + günlük ilerleme; **ERN_RAPOR** ile Excel'e Aktar +
  PDF İndir + Yazdır) · **icmal** ("Blok İcmali": Excel'in İCMAL sayfasının mantığı CANLI uygulanır —
  `pk_icmal()`: **kesim/silikon yapılan daire benzersiz blok|daire üzerinden sayılır** (aynı dairedeki ikinci iş
  ayrı daire değildir; HESAPLAMA'daki ikinci B|61 satırının sayacı 0'dır), kesim/silikon (mt) her satırdan toplanır,
  **metrajı ölçülmemiş satırlara ölçülenlerin ortalaması yazılır** (Excel I2 = H2/ölçülen adet) ve bu tahmini
  kısım tabloda "~x tahmini" alt satırı + rozetle ayrı gösterilir [hakkediş yalnız ölçülen metrajdan doğar];
  blok bazında Kesim Yapılan Daire / Kesim (mt) / Silikon Yapılan Daire / Silikon (mt) / Silikon÷Kesim ilerleme
  çubuğu + TOPLAM + 6 KPI + Chart.js bar; çizelge seçmeli; ERN_RAPOR Excel/PDF/Yazdır) · **import** (çoklu dosya, dosya adındaki tarih rapor tarihi sayılır; **her satırın
  hesabı verilir** [okunan = yeni + güncellenen + değişmeyen + atlanan], boş şablon satırları [blok+daire boş,
  yalnız No + birim fiyat dolu] tek sayaçta toplanır, **veri doğrulama** [hakkediş = metraj × birim fiyat
  çapraz kontrolü, birim fiyatı boş satır, silikon yapıldı ama metraj yok, metraj var ama silikon işaretsiz]
  + "durumu ilerleyen işler" listesi + **"Excel İCMAL sayfası ↔ sistem icmali" kontrolü**: dosyada İCMAL
  sayfası varsa `pk_excel_icmal()` ile okunur, blok bazında kesim/silikon daire + kesim mt sistem icmaliyle
  karşılaştırılır, farklar satır satır listelenir) · kurulum_prekast. Çekirdek: `prekast/_ortak.php` (pk_norm, pk_sayi,
  pk_yapildi, pk_anahtar, PK_DURUM/pk_durum, pk_semasi_kur, pk_ozet, pk_son_import, pk_gunluk_seri, pk_filtre,
  pk_secenekler) + `prekast/_import.php` (PK_ALAN başlık haritası — **"Daire" EN SONA**, yoksa "Kesim/Silikon
  Yapılan Daire" sütunlarını kapar; **pk_sayfa** [başlığında HAKKEDİŞ geçen sayfa tercih edilir — İCMAL ve
  HESAPLAMA sayfaları da BLOK+DAİRE başlığı taşıdığından ilk eşleşen sayfa alınırsa yanlış sayfa okunur; iş
  sayfası "Sayfa1 (2)" Excel'de GİZLİDİR, SimpleXLSX yine okur]/pk_baslik_satiri/pk_harita/pk_cizelge_adi/
  pk_is_tipi/pk_dosya_tarihi/**pk_excel_icmal**/pk_import). İlk dosya (KARTAL BATIYAKASI C ve B PARSEL **T PROFİL** MONTAJ İŞİ) ile
  doğrulandı: 82 iş satırı, 5 blok (F42/C17/D11/B10/H2), kesim 82, silikon 47, metraj **250,50** ve hakkediş
  **473.445,00 TL** Excel'le birebir; birim fiyat sabit 1890, metraj×fiyat sağlamasında 0 sapma.
  **16 EYLÜL ÇİZELGESİ + "VERİLER UYUŞMUYOR" (2026-09-16, kullanıcı kontrolü)** — yeni çizelge
  (115 iş satırı, 6 blok: B10/C17/D15/**E13 yeni**/F57/H3; kesim 115, silikon 81, metraj **510,55**,
  hakkediş **964.939,50 TL**, birim fiyat 1890, metraj×fiyat sağlamasında 0 sapma; 6 boş şablon satırı).
  • **Modül birebir doğru çıktı.** Üç dosya sahadaki sırayla (05.09 → 08.09 İCMALLİ → 16.09) üst üste
  yüklendi: her adımda sistem KPI'ları Excel'le **birebir** tuttu (82/64/115 satır; düşen 0/18/0 —
  08.09 dosyası kısa geldiği için 18 satır `dosyada=0` oldu, 16.09'da hepsi geri döndü). **Satır satır
  mutabakat**: 115 Excel satırının her biri DB'deki karşılığıyla blok·daire·kesim·silikon·metraj·hakkediş
  olarak karşılaştırıldı → **0 fark, DB'de fazladan kayıt yok**. `raporlar.php` blok tablosu da birebir
  (B 50,75 / C 4,50 / D 50,15 / E 108,50 / F 268,35 / H 28,30). Aynı dosya üst üste 3 kez yüklendiğinde
  `prekast_gunluk.yeni_*` sayaçları ŞİŞMİYOR (idempotent). Gruplardaki **tekrar sırası kaymamış**
  (yeni işler grubun SONUNA eklenmiş) → kimlik anahtarları kaydı doğru satıra bağlıyor.
  • ⚠⚠ **TEK UYUŞMAYAN SAYI: İCMAL ekranındaki "Kesim (mt)"** — 724,85 gösteriyordu, çizelge 510,55 diyor.
  Sebep hata değil, **Excel'in İCMAL mantığıydı**: metrajı henüz ölçülmemiş 34 satıra ölçülenlerin
  ortalaması (6,30 m) yazılıyor → 510,55 + 214,30 = 724,85. **Bu sayı çizelgenin hiçbir yerinde geçmiyor**,
  kullanıcı haklı olarak "uyuşmuyor" dedi. **Varsayılan görünüm ÖLÇÜLEN metraja çevrildi**:
  `pk_icmal()` artık blok ve toplam bazında **`kesimOlculen` / `silikonOlculen`** (= `kesimMt − kesimTahmini`)
  da döndürür; `icmal.php` varsayılan bunları gösterir (çizelgedeki Metraj sütunuyla BİREBİR), Excel'in
  tahminli hâli **`?tahmin=1`** anahtarıyla bir tık uzakta durur (bant rengi sarıya döner ve "bu toplam
  çizelgede geçmez" der). Blok satırındaki rozet "N tahmini" → **"N ölçülmemiş"** oldu (satır sayısı
  tahmin değil, ölçülmemiş satır sayısıdır). Excel/PDF çıktıları da seçili görünümü izler (`IC.mtK/mtS`).
  • **Duman testi artık repodan ÜRETİLİYOR**: scratchpad `pk_sync.php` → `pksmoke/_ortak.php` + `_import.php`
  (MySQL DDL/upsert → SQLite; iş mantığına dokunmaz) — elle yamalı kopya bayatlıyordu (csmoke deseni).
  `pk_zincir.php` (üç dosyalık gerçek akış + Excel karşılaştırması), `pk_satir.php` (satır satır mutabakat),
  `pk_tekrar.php` (aynı dosyayı 3 kez yükleme), `pksm/run.php` (sayfa render).
  ⚠ **İCMALLİ kitap (2026-09-08)**: iş sayfası 64 satır (kesim 64, silikon 24, metraj 125,95, hakkediş
  238.045,50 birebir); İCMAL sayfası HESAPLAMA üzerinden SUMIFS ile hesaplanır ama HESAPLAMA'nın **sayaç/metraj
  sütunları (D–G) formül değil elle yazılıdır ve BAYATTIR** (35 artık satır F|6…F|63, Silikon(mt)=Kesim(mt)
  kopyası 416,34; Excel İCMAL B9/C20/D18/F45/H5 derken güncel iş satırları B8/C17/D8/F26/H1 verir). Bu yüzden
  sistem icmali Excel'in İCMAL hücrelerini KOPYALAMAZ, aynı mantığı güncel satırlara uygular; import raporunda
  fark uyarı olarak listelenir (14 farklılık). Satır 65'te blok "D " sonda boşluklu — pk_al trim eder.
  **17 EYLÜL "İCMALLİ 2" KİTABI + ÇİZELGE GERİ GİTME KORUMASI (2026-09-17, kullanıcı: "excel yine
  değişmiş buna göre tekrar kontrol edelim")** — gelen kitap `… İŞ TAKİP ÇİZELGESİ - İCMALLİ 2.xlsx`.
  • ⚠⚠ **Kitabın İŞ SAYFASI GÜNCELLENMEMİŞ**: gizli `Sayfa1 (2)` sayfası **08.09 dosyasıyla BİREBİR
  AYNI** (265 satırın tamamı aynı; 64 iş satırı · kesim 64 · silikon 24 · metraj 125,95 · hakkediş
  238.045,50). Değişen yalnız **HESAPLAMA** (18 satır; A ve E blokları + F eklemeleriyle 113 satıra
  çıkmış) ve ondan SUMIFS ile beslenen **İCMAL** (A1/B9/C20/D18/F51/H5/E8 = 112 daire · 545,34 mt).
  Yani saha İCMAL tarafını elle güncellemiş, çizelgeyi güncellememiş. **Modül doğru çalışıyor**:
  iş sayfasından okunan 64/64/24/125,95/238.045,50 Excel'le birebir tuttu, 51 satır `dosyada=0`
  oldu (silinmedi) ve 16.09 dosyası tekrar yüklendiğinde **hepsi geri döndü** (115 · 964.939,50).
  • **Yeni koruma `pk_geri_kontrol()`** (`_import.php`): içe aktarma dosyayı açmadan ÖNCE çizelgenin
  durumunu fotoğraflar (`$s['onceki']`), sonunda satır/silikon/metraj/hakkedişi karşılaştırır. Çizelge
  **geriye gitmişse** `$s['geri']` dolar ve import ekranında **kırmızı bant** çıkar: "ÇİZELGE GERİYE
  GİTTİ — bu dosyanın İŞ TAKİP sayfası eski olabilir · 115 satır/964.939,50 TL → 64 satır/238.045,50 TL ·
  51 satır düştü". Ayrıca `prekast_gunluk`'ta **aynı satır+metraj+hakkediş** taşıyan eski yükleme
  aranır ve bulunursa "bu iş sayfası 08.09.2026'da yüklenen <dosya> ile BİREBİR AYNI" denir.
  Bant "hiçbir kayıt silinmedi, doğru dosya yüklenince geri döner" diyerek `isler.php?dosyada=0`
  bağlantısını verir. **Yükleme ENGELLENMEZ** (Excel esastır, işlem geri döndürülebilir) — yalnız
  görünür kılınır; aksi halde hakkediş sessizce düşüp "sistem hakkedişi yedi" sanılıyordu.
  ⚠ İlk yüklemede ve ilerleme olan yüklemede bant ÇIKMAZ; aynı dosya iki gün üst üste yüklenirse de
  çıkmaz (geri gidiş yok). Test: `pk_geri.php` altı adımlık zincir (05.09 → 08.09 → 16.09 → 17.09 →
  16.09 tekrar → 16.09 tekrar) — bant yalnız 08.09 ve 17.09'da çıktı, "aynı dosya" eşleşmesi 17.09'da
  doğru günü buldu, zincir sonunda sistem 115/964.939,50/düşen 0 ile kapandı.
  • ⭐ **"A BLOK YOK, BURDAKİ TÜM VERİLER OLSUN" (2026-09-17, kullanıcı)** — dosyanın hiçbir satırı
  kaybolmayacak, çizelge yalnız DOLACAK. İçe aktarmaya **iki kutu** (ikisi de VARSAYILAN AÇIK):
  ① **"Sistemdeki veriyi koru"** → `dusen_koru` + `ilerleme_koru`. Dosyada olmayan satır `dosyada=0`
  YAPILMAZ (çizelgede kalır) **ve dosyada BOŞ gelen kesim/silikon/metraj/hakkediş sistemdeki doluyu
  EZMEZ** — 08.09 tarihli kitap 16.09'da tamamlanmış 6 işi boşaltıyordu; korunanlar raporda listelenir.
  ⚠ **İki taraf da DOLU ve farklıysa Excel esas alınır** (sessizce en büyüğü seçmek hiçbir dosyada
  olmayan kayıt uydurmak olurdu) ama fark **"değeri değişen iş"** tablosunda eski → yeni gösterilir:
  gerçek veride B/61 2. iş metraj 9,35 → 3,65 · F/6 5,50 → 9,35 · F/37 11,50 → 11,60 (aynı dairedeki
  ikinci işin satır SIRASI iki dosya arasında kaymış). Kapatılırsa eski davranış birebir döner.
  ② **"HESAPLAMA sayfasındaki eksik daireleri de ekle"** → yeni okuyucu **`pk_hesaplama()`**: kitabın
  HESAPLAMA sayfası (İCMAL'i besleyen türetilmiş sayfa) okunur, iş sayfasında OLMAYAN daireler çizelgeye
  yeni satır olarak girer. ⚠⚠ **Metrajı ölçülmemiş satırlara Excel ORTALAMAYI yazar** (başlık satırının
  sağındaki hücre, ör. 5,2704…) — ortalamaya eşit hücre **ölçülmemiş** sayılıp metraj 0 alınır, yoksa
  uydurma metraj hakkedişe girerdi. ⚠ **Yalnız ÇİZELGEDE ZATEN GEÇEN bloklar alınır**: HESAPLAMA'daki
  `A|34` satırı elle yazılmış çöptür ("a blok yok" — kullanıcı), raporda "çizelgede böyle bir blok yok"
  diye listelenir. Eklenen 4 daire: E/72 · F/44 · F/50 · F/51.
  • ⚠⚠ **EXCEL'İN İCMAL SAYFASI KENDİ HESAPLAMA SAYFASIYLA DA TUTMUYOR**: İCMAL "112 kesim dairesi"
  diyor ama HESAPLAMA'da **96 benzersiz daire** var (A1 B9 C18 D15 E8 F40 H5) — 16 daire hayalet
  (İCMAL'in SUMIFS aralığı silinmiş satırları da kapsıyor / sayaçlar elle yazılı ve bayat). Sistem
  aktarım sonrası **95 daire** gösterir = 96 gerçek − 1 sahte A. Yani sistem dosyadaki TÜM gerçek
  veriyi taşıyor; Excel İCMAL'indeki 112 hiçbir satır kümesine karşılık gelmiyor.
  • Zincir sonunda sistem: **129 iş · 85 tamamlanan · 95 daire · 508,80 m · 961.632,00 TL**; aynı dosya
  ikinci kez yüklendiğinde **0 yeni / 0 güncellenen / 0 eklenen daire** (idempotent). Test `pk_tum.php`.
  • Duman testi koşucusu `pk_sync.php` artık **`pksm/prekast/` sayfa kopyalarını da repodan tazeler**
  (elle yamalı kopya bayatlıyordu); `pksm/post.php` ile import ekranı gerçek dosya POST'uyla render
  edilip bant doğrulandı, 5 prekast sayfası uyarısız çalışıyor.
  **21 EYLÜL "İCMALLİ" KİTABI — İCMAL EKRANI EXCEL'İ BİREBİR GÖSTERİR + TÜM VERİ ALINIR**
  (2026-09-21, kullanıcı: *"prekast modülü yeniden yap son veriler olsun, icmal sayfası detaylı
  yazıyor"* + kitabın İCMAL tablosunu yapıştırdı) — gelen kitap 3 sayfa: gizli **Sayfa1 (2)** (iş
  sayfası) · **İCMAL** · **HESAPLAMA**.
  • ⚠⚠ **İŞ SAYFASI YİNE GÜNCELLENMEMİŞ — üst üste ÜÇÜNCÜ dosya**: 64 iş satırı · kesim 64 ·
  silikon 24 · metraj **125,95** · hakkediş **238.045,50** (08.09 ve 17.09 kitaplarıyla birebir aynı).
  Saha yalnız **HESAPLAMA**'yı (118 satır) ve ondan SUMIFS ile beslenen **İCMAL**'i güncelliyor.
  • ⭐ **"Son veriler olsun" → HESAPLAMA'nın TAMAMI alınır.** Eski kural "yalnız çizelgede ZATEN
  geçen bloklar" idi ve **11 daireyi (A/34 + 10 adet E) sessizce düşürüyordu** — oysa kullanıcının
  yapıştırdığı İCMAL tablosunda A ve E blokları var. Kural kaldırıldı: bloklar da alınır, yalnız
  raporda **"çizelgede olmayan blok(lar) HESAPLAMA'dan geldi: A — 1 daire · E — 10 daire"** diye
  mavi bantla işaretlenir (hakkedişe girmeleri için çizelgeye de işlenmeleri gerektiği yazılır).
  ⚠ Bu, 2026-09-17'deki "a blok yok" kararını **kullanıcının yeni tablosu gereği** tersine çevirir.
  • **Mevcut daire → İKİNCİ KAYIT AÇILMAZ, İLERLEME İŞLENİR**: HESAPLAMA'da aynı blok|daire tekrar
  ediyorsa (17 çift var) eskiden satır tamamen ATLANIYOR ve o satırdaki **silikon=Yapıldı / ölçülmüş
  metraj kayboluyordu**. Artık çizelgedeki kayda *yalnız boş alanlar* yazılır (dolu değer asla
  ezilmez, ikinci satır açılmaz) ve raporda "N dairenin durumu HESAPLAMA'dan tamamlandı" tablosunda
  listelenir — gerçek veride **13 daire** (F bloğunda silikon 23 → 31, F|59 metrajı 4,90).
  • **Yeni kolon `prekast_isler.kaynak`** (`cizelge` | `hesaplama`, runtime ALTER): satırın hangi
  sayfadan geldiğini tutar. `isler.php`'de **HESAPLAMA rozeti**. ⚠⚠ Asıl gerekçe: `pk_geri_kontrol`
  sistemin toplamını dosyanın toplamıyla karşılaştırıyordu; sistem artık HESAPLAMA satırlarını da
  içerdiğinden **her yüklemede yanlış "ÇİZELGE GERİYE GİTTİ" alarmı** veriyordu. Karşılaştırma
  **DOSYA ↔ DOSYA** yapılır: `prekast_gunluk`'a **`cz_satir` · `cz_silikon` · `cz_metraj` ·
  `cz_hakkedis`** eklendi (o gün yüklenen dosyanın KENDİ iş sayfası toplamı) ve geri kontrolü bir
  önceki günün `cz_*` satırıyla kıyaslar. "Aynı dosya daha önce şu gün yüklenmişti" araması da
  artık bu sütunları kullanır.
  • ⭐⭐ **`icmal.php` ARTIK ÜÇ GÖRÜNÜM** (`?g=`), şerit düğmeleriyle seçilir:
  ① **Excel (dosyadan)** — kitabın İCMAL sayfasının **BİREBİR fotoğrafı**; hesaplanmaz, yeni tablo
  **`prekast_icmal`**'den okunur (her içe aktarımda `pk_excel_icmal_kaydet()` ile saklanır; rapor
  tarihi + çizelge + blok UNIQUE, TOPLAM satırı da saklanır, blok SIRASI korunur). **Snapshot varsa
  VARSAYILAN görünüm budur** — kullanıcının ekranda gördüğü tablo. Oran, sayfadaki gibi
  **ondalıksız** yazılır (kitapta biçim `0%`), 6. KPI "Ort. metraj" yerine "Blok" olur.
  ② **Sistem — ölçülen metraj** (eski varsayılan) · ③ **Sistem — tahmin dahil** (Excel mantığı).
  Yardımcılar `_ortak.php`: `pk_excel_icmal_kaydet` · `pk_excel_icmal_son`.
  • **FARK GİZLENMEZ**: Excel görünümünün altında **"Excel İCMAL ↔ sistem sayımı farkı"** tablosu
  (blok × kesim daire / silikon daire / kesim mt, Excel · Sistem · Fark). Gerçek veride:
  **Excel 117 kesim dairesi diyor, HESAPLAMA'da 101 BENZERSİZ daire var.** Sebep: İCMAL,
  HESAPLAMA'nın **elle yazılmış** "Kesim/Silikon Sayacı" sütunlarını SUMIFS'liyor; aynı daire iki
  satırda geçtiğinde sayaç **ikisinde de 1 kalmış** (17 çiftten 16'sı; yalnız B|61'in ikinci satırı
  doğru şekilde 0). Ayrıca **A'nın 2,00 ve E'nin 127,00 metrajı İCMAL hücresine DOĞRUDAN ELLE
  YAZILMIŞ** (HESAPLAMA'da o satırların metrajı 0) — hiçbir satır kümesinden doğmuyor.
  Sistem satır sayar, uydurmaz; iki sayma biçimi ekranda yan yana durur.
  • Gerçek dosyayla doğrulandı (`pk_dogrula.php`, **34 sağlama**): 64 iş satırı okundu = 64 yeni +
  0 atlanan · 41 daire HESAPLAMA'dan eklendi · 13 daire tamamlandı · **0 atlanan** ·
  DB 105 satır / **101 benzersiz daire** / 7 blok (A ve E dahil) · `kaynak` 64 çizelge + 41 hesaplama ·
  Excel İCMAL fotoğrafı kullanıcının tablosuyla **BİREBİR** (A 1/2,00/1/2,00 · B 9/47,31/6/47,31 ·
  C 21/94,86/2/94,86 · D 20/75,12/9/75,12 · F 51/189,68/33/189,68 · H 5/9,37/2/9,37 ·
  E 10/127,00/10/127,00 · TOPLAM 117/545,34/63/545,34 · %54, blok sırası dahil) ·
  **aynı dosya 2. ve 3. kez yüklendiğinde 0 yeni / 0 güncellenen / 0 eklenen daire** ve yanlış geri
  alarmı yok. `pk_geri.php`: gerçekten eski (115 satır → 64) dosyada bant **çıkıyor**, aynı dosya
  tekrarında **çıkmıyor**. 6 prekast sayfası uyarısız render, inline JS temiz.
  • Duman testi ortamı `pk_sync.php` ile **repodan üretilir** (MySQL DDL/upsert → SQLite; iş
  mantığına dokunmaz) → `pksmoke/` (çekirdek) + `pksm/` (sayfa render, `run.php`; `db_prekast.php`
  stub'ı NOW/CURDATE/DATEDIFF/DATE_FORMAT taklitlerini kurar) + `pk_post.php` (import ekranına
  gerçek dosya POST'u) + `pk_dogrula.php` / `pk_geri.php` / `pk_zincir.php`.

- **IT Envanter modülü** = `it/` alt klasörü (MODULLER anahtarı `it`, şeritte "IT"). Bilgi işlem varlıkları:
  bilgisayar / laptop / monitör / yazıcı / telefon / tablet / ağ cihazı / sunucu / **yazılım lisansı** / aksesuar.
  **Ayrı veritabanı** (`takbulut_it`, `IT_DB_NAME`; `includes/db_it.php` → `$pdoIt`), tablolar `it_` önekli:
  `it_cihazlar` (envanter_no UNIQUE **otomatik IT-00001**, kategori, ad, marka/model/seri_no, durum
  [aktif=kullanımda·depoda·serviste·arizali·hurda], zimmetli/departman/lokasyon/zimmet_tarihi, alış/garanti/fiyat/
  tedarikçi/fatura no, ip/mac/işletim sistemi/özellikler, lisans_anahtari/lisans_adet, foto_url [en yeni görsel],
  notlar) · `it_hareketler` (cihazın YAŞAM GÜNLÜĞÜ: giris/zimmet/iade/servis/donus/ariza/hurda/not/guncelleme;
  tarih, kişi, açıklama, kullanıcı) · `it_belgeler` (cihaz başına sınırsız fotoğraf/fatura/garanti belgesi →
  **`uploads/it_envanter/{cihaz_id}/`**, DB'de yalnız göreli URL; görsel yüklenince `foto_url` güncellenir, silmede
  kalan en yeni görsele döner). **Kayıt silinmez, hurdaya alınır** (listede varsayılan gizli, durum filtresiyle görünür).
  Sayfalar: **index** (KPI: toplam/kullanımda/depoda/serviste+arızalı/garantisi 60 günde bitecek/mali değer + kategori
  doughnut + durum bar + departman bazlı zimmet + garantisi bitenler + serviste/arızalı + en çok cihazı olan kişiler
  [kişi bazlı toplu tutanak linki] + son hareketler) · **cihazlar** (filtre: arama [envanter no/ad/marka/model/seri/kişi/
  lokasyon/IP/not LIKE] · kategori · durum · zimmetli · departman · garanti [60 günde bitiyor/bitti/devam]; whitelist
  sıralama, sayfalama 100, **Excel** `?export=xlsx` XlsxWriter 22 sütun; küçük foto/kategori ikonu; garanti rozeti) ·
  **cihaz_form** (ekle/düzenle; datalist önerileri [kişi/departman/lokasyon/marka/tedarikçi]; **zimmetli girilince durum
  otomatik kullanımda**, kişisiz "kullanımda" yalnız yazılım lisansında kalır; fiyat `it_sayi` Türkçe binlik/virgül;
  kategori yazılımsa lisans alanları, değilse teknik alanlar [JS]; düzenlemede zimmet değişimi zimmet/iade hareketi,
  diğer kritik alan değişimleri "guncelleme" hareketi olarak günlüğe yazılır; tek dosya yükleme) ·
  **cihaz_detay** (tüm alanlar + yaşam günlüğü + belgeler; sağ panel İŞLEM formu: zimmet ver/devret [devirde eski
  kişiye iade satırı], zimmet iade [durum depoda], servise gönder / servisten döndü [zimmetliyse aktif'e döner],
  arıza bildir, hurdaya ayır [zimmet düşer], not; çoklu belge yükleme; aynı kişinin diğer cihazları) ·
  **zimmet_tutanak** (A4 ERN Taahhüt logolu **BİLGİ İŞLEM DEMİRBAŞ ZİMMET TUTANAĞI**: `?id=` tek cihaz [no ZMT-IT-00001]
  ya da `?kisi=` kişinin TÜM aktif cihazları tek tutanakta; taahhüt maddeleri + teslim eden/alan imza; imzalı kopya
  belge olarak yüklenir) · **raporlar** (KPI + aylık hareket trendi [12 ay, yığılmış] + yaş dağılımı [alış tarihi
  <1/1-3/3-5/5+ yıl] + garanti durumu + **kategori × durum matrisi** + departman/lokasyon/marka kırılımları + en değerli
  cihazlar; **ERN_RAPOR** Excel/PDF/Yazdır) · **kurulum_it** (şema + uploads klasörü + DB rozeti; yalnız admin/toa).
  **PERSONEL & LOKASYON (2026-09-09)**: `it_personel` (sicil_no [benzersiz, form denetimi], ad, soyad, unvan, birim,
  lokasyon_id, telefon, eposta, ise_giris, **isten_cikis NULL = çalışıyor**, notlar) + `it_lokasyonlar` (**hiyerarşik**:
  ust_id, tur proje/bina/birim/depo, kod [U030…], ad, sira, aktif; `IT_LOK_SEED` varsayılan ağaç: Kartal Batı Yakası
  Projesi → 1. Etap U030 / 2. Etap U031 / Millet Bahçesi U039 / Şantiye Teknik Ofis / Şantiye Depo; ERN Holding
  İstanbul Merkez Binası → Gayrimenkul Geliştirme Direktörlüğü / Satış Ofisi / Kurumsal İletişim Direktörlüğü /
  Yönetim Kurulu / Yönetim (Patron) Ofisleri / Bilgi İşlem Deposu — `it_lokasyon_seed` kurulumda tablo boşsa ve
  lokasyonlar.php düğmesiyle, aynı üst+ad varsa atlar) + `it_cihazlar.personel_id` / `lokasyon_id` (runtime ALTER;
  eski `zimmetli`/`lokasyon` METİN alanları `it_cihaz_bag_esitle()` ile eş zamanlı tutulur — tutanak, liste ve
  eski kayıtlar için; kişi adı/birimi değişince personel_form bağlı cihazları da günceller, lokasyon adı değişince
  lokasyonlar.php yol metnini yeniler). Yardımcılar: it_lokasyonlar (istek önbelleği), it_lokasyon_duz (derinlikli
  düz liste), it_lokasyon_yol ("Kartal Batı Yakası Projesi › U030 1. Etap"), it_lokasyon_etiket, **it_lokasyon_altlar**
  (proje seçilince etapları da kapsayan filtre), it_lokasyon_options (girintili select), it_personel_liste/bul/ad/
  aktif/options (data-birim/data-lok ile form otomatik dolar), it_personel_cihazlari. Sayfalar: **personel** (filtre
  durum çalışan/ayrılan/hepsi · lokasyon [alt dahil] · birim · arama; sicil/ad/unvan/birim/lokasyon/telefon/giriş/çıkış
  + zimmetli cihaz adedi ve değeri; **işten ayrılmış + açık zimmet** satırı kırmızı + üst uyarı; Excel) ·
  **personel_form** (mükerrer sicil engeli; birim boşsa birim türündeki lokasyonun adı; **işten çıkış tarihi üzerinde
  zimmet varken kaydedilmez**) · **personel_detay** (kart + üzerindeki cihazlar + zimmet geçmişi [personel_id VEYA eski
  kisi metni] + **"Tümünü iade al"** [her cihaza iade hareketi, depoya] + **İşten çıkış** [açık zimmet varsa düğme
  kapalı] / çıkışı geri al; kişi bazlı toplu tutanak) · **lokasyonlar** (ağaç tablosu: tür/kod/cihaz [alt dahil]/
  kullanımda/personel sayıları + alt ekle/düzenle/sil [bağlı kayıt varsa silinmez, pasife alınır] + kendi altına
  taşıma engeli + varsayılan yapıyı yükle). Cihaz formu ve detaydaki "Zimmet ver" artık **personel seçer** (serbest
  metin yok; ayrılmış personele zimmet verilemez), lokasyon select; cihaz listesinde lokasyon [alt dahil] +
  personel_id filtresi; zimmet tutanağı `?personel_id=` (sicil, unvan, birim, telefon, işe giriş) — `?kisi=` eski
  metin kayıtları için kalır; dashboard'da **ayrılmış ama zimmetli** kırmızı bant + proje/bina bazlı cihaz grafiği
  (alt lokasyonlar köke toplanır); raporlar proje/bina + etap/birim kırılımı. Smoke: itsm'de kurulum seed 13 satır,
  mükerrer sicil, cikis engeli → tumunu_iade → cikis, lokasyon_id=1 (Kartal) filtresi etapları kapsıyor.
  **PERSONEL İÇE AKTARMA (2026-09-09)** `it/import.php` + çekirdek `it/_import.php` (pim_*): İK / Active Directory /
  Microsoft 365 "export users" dosyası → personel listesi. **Üç biçim**: .xlsx (SimpleXLSX, en dolu sayfa seçilir) ·
  .csv (ayraç ; , sekme | sezilir, BOM + Windows-1254 → UTF-8) · **Excel "Web Sayfası" .xls/.htm = HTML tablo**
  (DOMDocument; meta charset'e göre iconv, sonra meta charset UTF-8'e YAZILIR — libxml meta'ya bakıp dönüştürülmüş
  metni ikinci kez çözüyordu; `<script>` blokları atılır — çerçeve dosyasının JS'inde "<table" metni geçer).
  ⚠ Excel bu biçimde İKİ parça üretir: kısa **çerçeve** (frameset) + `…_dosyalar/sheet001.htm` (asıl veri). Kullanıcının
  ilk gönderdiği `exportusers20260909.xls` yalnız çerçeveydi → `pim_html_oku` bunu tanır, "sheet001.htm'i ya da .xlsx
  yükle" der. İkili BIFF .xls (D0CF11E0) 2026-10-24'ten beri **okunur** (`pim_excel_ac` → SimpleXLS). **3 adım**: yükle → oturumda
  grid (`$_SESSION['it_pim']`, ≤5000 satır) + `pim_baslik_satiri` (ilk 15 satırda bilinen başlıkla en çok eşleşen) +
  `pim_harita` otomatik sütun→alan eşleme (`PIM_ALAN` TR/EN eş anlamlılar: Ad/First Name/Given Name, Soyad/Last Name/SN,
  Display Name→ad_soyad [ayrı Ad+Soyad varsa atlanır; "NAME" yalnız SURNAME yoksa ad_soyad], Title/Job Title→unvan,
  Department/OU→birim, Office/Location/Proje→lokasyon, Mobile>Office phone→telefon, Email/UPN→eposta [örnekte '@' yoksa
  nota], Hire Date→ise_giris, Account enabled/Status→durum, username/manager/company/city→**notlar** [birden çok sütun
  "Başlık: değer" satırı olarak birikir]) → ön izleme ekranı (her sütun için select, başlık satırı seçici, ilk 12 satırın
  çözümlenmiş hali, lokasyon eşleşmesi yeşil/sarı) → **BİRLEŞTİRME** `pim_import` (transaction): eşleşme **sicil →
  e-posta → normalize ad+soyad** (aynı ad soyadlı 2+ kayıt → atlanır "elle eşleyin"); yeni → INSERT, mevcut → yalnız
  dosyada DOLU alanlar güncellenir (boş hücre silmez; ad/birim değişince bağlı cihazların zimmetli/departman metni de
  güncellenir), `notlar` KORUNUR (yeni not satırları eklenir), zaten ayrılmış kişinin çıkış tarihi ezilmez.
  **Çakışma koruması**: sicil eşleşti ama ad VE soyad bambaşka → atlanır ("sicil başka kişiye kayıtlı"); e-posta/ad ile
  eşleşti ama iki tarafta da dolu ve farklı sicil → atlanır ("sicil çakışması"); e-posta eşleşti ama ad+soyad farklı →
  atlanır. Çakışan kişi yine "dosyada görüldü" sayılır (aksi halde "dosyada yok → ayrıldı" kuralına düşüyordu).
  Dosya içi tekrar (aynı sicil/e-posta/ad) atlanır. Seçenekler: **baş harf büyütme** `pim_bas_harf` (yalnız TAMAMEN
  BÜYÜK metinde; İ/I Türkçe: "İSMAİL"→"İsmail" — mb_strtolower 'İ'yi bozar, elle) · **pasif hesap = ayrılmış** (durum
  sütunu false/disabled/pasif → isten_cikis bugün, çıkış sütunu doluysa o) · **dosyada olmayan çalışan = ayrılmış**
  (varsayılan KAPALI; **üzerinde zimmet olan kişi ATLANIR** ve raporda kırmızı). Yardımcılar: pim_norm (TR→ASCII),
  pim_tarih (Y-m-d[ H:i:s] · d.m.Y · d/m/Y · Excel seri; <1950 boş), **pim_tarih_bos** ("1.01.0001"/"01.01.1900" boş
  sayılır, not düşülmez), pim_durum, pim_telefon (+90/5xx → "0532 123 45 67"), pim_ad_ayir (son kelime soyad; "Soyad,
  Ad" tanınır), **pim_lokasyon_bul** (kod token → ad eşit → ad içerir; birden çok kod eşleşirse **en derin düğüm**
  kazanır: "Kartal U031 2. Etap" → U031, KARTAL kökü değil; birim adı ağaçta seçili lokasyonun altında bir düğümse o
  alınır: Merkez + "Satış Ofisi" → Merkez › Satış Ofisi; eşleşmeyen lokasyon metni raporda rozet + kişinin notuna
  "Lokasyon (dosyadan): …"). Rapor: okunan = yeni + güncellenen + değişmeyen + atlanan sağlaması + listeler (atlanan
  sebepli, yeni, güncellenen [değişen alanlar eski → yeni], dosyada olmayanlar). Log `it_import_log` (pim_log_kur;
  kurulum + runtime), sayfada "Son yüklemeler". **ŞABLON SİSTEME GÖRE ÜRETİLİR (2026-09-09)**: `?sablon=1`
  içe aktarmanın tanıdığı 12 sütunu (`PIM_SABLON_BASLIK`) + **sizdeki gerçek lokasyon (proje kodlular önce,
  "U030 — 1. Etap"), birim ve unvan** değerleriyle 3 örnek satır + 5 boş satır yazar; `?sablon=mevcut`
  kayıtlı personeli aynı düzende indirir (`pim_sablon_satiri`) → Excel'de düzelt, geri yükle: sütunlar
  otomatik eşleşir, eşleşme sicilden yapılır, mükerrer oluşmaz (round-trip testi: 179 satır → 0 yeni /
  178 değişmeyen). Dosya yükleme kartında geçerli lokasyon etiketleri rozet olarak listelenir. Yetki: `import.php` adı `sayfa_islemi` ile
  **giris**; sidebar "Personel İçe Aktar" `can_edit()`. Test: itsm `run2.php` (oturum sess.json'da adımlar arası
  taşınır, `$_FILES` simülasyonu; db_it.php `SqlitePatch` MySQL DDL'yi SQLite'a çevirir) — xlsx TR başlık + "Adı
  Soyadı" tek sütun, HTML win-1254 M365 başlıkları, CSV ; ayraçlı, çerçeve-yalnız .xls mesajı, çakışma/zimmet engeli.
  **2026-09-09 ikinci tur (gerçek 183 satırlık İK listesiyle)**: ⚠ **"There is no active transaction" hatası** —
  `pim_log_kur()` (CREATE TABLE) transaction'ın İÇİNDE çağrılıyordu; MySQL'de DDL **örtük commit** yapar, sonraki
  `commit()` patlıyor ve aktarım "geri alındı" görünüyordu. Şema kurulumu artık `beginTransaction`'dan ÖNCE,
  commit/rollBack `inTransaction()` ile korumalı — **şema kuran her fonksiyon transaction dışında çağrılmalı**.
  **Eksik bilgili satır artık ATLANMAZ** ("bilgisi olan işlensin, olmayan boş kalsın"): yalnız ad ya da yalnız soyad
  varsa kayıt açılır, eksik alan boş kalır ve raporda "eksik alan" bandında listelenir; satır ancak ad+soyadın İKİSİ
  de boşsa atlanır. Rapordaki satır numarası artık **dosyadaki gerçek satır** (boş satırlar süzüldüğü için kayıyordu;
  `satir_no` haritası oturumda taşınır — gerçek dosyada başlık 4. satırda). **TAM YENİLEME (sil ve ekle)** kutusu
  (`yetki_var('duzenle')`, ayrı onay diyaloğu): mevcut personel silinir, yalnız dosyadakiler kalır — ama **üzerinde
  zimmet olan kişi SİLİNMEZ** (cihaz bağı kopmasın), korunur + güncellenir ve raporda "korundu" rozetiyle listelenir;
  tam yenilemede "dosyada olmayan → ayrıldı" seçeneği kapatılır. **Lokasyon eşleştirme** üç kademe daha kazandı:
  boşluksuz içerme ("Batıyakası" → Kartal Batı Yakası Projesi), **kelime bazlı yazım hatası toleransı**
  (levenshtein ≤2: "Gayrimenkul Drektörlüğü" → Gayrimenkul Geliştirme Direktörlüğü) ve birim adının ağaçtaki alt
  düğümle inceltilmesi. Boş E-posta sütunu artık nota düşmez (yalnız DEĞER varken '@' yoksa e-posta sayılmaz).
  Eşleşmeyen lokasyonlar rapordan **tek tıkla kök lokasyon olarak eklenir** (`islem=lok_ekle`) → dosya tekrar
  yüklenince kişiler bağlanır. **MÜKERRER KAYIT ÖNLEMİ (DB tarafı)**: `pim_mukerrer_gruplar()` aynı sicil / aynı
  e-posta / aynı normalize ad+soyad kartlarını gruplar (grup içi ASIL kayıt = en dolu kart, sicil no ağır basar);
  **LİSTEYİ TEMİZLE** (`personel.php`, `islem=tumunu_sil`, `yetki_var('duzenle')` + kutuya "SIL" yazma onayı):
  yeniden yüklemeden önce personel listesini sıfırlar; **üzerinde zimmetli cihaz olan kişi SİLİNMEZ**
  (cihaz bağı kopmasın diye korunur, yeniden yüklemede sicilden eşleşir) ve flash mesajında adlarıyla
  raporlanır. Cihaz/hareket/tanım kayıtları etkilenmez. Tek adımda yapmak isteyen import ekranındaki
  "TAM YENİLEME (sil ve ekle)" kutusunu kullanır.
  `personel.php?mukerrer=1` panelinde grup grup gösterilir ve `pim_personel_birlestir()` ile birleştirilir —
  cihaz zimmetleri hedefe TAŞINIR, hedefte boş olan alanlar kaynaktan tamamlanır, notlar birleşir, kaynak silinir
  (transaction'lı). İçe aktarma bittiğinde mükerrer grup varsa rapor bandında uyarı + panele bağlantı çıkar.
  Gerçek dosyayla doğrulandı: 183 satır → 178 kişi (tam yenilemede 3 silindi, 1 zimmetli korundu), **aynı dosya
  ikinci kez yüklendiğinde 0 yeni / 140 değişmeyen** (mükerrer oluşmuyor).
  **CİHAZ İÇE AKTARMA (2026-09-09)** `it/cihaz_import.php` + çekirdek `it/_cihaz_import.php` (cim_*): kurumsal
  envanter/ERP çıktısı ("Hızlı Rapor — Zimmet Edilen Demirbaş Listesi": Cıhaz Kodu · Serı Nesne Kodu · Serı Nesne
  Adı · Ilk/Mevcut Proje · Kısı · Marka · Model · Sası No · Serı No · İşlemci/RAM/Ekran kartı/HDD) → cihaz envanteri.
  **Dosya okuma, başlık satırı bulma, normalize ve lokasyon eşleştirme personel aktarımıyla ORTAK** (`_import.php`:
  pim_oku/pim_baslik_satiri/pim_norm/pim_tarih/pim_lokasyon_bul) — iki içe aktarma aynı davranır, tek yerde düzeltilir;
  aynı 3 adım (yükle → sütun eşleme ön izlemesi → birleştirme + rapor), aynı `it_import_log` (dosya adına ` [cihaz]`
  eklenir, sayfa yalnız kendi kayıtlarını listeler). **TAM YENİLEME YOKTUR** (cihazın yaşam günlüğü, belgeleri ve
  fotoğrafları silinmemeli): eşleşme **varlık kodu → envanter no → seri no**; yeni satır INSERT + "giris" (zimmetliyse
  + "zimmet") hareketi, mevcut satırda yalnız dosyada DOLU gelen alanlar güncellenir (boş hücre mevcut veriyi silmez),
  notlar birikir. `CIM_ALAN` TR/EN eş anlamlı başlık haritası; `ozellik` ve `notlar` ÇOK sütuna bağlanabilir
  (İşlemci Marka/Model, RAM, RAM Tipi, Ekran Kartı, HDD… tek "Başlık: değer" dizisinde birleşir), diğer alanlar tek
  sütun. `cim_kategori()` cihaz ADINDAN kategori çıkarır ("Monitör"→monitor, "Dizüstü"→laptop; Kategori sütunu varsa
  o esas), `cim_marka()` kurum kodu önekini atar ("M0026-AOC"→AOC), `cim_durum()` metinden IT_DURUM anahtarı üretir
  (yoksa kişi varsa aktif, yoksa depoda). **Seri no boşsa Şasi No seri sayılır**, ikisi de doluysa şasi teknik nota
  gider; "İlk Proje" cihazın notuna yazılır. Envanter no yoksa **veya başka cihazdayken** `it_envanter_no()` ile
  otomatik IT-00001 üretilir. **Kişi** `cim_personel_bul()` ile normalize ad+soyaddan personel kartına bağlanır
  (aynı adlı 2+ kişi → bağlanmaz, raporda listelenir); zimmet gerçekten değişirse günlüğe **iade + zimmet** yazılır —
  yalnızca BÜYÜK HARF → Baş Harf farkı hareket saymaz (pim_norm ile karşılaştırılır). Seçenek: **"eşleşmeyen kişiler
  için personel kartı aç"** (`cim_personel_ekle`, `duzenle` yetkisi) — açılınca cihazlar doğrudan o kartlara zimmetlenir;
  rapordan sonradan tek tıkla da yapılır. Eşleşmeyen lokasyonlar rapordan kök lokasyon olarak eklenir (`islem=lok_ekle`).
  Şablon **sisteme göre üretilir**: `?sablon=1` tanınan 21 sütun + gerçek lokasyon/personel değerleriyle örnek satırlar,
  `?sablon=mevcut` kayıtlı envanteri aynı düzende indirir (`cim_sablon_satiri`) → Excel'de düzelt, geri yükle.
  ⚠ `IT_KATEGORI`/`IT_DURUM` değerleri **konumsal dizidir** (`[ad, ikon]` / `[ad, renk, ikon]`) — `['ad']` ile
  okunmaz, `[0]` ile okunur. Yetki: `sayfa_islemi()` regex'ine `cihaz_import` eklendi → **giris**; sidebar
  "Cihaz İçe Aktar" + cihazlar.php'de "İçe Aktar" düğmesi `can_edit()`. Gerçek dosyayla doğrulandı (189 satır):
  1. yükleme 189 yeni / 0 atlanan (okunan = yeni + güncellenen + değişmeyen + atlanan tutar), kişi kartı açma
  seçeneğiyle 2. yükleme 0 yeni / 185 güncellenen (yalnız zimmetli adı düzeldi) + 116 personel kartı, 3. yükleme
  **0 yeni / 0 güncellenen / 189 değişmeyen** (mükerrer cihaz oluşmuyor, sahte zimmet hareketi yazılmıyor);
  `?sablon=mevcut` round-trip 192 satır → 0 yeni / 192 değişmeyen.
  **VARLIK GRUPLARI + YENİ KATEGORİLER + MERKEZİ İZLEME (2026-09-09)** — envanter artık yalnız BT cihazı değil;
  ağ/güvenlik altyapısı, IP telefon/santral, kamera/NVR/turnike, TV, sarf ve bileşenler de aynı tabloda
  (`it_cihazlar`) tutulur. **Yeni tablo/ekran açılmaz**: `IT_KATEGORI` satırı + `IT_GRUP` üst başlığı yeterlidir.
  • **`IT_GRUP`** (8): BT Envanteri · Ağ ve Güvenlik · İletişim Sistemleri · Güvenlik Sistemleri · Multimedya ·
  Yazılım ve Lisans · Sarf ve Aksesuar · Diğer. `IT_KATEGORI` artık `[ad, ikon, grup]` — ⚠ **anahtarlar VERİDİR**,
  mevcutları yeniden adlandırma; eski 11 anahtar korundu, 15 yenisi eklendi (26): switch · firewall ·
  access_point · superbox · ip_telefon · santral · hat · kamera · nvr · kartli_gecis · turnike · tv ·
  projeksiyon · sarf · bilesen. Yardımcılar `it_grup()`, `it_grup_kategorileri()`, `it_kategori_agaci()`.
  • **`IT_EK_ALAN` — cihaz tipine özel alanlar** (runtime ALTER `it_ek_alan_semasi_kur`, transaction DIŞINDA;
  `varlik_kodu` da buraya taşındı ki cihaz içe aktarma yüklenmese de kolon var olsun): dahili_no · telefon_no ·
  imei · operator · firmware · lisans_durumu · yonetim_kullanici · **yonetim_sifre** · bagli_id · kapasite ·
  kullanim_amaci · adet. Her alan yalnız kendi kategorilerinde görünür (IP telefonda dahili, superbox'ta
  IMEI/operatör, NVR'de disk kapasitesi + yönetim bilgisi, kamerada bağlı NVR, TV'de kullanım amacı, sarfta adet).
  **Kategori değişirse o kategoride görünmeyen alanlar TEMİZLENİR** — monitöre dönüşen kayıtta "dahili no" hayalet
  veri olarak kalmasın. **Yönetim şifresi** yalnız `yetki_var('duzenle')` olana gösterilir/yazılır, formda boş
  bırakılırsa mevcut şifre KORUNUR, detayda "göster" bağlantısıyla açılır.
  • **`it/varliklar.php` — MERKEZİ VARLIK İZLEME**: grup şeridi (sayaçlı) + KPI (listelenen/kullanımda/serviste-
  arızalı/IP adresli/lokasyon/mali değer) + filtreler [arama · cihaz tipi (gruplu optgroup) · lokasyon (alt dahil) ·
  durum · garanti] + gruba göre başlıklı tablo. Sütunlar cihaz tipine göre ANLAMLI doldurulur: "Ağ / Hat" =
  IP·MAC·dahili·telefon·IMEI, "Teknik" = operatör·firmware·kapasite·lisans durumu·kullanım amacı·**bağlı cihaz**
  (kamera→NVR bağlantılı link)·adet. Envanter no yanında **arıza/servis rozeti** (`it_hareketler`'den). Excel
  dışa aktarma 26 sütun. `it_filtre()` **grup** süzgecini ve genişletilmiş aramayı destekler: tek kutudan
  IP · MAC · seri no · envanter no · varlık kodu · dahili · telefon · IMEI (gerçek veriyle doğrulandı — her biri
  tek sonuç döndürür).
  • Dashboard'a **varlık grupları şeridi** (kategori sorgusundan türetilir, ek sorgu yok → merkezi izlemeye giriş),
  raporlara **Varlık Grubu × Durum** tablosu (grup adı tıklanınca o grup merkezi izlemede açılır), Tanımlar'ın
  Kategoriler sekmesine grup başlıkları eklendi. Cihaz formunda kategori select'i **optgroup**'lu.
  • Cihaz içe aktarmada `cim_kategori()` yeni tipleri tanır — ⚠ **sıra önemli**: "IP KAMERA" genel aksesuar
  'kamera'sına değil güvenlik kategorisine, "IP TELEFON" cep telefonuna değil iletişime düşmeli, bu yüzden özel
  tipler haritada önce denenir.
  • **Sidebar'dan "Personel İçe Aktar" KALDIRILDI** (kullanıcı isteği); `it/import.php` duruyor ve
  `personel.php`'deki "İçe Aktar" düğmesinden açılıyor. Yerine "Merkezi Varlık İzleme" açılır menüsü geldi
  (Tüm varlıklar + 8 grup). `IT_GRUP` header'da `defined()` ile korumalı okunur.
  ⚠ **2026-09-10: "Cihaz İçe Aktar" da sidebar'dan KALDIRILDI** (aynı gerekçe) — `it/cihaz_import.php`
  yerinde duruyor ve **Cihazlar & Lisanslar** ekranındaki "İçe Aktar" düğmesinden açılıyor. İki içe aktarma
  da artık kendi liste sayfasından girilir; sidebar'da menü satırı yok.
  **KAYIP ve HİBE DURUMLARI (2026-09-10)** — `IT_DURUM`'a iki durum eklendi: **kayip** (Kayıp / Çalıntı) ve
  **hibe** (Hibe / Devredildi). Cihaz kaydı yine SİLİNMEZ; bu ikisi hurda ile birlikte **envanterden DÜŞEN**
  durumlardır: `IT_DURUM_DUSEN = ['hurda','kayip','hibe']` ve SQL parçası **`it_envanterde($alias='')`**
  bu listeden ÜRETİLİR (`durum NOT IN (…)`; JOIN'lerde `it_envanterde('c')`). Eskiden 20 yerde elle yazılan
  `durum<>'hurda'` bu fonksiyonla değiştirildi — ⚠ **yeni bir "artık bizde değil" durumu eklemek için yalnız
  IT_DURUM + IT_DURUM_DUSEN'e satır eklemek yeterli**, sorgulara dokunulmaz. PHP tarafında `it_durum_dustu()`.
  Düşen durumlar: varsayılan listelerde gizli (durum filtresiyle görünür, satır soluk), mali değere ·
  kategori/lokasyon/marka sayımlarına · garanti uyarılarına · personel zimmet sayılarına GİRMEZ.
  `it_ozet()` artık `kayip`/`hibe` sayaçlarını ve toplamları `dusen` alanını döndürür; dashboard "Toplam Cihaz"
  ve raporlardaki "Cihaz (envanterde)" KPI'ı `toplam − dusen` ile hesaplanır, aylık trend grafiğindeki seri
  "Envanterden düşen" (hurda+kayıp+hibe) olur. **Cihaz detayında iki yeni işlem**: *Kayıp / çalıntı bildir* ve
  *Hibe et / devret* — hurda ile aynı kalıpta (zimmet düşer, `it_hareketler`'e `kayip`/`hibe` satırı yazılır);
  form "Kişi" alanı işleme göre etiketlenir (hibe → "Hibe edilen kurum / kişi", kayıp → "Kaybı bildiren kişi")
  ve açıklama kutusu tutanak/protokol no ister. Envanterden düşmüş cihazda işlem menüsü yalnız "Not ekle"
  bırakır. `cim_durum()` Excel'den "KAYIP/ÇALINTI/ZAYİ" → kayip, "HİBE/DEVİR" → hibe okur; personel zimmet
  geçmişi ve Tanımlar › Durumlar sekmesi yeni durumları sayımlarıyla listeler.
  **SNIPE-IT BELGE & FOTOĞRAF KÖPRÜSÜ (2026-09-10)** `it/snipe_cek.php` + çekirdek `it/_snipe.php` (sn_*) —
  ⚠ Snipe-IT'nin **Excel çıktısında görsel/belge YOKTUR**; dosyalar sunucuda `public/uploads/assets/`
  (fotoğraf, açık disk) ve `storage/private_uploads/assets/` (belge, yalnız uygulama üzerinden) yollarında
  durur, dosya↔cihaz bağı da `action_logs` tablosundadır. İkisine tek yerden ulaşmanın yolu **REST API**:
  `GET /api/v1/hardware?limit&offset` (id · asset_tag · serial · **image** tam URL) ·
  `GET /api/v1/hardware/{id}/files` (dosya listesi) · `GET /api/v1/hardware/{id}/files/{file_id}` (dosyanın
  KENDİSİ). Kimlik `Authorization: Bearer <token>` (Snipe-IT → kullanıcı menüsü → Manage API Keys).
  • **Token SIRDIR**: formdan girilirse yalnız `$_SESSION`'da tutulur, DB'ye/diske YAZILMAZ; kalıcı isteniyorsa
  `config.php`'ye (git-ignored) `SNIPE_URL` / `SNIPE_TOKEN` eklenir — `sn_ayar()` önce sabitlere bakar.
  • **3 adım**: bağlan (test + eşleşme önizlemesi) → **15'erli partiler** hâlinde indirme (sayfa kendini
  yeniler, ilerleme çubuğu; uzun listede zaman aşımına düşmesin diye) → rapor.
  • **Eşleşme** `sn_eslestir()`: **snipe_id → cihaz kodu (asset tag) → IFS nesne no → seri no → envanter no**.
  Eşleşen cihaza Snipe id'si yazılır (yeni kolon **`it_cihazlar.snipe_id`**, `it_ek_alan_semasi_kur`) → sonraki
  çekimler birebir olur; `CIM_ALAN`'a `snipe_id` eklendiği için Excel'deki **"Kimlik"** sütunu da bunu doldurur.
  • **Mükerrer yok**: indirilen her dosyanın md5'i cihazın mevcut belgeleriyle karşılaştırılır
  (`it_belge_md5ler`), aynı bayt ikinci kez eklenmez — istendiği kadar tekrar çalıştırılır.
  `it_belge_yukle` artık ortak `it_belge_kaydet()`e devreder (form yüklemesi taşır, indirme kopyalar).
  • `sn_belge_turu()` dosya adı/notundan tür çıkarır: **zimmet/tutanak/teslim/imzalı → `tur='zimmet'`**
  (listede yeşil rozet), transfer/sevk → `transfer`, gerisi `belge`. Fotoğraf `foto_url`u günceller.
  • `sn_url_indir()` fotoğrafı çekerken, adres Snipe sunucusunun kendisiyse **token da gönderir** (uploads
  klasörü kimlik doğrulaması arkasındaysa da çalışsın). ⚠ `curl_close()` PHP 8.5'te deprecated — `unset()`.
  • Yetki: `sayfa_islemi()` regex'ine `snipe_cek` eklendi → **giris**. Giriş noktası: Cihaz İçe Aktar
  ekranındaki "Snipe-IT'den Belge Çek" düğmesi (sidebar'a yeni satır eklenmedi).
  ⚠⚠ **GERÇEK SUNUCUDA ÇIKAN İKİ HATA (2026-09-10, ilk çalıştırma)** — her ek "desteklenmeyen tür —
  application/json" diye reddedildi:
  (1) **Snipe-IT dosya indirme ucu HATALARI DA `HTTP 200` + JSON gövde ile döndürür**
  (`{"status":"error","messages":"…"}`; kaynak: `UploadedFilesController::show()` — invalid_id ve
  file_not_found dalları `response()->json(..., 200)`). HTTP koduna bakan denetim bu gövdeyi DOSYA sanıp
  diske yazıyordu. Artık `sn_json_hata()` gövdenin JSON hata olup olmadığına bakar, **gerçek Snipe mesajını**
  yukarı taşır; fotoğraf ucu için de aynı kontrol var. Dosya listesindeki **`url`** alanı (transformer'ın
  `uploads_file_url()`'ü) **yedek indirme yolu** olarak denenir — API ucu hata verse de dosya iner.
  Listeden **`exists_on_disk`** de okunur: false ise indirmeye kalkışılmaz, "dosya Snipe-IT sunucusunda
  bulunamadı (kayıt var, dosya silinmiş)" diye raporlanır.
  (2) **Office ekleri (.xlsx/.docx) reddediliyordu**: hem izin listesinde yoklardı hem de finfo bir .xlsx'i
  **`application/zip`** (eski .xls'i `application/CDFV2`) diye sezer. `IT_BELGE_MIME` PDF + görsellere
  Word/Excel türlerini ekledi ve yeni **`it_belge_mime()`** sezilen tür listede yoksa **genel kapsayıcı**
  (zip/octet-stream/CDFV2…) olup olmadığına bakıp UZANTIDAN karar verir (uzantı haritasında yalnız güvenli
  türler var). Gerçek eklerde .xlsx, .docx, taranmış .pdf ve .jpg'ler artık iniyor.
  • Sahte Snipe-IT sunucusuyla doğrulandı (418 varlık): 1. tur 60 fotoğraf + 150 belge indi,
  **2. tur 0 belge / 120 atlandı**, 3. tur **0 yeni / 135 atlandı**; zimmet adlı dosyalar `zimmet`
  türüyle işaretlendi; hatalı token → "Yetki reddedildi (HTTP 401)", yanlış adres → bağlantı hatası.
  **TRANSFER = PROJELER ARASI SEVK (2026-09-10)** — iş kuralı: cihaz **bir projeden (Batı Yakası vb.)
  İHTİYAÇ DUYAN BAŞKA PROJEYE** gönderilir; ilgili kişi gönderir, karşı taraf teslim alır. Yolda geçen süre
  takip edilebilsin diye ayrı bir DURUM: `IT_DURUM`'a **`transfer` (Transfer / yolda)**, `IT_HAREKET`'e de
  `transfer` eklendi. **Envanterden DÜŞMEZ** (IT_DURUM_DUSEN'e girmez — cihaz hâlâ bizim, mali değere ve
  sayımlara girer), ama **zimmet düşer** ve depodaki kullanılabilir stok sayılmaz.
  • **Cihaz kartında iki işlem**: *Transfere çıkar* (hedef proje/lokasyon + **isteyen/teslim alacak kişi**
  seçilir → durum transfer, zimmet düşer, lokasyon hedefe taşınır) ve durum transfer'ken menüde beliren
  *Transfer teslim alındı (depoya)* (durum depoda, hedef düzeltilebilir, teslim alan yazılır).
  • ⚠ **Günlük satırı SABİT BİÇİMDE** yazılır: `Sevk: <kaynak> → <hedef> · gönderen: X ·
  isteyen/teslim alacak: Y · <not>`. `it_transfer_son()` **'Sevk:' önekiyle** çıkış satırını bulur (teslim
  alma satırı da `tur='transfer'` olduğundan ayırt edilmeli) ve **id'ye göre** sıralar (geriye dönük tarihli
  yeni sevk, eski tarihli kayda yenilmesin). `it_transfer_gunleri()` aynı kuralla **"kaç gündür yolda"**
  hesaplar — listede ve cihaz kartında rozet, 14 günü aşan kırmızı.
  • **`it/transfer_tutanak.php` — CİHAZ TRANSFER (SEVK) TUTANAĞI** (A4, ERN Taahhüt logolu): gönderen ↔ hedef
  proje kutuları, gönderen/isteyen, sevk tarihi, cihaz künyesi tablosu, taahhüt maddeleri, çift imza.
  `?id=` tek cihaz · **`?lok=` o lokasyona yolda olan TÜM cihazlar tek tutanakta** (bir sevkiyat = bir belge).
  **İmzalı kopya geri yüklenir** (`it_belgeler.tur='transfer'`; dosya diske bir kez yazılır, tutanaktaki
  diğer cihazlara aynı URL ile bağ satırı eklenir) — `it_belge_yukle` artık 'zimmet' | 'transfer' | 'belge'
  kabul eder, evrak rozeti ikisini birden sayar. Cihaz listesinde transferdeki satırda tutanak düğmesi +
  imzalı sevk tutanağı yoksa sarı ⚠ rozeti.
  • Dashboard'a "Transfer (yolda)" KPI'ı, raporlara aynı gösterge (Excel + PDF dahil); `it_ozet()` `transfer`
  sayacını döndürür. `cim_durum()` Snipe-IT'nin "Transfer" durumunu artık **depoda değil transfer** okur
  (kaynak dosyada 101 satır). Tanımlar › Durumlar sekmesi yeni durumu sayımıyla listeler.
  **KİMLİK KODLARI + DONANIM KÜNYESİ + HIZLI ARAMA (2026-09-10)** — kaynak: kurumsal **DEMİRBAŞ ZİMMET FORMU**
  (YILDIZLAR GRUP çıktısı, PDF). Sistemdeki cihaz kartı o formun yanında eksik kalıyordu; formdaki her alan
  karşılandı.
  • **Kimlik kodları kategoriden BAĞIMSIZ** ve cihaz formunda ayrı bir blokta: **varlik_kodu** = formdaki
  *Nesne No* (IFS demirbaş kodu, `FRM-0002-82026-2552600167`) — DB'de vardı ama **formda yoktu**, artık
  girilebiliyor · **sasi_no** = *Şasi No / Seri No*'nun ikinci yarısı — eskiden içe aktarmada seri boşsa seriye
  taşınıp doluysa `ozellikler` metnine gömülüp KAYBOLUYORDU, artık kendi kolonunda (seri boşken seriye de
  kopyalanır ki aramada bulunsun) · **imei** — eskiden yalnız telefon/tablet/superbox'ta görünüyordu, "artık her
  cihazda IMEI var" denince çekirdeğe alındı. Üçü de `cihaz_detay`'da ve aramada.
  • **Donanım künyesi** (IT_EK_ALAN, yeni kolonlar): `islemci` · `ram` · `ekran_karti` · `disk` · `anakart` ·
  `ekran_boyutu` · `kiralik_firma` (+ mevcut `kapasite`). Serbest metin `ozellikler` KALDI ama artık **özet**
  alanı: boş bırakılırsa `it_ozellik_ozet()` künyeden üretir (liste/Excel/tutanak satırı bundan beslenir).
  • **Cihaz içe aktarma** artık donanım sütunlarını ayrı alanlara yazar. `CIM_COKLU` = birden çok sütundan
  beslenebilen alanlar (ozellik · notlar · islemci · ram · ekran_karti · disk): "Islemcı Marka" + "Islemcı Model"
  tek alanda " · " ile birleşir. ⚠ ozellik/notlar "Başlık: değer" olarak birikir **ama sütun başlığı zaten
  genelse** (`CIM_GENEL_BASLIK`: NOT/AÇIKLAMA/TEKNİK ÖZELLİK…) önek EKLENMEZ — aksi halde `?sablon=mevcut`
  round-trip'inde not her turda "Not: <eski not>" diye kendi üstüne sarılıyordu. Şablon 21 → **31 sütun**.
  Gerçek dosyayla doğrulandı: 189 satır → 0 yeni / 142 güncellenen (künye doldu) / 47 değişmeyen; 189 IFS nesne
  no, 125 şasi no, 87 işlemci kaydı; `?sablon=mevcut` round-trip 198 satır → **0 yeni / 0 güncellenen /
  198 değişmeyen**, eşleşmeyen sütun yok.
  • **ZİMMET TUTANAĞI kurumsal forma hizalandı** (`zt_kunye()`): cihaz tablosunun altına her cihaz için
  **ÖZELLİKLER** bloğu (Nesne Açıklama · Nesne Türü/Kategori + Marka · Model · Şasi/Seri No · Kullanım Durumu ·
  Zimmetlenen Personel · Lokasyon · Kiralanan Firma · Kapasite · İşlemci · RAM · Ekran Kartı · HDD · Anakart ·
  Ekran Boyutu · IMEI · IP/MAC · İşletim Sistemi · Cihaz Kodu — **yalnız DOLU alanlar**, ikişerli sütun) +
  **KULLANICI BİLGİLERİ** bloğu (ad soyad · sicil · mail · telefon · birim/unvan · lokasyon).
  • **Ana ekranda HIZLI ARAMA** (`it/index.php` en üstte, autofocus): tek kutudan seri no · IFS nesne no · IMEI ·
  envanter no · MAC · IP · dahili · ad soyad → `varliklar.php`'ye gider; sonuç satırında cihaz + **kimde** +
  **hangi lokasyonda** + **durum** birlikte görünür. Merkezi izlemede Seri No sütunu altında şasi ve IFS kodu da
  yazar (aranan numarayı göz teyit etsin), Teknik sütununa donanım künyesi eklendi, Excel 26 → **34 sütun**.
  Gerçek veriyle doğrulandı: IFS kodu · şasi · envanter no · seri no aramalarının her biri tek sonuç döndürüp
  kişi + lokasyon + durumu gösteriyor.
  **SNIPE-IT AKTARIMI + CİHAZ KODU + MALİ GİZLEME + İMZALI EVRAK (2026-09-10)** — kaynak: **Snipe-IT
  "Export Assets"** dosyası (412 satır, 40 sütun; sayfa adı "Table").
  • **ÜÇ AYRI KİMLİK KOLONU** ayrıştırıldı — eskiden hepsi `envanter_no`ya sıkışıyordu:
  `envanter_no` = **BİZİM sabit numaramız** (IT-00001; tutanaklarda geçer, **içe aktarma onu ASLA ezmez**) ·
  **yeni `cihaz_kodu`** = kurum içi demirbaş etiketi (M160 / N221) · `varlik_kodu` = **IFS Seri Nesne No**
  (FRM-0002-…). Runtime ALTER `it_ek_alan_semasi_kur` + kurulum; `it_filtre` araması ve
  `cihazlar.php` / `varliklar.php` / `cihaz_detay` / `cihaz_form` / zimmet tutanağı / Excel çıktıları üçünü de
  gösterir (liste başlıkları **Envanter No · Cihaz Kodu · IFS Seri Nesne No**, sıralama anahtarları `kod`/`ifs`).
  **Geçiş** `cim_semasi_kur` içinde idempotent: `envanter_no` IT-… biçiminde DEĞİLSE değeri `cihaz_kodu`ya
  kopyalanır (envanter no yerinde kalır). ⚠ Bunu yapmadan önce Snipe satırı mevcut kaydın envanter no'sunu
  başka bir cihazın koduyla ezmeye çalışıyor ve **UNIQUE ihlali** veriyordu.
  • **Snipe-IT sütun sözlüğü** `CIM_ALAN`'a eklendi: Demirbaş Etiketi→cihaz_kodu · IFS Cihaz Kodu→varlik_kodu ·
  **Model→ kurum içi kod, Model No.→ gerçek model** (yeni `model_no` alanı) · Çıkış Yapılmış Olan Kişi→kisi ·
  **Çalışan Numarası→`sicil_no`** · Başlık→**`unvan`** (personel kartında boşsa doldurulur, dolu unvan ezilmez) ·
  Konum→lokasyon · Varsayılan Konum→ilk_lokasyon · Şirket→`sirket` · Çıkış Tarihi→`zimmet_tarihi` ·
  Garanti Süresi Sona Erdi→garanti_bitis (plain "Garanti" = "24 ay" SÜREdir, tarih değil — eşlenmez).
  ⚠ Bare **'ZIMMET'** kisi eş anlamlılarından ÇIKARILDI: "Son zimmet teslim tarihi" gevşek eşleşmeyle kişiye
  düşüp `ozellikler`i kirletiyordu. Fiyat `cim_fiyat()` ile hem "8,598,960.00" (ABD) hem "8.598.960,00" (TR) okur.
  • **Kimlik ayrıştırma** (`cim_satir_cozumle`): `cim_ifs_kodu()` FRM-/ORT-/ZFRM- kalıbını tanır → etiket IFS
  biçimindeyse `varlik_kodu`ya taşınır ve `$kodTasindi` işaretlenir; **yalnız o zaman** `cim_kod_mu()` ile
  Model'deki kısa kod (N288) cihaz kodu sayılır — aksi halde "A2604" gibi **gerçek model numaraları** demirbaş
  etiketi sanılıyordu. Kişi hücresindeki parantezli kullanıcı adı `cim_kisi_ad()` ile atılır
  ("TUĞBA AKYAZI KUBLAY (TUĞBAAKYAZI)"). Ad boşsa `cim_ad_mi()` gerçek ada benziyorsa Model, değilse
  "Kategori — Marka" TÜRETİLİR — ⚠ **türetilmiş ad mevcut kaydı GÜNCELLEMEZ** (elle verilmiş "Dizüstü
  Bilgisayar" adları her aktarımda bozuluyordu); yalnız yeni kayda yazılır.
  • **Eşleşme sırası** IFS nesne no → cihaz kodu → envanter no → seri no. **Aynı DB kaydına iki dosya satırı
  denk gelirse ikincisi ATLANIR** ve çelişki raporlanır — yoksa satırlar birbirini ezip her aktarımda
  gidip geliyordu (N282 ↔ N405). Personel eşleşmesi **önce SİCİL** (`cim_personel_sicil`), sonra ad+soyad;
  "kişi kartı aç" seçeneği kartı sicil + unvanla açar.
  • **Yeni kategoriler**: `drone` (Drone / İHA) · `fotograf` (Fotoğraf / Video Kamerası) — ikisi de multimedya;
  `cim_kategori` haritasına PLOTER/PLOTTER→yazici, PROJEKTOR→projeksiyon eklendi. ⚠ `fotograf` haritada
  **en sona** konur, yoksa "IP KAMERA" güvenlik yerine ona düşer. `cim_durum()` Snipe sözlüğünü okur:
  **"… Atanmış" → aktif** (depo kelimelerinden ÖNCE denenir, "Boş / Yedek Atanmış" kullanımdadır) ·
  Boş/Yedek · Transfer · Bekliyor · Dağıtılabilir → depoda · Servis/Onarım → serviste · Hurda → hurda ·
  Kayıp/Çalınmış → kayip · Hibe → hibe.
  • **GARANTİ + FİYAT GİZLENDİ** — `it_mali_goster()`. ⚠ **2026-09-16'da varsayılan `true` oldu**
  (alış/fiyat/kur künyesi eklendi, bkz. aşağıdaki bölüm); gizlemek için `config.php`'ye
  `define('IT_MALI_GOSTER', false);` yazılır. Kapalıyken cihaz listesi/merkezi izleme/cihaz kartı/
  cihaz formu/zimmet tutanağı/dashboard/raporlar (Excel + PDF dahil) garanti sütununu, garanti süzgecini,
  garanti grafiğini, fiyat ve mali değer alanlarını göstermez; formda mevcut değerler **gizli alanla korunur**
  (kaydetmek veriyi silmez). Yerine dashboard'da **"İmzalı evrakı eksik zimmet"**, listelerde **imzalı evrak**
  sayacı çıkar. Kaynak dosyada 412 satırın yalnız 1'inde garanti, 3'ünde fiyat vardı.
  • **İMZALI EVRAK** — `it_belgeler.tur` ('belge' | **'zimmet'**; runtime ALTER). `it_belge_yukle(..., $tur)`,
  `it_belge_sayilari()`. **`zimmet_tutanak.php`'ye geri yükleme paneli** (depo `hareket_sonuc` desenli, yazdırmada
  gizli): tutanağı yazdır → imzalat → tara → yükle; belge **tutanaktaki TÜM cihazlara** bağlanır (dosya diske bir
  kez yazılır, diğer cihazlara aynı URL ile bağ satırı eklenir — `it_belge_sil` dosyayı yalnız son bağ koptuğunda
  siler) ve her cihazın yaşam günlüğüne not düşülür. `cihaz_detay`'da ayrı "İmzalı Zimmet Tutanağı" kutusu
  (yeşil/sarı durum bandı) + belge kartında ✓ ikonu; `cihazlar.php`'de **Evrak sütunu**: yeşil = imzalı tutanak var,
  gri = başka belge var, sarı ⚠ = zimmetli ama imzalı evrak yok.
  • **LİSTE SÜTUNLARI (2026-09-10, kullanıcı isteği)**: cihaz listesinden **Envanter No sütunu KALDIRILDI**
  (üç kimlik yan yana karışıklık yapıyordu; alan DB'de ve Excel'de duruyor). Cihaz kartına giriş artık
  **Cihaz Kodu · IFS Seri Nesne No · Cihaz adı** üzerinden — cihaz kodu boşsa o hücrede envanter no gösterilir
  ki satırın her zaman tıklanabilir bir kimliği olsun. **Her sütun sıralanabilir** (Seri No da eklendi),
  varsayılan sıralama `kod`. Aynı desen **personel** ekranına da uygulandı: Lokasyon (`lok_ad` alt sorgusu) ve
  Telefon sütunları sıralanabilir oldu; personel kartındaki cihaz tablosu da Cihaz Kodu + IFS No gösterir.
  Zimmet değeri / Değer sütunları `it_mali_goster()` ile gizlenir (liste, Excel, personel kartı).
  **HURDA / ZAYİ / HİBE TUTANAĞI (2026-09-10, kullanıcı isteği)** `it/hurda_tutanak.php` — envanterden
  DÜŞEN üç durumun (`IT_DURUM_DUSEN`: hurda · kayip · hibe) resmî belgesi. Kayıt silinmediği için
  "neden düştü, kim karar verdi, kim teslim etti" sorusunun cevabı bu tutanaktır; **tek sayfa üç işlemi
  de basar** (`HT_TUR` sabiti: başlık · belge no öneki HRD/ZAY/HBE · beyan cümlesi · imza sütunları) —
  yeni bir düşen durum eklenirse yalnız bu sabite satır eklenir.
  • `?id=` tek cihaz · **`?gun=YYYY-MM-DD&tur=…` o gün aynı işlemle düşen TÜM cihazlar tek tutanakta**
  (bir hurda kararı = bir belge; tek cihaz görünümünde aynı günde başka cihaz varsa araç çubuğunda
  "Aynı gün düşen N cihaz tek tutanakta" bağlantısı çıkar). Toplu belgede satır başına **gerekçe sütunu**.
  • Gerekçe/tarih/kişi `it_dusum_son()` ile `it_hareketler`'den okunur (hurda|kayip|hibe satırı, **id'ye
  göre** en son karar); hareket yoksa (Excel'den `durum='hurda'` gelen eski kayıtlar) bugüne düşer.
  • ⚠ **Cihazın sistemde kayıtlı GÖRSELİ (`foto_url`) tutanağa basılır** — hurda/zayi belgesinde
  "hangi cihazdı" sorusunun en iyi cevabı fotoğraftır; dosya diskte yoksa blok hiç çıkmaz.
  • Künye bloğu zimmet tutanağıyla ORTAK: `zt_kunye()` `_ortak.php`'ye **`it_kunye()`** olarak taşındı
  (iki tutanak aynı ÖZELLİKLER tablosunu basar, tek yerde düzeltilir).
  • **İmzalı kopya geri yüklenir** — `it_belgeler.tur='hurda'`; dosya diske bir kez yazılır, tutanaktaki
  diğer cihazlara aynı URL ile bağ satırı eklenir (transfer tutanağıyla aynı desen). `it_belge_kaydet`
  artık 'zimmet' | 'transfer' | **'hurda'** kabul eder.
  • **`it_belge_sayilari()` artık tür bazında sayar** (`zimmet`/`transfer`/`hurda` + `toplam`/`imzali`):
  cihaz listesindeki Evrak sütunu **cihazın DURUMUNA uygun tutanağı** sorar — düşen cihazda hurda,
  yoldakinde sevk, zimmetlide zimmet tutanağı; başka türde belge olması gerekeni karşılamaz (yeşil ✓ /
  sarı ⚠ + tutanağa bağlantı). Cihaz kartındaki "İmzalı … Tutanağı" kutusu da düşen cihazda hurda
  tutanağına döner (`belge_tur` POST'u 'zimmet' | 'hurda' kabul eder).
  • Cihaz henüz düşülmemişken tutanak açılırsa (adres elle yazılırsa) **ekranda uyarı bandı** çıkar
  (yazdırmada gizli): form önceden yazdırılabilir ama gerekçe/tarih ancak cihaz kartındaki işlem
  uygulanınca dolar. Giriş noktaları: cihaz kartı başlığı + Belgeler kutusu, cihaz listesinde satır
  düğmesi ve Evrak rozeti (sidebar'a satır eklenmedi). Yetki: `sayfa_islemi()` → GET **oku**, POST **yaz**.
  **HURDA TUTANAĞI ELDEN GEÇİRME (2026-09-17, kullanıcı: "bu hurdaya ayırma formunu düzenliyelim
  sıkıntılı — bize yakışanı yapalım")** — belge tek cihaz için bile **2 sayfa** sürüyor ve aynı bilgiyi
  üç kez basıyordu:
  • ⚠⚠ **Asıl sebep gerekçe metniydi**: kullanıcılar hurda sebebini yazarken cihaz künyesini de metnin
  içine kopyalıyor ("Cihaz Kodu: B037 / Marka-Model: Casper / Seri No: … / RAM: 4 GB / … arızalı").
  Bu künye tutanakta ZATEN basıldığından aynı bilgi **gerekçe hücresi + ÖZELLİKLER tablosu + kapanış
  beyanı** diye üç yerde çıkıyordu (kapanış paragrafı gerekçenin tamamını KALIN tekrarlıyordu).
  Yeni **`ht_gerekce_coz()`** metni ikiye ayırır: **asıl gerekçe** (serbest cümleler) + **beyan edilen
  alanlar** ("Etiket: değer" parçaları; satır sonu · " · " · ";" ile bölünür). Etiket 40 karakteri ya da
  **4 kelimeyi** aşıyorsa cümle sayılır — "Cihaz şu sebeple hurdaya ayrıldı: anakart yanmış" alana
  dönüşmesin. ⚠ Kelime sayımı `preg_split` ile: `str_word_count` BAYT tabanlıdır, Türkçe harfleri böler.
  • Beyan edilen alan sistemdeki değerle **AYNIYSA DÜŞER** (tekrar basılmaz; `ht_norm()` = it_norm +
  noktalama→boşluk ile karşılaştırılır, "RAM" ↔ "RAM TİPİ" gibi kısmi eşleşme de sayılır),
  **FARKLIYSA** yeni **"BEYAN ↔ SİSTEM KAYDI FARKI"** tablosunda listelenir (beyan · sistem kaydı /
  *kayıtta boş*) + ekranda sarı uyarı bandı. Ekrandaki "gerekçede Marka **Casper**, kayıtta **OEM**;
  gerekçede Seri No **4648fsd5456**, kayıtta **—**" çelişkisi böyle gizlenmek yerine GÖRÜNÜR olur.
  Karşılaştırma tabanı `ht_kayit_alanlari()` = `it_kunye()` + tutanakta zaten basılan alanlar
  (cihaz tipi/adı/özellikler/alış tarihi/tedarikçi/fatura no/notlar; alış tutarı yalnız `it_mali_goster()`).
  Gerekçe metni **yalnız künyeden ibaretse** hücre "— (işlem açıklamasına yalnız cihaz künyesi yazılmış,
  sebep belirtilmemiş)" der — boş "—" sebebin unutulduğunu göstermiyordu.
  • **Cihaz tablosu sadeleşti**: "Cihaz" sütunundaki teknik blob (işlemci · RAM · ekran kartı · disk…)
  KALDIRILDI — künye zaten ÖZELLİKLER bloğunda; hücrede ad + kategori + envanter no kaldı (kategori adı
  cihaz adıyla aynıysa tekrar yazılmaz: "Masaüstü BilgisayarMasaüstü Bilgisayar"). **Boş sütunlar hiç
  basılmaz**: IFS Nesne No · Seri No · Kayıtlı Değer, listedeki cihazların hepsinde boşsa başlık da çıkmaz
  (tek cihazlık belgede "—" dolu bir tablo yer israfıydı).
  • ⚠ **Tek cihazda GÖRSEL künye tablosunun YANINA alınır** (`$fotoYanda`) — ayrı "CİHAZ GÖRSELLERİ"
  bloğu ~40 mm yer kaplayıp belgeyi 2. sayfaya taşırıyordu; çok cihazlı belgede galeri olarak kalır.
  • **Sayfa bölünmesi**: `.blok` sarmalayıcılarına + `.note`/`.signs`/`.fotolar`/tablo satırlarına
  `break-inside:avoid`, bölüm başlıklarına `break-after:avoid` — "CİHAZ GÖRSELLERİ" başlığı 1. sayfanın
  dibinde kalıp fotoğraf 2. sayfaya düşüyordu. `@page { size:A4; margin:0 }` + baskıda daha sıkı ölçüler.
  • ⚠ `HT_TUR`'a **5. eleman: kısa ad** ("Hurdaya Ayırma Tutanağı" · "Zayi Tutanağı" · "Hibe / Devir
  Tutanağı") — `mb_strtolower('HURDAYA AYIRMA (İMHA) TUTANAĞI')` Türkçe bilmediğinden ekranda ve hareket
  günlüğünde **"hurdaya ayirma (i̇mha) tutanaği"** yazıyordu.
  • Üst bilgi tutanak no'yu başa alır, kapanış paragrafı "İşbu tutanak taraflarca imza altına alınmıştır"
  ile biter (gerekçeyi TEKRARLAMAZ), imza bloğunda ad satırı ayrı.
  • ⚠⚠ **ANTET HER SAYFADA TEKRAR EDER** (2026-09-17, kullanıcı: "ikinci sayfaya geçince antetli
  şekilde devam etsin, kesik gibi olmasın"): çok cihazlı / künyesi uzun belge 2. sayfaya taştığında
  o sayfa ANTETSİZ başlıyor, belge ortasından kesilmiş gibi duruyordu. Belge artık `thead`/`tfoot`'lu
  **tek bir tabloya** sarılır (`table.sayfa`) — tarayıcı sayfa taşmasında thead ile tfoot'u KENDİ
  tekrarlar ve her sayfada yer ayırır; her sayfa ERN Taahhüt logosu + tutanak no + işlem tarihiyle
  başlar, altında aynı künye satırı biter. ⚠ Önce `position:fixed` denendi (Chromium sabit öğeyi
  her sayfaya basar) ama akıştan çıktığı için negatif offset TAŞMA sayılıp **boş bir sayfa** açıyordu —
  tek cihazlık belge 2 sayfa görünüyordu; thead/tfoot deseni bu tuzağa düşmez.
  • **Kapanış beyanı + imza bloğu birlikte kalır** (`.kapanis` break-inside:avoid) — imzalar tek başına
  son sayfaya düşerse belge yarıda kesilmiş görünür.
  • ⚠⚠ **TARAYICININ KENDİ ÜSTBİLGİSİ (URL · saat · sayfa no) BASILMAZ** (2026-09-17, kullanıcı:
  "bu bilgiler olmasın"): çıktının tepesinde `https://ernsaha.com.tr/beton/it/hurda_tutanak.php?id=347`
  ve `17.09.2026 16:57 … 1/2` yazıyordu — bunlar BİZİM HTML'imizde değil, tarayıcının yazdırma
  üstbilgisidir ve **sayfa kenar boşluğuna** çizilir. **`@page { margin:0 }`** yapıldı: çizecek yer
  kalmıyor. Kenar boşluğu bunun yerine **tablo hücrelerine** taşındı — `thead td` 12mm üst,
  `tbody td` 14mm yan, `tfoot td` 10mm alt; thead/tfoot her sayfada tekrar ettiği için üst/alt boşluk
  da her sayfada korunur (tek `.sheet` padding'i yalnız ilk/son sayfaya uygulanırdı).
  ⚠ Kesin kapatma yine de **yazdırma kutusundaki "Üstbilgi ve altbilgi" kutucuğudur**; CSS yalnız
  Chrome/Edge'de yeri kaldırır. Headless testte doğrulanamaz — Playwright'ın `displayHeaderFooter`
  bayrağı kendi kenar boşluğunu zorlar, gerçek yazdırma kutusunu temsil etmez.
  • **Alt bilgide "N sayfa"**: okuyan "devamı var mı" diye şüphelenmesin diye toplam sayfa sayısı
  her sayfaya basılır. Ekrandaki `.sheet` geometrisi **baskıyla birebir aynıdır** (210mm genişlik +
  aynı hücre boşlukları), bu yüzden JS ölçümü baskıya birebir taşınır:
  sayfa = ⌈gövde yüksekliği ÷ (A4 − thead − tfoot)⌉; `load` ve `beforeprint`'te
  yenilenir (görseller geç yükleniyor). Gerçek PDF çıktısıyla doğrulandı: tek cihaz "1 sayfa" / 1 sayfa,
  iki cihazlık toplu belge "2 sayfa" / 2 sayfa, **iki sayfada da antet + alt bilgi basılı**.
  Test (itsm): `ht_test.php` **10 sağlama** (serbest cümle · iki nokta içeren cümle alan sayılmasın ·
  tekrar düşer · çelişki yakalanır · sistemde olmayan alan kalır · boş/"—" atılır · tek satıra sıkışmış
  "·" ayraçlı · yalnız künye · boş metin · kısmi eşleşme). Chromium ile **gerçek PDF sayfa sayısı**:
  hurda (fotoğraf + tam künye + 5 satır fark + uzun gerekçe) · zayi · hibe · monitör **hepsi 1 sayfa**
  (önce 2'ydi); iki cihazlık toplu belge 2 sayfa, bloklar bölünmüyor ve **ikinci sayfa antetle başlıyor**
  (pypdf ile sayfa sayfa metin çıkarılıp doğrulandı; ⚠ antetteki `letter-spacing` yüzünden çıkarılan
  metin "B İ L G İ İ Ş L E M" gelir — kelime bazlı arayan test yanlış negatif verir). İmzalı evrak yükleme çekirdeği
  (`hurda_belge_test.php`) ve 8 IT sayfası uyarısız çalışıyor, inline JS temiz.
  **DÖRT TUTANAK ORTAK YAZDIRMA KATMANINA ALINDI — "BİR SAYFAYA SIĞSIN" (2026-10-08, kullanıcı:
  "zimmet formu bu şekilde çıkıyor, bu kısmı da düzenleyelim, diğer formlarda böyleyse düzenleyelim,
  bir sayfaya sığsın ikinci sayfaya kaymasın")** — tek cihazlık zimmet tutanağı (ZMT-IT-00739) yazdırma
  ön izlemesinde **"Toplam: 2 sayfa"** çıkıyor, tepesinde "İmzalı Evrak — yüklenmedi" paneli ve
  tarayıcının kendi üstbilgisi (URL · saat · sayfa no) basılıyordu. hurda tutanağında 2026-09-17'de
  çözülen sorunlar **zimmet · iade · transfer**'de aynen duruyordu, çünkü yazdırma CSS'i her dosyada
  ELLE KOPYALANMIŞTI.
  • ⚠⚠ **Asıl sebep `.sheet { min-height:297mm }`'nin yazdırmada SIFIRLANMAMASI**: `@page` kenar
  boşluklarıyla basılabilir alan ~277mm olduğundan 297mm'lik kâğıt **tek satır içerikle bile** taşıyor
  ve belge HER ZAMAN 2 sayfa çıkıyordu (hurda'da `min-height:0` vardı, diğer üçünde yoktu).
  • ⚠ Zimmet tutanağında yazdırma bloğu yalnız `.toolbar`ı gizliyordu — `.evrak` (imzalı evrak yükleme
  paneli) **kâğıda basılıyordu**; iade ve transfer onu zaten gizliyordu. Ters kuralla kanıtlandı:
  panel baskıda görünür yapıldığında tek cihazlık belge yine 2 sayfaya çıkıyor.
  • ⭐ **Yeni ortak katman `it/_tutanak.php`** (`tut_*`): `tut_stil($ek)` (ortak A4 CSS + sayfaya özel
  kurallar) · `tut_antet(['meta'=>…, 'alt'=>…])` (her sayfada tekrar eden antet + alt bilgi + gövde
  hücresi) · `tut_kapat()` · `tut_sayfa_js()` ("N sayfa" sayacı). **Dört tutanak da bunu kullanır**
  (hurda'nın doğrulanmış ölçüleri birebir taşındı), sayfaya özel sınıflar `tut_stil()` parametresinde
  kalır: zimmet `.kunye td.k` · iade `.durum/.kutu` · transfer `.yon/.ok` · hurda `table.fark/.fotolar/
  .foto/.kunye-satir`. **Yazdırma kuralı artık TEK yerde** — `@page { size:A4; margin:0 }` (tarayıcı
  üstbilgisine çizecek yer bırakmaz; kenar boşluğu `thead td` 12mm üst / `tbody td` 14mm yan /
  `tfoot td` 10mm alt olarak HÜCRELERE taşındı), `.sheet { min-height:0 }`, `.toolbar, .evrak
  { display:none }`, `thead/tfoot` → `table-header-group/footer-group`.
  • Üç sayfada içerik de sıkıştırıldı: `.doc-title` 18→17px, `.signs` 40→20mm üst boşluk, imza çizgisi
  56→34px, bölüm başlıkları ortak `.sec` (eski `.kunye-basi`/`.blok-basi` kaldırıldı), künye ve
  **KULLANICI BİLGİLERİ** blokları `.blok` ile sayfa ortasından bölünmez, kapanış beyanı + imzalar
  `.kapanis` ile birlikte kalır. **Tek cihazda "TOPLAM (1 kalem)" satırı basılmaz** (yer israfıydı) ve
  cihaz hücresinde **kategori adı cihaz adıyla aynıysa tekrar yazılmaz** ("Dizüstü BilgisayarDizüstü
  Bilgisayar" — hurda'daki `$katAyri` deseni zimmet/iade/transfer'e de geldi).
  • ⚠ `transfer_tutanak.php`'deki 3. madde **yanlıştı**: sevk tamamlanınca durum artık `Depoda` değil
  **`Transfer Edilmiştir`** (bkz. bir üstteki bölüm) — belge metni düzeltildi.
  **Gerçek PDF sayfa sayısıyla doğrulandı** (Chromium `--print-to-pdf`, PDF `/Count` + sayfa başına
  içerik akışı çözülerek): zimmet tek cihaz (tam künye + 20 satır özellik + notlar + mali değer)
  **1 sayfa** (önce 2) · zimmet geçmiş dönem 1 · **zimmet kişi bazlı 4 cihaz 2 sayfa ve 2. sayfa
  antetle başlıyor** (logo XObject her sayfada bir kez çiziliyor) · iade 1 · transfer tek 1 ·
  transfer lokasyon bazlı 1 · hurda tek 1 (REGRESYON YOK) · hurda toplu 1. **Ekrandaki "N sayfa"
  etiketi sekiz belgenin hepsinde gerçek PDF sayfa sayısıyla birebir.** ⚠ Tarayıcının kendi
  üstbilgisinin kalkması headless'ta doğrulanamaz (`--no-pdf-header-footer` gerçek yazdırma kutusunu
  temsil etmez); kesin kapatma yine **yazdırma kutusundaki "Üstbilgi ve altbilgi" kutucuğudur**,
  CSS yalnız Chrome/Edge'de yeri kaldırır. Test: scratchpad `tut_fix.php` (gerçekçi kurgu: tam künyeli
  zimmetli laptop + aynı kişide 4 cihaz + sevk + hurda) · `tut_kos.php` (sayfa render) ·
  **`tut_test.php` 53 sağlama** · `sayfa_say.py` / `pdf_sayfa_icerik.py` (PDF sayfa sayısı ve
  antetin her sayfada tekrarı; ⚠ pypdf bu ortamda `cryptography` yüzünden açılmıyor, PDF nesneleri
  elle ayrıştırılır). 10 IT sayfası uyarısız render, inline JS + `onerror` öznitelikleri temiz.
  **CİHAZ İŞLEM PANELİ + EL DEĞİŞTİRME ZİNCİRİ (2026-09-11, kullanıcı isteği)** — iş gerçeği:
  **bir cihaz 5-6 kez el değiştirir ve HER KULLANICININ kendi zimmet + İADE formu olur; yeni gelen
  cihazın da faturası vardır.** Cihaz kartı bunu taşıyacak hâle getirildi.
  • **ARANABİLİR PERSONEL SEÇİCİ** (`cihaz_detay.php`, zimmet kutusu): uzun açılır menü yerine yazarak
  süzme. Sayfanın kendi JSON ucu **`?personel_ara=`** → `it_personel_ara()`; süzme **SQL LIKE ile DEĞİL**
  PHP'de `it_norm` ile (Türkçe harf duyarsız: "coskun"→"Coşkun", "ismail"→"İsmail"; LIKE'ta 'İ' i/ı ile
  eşleşmediğinden kayıtlar sessizce düşüyordu — depo `dp_kalem_ara` ile aynı gerekçe), **kelime sırası
  serbest** ("ince berkant"→"Berkant İnce"), sıralama ad başı→ad içi→sicil/unvan/birim. Satırda sicil ·
  unvan · birim · lokasyon + **kişinin kaç cihazı olduğu** (tek GROUP BY sorgusuyla). Ok tuşları/Enter/Esc;
  seçimde **departman ve lokasyon boşsa otomatik dolar**. ⚠ `personel_id` artık GİZLİ input — `required`
  verilirse tarayıcı "odaklanamıyorum" deyip formu kilitler; doğrulama submit'te yapılır. JS kapalıysa
  `<noscript>` klasik select devreye girer.
  • **YENİ PERSONEL AYRI PENCEREDE**: `personel_form.php?popup=1&ad=<yazılan metin>` (ad/soyad ön dolu);
  kaydedince sayfa listeye gitmez, **`postMessage` ile açan pencereye kişiyi bildirip kapanır** ve kişi
  seçili hâle gelir — akış kesilmez.
  • İşlem menüsü **optgroup**'landı (Zimmet · Servis/arıza · Sevk · Envanterden düş · Diğer) + ikonlar.
  • **"Kaydettikten sonra tutanağı aç"** anahtarı (varsayılan AÇIK, yalnız zimmet/iade'de görünür):
  zimmet → `zimmet_tutanak.php?hareket=…`, iade → `iade_tutanak.php?hareket=…` açılır. Yazdır → imzalat →
  tara → geri yükle döngüsü tek akışta kapanır.
  • **`it/iade_tutanak.php` — BİLGİ İŞLEM DEMİRBAŞ İADE TUTANAĞI** (A4, ERN Taahhüt logolu): zimmetin
  KAPANIŞ belgesi. İade eden/sicil/birim, zimmet başlangıcı, **kullanım süresi (gün)**, cihaz künyesi
  (`it_kunye`), sahada elle işaretlenen **TESLİM ALMA KONTROLÜ** kutucukları (çalışır/arızalı/aksesuar
  eksik/hasar/veri silindi) + eksik-hasar notu, çift imza. `?id=` cihazın son iadesi · **`?hareket=`
  belirli bir iade** (geçmiş dönem yeniden yazdırılır). İmzalı kopya `tur='iade'` olarak o iade hareketine
  bağlanır. `zimmet_tutanak.php` de **`?hareket=`** kabul eder (geçmiş dönemin zimmet formu; ekranda
  "geçmiş zimmet dönemi" bandı, belge o döneme bağlanır).
  • **`it_zimmet_donemleri()` — EL DEĞİŞTİRME ZİNCİRİ**: düz hareket listesi "kim, ne zamandan ne zamana,
  evrakı tam mı" sorusuna cevap vermiyordu. Hareketler DÖNEMLERE katlanır: `zimmet` açar; `iade` ·
  `transfer` · `hurda` · `kayip` · `hibe` ya da (iade satırı yazılmamışsa) **bir sonraki `zimmet` (devir)**
  kapatır. Cihaz kartında tablo: # · kullanan · dönem · **süre (gün)** · zimmet formu · iade formu —
  belge varsa yeşil ✓ (dosyaya gider), yoksa sarı yazıcı ikonu (o dönemin formunu açar). Başlıkta
  "N dönemde evrak eksik" rozeti. ⚠ Açık dönemin kişisi cihaz kartındaki güncel zimmetliyle tutmuyorsa
  (geriye dönük tarihli hareket girilmişse) "şu an" yerine **"açık kalmış"** uyarısı çıkar.
  • **Belge ↔ dönem bağı**: yeni kolon **`it_belgeler.hareket_id`** (runtime ALTER). `it_hareket_ekle()`
  artık **eklenen satırın id'sini döndürür** (void → int), `it_belge_yukle/it_belge_kaydet` son parametre
  olarak `$hareketId` alır. Bağsız (bu özellikten önce yüklenmiş) tutanaklar zincirin altında
  "N tutanak bir döneme bağlanmamış" notuyla raporlanır.
  • **Belge türleri sabite taşındı**: `IT_BELGE_TUR` (zimmet · **iade** · transfer · hurda · **fatura** ·
  belge → ad/renk/ikon) + `IT_BELGE_IMZALI`. `it_belge_sayilari()` iade/fatura sayaçlarını da döndürür.
  Yeni tutanak türü eklemek = bu iki sabite satır eklemek.
  • **ALIŞ FATURASI kutusu** (Belgeler kartında): fatura no · tedarikçi · alış tarihi özeti + yüklü fatura
  listesi + "Faturayı yükle" (`tur='fatura'`); bilgi girilmemişse cihaz formuna bağlantı. Serbest belge
  yüklemede artık **tür seçimi** var (fotoğraf/garanti/teklif…).
  Test: itsm'de 5 dönemlik el değiştirme kurgusu (zimmet→iade→zimmet→iade→devir) zinciri doğru kurdu,
  imzalı belge doğru döneme bağlandı (#1 yeşil, diğerleri sarı), Playwright ile yazarak seçme + ok tuşları +
  otomatik departman/lokasyon + boş gönderim engeli + popup dönüşü doğrulandı (JS hatası yok).
  **CİHAZ FORMUNDA ARANABİLİR ZİMMET SEÇİCİSİ (2026-09-16, kullanıcı: "bu kısmı daha kullanışlı yap")** —
  `cihaz_form.php`'deki *Zimmetli Personel* alanı 180+ kişilik düz bir `<select>`'ti; doğru kişiyi bulmak
  kaydırarak aramak demekti ve altındaki tek yönlendirme "listede yoksa personel ekleyin" idi.
  **Cihaz kartındaki (`cihaz_detay.php`) seçicinin AYNISI forma taşındı** — iki ekran aynı davranır,
  tek yerde düzeltilir:
  • Sayfanın kendi JSON ucu **`?personel_ara=`** → `it_personel_ara()`; süzme **SQL LIKE ile DEĞİL**
  PHP'de `it_norm` ile (Türkçe 'İ' LIKE'ta 'i' ile eşleşmiyor: "ismail" → "İSMAİL"), **kelime sırası
  serbest** ("engin ismail" → "İSMAİL ENGİN"), sicil/unvan/birim üzerinde de arar. Satırda sicil · unvan ·
  birim · lokasyon + **kişinin kaç cihazı olduğu** (tek GROUP BY sorgusu). Ok tuşları / Enter / Esc.
  • **Düzenlemede kutu DOLU açılır** (`$zKisi` künyesi: ad + sicil · birim · lokasyon rozeti; kişi işten
  ayrılmışsa rozet KIRMIZI + "işten ayrılmış" notu).
  • **"Zimmeti kaldır"** düğmesi = eski select'teki boş seçeneğin karşılığı. ⚠⚠ **Eski sürümde burada
  veri hatası vardı**: `zimmetli` METİN alanı gizli input'ta taşındığı için kişi çıkarılsa bile ad metni
  kayıtta kalıyor, cihaz kimsede değilken listede hâlâ o kişide görünüyordu. Artık `personel_id`
  boşaldığında (ve kayıtta ÖNCEDEN bir personel_id varsa) `zimmetli` de temizlenir —
  **kişi kartına hiç bağlanmamış ESKİ kayıtların metnine dokunulmaz**.
  • **"Yeni personel"** ayrı pencerede (`personel_form.php?popup=1&ad=<yazılan>`), `postMessage` ile dönüp
  kişi seçili hâle gelir. Kişi seçilince boş `departman`/`lokasyon_id` kartından dolar ve **durum `depoda`
  ise `aktif`e çekilir** (sunucudaki `zimmetli → durum=aktif` kuralının ekrandaki karşılığı).
  • ⚠ **Kutuda ad yazılı ama listeden seçilmemişse form GÖNDERİLMEZ** (uyarı verir) — aksi halde yazdığını
  seçtiğini sanan kullanıcı cihazı sessizce zimmetsiz kaydediyordu. JS kapalıysa `<noscript>` klasik select.
  Test (itsm): "ismail" · "engin ismail" · sicil "1000209" aramaları doğru kişiyi döndürüyor; düzenlemede
  kutu dolu açılıyor; zimmet kaldırma `personel_id`+`zimmetli`+`zimmet_tarihi`'ni birlikte temizliyor,
  eski metin kaydı korunuyor; atamada durum `aktif` + zimmet tarihi bugüne düşüyor; Playwright'ta ok tuşu
  seçimi, otomatik departman, temizleme, boş gönderim engeli ve popup dönüşü JS hatasız çalışıyor.
  **MARKA ARTIK LİSTEDEN SEÇİLİR (2026-09-16, kullanıcı: "marka listesinden seçilsin elle giriş
  olmasın, marka yoksa oluşturalım")** — `cihaz_form.php`'de Marka serbest METİN + datalist'ti;
  datalist yalnız ÖNERİ olduğundan kullanıcı istediğini yazabiliyordu ve aynı üretici
  "LENOVO" / "Lenovo" / "lenova" diye ÜÇ ayrı marka olarak sayılıyordu (raporlardaki marka
  kırılımı bölünüyordu).
  • Alan **`<select>`** oldu: **`it_tanim_options($pdo,'uretici',$secili)`** (`_ortak.php`) —
  seçenekler `it_tanim_oneri` ile **`it_tanimlar` (tur=uretici) + cihazlarda geçen markalar**
  birleşiminden gelir, `it_norm` ile tekilleşir. ⚠ Kayıtta duran ama listede olmayan bir değer
  (çok eski/elle bozulmuş kayıt) **KAYBOLMAZ**: en üste *"kayıtta duran (listede yok)"* optgroup'u
  olarak seçili hâlde eklenir — select'e geçmek veri silmemeli.
  • **"+" düğmesi = listede yoksa oluştur** (`can_edit()`): `prompt` ile ad alınır, sayfanın kendi
  POST ucuna (`islem=tanim_ekle`, CSRF token gövdede) gider, dönen ad select'e eklenip **seçilir** —
  kullanıcı formdan ayrılmadan devam eder (Tanımlar ekranına gidip geri dönmek akışı kesiyordu).
  • Çekirdek **`it_tanim_ekle($pdo,$tur,$ad)`**: boşluklar sadeleşir, ad uzunluğu cihaz kolonuna göre
  kırpılır (marka VARCHAR(80)), **mükerrer engeli `it_norm` ile** — "HUAWEİ TECHNOLOGIES" yazılsa da
  mevcut "huawei technologies" kaydı döner (`yeni:false`) ve cihaz kartında tek yazım kalır. Tanım
  tablosunda yok ama CİHAZLARDA geçen bir ad verilirse **cihazdaki yazım biçimi esas alınır**
  ("acer" → "ACER") ve tanım olarak kaydedilir → liste zamanla sahadaki gerçek markalara oturur.
  ⚠ Uç yalnız `uretici` türünü kabul eder (beyaz liste); diğer tanımlar Tanımlar ekranından yönetilir.
  • Model / Tedarikçi / Şirket **serbest metin + datalist KALDI** (kullanıcı yalnız markayı istedi);
  aynı desen gerekirse `it_tanim_options` + uçtaki beyaz listeye tür eklemek yeterli.
  Test (itsm): yeni marka eklendi · farklı yazımla tekrar → `yeni:false` + mevcut ad · cihazlarda olan
  "acer" → "ACER" olarak tanımlandı · boş ad ve izinsiz tür reddedildi · düzenlemede kayıtlı marka
  seçili geliyor · listede olmayan değer optgroup'ta korunuyor · seçilen marka kayda yazılıyor
  (Dell → ACER); Playwright'ta prompt → fetch gövdesi (csrf dahil) → select'e ekleme + seçme +
  bilgi satırı, boş girişte istek atılmıyor, JS hatası yok; 8 IT sayfası uyarısız render oluyor.
  **CİHAZ FORMU: 13 ALAN LİSTEDEN SEÇİLİR (2026-09-17, kullanıcı: "bu kısımlar seçilebilir olsun,
  mükerrer kayıt olmasın, listede yoksa ekleme seçeneği olsun, biraz daha canlı olsun")** —
  Marka 2026-09-16'da select olmuştu; SATIN ALMA · TEKNİK · DONANIM KÜNYESİ bloklarının geri kalanı
  hâlâ serbest METİNDİ (datalist yalnız ÖNERİdir). Aynı işlemci **"Intel(R) Core(TM) i5-4570 @ 3.20GHz" /
  "intel i5 4570" / "İ5 4570"** diye üçe bölünüyor, raporlardaki donanım kırılımı ve arama dağılıyordu.
  • **`IT_TANIM_TUR`'a 9 yeni tür**: `isletim_sistemi` · `islemci` · `ram` · `ekran_karti` · `disk` ·
  `anakart` · `ekran_boyutu` · `kiralik_firma` · `transfer_birim` (hepsi kaynak tablo `it_cihazlar`).
  `it_tanim_uzunluk()` artık **hedef kolonun genişliğini** döndürür (işletim sistemi 80 · ekran boyutu 40 ·
  işlemci/ekran kartı/disk/anakart 160 · gerisi 120) — aşan ad DB'de sessizce kırpılıp tanım listesiyle
  cihaz değeri birbirini tutmasın diye. Tanımlar ekranına aynı 9 sekme eklendi (liste temizliği oradan).
  • **Formda ortak çizici `$tanimSec($alan,$tur,$etiket,$not,$sinif,$attr)`** — Marka'nın deseni tek yere
  toplandı, 13 alan aynı davranır: `it_tanim_options` (kayıtta duran ama listede olmayan değer
  *"kayıtta duran (listede yok)"* optgroup'unda KORUNUR) + `can_edit()` ise **"+"** düğmesi.
  `IT_EK_ALAN` döngüsü `IT_FORM_EK_TANIM` haritasındaki alanlarda bu çiziciye devreder (`data-kat`
  kategoriye göre gizleme korunur).
  • **JS tek DELEGE** oldu: dokuz ayrı dinleyici yerine `.tanim-ekle` sınıfı + `data-tur`/`data-hedef`;
  `prompt` → sayfanın POST ucu (`islem=tanim_ekle`, CSRF gövdede) → dönen ad select'e eklenip **seçilir**
  ve `change` tetiklenir. **Mükerrer engeli SUNUCUDA** `it_tanim_ekle` + `it_norm` ile: Türkçe harf
  duyarsız ("INTEL(R) CORE(TM) İ5-4570…" yazılsa da mevcut kayıt `yeni:false` ile döner).
  Uç **beyaz listelidir** (`IT_FORM_TANIM`, 13 tür) — başka tür `tanim_ekle` ile eklenemez.
  • ⚠ **Serbest metin kalanlar bilerek**: seri no · IFS nesne no · IMEI · IP/MAC · fatura no · SAS ref ·
  disk seri no · özellik özeti · notlar — bunlar **CİHAZA ÖZGÜdür**, listelenecek bir şey değil.
  • **"Daha canlı"**: bölüm başlıkları gri `hr + text-muted` yerine **marka renkli, sol aksanlı şerit**
  (`.bolum-basi`, renkler `--bs-primary` üzerinden → tema/paletle uyumlu); listeden seçilen alanlarda
  **dolu olan** yeşil kenarlık + etiket yanında ✓ (`.tanim-alan.dolu`, seçim değişince JS canlı günceller).
  Test (itsm): 13 alan select olarak render oluyor, 13 "+" düğmesi var, artık datalist yok; uç 8 yeni
  türü kabul etti, izinsiz tür (`sicil`) reddedildi, farklı yazımla tekrar `yeni:false` döndü, 40 karakteri
  aşan ekran boyutu kolon genişliğine kırpıldı; formdan POST ile marka/model/işlemci/ram/işletim sistemi/
  tedarikçi kayda birebir yazıldı; 8 IT sayfası uyarısız render, inline JS temiz.
  ⚠ Görünüm headless'ta doğrulanamadı — Bootstrap CDN'i duman testi ortamında engelli, sayfa stilsiz render oluyor.
  **AÇILIR MENÜLERE ARAMA KUTUSU (2026-10-13, kullanıcı: "yeni cihaz eklerken açılır menülere arama
  kutusu ekleyerek arama özelliği olsun, hızlıca arar ve ekleriz, yoksa artı butonuna basarız — sadece
  değişiklik olarak arama kutusu olsun")** — 13 tanım alanı listeden seçiliyordu ama uzun listede doğru
  kaydı bulmak için menüyü elle kaydırmak gerekiyordu.
  • ⭐ **Yeni ortak bileşen `assets/js/secici.js`** (`ERN_SECICI`): `<select data-ara>` işaretli her menü
  sayfa yüklenince **aranabilir panele** dönüşür (sonradan eklenen için `ERN_SECICI.kur(sel)`). Build adımı
  yok, CSS'i kendisi bir kez enjekte eder, renkler Bootstrap değişkenlerinden (tema/koyu/yüksek kontrast izlenir).
  • ⚠⚠ **Native `<select>` KALIR ve tek doğru kaynaktır** — form gönderimi, `sel.value` okuyan mevcut JS
  (kategoriye göre alan gizleme, `.dolu` imi, "+" ile tanım ekleme) ve `required` doğrulaması aynen çalışır;
  panelden seçim `sel.value`yu yazıp `change` yayar. Select **`display:none` YAPILMAZ** (`opacity:0` +
  `pointer-events:none`): `required` alanda tarayıcı "odaklanamıyorum" deyip formu kilitlerdi
  (cihaz_detay'daki `personel_id` tuzağının aynısı). **JS kapalıysa** select olduğu gibi görünür.
  • Seçenekler panel **her açılışta select'ten yeniden okunur** → "+" ile eklenen tanım listede anında görünür.
  • Süzme **Türkçe harf duyarsız** ("ismail" → İSMAİL, "ampul" → Ampül; `'İ'.toLowerCase()` JS'te `i̇`
  verdiği için harfler ÖNCE elle eşlenir), **kelime sırası serbest** ("i7 intel" → Intel Core i7),
  ad başı > kelime başı > ad içi sıralı, optgroup adı ("kayıtta duran (listede yok)", kategori grubu) satırda
  rozet ve aranabilir. "— seçilmedi —" yalnız arama boşken durur. Ok tuşları / Enter / Esc / Home / End,
  düğmede harfe basınca panel açılıp harf aramaya düşer, `label[for]` tıklaması da açar, aynı anda tek panel açık,
  alta sığmazsa yukarı açılır. **8'den az seçenekte arama kutusu çizilmez** (`data-ara-esik` ile değişir).
  • ⚠ **Değeri JS ile değiştiren her yer `change` YAYMALI** — düğme etiketi bu olaydan yenilenir. İki yer
  yaymıyordu ve düzeltildi: `cihaz_form` kişi seçilince lokasyon/durumu otomatik dolduran `secKisi()` ·
  `personel_form` "+" ile unvan/birim ekleyen işleyici.
  • Uygulanan alanlar: **cihaz_form** 13 tanım alanı + Kategori + Durum + Lokasyon + Bağlı Cihaz (17 menü),
  **personel_form** Unvan · Birim · Lokasyon. "+" düğmeleri yerinde, input-group köşeleri korunur.
  Test (Chromium `--dump-dom`, kendini doğrulayan sayfalar): bileşen **31 sağlama** (scratchpad
  `secici_test.html`) · gerçek cihaz formu **18** (17 menü dönüştü, `required` korunuyor, marka araması +
  `.dolu` imi, kategori seçimi alan gizleme JS'ini tetikliyor, `FormData` seçilen değerleri taşıyor) ·
  personel formu **6**; iki form uyarısız render, inline JS temiz.
  **TELEFON REHBERİ: DAHİLİ NO + KISALTILMIŞ AD + MAC EŞLEŞMESİ (2026-10-22, kullanıcı: "bu telefon listesini
  nasıl ekleyeceğiz — ERN Holding İstanbul Merkez Binası lokasyonu ve alt birimleri")** — kaynak `Kartal Telefon
  rehberi` (36 satır: TEL. NO · KAT [BK/ZK/MK] · İSİM · SOYİSİM · MAC · IP · TEL. MODEL [212G/213G/138G/TELSİZ]).
  Rehber İKİ veri taşır ve iki ayrı aktarımla girer: kişinin **dahilisi** (personel içe aktarma) ve **telefon
  cihazı** (cihaz içe aktarma; kategori `ip_telefon`, 9'u oda/ortak telefon → zimmetsiz).
  • **`pim_kisi_uyumlu()` / `pim_kisi_kisaltma_bul()`** (`_import.php`): "M.Efe SAYICI" ↔ MEHMET EFE SAYICI,
  "Y.Emre YILMAZ" ↔ YUNUS EMRE YILMAZ, "Tuğba AKYAZI" ↔ TUĞBA AKYAZI KUBLAY. Dosyadaki kelimeler karttakilerle
  SIRAYLA eşleşir (tam kelime ya da tek harf = baş harf, kartta fazladan kelime olabilir); **en az 2 tam kelime +
  soyad tam yazılmış + TEK aday** şart (AHMET EMRE YILMAZ da varsa "Y.Emre" ona düşmez). Tam ad eşleşmesi her zaman
  önce denenir. `pim_import`'ta yedek eşleşme olarak (`nasil='kısaltılmış ad'`; ⚠ ad/soyad dosyadan
  GÜNCELLENMEZ, kartın tam adı bozulmasın) ve `cim_personel_bul`'da (`'kisaltma'`) — personel, cihaz ve form
  aktarımı aynı kuralı paylaşır.
  • **Personel içe aktarmaya `yeni_acma` kutusu** — "Yalnız mevcut personeli güncelle": eşleşmeyen satır için
  kart AÇILMAZ, sebebiyle atlanır (kısmi listede yazım farkı mükerrer kişi açmasın). Tam yenilemede yok sayılır.
  • **Cihaz içe aktarma**: `CIM_ALAN`'a **`dahili_no`** (DAHİLİ · DAHİLİ NO · KISA KOD · EXTENSION; ⚠ çıplak
  'TEL NO' bilerek yok) → `it_dahili()` ile; şablona "Dahili No" sütunu. **Eşleşme zincirine MAC** eklendi
  (seri no'dan sonra; 12 hex hane, ayraç farkı yok sayılır) ve **kimliksiz telefon satırı** (seri/kod/MAC yok —
  DECT el cihazı) aynı dahiliyi taşıyan TEK `ip_telefon`/`santral` kaydıyla eşleşir — yoksa her yüklemede
  yeni kayıt açılıyordu.
  • ⚠⚠ **Kısa koda benzeyen GERÇEK model siliniyordu** (2026-10-23): `cim_satir_cozumle` Model değeri
  `cim_kod_mu()`'ya uyuyorsa ("A170" Gigaset DECT, "A2604") onu kurum kodu sayıp **boşaltıyordu** — yorum bunu
  yalnız Snipe-IT düzeni için söylüyordu ama koşul eksikti. Artık yalnız `$kodTasindi` iken (etiket IFS kodu →
  Model sütunu kurum kodu taşır) silinir; Snipe testi (FRM-… + N288 → kod N288, model = Model No) aynı kaldı.
  Telefon markaları: masa telefonları **KAREL** (212G/213G/138G), DECT el cihazları **SIEMENS GIGASET A170**.
  Lokasyon metni `ERN Holding İstanbul Merkez Binası › Zemin Kat`: kat düğümü ağaçta varsa ona, yoksa binaya
  bağlanır (pim_lokasyon_bul "ad içerir" + en derin düğüm). Test (scratchpad `rehber_test.php`, 20 sağlama):
  24 kişiye dahili yazıldı, 3 olmayan kişi atlandı, **0 yeni kart**, kısaltmalar doğru kişiye gitti, tuzak kişiye
  dokunulmadı, kişinin lokasyonu korundu · 36 telefon katlara dağıldı (BK 14 / ZK 16 / MK 6), 24'ü kişiye
  bağlı · **2. yükleme 0 yeni / 0 güncellenen**, cihaz/hareket sayısı aynı. U051/U052/U056/devir testleri
  yeniden koştu, hepsi geçti.
  **DASHBOARD "SON HAREKETLER": SON 7 GÜN + 25'ER SAYFA (2026-10-24, kullanıcı: "dashboard sayfasında son
  yedi gün olsun ve 25 satırı geçmesin, geçerse ileri geri yapılabilsin")** — panel eskiden kayıt sırasına göre
  sabit son 12 hareketi gösteriyordu. Artık `it/index.php` yalnız **`h.tarih` son 7 gün (bugün dahil)** olan
  hareketleri listeler (`IT_SON_HAREKET_GUN`), sıralama `tarih DESC, id DESC`, sayfa başına **25 satır**
  (`IT_SON_HAREKET_SAYFA`), ‹ Önceki / Sonraki › düğmeleri `?hs=` ile (diğer GET parametreleri korunur, `#son-hareketler`
  çapasıyla panele dönülür; aralık dışı/bozuk sayfa no 1..son'a kırpılır). Başlıkta "son 7 gün · <başlangıç> → bugün ·
  N hareket" + "x / y sayfa", altta "26–50 / 60". ⚠ Süzgeç hareketin **tarihine** bakar, kayıt anına değil — içe
  aktarmanın geriye dönük tarihli yazdığı transfer zinciri (ör. 19.10 sevk) 7 günü geçmişse panelde görünmez, cihaz
  kartında durur. Eşik PHP'de hesaplanıp bağlanır (INTERVAL yok). Test (scratchpad `dash/`): 60 hareket → 25/25/10,
  7 günden eski 2 kayıt hariç, `hs=0/abc/9` kırpıldı, 10 kayıtta sayfalama çıkmıyor, 0 kayıtta "Son 7 günde hareket yok".
  **"DATA TOO LONG FOR COLUMN 'ram'" — FORM AKTARIMI DURUYORDU (2026-10-24, 77 formluk yüklemede)** — `FIM_COKLU`
  alanları (ram · disk · islemci…) birden çok etiketi "Etiket: değer · …" diye birleştirdiğinden RAM 120 karakteri
  aştı; MySQL katı kipte tek bir sığmayan değer `fim_import`'u fırlatıyor ve **77 formun tamamı** "Aktarım hatası"
  ile duruyordu (transaction yok — hatadan önceki formlar yazılmış olabilir; tekrar yükleme idempotent).
  • **`IT_KOLON_UZUNLUK` + `it_kolon_kirp(&$y)`** (`_ortak.php`): `it_cihazlar` metin kolonlarının genişliği ŞEMAYLA
  AYNI tutulur (yeni kolon eklenirse buraya da yazılmalı); sığmayan değer `…` ile kırpılır, **TAM hâli nota**
  "Formdaki tam ram: …" olarak düşer (bilgi kaybolmaz; aynı satır varsa tekrar yazılmaz). Türetilen `ad` da kırpılır.
  • **Her form kendi try/catch'inde**: hata veren form `atlanan`a "kaydedilemedi — <hata>" sebebiyle düşer, sonraki
  formlar aktarılmaya devam eder; sağlama (okunan = yeni + güncellenen + değişmeyen + atlanan) korunur.
  Test (scratchpad `kirp_test.php`, 7 sağlama; SQLite VARCHAR sınırı uygulamadığından MySQL hatası trigger ile
  taklit edildi): 139 kr. RAM → 120 kr. + tam değer notta · bozuk form sebebiyle atlandı, ARKASINDAKİ form aktarıldı ·
  2. yükleme 0/0. ⚠ `cim_import` (liste aktarımı) henüz bu kırpmayı kullanmıyor — aynı hata orada çıkarsa aynı yardımcı bağlanmalı.
  **FORM AKTARIMI = KÜNYE ALMA, ZİMMET DEĞİL + "ARŞİV KAYDI" DURUMU (2026-10-24, kullanıcı: "burdaki amacım kişiye
  zimmetleme değil, cihaz bilgilerini alma ve cihaz kartı açmak; eski cihaz bilgileri bende kayıtlıysa güncellesin,
  yoksa arşiv cihaz olarak ibare olsun — cihazların nerede, hangi şantiyede olduğunu ve durumunu bilmiyorum")** —
  • **`IT_DURUM`'a `arsiv`** ("Arşiv Kaydı (yeri bilinmiyor)", `bi-archive`): eski tahsis formundan açılmış, konumu ve
  kullanım durumu DOĞRULANMAMIŞ kart. `belirsiz`'den farkı: hiç sayılmadı/aranmadı, yalnız künyesi biliniyor.
  **Envanterden DÜŞMEZ** (`IT_DURUM_DUSEN`'e girmez). `it_ozet()` `arsiv` sayacı → dashboard'a **"Arşiv kaydı"** KPI'ı
  (`cihazlar.php?durum=arsiv`). Cihaz kartında arşivdeyken menüde **"Yeri belirlendi (arşiv kaydı bulundu)"** çıkar —
  mevcut `bulundu` işlemini kullanır (lokasyon seçilir, zimmetliyse aktif değilse depoda olur). `cim_durum()` "ARŞİV" → arsiv.
  • **`fim_import` yeni seçenek `zimmetle` — VARSAYILAN KAPALI.** Kapalıyken: formdaki kişi/sicil/birim/lokasyon cihaza
  BAĞLANMAZ, `fim_form_notu()` ile **nota** "Tahsis formunda (<dosya>): kullanıcı … · lokasyon …" olarak düşer (aynı satır
  varsa tekrar yazılmaz → idempotent); **kayıtlı cihazda durum · zimmet · lokasyon DEĞİŞMEZ**, yalnız künye güncellenir,
  sahte iade/zimmet hareketi yazılmaz; **eşleşmeyen form `durum='arsiv'`, lokasyonsuz, zimmetsiz** açılır, günlüğe
  "Tahsis formundan ARŞİV KAYDI olarak açıldı — yeri ve durumu doğrulanmadı" yazılır. Açılırsa eski davranış birebir
  (kişiye zimmet, lokasyon, "personel kartı aç" alt seçeneği — JS ile yalnız zimmetle açıkken etkin).
  `form_import.php`: ön izlemede "sistemde yok — arşiv kaydı açılacak" rozeti, sütun "Formdaki kullanıcı", raporda
  "N arşiv kaydı" rozeti + `?durum=arsiv` bağlantısı. Test (scratchpad `arsiv_test.php`, 20 sağlama): kayıtlı B136
  (Ahmet Kaya'da, M023'te) künyesi güncellendi, zimmet/durum/lokasyon aynı, formdaki "Fikret Sarı" yalnız notta · yeni
  B999 arşiv + zimmetsiz + lokasyonsuz + künyeli · 2. yükleme 0/0, hareket ve not tekrarı yok · zimmetle açıkken eski
  davranış. ⚠ `it_ozet` bu harness'te `DATE_ADD(… INTERVAL …)` yüzünden 0 döner (SQLite) — sayaç doğrudan SQL ile doğrulandı.
  **ESKİ İKİLİ .XLS OKUNUR (2026-10-24, kullanıcı: tahsis formu "B136 - Fikret Sarı.xls" form aktarımında
  "Kabul edilen uzantılar: .xlsx · .pdf" diye reddedildi)** — kurumsal formlar gerçek BIFF (.xls, `D0 CF 11 E0`)
  olarak geliyor. **`shuchkin/simplexls` 1.0.0** (MIT, saf PHP, SimpleXLSX'in kardeşi) composer ile eklendi
  (`vendor/` repoda; paketin `.git` klasörü silindi). Ortak açıcı **`pim_excel_ac($yol)`** (`_import.php`):
  biçimi UZANTIDAN değil **ilk baytlardan** anlar (PK → SimpleXLSX, D0CF11E0 → SimpleXLS) ve ikisi de aynı
  `sheetNames()`/`rows()` arayüzünü verdiği için çağıran fark görmez. Kullananlar: `pim_oku` (personel + cihaz
  içe aktarma — eskiden BIFF'te "xlsx olarak kaydedin" hatası veriyordu) ve `fim_oku` (form aktarımı; ".xls" adlı
  ama Excel "Web Sayfası" HTML'i olan dosya `pim_oku`'ya düşer). `form_import.php` uzantı/accept listesine `.xls`.
  ⚠ Ek koruma **`fim_efsane_mi()`**: değer penceresinde (sonraki 3 hücre) tip efsanesi ("N - Notebook",
  "D - Diğer"; kod `FIM_TIP_KOD`'da) DEĞER sayılmaz — efsane formun hemen sağındaysa boş "Marka" satırı
  "N - Notebook" yazıyordu; yalnız `kategori` alanı efsaneyi okur. Test (scratchpad): aynı form xlsx ↔ soffice ile
  üretilmiş .xls **birebir aynı çiftleri** verdi · `xls_imp.php` 7 sağlama (mevcut B136 kartı güncellendi, Türkçe
  "Bilgi İşlem Ltd. Şti." bozulmadı, marka efsaneden dolmadı, FİKRET SARI'ya zimmet, belge eklendi, 2. yükleme 0
  güncellenen/0 yeni belge) · `kulp_test.php` .xls hâliyle 10/10 (tarih hücreleri doğru okunuyor).
  **"TRANSFER EDİLMİŞTİR" EXCEL'DEN OKUNUR (2026-10-24, kullanıcı: Batıyakası U030-U031-U039 → Kulp I-IV HES
  İşletmesi I001'e giden 7 PoE switch + 3 PTZ kamera)** — ⚠ `cim_durum()` "Transfer Edilmiştir" metnini 'TRANSFER'
  kelimesinden ötürü **`transfer` (yolda)** okuyordu; `?sablon=mevcut` round-trip'inde de yeni kayıt yolda açılırdı.
  Artık `(TRANSFER|SEVK)… (EDILMIS|EDILDI|TAMAMLAN|TESLIM ALIN)` → **`transfer_edildi`** (yolda kontrolünden ÖNCE);
  düz "Transfer" / "Transfer / yolda" yine `transfer`. Yeni kayıtta `cim_transfer_gecmisi` giris → Sevk → teslim
  zincirini yazar, `it_transfer_edilenler` hedefi okur. Test (scratchpad `kulp_test.php`, 10 sağlama): 10 yeni ·
  kategori 7 switch + 3 kamera · lokasyon I001 · durum `transfer_edildi` · envanterde sayılıyor · göç 0 ·
  2. yüklemede seri nolu 8 kayıt değişmeyen. ⚠ **Etiketsiz (seri nosuz) 2 cihaz tekrar yüklemede YENİDEN açılır** —
  kimliği olmayan satır eşleşemez; tek sefer yüklenmeli, sonra etiket yapıştırılıp kartına yazılmalı.
  **TRANSFERLE GELEN CİHAZIN GEÇMİŞİ İÇE AKTARMADA KURULUR (2026-10-21, kullanıcı: "bu cihazlar u051
  projesinden bilgi işlem sorumlusu osman uğur M023 merkez depoya gönderilmiştir, 19.10.2026'da gönderilmiş
  21.10.2026'da merkez depo teslim almıştır, polat elitaş'a zimmetleyelim")** — kaynak 50 IP kameralık
  liste (ad · seri no · adet · bozuk tarih sütunu [2048–2106 yılları, atlandı] · kontrol "SAĞLAM").
  • `CIM_ALAN`'a iki alan: **`transfer_gonderen`** ("Transfer Gönderen" · GÖNDEREN · SEVK EDEN) ve
  **`transfer_teslim`** ("Transfer Teslim Tarihi" · TESLİM ALMA TARİHİ). Kolon DEĞİLLER: ikisi de nota
  düşer ve **YENİ kayıtta** `cim_transfer_gecmisi()` yaşam günlüğüne transfer zinciri yazar —
  `Sevk: <Transfer Geldiği Birim> → <lokasyon> · gönderen: … · isteyen/teslim alacak: <kişi>` (sevk
  günü) + `Transfer teslim alındı — <lokasyon> deposuna girdi` (teslim günü; yoksa sevk günü; durum
  `transfer` ise yazılmaz, cihaz hâlâ yolda). Metin biçimi cihaz kartındaki sevk işlemleriyle AYNI —
  `it_transfer_son` / `it_transfer_edilenler` önekleri okur. ⚠ Çıplak 'TESLİM TARİHİ' eş anlamlısı bilerek
  yok: Snipe-IT'nin "Son zimmet teslim tarihi" sütununu kapardı.
  • **Hareket tarihleri artık dosyadan**: transferle gelen yeni kayıtta `giris` sevk gününe yazılır
  ("… — <birim> (transferle geldi)"), `zimmet` hareketi her yeni kayıtta **Zimmet Tarihi** sütunuyla
  (eskiden hepsi aktarım günüydü). Mevcut (eşleşen) kayıtta zincir YAZILMAZ — koruma kutuları zimmet ve
  lokasyonu kilitlediği için; o kayıtlar cihaz kartındaki sevk işlemiyle taşınır.
  ⭐ **2026-11-08'den beri SEVK LİSTESİ KAYITLI CİHAZI DA TAŞIR** (kullanıcı: Batıyakası → Kulp I001 kargo
  listesi, 31 cihaz, HASAN BAYHAN'a zimmet) — yeni seçenek **`transfer_uygula`** ("Bu bir sevk listesi — sistemde
  kayıtlı cihazları da hedef projeye taşı"; yalnız Transfer Geldiği Birim sütunu eşlenmişse görünür, dosyada
  **Transfer Gönderen veya Transfer Teslim Tarihi** sütunu varsa VARSAYILAN AÇIK — Zekeriyaköy gibi envanter
  dosyalarının tarihçe sütunları kendiliğinden taşıma yapmasın). Satırda transfer_birim + transfer_tarihi dolu,
  hedef lokasyon BULUNMUŞ ve cihaz **başka lokasyondaysa**: eski zimmet `iade` (sevk günü) → `cim_transfer_gecmisi`
  (sevk + teslim) → yeni `zimmet`; lokasyon/durum/zimmet künyesi dosyadan YAZILIR (koruma kutuları bu alanları
  kilitlemez — sevk satırı bir karardır; diğer alanlar korumaya uyar). Durum `transfer` (yolda) ise zimmet
  temizlenir. **Cihaz zaten hedefteyse dokunulmaz** → tekrar yükleme idempotent. Rapor: "Kayıtlı olup hedef
  projeye taşınan cihazlar" tablosu (nereden → nereye, eski → yeni zimmet). Test (scratchpad `kulp2_test.php`,
  21 sağlama + MariaDB sayfa render): boş sistemde 31 yeni, kategoriler 15 kamera / 10 ağ (Reyee RG-EST310
  kablosuz köprü) / 3 switch / 3 aksesuar (PoE enjektör), giris→sevk→teslim→zimmet · 4'ü Batıyakası'nda kayıtlı
  (biri OSMAN UĞUR'da, biri serviste) → 26 yeni + 4 taşınan, zimmet dönemleri OSMAN kapalı / HASAN açık, zaten
  I001'deki cihaza hareket yazılmadı · kutu kapalıyken eski davranış · 2. yükleme 0 yeni / 0 taşınan / hareket aynı.
  Kaynak listede **ZAT80BC00789C** diğer Reyee serilerinden farklı (sonu harf) — etiketten kontrol edilmeli.
  ⭐ **FIRMWARE + LENS SÜTUNLARI (2026-11-22, kullanıcı: Batıyakası → Bozcaada RES Y024, 4 HiLook IPC-B120H-F IP kamera,
  Suat ASLAN)** — `CIM_ALAN`'a **`firmware`** (FIRMWARE · FIRMWARE SÜRÜMÜ · FW · YAZILIM SÜRÜMÜ; ⚠ çıplak 'VERSIYON' bilerek
  yok — o "Autocad Versiyon" gibi nota giden sütunlardır) → `it_cihazlar.firmware` (IT_EK_ALAN kolonu; eskiden sütun
  tanınmıyor, değer KAYBOLUYORDU) ve `ozellik` eş anlamlılarına **LENS** ("Lens: 4 mm" özelliğe birleşir). Şablon 39 → 40
  sütun ("Firmware", Dahili No'dan sonra). Test (MariaDB + gerçek 3 adımlı sayfa): 2 kayıtlı kamera (biri seri no, biri
  yalnız MAC ile — farklı ayraç biçimi) taşındı, OSMAN zimmeti iade → sevk → teslim → SUAT zimmet; 2 yeni kayıt
  giris → sevk → teslim → zimmet; durum `transfer_edildi`; 2. yükleme 0/0, hareket sayısı aynı. ⚠ Hedef lokasyon
  (Y024) ağaçta YOKSA kayıtlı cihazlar taşınmaz ve yeni kayıtlar lokasyonsuz açılır — lokasyon ÖNCE Tanımlar'dan eklenmeli.
  ⭐ **ADETLİ (SERİ NOSUZ) KALEM + "Adet" SÜTUNU (2026-11-22, kullanıcı: U055 Malatya → U059 Ümraniye sevki; 157 yangın
  dedektörü, 47 siren, 34 buton, 9 adaptör, 9 akü — "şimdilik IT modülünde olsun, mobilizasyondan sonra Depo'ya aktaracağım")** —
  `CIM_ALAN['adet']` (ADET · ADEDI · MIKTAR · MIKTARI · STOK ADEDI · QUANTITY · QTY; ⚠ çıplak 'STOK' bilerek yok) →
  `it_cihazlar.adet` (IT_EK_ALAN, sarf/aksesuar/bilesen'de görünür). Seri nosuz malzeme **model başına TEK kart + adet**
  olarak girer (155 dedektörü 155 karta bölmek anlamsız). ⚠ Kimliği olmayan satır eskiden her yüklemede yeni kart açıyordu:
  eşleşme zincirine son halka **`$byAdetli`** — seri/IFS/cihaz kodu/envanter/MAC'i boş, adet dolu satır AYNI lokasyonda aynı
  ad + marka + modeli taşıyan TEK adetli kartla eşleşir (yalnız aktarım ÖNCESİ kayıtlardan; iki aday varsa eşleşmez).
  Şablon 40 → 41 sütun ("Adet", Kapasite'den sonra). Test (MariaDB + gerçek sayfa): 114 seri nolu + 17 adetli satır, U055'te
  kayıtlı 3 cihaz taşındı · adetli dosya 2. kez → 0 yeni / 17 değişmeyen · `?sablon=mevcut` round-trip 131 → 0/0/131, adet 256.
  ⭐ **DOSYADA DURUMU HURDA / KAYIP / HİBE GELEN CİHAZ (2026-11-08, kullanıcı: 2 HP DesignJet T795 plotter,
  Kartal → M023, "EKSPER BİLİŞİM - İBRAHİM POLAT", zimmet 2024-01-01, durum hurda)** — eskiden yeni kayıt
  `durum='hurda'` + zimmetli kişiyle açılıyor, günlüğe düşüm hareketi YAZILMIYORDU: zimmet dönemi açık kalıyor,
  hurda tutanağı gerekçe/kişi bulamayıp bugüne düşüyordu. Yeni **`cim_dusum_kaydet()`**: cihaz kartındaki
  Hurdaya ayır / Kayıp / Hibe işlemiyle AYNI sonuç — zimmet künyesi (`personel_id/zimmetli/zimmet_tarihi`)
  temizlenir, `hurda|kayip|hibe` hareketi (kişi = dosyadaki zimmetli = teslim alan, tarih aktarım günü) yazılır →
  zimmet dönemi kapanır, `it_dusum_son` tutanağa kişiyi verir. Yeni kayıtta ve sevk listesiyle taşınan kayıtta
  çalışır. ⚠ **Envanterden düşmüş MEVCUT cihaz dosyadaki kişiye yeniden zimmetlenmez** (`$dustu` → CIM_ZIMMET_ALAN
  atlanır, zimmet hareketi yazılmaz) — yoksa tekrar yüklemede temizlenen zimmet geri gelirdi. Test
  (scratchpad `plotter_test.php` 7 sağlama): 2 yeni yazici · hurda · M023 · zimmet temiz · dönem 01.01.2024 → hurda
  ile kapalı · envanter sayımında yok · 2. yükleme 0/0, hareket aynı; kulp2 (A/B/C) · u051 · kulp · rehber testleri yeşil.
  Test (scratchpad `u051_test.php`, gerçek `cim_import` + MySQL DDL'yi SQLite'a çeviren `sqlite_pdo.php`):
  14 sütunun hepsi eşleşti · 50 yeni · kişi ve M023 lokasyonu bulundu · günlük giris→sevk→teslim→zimmet,
  tarihler 19/19/21/21 · `it_transfer_edilenler` hedefi "M023 Merkez Depo" okuyor · zimmet dönemi açık ·
  `it_transfer_durum_gocu` 0 · **2. yükleme 0 yeni / 0 güncellenen / 50 değişmeyen, hareket sayısı aynı**
  (23 sağlama). ⚠ Kaynak listede 2 seri no eksik yazılmış ("J764…", "7A0A08PAG8ED…") ve 1'i 16 hane —
  dosyada olduğu gibi aktarılır, nota uyarı düşer, cihaz etiketinden düzeltilmeli.
  **NVR KULLANICI HESAPLARI + DIŞ IP (2026-10-20, kullanıcı: "nvr cihazlarında cihaz kullanıcı bilgileri kısmı
  ekleyelim, beş kullanıcı hesabı olsun: kullanıcı adı - parola - seri no - dış IP; ip kameralar için de ip adresi,
  kullanıcı adı, parola, dış ip olsun")**
  • **`IT_HESAP_KAT = ['nvr' => 5]`** — çok hesaplı cihaz tipleri; yeni tip = sabite satır. Yeni kolon
  **`it_cihazlar.hesaplar`** (TEXT JSON `[{k:kullanıcı, s:parola, n:açıklama}]`, runtime ALTER). Cihaz formunda
  NVR'de 5 satırlık **"Cihaz Kullanıcı Hesapları"** tablosu (kullanıcı adı · parola [göz düğmesiyle göster/gizle] ·
  açıklama/yetki); **kullanıcı adı boş satır silinir**. Çekirdek `it_hesaplar($c)` (okuma) · `it_hesap_coz($post,$azami)`.
  ⚠ NVR `yonetim_kullanici`/`yonetim_sifre` ek alan listesinden ÇIKARILDI (tablo onların yerini aldı) ama **1. satır
  o iki kolona da yazılır** (geriye uyum); hesap tablosu boşsa eski tekli değerler 1. satır olarak okunur → mevcut
  NVR'lerin şifresi kaybolmaz. Kategori NVR'den başka tipe dönerse `hesaplar` temizlenir.
  • ⚠ **Parolalar yönetim şifresi kuralıyla aynı**: tablo formda yalnız `yetki_var('duzenle')` olana çizilir,
  yetkisiz kaydı mevcut hesaplara DOKUNMAZ; cihaz kartında kullanıcı adları herkese, parola yalnız duzenle'ye
  ("göster"), diğerlerine ••••••. Excel çıktısı / tutanak / aramaya GİRMEZ.
  • **`dis_ip`** (IT_EK_ALAN, VARCHAR(80); `nvr` + `kamera`): WAN/statik IP, port dahil. Cihaz kartında
  **tıklanabilir** (`it_ip_link()` yalnız `[A-Za-z0-9.-:[]]` kabul eder → `javascript:` gibi değerler düz metin
  kalır), merkezi izlemenin Ağ sütununda "Dış …" rozeti, `it_filtre` aramasında. Kamera zaten IP adresi
  (teknik bölüm) + kullanıcı adı + parola alanlarına sahipti; ek alan etiketleri "Yönetim Kullanıcısı/Şifresi" →
  **"Kullanıcı Adı" / "Parola"** oldu. NVR seri no'su mevcut Seri No alanıdır. ⚠ Excel içe aktarma `dis_ip`'i okumaz.
  Test (scratchpad): eski tekli şifre 1. satıra geliyor · 5 satırlık POST'ta boş satır atıldı, 1. satır tekli
  kolonlara yazıldı · yetkisiz kartta parola maskeli · `javascript:` dış IP link olmadı · kategori değişince temizlendi ·
  Chromium'da 11 sağlama (NVR'de tablo + dış IP açık / tekli alan kapalı, kamerada tersi, monitörde ikisi kapalı,
  göz düğmesi, FormData 5 satır); 6 IT sayfası uyarısız, inline JS temiz.
  **"YERİ BELİRSİZ" DURUMU (2026-10-20, kullanıcı: "durumlar kısmına nerde olduğu belli değil seçeneğini
  ekleyelim")** — `IT_DURUM`'a **`belirsiz`** ("Yeri Belirsiz", sarı, `bi-geo-alt`): sayımda bulunamayan /
  kimde olduğu bilinmeyen cihaz. ⚠ **Kayıp DEĞİLDİR — aranıyor**: `IT_DURUM_DUSEN`'e GİRMEZ (envanterde ve mali
  değerde sayılır, varsayılan listede görünür) ve **zimmet DÜŞÜRÜLMEZ** (sorumluluk son zimmetlide kalır).
  • Cihaz kartı işlem menüsünde yeni **"Konum"** grubu: *Yeri belirsiz (nerede olduğu belli değil)* ↔ durum
  belirsizken *Cihaz bulundu* (isteğe bağlı "bulunduğu lokasyon" seçimi lokasyonu günceller; durum zimmetliyse
  `aktif`, değilse `depoda` olur). Bulunamazsa mevcut *Kayıp / çalıntı bildir* ile envanterden düşürülür.
  `IT_HAREKET`'e `belirsiz` + `bulundu`; günlük satırı son bilinen lokasyonu ve zimmetliyi yazar.
  • `it_ozet()` `belirsiz` sayacı → dashboard'a **"Yeri belirsiz"** KPI'ı (`cihazlar.php?durum=belirsiz`).
  `cim_durum()` Excel'den BELİRSİZ · BULUNAMADI · BİLİNMİYOR · NEREDE/NERDE · "BELLİ DEĞİL" → `belirsiz` okur
  (ARIZA'dan önce denenir). Personel zimmet geçmişi bu iki hareketi listeler, raporlardaki aylık trendde
  "sorun" serisine girer. Durum menüleri / Tanımlar › Durumlar `IT_DURUM`'dan türediği için kendiliğinden geldi.
  Test: `bel_test.php` 15 sağlama + sayfadan belirsiz → bulundu (lokasyonlu/lokasyonsuz), düşmüş cihazda menü
  çıkmıyor, 7 IT sayfası uyarısız, inline JS temiz.
  **KATEGORİ "+" — KULLANICI KATEGORİLERİ (2026-10-15, kullanıcı: "yeni cihaz kısmında kategori ekleme
  kısmına + butonu ekleyelim, marka ve modelde olduğu gibi")** — kategoriler o güne dek yalnız koda gömülü
  `IT_KATEGORI` sabitiydi; listede olmayan bir cihaz tipi (akıllı saat, telsiz, jeneratör…) "Diğer"e düşüyordu.
  • **Sistem kategorileri sabitte KALIR** (ikon · `IT_EK_ALAN` tipe özel alanlar · `cim_kategori` kelime
  haritası onlara bağlı); kullanıcının ekledikleri **`it_tanimlar`**'da tutulur: `tur='kategori'` ·
  `kod` = anahtar · `ad` · **`aciklama` = grup anahtarı** (IT_GRUP). İkon = grubun ikonu.
  • ⚠⚠ **Kategori okuyan HER YER `it_kategoriler()` kullanır** (= `IT_KATEGORI + it_kategori_ozel()`), doğrudan
  `IT_KATEGORI[...]` OKUNMAZ — aksi halde eklenen kategori o ekranda anahtarıyla (`x_el_telsizi`) görünür ya da
  doğrulamadan geçmez. Yardımcılar: `it_kategori_ozel($pdo=null,$tazele)` (istek başına bir okuma; PDO verilmezse
  sayfanın `$GLOBALS['pdoIt']`'i — `it_kategoriAd` gibi PDO almayanlar da tanısın) · `it_kategori_var()` (form/süzgeç
  doğrulaması) · `it_kategori_ekle($pdo,$ad,$grup)` · `it_kategori_guncelle` · `it_kategori_sil`. `it_grup`,
  `it_grup_kategorileri`, `it_kategori_agaci`, `it_kategoriAd/Ikon`, `it_filtre`, `cim_kategori` (birebir ad
  eşleşmesi), cihaz formu/toplu ekleme doğrulaması, cihaz listesi süzgeci ve içe aktarma raporları buna çevrildi.
  • ⚠ **Anahtar `x_` önekli** üretilir (`it_kategori_anahtar`: Türkçe → ASCII, `kategori VARCHAR(20)`'ye sığar,
  çakışırsa `_2`): sistem anahtarları bu önekle başlamaz, sabite ileride eklenen kategori kullanıcınınkiyle
  ÇAKIŞAMAZ. Çakışırsa sistem kazanır (`IT_KATEGORI + …`). **Anahtar ad değişse de sabit kalır** — cihazlar anahtarı taşır.
  • **Mükerrer engeli SİSTEM kategorileri dahil `it_norm` ile**: "monitör" ya da "mouse" yazılırsa yeni kategori
  AÇILMAZ, mevcut seçilir (`yeni:false`).
  • **Cihaz formu**: Kategori select'i input-group + **"+" düğmesi** (`can_edit()`) → küçük pencere: **ad + varlık
  grubu** (grup varsayılanı o an seçili kategorinin grubu; merkezi izleme/raporlar gruba göre toplar) → uç
  `islem=kategori_ekle` (marka "+"ından AYRI uç — kategoride ad yetmez, grup da gerekir) → seçenek grubunun
  `optgroup[data-grup]`'una eklenir, SEÇİLİR, `change` yayılır (tipe özel alan gizleme + aranabilir menü etiketi).
  Bootstrap yüklenemezse `prompt` yedeği (grup Diğer). ⚠ Eklenen kategoride `IT_EK_ALAN` tipe özel alanları AÇILMAZ.
  • **Tanımlar › Kategoriler**: ekle formu (ad + grup) + eklenenlerde "eklenen" rozeti, yeniden adlandır / grup
  değiştir (`?kat=`), **cihazda kullanılmıyorsa sil** (kullanılıyorsa çöp kutusu kapalı); sistem kategorileri
  yalnız sayımla listelenir. Hepsi `audit_log`'lu.
  Test (scratchpad): `kat_test.php` **36 sağlama** (anahtar üretimi · 20 karakter · sembollü ad · mükerrer/sistem adı ·
  geçersiz grup · silme engeli · yeniden adlandırma çakışması · sistem anahtarına yazılmış satır sistemi ezmiyor ·
  it_filtre · cim_kategori) · `kat_kos.php` ile uç (yeni/tekrar/boş/yetkisiz), cihaz kaydı (geçersiz anahtar → diger),
  Tanımlar CRUD ve 11 IT sayfası uyarısız · Chromium'da kendini doğrulayan sayfa **21 sağlama** (pencere, grup
  varsayılanı, Enter, istek gövdesi+csrf, doğru optgroup, change, menü etiketi, ek alanlar gizli, hata gösterimi,
  eksik optgroup oluşturma, prompt yedeği, FormData).
  **SAHİPSİZ DOSYA TEMİZLİĞİ (2026-10-15, kullanıcı: "eski sürümleri silince bağlantı mı siliniyor yoksa
  dosya sunucuda mı kalıyor — yer kaplamasın")** — cevap: cihaz kartından belge silmek (`it_belge_sil`) dosyayı
  da diskten siler; **ortak dosya** (toplu tutanak, N cihaza bağlı) yalnız SON bağ koptuğunda gider; yeni sürüm
  yüklemek eskisini SİLMEZ. Ama `it_belge_sil` `@unlink` kullandığından **sunucu izni yoksa kayıt kalkar, dosya
  sessizce diskte kalır** — bunu görünür kılmak için:
  • **`it/dosya_temizlik.php`** (sidebar "Dosya Temizliği", `yetki_var('duzenle')`) + çekirdek **`it/_temizlik.php`**
  (`itt_*`). Yalnız IT'nin KENDİ klasörleri taranır (`IT_TEMIZLIK_KOK`: `uploads/it_envanter` · `uploads/it_form_bekleyen`;
  §0 — PTS vb. başka modülün uploads'una dokunulmaz). **Sahipsiz** = hiçbir `it_belgeler.dosya_url` ve hiçbir
  `it_cihazlar.foto_url` işaret etmiyor (`itt_yol()` "./" ve "/" öneklerini eşitler). KPI: toplam · kayda bağlı ·
  sahipsiz (silinebilir, boyutla) · korunan · **kırık bağlantı** (kaydı var dosyası yok — kartta görünür ama açılmaz;
  yer kaplamadığı için yalnız listelenir, cihaz kartından silinir). Tablo büyükten küçüğe, satırda "aç" bağlantısı.
  • ⚠ **Yeni dosyalar KORUNUR** (`IT_TEMIZLIK_YENI_SN` = 2 saat): `it_belge_kaydet` dosyayı ÖNCE diske yazıp kaydı
  SONRA ekler — tarama tam o anda çalışırsa yükleme sürmekte olan dosya sahipsiz görünürdü. Form aktarımının geçici
  klasöründe (DB'ye yazılmaz, oturumda tutulur) sınır `IT_TEMIZLIK_BEKLEYEN_SN` = 2 gün.
  • ⚠ **`itt_sil()` her dosyayı SİLME ANINDA yeniden doğrular**: IT kök klasörü içinde mi (`realpath` + "..",
  mutlak yol, NUL reddi) · symlink değil mi · hâlâ sahipsiz mi (ekran açıkken kayda bağlanan dosya silinmez) ·
  yeterince eski mi. **"Tümünü sil" listeyi formdan TAŞIMAZ**, sunucuda yeniden tarar (binlerce dosyada
  `max_input_vars` sınırına takılmasın). Silinemeyen dosya **sebebiyle raporlanır** — "klasöre yazma izni yok"
  çıkarsa aaPanel'den `uploads/it_envanter` sahibi/izni web kullanıcısına verilmeli (ekranda bu yazar).
  Boşalan cihaz klasörleri kaldırılır, kök klasörlere dokunulmaz; işlem `audit_log`'a yazılır, sonuç PRG ile gösterilir.
  Test (scratchpad): `itt_test.php` **32 sağlama** (bağlı/ortak/foto_url/"./" önekli dosya korunur · yeni yükleme ve
  yeni geçici form korunur · `.htaccess`, symlink, `uploads/pts` atlanır · `../`, mutlak yol, başka modül, symlink
  silme isteği reddedilir · tarama sonrası kayda bağlanan dosya silinmez · tümünü sil + boş klasör kaldırma) ·
  **gerçek izin hatası** `setpriv --reuid=65534` ile: dosya kaldı, ekran "silinemedi (klasöre yazma izni yok) —
  Permission denied" dedi · `dt_kos.php` ile sayfa: GET uyarısız, seçili sil → 1 dosya, yetkisiz "tümünü sil"
  reddedildi (onay kutuları çizilmiyor), yetkili "tümünü sil" → 6 dosya + boş klasör, ikinci tarama "sahipsiz yok".
  **TAHSİS FORMU İLE TOPLU İÇE AKTARMA (2026-09-17, kullanıcı: "böyle cihaz bilgileri olduğu Excel ve
  PDF formu var, cihaz bilgilerini buradan alalım, dışarıdan form al seçeneği ekleyelim, cihaz bilgileri
  güncellensin, toplu dosya ekleme özelliği olsun")** — kaynak: kurumsal **CİHAZ TAHSİS FORMU**
  (`B053 - Sergender Atmaca.xlsx`). ⚠ Bu bir **TABLO DEĞİL FORM**dur: bir dosya = BİR cihaz, alanlar alt alta
  "etiket | değer" durur. Mevcut `cihaz_import.php` satır-sütun ızgarası beklediğinden bu düzeni okuyamaz.
  • **Yeni çekirdek `it/_form_import.php` (fim_*)** — dosya okuma/normalize/lokasyon-personel eşleştirme yine
  ORTAK katmandan gelir (`_import.php` pim_* · `_cihaz_import.php` cim_*), yalnız OKUMA biçimi farklıdır.
  `FIM_ALAN` etiket→alan haritası (Cihaz Kodu · Marka · Model · Serial · Alış Tarihi · Tedarikçi · Fatura No ·
  İşletim Sistemi · İşlemci · Ram · Harddisk Markası/Modeli/Kapasitesi/Serial · Anakart · Ekran Kartı ·
  Ethernet · Kart Okuyucu · Ebat · Ad Soyad · Mail Adresi). `FIM_COKLU` alanlarda değerler
  "Başlık: değer" olarak BİRLEŞİR (disk = marka + model + kapasite).
  • ⚠⚠ **DEĞER YALNIZ SONRAKİ 3 SÜTUNDA ARANIR** (`fim_sayfa_ciftleri` `$pencere`): gerçek formun sağında
  bir de **TİP EFSANESİ** sütunu var ("B - Bilgisayar", "D - Diğer", "M - Monitör"…). Sınırsız sağa bakan
  bir okuyucu, değeri BOŞ olan "Marka" satırında efsaneyi değer sanıp **marka = "D - Diğer"** yazıyordu.
  Ayrıca yandaki hücre başka bir ETİKETSE değer sayılmaz (yatay başlık satırı tuzağı).
  • ⚠ **Doğru sayfa seçilir**: kurumsal form dosyasında asıl formun yanında Excel'in kendi İngilizce şablonu
  da duruyor ("Home Contents Inventory List" — Insurance policy number…). Sayfalar etiket eşleşmesine göre
  PUANLANIR, "TAHSİS FORMU" başlığı taşıyan sayfa +100 alır. `FIM_MIN_ESLESME` (3) altındaki dosya
  "form değil" diye reddedilir — ⚠ ilk sürümde bu eşik yalnız xlsx yolunda vardı, alakasız bir .txt
  ön izlemeye düşüyordu; metin/PDF yollarına da eklendi.
  • **Kategori** üç kaynaktan: form kısaltması (`FIM_TIP_KOD` B→bilgisayar · N→laptop · M→monitor ·
  YF→yazici · D→diger) → metinden `cim_kategori()` → **sayfa adı** ("Bilgisayar").
  • **`it/form_import.php` — ÇOKLU dosya** (`dosya[]` multiple), 2 adım: yükle → **ön izleme**
  (her form hangi cihazla eşleşti, hangi alanlar dolacak, kullanıcı kim) → aktar → rapor.
  Yüklenen dosyalar `uploads/it_form_bekleyen/` altında geçici durur (2 günde temizlenir, `.gitignore`'da).
  Seçenekler: **yalnız boş alanları doldur** (eski tarihli form yeni veriyi EZMESİN) · eşleşmeyen kişi için
  personel kartı aç · form dosyasını `belge` mi **imzalı zimmet tutanağı** mı sayacağı.
  • **Eşleşme** cihaz kodu → IFS nesne no → seri no → envanter no; eşleşende **yalnız formda DOLU gelen
  alanlar** güncellenir (boş hücre veri silmez), eşleşme yoksa **yeni cihaz** açılır (envanter no otomatik).
  Form dosyası cihaza **belge olarak bağlanır**; ⚠ aynı form ikinci kez yüklenirse `it_belge_md5ler` ile
  bayt karşılaştırılıp MÜKERRER eklenmez. Yaşam günlüğüne `guncelleme` / `giris` (+`zimmet`) satırı yazılır.
  • **PDF**: `fat_dosyadan_metin()` (includes/fatura.php) ile pdftotext → AI belge okuma zinciri kullanılır;
  ikisi de yoksa "formu .xlsx olarak kaydedin" der. Metin yolu "Etiket: değer" satırlarını ayrıştırır.
  • ⚠ **`it_import_log` kolonları**: `dosya · bicim · okunan · yeni · guncellenen · degismeyen · atlanan ·
  ayrilan · kullanici` (ilk sürümde olmayan `satir` kolonuna yazılıyordu → aktarım başarılıyken ekranda
  "Aktarım hatası" çıkıyor ve geçici dosyalar silinmiyordu). **Günlük yazımı artık İKİNCİL**: kendi
  try/catch'inde, hata çıksa da aktarım geçerli sayılır ve temizlik yapılır.
  • Giriş noktaları: **Cihazlar** ekranında "Form ile Aktar" + **Cihaz İçe Aktar** ekranında aynı düğme
  (sidebar'a satır eklenmedi — iki içe aktarma da kendi liste sayfasından girilir). Yetki:
  `sayfa_islemi()` regex'ine `form_import` eklendi → **giris**.
  **Gerçek formla doğrulandı**: B053 formu mevcut cihazla **cihaz kodundan** eşleşti ve 12 alan doldu
  (alış tarihi · tedarikçi · fatura no · işletim sistemi · işlemci · ram · ekran kartı · anakart · disk ·
  disk seri · personel · zimmetli); Marka/Model/Serial formda BOŞ olduğu için yazılmadı (efsane tuzağı yok).
  **2. ve 3. yükleme 0 güncellenen / 0 yeni belge** (idempotent). Toplu yüklemede xlsx + txt form birlikte
  işlendi (1 güncellenen + 1 yeni cihaz), alakasız dosya "form değil" diye reddedildi, "yalnız boş alanları
  doldur" seçeneğinde elle girilmiş tedarikçi KORUNDU, aktarım sonrası geçici klasör ve oturum temizlendi.
  Test koşucusu: `itsm/run_form.php` (⚠ `redirect()` `exit` çağırdığından oturum/çıktı
  `register_shutdown_function` ile yazılır, yoksa yönlendirme sonrası adım veriyi bulamaz).

  **PERSONEL KARTI: SEÇİLEBİLİR UNVAN/BİRİM + AYRIK İLETİŞİM (2026-09-16, kullanıcı: "ünvanlar
  seçilebilir olsun yoksa ekleme özelliği olsun; telefon kısa kodu var, şirket sabit masa telefonu var,
  hepsi dört haneli; şirket hattı ve şahsi numara kısmı olsun, mailde aynı şekilde, birimde aynı açılır
  olsun VERİ BÜTÜNLÜĞÜ İÇİN")** — `personel_form.php`'de Unvan ve Birim serbest METİN + datalist'ti;
  datalist yalnız ÖNERİdir, kullanıcı istediğini yazabiliyordu ve aynı görev **"Şantiye Şefi" /
  "ŞANTİYE ŞEFİ" / "Satıs Uzmanı"** diye bölünüyordu (gerçek veride 86 farklı unvan → normalize edilince
  **81**; 5'i yalnızca YAZIM farkıydı). Telefon/e-posta ise TEK alandı: dahili mi, cep mi, şahsi mi belli değildi.
  • **Unvan ve Birim artık `<select>`** — `it_tanim_options($pdo,'unvan'|'birim',$secili)`. `IT_TANIM_TUR`'a
  iki tür eklendi ve sabite **4. eleman: KAYNAK TABLO** geldi (`it_tanim_tablosu()`); marka/model/tedarikçi/
  şirket `it_cihazlar`dan, **unvan/birim `it_personel`den** beslenir. `it_tanim_oneri` ve `it_tanim_kullanim`
  bu tablodan okur (kullanım sayısı "N kişi" yazar ve `personel.php?q=`'ya gider).
  • **"+" düğmesi = listede yoksa oluştur** (`can_edit()`), cihaz formundaki Marka ekleyicisiyle AYNI akış:
  `prompt` → sayfanın kendi POST ucu (`islem=tanim_ekle`, CSRF gövdede, **beyaz liste yalnız unvan|birim**)
  → dönen ad select'e eklenip seçilir. Mükerrer engeli `it_norm` ile.
  • **`it_tanim_kisi_seed()`** — mevcut personel kartlarındaki unvan/birim değerleri + lokasyon ağacındaki
  'birim' düğümleri tanım listesine BİR KEZ taşınır (idempotent; personel formu, Tanımlar ekranı ve
  `kurulum_it` çağırır). ⚠⚠ İlk sürüm karşılaştırmayı `it_tanim_oneri` ile yapıyordu — o zaten kaynak
  tablodaki değerleri de katıyor, dolayısıyla **her aday "zaten var" görünüp HİÇBİR ŞEY eklenmiyordu**
  (86 unvan varken liste boş kalıyordu); karşılaştırma `it_tanim_liste` (yalnız tanım tablosu) ile yapılır.
  • ⚠ **`it_tanim_ekle`'de biçim EN SONDA uygulanır**: "kayıtlarda geçen yazımı benimse" adımı
  unvan/birim için büyük harf kuralını eziyordu (listede "Dizayn Mimarı", kayıtta "DİZAYN MİMARI").
  `it_tanim_bicim()` (unvan/birim → `it_buyuk`) + `it_tanim_uzunluk()` (marka 80 · unvan/birim 100 · diğer 120).
  • **İLETİŞİM ÜÇE AYRILDI** — yeni kolonlar (runtime ALTER, `it_personel_semasi_kur`): **`dahili`**
  (masa telefonu kısa kodu, VARCHAR(10)) · **`telefon_sahsi`** · **`eposta_sahsi`**.
  ⚠⚠ **`telefon` ve `eposta` sütunlarının ANLAMI DEĞİŞMEDİ — ikisi de ŞİRKET bilgisidir**: kayıtlı veri
  zaten kurumsal cep/mail olduğundan hiçbir göç gerekmedi, tutanak/liste/Excel/arama eskisi gibi çalışıyor.
  Formda etiketler **Dahili · Şirket Hattı · Şahsi Numara · Şirket E-postası · Şahsi E-posta**.
  • **`it_telefon()`** (çekirdek): "+905491795463" · "5491795463" · "0549-179-54-63" → `0549 179 54 63`;
  tanınmayan biçim (yurt dışı) OLDUĞU GİBİ kalır. **`pim_telefon` artık buna devreder** — form ile içe
  aktarma TEK biçim üretir. **`it_dahili()`**: yalnız rakam ("#1234" → 1234), 3–6 hane dışında `null`
  döner ve form "3–6 hane olmalı (şirkette 4 hanelidir)" uyarısı verir (santralde bulunamayan numara
  sessizce kaydedilmesin). E-posta `FILTER_VALIDATE_EMAIL` ile denetlenir, küçük harfe çevrilir.
  • Gösterim: `personel.php`'ye **Dahili sütunu** (sıralanabilir, `ERN_KOLON` gövde hücresi başlık
  sırasıyla eşleştiği için `td` de aynı sıraya kondu, "Kayıt yok" colspan 10→11) + Excel 5 yeni sütun ·
  `personel_detay` beş satır · **zimmet tutanağı** TELEFON hücresine "· dahili 1234" · arama
  (`it_personel_suz`/`it_personel_ara`) dahili ve şahsi alanları da kapsar.
  • **İçe aktarma**: `PIM_ALAN`'a `dahili` · `telefon_sahsi` · `eposta_sahsi`; merge alan listeleri,
  INSERT, "en dolu kart" puanı ve mükerrer birleştirme yeni alanları taşır. Şablon 12 → **15 sütun**.
  ⚠⚠ **Eş anlamlılar NORMALİZE yazılmalı** — `pim_norm` noktalamayı BOŞLUĞA çevirir: "Şirket E-postası"
  → `SIRKET E POSTASI`, "Şahsi E-posta" → `SAHSI E POSTA`. İlk sürümde tireli yazılmıştı, round-trip
  testinde **"Şirket Hattı"→notlar · "Şirket E-postası"→notlar · "Şahsi E-posta"→eposta** diye yanlış
  eşleşti (cihaz aktarımındaki "FIYAT (USD)" tuzağının aynısı). Düzeltildikten sonra `?sablon=mevcut`
  round-trip **158 satır → 0 yeni / 0 güncellenen / 155 değişmeyen**, eşleşmeyen sütun YOK
  (3 atlanan = sicili/e-postası olmayan aynı adlı 4 kayıt — içe aktarma bilerek tahmin etmiyor).
  • **Tanımlar ekranına iki sekme**: **Unvanlar** · **Birimler** (`it/tanimlar.php`); açıklama bandı
  türe göre değişir ("seçenek listesidir, serbest metin girilemez").
  Test (itsm): tanım ucu — yeni unvan · farklı yazımla tekrar → `yeni:false` · izinsiz tür (`sirket`)
  reddedildi · boş ad reddedildi; kayıt — "#1234"→1234, "+905491795463"→"0549 179 54 63",
  "Erdem.Cankur@ERN.com.tr"→küçük harf, ad/soyad/unvan/birim BÜYÜK HARF; doğrulama — dahili "12"/"abc"
  ve bozuk e-posta engellendi; seed 81 unvan + 8 birim üretti, **ikinci çalıştırmada değişmedi**,
  tanımlarda küçük harf 0; 12 IT sayfası uyarısız render, inline JS temiz.

  **ALIŞ / FİYAT / KUR KÜNYESİ (2026-09-16, kullanıcı: "cihaz bilgileri ve alış ve fiyat kur bilgileri
  ekliyelim")** — kaynak: **Zekeriyaköy envanter dosyası** (`ZEKERİYAKÖY Env..xlsx`, 8 sayfa × 65 sütun,
  132 veri satırı: notebook 43 · monitör 28 · kamera 29 · OEM 18 · masaüstü 6 · tablet 5 · network 3 ·
  Yazıcı boş). Dosyanın ayırt edici yanı **fiyatın üç sütunda** tutulması: *Fiyat (USD)* · *Fiyat (TL)* · *Kur*.
  • ⚠⚠ **`fiyat` sütununun ANLAMI DEĞİŞTİ**: eskiden birimsizdi ve her yerde TL sanılıyordu; artık
  **alındığı para birimindeki tutardır**. Yeni kolonlar (`it_ek_alan_semasi_kur`, runtime ALTER):
  **`para_birimi`** (VARCHAR(3), varsayılan `TRY`) · **`kur`** (alış GÜNÜNDEKİ kur) · **`fiyat_tl`**
  (TL karşılığı, türetilir ve SAKLANIR) · `sas_ref` (satın alma referansı) · `transfer_birim` /
  `transfer_tarihi` (cihazın geldiği birim) · `cozunurluk` · `disk_seri`.
  • **`IT_PARA` sabiti** (TRY · USD · EUR · GBP → [ad, simge, ondalık]); yeni birim = tek satır.
  `it_para_norm()` serbest metni anahtara çevirir ("$"/"Dolar" → USD).
  • **`it_fiyat_coz($fiyat,$para,$kur,$tlTutar)` — tek çözümleyici**: kaynak dosyalarda üçü birden gelmez,
  eksik olan TÜRETİLİR → TRY ise kur 1 · fiyat+kur → TL · **fiyat + TL tutarı → kur = TL ÷ fiyat**
  (dosyada Kur çoğu satırda 0'dır) · yalnız TL tutarı → TRY. Form da içe aktarma da BUNU çağırır.
  • ⚠⚠ **MALİ DEĞER ARTIK `fiyat` TOPLAMI DEĞİL**: farklı para birimlerindeki tutarları toplamak yanlıştır.
  SQL parçası **`it_mali_tl($alias='')`** = `COALESCE(fiyat_tl, CASE WHEN para_birimi='TRY' THEN fiyat END)`
  (eski kayıtlar TRY varsayıldığından `fiyat`a düşer; **TL karşılığı bilinmeyen döviz tutarı toplama GİRMEZ**).
  PHP karşılığı `it_mali_deger($satir)`. `it_envanterde()` ile aynı gerekçe: kural TEK yerde, sorgulara
  elle yazılmaz. Dönüştürülen 11 çağrı: _ortak(it_ozet) · cihazlar · varliklar · index(2) · personel ·
  raporlar(5) + zimmet/hurda tutanağı ve personel kartındaki PHP toplamları.
  • ⚠⚠ **KURUN NOKTASI ONDALIKTIR** — `it_kur()`: genel sayı okuyucu `it_sayi("8.171")`i Türkçe binlik
  ayracı sayıp **8171** yapıyordu; kur 1000 kat şişince TL karşılığı da şişiyordu (round-trip testinde
  `kur 8.171 → 8171`, `fiyat_tl 9448,94 → 9.448.944` diye yakalandı). Kur asla binliğe çıkmaz, bu yüzden
  ayrı ayrıştırılır; virgül varsa nokta binliktir ("8.171,25"). Aynı tuzak akaryakıtta `ak_sayi` /
  `ak_sayi_form` ayrımına yol açmıştı. `cim_kur()` buna devreder — form ve içe aktarma TEK kuralı paylaşır.
  • **Cihaz formunda "SATIN ALMA & FİYAT / KUR" bloğu**: Alış Tutarı · Para Birimi (select) · Kur ·
  **TL Karşılığı (salt okunur, canlı hesaplanır)** + SAS Ref · Alınan Şirket · Transfer Geldiği Birim/Tarihi.
  Para birimi TL seçilince kur ve TL kutuları GİZLENİR (kur 1, tekrar yazdırmak anlamsız). Sunucudaki
  `it_fiyat_coz` aynı hesabı yapar; JS yalnız ön izlemedir. Cihaz kartında döviz alışında "Kur (alış günü)"
  ve "TL Karşılığı" ayrı satır (TL alışta gösterilmez).
  • **Raporlara "Para birimine göre alış" tablosu**: para birimi başına cihaz adedi · alış tutarı (kendi
  biriminde) · TL karşılığı + **"N cihazın kuru girilmemiş — TL karşılığı toplama girmedi"** rozeti
  (toplam sessizce eksik kalmasın). Excel'e ayrı sayfa, PDF/yazdırmaya ayrı bölüm. "En Değerli Cihazlar"
  artık **TL karşılığına göre** sıralanır ve tutarı para birimiyle yazar (`it_fiyat_yaz`).
  • **İçe aktarma** (`CIM_ALAN`): `fiyat_usd` (döviz) · `fiyat` (TL) · `kur` · `para_birimi` · `sas_ref` ·
  `transfer_birim` · `transfer_tarihi` · `cozunurluk` · `disk_seri` eş anlamlıları; `cim_fiyat_kunyesi()`
  üçlüyü `it_fiyat_coz`a verir. ⚠ **Eş anlamlılar NORMALİZE biçimde yazılır** — `pim_norm` noktalama
  attığından "FIYAT (USD)" hiç eşleşmez, doğrusu `FIYAT USD`. Ayrıca bu dosyanın başlıkları için
  `CIHAZ TIPI`→kategori · `CIHAZ NO`→cihaz_kodu · `IFS KOD`→varlik_kodu · `ANA KART`→anakart ·
  `RPM`/`HARDDISK *`→disk eklendi; **"… Versiyon" sütunları (Autocad/Netcad/SAP/Probina/Visio) nota
  "Başlık: değer" olarak** yazılır. Şablon 32 → **38 sütun** (Fiyat (TL) · Fiyat (USD) · Kur · SAS Ref ·
  Şirket · Transfer Geldiği Birim · Transfer Tarihi).
  • ⚠⚠ **`cim_kategori()`'de İKİ HATA düzeltildi** (round-trip testi ortaya çıkardı):
  (1) **`'IHA'` (drone) "AĞ CİHAZI"nın İÇİNDE geçiyordu** → düz `str_contains` yüzünden **her ağ cihazı
  drone sayılıyordu**. Kısa anahtar kelimeler (**≤4 harf**: IHA · TV · PC · PTZ · DECT · UPS…) artık
  **kelime sınırıyla** aranır; uzun kelimelerde substring kalır (Türkçe ekleri yakalasın: "MONİTÖRÜ"→monitor).
  (2) Şablon "Kategori" sütununa **etiketi** yazdığından (`?sablon=mevcut`) geri yüklemede kategori
  kayıyordu ("Aksesuar" hiçbir kelimeyle eşleşmeyip `diger`e düşüyordu) → artık **önce birebir
  anahtar/etiket** eşleşmesi denenir.
  • **Yeni kategoriler**: **`ups`** (UPS / Kesintisiz Güç) ve **`kabinet`** (Kabinet / Rack), ikisi de
  `ag` grubunda. UPS eskiden `aksesuar` kelime listesindeydi — altyapı varlığıdır, aksesuar değil;
  kelime `aksesuar`dan ÇIKARILDI. Ayrıca `DECK/DECT TELEFON`→ip_telefon · `BAZ İSTASYONU`→ag ·
  `HDD STATION`/`DOCKING STATION`/`KONFERANS`→aksesuar.
  **Gerçek dosyayla doğrulandı**: 8 sayfa üst üste → 132 okunan = 56 yeni + 55 güncellenen + 3 değişmeyen
  + 18 atlanan (**sağlama tutuyor**); **2. ve 3. yükleme 0 yeni / 0 güncellenen / 114 değişmeyen**
  (mükerrer oluşmuyor). Kur matematiği Excel'le birebir: 1040,76 $ × 7,6708 = 7.983,46 ₺ ·
  1156,40 $ × **8,171 (Kur sütunu 0'dı, TL'den türetildi)** = 9.448,94 ₺. `?sablon=mevcut` round-trip
  **505 satır → 0 yeni / 0 güncellenen / 505 değişmeyen**, eşleşmeyen sütun YOK.
  ⚠ Kaynak dosyada **8 DECT telefonun "Serial" sütununda aynı değer** var (`S30852-H2974-R102` — bu bir
  MODEL/parça numarasıdır, seri no değil): 7'si "aynı dosyada tekrar" diye atlanır. Bu §"aynı modelden
  onlarca adet" kuralının veri kalitesi tarafıdır — ayrı kayıt isteniyorsa her cihaza gerçek seri no girilmeli.
  Duman testi: `itsm/sync.php` (repodaki it/*.php + includes'ı harness'e kopyalar — elle yamalı kopya
  bayatlıyordu, csmoke/pk_sync deseni), `itsm/kur_test.php` (17 sağlama), `itsm/zk_tam.php` (8 sayfa zinciri),
  `itsm/rt.php` (round-trip).

  **PERSONEL ARAMA + BÜYÜK HARF (2026-09-11, kullanıcı isteği)** — iki şikâyet:
  "personel adı ve soyadı yazıldığı zaman kayıt bulunamıyor" + "kayıtların hepsi büyük harf olsun".
  • ⚠⚠ **Ad SOYAD birlikte yazılınca HİÇ sonuç çıkmıyordu**: `personel.php` araması
  `p.ad LIKE ? OR p.soyad LIKE ? OR …` ile her alanı AYRI AYRI karşılaştırıyordu — "Fırat Acı"
  tek bir alanın içinde geçmediği için eşleşme yoktu; ayrıca LIKE'ta Türkçe **'İ' ile 'i' eşleşmez**
  ("ismail" → "İSMAİL" bulunamıyordu). LIKE süzgeci KALDIRILDI, yerine **`it_personel_suz()`**
  (`_ortak.php`) geldi: fetch sonrası PHP'de `it_norm` ile süzer, **kelime sırası serbest**
  ("acı fırat" da bulur) ve her kelime **ad+soyad+sicil+unvan+birim+telefon+e-posta+lokasyon**
  bütününde aranır (depo `dp_kalem_ara` · IT `it_personel_ara` ile aynı gerekçe ve desen).
  • **Cihaz/varlık listelerinde de kişi adıyla arama**: `it_filtre()` artık isteğe bağlı ikinci
  parametre `?PDO $pdo` alır; arama metni `it_personel_ara` ile personel kartlarıyla da eşleştirilip
  bulunan kişilerin cihazları `personel_id IN (…)` ile sonuca EKLENİR — "medetogullari" (ASCII) yazınca
  "ÜMİT MEDETOĞULLARI"nın cihazı, "yildiz akin" yazınca "AKIN YILDIZ"ınki gelir. `cihazlar.php` ve
  `varliklar.php` `$pdoIt` geçer; pdo verilmezse eski LIKE davranışı sürer (geriye uyumlu).
  • **Kayıtlar tek biçim BÜYÜK HARF** — yeni yardımcı **`it_buyuk()`**: ⚠ `mb_strtoupper` Türkçe
  bilmez ('i' → 'I' olur, 'İ' olmalı), bu yüzden önce i→İ / ı→I elle değiştirilir
  ("Fırat Acı" → FIRAT ACI, "İsmail Şahin" → İSMAİL ŞAHİN, "Sisge" → SİSGE).
  Uygulandığı yerler: `personel_form.php` kaydı (ad · soyad · unvan · birim; lokasyondan türeyen birim
  dahil) · personel içe aktarma (`pim_satir_cozumle` **`opt['yazim']`**: `buyuk` VARSAYILAN · `bas_harf` ·
  `''` dosyadaki hâli — import ekranındaki eski "baş harfi büyük yaz" kutusu **açılır menü** oldu; eski
  `opt['bas_harf']` geriye uyumlu okunur) · cihaz içe aktarmada açılan personel kartları ve eşleşmeyen
  `zimmetli` metni (`_cihaz_import.php`).
  • **Mevcut kayıtlar için tek tıklık dönüşüm**: `personel.php` araç çubuğunda **BÜYÜK HARF** düğmesi
  (`islem=buyuk_harf`, `yetki_var('duzenle')`, onay diyaloğu) → **`it_personel_buyuk_harf()`** ad/soyad/
  unvan/birimi çevirir ve **bağlı cihazların `zimmetli` / `departman` METİN alanlarını da eşitler**
  (tutanak ve listeler oradan okur). İdempotent: ikinci çalıştırmada "zaten büyük harfli" der.
  Test (itsm, 156 kişi / 268 cihaz): "Tayyar Akbulut" · "akbulut tayyar" · "osman caglar" ·
  "medetogullari" · "yilmaz mesut" hepsi doğru kişiyi buluyor; dönüşüm sonrası arama yine çalışıyor;
  formdan "ismail / şıhoğlu" → "İSMAİL / ŞIHOĞLU"; 7 IT sayfası fatal/warning vermeden render oluyor.
  **CİHAZ BİRLEŞTİRME (2026-09-13, kullanıcı isteği)** — aynı cihaz iki kaynaktan ayrı kayıt olarak
  düşüyor: biri **cihaz kodundan** (N411 — elle/eski aktarım, künyesi boş), diğeri **IFS nesne no /
  seri nodan** (aynı N411 — Snipe/ERP satırı). Sonuç: bir kartta yaşam günlüğü + imzalı evrak,
  diğerinde künye; ikisi de yarım, liste iki satır gösteriyor.
  • **`cim_cihaz_mukerrer()`** (`it/_cihaz_import.php`) mükerrer grupları bulur —
  `CIM_MUKERRER_ANAHTAR`: cihaz kodu · IFS seri nesne no · seri no · envanter no · MAC · IMEI
  (`pim_norm` ile normalize). Grup içi **ASIL (korunacak) kayıt = en dolu kart**: kimlik alanları
  ağır basar (IFS 40 · seri 30 · cihaz kodu 20 · envanter no 10), künye alanları +3, **belge ×6 ·
  hareket ×2** — evrakı/geçmişi olan kart kazanır, taşınacak veri en aza insin.
  • ⚠⚠ **İŞ KURALI — FARKLI IFS SERİ NESNE NO + FARKLI SERİ NO = FARKLI CİHAZ** (2026-09-13, kullanıcı:
  "aynı modelle birden daha fazla olabilir"). Aynı modelden onlarca adet olur (10 Samsung Galaxy Tab
  Active 3, hepsi `SM-T577`); bunlar mükerrer DEĞİL, ayrı demirbaşlardır. `cim_kimlik_celiskisi()` aynı
  anahtarı taşıyan kayıtların BAŞKA kimlik alanlarında farklı dolu değer taşıyıp taşımadığına bakar;
  taşıyorsa grup **`ayri=true`** olur ve **birleştirme listesine HİÇ girmez** (`cihazlar.php`
  `$mukerrerler` / `$ayriCihazlar` diye ayrılır). İlk sürüm bunları "yine de birleştir" diye gösteriyordu —
  tek yanlış tıkla ikinci cihaz envanterden silinirdi; kural tersine çevrildi.
  • ⚠⚠ **ÇELİŞKİYE YALNIZ CİHAZIN KENDİ KİMLİĞİ GİRER — `CIM_KIMLIK_ALAN`** (varlik_kodu · seri_no ·
  mac_adresi · imei). Bunlar üreticiden/IFS'ten gelir, uydurulmaz: ikisi de DOLU ve farklıysa cihazlar
  ayrıdır. **`cihaz_kodu` ve `envanter_no` çelişki SAYILMAZ — ikisi de BİZİM etiketimizdir**:
  envanter_no bizim sayacımız (IT-00001), mükerrer iki kartta zaten hep farklıdır; `cihaz_kodu` elle
  yazılır ve içine sık sık MODEL NUMARASI (SM-T577) ya da SERİ NO girilir. ⚠ **Kullanıcının bildirdiği
  hata**: seri no'su AYNI, IFS'i bir kartta BOŞ olan iki Galaxy Tab kaydı, yalnız `cihaz_kodu` farklı
  olduğu için ("SM-T577" ↔ kod alanına yazılmış "R52T902Y9EE") "farklı cihaz" sanılıp birleştirme
  listesine ALINMIYORDU. Etiket farkları artık **`cim_etiket_farki()`** ile birleştirme panelinde
  BİLGİ bandı olarak gösterilir ("seri no yazılmış" / "model no yazılmış" notuyla) — engel değil,
  korunan kartın dolu değeri kalır. Aynı sebeple envanter_no ilk sürümde her grubu kırmızı yapıyordu
  (3/3), çıkarılınca 1/3 = gerçek N405 vakası kaldı.
  • **"Aynı kodu taşıyan FARKLI cihazlar" paneli** (`?mukerrer=1` ekranının altında, gri kart): grup başına
  çelişen alanlar değerleriyle + cihaz tablosu. Bu bir **kod düzeltmesi** işidir, birleştirme değil.
  **`cim_model_numarasi_mi()`** gruptaki HER kaydın `model` alanı ortak koda eşitse kodun aslında bir
  **model numarası** olduğunu söyler (demirbaş etiketi değil — SM-T577 böyle); o gruplarda tek tıklık
  **"Cihaz kodunu temizle"** (`islem=kod_temizle` → **`cim_model_kodu_temizle()`**) `cihaz_kodu`yu boşaltır.
  ⚠ Yalnız `model`i koda EŞİT olan satıra dokunur, diğerleri atlanır ve sayısı raporlanır — gerçek demirbaş
  etiketi yanlışlıkla silinmesin. Kimlik IFS seri nesne no + seri no üzerinden sürer, model alanı yerinde kalır.
  Gerçek veride N405 (Lenovo + Acer, ayrı IFS/seri) model numarası DEĞİLDİR → temizleme düğmesi çıkmaz,
  kartlar elle düzeltilir. Ekranda gösterilen/forma giden kod **normalize anahtar değil ham koddur**
  ("SM T577" değil `SM-T577`; temizleme yine `pim_norm` ile eşleşir).
  • **`cim_cihaz_birlestir($pdo, $hedefId, $kaynakId)`** tek transaction: hedefte **BOŞ olan** alanlar
  kaynaktan tamamlanır (dolu alan ASLA ezilmez) · `notlar` birleşir · `it_hareketler` + `it_belgeler`
  hedefe TAŞINIR · **aynı dosya iki kartta da varsa (md5 eşit) ikinci belge kaydı eklenmez**, `it_belge_sil`
  ile silinir (dosya yalnız son bağ koptuğunda diskten gider) · **`bagli_id`** bağları (kamera → NVR)
  hedefe yönlendirilir · kaynak silinir · hedefin günlüğüne **"Mükerrer kayıt birleştirildi …"** `not`
  satırı yazılır ve **silinen karttaki kimlik kodları o nota işlenir** (⚠ `envanter_no` UNIQUE olduğundan
  hedefinki doluysa kaynağınki yazılamaz — kaybolmasın diye nota geçer).
  • **Ekran: `cihazlar.php?mukerrer=1`** (personel ekranındaki desenle aynı) — araç çubuğunda sayaçlı
  **Mükerrer** düğmesi + liste üstünde bant; panelde grup grup tablo (kayıt · cihaz kodu · IFS · seri ·
  durum · zimmetli · belge · hareket), korunacak satır yeşil. Yetki `yetki_var('duzenle')`, `audit_log`'lu.
  • **Merkezî Mükerrer Kayıt Merkezi de bunu kullanır**: `MK_KURAL['it']['it_cihazlar']`'a
  `'ozel'=>'mk_cihaz_birlestir'` + `['it_cihazlar','bagli_id']` bağı + IMEI anahtarı eklendi; wrapper
  `it/_ortak.php` + `it/_cihaz_import.php`'yi yükleyip `cim_cihaz_birlestir`e devreder, yüklenemezse
  genel birleştirmeye düşer (davranış eskisi gibi kalır).
  Test (itsm): ekrandaki N411 kurgusu (zengin kart + boş kopya, 2+3 hareket, ortak md5'li belge,
  bağlı kamera) → 3 hareket + 1 belge taşındı, **1 mükerrer belge atlandı ve diskten silindi**, taşınan
  fatura dosyası yerinde, kamera `bagli_id` hedefe döndü, boş `zimmetli`/`departman` doldu, notlar
  birleşti, birleştirme izi günlüğe yazıldı, grup tekrar taramada TEMİZ. Hata dayanıklılığı: kendisiyle
  birleştirme / olmayan kayıt reddedildi, transaction açık kalmadı, kayıt sayısı bozulmadı.
  Sayfa üzerinden POST birleştirme 449 → 448 ile doğrulandı; 8 IT sayfası fatal/warning vermeden render oluyor.
  10 adetlik SM-T577 kurgusu (aynı kod, farklı IFS/seri/IMEI + bir gerçek mükerrer kopya): grup
  **mükerrer sayılmadı** (`ayri`, `model_kodu=EVET`), gerçek mükerrer (aynı seri no) listede kaldı;
  sayfadan POST edilen kod temizliği 9 kayıtta `cihaz_kodu`yu boşalttı, `model` duruyor; kodu modelle aynı
  OLMAYAN kayıtta temizlenen=1/atlanan=1 ile doğrulandı; sayfadaki 5 inline script + 18 olay özniteliği
  JS ayrıştırmasından hatasız geçti. Ekrandaki iki grubun birebir kurgusuyla: SM-T577 (kod aynı,
  IFS+seri+IMEI farklı) → **AYRI**; R52T902Y9EE (seri aynı, IFS bir kartta boş, yalnız kod farklı) →
  **MÜKERRER**, sayfadan POST ile birleşti (461 → 460), günlüğe silinen kartın kimlik kodları yazıldı.
  ⚠ Duman testi koşucusu `run3.php` **çıktısız ve rc=0 dönerse** kod bozuk değildir — `sess.json`'daki
  `last_activity` bayatlamıştır (auth.php oturum zaman aşımı); `rm sess.json` ile geçer.
  **"TRANSFER EDİLMİŞTİR" + ARAMADA DÜŞENLER (2026-09-14, kullanıcı isteği)** — iki yanlış anlaşılma:
  • ⚠ **Sevki tamamlanan cihaz "Depoda / Boşta" yazıyordu**. `transfer_bitti` işlemi durumu `depoda`
  yapar (cihaz hedef projenin deposundadır, doğru) ama ekranda okunan şey "bizde boşta duruyor" oluyordu.
  Durum **değiştirilmedi** (sayımlar/mali değer bozulmasın); yanına **`it_transfer_edilenler()` +
  `it_transfer_rozet()`** ile *"Transfer edilmiştir → &lt;hedef&gt;"* rozeti kondu. Bilgi `it_hareketler`'den
  okunur, **yeni kolon açılmaz**: sevk çıkışı `Sevk:` önekli, teslim alma `Transfer teslim alındı — <hedef>
  deposuna girdi` biçiminde yazıldığından (cihaz_detay.php) **cihazın EN SON transfer hareketi** hangisiyse
  hâli odur — çıkış → yolda (durum zaten `transfer`), teslim alma → TRANSFER EDİLMİŞ. Hedef adı açıklamadan
  regex ile alınır; sıralama `MAX(id)` ile (geriye dönük tarihli kayıt yanıltmasın — `it_transfer_son` ile
  aynı gerekçe). Gösterildiği yerler: `cihazlar.php` · `varliklar.php` · `cihaz_detay.php` başlığı
  (yoldaki cihazda "N gündür yolda" rozeti zaten vardı, o korunur; ikisi birbirinin `elseif`'i).
  ⚠ `it_transfer_rozet` `h()` değil **`htmlspecialchars`** kullanır — `_ortak.php` functions.php olmadan da
  yüklenebiliyor (`it_durumBadge` de öyle).
  • ⚠ **ARAMA YAPILIRKEN ENVANTERDEN DÜŞENLER DE GELİR**: seri no / envanter no yazıp sonuç alamayan
  kullanıcı "kayıt hiç girilmemiş" sanıyordu — oysa cihaz hurdaya ayrılmıştı ve varsayılan süzgeç onu
  gizliyordu. `it_filtre()` artık **`q` doluyken** `it_envanterde()` şartını UYGULAMAZ ve `$etkin['dusen_dahil']`
  bayrağını döndürür. Durum süzgeci açıkça seçilmişse o önceliklidir (`?durum=aktif` + arama → yine daraltır).
  Liste ve merkezi izlemede satır **soluk** (`text-muted`) + üstte bilgi bandı ("aradığınız kayıt girilmemiş
  sanılmasın diye… yalnız envanterdekiler için durum süzgecini kullanın"). Test: hurda cihaz seri nosuyla
  1 sonuç (düşen dahil EVET) · aramasız liste 425 (düşen gizli) · `durum=aktif`+hurda seri = 0 sonuç;
  8 IT sayfası fatal/warning vermeden render oluyor, inline JS temiz.
  **"TRANSFER EDİLMİŞTİR" KENDİ DURUMU OLDU — ARTIK "DEPODA / BOŞTA" YAZMIYOR (2026-10-08,
  kullanıcı: "transfer ettiğim cihazlar DEPODA/BOŞTA ibaresini kaldır; gönderdiysem o cihaz
  gönderilmiş ve benden çıkmıştır, gönderdiğim ne yaparsa yapsın gönderdiğim kişinin sorumluluğu")** —
  `transfer_bitti` işlemi durumu `depoda` yapıyordu (cihaz hedef projenin deposunda, mantıken doğru)
  ama ekranda **"Depoda / Boşta"** okunuyordu: sevk edilmiş cihaz BİZİM boştaki stoğumuz sanılıyor,
  `?durum=depoda` listesinde çıkıyor ve dashboard'daki "kullanıma hazır stok" sayısını şişiriyordu.
  • **`IT_DURUM`'a `transfer_edildi`** ("Transfer Edilmiştir") eklendi; `transfer_bitti` artık bunu
  yazıyor ve zimmet alanlarını da temizliyor. ⚠ **`IT_DURUM_DUSEN`'E GİRMEZ** — cihaz şirketin malı
  olmaya devam eder, kayıt/mali değer/envanter sayımı korunur; yalnız **depodaki kullanılabilir
  stoktan çıkar**. (Envanterden tamamen düşmesi istenirse yapılacak tek şey `IT_DURUM_DUSEN`'e bu
  anahtarı eklemektir — sorgular `it_envanterde()`'den türediği için başka hiçbir yere dokunulmaz.)
  • **Eski kayıtlar için otomatik göç `it_transfer_durum_gocu()`**: ölçüt EKRANDA GÖSTERİLENLE
  AYNIDIR (`it_transfer_edilenler`) — cihazın EN SON `transfer` hareketi `Sevk:` ile başlamıyorsa
  (teslim alma satırıysa) sevk tamamlanmıştır. **Yalnız `durum='depoda'` satırlara dokunur**:
  yoldaki (transfer), hedefte yeniden zimmetlenmiş (aktif), serviste ya da hurda kayıtlar korunur.
  İdempotenttir ve `it_ek_alan_semasi_kur()` sonunda çağrılır (istek başına bir kez, static guard) —
  kullanıcının düğmeye basması gerekmez, ibare ilk açılışta kaybolur. ⚠ SQL **taşınabilir yazıldı**:
  alt sorgu başka tabloya baktığından MySQL'in "aynı tabloyu alt sorguda kullanma" kısıtı geçerli
  değil, türetilmiş tablo sarmalayıcısı YOK ve `UPDATE tablo alias` sözdizimi kullanılmadı
  (SQLite'lı duman testi onu kabul etmiyor). `NOT LIKE` NULL açıklamada NULL döner → bilinmeyen
  hareket "teslim alındı" sayılmaz, kayıt kapsam dışı kalır.
  • **`it_transfer_rozet()` artık yalnız HEDEFİ yazar** ("→ Res Projeleri › Karaman Res"), çünkü
  durum rozeti cümleyi zaten kuruyor — ikisi yan yana "Transfer edilmiştir"i iki kez yazıyordu.
  Hedef bilinmiyorsa rozet HİÇ basılmaz; üç çağrı yeri de (`cihazlar` · `varliklar` · `cihaz_detay`)
  artık `isset()` yerine **üretilen metne** bakar, yoksa boş `<div>` kalıyordu.
  • Dashboard'a **"Transfer edilmiş"** KPI'ı (`?durum=transfer_edildi`, alt satır "karşı taraf teslim
  aldı — bizde değil"); `it_ozet()` `transfer_edildi` sayacını döndürür. Durum menüleri, Tanımlar ›
  Durumlar sekmesi ve cihaz formu `IT_DURUM`'dan türediği için kendiliğinden güncellendi.
  Test: scratchpad `it_sync.php` (repodaki `it/*.php`'yi SQLite'a çevirerek `itsm/`'e kopyalar —
  ⚠ yalnız `INTERVAL n DAY/YEAR` sözdizimi çevrilir, `CURDATE/NOW/DATE_ADD/DATE_FORMAT/DATEDIFF/IF`
  `includes/db_it.php` stub'ında SQLite fonksiyonu olarak tanımlıdır; tırnaklı metin üreten bir
  dönüşüm PHP dizesini bozar) + **`tr_test.php` 21 sağlama**: beş kurgu (yolda · sevki tamamlanmış ·
  hedefte zimmetlenmiş · gerçek depo stoğu · hurda) → göç yalnız 1 kaydı taşıdı, diğer dördü
  dokunulmadı, ikinci çalıştırmada 0; rozet "Depoda" demiyor, "Transfer Edilmiştir" diyor ve ek
  rozet yalnız hedefi yazıyor; `?durum=depoda` listesi sevk edileni GÖSTERMİYOR. 6 IT sayfası
  uyarısız render, inline JS temiz; cihaz kartı başlığı gerçekten
  "UAP-AC-PRO · Transfer Edilmiştir · → Res Projeleri › Karaman Res" basıyor.
  **DASHBOARD ELDEN GEÇİRME (2026-09-10, kullanıcı isteği)** — üç somut şikâyet + genel geliştirme:
  • ⚠⚠ **KPI kartı ile açtığı liste TUTMUYORDU**: "Serviste + Arızalı 1" kartı `?durum=arizali`ye
  gidiyordu, cihaz *serviste* olduğu için liste BOŞ açılıyor ve "serviste arızalı yok" görünüyordu.
  Çözüm **sanal durum süzgeçleri** (`IT_DURUM_SANAL` + `it_durum_kume()`, `it_filtre` içinde):
  **`?durum=sorunlu`** (serviste+arızalı) · **`?durum=dusen`** (hurda+kayıp+hibe) · **`?durum=hepsi`**
  (süzgeç yok, düşenler dahil). Cihaz listesi ve merkezi izlemedeki durum menüsüne "Gruplu" optgroup'u
  olarak da eklendi. **Kural: her KPI kartının linki KENDİ sayısını veren listeyi açmalı.**
  • **Toplam Cihaz artık hurda dahil** (`$o['toplam']`, `?durum=hepsi`), kartın altında
  "N envanterde · M düşen" yazar. Kartlara **alt açıklama satırı** geldi (6. alan): kullanımda→kaç kişide,
  transfer→en uzun kaç gündür yolda, serviste→"N serviste · M arızalı", düşen→"hurda/kayıp/hibe" kırılımı.
  Yeni kart: **Envanterden düşen**. Mali gizliyken "İmzalı evrakı eksik zimmet" kartı artık
  **`?evrak=eksik`** süzgecine gider (it_filtre'ye eklendi: zimmetli ama `tur='zimmet'` belgesi yok).
  • **"Yolda olan cihazlar" paneli** — transfer varsa dashboard'da tablo: cihaz · hedef lokasyon ·
  kaç gündür yolda (14 günü aşan kırmızı) · sevk tutanağı + **"Transfer yapıldı"** düğmesi. Düğme
  `cihaz_detay.php?id=…&islem=transfer_bitti#islem`e gider; **cihaz kartındaki işlem menüsü `?islem=` ile
  ÖNCEDEN SEÇİLİ gelir** (JS, kart mavi çerçeveyle işaretlenir ve ekrana kaydırılır). Menüdeki seçenek
  "Transfer teslim alındı" → **"Transfer YAPILDI (karşı taraf teslim aldı → depoda)"** olarak adlandırıldı.
  • **Grafikler**: durum dağılımı **yatay çubuk** oldu (8 durumun etiketi dikey eksende okunuyor; eskiden
  x ekseninde kırpılıyordu) ve **her çubuk kendi IT_DURUM rozet rengini** alır — renk dizisi 5 elemanlıydı,
  8 duruma yetmiyordu. Kategori doughnut'ı **ilk 8 + "Diğer (n tip)"** (26 kategoride efsane taşıyordu).
  **Üç grafik de tıklanabilir**: dilim/çubuk → o süzgeçle liste (`chGit(els, url)`; Chart.js tıklanan
  öğeyi onClick'in **2. argümanında** verir — `getElementsAtEventForMode` gerekmez).
  • Mali gizliyken garanti panelinin yerine **"İmzalı evrakı eksik zimmet" listesi** (en eski zimmetten
  başlar, satırdan tutanak yazdırılır); "Serviste / arızalı" paneli cihaz adını öne alır ve
  "…'ten beri" tarihini gösterir.
  • **SÜTUN GİZLE / GÖSTER (2026-09-10, kullanıcı isteği)** — ortak bileşen **`assets/js/kolon_sec.js`**
  (`ERN_KOLON.kur({tablo, menu, anahtar, dugme, varsayilan})`): başlıktaki her `<th data-kol="…" data-kol-ad="…">`
  menüde bir kutucuk olur, işaretsiz sütun `d-none` alır. **Hücrelere ayrıca işaret konmaz** — gövde hücreleri
  BAŞLIK SIRASIYLA eşleşir; başlık sayısı tutmayan satırlar (colspan'lı "Kayıt yok" satırı, `varliklar.php`'nin
  grup başlığı satırı) atlanır, bu yüzden yeni sütun eklerken yalnız `th` işaretlenir. Tercih **cihaza özeldir**
  (`localStorage` `ern_kol_<anahtar>` = GİZLİ sütun anahtarları; try/catch — gizli sekmede sessizce varsayılana
  düşer), **son görünür sütun kapatılamaz**, düğmede gizli sütun sayısı rozeti + menüde Tümü / Varsayılan.
  Kullanan ekranlar: `cihazlar.php` (`it_cihazlar`, 10 sütun) · `personel.php` (`it_personel`, 9) ·
  `varliklar.php` (`it_varliklar`, 9). Dropdown `data-bs-auto-close="outside"` ile açık kalır.
  • Şablon 31 → **32 sütun** (Envanter No · Cihaz Kodu · IFS Seri Nesne No …). Mükerrer merkezi (`MK_KURAL`)
  it_cihazlar anahtarlarına `cihaz_kodu` eklendi. Gerçek dosyayla doğrulandı: **412 satır → 251 yeni /
  159 güncellenen / 2 atlanan** (1 boş satır + 1 kimlik çakışması), **2. yükleme 0 yeni / 0 güncellenen /
  410 değişmeyen**; `?sablon=mevcut` round-trip 449 satır → **0 yeni / 0 güncellenen / 449 değişmeyen**,
  eşleşmeyen sütun yok.
  **KÜÇÜK DONANIM: KENDİ KATEGORİLERİ + TOPLU EKLEME (2026-09-17, kullanıcı: "taşınabilir diskler
  nerede, 50'ye yakın kullanıcıda var: usb bellek, klavye, mouse, kulaklık gibi")** — bu cihazlar
  envanterde ya hiç yoktu ya da tek bir **`aksesuar`** kovasındaydı; "kimde kaç taşınabilir disk var"
  sorusu cevapsızdı. İki eksik vardı: kategori ayrımı ve **50 kişiye tek tek kayıt açma zorluğu**.
  • **`IT_KATEGORI`'ye 5 yeni tip** (grup `sarf`): `harici_disk` (Taşınabilir Disk / SSD) · `usb_bellek` ·
  `klavye` · `mouse` · `kulaklik` (Kulaklık / Headset). Eski **`aksesuar` anahtarı KORUNDU** ("Aksesuar
  (diğer)" — dock/adaptör/webcam/çanta/kablo orada kalır; anahtarlar VERİDİR). `kapasite` ek alanı
  `harici_disk` + `usb_bellek` kategorilerine açıldı (1 TB · 32 GB).
  • ⚠ **Düzeltilen grup hatası**: `ups` ve `kabinet` kategorilerinin grubu `'ag'` yazılmıştı ama
  `IT_GRUP` anahtarı **`network`**tür — `it_kategori_agaci()` isimsiz 9. kova açıyor, bu iki varlık
  merkezi izlemenin grup şeridinde başlıksız kalıyordu. `network` olarak düzeltildi.
  • ⚠ **`cim_kategori()` sırası**: yeni tipler **`bilesen`den ÖNCE** denenir — 'SSD'/'HARDDISK' bileşen
  listesinde geçtiğinden "HARİCİ SSD" oraya düşüyordu. Taşınan kelimeler `aksesuar` listesinden ÇIKARILDI.
  Ayrıca **TAŞIYICI/KILIF ön kontrolü**: "Laptop Çantası" düz sırada 'LAPTOP'ı yakalayıp **dizüstü
  bilgisayar** sayılıyor, cihaz adedini ve mali değeri şişiriyordu → `CANTA`/`KILIF`/`TASIMA KUTUSU`
  geçen ad her zaman `aksesuar`.
  • **`cim_kategori_ayikla($pdo, $uygula=true)`** — eski kayıtları adına göre yeni tiplere taşır.
  ⚠ YALNIZ `aksesuar`/`diger`den alır ve YALNIZ bu 5 kategoriye koyar (elle düzeltilmiş bir kategori
  kaymasın); `$uygula=false` kuru çalıştırmadır. `cihazlar.php`'de **mavi bant** ("N kayıt hâlâ tek
  kovada duruyor") + onay diyaloglu **"Cihaz tipine göre ayır"** düğmesi (`islem=kategori_ayikla`,
  `yetki_var('duzenle')`, `audit_log`'lu). İdempotent: ikinci çalıştırmada 0 taşır.
  • **`it/toplu_cihaz.php` — TOPLU CİHAZ EKLEME** (Cihazlar ekranında "Toplu Ekle"; sidebar'a satır
  eklenmedi — iki içe aktarma gibi kendi liste sayfasından girilir). Ortak künye (tip · ad · marka ·
  model · kapasite · alış tarihi/tedarikçi/fatura · lokasyon · fiyat-kur) bir kez girilir, sonra iki mod:
  **① Kişilere dağıt** (aranabilir personel listesinden çoklu seçim → seçilen HER kişiye BİR cihaz,
  durum `aktif`, zimmet tarihi bugün) · **② Depoya N adet**. İsteğe bağlı **seri no listesi** satır satır
  sırayla eşleşir. ⚠ **HER CİHAZ AYRI SATIRDIR**, `adet` kolonuna yazılmaz — zimmet kişiye bağlanır,
  yaşam günlüğü (`giris` + `zimmet`) ve imzalı tutanak cihaz bazında tutulur; "10 mouse" tek satır olsaydı
  hiçbiri yapılamazdı (§"aynı modelden onlarca adet ayrı demirbaştır" kuralının doğal sonucu).
  Listede kişi başına **"bu tipten N adet"** rozeti seçilen kategoriye göre canlı güncellenir (aynı kişiye
  ikinci mouse yanlışlıkla verilmesin). Tek transaction: bir satır patlarsa hiçbiri açılmaz.
  Doğrulama: tip/ad zorunlu · seri no sayısı kayıt sayısıyla birebir olmalı · tek seferde en fazla
  **`TC_AZAMI` = 200** kayıt. ⚠ Bu bir KAYIT AÇMA formudur, tekrar göndermek N kayıt DAHA açar —
  istemcide çift gönderim kilidi var. Yetki: `sayfa_islemi()` regex'ine `toplu_cihaz` → **giris**.
  Kişi bazlı toplu zimmet tutanağı zaten var: `zimmet_tutanak.php?personel_id=` kişinin TÜM cihazlarını
  tek belgede basar (mouse + klavye + kulaklık tek imzayla).
  Test (itsm): `kat_test.php` **36 sağlama** (21 sınıflandırma — "Kablosuz Mouse" · "Harici SSD" ·
  "Klavye Mouse Set" · birebir etiket/anahtar · "Laptop Çantası"→aksesuar · eskiler bozulmadı;
  grup bağı; kapasite alanı; ayıklama kuru çalıştırma → DB'ye dokunmuyor → uygulama → idempotent).
  `tc_dogrula.php` **15 sağlama**: 4 kişiye dağıtımda durum/personel_id/zimmetli/zimmet tarihi,
  seri no sırayla eşleşti, günlükte `giris`+`zimmet`, TRY'de kur 1 + fiyat_tl, envanter no benzersiz.
  Sayfadan POST ile: depo modu 6 adet açtı; 5 hata yolunun (seri sayısı uyuşmuyor · 200 sınırı ·
  ad boş · kişi seçilmedi · geçersiz tip) hepsi mesajla reddedildi ve **hiç kayıt açılmadı**.
  Bant + ayırma düğmesi gerçek sayfada uçtan uca doğrulandı (4 taşındı, çanta yerinde kaldı);
  10 IT sayfası uyarısız render, 5 inline script JS ayrıştırmasından hatasız geçti.
  ⚠ `diger` altındaki "Dizüstü Bilgisayar"/"Monitör" adlı eski kayıtlar BİLEREK taşınmıyor — ayıklama
  yalnız yeni 5 tipe çalışır; o kayıtlar cihaz kartından elle düzeltilir.

  **İÇE AKTARMADA VERİ KORUMA — "ÜSTÜNE YAZMA, ZİMMETİ BOZMA" (2026-09-18, kullanıcı: "bu belgeyi incele
  bizim IT modülünde olmayan ve eksik verileri işlemek istiyorum, kayıtlı verilerimin üstüne kaydetmesini
  istemiyorum, zimmetli kişi kayıtları bozulmasını istemiyorum")** — kaynak: `envanter.xlsx`
  (tek sayfa "Envanter", 855 veri satırı × **65 sütun, hepsi eşleşiyor, eşleşmeyen sütun YOK**).
  Cihaz içe aktarma eskiden "dosya esastır" mantığındaydı: dosyada DOLU gelen her alan sistemdeki değeri
  EZİYORDU. Bu dosyada bunun bedeli ölçüldü — koruma KAPALIYKEN **771 dolu alan üzerine yazılıyor** ve
  zimmetler değişiyordu (`id=4 zimmetli: 'YUNUS EMRE YILMAZ' → 'FIRAT BORAT'`,
  `model: 'E2270SWN Model No: 215LM00041' → 'Monitör'`). Kullanıcının istediği ise tam tersi:
  **yalnız EKSİĞİ tamamla.**
  • **İki kutu, ikisi de VARSAYILAN AÇIK** (`cihaz_import.php` ön izleme adımı, `cim_import` `$opt`):
  ① **`sadece_bos` — "Yalnız BOŞ alanları doldur"**: sistemde DOLU olan alan dosyadaki değerle
  DEĞİŞTİRİLMEZ, yalnız boş alanlar dosyadan tamamlanır. Kapatılırsa eski davranış (dosya esas) birebir döner.
  ② **`zimmet_koru` — "Zimmet kayıtlarına dokunma"**: ⚠ koruma **yalnız cihazda ZATEN zimmet varken**
  işler (`$zimmetliMi` = `zimmetli` metni dolu VEYA `personel_id` > 0) — o zaman `CIM_ZIMMET_ALAN`
  (`zimmetli · personel_id · zimmet_tarihi · departman`) hiç değişmez ve **yaşam günlüğüne sahte
  iade/zimmet satırı yazılmaz**. Zimmetlisi BOŞ olan cihaz dosyadaki kişiye zimmetlenir: orada bozulacak
  kayıt yoktur, o da eksik veridir (ilk sürüm bunu da engelliyordu → kullanıcının istediği "eksik veriyi
  işle" kısmını kesiyordu, düzeltildi). **`durum` ise KOŞULSUZ korunur**: serviste · arızalı · hurda ·
  kayıp · transfer birer KARARDIR, envanter dosyası bunları geri alamamalı.
  • **`notlar` her zaman BİRİKİR** (ezilmez) — bu alan zaten "Başlık: değer" satırları ekleyerek yazılır.
  • **Rapor bunu görünür kılar**: yeşil "Koruma açıktı" bandı (kaç dolu alan korundu · zimmete
  dokunulmadı · durum değişmedi) + **"dosya BAŞKA kişi diyordu" tablosu** (`zimmet_korunan`:
  Cihaz / Sistemdeki zimmet (korundu) / Dosyada yazan). Çelişki gizlenmez, elle karara bırakılır —
  gerçek veride 26 cihazda çıktı (8 Samsung tablet sistemde tek kişide, dosyada ayrı ayrı kişilerde).
  **Gerçek dosyayla uçtan uca doğrulandı** (508 cihazlık kayıtlı envanterin üstüne, sayfadan 3 adımlı
  sihirbazla): okunan 855 = **348 yeni + 209 güncellenen + 274 değişmeyen + 24 atlanan** (sağlama tutuyor;
  atlananlar 7 × kimlik kodları çakışıyor + 17 × aynı dosyada tekrar). **679 dolu alan korundu · 209 boş
  alan tamamlandı · 76 boş zimmet alanı doldu · 26 zimmet çelişkisi korunup listelendi.**
  DB tarafında: **silinen 0 · zimmeti değişen 0 · durumu değişen 0 · ezilen dolu marka/model 0 ·
  yeni `iade` hareketi 0**; `giris` hareketi = 348 = yeni cihaz sayısı. **2. yükleme 0 yeni / 0 güncellenen /
  831 değişmeyen** ve cihaz/hareket sayısı DEĞİŞMİYOR (idempotent). 6 IT sayfası uyarısız render,
  inline JS temiz. Test: `itsm/env_kanit.php` (9 sağlama), `itsm/env_tekrar.php`, `itsm/env_koru.php`
  (koruma açık/kapalı karşılaştırması) + **`itsm/run4.php`** (tek dosya yükleyen, `redirect()`'e dayanıklı
  sayfa koşucusu — ⚠ `redirect()` `exit` çağırdığından oturum/çıktı `register_shutdown_function` ile yazılır,
  yoksa ön izleme adımı veriyi bulamaz; `run_form.php` deseninin tek dosyalık hâli).

  **TANIMLAR EKRANI `it/tanimlar.php` (2026-09-09)** — tek sayfa, sekmeli (Snipe-IT'deki "tanım tablosu seç"
  düzeni): **Lokasyonlar · Kategoriler · Üreticiler · Modeller · Tedarikçiler · Şirketler · Durumlar · Personel**.
  • *Lokasyonlar* = `it_lokasyonlar` (hiyerarşi korunur) + yeni **sehir / adres / renk** kolonları; satırda ad
  (girintili ağaç, renk noktası), proje kodu, şehir, adres, tür, **cihaz [alt lokasyonlar dahil]**, **kişi** sayıları;
  ekle/düzenle tek satırlık form, mükerrer ad engeli (aynı üst altında), kendi altına taşıma engeli, silmede bağlı
  kayıt varsa **pasife alınır**, boş tabloda "varsayılan yapıyı yükle". `it/lokasyonlar.php` artık buraya
  **yönlendirir** (eski bağlantılar kırılmasın; sidebar "Tanımlar (lokasyon, marka…)").
  • *Üretici / Model / Tedarikçi / Şirket* = yeni tablo **`it_tanimlar`** (tur, ad, kod, aciklama, renk, sira, aktif;
  `it_tanim_semasi_kur` + kurulum): cihaz kartındaki alanlar **serbest METİN kalır** (eski kayıtlar bozulmaz), bu
  liste formdaki **datalist önerisinin kaynağıdır** (`it_tanim_oneri` = tanımlar + cihazlarda geçen değerler birleşik)
  ve "Kullanım" sütunu tanımın kaç cihazda geçtiğini gösterir (`it_tanim_kullanim`, it_norm ile eşleşir).
  Cihaz formuna **Şirket** alanı eklendi (`it_cihazlar.sirket`, runtime ALTER) + Model alanına datalist.
  • *Kategoriler / Durumlar* = sistem sabiti (IT_KATEGORI / IT_DURUM: ikon, renk ve iş kuralları koda bağlı)
  [⚠ 2026-10-15'ten beri Kategoriler'e kullanıcı kategorisi EKLENEBİLİR — bkz. "KATEGORİ +" bölümü] —
  eklenmez/silinmez, yalnız cihaz sayımlarıyla listelenir.
  • *Personel* sekmesi = KPI (çalışan/ayrılan/zimmeti olan) + son 10 kişi + tam listeye / yeni personele /
  Excel içe aktarmaya kısayol. ⚠ `mb_strtoupper` Türkçe 'i'yi 'I' yapar ("ÜRETICILER") — başlıklar PHP'de
  büyütülmez, CSS `text-uppercase` kullanılır.
  ⚠⚠ **`includes/header.php` DEĞİŞKEN SIZINTISI (2026-09-09, canlıda fatal)**: header her sayfaya dahil edilir;
  içindeki `foreach (… as $p)` satırı sayfanın kendi `$p` değişkenini (personel_detay.php'de personel satırı)
  STRING'e çeviriyordu → "Fatal error: Cannot access offset of type string on string ... personel_detay.php:62".
  Header/footer/403 içindeki tüm geçici değişkenler artık **`$__` önekli** (`$__parts`, `$__ph`, `$__mk`, `$__mv`) —
  **bu dosyalara önekisiz değişken yazma**. Aynı sınıftan ikinci sızıntı `includes/footer.php`'deki mobil alt
  menüde bulundu (`foreach ($__navItems as [$sf,$et,$ik])` → `$__nSf`/`$__nEt`/`$__nIk`); footer sayfanın SONUNDA
  dahil edildiğinden çıktıyı bozmuyordu ama sayfanın `$sf`/`$et`/`$ik` değişkenlerini eziyordu (itsm koşucusunun
  oturum dosyası yolu `$sf` böyle "raporlar.php" oluyordu). Regresyon testi: itsm artık **gerçek** header/footer
  ile koşar (stub değil); personel_detay/personel/tanimlar/cihazlar/cihaz_detay/cihaz_import/index/raporlar
  sayfaları fatal vermeden render oluyor.
  Çekirdek `it/_ortak.php`: IT_KATEGORI / IT_DURUM / IT_HAREKET sabitleri, it_semasi_kur, it_envanter_no, it_filtre,
  it_secenekler (sütun whitelist), it_ozet, it_garanti_kalan, it_tarih, it_sayi, it_hareket_ekle, it_belgeler/
  it_belge_yukle/it_belge_sil, it_dosya_listesi. **Yetki**: sayfalar `require_auth([admin,toa,to,depo,it_sorumlusu])`;
  yazma `yetki_var('giris'/'duzenle')` ile; yeni rol **`it_sorumlusu`** (IT Sorumlusu) şablonu: it tam + beton/depo oku;
  `depo` şablonuna it oku+giriş eklendi. Header'da Kurulum linki GERÇEK role bakar (matris eşlemesi duzenle→toa sayar,
  kurulum sayfası ise rol bazlı → 403 olurdu). Test: scratchpad `itsm/` (SQLite; `it_patch.php` DATE_ADD/CURDATE/IF
  eşlemeleri, `run.php` sayfa/POST koşucusu) — form/liste/detay işlemleri/tutanak/dashboard/rapor doğrulandı.
- **PTS — Personel Takip modülü** = `pts/` alt klasörü (MODULLER anahtarı `pts`, şeritte "Personel Takip").
  **ArUco kartlarıyla personel giriş-çıkış + günlük puantaj.** Kaynak: `projet-ak/PTS` deposundaki
  Rust(Axum)+PostgreSQL+React uygulaması; 2026-09-14'te **PHP modülü olarak taşındı** (kullanıcı kararı).
  ⚠ Taşıma sırasında PTS'nin kendi yazdığı auth/rol/giriş-kilidi/Excel/dashboard katmanları ATILDI —
  hepsinin karşılığı sistemde zaten vardı (yetki matrisi · `login.php` deneme kilidi · `ERN_RAPOR`).
  Gerçekten taşınan, PTS'ye ÖZGÜ olan kısımdır: ArUco okuma, kart üretimi, cihaz anahtarı, yön kuralı, puantaj.
  • ⭐⭐ **TAM BAĞIMSIZ MODÜL** (2026-09-14, kullanıcı kuralı — bkz. §0): **kendi veritabanı**
  (`PTS_DB_NAME`, varsayılan `takbulut_pts`; `includes/db_pts.php` → `$pdoPts`), **kendi uploads klasörü**
  (`uploads/pts/`) ve **kendi personel listesi** (`pts_personel`). `pts/_ortak.php` başka modülün
  çekirdeğini `require` ETMEZ, sorguları başka modülün tablosuna JOIN ATMAZ — IT Envanter kurulu
  olmasa da PTS eksiksiz çalışır. ⚠ İlk sürüm personeli `it_personel`'den okuyup IT ile aynı DB'yi
  paylaşıyordu; kural gereği ayrıştırıldı.
  • **IT ENVANTER KÖPRÜSÜ — tek yönlü, isteğe bağlı**: `pts/personel.php` araç çubuğundaki
  **"IT Envanter'den Aktar"** düğmesi (`pts_it_aktar()`, yalnız `IT_DB_NAME` tanımlıysa görünür)
  IT'deki personel kartlarını PTS'ye KOPYALAR — 178 kişiyi elle yazmamak için. Eşleşme **sicil no**,
  sicili olmayanda normalize ad+soyad (aynı adlı 2+ kayıt → atlanır, "elle eşleyin"). Mevcut kayıtta
  yalnız **BOŞ alanlar** dolar (PTS'de elle düzeltilen veri EZİLMEZ), IT'nin lokasyon ağacı düz metne
  çevrilir. ⚠ Kopyalama ANLIKTIR: sonrasında iki liste bağımsız yaşar (PTS'deki düzeltme IT'ye,
  IT'deki düzeltme PTS'ye geçmez). Aynı dosya/liste defalarca aktarılsa da mükerrer kayıt oluşmaz.
  **Bedeli açıkça bilinsin**: bir kişinin puantajı ile zimmetli cihazı artık TEK kartta buluşmaz,
  yalnız sicil no ile eşleşir — bu, modül bağımsızlığı kuralının kabul edilmiş karşılığıdır.
  • **Tablolar**: **`pts_personel`** (sicil_no UNIQUE, ad, soyad, unvan, birim, **lokasyon [serbest METİN —
  başka modülün lokasyon ağacına bağlanmaz]**, telefon, eposta, ise_giris, **isten_cikis NULL = çalışıyor**,
  notlar) · `pts_kartlar` (marker_id + sozluk + personel_id + verildi/iptal — kart kaybolunca eskisi
  iptal edilir, geçmiş hareketler eski karta bağlı kalır) · `pts_noktalar` (kod UNIQUE, ad, **cihaz_anahtari**
  UNIQUE, yon `otomatik|giris|cikis`, lokasyon [serbest metin], aktif, son_gorulme) · `pts_hareketler`
  (personel_id, kart_id, nokta_id, marker_id, yon, zaman, **elle**, foto_url, aciklama).
  ⚠ **ENUM KULLANILMAZ** — SQLite'lı duman testi ENUM'u ayrıştıramıyor (sistemin geri kalanında da VARCHAR
  deseni var); geçerli değerler `PTS_YON` / `PTS_NOKTA_YON` sabitlerinde, doğrulama uygulamada.
  ⚠ Postgres'te "bir kişide tek aktif kart" **kısmi UNIQUE index**le garantiydi; **MySQL'de kısmi index YOK**,
  bu yüzden kural `pts_kart_ver()` içinde transaction'la tutulur ve `pts_kart_celiskileri()` kurulum
  ekranında ihlal tarar (doğrudan SQL ile bozulmuşsa görünsün).
  • **ArUco tarayıcıda okunur** — `assets/vendor/cv.js` + `aruco.js` (js-aruco2 v2.0.0, MIT).
  ⚠ Bunlar **düz `<script>`**, global `CV`/`AR` tanımlar; ES modülü DEĞİL, **build adımı yok** — React/Vite'a
  ihtiyaç duymadan PHP sayfalarında doğrudan çalışır. Sunucuda **OpenCV gerekmez**, sunucuya yalnız marker ID gider.
  Sözlük **`ARUCO_MIP_36h12`** `aruco.js` içinde GÖMÜLÜ (250 kod → geçerli ID **0–249** = `PTS_MAX_MARKER`);
  1000 markerlı sözlüğe geçilecekse `PTS_SOZLUK` + `PTS_MAX_MARKER` + vendor dosyası BİRLİKTE değişmeli.
  Kart çizimi `AR.Dictionary(...).generateSVG(id)` ile — **okuyan kütüphanenin kendisi ürettiği için**
  basılan kart ile kiosk okuması birebir uyumludur (bit sırası elle yorumlanmaz).
  • Sayfalar: **index** (dashboard: şu an içeride · bugün giriş yapan · aktif kart · geçiş noktası KPI'ları
  [her kart KENDİ sayısını veren listeye gider] + kartsız personel uyarı bandı + geçiş noktası yoksa uyarı +
  son 14 gün giriş trendi + içeridekiler + bugünün puantajı + son hareketler) · **puantaj** (kişi özeti +
  gün gün: ilk giriş / son çıkış / çalışılan süre, eşleşmeyen gün SARI satır + "eksik" rozeti; ERN_RAPOR
  Excel/PDF/Yazdır; ⚠ ekranda **"resmî puantaj/SGK kaydı değildir"** bandı) · **hareketler** (ham defter:
  tarih/yön/nokta/fotoğraf süzgeci, sayfalama, geçiş görüntüsü küçük resim, **elle hareket ekleme**
  [`elle=1` rozetli — makine kaydından ayırt edilir]; ⚠ **kart okutma kaydı SİLİNEMEZ**, yalnız elle eklenen
  silinir, düzeltme karşı yönde elle kayıtla yapılır) · **personel** (modülün KENDİ listesi: durum
  [çalışan/ayrılan/hepsi] + Türkçe harf duyarsız arama `pts_personel_suz` [kelime sırası serbest] + ArUco/geçiş
  sayısı sütunu + "IT Envanter'den Aktar" + kart/geçiş kaydı olan kişide **silme engeli**) ·
  **personel_form** (ekle/düzenle; mükerrer sicil engeli, kayıtlar **BÜYÜK HARF** `pts_buyuk` ["ismail şıhoğlu"
  → İSMAİL ŞIHOĞLU], birim/lokasyon/unvan serbest metin + datalist önerisi, hata halinde form gönderilen
  değerlerle yeniden çizilir) · **kartlar** (personel listesi + kart tanımla/iptal,
  **"Sicilden"** türetme, canlı ArUco önizlemesi, **A4 kart tabakası yazdırma** `@media print`) ·
  **noktalar** (CRUD + cihaz anahtarı kopyala/yenile; geçiş kaydı varsa SİLİNMEZ pasife alınır) ·
  **kiosk** (tam ekran, sistemin kabuğunu kullanmaz; kamera + yön seçimi localStorage'da) · **kurulum_pts**.
  • **`api/pts_scan.php` — kiosk ucu.** ⚠⚠ **OTURUM AÇMAZ**: kiosk bir tablettir, kimse giriş yapmaz; cihaz
  kendini **`X-Checkpoint-Key`** başlığıyla tanıtır (anahtar sunucuda `pts_anahtar_uret()` ile üretilir,
  noktalar ekranından kopyalanıp cihaza bir kez girilir). `/api/` yolunda olduğu için CSRF + modül denetiminden
  muaftır; **güvenlik cihaz anahtarına dayanır**. `?whoami=1` anahtarı doğrular (yanlış yapıştırılan anahtar
  ilk kart okutulana kadar fark edilmesin diye kurulumda sunucuya doğrulatılır).
  • **Yön kuralı** (`pts_scan`): nokta SABİT yönlüyse (giriş/çıkış kapısı) o yön; `otomatik` ise personelin
  **son hareketinin tersi**. **Debounce** `PTS_SCAN_DEBOUNCE` (varsayılan 30 sn): pencere içinde tekrar
  okunursa YENİ KAYIT AÇILMAZ, `tekrar:true` döner — kamera aynı kareyi saniyede defalarca görür.
  İstemcide ayrıca 3 sn'lik kilit var (gereksiz ağ trafiği kesilir).
  • **Geçiş fotoğrafı**: kiosk her okumada kareyi JPEG gönderir; görüntü **DB'de TUTULMAZ**, gün bazlı
  `uploads/pts/gecis/Y-m-d/{hareket_id}.jpg` olarak diske yazılır (modül kendi klasöründe), tabloda yalnız göreli yol durur
  (yedek küçük kalsın). ⚠ Yazılamazsa **geçiş yine kaydedilir** — kanıt görüntüsü kaydın tamamlayıcısıdır,
  ön koşulu değil. Klasör `.gitignore`'da.
  • ⚠ **Puantaj toplaması SQL'de değil PHP'de** (`pts_gunluk`): Postgres sürümü pencere fonksiyonu +
  `FILTER (WHERE …)` + `EXTRACT(EPOCH …)` kullanıyordu; FILTER MySQL'de yok, TIMESTAMPDIFF SQLite'ta yok ve
  duman testi SQLite'ta koşuyor. Ham hareketler sade sorguyla çekilip katlanır. Çalışılan süre = gün içindeki
  ardışık giriş→çıkış çiftleri; çıkışsız kapanan gün süreye SAYILMAZ ve `eksik` olarak raporlanır.
  • Yetki: sayfalar `require_auth([admin,toa,to,depo,it_sorumlusu(,saha_sefi)])`; `puantaj.php`
  `sayfa_islemi()` rapor listesine eklendi → **rapor** yetkisi. Rol şablonları: **it_sorumlusu** pts tam
  (kart/kiosk teknik iştir), **saha_sefi** pts `oku+rapor`. `kurulum_pts.php` her zaman rol bazlı.
  • **Kamera yalnız GÜVENLİ BAĞLAMDA açılır** (HTTPS ya da localhost) — tablet ağdan açılacaksa sertifika şart;
  kiosk ekranı bunu açıkça yazar (`window.isSecureContext` kontrolü).
  Çekirdek `pts/_ortak.php`: PTS_SOZLUK / PTS_MAX_MARKER / PTS_YON / PTS_NOKTA_YON sabitleri, pts_semasi_kur,
  **pts_norm / pts_buyuk** (Türkçe harf katlama ve doğru büyük harf — `mb_strtoupper` 'i'yi 'I' yapar),
  **pts_personel_liste/bul/sicille/suz/options/secenekler**, **pts_it_aktar** (IT köprüsü),
  pts_marker_sicilden (sicildeki rakamlar, baştaki sıfırlar atılır: "00042"→42), pts_aktif_kart,
  pts_marker_sahibi, pts_kart_ver, pts_kart_iptal, pts_kart_celiskileri, pts_anahtar_uret,
  pts_nokta_anahtarla, **pts_scan**, pts_foto_kaydet, **pts_gunluk**, pts_iceridekiler, pts_ozet, pts_filtre.
  **Test**: itsm harness'inde PTS **AYRI bir SQLite dosyasında** (`pts.sqlite`) koşar — bağımsızlık iddiası
  gerçekten sınanır. `pts_test.php` **50 sağlama**: bağımsızlık (bağlantılar ayrı · `_ortak.php` IT'yi
  yüklemiyor · `it_*` fonksiyonları tanımlı değil) · şema · IT köprüsü (herkes aktarıldı · ikinci aktarımda
  0 yeni · elle girilen değer korundu) · Türkçe arama/büyük harf · sicilden türetme · kart çakışmaları ·
  yön kuralı · debounce · puantaj matematiği. Ayrıca `php -S` üzerinde **gerçek HTTP** ile scan ucu
  (anahtarsız 403 · whoami · okuma · debounce `tekrar` · tanımsız marker · yanlış anahtar ·
  fotoğraf `uploads/pts/gecis/…` altına yazıldı) + `run_pts.php` ile **9 sayfa** fatal/warning'siz render +
  inline JS temiz + sayfadan POST ile personel ekleme (büyük harf), mükerrer sicil engeli, geçiş kaydı olan
  kişide silme engeli, sayfadan IT aktarımında kayıt sayısının değişmemesi doğrulandı.
  Gerçekçi kurguda puantaj birebir doğrulandı: 07:45–12:05 + 12:50–17:40 → **9s 10dk**,
  çıkışını unutan personel SARI satır + eksik=1.
  ⚠ `php://input` **CLI'da boştur** — API ucunu `php -r`/include ile değil `php -S` üzerinden test et.
- **Kamp Takip modülü** = `kamp/` alt klasörü (MODULLER anahtarı `kamp`, şeritte "Kamp Takip", ikon `bi-house-heart`).
  **Şantiye kampı: kim hangi yatakta, hangi tarihten hangi tarihe kaldı + oda demirbaşları + firma icmali** (2026-11-14,
  kullanıcı: staff binası 2 kat, katta 8 konteyner, her konteyner ikiye bölünmüş — sol oda · ortak banyo/WC/lavabo/buzdolabı ·
  sağ oda; zeminde 12, üstte 24 kişi; bazı odalar çamaşırhane ve depo; kamp bölgesinde 3 katlı 16 kişilik ranzalı 3 blok +
  formen yatakhanesi). **Ayrı veritabanı** (`takbulut_kamp`, `KAMP_DB_NAME`; `includes/db_kamp.php` → `$pdoKamp`), tablolar
  `kamp_` önekli, kendi kişi/firma listesi (§0 — başka modüle bağ yok). Yeni rol **`kamp_sorumlusu`** (şablon: yalnız kamp, tam yetki).
  • **Hiyerarşi**: `kamp_binalar` (tur `KAMP_BINA_TUR`: staff · kogus · formen · sosyal · diger) → `kamp_odalar` (bina, **kat** int
  [0 zemin, -1 bodrum], **unite** = konteyner no, **konum** sol|orta|sag, ad UNIQUE(bina,ad), **tur** `KAMP_ODA_TUR`: yatak · kogus
  [yatak barındırır] · ortak · camasir · depo · mutfak · ofis · diger) → `kamp_yataklar` (no, tur tek|ranza_alt|ranza_orta|ranza_ust,
  aktif=0 → kullanım dışı). Kapasite = aktif odaların aktif yatakları, yalnız yatak barındıran türlerde (`kamp_yatakli_sql()`).
  • **Konaklama defteri** `kamp_konaklama` (kisi, yatak, oda [yatak silinse de geçmiş kalsın], **firma_id = giriş anındaki firma**,
  giris DATE, **cikis NULL = kalıyor**, cikis_sebep). ⭐ **"Bir yatakta tek açık kayıt / bir kişinin tek açık kaydı" DB'de garanti**:
  STORED üretilmiş kolonlar `acik_yatak`/`acik_kisi` (= CASE WHEN cikis IS NULL …) + UNIQUE — MySQL'de kısmi index yok, NULL'lar
  çakışmaz. Bu yüzden konaklamada FK YOK (MySQL üretilmiş kolonun taban kolonunda SET NULL/CASCADE'e izin vermez; dolu yatak/oda
  silinmez, geçmişli yatak "kullanım dışı" yapılır). **Kayıt silinmez, çıkışla kapanır**; yalnız yanlış girilen kayıt (duzenle) silinir.
  • **Gece sayımı** `kamp_gece()`: giriş günü gecesi sayılır, çıkış günü sayılmaz (otel mantığı — 01.11→05.11 = 4 gece); açık kayıt
  BU GECE dahil. Tarih farkı `DateTimeImmutable::diff` ile (yaz saati şaşırtmasın). Gelecek tarihli giriş/çıkış reddedilir.
  • **Taşıma** = eski kayıt `cikis=tarih`, `cikis_sebep='Yatak değişikliği → …'` ile kapanır + aynı gün yenisi açılır (geçmiş korunur).
  ⚠ Taşıma **giriş/çıkış SAYILMAZ** — icmal, dashboard ve defter bu öneki tanır (defterde ayrı "Yatak değişikliği" olayı).
  Çekirdek `kamp_yerlestir()` tek transaction + `SELECT … FOR UPDATE`; `kamp_cakisma()` [giris, cikis) aralık çakışmasını hem kişi
  hem yatak için denetler (geriye dönük girişte "o tarihte yatakta başkası kalıyordu" mesajı). `kamp_cikis` · `kamp_konaklama_duzelt` ·
  `kamp_konaklama_gecmis` (çıkışı belli eski kayıt) · `kamp_tarihte` (o GECE kampta olanlar) · `kamp_icmal($ay)` (firma bazında kişi ·
  KİŞİ-GECE · giren · çıkan · ay sonu kalan + kişi satırları; içinde bulunulan ay bugüne kadar).
  • Sayfalar: **index** (KPI'lar kendi listelerine gider: kampta kalan · boş yatak · bugün/bu ay giren · bu ay çıkan · bu ay kişi-gece ·
  sorunlu demirbaş · kullanım dışı yatak + bina doluluk çubukları + kategori doughnut + son 30 gün gece gece kampta kalan + bu ay firma
  + son hareketler + arızalı demirbaş) · ⭐ **yerlesim** (YERLEŞİM KROKİSİ, ana ekran: bina sekmeleri, kat kat; **aynı üniteli odalar
  konteyner kutusunda yan yana: SOL · ORTAK · SAĞ** — sahadaki çizimin aynısı; ranza yatakları aynı numarada tek blokta üst üste
  (üst yukarıda); boş yatağa tık → **Yerleştir** penceresi [kayıtlı kişi — `?kisi_ara=` JSON, Türkçe harf duyarsız, kelime sırası
  serbest; kişi başka yatakta ise "TAŞINACAK" uyarısı — ya da yeni kişi + yeni firma]; dolu yatağa tık → kişi kartı · tutanak ·
  **taşı** (boş yatak aranabilir menüsü) · **çıkış**; "kişi/firma vurgula" kutusu; çamaşırhane/depo/ortak odalar taralı, arızalı
  demirbaşlı odada kırmızı rozet) · **konaklama** (yalnız POST uç: yerlestir|tasi|cikis|duzelt|sil, `geri` adresi `kamp_geri()`
  beyaz listesiyle) · **yapi** (binalar + ⭐ **HIZLI YAPI ÜRETİCİ** `kamp_yapi_uret()`: konteyner düzeni [katlar × konteyner × 1|2 oda
  (A sol / B sağ) + ortak alan] ya da koğuş düzeni [katlar × oda × yatak, tek / ranza / 3'lü ranza]; adlar `Z-01A`, `1-03B`, `2-04`;
  aynı adlı oda atlanır → tekrar çalıştırmak mükerrer açmaz; hazır düğmeler: Staff 2×8×2 · ranzalı blok · formen) + **oda tablosu**
  (ad · konteyner · tür · yatak sayısı · aktif tek formda; tür çamaşırhane/depo yapılınca boş yataklar kaldırılır — geçmişli yatak
  kullanım dışı olur, `kamp_yatak_sayisi_ayarla`; içinde kalan olan odada engellenir) · **oda** (yataklar + kalanlar, kullanım dışı
  yap/aç, yatak ekle, demirbaşlar, oda geçmişi, aynı konteynerin diğer odaları) · **kisiler** (kampta · ayrılanlar · yerleşmemiş ·
  hepsi; firma/bina/kategori süzgeci, whitelist sıralama, Excel; konaklaması olan kişi silinmez) · **kisi_form** (BÜYÜK HARF
  `kamp_buyuk`, TC 11 hane + TC/sicil mükerrer engeli, aynı ad+firma uyarısı "yine de kaydet"; yeni kişide "hemen yerleştir";
  firma değişirse AÇIK konaklamanın firması da güncellenir) · **kisi_detay** (künye, şu anki yer, taşı/çıkış/yerleştir, geçmiş +
  tarih düzelt/kaydı sil) · **hareketler** (giriş/çıkış defteri: giriş · çıkış · yatak değişikliği + "**şu tarihte kimler
  kalıyordu**" sekmesi; Excel) · **demirbas** (oda/bina ortak; durum `KAMP_DB_DURUM` sağlam · arızalı · bakımda · kayıp · hurda —
  her değişiklik `kamp_demirbas_hareket`'e; ⭐ **toplu ekle**: bina/kat/oda türü seçilen tüm odalara, oda başına ya da **yatak başına**
  adet; aynı adlı demirbaşı olan oda atlanır) · **firmalar** (kampta / kayıtlı / bu ay kişi-gece) · **icmal** (aylık icmal + ay sonu
  dökümü, ay ileri/geri, firma satırına tıklayınca kişiler süzülür; ERN_RAPOR Excel/PDF/Yazdır) · **raporlar** (son 12 ay giren/çıkan/
  kişi-gece grafiği, **firma × ay kişi-gece matrisi**, bina doluluğu, bina × kategori, kalış süresi dağılımı; ERN_RAPOR) ·
  **tutanak** (A4 ERN Taahhüt logolu **KAMP ODA / YATAK TESLİM TUTANAĞI** `KMP-T-00001`: kişi, yer, odanın + konteyner ortak alanının
  demirbaşları teslim/iade kutucuklu, kamp kuralları, iade bölümü, 3 imza; `@page margin:0`) · **import** (Excel kadro: `_import.php`
  `kim_*` — başlıktan sütun eşleme [Ad Soyad / Ad+Soyad · TC · sicil · firma · görev · kategori · telefon · bina · kat · oda · yatak ·
  giriş · çıkış · sebep · not], ön izleme, kişi eşleşmesi TC → sicil → ad soyad [tek kayıtsa], mevcut kişide yalnız BOŞ alan dolar,
  kategori görevden sezilir [MÜHENDİS/ŞEF/TEKNİK → staff, FORMEN/USTABAŞI → formen; kelime BAŞI eşleşir — "MÜHENDİSİ"], yer: bina
  (tek bina varsa boş olabilir) → oda → yatak (boşsa ilk boş yatak), çıkış doluysa geçmiş kayıt; okunan = yeni + güncellenen +
  değişmeyen + atlanan; tekrar yükleme mükerrer açmaz; dosya `uploads/kamp/bekleyen/` 2 gün) · **kurulum_kamp** (şema + DB rozeti).
  ⭐ **PERSONEL TAKİP KÖPRÜSÜ (2026-11-14, kullanıcı: "personelleri personel modülünden alalım")** — §0 gereği BAĞ DEĞİL,
  tek yönlü KOPYA: `kamp_pts_pdo()` PTS veritabanına (`PTS_DB_NAME`, yoksa ana DB) kendi OKUMA bağlantısını açar, `pts_personel`
  yoksa köprü sessizce kapanır (düğmeler görünmez); PTS çekirdeği require edilmez, PTS'ye hiçbir şey YAZILMAZ.
  Yeni kolon **`kamp_kisiler.pts_id`** (runtime ALTER; yalnız eşleşme anahtarı, FK değil). Eşleşme `kamp_pts_esle()`:
  pts_id → sicil no → normalize ad soyad (tek kayıtsa; kamp kartının sicili farklıysa ya da başka PTS kaydına bağlıysa eşleşmez,
  aynı adlı 2+ kişi → atlanır). `kamp_pts_aktar($pdo, $ptsIds, ['firma_id','kategori','ayrilan'])`: yeni kişi BÜYÜK HARF,
  görev = unvan, kategori unvandan sezilir (`kamp_kategori_sez` — içe aktarmayla ortak, `kim_kategori` buna devreder),
  nota "Personel Takip'ten aktarıldı · Birim · Lokasyon"; mevcut kişide yalnız BOŞ alanlar (pts_id, sicil, görev, telefon,
  firma) dolar; ⚠ **işten ayrılmış personele YENİ kart açılmaz** (zaten kamptaysa bağı tamamlanır). İki giriş noktası:
  ① **`personel_aktar.php`** (Kişiler ekranında "Personel Takip'ten Al"): sekmeler kamp listesinde olmayan / olan / tüm
  çalışanlar / işten ayrılmış, arama + birim süzgeci, seçerek ya da listedekilerin tümü, firma ve kategori seçimi, rapor;
  üstte **"PTS'de işten ayrılmış ama kampta kalıyor"** kırmızı bandı (çıkış OTOMATİK yapılmaz — karar kamp sorumlusunun).
  ② **Yerleştir penceresi**: `kamp_kisi_ara` kamp listesinde olmayan PTS çalışanlarını da döndürür (`kaynak:'pts'`, `pts_id`),
  seçilince `konaklama.php` önce aktarır sonra yerleştirir. ⚠ Pencere gizli `sekme` alanı taşır — yeni kişi alanları yalnız
  "Yeni kişi" sekmesindeyken kullanılır (önceki sekmeden kalan yazı istenmeyen kart açmasın). Test `t6.py` 16 sağlama
  (MariaDB `ptstest`; PTS tablosunun CHECKSUM'u değişmedi, tekrar aktarımda 0 yeni) + Playwright: ara → seç → aktar+yerleştir.
  ⭐ **ZİYARETÇİ / MİSAFİR DEFTERİ (2026-11-14, kullanıcı: staff'a gece ~03:00'te dışarıdan bir kişi alınmış, kimin aldığı
  tespit edilemedi; polis çağrılarak kayıt altına alındı — "ziyaretçi defterini şimdi yapalım")** — tablo **`kamp_ziyaretler`**
  (ad_soyad · kimlik_tur [`KAMP_KIMLIK_TUR` tc/pasaport/ehliyet/diğer] · kimlik_no · uyruk · telefon · kurum · plaka · **kisi_id**
  [ziyaret edilen kamp kişisi] + **ziyaret_edilen** [adın kopyası / serbest metin] · bina_id · amac · **giris/cikis DATETIME**
  [cikis NULL = içeride] · **gece_izin** + **onaylayan** · **ihlal** [izinsiz giriş olay kaydı] · foto_url · aciklama · kaydeden ·
  cikis_kaydeden). ⭐ **GECE KURALI**: gece penceresi `kamp_gece_saat()` (varsayılan **23:00–06:00**, config `KAMP_GECE_BAS` /
  `KAMP_GECE_BIT`); gece saatinde giriş ancak **gece izni + onaylayan** ile kaydedilir — izinsiz bir giriş TESPİT edildiyse
  **"İzinsiz giriş tespit edildi"** kutusuyla onaysız yine kaydedilir (`ihlal=1`, gece izni düşer, kalıcı kırmızı) → kanıt kaybolmaz.
  Kurallar çekirdekte `kamp_ziyaret_kaydet()` (TC 11 hane — yabancı uyruklu için "Pasaport"; ileri tarih / çıkış<giriş reddi;
  kimin misafiri zorunlu [ihlal hariç]; kişi seçilirse ad kişi kartından). **İşaretler** `kamp_ziyaret_isaret()`: `gece`
  (`kamp_gece_ortusur` — ziyaret aralığı herhangi bir gece penceresine değiyor mu; açık ziyaret ŞİMDİYE kadar sayılır →
  gündüz gelip çıkışı yazılmayan misafir gece 23:00'te kendiliğinden kırmızıya döner) · `izinsiz` (gece && !gece_izin) · `ihlal` ·
  `uzun` (`KAMP_ZIYARET_UZUN_SAAT`=12 saattir çıkışı yazılmamış) → `uyari`. Sayfalar: **`ziyaretler.php`** (sekmeler şu an içeride
  [tarih aralığından BAĞIMSIZ — açık kayıtlar ayrıca eklenir] · bugün · uyarılar · gece · hepsi; KPI kartları kendi sekmesini açar;
  Türkçe harf duyarsız arama `kamp_ziyaret_suz`; ⭐ **OLAY SORGUSU** `?gece=Y-m-d` (o gecenin penceresinde kampta bulunanlar) ·
  `?an=Y-m-dTH:i` ("03:00'te kampta hangi ziyaretçi vardı") + "o gece kampta yatanlar" bağlantısı [`kamp_gece_tarihi`: 03:00 →
  önceki günün gecesi]; satırda **Çıkış** penceresi [`kamp_ziyaret_cikis`, giriş VEYA değiştirme], düzenle/sil [değiştirme, yalnız
  yanlış kayıt]; Excel) · **`ziyaret_form.php`** (yeni / `?id=` düzelt [değiştirme]; ad yazılınca **önceki ziyaretçiler** önerilir
  `?ziyaretci_ara=` → kimlik/telefon/kurum/plaka dolar, önceki ziyaretinde ihlal varsa kırmızı uyarı; "kimin misafiri" kamp kişisi
  araması `?kisi_ara=` [yalnız kamp kişileri, PTS adayları hariç] ya da serbest metin; gece saati seçilince bant + onaylayan
  zorunlu [JS yardımcı, kural sunucuda]; "Kaydet + yeni"). **Kimlik görüntüsü KVKK gereği** `uploads/kamp/ziyaret/{id}/<24 hex>.<ext>`
  (tahmin edilemez ad, `guess_mime` + `guvenli_uzanti`, yalnız görsel/PDF, 12 MB) ve **yalnız `ziyaretler.php?foto=` üzerinden
  oturum açmış kullanıcıya** akıtılır; değiştirilince/silinince eski dosya `kamp_ziyaret_dosya_sil` ile kalkar. Bağlantılar: dashboard
  **"Ziyaretçi (içeride)"** KPI + **kırmızı uyarı bandı** (`kamp_ziyaret_ozet`) · kişi kartında **"Ziyaretçileri"** + "Misafir
  girişi" · hareketler `?mod=tarihte` → **"O gece kampta bulunan ziyaretçiler"** kartı · sidebar "Ziyaretçi Defteri" · kurulum
  listesi · mükerrer merkezinde kişi birleştirmesi `kamp_ziyaretler.kisi_id`'yi taşır · kişi silinince `kisi_id` NULL (ad kopyası kalır).
  Test (`kt/t7.py`, MariaDB + php -S, **45 sağlama**: 6 doğrulama reddi · gece izni/ihlal · Türkçe büyük harf · uyarı/içeride/gece/an
  sorguları · önceki ziyaretçi · çıkış kuralları · foto akıtma + php dosyası reddi · dashboard/kişi kartı/tarihte · Excel · audit ·
  izleyici yetkisi · silmede dosya) + Playwright (öneri seçimi, kişi bağlama/kopma, gece bandı, ihlalde onay zorunluluğu kalkar,
  çıkış penceresi; JS hatası yok); t2–t6 regresyon yeşil.
  ⭐ **OLAY TUTANAĞI (2026-11-14, kullanıcı: "olay tutanağını da ekleyelim")** — ziyaret kaydına bağlı yazdırılabilir A4 belge
  **`kamp/olay_tutanak.php?id=`** (ERN Taahhüt logolu, no **`KMP-O-00001`** = `kamp_olay_no`). Başlık kayda göre (`kamp_olay_baslik`):
  ihlal → **İZİNSİZ GİRİŞ OLAY TUTANAĞI** · gece izinsiz → **GECE KURALI İHLALİ TUTANAĞI** · olay bilgisi girilmiş → ZİYARETÇİ OLAY
  TUTANAĞI · diğer → ZİYARETÇİ GİRİŞ-ÇIKIŞ TUTANAĞI. Bölümler: olay bilgisi (giriş/çıkış + süre, bina, gece izni VAR/YOK, tespit
  zamanı/eden/yeri, nasıl fark edildi, kayıt durumu) · kampa giren kişi (+ kimlik görseli `ziyaretler.php?foto=`) · kimin misafiri /
  içeri alan (boşsa kırmızı **"TESPİT EDİLEMEDİ"** — unutulmuş sanılmasın; ziyaret edilen kamp kişisinin firması ve **o gece kaldığı
  yatak** `kamp_kisi_tarihteki_yer($pdo,$kisi,kamp_gece_tarihi(giris))`) · olayın anlatımı (= `aciklama`) · yapılan işlemler
  (`KAMP_OLAY_ISLEM` 8 kutucuk, seçilenler X) + kolluk birimi / tutanak no · **o gece kampta bulunan diğer ziyaretçiler** (gece değilse
  aynı gün gelenler, en çok 8) · tanıklar · kişinin beyanı · sonuç · kapanış cümlesi + imzalar (tespit eden · kamp sorumlusu · tanık ·
  [ziyaret edilen kamp kişisi] · kampa giren kişi). **Boş alan noktalı satır** basılır → sahada elle doldurulup imzalanır.
  Olay ayrıntısı **`kamp_ziyaretler.olay`** (TEXT JSON, runtime ALTER): tespit_zaman · tespit_eden · tespit_yeri · nasil · iceri_alan ·
  islem[] · kolluk_birim · kolluk_no · taniklar · beyan · sonuc (`kamp_olay` okur, `kamp_olay_coz` POST'tan üretir — adlar BÜYÜK HARF,
  ileri tespit zamanı reddi, bilinmeyen işlem anahtarı atılır; `kamp_olay_kaydet` JSON_UNESCAPED_SLASHES). Giriş: **`ziyaret_form.php`**
  "Olay bilgisi" kartı — "İzinsiz giriş" işaretlenince AÇILIR ve anahtar kilitlenir, değilse **"Olay tutanağı bilgisi gir"** anahtarı;
  anahtar kapalıyken kaydedilirse olay bilgisi SİLİNİR; olay doğrulaması kayıttan ÖNCE yapılır (kayıt yarım kalmaz); **yeni ihlal kaydı
  kaydedilince doğrudan tutanak açılır**, "Kaydet + tutanak" düğmesi. **İmzalı tarama geri yüklenir**: tutanak sayfasındaki panel
  (yazdırmada gizli; giriş VEYA değiştirme yükler, değiştirme kaldırır) → **`kamp_ziyaretler.tutanak_url`**, aynı KVKK klasörü/ad kuralı
  (`kamp_ziyaret_dosya_kaydet($pdo,$id,$f,'foto_url'|'tutanak_url')`, eskisi silinir), açma `ziyaretler.php?foto=ID&tur=tutanak`; kayıt
  silinince foto + tutanak + klasör gider. Bağlantılar: defter satırı (olaylı kayıtta kırmızı "Tutanak", imzalı yüklüyse yeşil ✓) ·
  kişi kartı Ziyaretçileri · dashboard uyarı bandı · Excel'e "Olay Tutanağı" + "İmzalı Tutanak" sütunları. Yazdırma tek A4'e sığar
  (Chromium PDF ile doğrulandı, diğer ziyaretçi tablosu dahil). ⚠ İmza kutusu CSS'i `.imza > div` — `.imza div` iç "Ad Soyad" satırını
  da kutuya çeviriyordu (kamp/tutanak.php'de de düzeltildi). Test `kt/t9.py` **48 sağlama** (runtime ALTER · doğrulama · 4 başlık ·
  TESPİT EDİLEMEDİ · X kutular · yatak · 4/5 imza · anahtar aç/kapa · diğer ziyaretçiler · PDF yükle/değiştir/php reddi/akıtma/404 ·
  izleyici yükleyemez · bağlantılar · Excel · audit · silmede dosyalar) + Playwright `pw7.js` (kart açılışı, kilit, yönlendirme, 1 sayfa).
  ⭐ **KROKİDE DEMİRBAŞ + PERİYODİK DEĞİŞİM (2026-11-14, kullanıcı: "odadaki demirbaşları krokide görebiliyor muyum; periyodik
  olarak yatak yorgan değişimleri oluyor, buna da çözüm bulalım")** — eskiden krokide yalnız ARIZALI demirbaş sayısı rozet olarak
  vardı, tam liste oda kartındaydı. **Kroki** (`yerlesim.php`): her oda başlığında **🪔 düğmesi** (toplam demirbaş adedi + değişimi
  geciken yatak varsa kırmızı/sarı ↻) → **oda penceresi** (`#mOda`, veri sayfaya gömülü `ODA` JSON'u: demirbaş tablosu · yatak ×
  değişim türü durum matrisi · oda kapsamlı türler · "değişim yapıldı" formu [türe göre yatak kutuları, geciken/kaydı olmayanlar
  önceden işaretli; hiç işaretsizse gönderilmez]); araç çubuğunda **"Demirbaşlar" anahtarı** (her odanın listesi krokiye basılır —
  yazdırılabilir; arızalı kırmızı) ve **"Değişim durumu" seçici** (seçilen türün kısa etiketi her yatağa yazılır: "yeni gelen!" ·
  "5 g. gecikti" · "3 g. kaldı" · "kayıt yok"; boş yatakta yazılmaz) — ikisi de `localStorage`'da hatırlanır. Her yatakta en kötü
  durumun **noktası** (kırmızı = gecikmiş / yeni gelene yapılmamış, sarı = yaklaşıyor); dolu yatak penceresinde o yatağın tüm
  değişim durumları + "Oda demirbaşı / değişim" düğmesi.
  **Periyodik değişim** — tablolar **`kamp_periyot`** (ad · kapsam `yatak`|`oda` · **gun** kaç günde bir · **uyari_gun** · **yeni_giriste**
  · oda_tur [oda kapsamında hangi oda türleri, boş = yatak odaları] · sira · aktif) + **`kamp_periyot_kayit`** (periyot · yatak_id ·
  oda_id · **tarih** · **kisi_id** [o gün yatakta kalan, anlık kopya] · yapan · aciklama · kullanici_id). Varsayılan 4 tür
  (`KAMP_PERIYOT_SEED`) tablo **ilk kez** açılırken eklenir: nevresim 7 gün (yeni gelene de) · yorgan/battaniye 90 · yastık 365 ·
  yatak (şilte) 730. **Durum KAYITTAN HESAPLANIR, saklanmaz** (`kamp_per_hesap`): `yeni` (yeni_giriste türünde yatağa kişi geldi,
  gelişinden sonra değişim yazılmadı — önceki kişinin nevresimi kalmasın) · `gecikti` · `yaklasiyor` · `tamam` · `yok` (hiç kaydı yok
  — ilk kullanımda bir kez toplu işaretlenince oturur; KIRMIZI sayılmaz) · `bos` (yeni_giriste türünde boş yatak: kimse yatmıyor).
  Çekirdek: `kamp_periyot_durum($pdo, $bina, $periyot, $oda)` (tüm hedefler + son kayıt, tek GROUP BY) · `kamp_periyot_ozet` ·
  `kamp_periyot_kaydet` (transaction; aynı tür + hedef + tarih varsa ATLANIR; ileri tarih reddi) · `kamp_per_rozet`.
  ⚠ Değişim kaydı demirbaş ADEDİNİ değiştirmez. ⚠ `kamp_yatak_sayisi_ayarla` değişim kaydı olan yatağı SİLMEZ, kullanım dışı yapar.
  Sayfa **`periyodik.php`** (menü "Periyodik Değişim"): **Durum & toplu kayıt** (tür kartları gecikmiş/yaklaşan/kaydı yok/tamam
  sayılarıyla · bina süzgeci · durum düğmeleri [kırmızı varsa varsayılan "Gecikmiş / yeni gelen"] · oda başlığı satırı = o odanın
  tümünü seç · altta yapışkan form: tarih + yapan [önceki yapanlar önerilir] + açıklama → "Seçilenlere değişim yapıldı (N)" ·
  **kontrol listesi Excel'i** [boş "Yapıldı ✓" sütunlu — temizlik ekibine basılır] · yazdır) · **Değişim geçmişi** (tarih/tür/bina/
  arama, yanlış kayıt silme [değiştirme], Excel) · **Değişim türleri** (ekle/düzenle `_periyot_form.php` [doğrudan açılırsa 404];
  1–3650 gün, mükerrer ad engeli; kaydı olan tür silinmez PASİFE alınır). Oda kartında (`oda.php`) "Periyodik değişim" kartı
  (yatak × tür matrisi + kayıt formu + son 15 değişim). Pano KPI **"Değişimi gecikmiş"**. Yetki: kayıt giriş VEYA değiştirme;
  tanım ve silme değiştirme. Mükerrer merkezi / kişi silme `kamp_periyot_kayit.kisi_id`'yi taşır / NULL yapar.
  Test (`kt/t8.py` 38 sağlama: seed bir kez · yeni gelen 20 gün · boş yatak · gecikti 8 gün · yaklaşıyor 5 gün · kişi kopyası
  yalnız o gün yatan · tekrar atlandı · ileri tarih / boş seçim / izleyici reddi · oda kapsamı ve tür süzgeci · tanım doğrulama ·
  pasife alma · geçmiş/Excel/silme · kroki/oda kartı/pano) + Playwright (`pw5.js`/`pw6.js`: anahtar ve seçici kalıcı, oda penceresi
  boş gönderim uyarısı → 2 yatak kaydı, dolu yatak penceresi, grup seçimi 16; JS hatası yok); t2–t7 regresyon yeşil, 58 betik temiz.
  İşlem günlüğü `kamp_audit()` → ANA DB `audit_log` (kamp DB'sinde audit_log yok). Menüde "Kamp Yapısı" yalnız `duzenle`.
  Mükerrer merkezi: `MK_KURAL['kamp']` firmalar + kişiler. Test (scratchpad `kt/`, gerçek MariaDB `kamptest` + `php -S` router
  `srv.php` [X-U başlığıyla kullanıcı] + Playwright [CDN npm paketlerinden]): `t2.py` yapı 10 · `t3.py` konaklama/yetki/icmal 23 ·
  `t4.py` demirbaş + 26 sayfa + izleyici/kamp sorumlusu 44 · `t5.py` Excel aktarımı 14 sağlama; 1847 inline script/öznitelik temiz.
- Geliştirici: **Tayyar Akbulut**. Sürüm: v3.0. Canlı: `https://ernsaha.com.tr/beton/` (eski: takbulut.com/beton/).

> **⭐⭐ §0 — KURAL: HER MODÜL BAĞIMSIZDIR** (2026-09-14, kullanıcı: *"BU MODÜL AYRI VERİ TABANI VE
> GÖRSELLER AYRI OLSUN MODÜLLERDEN BAĞIMSIZ OLSUN BÜTÜN MODÜLLER İÇİN GEÇERLİ KURALIMIZ BUDUR"*).
> **Bütün modüller için geçerlidir**, yeni modül eklerken de bu kurala göre kur:
> 1. **Kendi veritabanı** — `<MODUL>_DB_NAME` sabiti + `includes/db_<modul>.php` → `$pdo<Modul>`;
>    tablolar `<modul>_` önekli. Sabit tanımsızsa ana DB'ye düşer (modül boş açılır, kurulum rozetinden görünür).
> 2. **Kendi uploads klasörü** — `uploads/<modul>/…`; DB'ye yalnız göreli URL yazılır, dosya diskte durur.
> 3. **Başka modüle bağımlılık YOK** — başka modülün çekirdeğini `require` etme, başka modülün tablosuna
>    JOIN atma. Komşu modül hiç kurulmasa da modül eksiksiz çalışmalı.
> 4. **Ortak veri gerekiyorsa köprü kurulur, bağ değil**: tek yönlü, isteğe bağlı, `defined()` ile korunmuş
>    bir **"aktar" düğmesi** (ör. PTS'nin `pts_it_aktar()`'ı IT personelini sicil no ile kopyalar).
>    Kopyalama anlıktır; sonrasında iki taraf bağımsız yaşar. **Bedeli kabul edilmiştir**: aynı kişi/varlık
>    iki modülde iki kayıttır, yalnız bir anahtar (sicil no, VKN…) üzerinden eşleşir.
>
> ✓ Eski istisna kapandı: **Prekast 2026-11-01'de CRM DB'sinden kendi DB'sine taşındı**
> (`prekast/veritabani_tasi.php`). Artık istisna yok — her modül kendi veritabanında.

> **⭐ TEMEL İLKE — Excel şablonu "kutsal kitap" (tek doğru kaynak).** Sistem, ilgili Excel
> şablonunu **birebir yansıtır**; veri/toplam çelişkisinde **Excel esastır**, sistem ona göre
> düzeltilir. **Beton modülü → Beton Takip Excel** şablonu; **Demir modülü → Demir Takip Excel**
> şablonu. Yeni içe aktarma/rapor/özet eklerken hedef her zaman şablonla eşitlik olmalı
> (tam yenileme/eşitleme desenleri buradan gelir). Şablon sayfaları: Sayfa1(irsaliyeler), VERİ(tanımlar),
> KOT(blok→kot), İCMAL, imalat/zayiat sayfaları (PRP Bina Üstyapı, İksa/Temel Altı Kazık, İstinat…),
> METRAJ, MOBİLİZASYON. İmalat sayfaları `metraj_takip.php` ile sisteme yansıtılır.

### Teknoloji
- Backend: PHP (framework yok), PDO/MySQL 8, prepared statements her yerde.
- Frontend: Bootstrap 5.3.3 + Bootstrap Icons, Chart.js 4.4.4, Google Fonts (Outfit), sunucu-tarafı render + PWA (`manifest.json`, `sw.js`).
- Excel: `Shuchkin\SimpleXLSX` + `Shuchkin\SimpleXLS` (eski ikili .xls; composer, okuma — IT'de ortak açıcı `pim_excel_ac`) + `includes/XlsxWriter.php` (yazma; **varsayılan ERN Taahhüt logolu** — kurucu 2. parametre false ile kapatılır, başlık 4. satıra kayar) + client-side **ExcelJS** (formatlı rapor). **Rapor dışa aktarma ortak katmanı `assets/js/ern_rapor.js`**: ERN_RAPOR.wb/title/hdr/save (logolu çok sayfalı ExcelJS) + ERN_RAPOR.popup({mode:'pdf'|'print'}) (logolu A4 penceresi, jsPDF doğrudan kaydet + yazdır). TÜM modül raporları (beton hariç kendi eski deseninde) bu katmanı kullanır: Excel'e Aktar + PDF İndir + Yazdır üçlüsü. Sayfa script'ten önce `window.ERN_ROOT` tanımlar ('' veya '../'). **Tablo sütunu gizle/göster ortak katmanı `assets/js/kolon_sec.js`** (`ERN_KOLON.kur`, IT listelerinde kullanılıyor — ayrıntı IT Envanter bölümünde). **Aranabilir açılır menü ortak katmanı `assets/js/secici.js`** (`<select data-ara>` → `ERN_SECICI`; native select kalır, Türkçe harf duyarsız arama — ayrıntı IT Envanter bölümünde).
- **ArUco okuma/üretme: `assets/vendor/cv.js` + `aruco.js`** (js-aruco2 v2.0.0, MIT) — düz `<script>`,
  global `CV`/`AR`, **build adımı yok**; PTS modülünde kiosk okuma ve kart basımı bunu kullanır.
  ⚠ `assets/vendor/` DIŞARIDAN alınan, DEĞİŞTİRİLMEYEN kütüphaneler içindir (bkz. oradaki README).
- AI: Claude (Haiku 4.5) / Gemini / OpenRouter — `AI_PROVIDER` ile seçilir (`includes/ai_call.php`).

---

## 2. Git Branch Stratejisi & Dağıtım (ÖNEMLİ)

- **`claude/blissful-heisenberg-j6jhyk`** = geliştirme branch'i (buraya commit/push).
- **`claude/organize-control-panel-hUe4z`** = **deploy branch'i**. Buraya push → canlıya gider.
- **Akış**: değişikliği blissful'a commit + push → deploy branch'ine ff-merge + push.
  Her iki branch'i senkron tut (bazen kullanıcı GitHub web'den deploy branch'ine commit atar;
  push reddedilirse `git fetch` + merge/senkronla).

### Barındırma (2026-08 itibarıyla)
- **Canlı sunucu = kendi VPS'imiz** (Netlen, Ubuntu, IP 45.74.158.99), panel **aaPanel** (TR arayüz).
  Site kökü: `/www/wwwroot/ernsaha.com.tr/beton/`. cPanel/takbulut.com **terk edildi** (arşiv).
- `ernsahaoperasyon.com.tr` **ayrı bir projedir** (kurumsal tanıtım sitesi, `varlik-site/`);
  bu uygulamayla ilgisi yok, oraya dokunma.
- PHP 8.5. `curl_close()` deprecated → kullanma. `fileinfo` eklentisi kapalı olabilir:
  MIME tespiti için `mime_content_type()`/`finfo_*` **doğrudan çağrılmaz**, `guess_mime()`
  (functions.php) kullanılır — eklenti yoksa uzantıdan tahmin eder.
- ⚠ **Web sunucusu Nginx — `.htaccess` dosyaları ÇALIŞMAZ.** `uploads/`, `backups/` vb. koruması
  aaPanel → Site → Yapılandırma'daki Nginx kurallarıyla yapılır (2026-10-31 eklendi).
  Yeni dosya yükleme kodu yazarken **uzantı her zaman `guvenli_uzanti($ad, $mime, $varsayilan)`**
  (functions.php) ile alınır; kullanıcının verdiği uzantı asla doğrudan kullanılmaz
  (guess_mime içeriğe baktığı için `%PDF` başlıklı `x.php` MIME kontrolünden geçer).

### Deploy yöntemi
- **`deploy2.php`** (tercih edilen): tarayıcıdan `deploy2.php?token=...` açılır;
  GitHub'dan deploy branch zip'ini çekip `__DIR__`'e açar. Yalnız **`config.php` + `backups/`**
  korumalıdır (deploy dosyaları artık sır içermediğinden normal güncellenir). **`DEPLOY_TOKEN`
  ve `GITHUB_PAT` `config.php`'de** (git-ignored) tanımlanır — koda/git'e sır girmez. `setup.php`
  kaldırıldı. ⚠️ Token/PAT'ı **buraya (CLAUDE.md) yazma** — güvenlik.
- ⚠⚠ **deploy2.php ARTIMLIDIR (2026-10-31)** — eski sürüm dalın tamamını tek zip (~3,4 MB) olarak TEK istekte indiriyordu; VPS→GitHub indirmesi yavaşlayınca PHP-FPM işçiyi istek süresi sınırında öldürüyor, Nginx **502** veriyor ve zip açılmadan öldüğü için HİÇBİR dosya yazılmıyordu. Yeni akış: API'den dal ağacı (blob SHA + boyut) → sunucudaki dosyanın git blob SHA'sı (`sha1("blob <boyut>\0<içerik>")`) karşılaştırılır → yalnız FARKLI dosyalar `raw.githubusercontent.com/<repo>/<commit>/…`'ten 6'şar paralel iner (tutmazsa `git/blobs` API yedeği), SHA doğrulanır, geçici adla yazılıp `rename` edilir. Her istek **`DEPLOY_BUTCE` (25 sn)** süre bütçesiyle çalışır; bitmezse sayfa kendini yeniler ve devam eder (durum saklanmaz, güncel dosyalar SHA'dan atlanır). Bağlantı 8 sn'de kesilir, **IPv4 zorlanır** (`&ip=any` kapatır). ⚠ **VPS→GitHub bağlantısı ARA SIRA kurulamıyor** (2026-11-01: bir deploy 3,5 sn'de bitti, hemen sonrakinde `Connection timed out after 10002 ms`) — `dp_api` bağlantı kurulamazsa (HTTP 0) **3 kez dener** (IPv4, IPv4, serbest IP), çalışan kip aynı istekteki raw indirmelerinde de kullanılır, çıktıda `baglanti_deneme` yazar. Yedek yol `&mod=zip` (eski davranış, süre sınırlı). Çıktı insan okunur sayfa, `&json=1` JSON. `DEPLOY_REPO`/`DEPLOY_BRANCH` config'den değiştirilebilir (test). ⚠ **Kökteki belgeler canlıya YAZILMAZ ve varsa SİLİNİR** (`dp_sunucuda_tutulmaz`: kök `*.md/*.pdf/*.xls(x)/*.csv/*.sql` + composer.json/lock + .git* dosyaları) — Nginx'te .htaccess çalışmadığından CLAUDE.md, gerçek irsaliye PDF'leri ve Excel şablonu herkese açıktı. Yalnız GIT'TE İZLENEN adlar silinir, sunucuya elle konmuş dosyaya dokunulmaz. ⚠ deploy2.php kendini de günceller ama **sunucudaki sürüm eskiyse yeni sürüm ancak eskisi başarıyla çalışınca iner** — eski sürüm takılıyorsa dosya bir kez aaPanel'den elle değiştirilir.
- ⚠⚠ **YEDEK ADLARI TAHMİN EDİLEMEZ (2026-10-31)**: `backups/` yalnız .htaccess ile korunuyordu (Nginx'te etkisiz) ve ad `auto_beton_2026-10-31_08-42-17.sql.gz` biçimindeydi — günde 86.400 olasılıkla tüm DB dökümü (parola özetleri dahil) denenerek indirilebilirdi. `yedek_olustur()` artık sona 16 hex rastgele ek koyar; `yedek_adlari_gizle()` eski adlı yedekleri (otomatik yedekte ve yedek.php açılışında) yeniden adlandırır, dosya tarihi korunur, `yedek_ad_coz` başa bağlı olduğundan etkilenmez.
- ⭐ **YEDEKLER GOOGLE DRIVE'A KOPYALANIR (2026-11-01, rclone)** — `tools/drive_yedek.sh` aaPanel → Zamanlanmış Görev (Shell Script, her gün 03:30, `bash …/tools/drive_yedek.sh`) ile çalışır: (1) `php tools/yedek_cron.php yedek` günlük otomatik yedeği alır (⚠ PHP olarak **pdo_mysql yüklü** ilk aaPanel sürümü `/www/server/php/NN/bin/php` seçilir — sunucudaki düz `php` komutunda pdo_mysql yok, "could not find driver" veriyordu; elle `ERN_PHP=` ile verilebilir) — ⚠ eskiden otomatik yedek YALNIZ bir yönetici dashboard'a girince alınıyordu, artık giriş gerekmez; (2) görev root çalıştığı için `backups/` `chown www` yapılır (yedek sayfası silebilsin); (3) `rclone copy backups/ ernyedek:ERN-Sistem-Yedek --include *.sql(.gz)` (yalnız yeni dosyalar gider, `--retries 5`); (4) Drive'da `--min-age 90d` silme (sunucuda 30 gün); (5) sonuç `php tools/yedek_cron.php drive <kod> <yeni> <toplam> <silinen> <log>` ile **`yedek_drive_log`** tablosuna (beton DB; `yedek_drive_semasi/kaydet/durum` — `includes/yedekleme.php`) yazılır. ⚠ Durum DOSYAYA değil DB'ye yazılır: `backups/` Nginx'te korumasız. `yedek.php`'de **Google Drive kopyası** kartı: yeşil güncel · sarı 36 saatten eski (görev çalışmıyor) · kırmızı son deneme hatalı (rclone ERROR satırlarıyla) · gri kurulmadı + adım adım kurulum (rclone kur → `rclone config` ad `ernyedek`, scope `drive.file` [rclone yalnız kendi dosyalarını görür], headless → Windows'ta `rclone authorize` → token yapıştır → dene → cron). Ayarlar ortam değişkeniyle: `ERN_DRIVE_REMOTE/KLASOR/SAKLA_GUN`, `ERN_WEB_KULLANICI`. `tools/yedek_cron.php` yalnız CLI (web'de 403). Test: MariaDB + sahte rclone — rclone yok/ilk kopya/tekrar (0 yeni)/bağlantı hatası/90 gün silme ve kartın 4 hâli.
- GitHub Actions FTP workflow'u **kaldırıldı** (cPanel terk edildi; tek deploy yolu deploy2.php).
- deploy2.php **kalıntı temizliği** yapar: repodan taşınan/kaldırılan dosyalar `$obsolete`
  listesindedir ve her deploy'da sunucudan silinir. Dosya taşırken bu listeye ekle.
- **Not**: her kod düzenlemesinde `php -l` ile lint et; gömülü JS'i `node --check` ile doğrula.

---

## 3. Paylaşılan Altyapı (`includes/`)

- **`db.php`** → `$pdo` (beton DB). config.php yoksa install.php'ye yönlendirir.
- **`db_demir.php`** → `$pdoDemir` (demir DB). `DEMIR_DB_NAME` config'de tanımlıysa **ayrı MySQL DB**,
  değilse ana DB (`demir_` önekli tablolar çakışmaz). Opsiyonel `DEMIR_DB_USER`/`DEMIR_DB_PASS`.
- **Giriş deneme sınırı (login.php)**: 15 dk içinde **3 hatalı deneme → 15 dk kilit** (IP VEYA
  kullanıcı adı bazlı; tablo `giris_denemeleri` runtime CREATE, 1 günden eski kayıtlar silinir).
  Kilitliyken denemeler sayaca yazılmaz (süre uzamaz); başarılı giriş sayacı sıfırlar; hatalı
  denemede kalan hak gösterilir. Config ile ayar: `LOGIN_DENEME_LIMIT`, `LOGIN_KILIT_DK`.
- **`auth.php`** — kimlik/yetki + **oturum idle timeout**:
  - `SESSION_LIFETIME` (varsayılan **3600 sn**), config'de override. `gc_maxlifetime` = +300.
  - Her istekte `last_activity` yenilenir; aşılırsa oturum temizlenir + login'e yönlendirir.
  - **`require_auth()` login yönlendirmesi `$rootPath` kullanır** (alt klasör `demir/`'den doğru
    `login.php`'ye gider — bunu bozma; yoksa 404 olur).
  - **Roller ENUM**: `admin`, `teknik_ofis_admin`, `teknik_ofis`, `saha_sefi`, `depo`.
  - **KULLANICI BAZLI MODÜL ERİŞİMİ** (rolden bağımsız, 2026-09): `users.modul_erisim` (VARCHAR, virgüllü
    liste; **boş/NULL = sınırsız** — eski kullanıcılar etkilenmez). Sabitler/fonksiyonlar auth.php'de:
    `MODULLER` (anahtar → [ad, ikon, giriş sayfası]; beton/demir/seramik/depo/akaryakit/crm/prekast/whatsapp/it),
    `MODUL_MUAF` (login/logout/kurulum/kullanicilar/yedek/aktivite… — denetimden muaf kök sayfalar),
    `aktif_modul()` (PHP_SELF klasöründen), `modul_erisimi()` (izin listesi; **admin her zaman sınırsız**;
    değer her istekte DB'den okunur — static önbellekli, config.php gerekirse yüklenir — böylece admin
    değişikliği anında geçerli olur, yeniden giriş beklenmez), `can_module()`, `ilk_modul_sayfasi()`,
    `modul_erisim_semasi()` (runtime ALTER). Denetim **`require_auth()` içinde tek noktada** yapılır:
    izin yoksa 403; kök `index.php` istisnası → 403 yerine izinli ilk modüle **yönlendirir** (kullanıcı
    çıkmaz sokakta kalmaz). ⚠ `/api/` yolları muaf — demir sayfaları kök `../api/demir_*.php`'yi çağırır,
    modül denetimi bunları kırardı; uçlar kendi `require_auth` rol kontrolünü yapar.
    `includes/403.php` mesajı + **kullanıcının girebildiği modüllerin linklerini** gösterir.
    `header.php` modül şeridi `MODULLER` + `can_module()` ile üretilir (izinsiz modül hiç görünmez).
    `login.php` girişte `modul_erisim`i oturuma yazar ve **izinli ilk modülün ana sayfasına** yönlendirir
    (`?redirect=` verilmişse o önceliklidir).
  - **MODÜL ADLANDIRMA / GİZLEME / SIRALAMA** (2026-09): tablo `modul_ayarlar`
    (anahtar PK, `ad` [boş=varsayılan], `gizli`, `sira`) — `MODULLER` sabiti sistemin VARSAYILANI kalır,
    bu tablo yalnız **üzerine yazar**; tablo yoksa/erişilemezse sistem varsayılanlarla sorunsuz çalışır.
    Fonksiyonlar auth.php'de: `modul_ayar_semasi()` (runtime CREATE + kurulum), `modul_ayarlari()`
    (istek başına tek okuma, static önbellek), **`modul_listesi(bool $gizliDahil=false)`** (MODULLER +
    ayarlar birleşimi, `sira` sonra doğal sıraya göre sıralı; anahtar => [ad, ikon, sayfa, gizli, sira,
    dogal, varsayilan_ad]), `modul_ad()`, `modul_gizli()`. **Gizli modül `can_module()` içinde
    admin dışında herkese kapalıdır** (yoksa modülü geri açacak kimse kalmazdı) ve menülerde/şeritte
    hiç görünmez; 403 mesajı "yönetici tarafından kapatılmış" der. `ilk_modul_sayfasi()` gizlileri
    atlar (beton gizliyse ilk görünür modüle düşer). Tüketiciler: `header.php` modül şeridi + `$__modAd`,
    `includes/403.php`, `kullanicilar.php` (gizli modül rozetle işaretlenir ama izin verilebilir —
    modül geri açıldığında kullanıcı beklemesin). Yönetim ekranı **`moduller.php`** (admin, Araçlar menüsü).
  - **GELİŞMİŞ YETKİ MATRİSİ** (2026-09): rol artık **etiket + başlangıç şablonu**; gerçek yetki kullanıcı
    bazlı **modül × işlem** matrisidir — `users.yetkiler` (TEXT JSON `{"beton":["oku","giris"],"crm":["oku","rapor"]}`)
    + `users.unvan` (serbest görev adı, topbar/sidebar'da rol etiketi yerine gösterilir) + `role` VARCHAR(40)
    (ENUM'dan genişletildi; runtime `yetki_semasi()` + kurulum). İşlemler `YETKI_ISLEMLER`: **oku** (modülü
    açma/liste/detay) · **giris** (yeni kayıt, import, tarama) · **duzenle** (mevcut kaydı değiştirme/silme,
    tanımlar) · **onay** (saha/teknik onay, toplu onay) · **rapor** (raporlar, icmal/zayiat ekranları,
    `?export=`/`?indir=`). Roller `ROLLER` (ad, rozet rengi, açıklama): eski 5 rol + **kalite** (Kalite Birimi),
    **proje_muduru**, **direktor** (Direktör/Üst Yönetim), **izleyici** (salt okuma), **it_sorumlusu** (IT Sorumlusu);
    `yetki_sablon($rol)` her rolün varsayılan matrisi (kullanıcı ekranında "Rol şablonunu uygula"). ⚠ Matrissiz
    (eski) kullanıcı klasik 5 rol dışında bir roldeyse `yetki_var` ŞABLONUNU uygular (rol listesi kapıları ise
    in_array kalır). `yetki_normalize()` bilinmeyen
    modül/işlemi düşürür ve oku dışındaki her işleme **oku'yu otomatik ekler**.
    ⚠ **Matris NULL olan eski kullanıcılar rol bazlı ESKİ davranışla aynen çalışır** (geriye uyumluluk);
    admin her zaman sınırsız (matris kaydedilse de yok sayılır). Matrisi olan kullanıcıda:
    `yetki_matris()` (istek başına DB'den, `kullanici_yetki_satiri()` static), `yetki_var($islem, $mod=null)`
    (mod boşsa `aktif_modul()`), `yetki_yazma()` (giris∨duzenle∨onay), `modul_erisimi()` = matrisin anahtarları,
    tüm `can_*()` matrise bakar (can_edit=giris∨duzenle, can_view_reports=rapor, can_approve_*=onay,
    can_manage_definitions=duzenle, can_create_irsaliye=giris, can_edit_irsaliye: duzenle→her durumda /
    yalnız giris→beklemede) ve **`has_role()` bir YETKİ SEVİYESİ sorusuna dönüşür**: listedeki en zayıf klasik
    rolün ima ettiği işlem aranır (`admin,toa`→duzenle · `…,teknik_ofis`→duzenle∨giris · `…,saha_sefi`→
    giris∨duzenle∨onay · `…,depo`→giris∨duzenle · yalnız admin→false; **tek rol sorulursa gerçek rol**
    karşılaştırılır, ör. `has_role('depo')`). Böylece 100+ sayfadaki `require_auth([...])` / `has_role(...)`
    çağrıları değiştirilmeden matrisle çalışır. `require_auth()`: matrisli kullanıcıda rol listesi ATLANIR
    (yalnız `['admin']` sayfaları ve `kurulum*` her zaman rol bazlı), yerine **`sayfa_islemi()`** sayfanın
    gerektirdiği işlemi çıkarır: rapor sayfaları listesi/export → rapor; `import*`, `*_form` (id'siz),
    toplu_irsaliye/hizli_tarama/belge_dagit/fatura_eslestir/faturalar + api kaydetme uçları → giris;
    `*_form?id=`/`?edit=`/POST id>0 → duzenle; diğer sayfalarda **POST → yazma** (giris∨duzenle∨onay);
    geri kalan GET → oku. Yetkisiz: 403 sayfası "X modülünde 'değiştirme' yetkiniz yok" (API/JSON isteğinde
    JSON 403). `api/demir_*.php` demir modülü sayılır. Saha Takip: `$__waHome`/`ilk_modul_sayfasi` whatsapp
    modülünün kendi yazma yetkisine bakar; whatsapp sayfalarındaki eski rol kapıları matrisli kullanıcıda
    atlanır (require_auth zaten denetler). Sidebar Hızlı Tarama / Belge Oku `can_edit()` ile gizlenir.
    Test: scratchpad `yetki_test.php` (10 senaryo) + `yetki_case.php` (require_auth 23 sayfa kapısı) + `msm/runk2.php`.
  - Yetki fonksiyonları: `can_edit()`, `can_edit_irsaliye($row)` (durum bazlı), `can_approve_saha()`,
    `can_approve_teknik()`, `can_view_reports()`, `can_manage_definitions()` (admin+teknik_ofis_admin),
    `can_manage_users()` (admin), `has_role(...)`, `is_admin()`.
- **`toplu_yukleme.php` + `includes/toplu_yukleme.php` (ty_*)** — ⭐ **GÜNLÜK TOPLU YÜKLEME, TÜM MODÜLLER**
  (2026-11-20, kullanıcı: *"günlük böyle mail geliyor, tek tek zor oluyor, bir yer ekle toplu modüllere güncelleyecek"*).
  Her gün e-postayla gelen 5 Excel (Beton Takip · Demirbaş Takip · Malzeme Takip · Sarf Malzeme Stok · Sarf Taşeron
  Teslimat) hep birlikte seçilir/sürüklenir; her dosya **İÇERİĞİNDEN tanınır** (`ty_tani`, dosya adına güvenilmez) ve
  ilgili modülün **KENDİ çekirdeği** çağrılır — kopya mantık yok, kurallar modül ekranıyla birebir:
  beton → `includes/beton_import.php` **`beton_import_otomatik`** (yeni irsaliye eklenir, `[FATURADAN]` taslağı
  güncellenir, kayıtlı irsaliye DEĞİŞMEZ + Excel↔sistem farkı listelenir; tam yenileme YOK) · depo → `depo/_import.php`
  `dp_import_dosya` (bölüm bazında tam yenileme) · CRM `crm_import` (kapat=açık) · Prekast `pk_import` (koruma kutuları
  açık) · demir talep `tlp_import`. **Önizleme/seçim gerektirenler** (demir sevkiyat & sipariş, akaryakıt, seramik)
  TANINIR ama aktarılmaz → "Modül ekranından" rozeti + bağlantı. Tanıma sırası önemli (`TY_TUR` / `ty_tani`):
  depo bölümleri ÖNCE (hareket sayfalarında da "İrsaliye No" var — betona düşmesin; "DEMİRBAŞLAR" adında DEMİR geçer —
  demir sevkiyatına düşmesin) → seramik (AMBAR …) → demir (`tlp_dosya_turu`) → CRM → Prekast → akaryakıt (OCAK 2026…) →
  beton (irsaliye başlığı + VERİ/KOT sayfası ya da "Beton Sınıfı" sütunu). Dosyalar tarayıcıdan **TEK TEK** gönderilir
  (`islem=basla` → her dosya `islem=dosya` → `?rapor=1`; sunucu boyut sınırı ve zaman aşımı dosya başına; gönderilemeyen
  dosya `kontrol_hata` ile rapora yazılır, "N seçildi · M işlendi"); JS yoksa hepsi tek istekte. Her dosya kendi
  transaction'ında: biri bozuksa diğerleri yine aktarılır. Modül DB'lerine **`ty_pdo()`** kendi bağlantısını açar
  (db_*.php bağlantı hatasında `die()` ettiği için yüklenmez — hata dosya satırında raporlanır). Günlük ana DB'de
  **`toplu_yukleme_log`** (runtime + kurulum); sayfada "Günlük dosyalar — son yükleme" paneli (`TY_GUNLUK`; bugün
  yüklendiyse yeşil, depo ekranından yapılan yükleme de `depo_import_log`'dan sayılır) + son 25 yükleme. Yetki:
  `toplu_yukleme_izinli($mod)` (auth.php) — matrisli kullanıcıda modülde `giris`, eski rol düzeninde admin /
  teknik_ofis_admin (içe aktarma sayfalarıyla aynı kapı); sayfa `MODUL_MUAF`'ta, yetki DOSYA BAŞINA denetlenir.
  Giriş noktaları: üst çubukta vurgulu bulut düğmesi · kullanıcı menüsü · her modülün kenar menüsünün en üstü ·
  beton/depo içe aktarma ekranlarında düğme. ⚠ **Bu iş sırasında ortaya çıkan üç gerçek hata da düzeltildi**:
  (1) **Sarf stoğu HİÇ aktarılmıyordu** — dosyada sayfa adı "KARTAL-BATIYAKASI SARF MALZ" diye KESİK geliyor,
  `dp_import_dosya` "SARF MALZEME" arıyordu → artık `SARF MALZ` (738 kalem). (2) **Beton aktarımı tek hücre yüzünden
  tamamen geri alınıyordu** — Excel'de kantar giriş saati "14;03" yazılmış, MySQL "Incorrect time value" verip
  transaction'ı düşürüyordu; yeni **`beton_saat()`** "14;03" / "14.03" / Excel kesirli gün / tarih-saat okur, okunamazsa
  satır yine aktarılır, saat boş kalır ve not düşülür (import.php'de de). (3) **`tlp_import` 0 talep okuyunca bile tam
  yenileme yapıp TÜM talepleri siliyordu** → artık hata fırlatır, mevcut talepler korunur (demir ekranları da korunur).
  Ortak çekirdekler: `includes/beton_import.php` (import.php'nin yardımcıları + `beton_sayfalar` · `beton_mevcut_no` ·
  **`beton_satir_kaydet`** — import.php'nin satır döngüsü de artık bunu kullanır) · `depo/_import.php` (depo/import.php'den
  taşındı). Gerçek 5 dosyayla doğrulandı (MariaDB + php -S + Playwright): 4.289 irsaliye / 40.521 m³ (eski ekranla
  karşılaştırılan satırlarda 0 fark) · 1.831 demirbaş · 738 sarf + 32 el aleti · 2.167+3.429 depo · 695+1.108 taşeron
  hareket; aynı dosyalar 2. kez → "Yeni irsaliye yok · 4.289 zaten kayıtlı"; sentetik CRM/Prekast/talep/akaryakıt/seramik/
  tanınmayan/bozuk/.csv dosyaları doğru yönlendi; saha_sefi/depo rolünde sayfa 403 ve menüde bağlantı yok; JS hatası yok.
  ⚠ Eski `import.php` önizlemesi her satırı ayrı form alanı gönderdiğinden `max_input_vars` (varsayılan 1000) üstündeki
  YENİ satırları sessizce keser — toplu yüklemede bu sınır yoktur.
- **`mukerrer.php` + `includes/mukerrer.php` (mk_*)** — **MÜKERRER KAYIT MERKEZİ, TÜM MODÜLLER** (2026-09-09,
  admin, Araçlar → "Mükerrer Kayıtlar"). Aynı tedarikçi/firma/personel/araç iki kez açılınca raporlar bölünür,
  bakiyeler yanlış çıkar. **`MK_KURAL` kayıt defteri** modül => tablo => [anahtarlar, etiket, bağlı FK'ler,
  birleştirilebilir mi] tutar; beton (13 tablo) · demir (8) · seramik (3) · depo · akaryakıt · crm · prekast ·
  it (4) kapsanır. **Tespit** `mk_gruplar()`: her tablo kendi anahtarlarıyla (ör. tedarikçide *Ad* ve *VKN*)
  `mk_norm()` ile Türkçe harf duyarsız + noktalama atılarak normalize edilir ("SAFİ BETON A.Ş." = "Safi Beton AS")
  ve **birleşim-bul (union-find)** ile gruplanır — A ile B *addan*, B ile C *VKN'den* eşleşirse üçü TEK grup olur.
  Yalnız gereken kolonlar okunur (irsaliyeler gibi büyük tablolarda `SELECT *` belleği şişirirdi).
  **Birleştirme** `mk_birlestir()` tek transaction: bağlı hareketler korunan kayda TAŞINIR, hedefte **BOŞ olan**
  alanlar kaynaklardan tamamlanır (dolu alan asla ezilmez), kaynaklar silinir; bir adım patlarsa hiçbir şey
  değişmez, `audit_log`'a MERGE olarak yazılır. Olmayan bağlı tablo (kurulmamış modül) atlanır, gerçek hata
  işlemi durdurur. ASIL (korunacak) kayıt = en dolu kart (anahtar alanı dolu olan ağır basar, eşitlikte daha
  açıklayıcı etiket) — ekranda değiştirilebilir; seçim değişince o satırın birleştirme kutusu kapanır (kayıt hem
  hedef hem kaynak olamaz). **Hareket/belge tabloları** (irsaliye, sevkiyat, tutanak, fatura, arıza, iş satırı,
  depo stok kartı, kullanıcı) `birlestir=false` ile **yalnız raporlanır** — temizlikleri kendi ekranlarında
  (beton: `veri_kontrol.php`), depo kartları Excel tam yenilemesinden geldiği için düzeltme Excel tarafında.
  IT personelinde cihaz zimmetlerini de taşıyan `pim_personel_birlestir` devralır (`ozel` kancası).
  `mk_pdo()` modül bağlantısını istek başına önbellekler ve **sayfa zaten kurmuşsa onu kullanır**
  (config.php yoksa db.php login'e yönlendirip çıkar, buradan tetiklenmemeli). `MODUL_MUAF`'a eklendi.
- **`functions.php`** — `h()` (XSS), `flash()/get_flash()`, `format_date/number()`, `role_label()`,
  `redirect()`, `audit_log()`, `current_user_id()`.
- **`header.php`** — layout + **modül algılama** (`$__module` = PHP_SELF `/demir/` içeriyorsa 'demir').
  Topbar'da **Beton/Demir geçiş banner'ı**; modüle göre sidebar menüsü. **Oturum sayacı** (topbar,
  geri sayım, fetch/XHR'de sıfırlanır, 0'da logout).
  Demir sayfaları `$rootPath='../'` set etmeli (linkler ve login yönlendirmesi buna dayanır).
- **TEMA SİSTEMİ** (2026-09) — topbar'daki 🎨 düğmesinde **üç bağımsız ayar**, hepsi cihaza özel
  (`localStorage`, sunucuya yazılmaz): **görünüm** `ern_tema` = aydinlik|koyu|**sistem** (OS'i izler,
  OS teması değişince sayfa yenilenmeden uyar) · **renk teması** `ern_renk` = ern|mavi|antrasit|turuncu ·
  **yüksek kontrast** `ern_kontrast` = 0|1. HTML kökündeki `data-dark` / `data-renk` / `data-kontrast`
  özniteliklerine yazılır. ⚠ Üçü de **`header.php`'nin `<head>` içindeki boot script'inde, ilk boyamadan
  ÖNCE** uygulanır — sonradan uygulansa sayfa bir kare yanlış renkte görünüp "zıplar". Eski tek anahtar
  `beton_dark` **korunur** (ilk açılışta `ern_tema`ya göç eder, her değişiklikte senkron yazılır).
  `localStorage` erişimi try/catch'lidir (gizli sekme / depolama kapalı).
  - **CSS mimarisi** (`assets/css/style.css`): marka rengi artık **tek kaynaktan** gelir —
    `--ern` + **`--ern-rgb`** (gölge/tint hesapları `rgba(var(--ern-rgb),…)`) + `--ern-dark/darker/
    light/ultra/teal` + `--sidebar-1/2` (sidebar degrade durakları) + **`--ern-hc` / `--ern-hc-dark`**
    (yüksek kontrastta beyaz/siyah zemin üstünde AA geçen koyu/açık tonlar). Palet blokları
    (`html[data-renk="…"]`) yalnız bu değişkenleri ezer, **yerleşim/ölçü hiç değişmez**.
    `--bs-primary/-rgb/link-color` marka değişkenlerine bağlandı, böylece `text-primary`/`bg-primary`
    de paleti izler. Koyu temada bağlantı rengi `--ern-ultra`ya çekildi (koyu yeşil link siyah zeminde
    ≈2:1 okunuyordu), `--bt-tint/--bt-ring` de `color-mix` ile paleti izler (sabit teal turuncu temada yamalıydı).
  - **Yüksek kontrast** (`html[data-kontrast="1"]` + koyu için `[data-dark="1"]` bileşimi): saf beyaz/siyah
    zemin, soluk griler kalkar, **gölge yerine 2px net kenarlık**, bağlantılar **altı çizili** (rengi ayırt
    edemeyenler için ikinci ipucu), odak halkası 3px, tablo ızgarası görünür, `--bs-table-bg` yüzeye bağlı
    (Bootstrap varsayılanı şeffaf olduğundan koyu kontrastta hücreler beyaz kalıyordu), düğmelerde degrade
    yerine düz renk, animasyon/transform kapalı. Aksan HC'de `--ern-hc`/`--ern-hc-dark`e döner —
    aksi halde renkli aksan siyah/beyaz üstünde AA eşiğini geçmez.
  - **Chart.js** renkleri sabit hex yerine `--bt-text-muted`/`--bt-border-soft`'tan okunur; `data-dark`,
    `data-renk`, `data-kontrast` değişince MutationObserver açık grafikleri `update('none')` ile yeniler.
  - Playwright + WCAG oran ölçümüyle doğrulandı: yüksek kontrastta ölçülen tüm metin/zemin çiftleri
    **AAA** (7:1+), çoğu 12–21:1; normal temalarda AA.
- **UYGULAMA İKONLARI / FAVICON (2026-09-12, kullanıcı isteği: "favicon çok kötü duruyor")** —
  ⚠⚠ Eskiden **tek bir DIŞ görsel** kullanılıyordu: `https://ern.com.tr/favicon.png`. Üç ayrı sorun:
  (1) her sayfa açılışında **başka bir siteye istek** gidiyordu (o site erişilemezse ikon kırık),
  (2) `manifest.json`'da `sizes:"any"` ile tek bitmap 16px sekmeden 512px PWA ikonuna kadar her yere
  esnetiliyordu (bulanık), (3) aynı görsel `purpose:"any maskable"` verilmişti — **maskable ikon ~%20
  güvenli alan payı ister**, Android maskesi logonun kenarlarını KESİYORDU. Ayrıca logonun altındaki
  "HOLDING" alt yazısı 16px'te okunaksız bir lekeye dönüşüyordu.
  • **Çözüm: yerel, çok boyutlu ikon seti** `assets/icons/` + kökte `favicon.ico`. Marka olarak
  **yalnız "ern" monogramı** kullanılır (HOLDING alt yazısı kırpılır — küçük boyutta okunmuyor);
  zemin `--ern-light → --ern-dark` dikey degradeli yuvarlak kare, mark beyaz.
  Boyutlar: favicon-16/32/48 · apple-touch-icon 180 (**köşe yuvarlatma YOK** — iOS kendi maskesini
  uygular, şeffaf köşe iOS'ta siyah çıkar) · icon-192/512 (`purpose:any`) ·
  **maskable-512 ayrı dosya** (mark %56 genişlikte, tam kare zemin → Android hangi şekle keserse kessin
  logo içeride kalır). `favicon.ico` = 16+32+48 PNG gömülü (tüm modern tarayıcılar okur).
  • **`manifest.json` yolları GÖRELİ oldu** (`./`, `assets/icons/…`) — eskiden `start_url:"/"` idi ve
  uygulama `/beton/` altında olduğundan PWA **site kökünde** açılıyordu; `scope` de eklendi.
  • **Sidebar logoları da yerelleşti**: geniş modda `assets/icons/ern-holding-white.png`, daraltılmış
  modda `assets/icons/ern-mark-white.png` (eskiden `portal.ern.com.tr`'den gelen PNG + dış favicon'u
  `filter:brightness(0) invert(1)` ile beyaza zorlama).
  • **Üretici: `tools/ikon_uret.php`** — kaynak `uploads/logo/ERN Holding_Logo_Beyaz.png` (3508x2481);
  "ern" markasının kutusu x100..3402 / y236..1651 sabit. Köşeler 4x süper örneklemeyle yumuşatılır.
  ⚠ **Yalnız CLI** (`PHP_SAPI !== 'cli'` → 403). Logo değişirse `php tools/ikon_uret.php` ile
  9 dosyanın tamamı yeniden üretilir — ikonları elle düzenleme.
  • İkon bağlantıları `header.php` (`$__rootPath` ile alt klasörlerden de doğru) · `login.php` ·
  `tanitim.php`'de. ⚠ **`site-kok/index.html` KÖK dizinde durduğu için yolları `/beton/…` MUTLAK**;
  `tools/site_kok_uret.php` bu bloğu da mutlak yola çevirir.
  Doğrulandı: 9 PNG + ICO geçerli (ICO 16/32/48 ayrıştırılıyor), `php -S` üzerinden hepsi HTTP 200
  doğru MIME ile, Playwright'ta sayfa ikon bağlantıları çözülüyor ve manifest'in 4 ikonu da 200
  dönüyor, başarısız istek yok.
- **YERLEŞİM DÜZELTMESİ — NOTEBOOK / TABLET / TELEFON (2026-11-26, kullanıcı: "mobil tasarım bir garip oldu,
  notebook ekranı aynı şekilde garip duruyor")** — `run-beton-takip-sistemi` becerisiyle (aşağıda) 1366/1280/955/390 px
  ekran görüntüsü alınarak düzeltildi: • **Alt menü (`footer.php` bottom-nav) `d-lg-none` → `d-md-none`**: 768–991 px'te
  (tablet, ölçekli notebook penceresi) içeriğin üstüne biniyordu ve içerik alt boşluğu yalnız <576'da verildiği için
  son satırları örtüyordu; boşluk artık `@media (max-width:767.98px)` bloğunda. AI düğmesi/panelinin `bottom`
  kuralları da 768'e çekildi (`ai_chat_widget.php`). • ⚠ **`style.css`'teki `.col-md-4,.col-md-3,.col-md-2{flex:0 0 100%}`
  (≤576) KALDIRILDI** — col-md-* zaten md altında tam genişliktir; kural yalnız sayfanın BİLEREK verdiği col-6'yı ezip
  dashboard KPI/hızlı işlem kartlarını telefonda tek tek alt alta diziyordu. • **`.table-sm` dolgusu gerçekten sıkı**
  (`.45rem .6rem`) — genel `.table … {padding:.72rem 1rem}` kuralı Bootstrap'in table-sm'ini eziyordu. • **Modül şeridi**
  (`header.php`): <2000 px'te yalnız ETKİN modül adıyla, diğerleri simge + `title`; şerit kendi içinde kayar (`min-width:0;
  overflow-x:auto`), etkin modül görünür alana kaydırılır; `.topbar-actions` küçülmez; telefonda oturum sayacı yalnız
  warn/danger iken görünür, kullanıcı oku gizli, topbar dolgusu daraltıldı. • **Fatura listesi** (`fatura_eslestir.php`
  Kayıtlı Faturalar, `table.fat-liste`): küçük yazı · tedarikçi **`fat_unvan_kisa()`** ile kısa ticari ad ("SAFİ BETON
  ÜRETİM VE TİCARET A.Ş." → "SAFİ BETON", tam unvan title'da; `includes/fatura.php`, yalnız gösterim) + `text-truncate`
  · tutar `&nbsp;₺` bölünmez · tür rozetinde parantezli ek atıldı ("Beton") · Dosya sütunu kaldırıldı, PDF düğmesi işlem
  hücresinde · "İrsaliyeler" düğmesi simge (metin ≥xxl) · "irsaliye okunamadı" rozeti iki satıra bölünebilir · sıra no
  sütunu <1440'ta gizli · süzgeç `.row`u kendi kabında (negatif kenar boşluğu kartın dışına taşıyordu). Ölçüm: tablo
  1366'da 1022/1022, 1280'de 941/941 (önce 1284 — sağdaki düğmeler kesiliyordu). • Dashboard hızlı işlemleri
  `row-cols-3 row-cols-sm-5` · "Günlük Ort. (November)" → Türkçe ay adı. 13 sayfa × 3 genişlikte sayfa taşması yok.
  • **Demir Fatura Takibi aynı düzene alındı** (2026-11-26, kullanıcı: "demir modülü neden böyle"): `demir/faturalar.php`
  Kayıtlı Faturalar `table.fat-liste` — sayılar **monospace DEĞİL** (`td.sayi` = nowrap + tabular-nums; monospace Tutar/Ton
  sütunlarını şişiriyordu) · kısa tedarikçi adı · "tartılmadı · irsaliye" → "tartılmadı" (üç satıra kırılıyordu) · boş
  tutar/kg kutuları **"✎ gir" düğmesi** arkasında (tıklayınca açılır, odak `input[name=deger]` — ⚠ formun ilk input'u CSRF
  gizli alanı) · "Svk." sütunu <1600'de gizli (irsaliye kodu bağlıysa mavi bağlantı) · "içerik" yazısı ≥1700 · sıra no ≥1440.
  İki listede de **PDF simgesi Fatura No hücresinde** (işlem sütunu daraldı). Ölçüm: 1366/1440/1536/1600/1920'de iki tablo
  da alanına birebir sığıyor; demir 1280'de ~70 px tablo içinde kayar. 15 demir sayfasında 1366'da tablo taşması yok.
- ⭐ **ORTAK KPI KARTI — TÜM MODÜL DASHBOARD'LARI (2026-11-26, kullanıcı: "bazı kutular uzun, bazıları animasyonlu,
  beton'da animasyon var diğerlerinde yok, bazı yazılar kutulardan taşıyor")** — 12 panel (beton · demir · seramik · depo ·
  akaryakıt · CRM · prekast · IT · PTS · kamp · Saha Takip araç/analiz) artık TEK bileşen kullanır: **`kpi_kart(array)`** +
  **`kpi_satir(array $kartlar, $col='', $ek='mb-4')`** (`includes/functions.php`). Anahtarlar: `ad` · `deger` (sayı →
  biçimlenir + sayaç animasyonu; metin → olduğu gibi) · `ondalik` · `birim` (küçük, değerin yanında) · `ikon` · `renk`
  (`KPI_RENK`: green teal gold red blue slate orange purple pink cyan yellow; Bootstrap adları `KPI_RENK_ESI` ile eşlenir) ·
  `link` (kart `<a>` olur) · `alt` (GÜVENİLİR HTML — çağıran kaçışlar) / `alt_metin` (düz) · `rozet` · `isaret` (+ önek) ·
  `uyari` (ikon nabız atar) · `title`. **`kpi_trend($yeni,$eski,$artisIyi=true)`** "↑ %12,5" rozeti (tüketim gibi azalması
  istenende `false` → artış kırmızı). CSS `style.css` "Ortak KPI kartı": renk tek değişkenden (`--kc`/`--kc-rgb`), satırda EŞİT
  yükseklik, etiket/alt satır 2 satırda kesilir (tamamı `title`'da), sıralı fadeInUp (`.kpi-row > :nth-child(n)`), hover'da
  ikon döner, telefonda ikon değerin ÜSTÜNE çıkar, `prefers-reduced-motion`'da animasyon yok. **Sütun düzeni kart sayısından**:
  4 → 4'lü · 5/6 → ancak **1700 px üstünde** tek satır (`kpi-col-5/6`; kenar menüyle 6'lı dizilim 1440'ta bile kartı ~170 px'e
  indirip değeri kesiyordu), altında 3'lü · 7+ → 4'lü. `app.js`: sayaç yalnız SAF sayı metnini sayar (`.stat-num` + eski düz
  `.stat-value`; içinde birim/öğe olan değere dokunmaz — eskiden "1.234 t" birimi siliniyordu) ve **`kpiSigdir()`** sığmayan
  değerin yazısını en az 13 px'e kadar küçültür (resize'da yeniden; `window.ERN_KPI_SIGDIR`). Doğrulama: 12 panel ×
  1920/1366/955/390 → kesilen değer 0, eşitsiz satır 0, JS/PHP uyarısı 0; "14.664.438 TL" gibi uzun değerler 1200–1920'de sığıyor.
  **Panel başına düzeltilen/eklenen veri**: beton — ⚠⚠ **"Kantar Farkı (bu ay) 10.320.940 kg" YANLIŞTI**: `SUM(ABS(kantar_farki))`
  tek tarafı boş/0 olan ya da Excel'den biri ton ("30.000" → 30) biri kg okunmuş satırlarda tartımın tamamını fark sayıyordu;
  artık yalnız İKİ net de dolu irsaliyelerde `yıldızlar − tedarikçi` İŞARETLİ toplam + ort. kg/irsaliye, iki net arasında 2 kattan
  fazla fark olan satır "birim şüpheli" sayılıp toplama girmez · trend rozeti alt satıra alındı (kartın sağında "↓ 3" diye
  kesiliyordu) · hızlı işlemlerde 6. yuva boş kalmasın diye "Toplu Yükleme" + sütun sayısı düğme sayısından. demir — "Kalan
  Sipariş … gelen 0,00 t": sipariş↔sevkiyat eşleşmesi `UPPER(TRIM(ifs_siparis_no))` ile, kalan SİPARİŞ BAŞINA (fazla gelen başka
  siparişin kalanını kapatmaz); hiçbir sipariş bağlı değilse kart kırmızı uyarı + "N sevkiyatta IFS no boş" der · kantar farkı
  2 ondalık + "x/y kalem tartıldı". seramik — ikonsuz kartlar; bu ay giriş/çıkış, stokta çeşit. depo — anlamsız "Kategori: 3"
  yerine bu ay giriş / bu ay çıkış / hurda, kategori kırılımı. akaryakıt — dönem tüketimi (önceki döneme göre trend) / dönem
  geleni / ort. Lt/ay / bu dönem yakıt alan araç. IT — boş görünen "Toplam Cihaz" ikonu ve taşan alt yazılar.
- **`.claude/skills/run-beton-takip-sistemi/`** — ajan için ÇALIŞTIRMA becerisi: `up.sh <komut>` (MariaDB + php -S +
  10 DB kurulumu + `seed.sql`, çıkışta config.php ve bu çalıştırmanın `backups/auto_*` dosyalarını temizler) ·
  `router.php` (yönetici oturumu, CSRF `tok`, `X-Rol` başlığı) · `shot.mjs` (Playwright: `ERN_GENISLIK`, `ERN_TAM=0`,
  `ERN_EVAL`; jsdelivr'i `npm pack` önbelleğinden verir). Tasarım/yerleşim işinde önce bununla ekran görüntüsü alın.
  ⚠ **`.claude/` canlıya GİTMEZ**: `deploy2.php` `dp_sunucuda_tutulmaz` `.claude/` önekini yazmaz/siler (router.php her
  isteğe yönetici oturumu verir); router.php ayrıca `PHP_SAPI !== 'cli-server'` ise 404 ile çıkar (ikinci kilit).
- **`footer.php`** — footer, mobil bottom-nav, `ai_chat_widget.php`, app.js, service worker.
- **`ai_call.php`** — `ai_call($system,$parts,$maxTokens)` → Claude/Gemini/OpenRouter.
- **`config.example.php`** — sadece DB_HOST/NAME/USER/PASS şablonu. Gerçek `config.php` git-ignored.
  Ek sabitler: `SESSION_LIFETIME`, `DEMIR_DB_NAME`, `AI_PROVIDER`, `CLAUDE_API_KEY` vb.

---

## 4. Beton Modülü (kök dizin)

- ⭐ **ONAY AKIŞI KALDIRILDI (2026-10-26, kullanıcı: "beton sisteminde onay olmasın kaldıralım")** — eskiden irsaliye
  `beklemede` → saha onayı (`saha_onaylandi`) → teknik ofis onayı (`onaylandi`) adımlarından geçiyordu. Artık
  **kaydedildiği anda geçerlidir** (`durum='onaylandi'`). Kod SİLİNMEDİ, anahtara bağlandı:
  **`beton_onay_aktif()`** (auth.php) = `defined('BETON_ONAY') && BETON_ONAY` — geri açmak için `config.php`'ye
  `define('BETON_ONAY', true);`. Kapalıyken: `can_approve_saha/teknik()` **false** döner (onay düğmeleri, toplu
  onay, dashboard "onay bekliyor" kartları, formdaki onay paneli kendiliğinden kalkar) · form / toplu giriş /
  faturadan açılan taslak `onaylandi` yazar · liste ekranında **Durum sütunu yok**, durum süzgeci yalnız
  "Reddedilenler" · Excel'de saha/teknik onay tarihi sütunları yok, Durum yalnız reddedilende dolu.
  • **`beton_onay_gocu($pdo)`** (functions.php; index · irsaliyeler · irsaliye_form · toplu_irsaliye · import ·
  api/hizli_kaydet başında): kolon VARSAYILANINI `'onaylandi'` yapar (`ALTER COLUMN … SET DEFAULT` — durum
  yazmayan ekleme yolları [hızlı tarama, Excel aktarımı] de böylece geçerli kayıt açar) ve `beklemede` /
  `saha_onaylandi` kayıtları `onaylandi`ya çeker (oturum başına bir tarama, `audit_log`'a tek özet satırı).
  **Toplamlar DEĞİŞMEZ** — raporlar zaten `durum<>'reddedildi'` sayıyordu. ⚠ Anahtar sonradan açılırsa varsayılan
  `'onaylandi'` KALIR (geri alınmaz); form/toplu giriş yine `beklemede` yazar.
  • **Reddedilmiş eski kayıtlar korunur** (toplamlara girmez): listede irsaliye no yanında kırmızı **Reddedildi**
  rozeti, formda kırmızı bant + **"Reddi kaldır ve kaydet"** (`onay_aksiyonu=red_kaldir` → `onaylandi`,
  `red_neden` NULL, audit_log). Reddetme işlemi artık yok.
  • **Düzenleme yetkisi** (`can_edit_irsaliye`, durum kilidi yok): admin / teknik_ofis_admin / teknik_ofis /
  matriste `duzenle` → her kayıt · saha_sefi → yalnız **kendi girdiği** (`created_by`) kayıt. Matrisli
  "yalnız giriş" kullanıcısı düzenleme formunu zaten açamaz (`sayfa_islemi` → duzenle).
  `[FATURADAN]` taslak etiketi ve TASLAK rozeti aynen durur (yalnız "onaylanamaz" ibareleri kalktı).
  Test (scratchpad `bt/`, **gerçek MariaDB 10.11** + kurulum.php şeması, `kos.php` sayfa koşucusu): göç 3 kaydı
  çevirdi, reddedilen dokunulmadı, varsayılan `onaylandi`, ikinci çalıştırmada audit 1 satır kaldı · durum
  yazmayan INSERT → onaylandi · liste/form/dashboard/Excel uyarısız, onay öğeleri yok · red kaldırma ·
  yetki matrisi 5 kullanıcı × 3 kayıt · **`BETON_ONAY=1` ile eski akış birebir** (beklemede kalıyor, paneller ve
  kartlar geri geliyor). `kurulum.php` de sonunda `beton_onay_gocu()` çağırır (sıfır kurulumda varsayılan baştan `onaylandi`).
  • **`kurulum.php` BOŞ VERİTABANINDA YARIDA KALIYORDU (2026-10-29 düzeltildi)**: `includes/functions.php` +
  `auth.php` yalnız `users` doluyken (admin kapısı için) yükleniyordu; ilk kurulumda 280. satırdaki
  `modul_erisim_semasi()` "undefined function" ile patlıyor, admin seed'i hiç yazılmıyordu. İki dosya artık
  KOŞULSUZ yüklenir (auth.php oturumsuz yüklemede yönlendirmez), `require_auth(['admin'])` yine yalnız kurulu
  sistemde çalışır. Doğrulandı (MariaDB): boş DB → kurulum tamam, 2 admin seed, 21 tablo · kurulu sistemde
  oturumsuz → giriş sayfasına yönlenir · admin ile tekrar → idempotent · saha şefi → "Yetkisiz Erişim".
- **`index.php`** — Dashboard; admin girişinde günlük otomatik yedek (`backups/`, gzip, 30 gün). **Fatura & belge aksiyon kartları** (işlenen fatura/bağlı irsaliye/faturasız irsaliye/eksik sayısı → fatura_eslestir; bekleyen belge sayısı → belge_dagit; tablolar yoksa gizli; eksik varsa kart ?eksik=1 paneline gider). **Proje → Parsel → Blok → Kot hiyerarşi akordeonu** (dökülen m³, etkin proje `COALESCE(i.proje_id, par.proje_id)`; proje filtresine saygılı).
- **`irsaliyeler.php`** — Alış/İade/Tüm liste. Filtreler, toplu saha/teknik onay, **toplu güncelleme** (`toplu_islem=guncelle`: Proje→Parsel→Blok→Kot kademeli modal + Açıklama; yalnız doldurulan alanlar değişir, `can_edit()`), **whitelist sıralama**
  (sütun başlığına tıkla), CSV/XLSX export.
- **`irsaliye_form.php` / `irsaliye_detay.php`** — ekle/düzenle (durum bazlı yetki) / detay + **belge yükleme**: tür seçimli (Fotoğraf/Kantar Fişi/Fatura/İrsaliye/Diğer); kantar/fatura/irsaliye seçilirse **AI okur**, okunan alanlar belge kartında gösterilir (düşük güvende uyarı) ve "İrsaliyeye yaz" ile boş kantar alanlarına aktarılır. Bağlı fatura kartı (`irsaliyeler.fatura_id`) + "Aynı Faturadakiler" bağlantısı. Aynı dosya birden çok irsaliyeye bağlıysa diskten yalnız son bağ koptuğunda silinir.
- **`toplu_irsaliye.php`** — **toplu irsaliye girişi** (`can_edit()`): ortak bilgiler (tarih/tedarikçi/beton/pompa/kıvam/
  Proje→Parsel→Blok→Kot kademeli/imalat/firma/açıklama) bir kez seçilir, altta dinamik satırlarla İrsaliye No + m³ +
  plaka + kantar; Enter yeni satır açar, canlı satır/m³ özeti. Mükerrer fat_irs_norm ile atlanır; `[FATURADAN]` taslağına
  denk gelen satır taslağı GÜNCELLER (fatura bağı korunur). Durum: admin/teknik_ofis_admin → onaylandi, diğerleri beklemede.
  Menü: İrsaliyeler → Toplu Giriş.
- **`hizli_tarama.php`** (~2900 satır) — **QR+DataMatrix+OCR+AI tarama motoru** (§7). Toplu irsaliye tarama.
- **`raporlar.php`** — Chart.js + ExcelJS (formatlı xlsx) + jsPDF/AutoTable (PDF). `can_view_reports()`.
  **Proje bazlı özet** (U030/U031/U039): etkin proje = `COALESCE(i.proje_id, par.proje_id)` (parsel→proje bağı ile geçmiş kayıtları da kapsar); doughnut grafik + tablo + Excel "Tedarikçi & Beton" sayfasında PROJE bölümü.
- **`zayiat_takip.php`** — **Beton Zayiat Takibi** (`can_view_reports()`): Zayiat = Dökülen (alış−iade, reddedilen hariç) − Teorik Metraj. Teorik metraj **3 seviyede** girilir (kot/blok/imalat kalemi; modal, kademeli seçim), satır bazında **limit %** (varsayılan 5, fore kazık 15 — kalem adında FORE geçerse otomatik önerilir). Sekmeli görünüm + KPI + teorik-vs-dökülen bar grafik + satıra tıklayınca irsaliye popup (irsaliyeye geçişli). **Proje bazında zayiat özeti** (tabloların üstünde): parsel→proje bağıyla tanımlı metraj satırları projeye toplanır (teorik/dökülen/zayiat/oran/limit aşımı) + proje bazlı teorik-vs-dökülen grafik. Tablo `beton_metraj` (runtime + kurulum). Durum: LİMİT AŞIMI (kırmızı) / Yaklaşıyor (>%80 limit) / Devam ediyor (dökülen<teorik) / Normal. |
- **`belge_dagit.php`** (`admin`/`teknik_ofis_admin`/`teknik_ofis`/`saha_sefi`, "Belge Oku & Dağıt" menüsü) — **toplu belge okuma + otomatik irsaliye bağlama**: kantar fişi/fatura/irsaliye görselleri çoklu yüklenir (100+ dosya desteklenir: >12 dosyalık seçim tarayıcıda **6'şarlı partilere** bölünüp AJAX ile sırayla gönderilir — PHP `max_file_uploads`≈20 sınırı ve zaman aşımı böyle aşılır; sonuçlar `$_SESSION[blg_sonuclar]`'da birikir, `?rapor=1` tek rapor gösterir) → `includes/belge.php` `blg_ai_oku()` ile AI okur (fiş no, irsaliye no, plaka, tarih, tartımlar, net kg, saatler) → `blg_irsaliye_bul()` **irsaliye no (normalize) → plaka+tarih → plaka** sırasıyla ilgili irsaliyeyi bulur → belge o irsaliyenin klasörüne taşınıp `irsaliye_fotolar`'a `tur='kantar'` olarak eklenir. Kantar değerleri **yalnız boş alanlara** yazılır (`blg_kantar_uygula`, elle girilen veri ezilmez; kantar_farki yeniden hesaplanır). **Mükerrer önleme** `blg_mukerrer()`: (1) belge kimliği — fiş no/irsaliye no/fatura no, biçim farkı normalize edilir, (2) dosya içeriği md5 (aynı baytlar aynı belgedir; önce boyut karşılaştırılır), (3) kimlik taşıyan türlerde dosya adı — fotoğraflarda ad karşılaştırması YAPILMAZ (telefonlar farklı fotoğraflara IMG_0001.jpg der). **Toplu Belge Kontrolü** (`belge_kontrol`): 100+ belge seçilir, AI HARCAMADAN dosya içeriği (boyut→md5) kayıtlı belgelerle karşılaştırılır → yeşil 'zaten ekli' (bağlı irsaliye linkiyle) / kırmızı 'sistemde yok' raporu (15'erli parti, `?kontrol=1`); raporun altındaki **'OKU ve DAĞIT'** butonu AI'ya yalnız eksikleri gönderir (`belge_isle`, 3'erli parti → `?rapor=1`). Ortak işleme çekirdeği `bd_isle()`. Eşleşmeyen belge kaybolmaz: `uploads/belge_bekleyen/` altında **süresiz** bekler (yanında `.json` not dosyası: ad/tür/okunan), sayfadaki **Bekleyen Belgeler** listesinden aday irsaliyeye bağlanır / AI ile yeniden okutulur / elle silinir. Dashboard fatura kartındaki eksik sayısı `fatura_eslestir.php?eksik=1`e götürür — `faturalar.eksik_liste` (JSON, runtime kolon) eksik irsaliye NUMARALARINI saklar ve panelde rozet olarak listelenir.
- **`fatura_eslestir.php`** (`can_view_reports()`, "Fatura Eşleştirme" menüsü) — **Fatura ↔ İrsaliye mutabakatı**: tedarikçi e-Faturası (PDF/JPG) yüklenir veya metni yapıştırılır → `includes/fatura.php` fatura no/tarih/ETTN/brüt+ödenecek tutar/m³ ve **irsaliye listesini** çıkarır, numaraları **normalize edip** (`ANM2026-4710` ↔ `ANM2026000004710` — düz karşılaştırma HİÇ eşleşme bulmaz) sistemdeki irsaliyelerle eşleştirir. Eşleşen/eksik listesi + m³ farkı KPI'ı. **Mükerrer önleme**: `fat_mevcut()` faturayı **no VEYA ETTN** ile arar (ETTN faturanın değişmez kimliği — no farklı yazılsa da yakalar) ve "zaten işlenmiş" uyarısında **bağlı irsaliye listesini** tablo olarak gösterir (`fat_bagli_irsaliyeler`; her satır 'şimdiki faturada ✓ var / ✗ yok — bağ kopacak' işaretli, m³ toplamı ile) + "<n> yeni bağ / <n> zaten var" ya da hiç değişiklik yoksa "tekrar kaydetmene gerek yok"; kaydetme UPDATE olur, yeni kayıt açılmaz. **Toplu Fatura Kontrolü**: 100 fatura dosyası seçilir (KAYDEDİLMEZ), numara dosya adından → PDF içeriğinden çıkarılıp kayıtlı faturalarla no/ETTN normalize karşılaştırılır; yeşil işlenmiş / kırmızı işlenmemiş raporu + kopyalanabilir işlenmemiş listesi (15'erli parti AJAX, sonuç `$_SESSION[fat_kontrol]` → `?kontrol=1`). İşlenmemiş dosyalar `uploads/fatura_kontrol_bekleyen/`e alınır ve rapordaki **"ÇÖZÜMLE ve KAYDET"** butonu tam otomatik işler (`action=fatura_isle`, 2'şerli parti: metin çıkar → tedarikçi VKN/unvandan bul-yoksa oluştur → normalize eşleştir → fat_kaydet + belge ekleme; sonuç `?islem=1` işlem raporu, bekleyenler 2 günde temizlenir). ⭐ **2026-11-10 (kullanıcı: "toplu fatura kontrolünde eksik faturada sadece tek irsaliye kaydediyor, faturadaki tüm irsaliyeleri taslak olarak kaydetsin")**: eskiden bu akış TASLAK AÇMIYORDU — yalnız sistemde bulunan irsaliye bağlanıyor, gerisi "eksik" kalıyordu. Artık "Çözümle ve Kaydet"in yanında **"Faturadaki TÜM irsaliyeler kayda geçsin"** kutusu (VARSAYILAN AÇIK, `taslak=1`): eksikler `[FATURADAN]` taslak olarak açılıp faturaya bağlanır. Ortak çekirdek **`fat_taslak_ac()`** (`includes/fatura.php`; tekil kayıt da buna devreder): numaralar önce `fat_eslestir` ile yeniden aranır — gerçek kayıt YA DA önceden açılmış taslak varsa YENİ KAYIT AÇILMAZ, yalnız bağlanır; tedarikçisiz faturada taslak açılmaz (raporda uyarı). ⚠ **Başka bir faturaya ZATEN bağlı irsaliye toplu akışta TAŞINMAZ** (`fat_baskaya_bagli`; eskiden `fat_kaydet` bağı sessizce yeni faturaya geçiriyordu — çift faturalandırma şüphesi), raporda "N irsaliye başka faturada — bağlanmadı" + fatura notuna yazılır. Raporda **"Taslak açılan"** sütunu. **Önceden işlenmiş eksikli faturalar** için `?eksik=1` panelinde fatura başına **"Taslak olarak aç ve bağla"** + üstte **"N faturanın eksiklerini taslak olarak aç"** (`action=eksik_taslak`, `fatura_id` | `hepsi`): saklı `eksik_liste`'den çalışır (dosya yeniden okunmaz, AI yok), mevcut bağlara DOKUNMAZ (yalnız `fatura_id` boş ya da aynı faturadaki kayıt bağlanır), `irsaliye_adet` yeniden sayılır, eksik sıfırlanır, fatura dosyası yeni bağlanan irsaliyelerin belgelerine eklenir, `audit_log`'lu. Test (MariaDB `bt/` + soffice ile üretilmiş 4 irsaliyeli fatura PDF'i): 1 gerçek + 1 eski taslak + 2 yok → 4 bağlı, 2 yeni taslak, eski taslak yeniden kullanıldı · kutu kapalı → eski davranış (1 bağlı, 2 eksik) · panelden taslak aç → 3 bağlı, eksik 0, 2. çalıştırmada 0 yeni · başka faturadaki irsaliye taşınmadı · sayfalar uyarısız, inline JS temiz. **ÇİFT FATURALAMA + KONTROLDE İÇERİK DOĞRULAMA (2026-11-10, demirdeki "55 dosya / 50 fatura" sorusunun beton karşılığı)**: (1) Yeni kolon **`faturalar.irsaliye_liste`** (faturada OKUNAN irsaliyelerin tamamı, JSON; `fat_semasi_kur` runtime ALTER) — bağ tek yönlü (`irsaliyeler.fatura_id`) olduğundan aynı irsaliye ikinci faturada geçince iz kalmıyordu. `fat_kaydet` `$fatura['irsaliye_liste']`'yi yazar (güncellemede `COALESCE` — boş gelirse eskisi korunur); tekil kayıt gizli alanla, `fatura_isle` `$veri['irsaliyeler']` ile geçirir. (2) **`fat_cift_kontrol($pdo)`** (`includes/fatura.php`, TÜM faturalar — listenin LIMIT 100'ünden bağımsız): KESİN = aynı irsaliye iki farklı faturada (irsaliye_liste ∪ bağlı irsaliyeler ∪ eksik_liste ∪ eski toplu işlemelerin notundaki "bağlanmayan: X → Y"), ŞÜPHE = aynı tedarikçi + tarih + tutar. Kayıtlı Faturalar üstünde kırmızı/sarı bant + satırda "çift irsaliye" / "aynı tutar" rozeti, temizse yeşil satır. (3) **Toplu kontrol**: dosya adındaki numara kayıtlı fatura değilse (irsaliye adlı dosya) PDF içeriğinden fatura no/ETTN okunur — kayıtlı fatura artık "işlenmemiş" görünmez; satırlara `id` eklendi → aynı faturaya düşen dosyalar "N farklı fatura · M tekrar dosya" + "tekrar: <dosya>"; sistemde olmayan faturanın irsaliyeleri başka faturaya bağlıysa `uyari` + "N çift faturalama şüphesi" rozeti. ⚠ `$t0` her dosyada sıfırlanır (önceki dosyanın metni sızmasın). Test (MariaDB `bt/` + `srv.php` php -S + curl multipart, soffice PDF): irsaliye adlı dosya → işlenmiş (PDF içeriği) · aynı fatura iki dosya → 1 farklı + 1 tekrar · bağlı irsaliyeli yeni fatura → işlenmemiş + uyarı · ÇÖZÜMLE ve KAYDET → irsaliye_liste yazıldı, bant iki faturayı gösterdi, notlardan eski çift de yakalandı. **"233 FATURA VAR, 100 GÖRÜNÜYOR" → TÜMÜ + SÜZGEÇLER (2026-11-10, kullanıcı: "tüm faturaları görmek istiyorum, firma/tarih arası filtreleme")**: Kayıtlı Faturalar sorgusu aramasızken `LIMIT 100` ile kesiliyor, rozet de yalnız o 100 satırdan toplanıyordu. (Ara çözüm 100'erli sayfalama oldu, aynı gün kaldırıldı.) Artık **TÜM faturalar** tek sorguda okunur ve süzgeç çubuğu (kart başlığının altında, `#kayitli-faturalar` çapası): **Tedarikçi** (yalnız faturası olanlar, adetli) · **Tarih başlangıç/bitiş** (`fat_tarih_norm`; bozuk değer yok sayılır) · **Tür** · **Durum** (`$FAT_DURUM`: eksik irsaliyeli · irsaliyesi tam · taslak irsaliyeli [`irs_taslak_mi`] · hiç irsaliye bağlı değil · çift faturalama şüpheli [`$cift['fid']`]) · **Ara**. Süzgeçler PHP'de uygulanır; rozet SÜZÜLEN kümenin toplamı ("N / toplam fatura"), çift faturalama kontrolü süzgeçten BAĞIMSIZ (tümü). Listeden yapılan işlemler (m³ düzelt · tür değiştir · sil) **`fat_liste_geri()`** ile süzgeç korunarak döner (HTTP_REFERER'den yalnız beyaz listeli anahtarlar; her zaman bu sayfaya). Test (MariaDB `bt/`): tedarikçi · tedarikçi+tarih · tarih aralığı · 5 durum · tür · arama · bozuk değer → doğru kümeler ve toplamlar. **ETTN ÇAKIŞMASI — "KONTROL İŞLENMEMİŞ DİYOR, KAYDET ZATEN KAYITLI DİYOR" (2026-11-10, AND2026000000493)**: toplu kontrol dosya adındaki NUMARAYLA arar (metinsiz/taranmış PDF'te içeriğe bakamaz), `fatura_isle` ise içeriği okuyup `fat_mevcut` ile no VEYA **ETTN** ile arar → aynı ETTN başka numarayla kayıtlıysa kontrol hep "işlenmemiş", kaydet hep "zaten" der (döngü). Artık `fatura_isle` "zaten" sonucunda eşleşen kaydı (`kayit`: id/no/tarih/tutar/tedarikçi/alan) taşır; **ETTN ile eşleşti ve numara farklıysa** (`cakisma`) dosya SİLİNMEZ (bekleme klasöründe kalır) ve işlem raporunda sarı bant: PDF ↔ sistemdeki kayıt (no · tarih · tutar) yan yana + iki karar: **`ettn_no_duzelt`** ("aynı fatura" — kaydın `fatura_no`'su PDF'tekine çevrilir, aynı faturaya bağlı irsaliyelerde eski no da düzelir; başka faturada kullanılan numaraya çevirme REDDEDİLİR; bekleyen dosya silinir) · **`ettn_ayir`** ("farklı fatura" — eski kaydın ETTN'i NULL yapılır, `$_POST` `fatura_isle` + `_yonlendir` ile yeniden kurulup dosya yeni fatura olarak işlenir, sonra `?islem=1`). İkisi de `can_edit()` + `audit_log`. "kaydı aç" bağlantısı artık EŞLEŞEN kaydın numarasına gider (eskiden dosyadaki numarayı arayıp boş liste açıyordu). Toplu kontrol de metinli PDF'te ETTN ile numarası farklı kayda düştüğünde kaynak sütununa "⚠ PDF'teki no X, kayıtta farklı numara" yazar. Test (MariaDB `bt/tst_ettn.sh` — mysqld + php -S aynı betikte, çünkü oturum arka plan süreçlerini öldürüyor): çakışma bandı + 2 form · kontrol notu · ayrı kaydet → eski ETTN NULL, yeni kayıt + audit 2 satır · numara düzelt → no değişti, dosya silindi · çakışan numara reddedildi. **"KONTROL İŞLENMEMİŞ DİYOR AMA HANGİ DOSYA?" — DOSYA ADI + DOSYA İÇERİĞİ (2026-11-10, beton + demir)**: (1) İşlem raporunun (`?islem=1`) ilk sütunu artık **Dosya** = kullanıcının BİLGİSAYARINDAKİ dosya adı (kontrol `data-dosyalar` artık `[{d:bekleyen, a:orijinal ad}]` taşır, JS `dosya[]` + `ad[]` gönderir, `fatura_isle` her satıra `ad` yazar; ETTN "ayrı kaydet" akışı adı gizli `dosya_adi` ile taşır). (2) Kontrol eşleşme sırası: dosya adındaki no → ETTN → **irsaliye no dizini** (beton: `irsaliye_liste` + `eksik_liste` + bağlı `irsaliyeler`) → PDF içeriği → **dosya içeriği** `fat_ayni_dosya($kayitlar, $kok, $dosya)` (`includes/fatura.php`: kayıtlı faturaların `dosya_url` dosyalarıyla önce boyut sonra md5; `..` içeren URL atlanır) — taranmış (metinsiz) PDF anlamsız adla yüklense de "işlenmiş · dosya içeriği" olur. (3) Numarası okunamayan dosya da bekleme klasörüne alınır ve **ÇÖZÜMLE ve KAYDET'e girer** (rozet "✗ numara okunamadı"; AI içeriği okur). Test (MariaDB + php -S): `scan_01.pdf` bayt-aynı → BFA…1525 işlenmiş (dosya içeriği) · metinsiz bilinmeyen dosya → işlenebilir listede orijinal adıyla · ETTN'i kayıtlı numarası farklı dosyada not çıkıyor. **"232 DOSYA SEÇTİM, 202 DOSYA İNCELENDİ" — SESSİZ PARTİ KAYBI (2026-11-10, beton + demir)**: toplu kontrol 15'erli partilerle gidiyordu ve bir parti HATA verirse (sunucu boyut sınırı / zaman aşımı / 502) JS `catch`'te yalnız sayaç artırıp o 15 dosyayı RAPORDAN DÜŞÜRÜYORDU (232 − 202 = 30 = tam 2 parti). Yeni ortak bileşen **`assets/js/toplu_kontrol.js`** (`ERN_TOPLU_KONTROL.kur({form,url,sinir})`, iki sayfa da kullanır, artık TÜM seçimler — 15'ten azı da — bu yoldan gider): (1) partiler ADET + **BOYUT** sınırıyla kurulur — sınırlar sayfaya **`fat_yukleme_sinir()`** (`includes/fatura.php`: post_max_size'ın %80'i en çok 8 MB · upload_max_filesize · max_file_uploads−1 en çok 15) ile gelir; tek başına sınırı aşan dosya hiç gönderilmez, rapora yazılır; (2) düşen parti **dosya dosya yeniden denenir** (sorunlu dosya diğerlerini götürmez); (3) yine de gidemeyen dosya HTTP koduna göre sebebiyle (413 boyut · 419 post_max_size/oturum · 502/504 zaman aşımı · ağ) **`kontrol_hata`** ucuyla rapora `durum=hata` satırı olarak eklenir; sunucu daha az dosya aldıysa (max_file_uploads) sondakiler adıyla eklenir, işlenenler yeniden gönderilmez (ikilenmesin). (4) Başta **`kontrol_basla`** eski yarım raporu temizler ve SEÇİLEN sayıyı saklar (`fat_kontrol_uc($anahtar)` — iki uç tek yardımcıda). Rapor başlığında **"N seçildi"** rozeti (tutmazsa kırmızı + bant), **"N gönderilemedi / hata"** rozeti + sarı bant, hata satırları koyu (`table-dark`) ve sebep metni sarılır. Sunucuda her dosya kendi **try/catch(Throwable)**'ında — tek dosyanın istisnası partiyi öldürmez, "kontrol edilemedi — <hata>" satırı olur. Test (Playwright + php -S `bt/srv2.php` [içinde BOZUK adlı dosya olan isteğe 502 döner] + upload_max_filesize=2M, 40 dosya: 38 normal + 1 bozuk + 1 3 MB): iki sayfada da rapor 40 dosya = 40 seçildi; 3 MB dosya "tek dosya sınırı", BOZUK "sunucu zamanında cevap vermedi (HTTP 502)" satırı; bozuk dosyanın partisindeki diğerleri tek tek gidip işlendi, JS hatası yok. **DOSYA ADI ↔ İÇERİK + İÇERİĞİ AYNI DOSYALAR (2026-11-10, beton + demir, kullanıcı: "dosyanın birinin adı aynı ama içeriği farklı imiş")**: kontrol dosya ADINDAKİ fatura no kayıtlıysa doğrudan "işlenmiş" diyordu — dosya yanlış adlandırılmışsa (adı A, içinde B faturası) sistemde OLMAYAN B gizleniyordu. Artık adıyla bulunan dosya da PDF metniyle doğrulanır (`fat_metinden_cikar` / `dfat_cikar`): içerikteki no farklıysa **içerik esas** alınır (B kayıtlıysa ona bağlanır, değilse işlenmemiş), satıra `ad_uyusmaz` ("Dosya adı A ama içindeki fatura B — dosya yanlış adlandırılmış") yazılır, aynıysa kaynak "dosya adı · PDF ile doğrulandı". Ayrıca her dosyanın **md5**'i satıra yazılır; rapor adı farklı ama içeriği BAYT BAYT aynı dosyaları "içerik aynı: <ilk dosya>" rozetiyle işaretler ve **ÇÖZÜMLE ve KAYDET'e almaz** (aynı belge iki kez işlenmesin). Başlıkta "N dosya içerik olarak aynı" · "N dosyanın adı içeriğiyle uyuşmuyor" rozetleri. (md5 satırlara döngü başında bir önceki dosyanın satırlarına yazılarak eklenir — gövdedeki `continue`'lar atlatmasın.) Test (Playwright, `bt/tst_tk2.sh`): beton BFA…1525 adlı dosya içinde SKF…778 → uyuşmazlık + içerik kaydına bağlandı, kopyası "içerik aynı" · demir CKE…5137 adlı dosyada KRD…19728 → aynı; doğru adlı kopya "PDF ile doğrulandı". **ÇOK SAYFALI / TARANMIŞ TOPLU FATURA DOSYASI (2026-11-10, beton + demir, kullanıcı: "10.10.2026 Safi Beton Faturalar.pdf — her sayfayı ayırmak gerekecek")**: muhasebeden gelen imzalı ("Uygundur") faturalar TARANMIŞ (metinsiz) ve TEK PDF'te birden çok fatura (her sayfa ayrı fatura: SGB…0088 + BFA…1416). Sunucu bir dosyayı tek fatura sayar ve metinsiz PDF'te numara bulamaz. Çözüm tamamen tarayıcıda, `assets/js/toplu_kontrol.js` `hazirla()`: her PDF pdf.js ile açılır, her sayfanın kimliği çıkarılır — metin katmanı varsa "Fatura No: …", yoksa **GİB e-fatura KAREKODU** (pdf.js render + jsQR; önce sağ üst bölge ölçek 3, sonra yarım/tam sayfa, ölçek 2) → sayfalar **gruplanır**: ⚠ yalnız FARKLI numaralı sayfada yeni fatura başlar, numarasız ya da aynı numaralı sayfa ÖNCEKİNİN DEVAMI sayılır (uzun irsaliye listeli tek fatura 2 sayfa sürebilir — bölünmez) → 2+ grup varsa **pdf-lib** ile her grup ayrı dosya olur ("<ad> (sayfa 1 - 2 sayfadan).pdf"). Karekod içeriği dosyayla birlikte **`ipucu[]`** olarak gider; sunucu (`fat_qr_coz`) karekodu dosya adından da güçlü sayar (kaynak "karekod"; adla çelişirse `ad_uyusmaz`), satıra `q` olarak saklar → "Çözümle ve Kaydet" `qr[]` ile geri yollar ve `fat_qr_birlestir` AI okumasının no/tarih/ETTN/tutar/VKN'sini karekodla düzeltir; AI yazıyı okuyamazsa hata "karekoddan X okundu ama irsaliye listesi okunamadı" der. Kütüphaneler GEREKİNCE yüklenir (jsdelivr: pdfjs-dist 3.11.174 · jsqr 1.4.0 · pdf-lib 1.17.1). Rapor: "N dosya → M sayfa" rozeti. Test (Playwright, CDN istekleri npm paketlerine yönlendirildi, `bt/tst_tk3.sh`): kullanıcının gerçek PDF'i → 2 dosya, iki karekod da okundu (SGB2026000000088 · BFA2026000001416), BFA kayıtlıyken "işlenmiş · karekod" · metinli iki faturalı PDF bölündü · metinli tek faturanın 2. sayfası (numarasız) BÖLÜNMEDİ. Kayıtlı Faturalar listesinde **fatura arama** (`fatura_ara`: no/ETTN/tedarikçi/bağlı+eksik irsaliye no — normalize + rakam-parçası eşleşmeli, aramada LIMIT kalkar) ve bağlı sayısına tıklayınca irsaliyeler açılır (fatura m³ ile karşılaştırmalı); `fat_baskaya_bagli()` **başka bir faturaya bağlı irsaliyeleri** kırmızı satır + rozetle gösterir (çift faturalandırma uyarısı, onay diyaloğu). Onayda `faturalar` kaydı + `irsaliyeler.fatura_id` bağı (`fatura_no` taramada ETTN ile dolabildiğinden **yalnız boşsa** doldurulur). **Eksik irsaliyeden taslak oluşturma** (isteğe bağlı kutu): sistemde bulunamayan numaralar fatura tarihi+tedarikçisiyle, 0 m³ ve `[FATURADAN]` açıklama etiketiyle taslak irsaliye olarak açılır, faturaya bağlanır, fatura dosyası belge olarak eklenir (tedarikçi seçili olmalı — `tedarikci_id NOT NULL`). **Taslak onay koruması** (`irs_taslak_mi()` functions.php): `[FATURADAN]` etiketli irsaliyeler toplu onayda atlanır, formdan onayda engellenir (etiket silinerek elle tamamlanabilir); listede/detayda sarı TASLAK rozeti, fatura listesinde Eksik sütununda "N taslak" rozeti. **Karekod (GİB e-Fatura QR)**: faturanın altındaki karekod tarayıcıda okunur (jsQR + pdf.js, `BarcodeDetector` varsa o) ve `fat_qr_coz()` ile çözülür — fatura no/tarih/ETTN/**satıcı VKN**/ödenecek tutar buradan **birebir** gelir, metinle çelişirse karekod esas alınır ve fark uyarı olarak listelenir (`fat_qr_birlestir`). VKN ile tedarikçi otomatik seçilir (`fat_tedarikci_bul`); karekod yoksa **metinden satıcı VKN+unvan** çıkarılır (`satici_vkn/satici_unvan` — SAYIN bloğundaki VKN alıcınındır, diğeri satıcının) ve normalize unvanla da eşleşir (`fat_tedarikci_bul_ad`/`fat_unvan_norm`: "SAFİ BETON ÜRETİM VE TİCARET A.Ş." ↔ "SAFİ BETON"). Hiç eşleşmezse **"tedarikçiyi otomatik oluştur" kutusu** (varsayılan işaretli): kaydetmede tedarikçi unvan+VKN ile açılır, VKN'siz mevcut kayda VKN tamamlanır. ⚠ Karekottaki `vergidahil` tevkifat **düşülmüş** tutardır (kağıttaki brütten farklı), bu yüzden brüt tutar karekottan değil metinden alınır. Karekod içeriği metin kutusuna yapıştırılırsa da otomatik tanınır. PDF okuma sırası: `pdftotext -layout` (varsa) → **AI belge okuma** (`ai_call`, Claude/Gemini; OpenRouter belge desteklemez) → metin yapıştırma. **FATURA TÜRÜ (2026-09-11, kullanıcı isteği)**: her tedarikçi faturası beton teslimi değildir — AND2026000000949 (ANADOLU, 33.600,00 ₺) **pompa kira gideri** olarak kesilmişti; sistem onu beton faturası sayıp listede "0 m³ · 0 bağlı irsaliye" gösteriyor, m³ elle girme kutusu açıyor ve mutabakatta sürekli eksik gibi tutuyordu. Yeni kolon **`faturalar.tur`** (runtime ALTER + CREATE TABLE, varsayılan `beton`) + sabit **`FAT_TUR`** (`beton` Beton (irsaliyeli) · `pompa` Pompa Kirası · `hizmet` Hizmet / Gider → [ad, renk, ikon, açıklama]) + **`FAT_TUR_IRSALIYESIZ`** (pompa+hizmet) · `fat_tur_norm()` · `fat_tur_irsaliyeli()`. **Tür ÖNERİSİ** `fat_tur_sez($metin, $veri)`: faturada irsaliye numarası VARSA tür her zaman `beton` (pompa bedeli beton faturasının bir satırı olabilir); numara YOKSA metinde POMPA/BOOM → pompa, KİRA/NAKLİYE/MOBİLİZASYON/LABORATUVAR… → hizmet, ikisi de yoksa ve m³ de okunmadıysa → hizmet. Çözümleme ekranında öneri **gerekçesiyle birlikte** bant olarak çıkar, Fatura Bilgileri kartına **Fatura Türü** seçici eklendi (JS: irsaliyesiz türde "eksik irsaliyeleri taslak oluştur" kutusu kapanır, irsaliye KPI şeridi solar). **İrsaliyesiz türde** `fat_kaydet` `eksik_adet`/`eksik_liste`'yi SIFIRLAR; listede m³ ve Eksik hücreleri "—" olur (tara/elle m³ kutuları çıkmaz), satır soluk, `eksik_tara` reddeder, `?eksik=1` paneli ve **dashboard'daki "faturada var sistemde yok" sayacı** bu faturaları saymaz (index.php `tur` kolonu yoksa eski davranışa düşer). Listede **Tür sütunu**: rozete tıklayınca tek tıkla tür değişir (`action=tur_degistir`, audit_log'lu; beton'a dönerken "tara" ile eksikler yeniden hesaplanır), başlıkta **tür süzgeci** (`?tur=`) + sayaçlar, m³ toplamı yalnız beton faturalarından. Toplu otomatik işlemede (`fatura_isle`) tür metinden sezilip nota yazılır. **FİYAT FARKI FATURASI KAYDEDİLEMİYORDU (2026-11-04, kullanıcı: "BETON MODÜLÜ BU FATURAYI KAYIT ETMİYOR")** — BFA2026000001525 (SAFİ BETON, "EKİM AYI FİYAT FARKI", 1 Adet, ödenecek 1.918.273,28 ₺): okuma kusursuzdu (no/tarih/ETTN/VKN/tutar), ama **kaydet düğmesi irsaliye sayısı 0 iken `disabled`** çiziliyordu → irsaliyesiz HİÇBİR fatura (fiyat farkı, pompa kirası) kaydedilemiyordu (tür `pompa`/`hizmet` seçilse bile). Düğme artık **her zaman açık** (`#faturaKaydetBtn`, `data-irs`); tür `beton` ve irsaliye 0 ise onay sorulur, başka faturaya bağlı irsaliye uyarısı da aynı JS'te; irsaliyesiz türde etiketten "ve İrsaliyeleri Bağla" düşer. Yeni tür **`fark` — Fiyat Farkı** (`FAT_TUR` + `FAT_TUR_IRSALIYESIZ`); `fat_tur_sez` metinde `FİYAT FARK` görürse (irsaliye yoksa) pompa/hizmetten ÖNCE `fark` önerir. ⚠ `index.php` dashboard sayacındaki tür listesi SQL'de elle yazılı (`IN ('pompa','fark','hizmet')`) — `FAT_TUR_IRSALIYESIZ` değişirse orası da değişmeli. Test (MariaDB `bt/`): çözümle → tür `fark` önerildi, düğme açık, JS temiz · kaydet → `faturalar` 1 satır tur=fark, tedarikçi VKN'siyle açıldı · ikinci kayıt UPDATE (mükerrer yok) · liste ve dashboard rozetleri. **"TEDARİKÇİSİZ FATURA — 21 EKSİK, TASLAK AÇILMIYOR" (2026-11-19, SGA2026000001252, SAFİ BETON, 169 m³, 21 SKB irsaliye)** — pdftotext ile okunan metinde her şey doğru çıkıyordu (VKN 7371227729 → SAFİ BETON); fatura sunucuda **AI ile** okunmuş, AI talimatı satıcıyı istemediğinden ve ayrıştırıcı yalnız `VKN:` etiketini tanıdığından satıcı bulunamamış → fatura **tedarikçisiz** kaydedilmiş, tedarikçisiz faturada taslak açılamadığı için 21 irsaliye hep eksik kalmış. (1) `fat_metinden_cikar`: VKN etiketi `VKN/TCKN` · `Vergi Kimlik No` · `Vergi No` da kabul edilir; ünvan satırı şirket ekinde KESİLİR (sonunda "KARTAL ŞUBESİ" gibi 60 karaktere kadar ek olabilir), baştaki `Satıcı:`/`Unvan:` etiketi atılır; VKN hiç yoksa SAYIN'dan önceki ilk şirket satırı satıcıdır. (2) `fat_ai_oku` talimatı satıcı ve alıcı ünvanı + `VKN: …` satırlarını açıkça ister. (3) ⭐ **`fat_tedarikci_onekten($pdo,$faturaNo,$irsNolar)`**: metinde satıcı yoksa e-belge numarasının HARF ÖNEKİNDEN (SGA… / SKB…) aynı önekle kayıtlı faturaların, sonra irsaliyelerin tedarikçisi önerilir — yalnız kayıtların ≥%80'i AYNI tedarikçideyse (aksi halde tahmin yok). **`fat_tedarikci_coz`** = VKN → ünvan → önek (toplu `fatura_isle` bunu kullanır, oluşturma ancak hepsi boşsa); tekil formda önekten gelen öneri seçili gelir + "satıcı okunamadı — fatura öneki SGA ile kayıtlı N belgeden önerildi" notu + gizli `tedarikci_onek` (select boş bırakılsa da tedarikçisiz kayıt olmaz). (4) **Kayıtlı Faturalar'da onarım**: tedarikçisi boş faturalar için sarı bant (önerilerle) + **"N faturaya ata"** (`action=ted_ata`, `fatura_id=hepsi` — yalnız önekten KESİN bulunanlar) ve satırda tedarikçi seçici (öneri seçili) + "N eksik irsaliyeyi taslak aç" kutusu (varsayılan açık). `ted_ata` yalnız `tedarikci_id IS NULL` satıra yazar (`can_edit()`, audit_log), kutu açıksa aynı istekte `eksik_taslak`'a (`fatura_id=secili` — yalnız sunucu içinden, `$eksikIdler`) devreder ve süzgeç korunarak listeye döner. ⚠ `flash()` aynı türü EZER — atama mesajı `info`, taslak mesajı `success`. Test (MariaDB `bt/tst_sga2.sh`, `tst_sga3.sh`): AI tarzı 3 metin (VKN/TCKN · Satıcı:/Vergi Kimlik No · satıcısız) · tekil formda öneri + gizli alan · satırdan ata → 3 taslak açılıp bağlandı, audit 2 satır · toplu ata önekten · önekte kayıt yok → "bulunamadı" · sahte `secili` isteği reddedildi · 31 eski fatura metni eski↔yeni: beton birebir aynı, yalnız 4 demir metninde ünvan artık okunuyor. **ÇİFT FATURALAMA BANDI FATURA ÇİFTİ BAZINDA (2026-11-19, kullanıcı: "bu nedir tam anlamadım" — bant 44 satırda "MBT… → BFA…1304 BFA…1313" listeliyordu)**: aynı iki faturanın paylaştığı her irsaliye ayrı satır olduğundan tek bir çakışma 44 satıra yayılıyordu. `fat_cift_kontrol` artık **`cift`** döndürür: aynı fatura KÜMESİNİ paylaşan irsaliyeler tek grupta ("A ↔ B: N ortak irsaliye"), grup başına iki faturanın künyesi yan yana (tarih · tedarikçi · tür · tutar · m³ · bağlı irsaliye · "Faturayı aç") + karar ipucu (`ayni_tutar`/`ayni_m3`: ikisi de aynıysa "büyük olasılıkla aynı teslimat iki kez faturalanmış", tutar farklıysa "biri fiyat farkı / düzeltme faturası olabilir") + irsaliye listesi `<details>`'te. ⚠ **İrsaliyesiz türdeki (fark/pompa/hizmet) fatura aynı irsaliyelere ATIF yapabilir** ("Ekim ayı fiyat farkı: şu irsaliyeler") — bu çift faturalama DEĞİLDİR: yalnız beton türündeki faturalar `irs`/`cift`'e girer, atıflar **`ref`** olarak gri bilgi satırında ("X (Fiyat Farkı) N irsaliyeye atıf yapıyor"). Her satırda "Fiyat farkı" düğmesi (`tur_degistir` → `fark`, onaylı, `can_edit()`). ⚠ `fat_tur_sez` irsaliye numarası olan faturayı HER ZAMAN `beton` önerir — irsaliye listeleyen fiyat farkı faturası toplu işlemede beton kaydedilir, türü bu düğmeyle düzeltilir. Test (`bt/tst_cift.sh`): farklı tutarlı çift → "tutarlar farklı", aynı tutar+m³ çift → "AYNI", fark faturası bilgi satırında · düğmeyle türü değişen fatura banttan çıktı · srv uyarısız. ⭐ **GRUBA KARAR: "KONTROL EDİLDİ — KABUL" / "KABUL ETME" (2026-11-26, demirdeki istekle aynı: "beton tarafına da ekleyelim")**: her çift grubunun (ortak irsaliye kartı + aynı gün aynı tutar satırı) yanında **"Kontrol edildi, kabul"** (not sorulur) ve **"Kabul etme"** (gerekçe → mükerrer) düğmeleri (`can_edit()`). Ortak çekirdek `includes/fatura.php`: **`fat_cift_anahtar`** (tür + SIRALI fatura id'leri — gruba yeni fatura katılırsa uyarı geri gelir; demir `dfat_cift_anahtar` buna devreder) · **`fat_cift_karar_semasi`** (tablo **`fatura_cift_karar`**, ana DB, runtime) · **`fat_cift_karar_uygula($cift, $kararlar)`** (`fat_cift_kontrol` sonucuna uygulanır: kabul edilenler `cift`/`tutar`'dan çıkıp **`kabul`** listesine geçer; ⚠ `tutar` grupları artık `['f' => [fid => satır], 'anahtar', 'karar']` biçimindedir; `fid` haritası irs|tutar|red|kabul; `red` = mükerrer grup sayısı). Uç `action=cift_karar` (kabul|red|geri, audit_log, `fat_liste_geri()`). Kabul edilenler altta açılır yeşil listede (kim · ne zaman · not · "Kabulü geri al"), reddedilen grup bantta kalır + "N grup mükerrer işaretli" rozeti; satır rozetleri `mükerrer` / `kontrol ✓` fatura no'nun ALTINDA (`.fat-cift`); "Çift faturalama şüpheli" süzgeci kabul edilenleri saymaz. Test (run becerisi, `seed.sql`'e iki çift grup): kabul → liste + 2 kontrol ✓ · red → 2 mükerrer · süzgeçte yalnız mükerrerler · geri → uyarı · saha_sefi 403 · geçersiz istek yazılmadı · 3. fatura gruba katılınca kabul düştü · audit 3 satır · tablo 1366'da 1022/1022 · inline JS temiz. ⭐ **HER SATIRDA "DOSYADAN YENİDEN OKU" ↻ (2026-11-26, kullanıcı: "demirde olduğu gibi beton modülünde yok, işe çok yarıyor")**: Kayıtlı Faturalar'da dosyası olan HER faturanın işlem hücresinde ↻ düğmesi (`can_edit()`; basınca döner simge) → mevcut `eksik_tara` ucu genelleştirildi: dosya **yalnız `uploads/` altından** okunur (realpath sınırı; eskiden `__DIR__.'/'.dosya_url` doğrudan açılıyordu), okuma kaynağı mesajda yazar (pdftotext/AI), bulunan BOŞTAKİ irsaliyeler bağlanır (başka faturadaki taşınmaz), eksik listesi yenilenir, BOŞ alanlar dolar (m³ · tutar · tarih · ETTN + **tedarikçi** `fat_tedarikci_coz` ile — yeni kart AÇILMAZ), dolu alan ezilmez; irsaliye bulunamazsa `fat_tur_sez` önerisi mesaja yazılır. **İrsaliyesiz türde** (pompa/fark/hizmet) eskiden "irsaliye aranmaz" deyip DURUYORDU — artık yalnız boş alanları doldurur, faturada irsaliye numarası varsa "türünü Beton yapın" uyarısı verir. Dönüş `fat_liste_geri()` (süzgeç korunur). m³ hücresindeki ayrı "tara" düğmesi kaldırıldı (elle m³ kutusu duruyor); işlem düğmeleri `px-1` → tablo 1366/1440/1920'de sığıyor. Test (run becerisi + soffice ile üretilmiş PDF): 2 irsaliye bağlandı + 1 eksik + 5 boş alan doldu · ikinci okuma 0 yeni bağ, belge tekrarı yok · pompa faturası tutar/tarih/ETTN/tedarikçi doldu + uyarı · `../config.php` ve olmayan dosya reddedildi · izleyici 403 · php.log temiz. **"FATURA 170 m³ AMA 0 BAĞLI · 0 EKSİK" — ETİKETSİZ İRSALİYE NUMARALARI (2026-11-26, BFA2026000001611, SAFİ BETON, 18 MBT irsaliye)**: taranmış (metinsiz) PDF sunucuda AI ile okunuyor; faturanın altındaki not alanında 18 irsaliye numarası **etiketsiz** ("MBT2026000013645 MBT2026000013646 …", önünde "İrsaliye No:" yok) yazılı, AI talimatı yalnız "İrsaliye No / İrsaliye Tarihi" istediğinden bu blok atlanmış → fatura gövdesiyle (tutar, 170 m³) kaydedildi ama irsaliye listesi BOŞ. (1) `fat_ai_oku` talimatı artık not/açıklama alanındaki etiketsiz belge numaralarını da tek tek yazdırır. (2) ⭐ **`eksik_tara` ("tara"/"yeniden oku") artık BAĞLAR**: eskiden yalnız eksik sayısını güncelliyordu, sistemde bulunan irsaliyeler faturaya hiç bağlanmıyordu. Artık bulunan ve BOŞTA olan irsaliyeler bağlanır (`fatura_id IS NULL` şartı; fatura dosyası irsaliyenin belgelerine eklenir, `blg_mukerrer` ile tekrar eklenmez), **başka faturaya bağlı olan TAŞINMAZ** (`fat_baskaya_bagli`, mesajda "çift faturalama olabilir"), `irsaliye_adet` yeniden sayılır, `irsaliye_liste` eskisiyle birleşir; numara hiç bulunamazsa "tür Fiyat Farkı/Pompa/Hizmet mi?" mesajı; süzgeç korunarak listeye döner. (3) Kayıtlı Faturalar'da beton faturası hiç irsaliye taşımıyorsa (bağlı 0 + `irsaliye_liste` boş) Eksik sütununda **"irsaliye okunamadı"** rozeti + **"yeniden oku"** düğmesi; toplu "Çözümle ve Kaydet" raporunda da satır uyarısı (`irs_yok`). Test (MariaDB + php -S, metinli kopya PDF): 18 numara okundu → 16 bağlandı, başka faturadaki 1 taşınmadı + uyarı, 1 eksik listeye yazıldı, rozet kalktı · 2. çalıştırma 0 yeni bağ, belge tekrarı yok · eksik panelinde "Taslak olarak aç" · srv günlüğü temiz. Duman testi: scratchpad `bsm/` (SQLite; `bsm/sync.php` repodaki `fatura_eslestir.php` + `includes/fatura.php`'yi kopyalarken MySQL şema kurulumunu no-op yapar → test hep güncel kodu koşar).
  Dosya `uploads/faturalar/Y/m/`. Tablo `faturalar` (runtime `fat_semasi_kur` + kurulum). `irsaliyeler.php?fatura_id=` ile faturanın irsaliyeleri listelenir.
- **`aktivite.php`** (admin, Araçlar menüsü) — **Kullanıcı Aktivite Raporu**, 2 sekme: **Özet** (kullanıcı başına oturum sayısı/toplam süre/ort. oturum/sayfa görüntüleme/son görülme/en çok modül + KPI + retention temizlik) ve **Detay** (kullanıcı+tarih+tür filtreli zaman çizelgesi: sayfa gezinme `kullanici_aktivite` + kayıt değişiklikleri `audit_log` UNION). Her iki sekme **Excel'e aktarılır** (`XlsxWriter`, filtrelere saygılı; süreler dk). İzleme `header.php`→`aktivite_izle()` (functions.php): her render'da `kullanici_oturum` upsert (giriş/son_aktivite/sayfa_sayisi) + `kullanici_aktivite` insert **yalnız sayfa/modül değişince** (yenileme şişirmez); ana DB bağlantısı istek başına **static önbellekli** (`aktivite_pdo`); **olasılıksal otomatik retention** (`aktivite_temizle`, ~%0.25 istek, `AKTIVITE_SAKLAMA_GUN` varsayılan 90). Tablo yoksa runtime oluşur (+ kurulum.php).
- **`veri_kontrol.php`** (admin+teknik_ofis_admin, Araçlar menüsü) — **Veri Kontrol & Mutabakat**: DB özetleri, **mükerrer irsaliye grupları** (UPPER/TRIM normalize) + tümünü/grup bazlı temizlik (en eski kayıt korunur, audit_log), no'suz şüpheli tekrarlar (yalnız liste), **Excel mutabakatı** (toplam farkı + DB'de fazla / Excel'de eksik no listeleri). Dashboard toplamları `durum<>'reddedildi'` filtreli.
- **`import.php` (beton)** — **tüm sayfalar otomatik taranır** (sayfa seçimi yok): başlığı algılanan sayfalar veri sayılır, adında İADE geçen sayfa `tip='iade'`; VERİ/KOT/Kaşe atlanır. Mükerrer kontrolü **fat_irs_norm ile normalize** (SKB2026-12047 ↔ SKB2026000012047 aynı belge). `[FATURADAN]` etiketli taslaklar (fatura_eslestir'den açılmış) mükerrer sayılıp atlanmaz — Excel satırı taslağı **UPDATE eder** (id sabit → fatura bağı + ekler korunur; Excel fatura no boşsa taslağınki ezilmez). Admin için **"tam yenileme"** kutusu: önce TÜM irsaliyeleri siler (transaction + audit_log), sonra aktarır — Excel ile birebir eşitler. **Bağlı ek koruma (tam yenilemede)**: silmeden önce `irsaliye_fotolar` (tur/okunan dahil) ve `irsaliyeler.fatura_id` `irsaliye_no` ile snapshot alınır, import sonrası aynı **normalize** no'lu yeni kayda yeniden bağlanır (dosyalar diskte kalır; eşleşmeyen sayılar raporlanır).
  **"YENİ EXCEL'DE DEĞİŞİKLİK YOKSA ÖNİZLEMEDE KALMASIN" (2026-11-12, kullanıcı)**: dosyadaki tüm satırlar zaten kayıtlıyken sayfa önizlemede "0 / 0 satır aktarılacak" + pasif düğmeyle kalıyordu. Yeni **`importOnAnaliz($pdo,$xlsx,$sheets)`** her veri satırının durumunu **aktarımla AYNI kuralla** çıkarır (`fat_irs_norm` normalize · `[FATURADAN]` taslağı = güncellenecek · aynı dosyada ikinci kez geçen no = tekrar): `yeni · taslak · kayitli · tekrar · hatali`. Yüklemede `yeni + taslak = 0` ise önizleme AÇILMAZ, geçici dosya silinir ve diğer modüllerdeki gibi **"Aktarım Sonucu" kartı** çıkar: "0 kayıt aktarıldı" + okunan / zaten kayıtlı / dosyada tekrar / hatalı rozetleri + `okunan = aktarılan + kayıtlı + tekrar + hatalı` sağlaması + imalat sayfası güncelleme notu + **"Excel ile sistem farklı" listesi** (kayıtlı irsaliyede miktar/tarih farkı — kayıt DEĞİŞTİRİLMEZ, "kaydı aç" bağlantısı) + hatalı satırlar. Yönetici için yükleme formunda **"önizlemeyi yine de aç"** kutusu (`onizle_zorla`; tam yenileme yapılacaksa). ⚠ Önizleme de artık bu analizi kullanır: eskiden UPPER(TRIM()) ile ayrı sorgu yapıyor, taslağı güncelleyecek satırı "Zaten Kayıtlı" diye KİLİTLİYORDU (taslak güncellemesi yalnız tam yenilemede çalışıyordu) — artık "Taslağı günceller" rozetiyle seçili gelir; dosya içi tekrar "Dosyada tekrar" yazar. Test (MariaDB `bt/tst_imp.sh`, gerçek Excel): ilk yükleme 59 hazır → 59 eklendi · aynı dosya → rapor 62 okunan = 0 + 59 + 1 + 2, geçici dosya silindi · miktarı değiştirilmiş kayıt farklı listesinde · taslağa çevrilen kayıt → önizleme açıldı, 1 "Taslağı günceller" · önizleme zorlama çalışıyor · inline JS temiz.
- **`kotlar.php`** — **blok → kot akordeon görünümü** (her blok bir akordeon başlığı: parsel + kot adedi + toplam dökülen m³/irsaliye; açınca o bloğun kot listesi sıra no ile). Kot **detay/kat etiketi** (`kotlar.aciklama`, runtime ALTER + kurulum) + **VERİ sekmesinden kat etiketi doldurma** (kot→KAT haritası; yalnız boş detaylar) + **KOT sekmesinden blok+kot içe aktarma** (`action=kot_yukle`: her sütun=blok, altındaki değerler=kot; hedef parsel seç/yeni ad; blok+kot get-or-create UPPER-normalize, idempotent, sıra Excel'den) + kot başına **döküm özeti** (m³/irsaliye/imalat kalemleri), m³'e tıklayınca o kottaki irsaliyeler popup — "hangi blok hangi kot ne yapılmış".
- **`login.php`** — **Şantiye İş Takip Sistemi / Batı Yakası Projesi** markası; iki beyaz ERN logolu koyu yeşil panel + Batı Yakası proje rozeti (dış SVG, onerror fallback) + **modül tanıtım kartları `modul_listesi(true)`'den DİNAMİK** (9 modül; **9+ kartta 3 sütun** `.feature-pills.cok`, 760px altında yetki notu gizlenir; yöneticinin verdiği ad/sıra login'e yansır, GİZLİ modüller de listelenir — tanıtım amaçlı; sonda tam satır "Mobil Uygulama — Pek Yakında" kartı; kısa ad `$__pillAd`, açıklama `$__pillAcik` — yeni modül eklenince iki diziye satır ekle; 820px'ten kısa ekranda kartlar/logo sıkışır, 1280×700'de bile kırpılmaz) + altta "kullanıcı bazlı yetki: okuma·veri girişi·değiştirme·onay·rapor" notu + dalga animasyonu + geliştirici kredisi + **"Sistemi Tanıyın" → tanitim.php** bağlantısı.
- **`tanitim.php`** — **halka açık tanıtım/show sayfası** (auth YOK): login ile aynı marka dili (--ern yeşil paleti, Outfit, dalga SVG). Hero'da ERN Holding + ERN Taahhüt beyaz logoları, Batı Yakası rozeti, CTA→login.php. **Canlı yuvarlanmış sayaçlar** (irsaliye/m³/demir ton/belge/modül; DB'ler try/catch korumalı — `config.php` yoksa `file_exists` guard'ı ile atlanır çünkü db.php redirect+exit yapar, try yakalayamaz; sayılar 100'e yuvarlanır "1.200+" hissi için). 6 modül kartı + 8 özellik kartı (QR/AI/fatura mutabakatı/zayiat/evrak arşivi/rapor/PWA) + 3 adımlı akış + IntersectionObserver count-up animasyonu + çift logolu footer.
  QR/AI beton = GİB e-İrsaliye QR (JSON) + KGS/THBB DataMatrix (E1) + tesseract + AI.
- **`site-kok/index.html`** — tanitim.php'nin **bağımsız statik kopyası**, `ernsaha.com.tr` KÖK dizini için
  (kullanıcı aaPanel'den elle yükler; deploy2 kapsamı dışında). PHP/DB yok: sayaçlar sabit, logo/giriş
  bağlantıları `/beton/...` mutlak yollu. tanitim.php güncellenince kopya **`php tools/site_kok_uret.php`** ile
  üretilir (yalnız CLI; tanitim.php config.php'siz geçici klasörde çalıştırılır → varsayılan sayaçlar, canlı veri
  sızmaz; göreli yollar `/beton/…` olur, irsaliye/hareket sayaçlarına "+" eklenir, yıl JS ile yazılır; bir dönüşüm
  yerini bulamazsa ya da göreli yol / `<?` kalırsa iş yarıda kesilir) — elle eşitleme yapma. ⚠ Çıktıyı kullanıcı
  aaPanel'den kök dizine elle yükler (deploy2 kapsamı dışında).
  2026-12-11 (kullanıcı: "web sitemizi kontrol et yeni modülleri ekliyelim"): **Personel Takip** + **Kamp Takip**
  kartları eklendi (12 kart, 3'lü ızgara); "Entegre Modül" sayacı ve "Tek Sistem · N Modül" başlığı artık
  **`MODULLER`'den sayılır** — ⚠ auth.php YÜKLENMEZ (herkese açık sayfada oturum başlatır, giriş yapmış kullanıcının
  hareket sayacını yeniler), sabit dosyadan regex ile sayılır; yeni modülde sayaç kendiliğinden artar ama KART
  elle eklenir. Eski ifadeler düzeltildi: "iki aşamalı onay" (onay 2026-10-26'da kalktı; akışın 2. adımı artık
  "Eşleştir"), "altı ayrı veritabanı" → "her modül kendi veritabanında + bulut kopyası"; fatura mutabakatına çift
  faturalama, özelliklere **Günlük Toplu Yükleme** kartı (9 kart, 3×3). Varsayılan sayaçlar güncel ölçeğe
  (4.200 irsaliye · 40.000 m³ · 7.300 depo hareketi). login.php açıklama satırı + beton kartı aynı düzeltmeyle.
  2026-09-08: tanitim + kök sayfa 8 modül (CRM, Prekast eklendi; demir ikonu rulers), 2026-09-09: 9. modül IT Envanter (sayaç 9, "Dokuz Modül") + dashed "Mobil Uygulama — Pek
  Yakında" kartı (`.modul.yakinda`, altın rozet), sayaç 8, Kurumsal Güvence metni yetki matrisi + 6 DB.
- **Tanım sayfaları** (`can_manage_definitions()`): beton_siniflari, katki_listesi, pompa_turleri,
  kivam_siniflari, parseller→bloklar→kotlar, imalat_gruplari→ana_is_kalemleri, firmalar, tedarikciler.
  **Parsel→Proje bağı**: `parseller.proje_id` (runtime ALTER + kurulum) — parsele proje (U030/U031…) atanır;
  `parseller.php`'de dropdown, `irsaliye_form.php`'de parsel seçilince Proje alanı JS ile otomatik dolar
  (option `data-proje`). Excel'deki A_PARSEL→U030, D_PARSEL_1/2→U031 ilişkisi böyle kalıcılaşır.
  Desen: CRUD + mükerrer engel (UPPER) + kullanımda ise silme engeli + `tanim_modal.php`.
- **`prp_ustyapi.php`** (`can_view_reports()`, "Bina Üstyapı" menüsü — taşeron **PRP İnşaat**) — **Bina Üstyapı zayiat tablosu, blok seçmeli, Excel görünümünde**. `metraj_sayfa`'daki "PRP BİNA ÜSTYAPI" grid'ini okur; blok kolon haritası (A_2@9, B_4@18, C_1@28, C_2@37, D_3@46 → KOT/İMALAT col6/7; E_BLOK@57 → col55/56; base+0..7 = metraj/ilerleme/sahada/projeye/zayiat oranı/sözleşme B(%5)/sözleşmeli miktar/fiili). KOT birleşik (rowspan), KOLON-PERDE ayrı satır (mavi metraj), DÖŞEME grubu (döşeme+dolgu+merdiven+parapet) tek metrajla birleşik — görselle birebir. İLERLEME/sözleşme %'li gösterim, #N/A boş. **CANLI zayiat**: SAHADA DÖKÜLEN gerçek irsaliyelerden (`irsaliyeler`⋈`bloklar`/`kotlar`/`imalat_gruplari.ad`; KOLON-PERDE kendi, DÖŞEME satırı döşeme+dolgu+merdiven+parapet+kiriş grubu) blok+kot(float norm)+imalat eşleşmesiyle toplanır; ZAİYAT ORANI=(Sahada−A)/A, A=metraj×ilerleme; %5 aşımda satır kırmızı (`prp-asim`) + Fiili Zayiat=Sahada−A×1.05; KPI'da Sahada Dökülen + Limit Aşımı adedi.
- **`istinat.php`** (`can_view_reports()`, "İstinat Duvarları" menüsü) — 2 alt sekme: (1) **İstinat — Dener İnşaat** (İSTİNAT DENER; parsel/tip bazlı kart yapısı + **CANLI zayiat**: sahada dökülen `zy_hesap` ile parsel+imalat eşleşmesinden — ISTINAT_CEVRE_DUVARI→İSTİNAT DUVARI+ÇEVRE DUVARI imalatları, GROBETON→istinat blok filtreli; limit %4; ham grid `renderBolumluSayfa()` yalnız yapısal parse boşsa), (2) **İstinat Duvarı (Metraj)** (İSTİNAT DUVAR: parsel/duvar no/beton/alan/yükseklik/metraj/ilerleme/yapılan temiz liste + toplam metraj/yapılan/kalan KPI). `metraj_sayfa`'dan okur.
- **`temel_kazik.php`** (`can_view_reports()`, "Temel & Kazık" menüsü) — **Temel & Kazık imalatları**, 4 alt sekme: (1) **Temel Beton — PRP İnşaat** (PRP TEMEL sayfası, blok bazlı kart: TEMEL/GROBETON proje metrajı/ilerleme/sözleşme %5; her blokta yalnız ilk TEMEL+GROBETON, GENEL TOPLAM hariç), (2) **Kazık Listesi** (KAZIK sayfası: pafta/parsel/duvar/açıklama/boy/adet/çap/toplam beton/yapılan-kalan; toplam beton KPI), (3) **İksa Kazık** + (4) **Temel Altı Kazık** (`renderKazikSheet()`: bölüm başlıklı — parsel/blok — temiz tablo; Excel tarih-formatlı hücreler `exSerial()` ile sayıya çevrilir; İLERLEME/ORANI/SÖZLEŞME sütunları % gösterilir). `metraj_sayfa`'dan okur.
- **`metraj_sayfasi.php`** (`can_view_reports()`, "Metraj" menüsü) — Excel "METRAJ" sayfası: blok bazlı (renk başlık) Blok/Bölüm/Kot/Döşeme/Kolon-Perde/Temel/Genel Toplam tablosu + Genel Toplam KPI. `metraj_sayfa`'dan okur.
- **`mobilizasyon.php`** (`can_view_reports()`, "Mobilizasyon" menüsü) — Excel "MOBİLİZASYON" sayfası: firma/iş bölümlü tablo (Osman Camcı, Yıldızlar, PRP İnşaat…), sahada dökülen + zayiat; tarih-serial çevirme. `metraj_sayfa`'dan okur.
- **Not:** Eski genel "İmalat Sayfaları" (`metraj_takip.php`) **kaldırıldı**; her Excel imalat sayfası artık kendi menüsünde (Bina Üstyapı, Temel & Kazık, İstinat Duvarları, Beton İcmali, Metraj, Mobilizasyon). İçe aktarma `import.php` (Dinamik Excel Aktarımı) → `storeImalatSheets()` → `metraj_sayfa`.
- **`icmal_beton.php`** (`can_view_reports()`, "Beton İcmali" menüsü) — Excel "İCMAL" sayfasını iki anlaşılır bölümde: **Beton İcmali özeti** (col4/col5: kalem→miktar, TOPLAM/KALAN vurgulu, negatif kırmızı) + **Tamamlanan İmalatlar** (firma bazlı, col11/12/14/15: firma[rowspan]/imalat/güncel metraj/ilerleme% progress bar). `metraj_sayfa`'daki İCMAL grid'inden okur.
- **`metraj_sayfa` tablosu** (runtime, `import.php` `storeImalatSheets()` ve `metraj_takip.php` CREATE): `ad` UNIQUE, `veri` LONGTEXT (JSON grid). Excel imalat sayfaları Sayfa1/VERİ/KOT hariç buraya kaydedilir; `prp_ustyapi.php`, `icmal_beton.php`, `metraj_takip.php` buradan okur.
- **`whatsapp/` modülü = AYRI MODÜL** (topbar sekmesi **"Saha Takip"**, `$__module='whatsapp'`) — saha WhatsApp grubundan **araç giriş/çıkış** ve **evrak/görsel** takibi. ⚠️ Bu modül **beton irsaliyesi OLUŞTURMAZ**; irsaliye işlemleri Beton modülünde kalır.
  - **`whatsapp/mesajlar.php`** (`can_edit()`) — onay kuyruğu: mesaj AI ile çözümlenir, çıkan araç hareketleri + evraklar gösterilir, onay/ret verilir. Ret'te o mesajın araç hareketleri silinir.
  - **`whatsapp/arac_takip.php`** (`can_view_reports()`) — **kaç araç girdi, ne kadar kaldı**. Süre 3 kaynaktan: `sure_saat` → aynı kayıtta `saat_bas`+`saat_bit` → `arac_giris`/`arac_cikis` eşleştirme (aynı gün+plaka, gece yarısını aşan geçişler dahil). Eşleşmeyenler "açık" rozetiyle ayrı sayılır.
  - **`whatsapp/evraklar.php`** — paylaşılan belgeler **türüne göre gruplu** (irsaliye/tutanak/fatura/puantaj/ruhsat/foto), görseliyle ve **onayı veren kişiyle**. Tek tek onay/ret.
  - **`whatsapp/saha_analiz.php`** (`can_view_reports()`) — genel saha hareketi (personel giriş/çıkış, yetkilendirme) + zaman çizelgesi.
  - Giriş uçları: **`whatsapp/api/mesaj_al.php`** (genel + Meta webhook) ve **`whatsapp/api/telegram_al.php`** (**Telegram bot köprüsü** — resmî Bot API, risksiz; WhatsApp'tan 'Paylaş→Telegram→bot' ile ya da botun üye olduğu Telegram grubundan otomatik beslenir; `TELEGRAM_BOT_TOKEN` + setWebhook secret_token=`MESAJ_TOKEN`; fotoğraf `telegram_medya_indir()` ile iner, albümler `media_group_id`→`mesaj_medya_ekle()` ile tek mesajda birleşir; grup için BotFather /setprivacy Disable). İkisi de `MESAJ_TOKEN` korumalı, `/api/` yolunda (CSRF muaf). Ortak katman **`whatsapp/_ortak.php`**.
  - Tablolar: `mesaj_kuyrugu` · `saha_olaylari` (tur: arac_giris/arac_cikis/arac/personel_*/yetki/is/diger + `arac_cinsi`) · `saha_evrak` (tur/belge_no/dosya_url/**onaylayan**/onay_user/onay_at/durum). Plaka `saha_plaka_norm()` ile normalize ("34 abc 123"→"34ABC123").
  - **Resmî puantaj/İSG/giriş-çıkış kaydı değildir** (her sayfada uyarı bandı).
  - Raporlar (araç/analiz) varsayılan **yalnız onaylanmış** mesajları sayar ("Bekleyenler dahil" anahtarı var).
  - **Retention**: yalnız REDDEDİLEN mesajlar `MESAJ_SAKLAMA_GUN` (90) sonra görselleriyle silinir
    (`mesaj_temizle`, mesajlar.php'de olasılıksal tetik). Onaylılar arşivdir, silinmez.
  - Meta bağlantısı kurulursa: `WHATSAPP_GRAPH_TOKEN` tanımlanınca gelen fotoğraflar otomatik iner
    (`meta_medya_indir`, media id → uploads/whatsapp/Y/m/).
- **`kullanicilar.php`** (YALNIZ admin; sidebar bağlantısı `can_manage_users()`) — kullanıcı CRUD +
  **Yetki Matrisi**: modal'da satır = modül (gizliler rozetle), sütun = Okuma/Veri Girişi/Değiştirme/Onay/Rapor
  kutucukları + satır "Tümü" + sütun başlığı toplu seçim; JS tutarlılık (oku dışı işlem → oku açılır, oku
  kapanınca satır boşalır); **"Rol şablonunu uygula"** (`yetki_sablon`, yeni kullanıcıda rol değişince
  otomatik dolar) / Hepsi / Temizle; Rol seçiminde açıklama; **Görev/Unvan** serbest alanı. Admin rolünde
  matris kilitli ("her şeye yetkili"). Kayıt: `y[modül][]` → `yetki_normalize` → JSON `users.yetkiler`;
  `modul_erisim` matrisle senkron (tüm modüller ise NULL). Güvenlik: en az bir modülde okuma zorunlu,
  kendi hesabının admin rolü kaldırılamaz / pasife alınamaz / silinemez; değişiklikler `audit_log`.
  **Aktif / pasif yönetimi (2026-09-09)**: liste üstünde **Hepsi · Aktif · Pasif** süzgeci (sayaçlar her zaman TÜM
  kullanıcılardan, süzgeç yalnız görünümü daraltır) + kullanıcı adı / ad soyad / görev / rol üzerinde **arama**
  (`?durum=`, `?q=`); satırda tek tıkla **aktif↔pasif** düğmesi (`action=durum`, onay diyaloğu, `audit_log`'a yazılır,
  süzgeç korunarak geri dönülür), pasif satır soluk gösterilir. Kendi hesabını pasife alma hem düğmede hem POST'ta
  engellidir. Pasif kullanıcı **giriş yapamaz** (login.php "Hesabınız devre dışı bırakılmış" der) ama kaydı,
  yetkileri ve geçmişi silinmez — modal'daki "Hesap aktif" anahtarı da bunu açıklar.
  Listede kullanıcı başına modül rozeti + O·G·D·N·R harfleri (yetkisiz harf üstü çizili), unvan, "siz" rozeti;
  matrisi olmayan kullanıcı **"Eski rol düzeni"** rozetiyle işaretlenir (üstte sayısı verilir) — düzenleme
  modalında matris rol şablonu + eski modül listesinden ÖNERİLİR, kaydedince devreye girer.
  ⚠ Modal'da başlık/gövde/alt bilgi `<form>` içinde olduğundan Bootstrap `modal-dialog-scrollable` İŞLEMEZ (flex
  zinciri form'da kopar, Kaydet düğmesi ekran dışına taşıyordu) — sayfa CSS'i flex sütununu FORM'a uygular
  (`.modal-content > form`), gövde kendi içinde kayar, matris başlığı sticky; küçük ekranda `modal-fullscreen-md-down`.
- **`moduller.php`** (admin, Araçlar → "Modüller (ad / gizle)") — **Modül Yönetimi**: her modülün
  **görünen adı** değiştirilir (boş = varsayılan), **gizlenir** (menülerde hiç görünmez, adresi elle
  yazılsa da 403 — yalnız admin girebilir; veri SİLİNMEZ) ve **sırası** verilir (küçük önce, 0 = doğal).
  Ayarlar `modul_ayarlar` tablosunda tutulur ve tüm sistemde geçerlidir (üst şerit, sidebar, yetki
  ekranı, 403). Satırda modülün kaç kullanıcıya özel izinli olduğu gösterilir. Güvenlik: **tüm modüller
  gizlenemez** (en az biri açık kalmalı) + tek tıkla **Varsayılana Dön** (özel adlar silinir, gizliler
  açılır; `users.modul_erisim` izinleri etkilenmez). Değişiklikler `audit_log`'a yazılır.
- Diğer: `ai_ayarlar.php`, `yedek.php`, `import.php`, `kurulum.php` (seed).

---

## 5. Demir Modülü (`demir/`)

Sidebar: Dashboard · Sevkiyatlar · Siparişler · **Sipariş Talepleri** · **Talep Mutabakatı** · **Fatura Takibi** · Tutanaklar · **Tutanak Takip** · **İade Tutanakları** ·
**Taşeron Bakiye** · **Sözleşmeler** · İcmal · Raporlar · Proje Dışı İşler · Tanımlar(Projeler/Çaplar/Tedarikçiler/Taşeronlar).

| Dosya | Amaç |
|---|---|
| `index.php` | **Genel Bakış dashboard**: KPI kartları (gelen/kantar farkı/sevkiyat/kalan sipariş/tutanak/iade/taşeron net) + **IFS talep şeridi** (talep adedi/sipariş/teslim/kalan + mutabakat uyumsuz çap rozeti; talep tablosu boşsa gizli) + çap(bar)/proje(doughnut)/aylık(line) grafikleri + son sevkiyatlar + **firma bazlı teslim matrisi** (firma seçici, Proje × Çap, `_firma_teslim.php`) + **sözleşme bazlı çap dağılımı** (sözleşme seçici; çap başına Sipariş/Teslim/Kalan, sozlesme_id bağından). Opsiyonel tablolar try/catch. |
| `_firma_teslim.php` | Ortak: `firma_teslim_matrisi()` — uygulama tutanakları + Tutanak Takip defteri birleşik (tutanak_no dedup, iade netten düşer) → firma→proje→çap matrisi; `ftm_tablo_html()` render. |
| `sozlesmeler.php` | **Sözleşme No paneli**: taşeron sözleşmeleri CRUD (no+taşeron+proje+konu, mükerrer engel) + **ıslak imzalı sözleşme dosyası** (PDF/DOCX/DOC/görsel, sürükle-bırak, tıkla-aç; dosya `uploads/demir_sozlesme/{id}/`, DB'de yalnız URL) + sözleşme bazında teslim toplamı, **bağlı tutanak listesi (imzalı evrak linkleriyle)** ve çap kırılımı. `demir_tutanaklar.sozlesme_id` bağı; `tutanak_form.php`'de Sözleşme No **zorunlu**; tutanak listesi/detay/PDF'te gösterilir. |
| `sevkiyatlar.php` | Sevkiyat listesi; çap toplamı + **kantar farkı** (renkli); filtre; Excel dışa/içe aktar. |
| `sevkiyat_form.php` | Çap bazında İrsaliye+Kantar (canlı fark). **Karekod+AI paneli** (QR→başlık, AI→çap/miktar). |
| `siparisler.php` | Sipariş + **bakiye** (sipariş/gelen/kalan + % ilerleme). |
| `siparis_form.php` | IFS Sipariş No **zorunlu + mükerrer engelli** (eşleşme buna dayanır; benzersiz olmalı yoksa bakiye çift sayar) + **Sözleşme No zorunlu** (`demir_siparisler.sozlesme_id`) + çap bazında sipariş miktarı. `siparisler.php` mevcut mükerrer IFS no'ları uyarı bandında gösterir; `kurulum_demir.php` güvenliyse `ifs_siparis_no` UNIQUE + sevkiyatta düz indeks ekler. |
| `siparis_detay.php` | Çap bazında bakiye + eşleşen sevkiyatlar. |
| `talepler.php` | **IFS Sipariş Talepleri** ("Demir Siparişleri Takip Tablosu" Excel'i): her sayfa bir talep (Talep No; birleşik "111779-112123" desteklenir, çift Miktar kolonu varsa "Toplam" okunur). Çap **Malzeme Açıklamasından** çıkar ("Nervürlü 26 Mm"→Ø26, "Q188/188"→hasır) ve `demir_caplar`'a bağlanır; firma KALEM düzeyinde (bir talepte PRP+OSMAN CAMCI olabilir). Tarih sayfa adından. İçe aktarma tam yenileme; ayrıca **Excel özet satırı sağlaması** (sayfadaki Sipariş/Teslim alınan/Fark hücreleri `excel_*_kg` kolonlarına okunur; kalem toplamıyla uyuşmazsa listede sarı "özet farklı" rozeti — birleşik talep 111779-112123 böyle yakalandı, Excel formülü bayattı), **Kalan kolonu** (`kalan_kg`) ve **Parsel sonrası serbest not hücreleri** (`notlar` — "25460 OSMAN CAMCI VERİLDİ" gibi devirler; kalem açılımında rozet, talep satırında 📝). Liste + çap özet matrisi + firma/proje filtre + collapse kalem kırılımı. ⚠ Talep No (110307…) ≠ IFS Sipariş No (706589…) — sipariş bakiyesine karışmaz, Excel birebir yansır. Tablolar `demir_talepler`+`demir_talep_kalemleri` (runtime + kurulum). **İçe aktarma çekirdeği `demir/_talep_import.php`** (`tlp_import` transaction'lı tam yenileme, `tlp_dosya_turu` sayfa adı/başlıktan dosya türü: talep/siparis/sevkiyat, `tlp_dosya_hedef`). **Dosya türü otomatik yönlendirme**: `import.php` (İNŞAAT DEMİRİ TAKİP) ve `import_siparis.php` (Sipariş Takip) beklenen sayfayı bulamazsa dosyayı tanır — talep dosyasıysa doğrudan talepler'e aktarıp yönlendirir, başka türse doğru ekrana uyarıyla yönlendirir; talepler.php de yanlış dosyada doğru ekranın linkini verir ("'Sipariş Takip' sayfası bulunamadı" hatası böyle çözüldü). Dosya 2026-08'den itibaren 15 sayfa (yeni talep 115001, sayfa adı "PRP-24.08.2026 D U031"). |
| `mutabakat.php` | **Talep ↔ Saha Mutabakatı**: IFS taleplerindeki "Teslim Alınan" (kg) ile sevkiyatların irsaliye/kantar miktarı (ton) **çap bazında** karşılaştırılır; tolerans 0,5 t veya %1. Rozetler: Uyumlu / Saha eksik (talep fazla, kırmızı) / Saha fazla (mavi — talep dosyası 110307 öncesini kapsamadığından beklenen durum) / Yalnız talepte-sahada. Proje filtresi (talep tarafı LIKE, saha tarafı proje_id). **Tarih filtresi bilerek yok** (talep tarihi=sipariş günü ≠ sevkiyat tarihi=geliş günü). |
| `faturalar.php` | **Demir Fatura Takibi**: demir e-faturası (İDİS, ör. Çakıroğlu) yüklenir/yapıştırılır → irsaliye no **BAŞLIKTAN** okunur ("İrsaliye No: CKI2026...", gövdedeki rulo kodları CA02177... bilerek TARANMAZ), miktar kg→ton, çap malzeme açıklamasından (10MM NERV→Ø10; Q<100 kangal, Q≥100 hasır; iki satıra bölünen unvan birleştirilir). İrsaliye no normalize eşleşmesiyle `demir_sevkiyatlar` bulunur, fatura tonajı kantar/irsaliye tonuyla karşılaştırılır (fark rozeti). Mükerrer: no VEYA ETTN → UPDATE. **Kalemler** (çap+kg+irsaliye eşlemesi) 3 düzenden çözülür ve `demir_faturalar.kalemler` JSON'a yazılır; kalem toplamı fatura toplamıyla sağlanır (binlik/ölçek düzeltmeli). **Eksikten taslak sevkiyat** (isteğe bağlı kutu): bulunamayan irsaliyeler `[FATURADAN]` etiketiyle taslak sevkiyat olarak açılır (kalemleriyle, faturaya bağlı; tedarikçi yoksa unvandan get-or-create); `demir/import.php` taslağı normalize eşleşmeyle SİLMEDEN GÜNCELLER (temizle-yükle'de taslaklar silinmez, diğer kayıtların fatura bağları snapshot+geri bağlama ile korunur) → mükerrer imkânsız. Kayıtlı listede: **fatura arama** (`fatura_ara`: no/ETTN/tedarikçi/sipariş no/irsaliye no — normalize + rakam-parçası eşleşmeli), **sıra no + toplam rozeti** (adet/ton/₺), irsaliye kodları bağlı sevkiyata tıklanır, **"içerik" açılımı** (fatura kalemleri + bağlı sevkiyatların çap kırılımı + IFS sipariş linki + TASLAK rozeti), boş kg/tutar için **elle giriş kutuları** (`alan_duzelt`). Tablolar: `demir_faturalar` + `demir_sevkiyatlar.fatura_id` (runtime `dfat_semasi_kur`). Dosya `uploads/demir_fatura/Y/m/`. Tedarikçi normalize unvanla önerilir. **2026-10-29 (kullanıcı: KRD faturası eklenince irsaliye bağlanmıyor + betondaki gibi toplu kontrol):** ⚠⚠ **KG HATASI — her fatura "0,03 t" görünüyordu**: form "Miktar (kg)" kutusunu `26.400` diye basıyor, kayıt `fat_sayi` ile okuyup noktayı ONDALIK sayıyordu → 26,4 kg (Çakıroğlu dahil tüm faturalar). Yeni **`dfat_kg()`**: üçerli gruplar (26.400 · 1.234.567 · 26,550) binlik, `26.400,00`/`66420.000`/`27680` fat_sayi'ye kalır — kayıt, elle kg düzeltme ve metin çözümlemedeki tüm kg okumaları bunu kullanır. **`dfat_kg_onar()`** (her açılışta, idempotent): `miktar_kg < 1000` VE `tutar ÷ kg > 1000 ₺` olan kayıtlar ×1000 (kutu ondalıksız olduğundan birebir geri gelir; gerçek 800 kg'lık fatura ~30 ₺/kg ile dokunulmaz), ekranda kaç kaydın düzeltildiği yazar. **Karadeniz Demir (İDİS) düzeni**: `İrsaliye No (1): KRI…` (parantezli sıra no) + alt bilgi `İrsaliyeler:\nKRI…, 27/10/2026` listesi · kalem `N-12mm 12mt İnş.Demiri 26.400 KG` (büyük KG — boşluk şartı, `10MM-26,550KG` özet tekrarları toplamı ikiye katlamasın) · satıcı `Satıcı (Şube): …` + `Vergi No / Dairesi: 5090025659` ("VKN" kelimesi yok; Alıcı bloğundan önceki Vergi No satıcınındır). Kayıt çekirdeği **`dfat_kaydet()`** (tekil kayıt · yeniden okuma · toplu işleme ortak) + **`dfat_tedarikci_coz()`** (seçili id → **VKN** → normalize unvan → oluştur; VKN'siz mevcut karta VKN tamamlanır) + `dfat_bagla_ayir()` (**başka faturaya bağlı sevkiyat otomatik akışlarda TAŞINMAZ**, raporlanır; taslak açarken yeniden doğrulamada da) + `dfat_ai_sistem()` (AI talimatı tek yerde). **Yeniden oku** (listede ↻, `action=yeniden_oku`): kayıtlı faturanın dosyası (yalnız `uploads/demir_fatura` altında, realpath denetimli) yeniden okunur — irsaliye/kg/kalem yeni okumadan, dolu tutar/tarih/ETTN korunur, eşleşen sevkiyat bağlanır. **TOPLU FATURA KONTROLÜ** (beton deseni): çoklu dosya → numara dosya adından, yoksa pdftotext ile PDF içeriğinden (AI YOK) → no/ETTN normalize karşılaştırma; işlenmiş satırda bağlı sevkiyat sayısı, **bağsız** (kayıtlı ama sevkiyata bağlanmamış) sarı rozet; 15'erli parti AJAX, `$_SESSION[dfat_kontrol]` → `?kontrol=1`. İşlenmemişler **`uploads/demir_fatura_bekleyen/`** (`dfk_` önekli, 2 günde temizlenir, `.gitignore`'da) bekler → **"ÇÖZÜMLE ve KAYDET"** (`fatura_isle`, 2'şerli parti; `dosya[]`+`ad[]` — ad yalnız fatura no yedeği, dosya adı `^dfk_` beyaz listeli) + isteğe bağlı **taslak sevkiyat** kutusu → `?islem=1` raporu (ton/tutar/irsaliye/bağlanan/bulunamayan/başka faturada). **"FATURA SIFIR VE TANIMSIZ GÖRÜNÜYOR" (2026-11-05, CKE2026000005034, Çakıroğlu, 25.100 kg Ø28, irsaliye CKI2026000005315)** — okuma kusursuzdu; sorun TARTILMAMIŞ sevkiyatın gösterimiydi: faturadan açılan taslak sevkiyatın `kantar_miktar`'ı NULL olduğundan (1) listede `kantar_ton ?: irs_ton` yedeği hiç çalışmıyordu — MySQL `"0.000"` döndürür, PHP'de bu DOLU sayılır → Kantar **0,00**, Fark **−25,10**; (2) sevkiyatlar/icmal/raporlar/PDF/dashboard "Kantar Farkı"nı `SUM(kantar) − SUM(irsaliye)` ile hesaplıyordu → tartılmamış kamyon tonajının tamamı kadar eksi fark; (3) taslak sevkiyatın PROJESİ boştu ("—" / "(proje yok)"), oysa faturada "U031 İSTANBUL KARTAL ESENTEPE" yazıyor. Düzeltme: ⚠ **Kantar farkı artık YALNIZ TARTILAN kalemlerde** — `SUM(CASE WHEN kantar_miktar IS NOT NULL THEN kantar_miktar - irsaliye_miktar END)` (`kfark` sütunu: sevkiyatlar · icmal [çap/tedarikçi/toplam/Excel] · icmal_pdf · raporlar [tablo + Excel/PDF JS] · index KPI); tartılmamış sevkiyatta Fark hücresi "tartılmadı" yazar, icmal çap popup'ında kantar "tartılmadı". Fatura listesinde Kantar sütunu `SUM(COALESCE(kantar, irsaliye))` (mutabakat.php kuralı) + "tartılmadı · irsaliye" / "N/M kalem tartılı" notu. **Proje kodu faturadan**: `dfat_cikar` `proje_kodlar` (harf+3 hane aday, `\b[A-Z]\d{3}\b`) → `dfat_proje_bul()` demir_projeler.kod ile TEK eşleşmede id (birden çok/hiç → null, tahmin yok); taslak sevkiyat bu projeyle açılır ve kayıt/yeniden okuma faturaya bağlı `[FATURADAN]` taslakların BOŞ projesini doldurur (gerçek sevkiyatın projesine dokunulmaz; flash "N taslak sevkiyata proje yazıldı"). Test (MariaDB `bt/`): çözümle → proje_kodlar U031 · kaydet → taslak U031 + ÇAKIROĞLU, liste 25,10 / "tartılmadı · irsaliye" / fark 0,00 · sevkiyatlarda "tartılmadı", toplam fark 0,000 · boş projeli taslak yeniden kayıtta U031 aldı · `dfat_proje_bul` 6 sağlama · 6 demir sayfası uyarısız, inline JS temiz. **Liste satırı tek satır (2026-11-10, kullanıcı isteği)**: İrsaliye sütununda yalnız İLK irsaliye + "+N" rozeti (title'da diğerleri) + "içerik" düğmesi; tüm irsaliyeler açılımda "Faturadaki irsaliyeler (N)" bloğunda (bağlı olan sevkiyata link). Açılım satırı artık birden çok irsaliye varsa da çizilir. Tutar `text-nowrap` + `&nbsp;₺` (₺ alt satıra düşüyordu). **"TONAJI OKUYAMIYOR" (2026-11-10, TDC2026000002103, TOKAL DEMİR, Q188 çelik hasır)** — fatura işleniyor ama `miktar_kg` boş kalıyordu: Tokal miktarı **küçük harf + ondalıksız** yazar (`4.750 kg`); desenler ya ondalıklı `…,00 kg` ya da `Kg`/` KG` bekliyordu. Üçüncü desen artık ` kg` da kabul eder (boşluk şartı korunur — `26,550KG` özet tekrarları sayılmaz) ve `dfat_kg` binliği tanır → 4750. Yeni **kalem düzeni** `Q188 - ÇELİK HASIR … 4.750 kg` → `cap=188` (`capMap` sayıyla eşler → "Çelik Hasır Q188"); taslak sevkiyat hasır kalemiyle açılır. Kalem gösterimi `cap ≥ 100` ise **Q188**, değilse Ø. Satıcı unvanı iki satıra bölünürse ("…ANONİM\nŞİRKETİ") boşluk sadeleştirilir — tedarikçi adına satır sonu giriyordu. Kayıtlı faturada listedeki ↻ (yeniden oku) tonajı doldurur. Test: Tokal/Çakıroğlu/Karadeniz (metin + AI) okumaları eski↔yeni karşılaştırıldı — yalnız Tokal değişti · MariaDB'de yeniden oku 4750 kg + kalem · kaydet + taslak → sevkiyat Q188 4,750 t · liste uyarısız. **"ÇAP KISMI BOŞ — NOTTAKİLER İRSALİYE Mİ?" (2026-11-18, TDC2026000002133, Tokal, Ø12 25.740 kg, irsaliye TDC2026000002260)** — fatura kaydedilmiş, taslak sevkiyat U031 ile açılmış ama **çap kalemi BOŞTU**. Sebep: sunucuda PDF **AI ile** okunmuştu; AI kalemi "Mal Hizmet: 12MM NERVÜRLÜ DEMİR" ↵ "Miktar: 25.740 kg" diye İKİ satıra yazıyor, kalem desenleri çap ile kg'yi AYNI satırda aradığından `kalemler` boş kaldı (tonaj ayrı desenle doğru okunuyordu → listede 25,74 t göründü). (1) `dfat_cikar`'a iki yedek: **etiketli satır eşleşmesi** (malzeme satırı [MM + NERV/DEMİR/İNŞ/ÇUBUK/KANGAL ya da Q### HASIR, İDİS kodu ve kg içermeyen] + sonraki 3 satırdaki ilk "… kg"; toplam faturanın miktarını aşarsa atılır) → hâlâ boşsa **tek çap yedeği** (faturada tek Ø ya da tek Q hasır + toplam miktar → tek kalem). (2) `dfat_ai_sistem` artık "kalem satırını TEK satırda yaz" der. (3) ⭐ **ONARIM** `dfat_kaydet`: faturaya bağlı, HİÇ kalemi olmayan `[FATURADAN]` taslaklar yeni okumanın kalemleriyle doldurulur (kayıt · ↻ yeniden oku · toplu işleme; dönüşte `kalem_dolan`, flash "N kalemsiz taslak sevkiyata çap/miktar yazıldı"); kalemi olan ya da gerçek sevkiyata dokunulmaz, ikinci ↻ çift yazmaz. Kalem yazımı tek yardımcıda (`$kalemYaz`). (4) Not satırları: **"Q12MM : GL0017076, …" = İDİS BAĞ ETİKETLERİ** (her demir bağının izlenebilirlik etiketi; 13 bağ) ve "SE-3537971" = Tokal'ın kendi **sevkiyat no**'su — ikisi de irsaliye/sipariş DEĞİL. `dfat_cikar` artık `idis_etiketler` döndürür; çözümleme ekranında "İDİS Bağ Etiketleri N bağ" satırı, taslak sevkiyatın açıklamasına "Tedarikçi sevkiyat no · İDİS bağ etiketi (N bağ): …" eklenir (formda gizli `sevkiyat_nolar`/`idis_etiketler`). Test: 12 eski demir/beton metni eski↔yeni birebir aynı, yalnız AI biçimli TDC değişti · iki çaplı etiketli metin 10.000+15.500 · tek çap yedeği · MariaDB (`bt/tst_tdc.sh`): canlıdaki kalemsiz taslak ↻ ile Ø12=25,740 + İDİS · ikinci ↻ tekrar yazmadı · AI metniyle yeni kayıt kalemli · srv günlüğü uyarısız. **"TÜM FATURALARDA ÇAP BOŞ — KARADENİZ'DE DE" (2026-11-18, aynı gün)** — boş taslaklar ESKİ kayıtlardı (kalem okuması 2026-10-29'da geldi; ayrıca AI satır bölünmesi) ve ikinci bir sebep vardı: **ÇOK İRSALİYELİ fatura** (KRD2026000020746: 2 irsaliye KRI…26293/26298, 3 kalem Ø20 25.760 · Ø22 12.760 · Ø28 12.760 kg) — kalemde irsaliye bilgisi yok, kalem sayısı ≠ irsaliye sayısı → hiçbir taslağa yazılmıyordu. Kalem yazımı bağımsız fonksiyonlara çıkarıldı: **`dfat_cap_map`** (istek önbellekli) · **`dfat_kalem_yaz`** (kalemde irsaliye no → ona · tek irsaliye → hepsi · kalem sayısı = irsaliye sayısı → SIRAYLA · aksi tahmin yok) · **`dfat_not_bilgi`** · **`dfat_taslak_kalem_doldur($pdo,$fid,$kalemler,$irsListe,$bilgi)`**: kesin eşleme yetmezse faturanın ÇAP TOPLAMLARINDAN bu faturaya bağlı sevkiyatlarda zaten yazılı miktarlar düşülür (Excel'den gelen gerçek sevkiyat çift sayılmasın), KALAN ilk kalemsiz taslağa yazılır + "⚠ Faturada N irsaliye M kalem var… TAMAMI bu taslağa yazıldı" notu; diğer taslaklara "kalemleri X taslağına toplu yazıldı" notu (bunlar bilinçli boştur, tekrar işlenmez ve bantta sayılmaz — `aciklama NOT LIKE '%taslağına toplu yazıldı%'`). Böylece icmal / sipariş bakiyesindeki çap toplamları doğru, irsaliye bazında Excel aktarımı düzeltir. **TOPLU ONARIM** `faturalar.php`: üstte sarı bant "**N taslak sevkiyatın çap kalemi BOŞ** (M fatura: …)" (`dfat_kalemsiz_faturalar`) + **"Hepsini faturadan doldur"** (`action=kalem_onar`, `can_edit()`): her faturada önce SAKLI `kalemler` JSON, yoksa dosya yeniden okunur (pdftotext → AI) ve kalemler faturaya kaydedilir; 40 sn süre bütçesi ("N fatura kaldı — yeniden basın"), sonuç flash'ında toplu yazılanlar ve doldurulamayanlar (kalem okunamadı / dosya yok → elle), `audit_log` özet satırı; idempotent. Test (`bt/tst_onar.sh`): KRD20746 düzeni → 1. taslak Ø20+Ø22+Ø28, 2. taslak notlu · bir irsaliye Excel'den Ø20 25,76 ile girilmişken taslağa yalnız Ø22+Ø28 (çift sayım yok) · TDC dosyadan okunup Ø12 · dosyasız fatura "doldurulamayan" · ikinci basış 0 · KRD20746 metniyle sıfırdan kayıt + taslak → aynı sonuç, bant yok · eski demir metinleri birebir · srv günlükleri uyarısız. **"10 KEZ BASTIM DEĞİŞMİYOR" — ÇAP TANIMDA YOK + ÇAPSIZ CANGÜL + OTOMATİK ÇAP EKLEME (2026-11-19, kullanıcı: 3 fatura CNG2026000019645 · KRD2026000020519 · H022026000005079 hep "doldurulamayan"; "o zaman otomatik çap eklesin sistem")** — düğme her basışta tüm faturaları işliyordu, sorun veriydi: (1) H022026000005079 (CANGÜL İNŞAAT, "Ø 06 MM ÇELİK HASIR [İRS.NO:7200-12.11.2026] 26.950,00 kg"): Ali Cangül deseni Ø ile [İRS.NO] arasında **80 karakter** bekliyordu, satırdaki fiyat sütunları bunu aştığından kalem ÇAPSIZ (`cap:null`) okunuyordu → sınır **260**; ayrıca **Ø6 çelik hasır** tanımlarda yoktu (yalnız Ø8–Ø32 · Q188/Q257) ve düz Ø6'ya yazılması da yanlış olurdu. (2) CNG… (gerçek Cangül düzeni): kalem satırında çap HİÇ yazmıyor. (3) KRD20519: kalem okunamadı (dosya yok). Düzeltme: • kalemlere **`hasir`** anahtarı (`dfat_cikar` sonunda her kaleme: Ali Cangül satırında HASIR · Q≥100 · aynı satırda "Ø N MM … HASIR"); çapsız kalemlere faturada **TEK çap** geçiyorsa o yazılır. • **`dfat_cap_id($pdo,$kalem,$olustur)`** — hasır kalemi yalnız TİPİ `hasir` ve adında aynı sayı geçen tanıma eşlenir; ⭐ **TANIMDA YOKSA OTOMATİK EKLER** (`$olustur=true`: kalem yazımı ve toplu doldurmada): hasır teli Ø4–12 → **"Çelik Hasır ØN"** (tip hasir) · Q100–999 → "Çelik Hasır QN" · düz Ø6–50 → **"ØN"** (tip duz, birim ağırlık 0,006165·d²), sira = son+1, aynı adlı tanım varsa o kullanılır; eklenenler flash'ta "Çap tanımlarına otomatik eklendi: …" (kayıt · ↻ · toplu onarım). ⚠ Otomatik ekleme yalnız `hasir` anahtarını taşıyan (YENİ okunmuş) kalemde yapılır — eski sürümde saklanan kalemlerde hasır bilgisi yok, düz demir sanılmasın; bu yüzden `kalem_onar` saklı kalemlerden biri tanıma eşlenemiyorsa dosyayı YENİDEN OKUR ve çaplı kalemi daha çok olan okumayı kullanır. • **"Çapı elle seç"** tablosu (bantta düğme, `?elle=1` açık gelir; `dfat_elle_satirlar`): otomatik dolmayan her taslak satırı — faturadan önerilen kg (kalemde irsaliye no → o · tek irsaliye → kalem/toplam · sırayla) + "Faturada: Ø6 çelik hasır — tanımda yok" ipucu + çap seçici + "Tümüne" (boş olanlara) → `action=kalem_elle` (`can_edit()`, transaction; yalnız hâlâ kalemsiz `[FATURADAN]` taslağa yazar — tekrar gönderim çift yazmaz; çap/kg boş satır atlanır; `dfat_kg` binlik; audit_log). • Sonuç mesajı sebebi yazar (faturada ÇAP YAZMIYOR · kalem okunamadı · otomatik eklenemedi) ve "yeniden basmakla dolmaz — Çapı elle seç tablosundan" der; bantta "tek basışta işler" notu. Test (MariaDB `bt/tst_cng.sh`): eski saklı çapsız H02 + dosya → yeniden okundu, **"Çelik Hasır Ø6"** açıldı, 7200 = 26,950 t, ikinci basışta yeni tanım yok · CNG (çapsız, dosyasız) ve KRD20519 elle tabloda 3 satır, Ø12 seçimi yazıldı, çapı boş satır atlandı, aynı POST tekrarında 2 satır atlandı · `bt/dreg` 13 eski metin eski↔yeni birebir (yalnız `hasir` anahtarı eklendi) · srv günlüğü uyarısız. **"Çapı elle seç" tablosunda FATURA ÖN İZLEMESİ (2026-11-19, kullanıcı: "çapı elle seç seçildiği zaman fatura gelsin ki çap bilgisini görebileyim")**: tablo sol, faturanın PDF/görseli sağ sütunda (`col-xl-6`, 560px iframe; dar ekranda alta iner) — açılışta ilk dosyalı satırın faturası yüklenir, satıra tıklayınca ya da çap/kg kutusuna odaklanınca o satırın faturası açılır (seçili satır sarı), "Yeni sekmede aç" bağlantısı; dosyası olmayan faturada "dosya yok" rozeti + açıklama. Yalnız `uploads/demir_fatura/` altındaki, `..` içermeyen `dosya_url` gösterilir. Test (Playwright + MariaDB `bt/tst_elle.sh`): açılış/6 satır tıklama/odak doğru faturayı gösterdi, dosyasız satırda açıklama, PDF 200 `application/pdf`, JS hatası yok. ⚠ **Yayın sonrası gözden geçirmede bulunan hata (2026-11-19)**: AI okumasında "Ø" işareti düşerse ("Mal Hizmet: 6 MM ÇELİK HASIR") kalem `hasir:false` çıkıyor, otomatik ekleme çelik hasırı **düz "Ø6"** tanımına yazacaktı. `hasirCap` deseni artık işaretsiz yazımı da tanır (`(?:Ø\s*|\b)N MM … HASIR`) ve etiketli satır yedeği HASIR'lı malzeme satırını da kabul eder. Test: Ø'lı/Ø'sız/AI iki satırlı üç yazım da `cap:6, hasir:true` · 13 eski metin çap/miktar birebir · tst_cng/tst_elle yeşil. **"BU FATURALARDA GARİPLİK VAR" (2026-11-19, TDC2026000002131/2132/2133, Tokal, Ø12 25,82/25,94/25,74 t, irsaliye TDC…2258/2259/2260)** — okuma kusursuzdu (no · ETTN · irsaliye · kg · tutar · U031 · sevkiyat no SE-… · 13'er İDİS bağ etiketi). Tek görsel kusur: "içerik" açılımındaki kalem tablosunda kalemin `irs`'i boşken **boş `<code>` gri kutucuk** çiziliyordu → artık faturanın TEK irsaliyesi varsa o (soluk, "kalemde yazmıyor" ipucu), değilse "—". Ayrıca `proje_kodlar` adayları **ETTN'den** de toplanıyordu (9B0ECA73-**C862**-… → "C862"); ETTN deseni taramadan önce metinden çıkarılır (tek eşleşme kuralı yüzünden zarar vermiyordu, yalnız gürültüydü). Test: 3 PDF + 7 eski metin eski↔yeni birebir (proje_kodlar yalnız U031) · `bt/tst_kirs.sh` sayfada boş kutucuk 0, tek irsaliyeli kalemde irsaliye, çok irsaliyelide tire. **"TONAJ İKİ KAT" — TUTAR SAĞLAMASI (2026-11-26, KRD2026000021650, Karadeniz, Ø12 25.540 kg, 901.349,16 ₺)** — canlıda 51,08 t görünüyordu (ton başı 17.646 ₺, diğer faturalar ~34.800; bağlı sevkiyat 25,54 → Fark −25,54). PDF'in metin katmanı doğru okunuyor (25.540); sebep `dfat_cikar`'ın miktarı metindeki BÜTÜN "… KG" değerlerinin TOPLAMI olarak alması — sunucu dosyayı AI ile okuduğunda kalem satırı (ya da "Miktar: 25.540 KG") iki kez yazılınca toplam ve kalemler iki katına çıkıyordu (eski kod bu metinlerde birebir 51.080 + iki kalem üretiyor). (1) **Tutar sağlaması**: kalem satırlarındaki "`<kg> KG <birim fiyat> TL`" çiftleri faturanın matrahıyla (`Vergiler Hariç Toplam Tutar` · `Ürün/Mal Hizmet Toplam Tutarı` · `KDV Matrahı`) karşılaştırılır — tüm çiftlerin Σ(kg×fiyat) matrahı (±%0,5) tutuyorsa onların kg toplamı (fiyatsız tekrarlar dışarıda kalır; aynı kg/fiyatlı iki GERÇEK kalem korunur), tutmuyor ama TEKRARSIZ çiftler tutuyorsa tekrarsız toplam esas alınır ve kalemler tekilleşir; ikisi de tutmuyorsa tahmin yok. Düzeltme `miktar_duzeltme` olarak çözümleme ekranında mavi bant + yeniden okuma mesajında görünür. (2) `dfat_ai_sistem` her kalemi YALNIZ BİR KEZ, birim fiyatı miktarın hemen ardından ve toplam tutar satırlarını yazdırır. (3) **Kayıtlı listede ₺/t sağlaması**: faturanın ₺/t'si tüm faturaların medyanından %40'tan fazla saparsa (en az 4 fatura) Fatura (t) hücresinde "₺/t?" rozeti (title: iki fiyat + "iki kat okunmuş olabilir") + kg'yi elle düzeltme kutusu; `alan_duzelt` DOLU değer değiştirildiğinde `audit_log`'a eski→yeni yazar. Test: 7 metin eski↔yeni (Çakıroğlu/Tokal/Cangül/KRD çok kalemli birebir aynı; AI tekrar ve "Miktar:" tekrarı 51.080 → 25.540) · MariaDB sayfa: rozet yalnız KRD21650'de (17.646 vs 34.833) · elle düzeltme 25.540 + audit · AI metni çözümlenince 25.540 + bant · tablo 1366/1440'ta sığıyor.
**"7 FATURA HER KONTROLDE YİNE İŞLENMEMİŞ" (2026-11-05)** — dosyalar **İRSALİYE numarasıyla** adlandırılmıştı (`CKI2026000005315.pdf`, `KRI2026000024720.pdf`; faturalar CKE…/KRD…). Kontrol dosya adındaki numarayı yalnız FATURA no'larında arıyordu → "sistemde yok"; ÇÖZÜMLE ve KAYDET içerikten gerçek fatura no'yu okuyup doğru kaydediyor (çoğu zaten kayıtlıydı), ama bir sonraki kontrol yine dosya adına baktığından aynı 7 dosya sonsuza dek "işlenmemiş" kalıyordu. Kontrol artık: fatura no → ETTN → **irsaliye no dizini** (`irsaliye_liste` JSON + faturaya bağlı sevkiyatların `irsaliye_no`'su; kaynak "dosya adı (irsaliye no)") → bulunamazsa **PDF içeriği** (pdftotext; fatura no/ETTN). İşlenmiş satırda Fatura No sütunu artık dosya adındaki değil **kayıtlı faturanın** numarasını yazar. **"55 DOSYA AMA 50 KAYITLI FATURA" (2026-11-10)** — sistem doğruydu: aynı fatura iki dosya olarak gelmişti (biri fatura no'suyla `CKE2026000005150.pdf`, biri irsaliye no'suyla `CKI2026000005440.pdf` → ikisi de CKE…5150). Kontrol raporu artık aynı kayıtlı faturaya (`id`) düşen dosyaları sayar: başlıkta **"N farklı fatura · M tekrar dosya"** rozeti, tekrar satırı mavi (`table-info`) + "tekrar: <ilk dosya>" rozeti. ⚠ `dfat_kaydet` fatura no VEYA ETTN ile eşleşir — ETTN yanlış okunursa başka faturanın üstüne yazabilir (gözlenmedi, yalnız risk). Test (MariaDB `bt/kos_ks.php`, oturuma kontrol sonucu enjekte edilir): 2 dosya → "1 farklı fatura", ikinci satır tekrar. **DOSYA ADI + DOSYA İÇERİĞİ + ETTN ÇAKIŞMASI (2026-11-10, betondaki desen)**: işlem raporunda ilk sütun **Dosya** (bilgisayardaki ad); kontrolde son çare `fat_ayni_dosya()` (`demir_faturalar.dosya_url`, kök `__DIR__/..`) ve ETTN ile numarası farklı kayda düşen dosyaya "⚠ PDF'teki no X, kayıtta farklı numara" notu. ⚠⚠ `fatura_isle` "zaten" dalı ETTN ile eşleşip numara farklıysa (`cakisma`) **dosyayı SİLMEZ**, raporda PDF ↔ kayıt (no · tarih · tutar) yan yana + iki karar (`can_edit()`, audit_log ANA DB'ye — sayfa `db.php`'yi yalnız bu dalda yükler): **`ettn_no_duzelt`** (kaydın numarası PDF'tekine; başka faturada kullanılan numara REDDEDİLİR; bekleyen dosya silinir) · **`ettn_ayir`** (eski kaydın ETTN'i NULL, `$_POST` `fatura_isle` + `_yonlendir` ile yeniden kurulup dosya yeni fatura olarak işlenir → `?islem=1`). "kaydı aç" eşleşen kaydın numarasına gider. Test (MariaDB `bt/tst_d2.sh`): tarama_01.pdf bayt-aynı → KRD…20677 işlenmiş · çakışma bandı 2 form, dosya bekliyor · ayrı kaydet → eski ETTN NULL + yeni kayıt + audit · numara düzelt → no değişti, dosya silindi · çakışan numara reddedildi · inline JS temiz. **SÜZGEÇLER (2026-11-10, beton ile aynı istek)**: Kayıtlı Faturalar kart başlığının altında süzgeç çubuğu — **Tedarikçi** (⚠ `fat_unvan_norm` ile NORMALİZE ADA göre: eski kayıtlarda `tedarikci_id` boş olabilir; aynı firmanın farklı yazımları tek seçenekte birleşir, görünen ad BÜYÜK HARFLİ yazım) · **Tarih başlangıç/bitiş** · **Durum** (`$DFAT_DURUM`: sevkiyata bağlı · hiç bağlı değil · tartılmamış kalemi var [`kantar_satir < kalem_satir`] · tonajı okunmamış · çift faturalama şüpheli) · **Ara**. Liste zaten TÜM faturaları gösteriyordu; süzgeç PHP'de, rozet süzülen kümenin toplamı ("N / toplam"), çift kontrolü `$kayitliTum` (tümü) üzerinden. İşlemler (yeniden oku · elle kg/tutar · sil) `dfat_liste_geri()` ile süzgeç korunarak döner. Test: tedarikçi (iki yazım birleşti) · tedarikçi+tarih · 5 durum · bozuk değer yok sayıldı · dönüş adresi yabancı/dizi parametreyi atıyor. **ÇİFT FATURALAMA KONTROLÜ** (aynı gün, kullanıcı: "fatura numarası farklıysa mükerrer ödeme yapmışız"): Kayıtlı Faturalar listesinin üstünde, aramadan ÖNCE TÜM kayıtlar üzerinde — (1) KESİN: aynı irsaliye (`irsaliye_liste` + bağlı sevkiyatların irsaliye no'su, `fat_irs_norm`) iki FARKLI fatura numarasında geçiyorsa kırmızı bant + iki faturaya bağlantı + satırda "çift irsaliye" rozeti; (2) ŞÜPHE: aynı tedarikçi (`fat_unvan_norm`) + aynı tarih + aynı ödenecek tutar → sarı "aynı tutar". Temizse yeşil tek satır "çift faturalama yok". Dosya adı farkı (CKE/CKI) mükerrer ödeme DEĞİLDİR — kayıt fatura no'dan tektir. Test: 2 yapay çift → bant 1 irsaliye + 1 grup, 4 rozet; temiz DB'de yeşil satır. ⭐ **ÇİFT GRUBUNA KARAR: "KONTROL EDİLDİ — KABUL" / "KABUL ETME" (2026-11-26, kullanıcı: KARADENİZ 05.11.2026 · 875.042,66 ₺ · KRD…20432 + KRD…20395 — "kayıt doğru, araç sığsın diye sipariş ikiye bölünmüş")**: bantta her grubun yanında iki düğme (`can_edit()`): **"Kontrol edildi, kabul"** (not sorulur, varsayılan "Sipariş araç kapasitesi için ikiye bölündü — kayıtlar doğru") ve **"Kabul etme"** (gerekçe sorulur → mükerrer). Tablo **`demir_fatura_cift_karar`** (runtime `dfat_semasi_kur`; anahtar UNIQUE = **`dfat_cift_anahtar(tur, fidler)`** = tür + SIRALI fatura id'leri → gruba YENİ bir fatura katılırsa anahtar değişir ve uyarı kendiliğinden geri gelir; fatura_nolar · karar kabul|red · aciklama · kullanici). Uç `action=cift_karar` (karar kabul|red|geri; tür/fid doğrulaması, faturalar var mı; audit_log ANA DB; `dfat_liste_geri()` ile süzgeç korunur). Aynı fatura kümesini paylaşan irsaliyeler TEK grup/tek karar. Kabul edilen grup banttan çıkar → altta açılır **"Kontrol edildi — kabul edilen çift faturalama grupları (N)"** listesi (kim · ne zaman · not + "Kabulü geri al"); hepsi kabulse yeşil satır "açık şüphe yok — N grup kontrol edilip kabul edildi". Reddedilen grup bantta KALIR, "N grup mükerrer işaretli" rozeti + "Kabul edilmedi — mükerrer" notu + "Kararı kaldır". Satır rozetleri: `mükerrer` (kırmızı) · `kontrol ✓` (yeşil) · eski "çift irsaliye"/"aynı tutar"; rozetler artık fatura no'nun ALTINDA (`.fat-cift`) — yanında sütunu genişletip tabloyu 1366'da 1089/1022 taşırıyordu, şimdi 1022/1022. Durum süzgeci "Çift faturalama şüpheli" kabul edilenleri SAYMAZ (red dahil). Test (run becerisi, `seed_demir.sql`'e iki çift grup eklendi): kabul → banttan çıktı + liste + 2 "kontrol ✓" · red → 2 "mükerrer" · geri → uyarı geri · geçersiz istek ve izleyici (403) kayıt yazmadı · 3. fatura aynı gruba katılınca kabul düştü, uyarı geri geldi, silinince kabul döndü · audit 3 satır · php.log temiz. ⚠⚠ **Kontrol raporu irsaliye adlı dosyayı PDF İÇERİĞİYLE DOĞRULAR** (kullanıcı: "54 faturamız var" — 55 dosya hepsi "işlenmiş", sistemde 50): dosya adındaki irsaliye no'su `irsIdx`'te bulunca eskiden doğrudan o faturaya "işlenmiş" deniyordu; aynı irsaliye BAŞKA bir faturada da geçiyorsa (çift faturalama) yeni fatura gizleniyordu. Artık `fat_pdftotext` + `dfat_cikar` ile içerikteki fatura no/ETTN karşılaştırılır: aynıysa "· PDF ile doğrulandı", başka KAYITLI faturaysa ona bağlanır, kayıtlı değilse **işlenmemiş** + `uyari` ("İrsaliye X sistemde Y faturasında kayıtlı, bu PDF BAŞKA bir fatura — ÇİFT FATURALAMA ŞÜPHESİ") + başlıkta "N çift faturalama şüphesi" rozeti; metin çıkmazsa "· içerik doğrulanamadı". Test (`bt/srv.php` php -S router + curl gerçek multipart, soffice PDF): doğru dosya doğrulandı, farklı fatura no'lu dosya işlenmemiş + uyarı. Test (`php -S` gerçek multipart): CKI…5315.pdf → CKE…5034 işlenmiş (irsaliye no) · CKE…5034.pdf → işlenmiş · irsaliye adlı Karadeniz PDF'i → PDF içeriğinden işlenmiş · 0 uyarı. Test (MariaDB + `php -S` gerçek multipart): kg onarımı 2 kaydı düzeltti/800 kg'a dokunmadı/2. açılışta 0 · yeniden okuma KRI…25094'ü bağladı, mevcut "KARADENİZ DEMİR"e VKN yazdı, tekrarında yeni kayıt yok · kontrol 4 dosya → 1 işlenmiş/2 işlenmemiş/1 desteklenmeyen · aynı faturanın iki kopyası → 1 kaydedildi + 1 zaten · `../../config.php` yok sayıldı · taslak Ø12 26,400 t açıldı · tekil formda `26.400` → 26400 kg. |
| `tutanaklar.php` | Teslim tutanağı listesi (tonaj/bağ/evrak durumu). |
| `tutanak_form.php` | **Otomatik no** `{PROJE}-{TASKOD}-NNN` + dinamik kalem satırları. |
| `tutanak_detay.php` | Görüntüleme + **imzalı evrak yükleme** (`uploads/demir_tutanak/{id}/`). |
| `tutanak_pdf.php` | A4 yazdırılabilir tutanak (tarayıcı PDF kaydet). **ERN Taahhüt** logolu/adına (Taahhüt = Holding'in inşaat kolu; iade/hurda/icmal PDF'leri de öyle). |
| `tutanak_takip.php` | **Tutanak Takip defteri** (Excel "TUTANAK TAKİP" sayfası): firma bazında çap satırı hareket (teslim/iade). İçe aktar (tam yenileme, **evrak korunur**) + filtre + **satır ekle/düzenle/sil (modal)** + **satır bazında imzalı evrak yükleme** (`uploads/demir_tutanak_takip/{id}/`). Tablo `demir_tutanak_takip` (runtime, `evrak_url` kolonu). |
| `iade_tutanaklar.php` | **İade tutanağı** listesi (iade eden/teslim alan, tonaj, evrak). |
| `iade_form.php` | İade eden **zorunlu**, teslim alan **opsiyonel** (boş=depoya iade). Otomatik no `{PROJE}-{IADEEDEN_KOD}-IADE-NNN`. |
| `iade_detay.php` / `iade_pdf.php` | Görüntüleme + imzalı evrak (`uploads/demir_iade/{id}/`) / A4 PDF. |
| `taseron_bakiye.php` | **Net Elinde = Teslim Alınan + Devraldığı − İade Ettiği − Hurda Satışı** (çap bazında açılır; hurda **çaptan bağımsız** düşülür). Teslim/iade kaynakları: uygulama tutanakları **+ Tutanak Takip defteri** (firma adı eşleşir; aynı tutanak_no uygulamada varsa çift sayılmaz). Defterde irsaliye alanı başka firma adıyla başlayan teslimler (ör. YILDIZLAR ← "DENER U030") **Devraldığı** sayılır. Hurda CRUD (modal, otomatik no `{TASKOD}-HRD-NNN`) + kayıt listesi + **imza tutanağı** (`hurda_pdf.php`). Tablo `demir_hurda` (runtime + kurulum). |
| `_iade_ortak.php` | İade ortak: şema garantisi (`iade_semasi_kur`) + `iade_num` + `iade_no_uret`. |
| `icmal.php` / `icmal_pdf.php` | Gelen demir mutabakatı (çap+tedarikçi) + Excel/PDF. **Çap değerine tıklayınca popup** (AJAX `?cap_detay=`): o çaptaki sevkiyatlar→irsaliyeye (`sevkiyat_form.php?id=`), siparişler→(`siparis_detay.php?id=`) **o çap için gelen/kalan bakiye ile**, teslim tutanakları→(`tutanak_detay.php?id=`). |
| `zayiat.php` | **Demir Zayiat Takibi**: teorik metraj (proje×çap, elle, modal) vs teslim edilen (tutanaklar + Tutanak Takip defteri, tutanak_no dedup); zayiat/oran/limit % (varsayılan 3), LİMİT AŞIMI kırmızı. Tablo `demir_metraj` (runtime). |
| `raporlar.php` | Chart.js + **ExcelJS** (Özet/Aylık/Tedarikçi/**Proje**/Detay) + PDF (yazdırma penceresi). **Proje kırılımı**: proje bazlı doughnut + **Proje × Çap matris tablosu** (gelen ton, çap kolonları sıra no'ya göre) + Excel "Proje" sayfası. |
| `projeler.php` | Proje CRUD (kod+ad), **mükerrer önleme (kod VEYA ad)**. |
| `proje_detay.php` | Proje detayı: çap bazında gelen demir + siparişler+bakiye + sevkiyatlar. |
| `proje_disi.php` | Proje Dışı İşler (A.2 kantar farkı, A.3 transfer, A.4 laboratuvar). Excel içe aktar (tam yenileme). |
| `import.php` | "İNŞAAT DEMİRİ TAKİP" sayfasından sevkiyat içe aktarma. |
| `import_siparis.php` | "Sipariş Takip" sayfasından sipariş + sevkiyat bağlama. |
| `caplar/tedarikciler/taseronlar.php` | Tanım CRUD'ları. |
| `kurulum_demir.php` | Şema+seed + DB durum rozeti. |
| `_yakinda.php` | Ortak "Yakında" şablonu. |

**API**: `api/demir_okut.php` (AI OCR → kalemler), `api/demir_scan_kaydet.php`
(`uploads/demir/gorseller/`), `api/demir_pdf_kaydet.php` (`uploads/demir/belgeler/`).

---

## 6. Veritabanları

> **Canlıda 10 AYRI veritabanı vardır** — kural §0'da: her modül kendi DB'sinde (+ `takbulut_prekast`, 2026-11-01).
> `takbulut_beton` (beton) · `takbulut_demir` · `takbulut_seramik` · `takbulut_depo` ·
> `takbulut_akaryakit` · `takbulut_crm` · **`takbulut_it`** (IT Envanter) · **`takbulut_pts`**
> (Personel Takip — 2026-09-14'te IT'den ayrıldı, kendi `pts_personel` listesiyle). + **`takbulut_kamp`** (Kamp Takip, `KAMP_DB_NAME` — 2026-11-14).
> Tümü `config.php`'deki `DEMIR_DB_NAME`/`SERAMIK_DB_NAME`/`DEPO_DB_NAME`/`AKARYAKIT_DB_NAME`/`CRM_DB_NAME`/
> `IT_DB_NAME`/**`PTS_DB_NAME`** sabitleriyle etkinleştirilir; tek DB kullanıcısı hepsine yetkili.
> ⚠️ Bu sabitlerden biri **tanımsız kalırsa** ilgili modül sessizce **ana DB'ye** düşer ve veriler
> "kaybolmuş" görünür (tablolar önekli olduğu için çakışma olmaz, ama modül boş açılır).
> Aktif DB'yi ilgili modülün `kurulum_*.php` sayfasındaki **rozetten** görebilirsin
> (yeşil = ayrı DB, sarı = ana DB). Yedekleme **8 DB'yi birden** kapsar — ⚠ 2026-11-01'e kadar `yedek_db_listesi()` (`includes/yedekleme.php`) yalnız beton/demir/seramik/depo/akaryakıt'ı içeriyordu, **CRM · IT · PTS HİÇ yedeklenmiyordu**; eklendi (+ `prekast` satırı: yalnız `PREKAST_DB_NAME` CRM'den ayrı bir DB'yse yedeklenir, değilse DB adı tekilleştirmesi atlar — tabloları zaten CRM yedeğinde). **Yeni modül eklenince bu listeye satır ekle.**
>
> ✓ **Prekast kendi veritabanında** (`takbulut_prekast`, `PREKAST_DB_NAME`) — 2026-11-01'e kadar CRM'in
> veritabanını paylaşıyordu; `prekast/veritabani_tasi.php` ile kopyalanıp doğrulandı, CRM'deki eski kopyalar
> yedek alınarak silindi. Yedekleme onu ayrı dosya olarak alır.
> Prekast tabloları: `prekast_isler` · `prekast_gunluk` · **`prekast_icmal`** (kitabın İCMAL sayfasının
> birebir fotoğrafı; icmal ekranındaki "Excel (dosyadan)" görünümü bunu okur).

### Beton (`kurulum.php`)
Tanım tabloları (id/ad/aktif): beton_siniflari, katki_listesi, pompa_turleri, firmalar,
kivam_siniflari, parseller. Hiyerarşik: imalat_gruplari→ana_is_kalemleri, bloklar→kotlar.
`tedarikciler`(vkn), `projeler`(kod UNIQUE), `users`(role VARCHAR(40) [ROLLER] + **`modul_erisim`** [virgüllü modül listesi,
boş=tümü; runtime ALTER `modul_erisim_semasi()` + kurulum] + **`yetkiler`** [modül × işlem JSON matrisi, NULL = rol bazlı eski
davranış] + `unvan`; runtime `yetki_semasi()` + kurulum), **`irsaliyeler`** (~40 kolon:
tip/durum ENUM, kantar_net_*/kantar_farki, tüm tanım FK'leri, onay alanları, scan_image_url runtime),
`modul_ayarlar` (anahtar PK, ad, gizli, sira — modül adlandırma/gizleme; runtime `modul_ayar_semasi()` + kurulum),
`irsaliye_fotolar` (+ runtime `tur`/`okunan` — `blg_semasi_kur`), `audit_log` (JSON diff), **`faturalar`** (fatura_no UNIQUE, **tur** [beton|pompa|hizmet — `FAT_TUR`; pompa/hizmet mutabakata girmez], tarih, tedarikci_id, tutar, miktar_m3, ettn, irsaliye_adet, eksik_adet, dosya_url) + `irsaliyeler.fatura_id` bağı (runtime `fat_semasi_kur`). Seed admin: `tayyar_akbulut`/`admin`.

### Demir (`demir/kurulum_demir.php`) — `demir_` önekli, ayrı DB
- `demir_caplar` (ad, tip ENUM duz/kangal/hasir/spiral, **birim_agirlik kg/m**, **bag_kg**, sira)
- `demir_tedarikciler`, `demir_taseronlar` (**kod** = tutanak öneki), `demir_projeler` (kod UNIQUE)
- `demir_siparisler` (**ifs_siparis_no**, taseron_id, proje_id, **sozlesme_id**, durum) + `demir_siparis_kalemleri` (cap_id, miktar_ton)
- `demir_sevkiyatlar` (**ifs_siparis_no** [eşleşme anahtarı], scan_image_url, proje/taseron/tedarikci FK)
  + `demir_sevkiyat_kalemleri` (cap_id, **irsaliye_miktar**, **kantar_miktar**)
- `demir_tutanaklar` (tutanak_no, evrak_url) + `demir_tutanak_kalemleri` (irsaliye_no, cap_id, miktar_ton, bag_adeti)
- `demir_iade_tutanaklar` (iade_no, **iade_eden_id**, **teslim_alan_id** [NULL=depoya iade], proje_id, evrak_url) + `demir_iade_kalemleri` (cap_id, miktar_ton, bag_adeti). Runtime `iade_semasi_kur()` ile de oluşur (kurulum'a da eklendi).
- `demir_hurda` (taseron_id FK, tarih, **miktar_ton çaptan bağımsız**, aciklama): iş sonu hurda satışı; taşeron bakiyesinden düşülür. Runtime (`taseron_bakiye.php`) + kurulum.
- `demir_sozlesmeler` (sozlesme_no, taseron_id FK, proje_id, tarih, konu, aktif) + `demir_tutanaklar.sozlesme_id` bağı. Runtime (`sozlesmeler.php`) + kurulum.
- `demir_tutanak_takip` (runtime, `tutanak_takip.php` içinde CREATE IF NOT EXISTS): firma, sira, proje, tip (teslim/iade), tarih, irsaliye_no, tutanak_no, cap_label, miktar_ton (iade negatif), bag. Excel "TUTANAK TAKİP" sayfasından tam yenileme.
- `demir_proje_disi` (runtime, `proje_disi.php` içinde CREATE IF NOT EXISTS): tip A.2/A.3/A.4, proje/hedef_proje, firma/hedef_firma, cap_mm, adet, boy, metraj_ton, kantar_farki

Çap seed (teorik kg/m ≈ 0.006165×d²): Ø8..Ø32 (duz), Q10/12/14 Kangal, Spiral Ø10/12, Çelik Hasır Q188/Q257.

> **Not**: `demir_sevkiyatlar.siparis_id` FK var ama kullanılmıyor — sipariş↔sevkiyat eşleşmesi
> **`ifs_siparis_no` string alanı** üzerinden yapılır.

---

## 7. Önemli İş Akışları

### Beton tarama motoru (`hizli_tarama.php`)
jsQR 1.4 (QR) + @zxing/library 0.21.3 (DataMatrix/E1, Safari/Firefox) + pdfjs-dist 3.11 (PDF render)
+ tesseract.js 5 (tur OCR) + native BarcodeDetector (Chrome/Edge tercih). Akış: **Karekod → OCR →
AI (3 kademe)**. Sağdaki QR = GİB JSON (no/tarih/plaka/vkntckn/ettn); soldaki DataMatrix = E1 reçete.
VKN ile tedarikçi eşleşir; eksik alanlar `api/ai_okut.php` ile tamamlanır; düzenlenebilir tabloya
doldurulup `api/hizli_kaydet.php` ile toplu kaydedilir. Düşük-güven satırlarına ⚠/AI rozeti.

### Demir sevkiyat girişi (3 yöntem)
1. Manuel (çap bazında irsaliye+kantar, fark otomatik).
2. Excel içe aktarma (`import.php`): "İNŞAAT DEMİRİ TAKİP" sayfası; dinamik kolon algılama; çap çiftleri
   (irsaliye col, kantar col+1); tedarikçi/proje/taşeron get-or-create; **mükerrer irsaliye no atlanır**.
3. Karekod+AI: demir irsaliyesi = **beton ile aynı GİB QR** (tek QR, DataMatrix YOK). QR başlığı doldurur,
   `api/demir_okut.php` (AI) çap/miktar/sipariş çıkarır, görüntü `uploads/demir/`'e kaydedilir.

### Sipariş ↔ Sevkiyat bakiye
Eşleşme `sevkiyat.ifs_siparis_no == siparis.ifs_siparis_no`. Gelen = eşleşen sevkiyat kalemleri toplamı;
kalan = sipariş − gelen. `import_siparis.php` teslimat satırlarındaki irsaliye no ile sevkiyatların boş
`ifs_siparis_no`'sunu doldurarak bağlar.

### Çap eşleştirme normalizasyonu (ÖNEMLİ)
- `norm_cap()` / `capMatch()` / `capId()`: label'dan `(\d+)` sayı + tip çıkarır.
- **Türkçe İ/I/ı/i → tek 'I'** (mb_strtoupper "Çelik"→"ÇELIK" ama Excel "ÇELİK" → normalize ile eşleşir).
- Tip: `KANGAL`→kangal, `/` içeriyorsa (Q188/188)→hasir, `SPIRAL`→spiral, aksi→duz.
- Önce (sayı+tip), bulamazsa yalnız sayı ile eşleştir.

### Tutanak numaralandırma
`{PROJE_KOD}-{TASERON_KOD}-{NNN}` (ör. U030-DNR-005). Önekteki max sıra +1, 3 hane. Düzenlemede sabit.
İade tutanağı: `{PROJE_KOD}-{IADEEDEN_KOD}-IADE-{NNN}` (ör. U030-OSM-IADE-001).

### İade tutanağı & taşeron bakiye & hurda
Bir taşeronun iş sonunda elinde kalan demiri iade etmesi (ör. Osman Camcı 5 t iade → Dener'e). **İade eden**
zorunlu, **teslim alan** opsiyonel (boş=depoya/şirkete iade). Ayrıca teslim edilen demirin bir kısmı iş sonunda
**hurda olarak satılabilir** (`demir_hurda`): tonaj bazında, **çaptan bağımsız** düşüm. `taseron_bakiye.php`:
**Net Elinde = Σ teslim tutanağı (taseron_id) + Σ devraldığı (teslim_alan_id) − Σ iade ettiği (iade_eden_id) − Σ hurda**.
Çap kırılımı teslim/devir/iade için verilir; hurda çap detayında ayrı satır olarak (sarı) gösterilir.

### uploads klasör yapısı
- Beton: `uploads/images/` (scan), `uploads/pdf/`, `uploads/irsaliye_fotolar/`, `uploads/irsaliye_{id}/`, `uploads/faturalar/{Y}/{m}/`, `uploads/belge_bekleyen/` (eşleşmeyen belgeler, 7 gün).
- **Demir (ayrı)**: `uploads/demir/gorseller/`, `uploads/demir/belgeler/`, `uploads/demir_tutanak/{id}/`, `uploads/demir_iade/{id}/`, `uploads/demir_tutanak_takip/{tutanak_no}/`, `uploads/demir_hurda/{id}/`, `uploads/demir_sozlesme/{id}/`.
- Görseller **dosya olarak** tutulur; DB'ye yalnızca göreli URL yazılır (DB boyutu şişmez).
- **CRM**: `uploads/crm_ariza/{ariza_id}/` (arıza başına çoklu belge/fotoğraf; kayıtlar `crm_ariza_belgeler`).
- **Akaryakıt**: `uploads/akaryakit_cikis/{id}/` (imzalı çıkış fişi) · `uploads/akaryakit_giris/{id}/` (mazot giriş irsaliyesi/faturası).
- **IT Envanter**: `uploads/it_envanter/{cihaz_id}/` (cihaz fotoğrafı, alış faturası, garanti belgesi, imzalı zimmet/iade/transfer/hurda tutanağı; kayıtlar `it_belgeler`, `tur` = IT_BELGE_TUR anahtarı ('zimmet' | 'iade' | 'transfer' | 'hurda' → imzalı tutanak, 'fatura', 'belge'), `hareket_id` = belgenin ait olduğu zimmet/iade dönemi — bir dosya birden çok cihaza bağlı olabilir, diskten yalnız SON bağ koptuğunda silinir).
- **IT sahipsiz dosya temizliği**: `it/dosya_temizlik.php` yalnız `uploads/it_envanter/` + `uploads/it_form_bekleyen/` tarar; kayda bağlı hiçbir dosyayı silmez.
- **IT form aktarımı (geçici)**: `uploads/it_form_bekleyen/` — yüklenen tahsis formları ön izleme adımı
  boyunca burada bekler; aktarımda cihaza belge olarak kopyalanır ve silinir (2 günden eski artıklar
  bir sonraki yüklemede temizlenir). `.gitignore`'da.
- **Kamp**: `uploads/kamp/ziyaret/{id}/<24 hex>.<ext>` (ziyaretçi kimlik görüntüsü + imzalı olay tutanağı taraması — doğrudan bağlantı verilmez, `kamp/ziyaretler.php?foto=` [`&tur=tutanak`] ile oturum açmış kullanıcıya) · `uploads/kamp/bekleyen/` (Excel aktarımı, 2 gün).
- **PTS**: `uploads/pts/gecis/{Y-m-d}/{hareket_id}.jpg` (kart okutma anındaki kamera görüntüsü; DB'de yalnız
  göreli yol durur, `uploads/pts/` `.gitignore`'da — yazılamazsa geçiş yine kaydedilir).
- `uploads/.htaccess` PHP çalıştırmayı engeller (alt klasörlere de uygulanır).

---

## 8. Konvansiyonlar & Dikkat Edilecekler

- **Güvenlik**: her sorgu prepared statement; her çıktı `h()`; ORDER BY için **whitelist** (asla ham input).
  Rol kontrolü `require_auth([...])` + `can_*()`. AI SQL (`ai_asistan.php`) yalnız SELECT + kelime filtresi.
  **CSRF**: tek küresel token (`csrf_token()`/`csrf_ok()` functions.php); `header.php` çıktı tamponu
  (`csrf_ob_inject`) tüm `<form method=post>`'a otomatik `<input name=csrf>` ekler; `auth.php` giriş yapmış
  kullanıcının POST'unu merkezi doğrular (419). `/api/` yolları muaf (SameSite=Lax + require_auth). login.php muaf.
- **Mükerrer önleme**: tanımlarda UPPER karşılaştırma; kullanımda ise silme engeli. Projeler: kod VEYA ad.
- **Demir sayfası şablonu**: başta `$rootPath='../'` + `require ../includes/...` + `require_auth(...)` +
  `require ../includes/db_demir.php`; sonunda `require ../includes/footer.php`.
- **Türkçe sayı**: virgül ondalık (`str_replace(',','.')` parse; `number_format(...,',','.')` göster).
- **Excel başlık/sayfa eşleme (depo deseni)**: sayfa adı **içerir** mantığıyla bulunur ("KARTAL-BATIYAKASI SARF
  MALZEME" → SARF MALZEME) ve bir sayfa **yalnız bir türe** atanır ("TAŞERON MALZEME GİRİŞ", "MALZEME GİRİŞ"i de
  içerdiğinden çift aktarım olurdu). Sütunlar sabit indeksle DEĞİL başlık metninden bulunur (`dpHarita`), bir sütun
  tek alana bağlanır. `dpNorm()` Türkçe harfleri ASCII'ye katlar (İIış→I, Ş→S, Ğ→G, Ü→U, Ö→O, Ç→C) — aksi halde
  'DEMİRBAŞLAR' ile 'DEMIRBAS' eşleşmez ve arama sessizce boş döner.
- **Excel içe aktarma**: `SimpleXLSX::parse` + `rows($sheetIndex, $limit)` (bellek için limit ver;
  formüllü sayfalar 1M satır bildirebilir). Sayfayı isimle bul, başlık satırını içerikle tespit et.
- **Deploy sonrası**: kod değişikliği canlıya gitmesi için deploy2.php URL'si çalıştırılmalı.
  Yeni tablo gerekiyorsa ilgili `kurulum_*.php` bir kez açılmalı (veya sayfa runtime CREATE eder).

---

## 9. Bu Oturumda Yapılanlar (Süreç Geçmişi)

**Beton/altyapı iyileştirmeleri:**
- Oturum süresi sabiti (`SESSION_LIFETIME`) + idle timeout + topbar geri sayım sayacı.
- İrsaliye listesinde sütun başlığına tıklayarak whitelist sıralama.
- Login ekranı yeniden tasarım (iki beyaz ERN logo `uploads/`'tan, dalga animasyonu, dev kredisi).
- Alt klasör (demir/) login yönlendirmesi 404 bug'ı düzeltildi (`$rootPath` kullanımı).
- Hızlı taramaya 3 kademeli okuma (Karekod→OCR→AI) + cross-browser DataMatrix (zxing) + satır doğrulama.

**Demir modülü (sıfırdan kuruldu):**
- Ayrı DB (`db_demir.php`) + şema (`kurulum_demir.php`) + modül banner/menü.
- Faz 1: Tanımlar (çap/tedarikçi/taşeron) + Sevkiyat + kantar farkı + İcmal.
- Faz 2: Excel içe aktarma + Sipariş+bakiye + Tutanak+PDF+imzalı evrak + Excel/PDF dışa aktarma +
  Karekod+AI ile sevkiyat.
- Raporlar (ExcelJS+PDF), Projeler tanımı + proje detay, Sipariş Takip içe aktarma,
  Proje Dışı İşler (A.2/A.3/A.4), demir görsellerini ayrı klasöre alma.

---

## 10. Yapılacaklar / Backlog (Sonraki Adımlar)

> Önce mevcut **web projesi bitirilecek**; aşağıdakiler sıraya alınmıştır.

### 0) WhatsApp grup bağlantısı (BEKLEMEDE — kullanıcı haber verecek)
- **Telegram köprüsü KURULDU** (`whatsapp/api/telegram_al.php`): risksiz ara çözüm — mesajlar WhatsApp'tan
  'Paylaş→Telegram→bot' ile iki dokunuşta iletilir, görseller tam kalite düşer. Aktifleştirme: BotFather'dan
  bot + `TELEGRAM_BOT_TOKEN` + setWebhook (uç dosyanın başındaki yorumda adım adım).
- **Karar verildi:** Baileys ile gruba bağlanılacak (WhatsApp Web protokolü, VPS'te Node dinleyici).
  Kullanıcının **data hattı** aday numara — SMS doğrulaması alabiliyorsa kullanılacak; uygun zamanda
  test edip haber verecek. O güne dek **elle yapıştırma** akışı kullanılıyor (çalışıyor, AI doğruluğu
  gerçek kantar fişiyle %98+ doğrulandı).
- **Hazır bekleyen altyapı:** `whatsapp/api/mesaj_al.php` (MESAJ_TOKEN'lı webhook, Meta formatı dahil),
  görsel işleme + `meta_medya_indir()`. Yazılacak tek parça: Baileys Node servisi
  (yalnız DİNLER, mesaj göndermez; oturum diske; QR ile eşleşme; ayrı SIM şart — ban riski).
- Kurulum sırası: SIM'de WhatsApp aktive → numara gruba eklenir → Node servisi yazılır/başlatılır →
  QR taratılır. Dinleyen telefon arada Wi-Fi'a bağlanmalı (14 gün kuralı).

### A) Mobil Uygulama — iOS & Android (ERTELENDİ, web bitince)
- **Yaklaşım:** Mevcut siteyi (ernsaha.com.tr/beton/) **Capacitor WebView wrapper** ile native kabuğa sarmak
  (kod yeniden yazılmaz, içerik sunucudan gelir → her deploy otomatik yansır; yalnız ikon/izin/isim
  değişince mağaza güncellemesi gerekir). Alternatifler: PWA "ana ekrana ekle" (en ucuz, mağazasız) /
  React Native-Flutter (en pahalı, API gerektirir — şu an gereksiz).
- **Kritik özellik:** Hızlı Tarama (QR/DataMatrix/OCR kamera) → iOS WKWebView (iOS 14.3+) ve Android WebView
  `getUserMedia` destekler; native kamera izinleri ayarlanacak (`NSCameraUsageDescription` vb.).
- **Kullanıcının cihazları (test/build tam kapalı):** MacBook Air **M2** (Xcode build/imzalama), **iPhone 11**
  (iOS test), **Realme 11 Pro+ 5G** + **Lenovo Tab 11** (Android telefon/tablet test).
- **Maliyet:** Google Play tek sefer **$25**, Apple Developer yıllık **$99**. Mağazasız ücretsiz test mümkün
  (Xcode ile iPhone'a, APK ile Android'e doğrudan kurulum). Öneri: önce ücretsiz test → sonra Play → sonra App Store.
- **Ek (opsiyonel):** Push bildirim (FCM + APNs) — "onay bekleyen irsaliye" vb.; temel offline önbellek.

### A2) Drive yedeği — kendi Google client ID'si (BEKLEMEDE, kullanıcı "sonra yaparız" dedi)
- 2026-11-01 kurulum TAMAM: aaPanel → Görev Zamanlama "ERN Drive Yedek" her gün 03:30, ilk çalıştırma
  `rclone kodu=0`, Drive'da `ERN-Sistem-Yedek` (176 dosya). Ama rclone'un **ORTAK client ID'si 2026 içinde
  kapatılacak** (rclone config uyarısı) — o gün kart kırmızıya döner.
- Yapılacak: Google Cloud Console'da `ERN Yedek` projesi AÇILDI, Drive API + OAuth (External) kuruldu ama
  **Branding tamamlanmadığı için "Publish app" yapılamadı** (Testing'de kalırsa token 7 günde düşer).
  Sıra: Branding (app name + 2 e-posta, Save) → Audience → Publish app → Clients → Desktop app → id/secret
  → ⚠ drive.file her uygulamaya yalnız KENDİ dosyalarını gösterir: önce Drive'daki klasörü
  `ERN-Sistem-Yedek-eski` yap → sunucuda `rclone config` → `e` → `ernyedek` → id/secret → token yenile
  (Windows'ta sunucunun verdiği YENİ `rclone authorize` satırı; "doğrulanmamış uygulama" → Gelişmiş → devam).

### A3) Kamp gece güvenliği + Kamera İzleme modülü (BEKLEMEDE — kullanıcı bilgi verecek, 2026-11-14)
- **Neden:** staff binasına gece ~03:00'te kamp dışından izinsiz bir kişi alınmış, kimin aldığı tespit
  edilememiş; polis çağrılarak kayıt altına alındı. Olay sırasında bir sağlık sorunu, yangın ya da taciz
  iddiası olsaydı herkes zan altında kalırdı. **Hedef:** gece kampa/staff'a giren-çıkan her kişi
  (kim, saat kaçta, kimin misafiri) **kanıtlanabilir** olsun ve izinsiz giriş **anında** fark edilsin.
- **Önerilen sıra** (kullanıcı onayı olmadan başlanmaz; aşağıdaki 5 soru cevaplanınca):
  1. ✅ **YAPILDI (2026-11-14)** — Kamp modülüne ZİYARETÇİ / MİSAFİR DEFTERİ (bkz. §1 Kamp Takip). Plan: giriş saati · çıkış
     saati · ziyaretçi ad/kimlik · kimin misafiri (kamp kişisi) · onaylayan · gece kalış izni. Gece kuralı:
     belirli saatten sonra (ör. 23:00–06:00) misafir girişi yalnız onaylı; açık kalan (çıkışı yazılmamış)
     ziyaretçi dashboard'da kırmızı.
  2. **Staff giriş kapısına kart okutma** — PTS kiosk/ArUco altyapısı hazır; kamp için ayrı geçiş noktası
     (yön sabit), gece geçişleri raporu. Kart okutmayan giriş = kamera olayıyla karşılaştırılır.
  3. **Ayrı "Kamera İzleme" modülü** (§0: kendi DB `KAMERA_DB_NAME`, kendi uploads): Dahua NVR + kanal
     tanımları (IT Envanter'den tek yönlü "aktar" köprüsü), canlı izleme (RTSP → go2rtc/MediaMTX → WebRTC;
     şantiyede sürekli açık mini PC + WireGuard/Tailscale, **NVR'ye port açılmaz**), olay defteri (fotoğraf ·
     kamera · saat · "görüldü/işlendi" · not).
  4. **Uyarı kuralları**: ilk adım **insan algılama + saat kuralı** ("gece staff kapısında insan → uyarı",
     yüz tanımaz, biyometrik değil); NVR WizSense/WizMind ise **yabancı yüz (stranger)** olayı da alınır
     (⚠ KVKK: biyometrik veri — açık rıza + aydınlatma, hukuk onayı olmadan yüz veritabanı kurulmaz).
     Uyarı kanalı: sistem ekranı + Telegram (bot altyapısı `whatsapp/api/telegram_al.php`'de var).
  5. **Kanıt saklama**: NVR kayıt süresi (en az 30 gün) kontrol edilir; olay fotoğrafları silinmez, olay
     defteri ziyaretçi defteri + kart geçişleriyle aynı zaman çizelgesinde gösterilir.
- **Kullanıcıdan beklenen bilgiler:** (1) NVR ve kamera modelleri (yapay zekâ/yüz tanıma var mı) ·
  (2) kanal sayısı, staff kapısı/koridor kamerası var mı · (3) şantiyede sürekli açık bilgisayar konabilir mi,
  NVR internete nasıl çıkıyor · (4) uyarı nereye (ekran/Telegram/e-posta), gece kime gitsin ·
  (5) yüz tanıma için KVKK onayı alınabilir mi, yoksa insan algılama + saat kuralıyla mı başlansın.

### B) Beton — açık işler
- **PRP Bina Üstyapı canlı zayiat:** `prp_ustyapi.php`'de SAHADA DÖKÜLEN'i gerçek irsaliyelerden (blok/kot/imalat)
  otomatik çekip ZAİYAT ORANI'nı canlı hesaplamak; %5 (fore kazık %15) limit aşımını kırmızı göstermek.
- **İcmal düzenlenebilir (opsiyonel):** `icmal_beton.php`'yi elle satır ekle/düzenle yapmak (kullanıcı "kullanıcı tanımlı"
  ile bunu kastettiyse).

### C) Demir — açık işler
- **Demir şablonu karşılaştırması:** Demir Takip Excel şablonundaki sekmeleri sistemle karşılaştırıp eksik olanları
  (varsa) beton'daki `metraj_takip.php`/`storeImalatSheets()` deseniyle eşitlemek.

---

*Bu dosya proje büyüdükçe güncellenmeli. Yeni modül/sayfa eklerken ilgili bölüme işle.*
