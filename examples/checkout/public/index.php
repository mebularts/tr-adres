<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>tr-adres | Checkout Demo</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="page">
    <header class="hero">
        <div class="eyebrow">@mebularts · PHP 8+</div>
        <h1>İl → İlçe → Mahalle → Yol zinciri</h1>
        <p>Veriler statik JSON API'den gelir (TR_ADRES_BASE_URL veya varsayılan GitHub Pages). Seçimleri doldur, formu gönder, seçilen id'leri hemen gör.</p>
    </header>

    <section class="card">
        <form id="checkout" class="form">
            <div class="grid">
                <label class="field">
                    <span>İl</span>
                    <select id="il" name="il_id" required></select>
                </label>
                <label class="field">
                    <span>İlçe</span>
                    <select id="ilce" name="ilce_id" required disabled></select>
                </label>
                <label class="field">
                    <span>Mahalle</span>
                    <select id="mahalle" name="mahalle_id" required disabled></select>
                </label>
                <label class="field">
                    <span>Yol (Cadde/Sokak)</span>
                    <select id="yol" name="yol_id" required disabled></select>
                </label>
            </div>

            <label class="field">
                <span>Adres detayı</span>
                <input id="adres_detay" name="adres_detay" placeholder="Örn: No:12 D:5">
            </label>

            <div class="actions">
                <button type="submit">Devam</button>
                <small class="hint">Backend endpoint: <code>examples/checkout/public/api.php</code></small>
            </div>
        </form>
    </section>

    <section class="card">
        <header class="section-head">
            <div>Gönderilen veri</div>
            <small>Form submit olduğunda güncellenir</small>
        </header>
        <pre id="debug" class="debug">Bekleniyor...</pre>
    </section>
</main>

<script src="assets/app.js" defer></script>
</body>
</html>
