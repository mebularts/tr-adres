# Checkout Demo

Adres dropdown zinciri örneği. Varsayılan olarak `TR_ADRES_BASE_URL` (veya yoksa GitHub Pages) üzerinden okur.

## Çalıştırma
```bash
php -S 127.0.0.1:8000 -t examples/checkout/public
```
Tarayıcıdan `http://127.0.0.1:8000`.

## Endpointler
- `api.php?op=iller`
- `api.php?op=ilceler&il=34`
- `api.php?op=mahalleler&ilce=3401`
- `api.php?op=yollar&ilce=3401&mahalle=340101` (mahalle opsiyonel; verilirse filtreler)

## Klasörler
- `public/index.php`  → HTML form
- `public/api.php`    → JSON endpoint (TrAdres::auto)
- `public/assets/app.js` ve `style.css`
