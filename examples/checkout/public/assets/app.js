const qs = (sel) => document.querySelector(sel);
const $il = qs('#il');
const $ilce = qs('#ilce');
const $mahalle = qs('#mahalle');
const $yol = qs('#yol');
const $debug = qs('#debug');
const $form = qs('#checkout');

const api = async (op, params = {}) => {
    const url = new URL('api.php', window.location.href);
    url.searchParams.set('op', op);
    Object.entries(params).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') {
            url.searchParams.set(k, v);
        }
    });

    const res = await fetch(url.toString(), {headers: {'Accept': 'application/json'}});
    if (!res.ok) {
        const err = await res.json().catch(() => ({}));
        throw new Error(err.error || 'Beklenmeyen cevap');
    }
    return res.json();
};

const fillSelect = (el, items, placeholder) => {
    el.innerHTML = '';
    const opt0 = document.createElement('option');
    opt0.value = '';
    opt0.textContent = placeholder;
    el.appendChild(opt0);

    items.forEach((item) => {
        const opt = document.createElement('option');
        opt.value = String(item.id);
        opt.textContent = item.ad;
        el.appendChild(opt);
    });
};

const lock = (el, locked = true) => {
    el.disabled = locked;
    if (locked) el.value = '';
};

const showDebug = (payload) => {
    $debug.textContent = JSON.stringify(payload, null, 2);
};

const currentPayload = () => ({
    il_id: $il.value || null,
    ilce_id: $ilce.value || null,
    mahalle_id: $mahalle.value || null,
    yol_id: $yol.value || null,
    adres_detay: qs('#adres_detay').value || null,
});

const bootstrap = async () => {
    lock($ilce, true);
    lock($mahalle, true);
    lock($yol, true);
    showDebug(currentPayload());

    try {
        const iller = await api('iller');
        fillSelect($il, iller, 'İl seçin');
        lock($il, false);
    } catch (e) {
        showDebug({error: e.message});
    }
};

$il.addEventListener('change', async () => {
    lock($ilce, true);
    lock($mahalle, true);
    lock($yol, true);
    showDebug(currentPayload());
    const il = $il.value;
    if (!il) return;
    try {
        const ilceler = await api('ilceler', {il});
        fillSelect($ilce, ilceler, 'İlçe seçin');
        lock($ilce, false);
    } catch (e) {
        showDebug({error: e.message});
    }
});

$ilce.addEventListener('change', async () => {
    lock($mahalle, true);
    lock($yol, true);
    showDebug(currentPayload());
    const ilce = $ilce.value;
    if (!ilce) return;
    try {
        const mahalleler = await api('mahalleler', {ilce});
        fillSelect($mahalle, mahalleler, 'Mahalle seçin');
        lock($mahalle, false);

        // İlçe seçilince yolları da çekiyoruz (mahalle filtre opsiyonel)
        const yollar = await api('yollar', {ilce});
        fillSelect($yol, yollar, 'Yol (cadde/sokak) seçin');
        lock($yol, false);
    } catch (e) {
        showDebug({error: e.message});
    }
});

$mahalle.addEventListener('change', async () => {
    lock($yol, true);
    showDebug(currentPayload());
    const ilce = $ilce.value;
    const mahalle = $mahalle.value;
    if (!ilce) return;
    try {
        const yollar = await api('yollar', {ilce, mahalle});
        fillSelect($yol, yollar, 'Yol (cadde/sokak) seçin');
        lock($yol, false);
    } catch (e) {
        showDebug({error: e.message});
    }
});

$yol.addEventListener('change', () => showDebug(currentPayload()));
$form.addEventListener('submit', (evt) => {
    evt.preventDefault();
    showDebug({...currentPayload(), submitted_at: new Date().toISOString()});
});

bootstrap();
