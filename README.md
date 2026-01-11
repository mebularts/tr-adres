# mebularts/tr-adres

Türkiye il → ilçe → mahalle → yol (cadde/sokak) zincirini **SQL import gerektirmeden** kullandıran PHP 8+ kütüphanesi. Varsayılan veri kaynağı ücretsiz statik JSON API’dir (GitHub Pages): `https://mebularts.github.io/tr-adres-api`.

Geliştirici: **@mebularts**

## Hızlı Başlangıç
```bash
composer require mebularts/tr-adres
```
```php
use Mebularts\TrAdres\TrAdres;

$tr = TrAdres::auto(); // TR_ADRES_BASE_URL varsa kullanır, yoksa varsayılan GitHub Pages

$iller       = $tr->iller();                 // [{id, ad, plaka}]
$ilceler     = $tr->ilceler(34);             // [{id, il_id, ad}]
$mahalleler  = $tr->mahalleler(3401);        // [{id, il_id, ilce_id, ad}]
$yollar      = $tr->yollarByIlce(3401);      // [{id, il_id, ilce_id, mahalle_id, ad, tip}]
$yollarMfilt = $tr->yollarByIlce(3401, 340101);

// Üstü/altı opsiyonu
$illerUpper = $tr->iller('upper'); // TR İ/ı kurallı üst metin
```

### Çevre Değişkenleri
- `TR_ADRES_BASE_URL` (opsiyonel): Statik JSON API base URL. Varsayılan: `https://mebularts.github.io/tr-adres-api`
- `TR_ADRES_CACHE_DIR` (opsiyonel): Dosya cache dizini. Varsayılan: `sys_get_temp_dir()/tr-adres-cache`
- `TR_ADRES_CACHE_TTL_DAYS` (opsiyonel): Cache ömrü (gün). Varsayılan: `30`

### Checkout Örneği
Tam çalışan demo `examples/checkout` içinde.
```bash
php -S 127.0.0.1:8000 -t examples/checkout/public
```
- `examples/checkout/public/index.php`: HTML form + dropdown zinciri
- `examples/checkout/public/api.php`: `op=iller|ilceler|mahalleler|yollar` JSON endpoint’i
- JS: `examples/checkout/public/assets/app.js`
- CSS: `examples/checkout/public/assets/style.css`

Sayfa açılınca iller yüklenir, il seçildiğinde ilçe, ilçe seçildiğinde mahalle+ilgili yollar çekilir. Form gönderildiğinde seçilen `il_id, ilce_id, mahalle_id, yol_id` ekranda gösterilir.

## Self-host / GitHub Pages
- Varsayılan API: `https://mebularts.github.io/tr-adres-api`
- Kendi sunucunuz: `tr-adres-api` reposundaki `docs/v1` klasörünü sunucunuza kopyalayın ve `TR_ADRES_BASE_URL` olarak yeni kökü ayarlayın.
- Örnek kopyalama: `php bin/tr-adres publish:api --to=/var/www/html/tr-adres` (bu repo içindeki örnek küçük veri ile çalışır; tam veri için `tr-adres-api` kullanın).

## CLI
```bash
tr-adres help
tr-adres api:ping [--base-url=...]
tr-adres cache:clear
tr-adres publish:api --to=PATH [--from=PATH]   # docs/v1 örneklerini kopyalar
```

## API Formatı (v1)
- `/v1/meta.json`
- `/v1/iller.json`
- `/v1/ilceler/by-il/{IL_ID}.json`
- `/v1/mahalleler/by-ilce/{ILCE_ID}.json`
- `/v1/yollar/by-ilce/{ILCE_ID}.json` (gerekirse `mahalle_id` ile filtrelenir)

`yol` = cadde/sokak/bulvar vb. üst başlığı. API kanonik olarak titlecase döner; kütüphane `case='upper'` ile TR uyumlu üst metin üretebilir.

## SQL Dump → Statik JSON Üretimi
Elinizdeki büyük SQL dump’lardan (titlecase ve/veya uppercase) statik API üretmek için:
```bash
python tools/generate_api.py \
  --titlecase /path/titlecase_data.sql \
  --uppercase /path/uppercase_data.sql \
  --out docs/v1
```
- SQL yolları argümanla verilir, kodda hardcode yok.
- Script büyük dosya uyumlu (stream okuma, NDJSON ara dosyaları, id bazlı dedup; titlecase öncelikli).
- Çıktı `meta.json`, `iller.json`, `ilceler/by-il/*.json`, `mahalleler/by-ilce/*.json`, `yollar/by-ilce/*.json` olarak yazılır.

Tam veri yayınlamak için ayrı repo: **mebularts/tr-adres-api** (`docs/` klasörü GitHub Pages kaynağı). Bu paketteki `docs/v1` yalnızca küçük örnek veri içerir.

## Test ve Kalite
```bash
composer install
composer test
```
Testler:
- Türkçe upper normalizasyonu (İ/ı)
- Remote repository cache davranışı (HTTP mock)
- Facade uç noktalarının doğru bağlanması ve mahalle filtresi

## Lisans
MIT — bkz. `LICENSE`
