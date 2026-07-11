const POS = {
    cart        : [],
    lastBarcode : '',
    lastScanTs  : 0,
    scanBuffer  : '',
    scanTimer   : null,
    currentSale : null,   // data setelah checkout berhasil
    strukWidth  : 80,
    recentScans : [],     // riwayat scan terakhir (maks 5)
    camScanner  : null,   // instance Html5Qrcode yang sedang aktif
    camFacingMode: 'environment', // 'environment' = kamera belakang, 'user' = depan
    camBusy     : false,  // cegah double-trigger saat 1 barcode kedetect
    camReady    : false,  // false selama masa "pemanasan" kamera (cegah baca barcode lama yg masih nyangkut di frame)
    camWarmupTimer: null,
    lastAction  : null    // untuk fitur "Urungkan" — { type:'new'|'increment', product_id, prevQty }
};

// ── INIT ──
document.addEventListener('DOMContentLoaded', function () {
    setupHardwareScanner();
    setupBarcodeInput();
    renderCart();

    // Fokus otomatis ke input barcode HANYA di desktop.
    // Di HP jangan dipaksa fokus supaya keyboard virtual tidak muncul sendiri.
    if (!isMobileViewport()) {
        document.getElementById('barcode-input')?.focus();
    }

    // Buka "kunci" audio browser begitu ada sentuhan/klik pertama,
    // supaya bunyi beep bisa langsung terdengar (aturan autoplay HP/Safari).
    // Sekadar resume() saja kadang tidak cukup di iOS Safari — perlu benar-benar
    // menjalankan oscillator (walau volumenya 0) dalam gesture yang sama.
    const unlockAudioOnce = () => {
        const ac = getAudioCtx();
        if (!ac) return;
        try {
            const osc = ac.createOscillator();
            const gn  = ac.createGain();
            gn.gain.value = 0;
            osc.connect(gn); gn.connect(ac.destination);
            osc.start(ac.currentTime);
            osc.stop(ac.currentTime + 0.01);
        } catch (e) {}
    };
    document.addEventListener('touchstart', unlockAudioOnce, { once: true, passive: true });
    document.addEventListener('click', unlockAudioOnce, { once: true });

    console.log('POS v4.3 ready — USB/BT scanner + kamera HP + foto produk');
});

// ── Deteksi viewport HP (dipakai supaya keyboard tidak muncul otomatis) ──
function isMobileViewport() {
    return window.matchMedia('(max-width: 768px)').matches;
}

// Fokus ke input barcode, tapi hormati aturan "jangan paksa keyboard muncul di HP"
function focusBarcodeInputSmart() {
    if (isMobileViewport()) return;
    document.getElementById('barcode-input')?.focus();
}


// HARDWARE SCANNER (USB HID & Bluetooth HID)

function setupHardwareScanner() {
    document.addEventListener('keydown', function (e) {
        // Abaikan kalau fokus di input lain (kecuali barcode-input)
        const activeEl = document.activeElement;
        const ignoredIds = ['customer-name','uang-diterima','payment-method'];
        if (ignoredIds.includes(activeEl?.id)) return;

        // Kalau fokus di barcode-input, biarkan browser handle sendiri
        if (activeEl?.id === 'barcode-input') return;

        if (e.key === 'Enter') {
            const code = POS.scanBuffer.trim();
            POS.scanBuffer = '';
            clearTimeout(POS.scanTimer);
            if (code.length >= 3) {
                e.preventDefault();
                handleBarcodeScan(code);
            }
            return;
        }

        if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            POS.scanBuffer += e.key;
            clearTimeout(POS.scanTimer);
            POS.scanTimer = setTimeout(() => { POS.scanBuffer = ''; }, 100);
        }
    });
}

function setupBarcodeInput() {
    const inp = document.getElementById('barcode-input');
    if (!inp) return;

    inp.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchBarcode();
        }
    });

    // Bluetooth scanner kadang inject cepat ke input aktif
    let prevLen = 0;
    inp.addEventListener('input', function () {
        const val = inp.value;
        // Kalau bertambah ≥6 karakter sekaligus → dari scanner
        if (val.length - prevLen >= 6) {
            clearTimeout(POS.scanTimer);
            POS.scanTimer = setTimeout(() => {
                const code = inp.value.trim();
                if (code.length >= 3) {
                    inp.value = '';
                    prevLen = 0;
                    handleBarcodeScan(code);
                }
            }, 80);
        }
        prevLen = inp.value.length;
    });
}


// BARCODE SEARCH
function searchBarcode() {
    const inp = document.getElementById('barcode-input');
    const code = inp?.value.trim();
    if (!code) { showNotif('Masukkan barcode terlebih dahulu', 'warning'); return; }
    inp.value = '';
    handleBarcodeScan(code);
}

async function handleBarcodeScan(barcode) {
    const now = Date.now();

    // ── LIPAT-GANDA: scan barcode yg sama dalam 3 detik → tambah qty ──
    const isRepeat = (barcode === POS.lastBarcode && now - POS.lastScanTs < 3000);
    POS.lastBarcode = barcode;
    POS.lastScanTs  = now;

    // Jika scan ulang & produk sudah ada di keranjang → langsung +1
    if (isRepeat) {
        const existing = POS.cart.find(i => i._barcode === barcode);
        if (existing) {
            const maxStock = existing.stock ?? Infinity;
            if (existing.quantity + 1 > maxStock) {
                showNotif(`⚠️ Stok habis! ${existing.name} (tersedia: ${maxStock} ${existing.unit})`, 'error');
                playBeep('error');
                return;
            }
            POS.lastAction = { type: 'increment', product_id: existing.product_id, prevQty: existing.quantity };
            existing.quantity += 1;
            renderCart();
            flashCartRow(existing.product_id);
            playBeep('high');
            showScanNotif(existing, false);
            return;
        }
    }

    try {
        const res  = await fetch(`backend/api/barcode.php?barcode=${encodeURIComponent(barcode)}`);
        const data = await res.json();

        if (data.success && data.product) {
            addToCartDirect(data.product); // beep sukses/error ditangani di sini
            addRecentScan(data.product);
        } else {
            playBeep('error');
            showNotif(`Produk "${barcode}" tidak ditemukan`, 'error');
            document.getElementById('scan-result').style.display = 'none';
        }
    } catch (err) {
        playBeep('error');
        showNotif('Error: ' + err.message, 'error');
    }
}

// ═══════════════════════════════════════════════════
// CAMERA SCANNER (kamera HP) — pakai library html5-qrcode
// ═══════════════════════════════════════════════════

async function openCameraScanner() {
    const modal = document.getElementById('modal-camera-scan');
    if (!modal) return;

    if (typeof Html5Qrcode === 'undefined') {
        showNotif('Library kamera gagal dimuat, cek koneksi internet', 'error');
        return;
    }

    // Kamera butuh HTTPS (atau localhost) — beri tahu kalau ditolak browser
    modal.classList.add('show');
    POS.camBusy = false;

    try {
        if (!POS.camScanner) {
            POS.camScanner = new Html5Qrcode('camera-scan-reader');
        }
        await POS.camScanner.start(
            { facingMode: POS.camFacingMode },
            {
                fps: 10,
                qrbox: { width: 260, height: 160 },
                aspectRatio: 1.0
            },
            onCameraDetected,
            () => { /* frame tanpa barcode — abaikan, jangan spam error */ }
        );
        checkTorchSupport();

        // ── Masa "pemanasan" kamera ──
        // Cegah pembacaan barcode produk SEBELUMNYA yang masih nyangkut di frame
        // saat modal baru dibuka lagi (penyebab qty tiba-tiba nambah sendiri).
        POS.camReady = false;
        clearTimeout(POS.camWarmupTimer);
        POS.camWarmupTimer = setTimeout(() => { POS.camReady = true; }, 900);
    } catch (err) {
        showNotif('Tidak bisa akses kamera: ' + (err?.message || err), 'error');
        closeCameraScanner();
    }
}

async function onCameraDetected(decodedText) {
    if (POS.camBusy) return;   // masih cooldown dari scan sebelumnya
    if (!POS.camReady) return; // masih masa pemanasan — abaikan frame lama
    POS.camBusy = true;

    const code = (decodedText || '').trim();
    handleBarcodeScan(code); // beep ditangani di dalam handleBarcodeScan / addToCartDirect
    flashCameraCaption();

    // Kamera TETAP terbuka supaya bisa langsung scan produk berikutnya
    // tanpa perlu buka-tutup modal lagi. Beri jeda singkat dulu (cooldown)
    // supaya barcode yang sama tidak langsung kebaca dobel.
    POS.camReady = false;
    clearTimeout(POS.camWarmupTimer);
    POS.camWarmupTimer = setTimeout(() => {
        POS.camReady = true;
        POS.camBusy  = false;
    }, 1300);
}

// Kedipan hijau singkat pada frame kamera sebagai tanda "berhasil discan"
// (dibutuhkan karena modal tidak lagi menutup otomatis setelah scan)
function flashCameraCaption() {
    const frame = document.querySelector('.scan-frame-overlay');
    if (!frame) return;
    frame.style.borderColor = '#38a169';
    frame.style.boxShadow = '0 0 0 2000px rgba(56,161,105,.25)';
    setTimeout(() => {
        frame.style.borderColor = '';
        frame.style.boxShadow = '';
    }, 350);
}

async function closeCameraScanner() {
    const modal = document.getElementById('modal-camera-scan');
    if (modal) modal.classList.remove('show');

    clearTimeout(POS.camWarmupTimer);
    POS.camReady = false;

    if (POS.camScanner) {
        try { await POS.camScanner.stop(); }
        catch (e) { /* sudah berhenti / belum sempat start, abaikan */ }
    }

    const torchBtn = document.getElementById('btn-torch');
    if (torchBtn) { torchBtn.style.display = 'none'; torchBtn.dataset.on = 'false'; torchBtn.style.background = ''; }

    focusBarcodeInputSmart();
}

async function switchCameraScanner() {
    POS.camFacingMode = POS.camFacingMode === 'environment' ? 'user' : 'environment';
    try {
        if (POS.camScanner) await POS.camScanner.stop();
    } catch (e) {}
    openCameraScanner();
}

function checkTorchSupport() {
    const torchBtn = document.getElementById('btn-torch');
    if (!torchBtn || !POS.camScanner) return;
    try {
        const caps = POS.camScanner.getRunningTrackCapabilities
            ? POS.camScanner.getRunningTrackCapabilities()
            : {};
        torchBtn.style.display = caps && caps.torch ? 'flex' : 'none';
        torchBtn.dataset.on = 'false';
    } catch (e) {
        torchBtn.style.display = 'none';
    }
}

async function toggleTorchScanner() {
    const torchBtn = document.getElementById('btn-torch');
    if (!torchBtn || !POS.camScanner) return;
    const isOn = torchBtn.dataset.on === 'true';
    try {
        await POS.camScanner.applyVideoConstraints({ advanced: [{ torch: !isOn }] });
        torchBtn.dataset.on = (!isOn).toString();
        torchBtn.style.background = !isOn ? '#faf089' : '';
    } catch (e) {
        showNotif('Lampu kilat tidak didukung di perangkat ini', 'warning');
    }
}

// Tambah langsung ke keranjang tanpa product card
function addToCartDirect(p) {
    const id    = parseInt(p.id);
    const stock = parseInt(p.stock) || 0;
    const unit  = p.unit || 'pcs';

    const existing = POS.cart.find(i => i.product_id === id);
    const inCart   = existing ? existing.quantity : 0;

    if (inCart + 1 > stock) {
        showNotif(`⚠️ Stok habis! ${p.name} (tersedia: ${stock} ${unit})`, 'error');
        playBeep('error');
        return;
    }

    let cartItem;
    if (existing) {
        POS.lastAction = { type: 'increment', product_id: id, prevQty: existing.quantity };
        existing.quantity += 1;
        existing.stock = stock; // sinkronkan batas stok terbaru
        flashCartRow(id);
        cartItem = existing;
    } else {
        cartItem = {
            product_id : id,
            _barcode   : p.barcode,
            name       : p.name,
            price      : parseFloat(p.selling_price),
            quantity   : 1,
            unit       : unit,
            stock      : stock,
            photo_url  : p.photo_url || null,
        };
        POS.lastAction = { type: 'new', product_id: id, prevQty: 0 };
        POS.cart.push(cartItem);
    }

    // Tampilkan foto produk 5 detik lalu hilang
    showScanPhoto(p);

    document.getElementById('scan-result').style.display = 'none';
    document.getElementById('barcode-input').value = '';
    focusBarcodeInputSmart();

    renderCart();
    playBeep('normal');
    showScanNotif(cartItem, !existing);
}

// Efek kilat pada baris keranjang yang berubah
function flashCartRow(productId) {
    const rows = document.querySelectorAll('#cart-tbody tr');
    rows.forEach(tr => {
        const btn = tr.querySelector(`button[onclick*="changeCartQty"]`);
        // Cari baris berdasarkan product_id via data attribute
        if (tr.dataset.pid == productId) {
            tr.style.transition = 'background .15s';
            tr.style.background = '#ebf8ff';
            setTimeout(() => { tr.style.background = ''; }, 600);
        }
    });
}

// ── Foto produk muncul 5 detik saat scan / pilih produk ──
let _scanPhotoTimer = null;
function showScanPhoto(p) {
    // Buat elemen panel foto kalau belum ada
    let panel = document.getElementById('_scan_photo_panel');
    if (!panel) {
        panel = document.createElement('div');
        panel.id = '_scan_photo_panel';
        panel.style.cssText = `
            position:absolute; bottom:16px; right:16px; z-index:800;
            background:white; border-radius:14px;
            box-shadow:0 4px 24px rgba(0,0,0,.18);
            padding:10px; min-width:130px; text-align:center;
            transition:opacity .3s,transform .3s;
            border:2px solid #e2e8f0;
        `;
        // Sisipkan ke panel-scan agar posisi relatif benar
        const panelScan = document.querySelector('.panel-scan') || document.body;
        panelScan.style.position = 'relative';
        panelScan.appendChild(panel);
    }

    // Reset timer
    clearTimeout(_scanPhotoTimer);
    panel.style.opacity = '0';
    panel.style.transform = 'translateY(10px)';

    if (p.photo_url) {
        panel.innerHTML = `
            <img src="${(p.photo_url||'').replace(/"/g,'&quot;')}" alt=""
                style="width:110px;height:110px;object-fit:cover;border-radius:10px;
                       display:block;margin:0 auto 7px;">
            <div style="font-size:12px;font-weight:700;color:#2d3748;
                        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
                        max-width:120px;margin:0 auto 2px;"
                 title="${(p.name||'').replace(/"/g,'&quot;')}">${esc(p.name)}</div>
            <div style="font-size:11px;color:#667eea;font-weight:700;">
                Rp ${fmt(p.selling_price)}
            </div>`;
    } else {
        // Produk tanpa foto: tampilkan info teks singkat
        panel.innerHTML = `
            <div style="width:110px;height:88px;border-radius:10px;background:#f0f4f8;
                        display:flex;flex-direction:column;align-items:center;
                        justify-content:center;margin:0 auto 7px;color:#a0aec0;">
                <i class="fas fa-image" style="font-size:28px;margin-bottom:6px;"></i>
                <span style="font-size:10px;">Tanpa foto</span>
            </div>
            <div style="font-size:12px;font-weight:700;color:#2d3748;
                        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
                        max-width:120px;margin:0 auto 2px;"
                 title="${(p.name||'').replace(/"/g,'&quot;')}">${esc(p.name)}</div>
            <div style="font-size:11px;color:#667eea;font-weight:700;">
                Rp ${fmt(p.selling_price)}
            </div>`;
    }

    panel.style.display = 'block';
    // Trigger animasi masuk
    requestAnimationFrame(() => {
        panel.style.opacity = '1';
        panel.style.transform = 'translateY(0)';
    });

    // Hilang setelah 5 detik
    _scanPhotoTimer = setTimeout(() => {
        panel.style.opacity = '0';
        panel.style.transform = 'translateY(10px)';
        setTimeout(() => { panel.style.display = 'none'; }, 300);
    }, 5000);
}


// PRODUCT CARD
function showProductCard(p) {
    const wrap = document.getElementById('scan-result');
    const stockClass = p.stock <= 0 ? 'color:#e53e3e;' : p.stock <= p.min_stock ? 'color:#ed8936;' : 'color:#276749;';

    // Foto produk TIDAK ditampilkan di sini — akan muncul saat tombol Tambah diklik

    const photoHtml = p.photo_url
        ? `<img src="${(p.photo_url||'').replace(/"/g,'&quot;')}" alt=""
               style="width:56px;height:56px;object-fit:cover;border-radius:8px;
                      flex-shrink:0;border:2px solid #e2e8f0;">`
        : `<div style="width:56px;height:56px;border-radius:8px;background:#f0f4f8;
               flex-shrink:0;display:flex;align-items:center;justify-content:center;
               color:#cbd5e0;font-size:22px;"><i class='fas fa-image'></i></div>`;

    wrap.style.display = 'block';
    wrap.innerHTML = `
        <div class="product-card">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                ${photoHtml}
                <div style="flex:1;min-width:0;">
                    <div class="product-card-name">${esc(p.name)}</div>
                    <div class="product-card-meta">
                        <span class="meta-chip">${esc(p.barcode)}</span>
                        <span class="meta-chip">${esc(p.category || '-')}</span>
                        <span class="meta-chip price">Rp ${fmt(p.selling_price)}</span>
                        <span class="meta-chip stock" style="${stockClass}">Stok: ${p.stock} ${p.unit||'pcs'}</span>
                    </div>
                </div>
            </div>
            <div class="product-card-row">
                <div class="qty-control">
                    <button class="qty-btn" onclick="adjustCardQty(-1)"><i class="fas fa-minus"></i></button>
                    <input type="number" id="card-qty" class="qty-input" value="1" min="1" max="${p.stock||999}">
                    <button class="qty-btn" onclick="adjustCardQty(1)"><i class="fas fa-plus"></i></button>
                </div>
                <button class="btn-add-cart" onclick="addToCart()">
                    <i class="fas fa-cart-plus"></i> Tambah
                </button>
            </div>
            <input type="hidden" id="card-product-id"       value="${p.id}">
            <input type="hidden" id="card-product-name"     value="${esc(p.name)}">
            <input type="hidden" id="card-product-price"    value="${p.selling_price}">
            <input type="hidden" id="card-product-stock"    value="${p.stock||0}">
            <input type="hidden" id="card-product-unit"     value="${p.unit||'pcs'}">
            <input type="hidden" id="card-product-barcode"  value="${esc(p.barcode||'')}">
            <input type="hidden" id="card-product-photo"    value="${(p.photo_url||'').replace(/"/g,'&quot;')}">
        </div>`;

    document.getElementById('card-qty')?.focus();
}

function adjustCardQty(delta) {
    const inp = document.getElementById('card-qty');
    if (!inp) return;
    const max = parseInt(inp.max) || 999;
    const val = Math.max(1, Math.min(max, (parseInt(inp.value)||1) + delta));
    inp.value = val;
}


// CART
function addToCart() {
    const id    = parseInt(document.getElementById('card-product-id')?.value);
    const name  = document.getElementById('card-product-name')?.value;
    const price = parseFloat(document.getElementById('card-product-price')?.value);
    const qty   = parseInt(document.getElementById('card-qty')?.value) || 1;
    const stock = parseInt(document.getElementById('card-product-stock')?.value) || 0;
    const unit  = document.getElementById('card-product-unit')?.value || 'pcs';
    const photo = document.getElementById('card-product-photo')?.value || null;

    if (!id || !name || isNaN(price)) { showNotif('Data produk tidak lengkap', 'error'); return; }

    const existing = POS.cart.find(i => i.product_id === id);
    const inCart   = existing ? existing.quantity : 0;

    if (inCart + qty > stock) {
        showNotif(`Stok tidak cukup! Tersedia: ${stock} ${unit}`, 'error');
        return;
    }

    let cartItem;
    if (existing) {
        POS.lastAction = { type: 'increment', product_id: id, prevQty: existing.quantity };
        existing.quantity += qty;
        existing.stock = stock;
        cartItem = existing;
    } else {
        const barcode = document.getElementById('card-product-barcode')?.value || '';
        cartItem = { product_id: id, _barcode: barcode, name, price, quantity: qty, unit, stock, photo_url: photo };
        POS.lastAction = { type: 'new', product_id: id, prevQty: 0 };
        POS.cart.push(cartItem);
    }

    // Tampilkan foto produk hanya saat tombol Tambah diklik
    showScanPhoto({
        name         : name,
        selling_price: price,
        photo_url    : photo || null
    });

    document.getElementById('scan-result').style.display = 'none';
    document.getElementById('barcode-input').value = '';
    focusBarcodeInputSmart();

    renderCart();
    showScanNotif(cartItem, !existing);
}

function renderCart() {
    const tbody     = document.getElementById('cart-tbody');
    const checkout  = document.getElementById('btn-checkout');
    const countBadge = document.getElementById('cart-count');

    if (!tbody) return;
    tbody.innerHTML = '';

    if (!POS.cart.length) {
        tbody.innerHTML = `<tr><td colspan="5"><div class="empty-cart">
            <i class="fas fa-barcode"></i><p>Scan atau ketik barcode untuk mulai</p>
        </div></td></tr>`;
        if (checkout)  checkout.disabled = true;
        if (countBadge) countBadge.textContent = '0 item';
        setTotals(0, 0);
        updateMobileCartBar(0, 0);
        renderQuickCartDrawer(0);
        renderCameraScanList();
        return;
    }

    let total = 0;
    let totalQty = 0;

    POS.cart.forEach((item, idx) => {
        const sub  = item.price * item.quantity;
        total     += sub;
        totalQty  += item.quantity;

        const tr = document.createElement('tr');
        tr.dataset.pid = item.product_id;
        tr.innerHTML = `
            <td style="font-weight:600;font-size:12px;">${esc(item.name)}<br>
                <small style="color:#a0aec0;font-weight:400;">Rp ${fmt(item.price)}/${item.unit}</small>
            </td>
            <td style="font-size:12px;">Rp ${fmt(item.price)}</td>
            <td>
                <div class="qty-control">
                    <button class="qty-btn" onclick="changeCartQty(${idx},-1)"><i class="fas fa-minus"></i></button>
                    <input type="number" class="qty-input" value="${item.quantity}" min="1"
                           onchange="setCartQty(${idx},this.value)">
                    <button class="qty-btn" onclick="changeCartQty(${idx},1)"><i class="fas fa-plus"></i></button>
                </div>
            </td>
            <td style="font-weight:700;font-size:13px;">Rp ${fmt(sub)}</td>
            <td>
                <button class="qty-btn" onclick="removeCartItem(${idx})"
                        style="color:#e53e3e;border-color:#fed7d7;">
                    <i class="fas fa-times"></i>
                </button>
            </td>`;
        tbody.appendChild(tr);
    });

    if (checkout)   checkout.disabled = false;
    if (countBadge) countBadge.textContent = `${POS.cart.length} produk`;
    setTotals(total, totalQty);
    updateMobileCartBar(total, totalQty);
    renderQuickCartDrawer(total);
    renderCameraScanList(POS.lastAction ? POS.lastAction.product_id : null);
}

// ── Bar keranjang mini yang menempel di layar HP ──
// Selalu terlihat tanpa perlu scroll, supaya user langsung tahu apa saja
// yang sudah discan tanpa harus turun ke panel keranjang.
function updateMobileCartBar(total, qty) {
    const bar = document.getElementById('mobile-cart-bar');
    if (!bar) return;

    if (!POS.cart.length) {
        bar.classList.add('hide');
        toggleQuickCart(false);
        return;
    }
    bar.classList.remove('hide');

    const countEl = document.getElementById('mcb-count');
    const totalEl = document.getElementById('mcb-total');
    if (countEl) countEl.textContent = `${POS.cart.length} produk · ${qty} item`;
    if (totalEl) totalEl.textContent = `Rp ${fmt(total)}`;
}

// ── Drawer daftar produk + qty — dibuka dengan tap mini cart bar ──
// Di sinilah user bisa langsung lihat & ubah qty tiap produk tanpa scroll
// atau menutup kamera terlebih dahulu.
// ── Daftar produk di DALAM modal kamera — update live tiap scan ──
// Sebelumnya elemen ini ada di HTML tapi tidak pernah diisi, jadi user
// scan berkali-kali tapi daftarnya kelihatan kosong terus. Sekarang
// disinkronkan setiap kali renderCart() jalan. Qty pakai tombol +/- saja
// (bukan input angka) supaya keyboard HP tidak ikut muncul saat disentuh.
let _cclLastFlashPid = null;
function renderCameraScanList(flashPid) {
    const body      = document.getElementById('ccl-body');
    if (!body) return; // modal kamera belum ada di halaman ini
    const badge     = document.getElementById('ccl-count-badge');
    const doneCount = document.getElementById('ccl-done-count');

    const totalQty = POS.cart.reduce((s, i) => s + i.quantity, 0);
    if (badge)     badge.textContent     = `${totalQty} item`;
    if (doneCount) doneCount.textContent = POS.cart.length;

    if (!POS.cart.length) {
        body.innerHTML = `<div class="ccl-empty">Belum ada produk discan</div>`;
        return;
    }

    body.innerHTML = POS.cart.map((item, idx) => {
        const isFlash = flashPid != null && item.product_id === flashPid;
        return `<div class="ccl-row${isFlash ? ' flash' : ''}" data-pid="${item.product_id}">
            <div class="ccl-name">${esc(item.name)}</div>
            <div class="ccl-qty">
                <button type="button" onclick="changeCartQty(${idx},-1)"><i class="fas fa-minus"></i></button>
                <span>${item.quantity}</span>
                <button type="button" onclick="changeCartQty(${idx},1)"><i class="fas fa-plus"></i></button>
            </div>
            <button type="button" class="ccl-remove" onclick="removeCartItem(${idx})"><i class="fas fa-times"></i></button>
        </div>`;
    }).join('');

    // Baris terbaru langsung terlihat tanpa perlu geser
    body.scrollTop = body.scrollHeight;
}

function renderQuickCartDrawer(total) {
    const list    = document.getElementById('qcd-list');
    const totalEl = document.getElementById('qcd-total-amount');
    if (!list) return;

    if (!POS.cart.length) {
        list.innerHTML = `<div class="qcd-empty"><i class="fas fa-barcode" style="font-size:26px;display:block;margin-bottom:8px;opacity:.4;"></i>Belum ada produk discan</div>`;
    } else {
        list.innerHTML = POS.cart.map((item, idx) => {
            const sub = item.price * item.quantity;
            return `<div class="qcd-item" data-pid="${item.product_id}">
                <div class="qcd-item-info">
                    <div class="qcd-item-name">${esc(item.name)}</div>
                    <div class="qcd-item-price">Rp ${fmt(item.price)}/${item.unit}</div>
                </div>
                <div class="qty-control">
                    <button class="qty-btn" onclick="changeCartQty(${idx},-1)"><i class="fas fa-minus"></i></button>
                    <input type="number" class="qty-input" value="${item.quantity}" min="1"
                           onchange="setCartQty(${idx},this.value)">
                    <button class="qty-btn" onclick="changeCartQty(${idx},1)"><i class="fas fa-plus"></i></button>
                </div>
                <div class="qcd-item-sub">Rp ${fmt(sub)}</div>
                <button class="qcd-remove" onclick="removeCartItem(${idx})"><i class="fas fa-times"></i></button>
            </div>`;
        }).join('');
    }

    if (totalEl) totalEl.textContent = `Rp ${fmt(total ?? POS.cart.reduce((s,i)=>s+i.price*i.quantity,0))}`;
}

function toggleQuickCart(forceState) {
    const drawer   = document.getElementById('quick-cart-drawer');
    const backdrop = document.getElementById('quick-cart-backdrop');
    if (!drawer || !backdrop) return;
    const show = typeof forceState === 'boolean' ? forceState : !drawer.classList.contains('show');
    drawer.classList.toggle('show', show);
    backdrop.classList.toggle('show', show);
}

function setTotals(total, qty) {
    const s = `Rp ${fmt(total)}`;
    const q = `${qty} item`;
    ['subtotal-display','grand-total-display'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = s;
    });
    const ic = document.getElementById('items-count-display');
    if (ic) ic.textContent = q;
}

function changeCartQty(idx, delta) {
    const item = POS.cart[idx];
    if (!item) return;
    const newQty = item.quantity + delta;
    if (newQty < 1) { removeCartItem(idx); return; }
    item.quantity = newQty;
    renderCart();
}

function setCartQty(idx, val) {
    const qty = parseInt(val);
    if (qty < 1) { removeCartItem(idx); return; }
    POS.cart[idx].quantity = qty;
    renderCart();
}

function removeCartItem(idx) {
    POS.cart.splice(idx, 1);
    renderCart();
}

function clearCart() {
    if (!POS.cart.length) { showNotif('Keranjang sudah kosong', 'warning'); return; }
    if (!confirm(`Kosongkan ${POS.cart.length} item dari keranjang?`)) return;
    POS.cart = [];
    renderCart();
    document.getElementById('scan-result').style.display = 'none';
}

// ============================================================
// MODAL PEMBAYARAN
// ============================================================
function showPaymentModal() {
    if (!POS.cart.length) return;

    const total    = POS.cart.reduce((s, i) => s + i.price * i.quantity, 0);
    const totalQty = POS.cart.reduce((s, i) => s + i.quantity, 0);

    document.getElementById('pay-item-count').textContent = `${totalQty} item`;
    document.getElementById('pay-subtotal').textContent   = `Rp ${fmt(total)}`;
    document.getElementById('pay-total').textContent      = `Rp ${fmt(total)}`;
    document.getElementById('uang-diterima').value        = '';
    document.getElementById('kembalian-box').style.display = 'none';

    // Buat shortcut uang pas + pecahan umum
    const shorts = buildUangShortcuts(total);
    document.getElementById('uang-shortcuts').innerHTML = shorts
        .map(v => `<span class="uang-chip" onclick="setUangDiterima(${v})">Rp ${fmt(v)}</span>`)
        .join('');

    document.getElementById('modal-payment').classList.add('show');
    setTimeout(() => document.getElementById('uang-diterima')?.focus(), 150);
}

function buildUangShortcuts(total) {
    // Pecahan standar
    const pecahan = [1000,2000,5000,10000,20000,50000,100000];
    const result  = new Set();

    // Uang pas
    result.add(total);

    // Pecahan lebih besar dari total
    pecahan.forEach(p => { if (p >= total) result.add(p); });

    // Round up ke pecahan berikutnya
    const roundUps = [
        Math.ceil(total / 1000)  * 1000,
        Math.ceil(total / 5000)  * 5000,
        Math.ceil(total / 10000) * 10000,
        Math.ceil(total / 50000) * 50000,
        Math.ceil(total / 100000)* 100000,
    ];
    roundUps.forEach(r => { if (r >= total) result.add(r); });

    return [...result].sort((a,b)=>a-b).slice(0,6);
}

function setUangDiterima(val) {
    document.getElementById('uang-diterima').value = val;
    hitungKembalian();
}

function hitungKembalian() {
    const total  = POS.cart.reduce((s, i) => s + i.price * i.quantity, 0);
    const uang   = parseFloat(document.getElementById('uang-diterima').value) || 0;
    const box    = document.getElementById('kembalian-box');
    const btnByr = document.getElementById('btn-bayar');

    box.style.display = 'block';

    if (uang === 0) {
        box.className = 'kembalian-box';
        box.textContent = 'Masukkan jumlah uang yang diterima';
        btnByr.disabled = true;
        return;
    }

    const kembalian = uang - total;

    if (kembalian < 0) {
        box.className   = 'kembalian-box kurang';
        box.innerHTML   = `<i class="fas fa-times-circle"></i> Kurang Rp ${fmt(Math.abs(kembalian))}`;
        btnByr.disabled = true;
    } else if (kembalian === 0) {
        box.className   = 'kembalian-box pas';
        box.innerHTML   = `<i class="fas fa-check-circle"></i> Uang Pas ✓`;
        btnByr.disabled = false;
    } else {
        box.className   = 'kembalian-box ok';
        box.innerHTML   = `<i class="fas fa-undo"></i> Kembalian: <strong>Rp ${fmt(kembalian)}</strong>`;
        btnByr.disabled = false;
    }
}

function onPaymentMethodChange() {
    const method = document.getElementById('payment-method').value;
    const cashSection = document.getElementById('cash-section');
    const btnByr      = document.getElementById('btn-bayar');

    if (method === 'cash') {
        cashSection.style.display = 'block';
        btnByr.disabled = true; // akan diaktifkan setelah uang diisi
    } else {
        cashSection.style.display = 'none';
        btnByr.disabled = false; // non-cash langsung bisa proses
    }
}

function closePaymentModal() {
    document.getElementById('modal-payment').classList.remove('show');
}


// PROSES PEMBAYARAN
async function processPayment() {
    const total         = POS.cart.reduce((s, i) => s + i.price * i.quantity, 0);
    const customerName  = document.getElementById('customer-name').value.trim() || 'Umum';
    const method        = document.getElementById('payment-method').value;
    const uang          = parseFloat(document.getElementById('uang-diterima').value) || 0;
    const kembalian     = method === 'cash' ? uang - total : 0;

    const btnByr = document.getElementById('btn-bayar');
    btnByr.disabled = true;
    btnByr.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

    const saleData = {
        customer_name   : customerName,
        payment_method  : method,
        uang_diterima   : method === 'cash' ? uang : total,
        kembalian       : Math.max(0, kembalian),
        items           : POS.cart.map(i => ({
            product_id : i.product_id,
            quantity   : i.quantity,
            price      : i.price
        }))
    };

    try {
        const res    = await fetch('backend/api/sales.php', {
            method : 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body   : JSON.stringify(saleData)
        });
        const result = await res.json();

        if (result.success) {
            POS.currentSale = {
                invoice_number : result.invoice_number || ('INV-' + Date.now()),
                customer_name  : customerName,
                payment_method : method,
                uang_diterima  : saleData.uang_diterima,
                kembalian      : saleData.kembalian,
                items          : [...POS.cart],
                total,
                date           : new Date()
            };

            showNotif('Pembayaran berhasil!', 'success');
            closePaymentModal();

            // Reset keranjang
            POS.cart = [];
            renderCart();
            document.getElementById('scan-result').style.display = 'none';

            // Tampilkan struk
            showStrukModal(POS.currentSale);

        } else {
            showNotif('❌ ' + (result.message || result.error || 'Gagal'), 'error');
        }
    } catch (err) {
        showNotif('❌ Error: ' + err.message, 'error');
    } finally {
        btnByr.disabled = false;
        btnByr.innerHTML = '<i class="fas fa-check"></i> Proses Pembayaran';
    }
}


// STRUK
function showStrukModal(sale) {
    POS.strukWidth = 80;          // default 80mm, bisa diganti tombol
    renderStruk(sale);
    // Highlight tombol aktif
    _updateWidthBtn(80);
    document.getElementById('modal-struk').classList.add('show');
}

function setStrukWidth(w) {
    POS.strukWidth = w;
    _updateWidthBtn(w);
    if (POS.currentSale) renderStruk(POS.currentSale);
}

function _updateWidthBtn(w) {
    const b58 = document.getElementById('btn-58');
    const b80 = document.getElementById('btn-80');
    if (!b58 || !b80) return;
    b58.style.background   = w === 58 ? '#667eea' : '';
    b58.style.color        = w === 58 ? 'white'   : '';
    b58.style.borderColor  = w === 58 ? '#667eea' : '';
    b80.style.background   = w === 80 ? '#667eea' : '';
    b80.style.color        = w === 80 ? 'white'   : '';
    b80.style.borderColor  = w === 80 ? '#667eea' : '';
}

function renderStruk(sale) {
    const w      = POS.strukWidth;
    const chars  = w === 58 ? 32 : 46;
    const date   = sale.date;
    const tgl    = date.toLocaleDateString('id-ID',{day:'2-digit',month:'2-digit',year:'numeric'});
    const waktu  = date.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'});

    const center  = t => ' '.repeat(Math.max(0,Math.floor((chars-t.length)/2))) + t;
    const line    = c => (c||'-').repeat(chars);
    const lr      = (l,r) => l + ' '.repeat(Math.max(1, chars-l.length-r.length)) + r;

    const methodLabel = {
        cash:'TUNAI', transfer:'TRANSFER', qris:'QRIS', debit:'DEBIT'
    }[sale.payment_method] || sale.payment_method.toUpperCase();

    let s = '';
    s += center(window.STORE_CONFIG?.name   || 'GROSIR SEMBAKO') + '\n';
    s += center(window.STORE_CONFIG?.address || 'Jl. Contoh No. 123') + '\n';
    s += center(window.STORE_CONFIG?.phone   || 'Telp: 0812-3456-7890') + '\n';
    s += line('=') + '\n';
    s += 'No    : ' + sale.invoice_number + '\n';
    s += 'Tgl   : ' + tgl + ' ' + waktu + '\n';
    s += 'Kasir : ' + (window.currentUser || 'Kasir') + '\n';
    s += 'Cust  : ' + sale.customer_name + '\n';
    s += 'Bayar : ' + methodLabel + '\n';
    s += line('=') + '\n';

    sale.items.forEach(item => {
        // Nama produk (potong jika terlalu panjang)
        const nameStr = item.name.length > chars-2 ? item.name.substring(0,chars-5)+'...' : item.name;
        s += nameStr + '\n';
        const left  = `  ${item.quantity} x Rp ${fmt(item.price)}`;
        const right = `Rp ${fmt(item.price * item.quantity)}`;
        s += lr(left, right) + '\n';
    });

    s += line('-') + '\n';
    s += lr('TOTAL', 'Rp ' + fmt(sale.total)) + '\n';

    if (sale.payment_method === 'cash') {
        s += lr('TUNAI', 'Rp ' + fmt(sale.uang_diterima)) + '\n';
        s += lr('KEMBALI', 'Rp ' + fmt(sale.kembalian)) + '\n';
    }

    s += line('=') + '\n';
    s += '\n';
    s += center(window.STORE_CONFIG?.footer1 || 'Terima Kasih') + '\n';
    s += center(window.STORE_CONFIG?.footer2 || 'Atas Kunjungan Anda') + '\n';
    s += '\n';
    s += center(window.STORE_CONFIG?.footer3 || 'Barang yang sudah dibeli') + '\n';
    s += center(window.STORE_CONFIG?.footer4 || 'tidak dapat dikembalikan') + '\n';
    s += '\n';
    s += line('-') + '\n';

    document.getElementById('struk-content').textContent = s;
}

function printStruk() {
    const content = document.getElementById('struk-content')?.textContent;
    if (!content) return;

    const w      = POS.strukWidth;
    const fs     = w === 58 ? '10' : '12';
    const pgMargin = w === 58 ? '1mm' : '2mm';

    // Hapus iframe lama
    const oldFrame = document.getElementById('_struk_frame');
    if (oldFrame) oldFrame.remove();

    const iframe = document.createElement('iframe');
    iframe.id = '_struk_frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;';
    document.body.appendChild(iframe);

    const doc = iframe.contentDocument || iframe.contentWindow.document;
    doc.open();
    doc.write(
        '<!DOCTYPE html><html><head>' +
        '<meta charset="UTF-8"><title>Struk</title>' +
        '<style>' +
        '@page{size:' + w + 'mm auto;margin:' + pgMargin + '}' +
        'html,body{margin:0;padding:0;width:' + w + 'mm;' +
            'font-family:"Courier New",Courier,monospace;' +
            'font-size:' + fs + 'px;line-height:1.4;background:#fff;color:#000}' +
        'pre{margin:0;padding:0;white-space:pre;font-family:inherit;font-size:inherit}' +
        '</style></head><body>' +
        '<pre>' + content.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;') + '</pre>' +
        '</body></html>'
    );
    doc.close();

    iframe.onload = function () {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch(e) { window.print(); }

        // Tutup modal setelah dialog print ditutup
        iframe.contentWindow.onafterprint = function () { _doneAfterPrint(iframe); };
        // Fallback: 1.8 detik (cukup waktu dialog muncul)
        setTimeout(function () { _doneAfterPrint(iframe); }, 1800);
    };
}

function _doneAfterPrint(iframe) {
    if (iframe._closed) return;
    iframe._closed = true;
    closeStrukModal();
    setTimeout(function () { if (iframe.parentNode) iframe.remove(); }, 300);
}

function closeStrukModal() {
    document.getElementById('modal-struk').classList.remove('show');
    // Fokus kembali ke input barcode (hanya di desktop)
    setTimeout(() => focusBarcodeInputSmart(), 100);
}

// RECENT SCANS
function addRecentScan(product) {
    // Hapus duplikat
    POS.recentScans = POS.recentScans.filter(p => p.id !== product.id);
    POS.recentScans.unshift(product);
    if (POS.recentScans.length > 5) POS.recentScans.pop();
    renderRecentScans();
}

function renderRecentScans() {
    const list = document.getElementById('recent-list');
    if (!list) return;
    list.innerHTML = POS.recentScans.map(p => `
        <div class="recent-item" onclick="showProductCard(${JSON.stringify(p).replace(/"/g,'&quot;')})">
            <i class="fas fa-barcode"></i>
            <span class="recent-name">${esc(p.name)}</span>
            <span class="recent-price">Rp ${fmt(p.selling_price)}</span>
        </div>`).join('');
}


// UTILS
function fmt(n) { return parseInt(n||0).toLocaleString('id-ID'); }
function esc(s) {
    const d = document.createElement('div');
    d.textContent = s || '';
    return d.innerHTML;
}

// ── Audio context tunggal, dibuka/di-resume sejak sentuhan pertama ──
// Membuat AudioContext baru tiap beep sering gagal berbunyi di HP (Safari/Chrome
// Android memblokir suara sampai ada gesture user + context dalam status 'running').
let _audioCtx = null;
function getAudioCtx() {
    try {
        if (!_audioCtx) {
            _audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (_audioCtx.state === 'suspended') {
            _audioCtx.resume().catch(() => {});
        }
        return _audioCtx;
    } catch (e) {
        return null;
    }
}

function playBeep(tone) {
    // tone: 'normal' (scan baru), 'high' (lipat-ganda), 'error' (stok habis)
    const ac = getAudioCtx();
    if (!ac) return;

    const fire = () => {
        try {
            const osc = ac.createOscillator();
            const gn  = ac.createGain();
            osc.connect(gn); gn.connect(ac.destination);

            if (tone === 'high') {
                osc.frequency.setValueAtTime(880, ac.currentTime);
                osc.frequency.setValueAtTime(1200, ac.currentTime + .07);
                osc.type = 'sine';
                gn.gain.setValueAtTime(.7, ac.currentTime);
                gn.gain.exponentialRampToValueAtTime(.01, ac.currentTime + .18);
                osc.start(ac.currentTime);
                osc.stop(ac.currentTime + .18);
            } else if (tone === 'error') {
                osc.frequency.value = 280;
                osc.type = 'square';
                gn.gain.setValueAtTime(.6, ac.currentTime);
                gn.gain.exponentialRampToValueAtTime(.01, ac.currentTime + .25);
                osc.start(ac.currentTime);
                osc.stop(ac.currentTime + .25);
            } else {
                osc.frequency.value = 880;
                osc.type = 'sine';
                gn.gain.setValueAtTime(.8, ac.currentTime);
                gn.gain.exponentialRampToValueAtTime(.01, ac.currentTime + .12);
                osc.start(ac.currentTime);
                osc.stop(ac.currentTime + .12);
            }
        } catch (e) {}
    };

    // Kalau context masih 'suspended' (belum sempat resume dari gesture
    // sebelumnya), tunggu resume() selesai dulu baru bunyikan — supaya
    // beep pertama tidak hilang diam-diam.
    if (ac.state === 'suspended') {
        ac.resume().then(fire).catch(() => {});
    } else {
        fire();
    }
}

let notifTimer = null;
function showNotif(msg, type = 'info') {
    document.querySelectorAll('.notif').forEach(n => n.remove());
    clearTimeout(notifTimer);

    const icons = { success:'✅', error:'❌', warning:'⚠️', info:'ℹ️' };
    const div   = document.createElement('div');
    div.className = `notif ${type}`;
    div.innerHTML = `<span>${icons[type]||'ℹ️'}</span><span>${msg}</span>`;
    document.body.appendChild(div);

    notifTimer = setTimeout(() => {
        div.style.animation = 'notifOut .3s ease forwards';
        setTimeout(() => div.remove(), 300);
    }, 2800);
}

// ── Notifikasi khusus tiap produk masuk/bertambah di keranjang ──
// Selalu tampilkan nama produk + qty terkini, plus tombol "Urungkan"
// supaya scan yang tidak disengaja (mis. barcode lama kebaca ulang) mudah dibatalkan.
function showScanNotif(item, isNew) {
    if (!item) return;
    document.querySelectorAll('.notif').forEach(n => n.remove());
    clearTimeout(notifTimer);

    const div = document.createElement('div');
    div.className = 'notif success';
    const msg = isNew
        ? `${esc(item.name)} ditambahkan · ${item.quantity} ${item.unit}`
        : `${esc(item.name)} +1 → jadi ${item.quantity} ${item.unit}`;
    div.innerHTML =
        `<span>✅</span><span style="flex:1">${msg}</span>` +
        `<button type="button" class="notif-undo-btn" onclick="undoLastScan(this)">Urungkan</button>`;
    document.body.appendChild(div);

    notifTimer = setTimeout(() => {
        div.style.animation = 'notifOut .3s ease forwards';
        setTimeout(() => div.remove(), 300);
    }, 3500);
}

function undoLastScan(btnEl) {
    const action = POS.lastAction;
    if (!action) return;

    if (action.type === 'new') {
        POS.cart = POS.cart.filter(i => i.product_id !== action.product_id);
    } else {
        const item = POS.cart.find(i => i.product_id === action.product_id);
        if (item) item.quantity = action.prevQty;
    }

    POS.lastAction = null;
    renderCart();

    if (btnEl) btnEl.closest('.notif')?.remove();
    showNotif('Scan terakhir dibatalkan', 'info');
}

// Store config
window.STORE_CONFIG = {
    name    : 'TOKO MATONDANG',
    address : 'Jl. Mutiara, LK.II, Kelurahan Tambangan',
    phone   : 'Telp: 0823-7037-3693',
    footer1 : 'Terima Kasih',
    footer2 : 'Atas Kunjungan Anda',
    footer3 : 'Barang yang sudah dibeli',
    footer4 : 'tidak dapat dikembalikan'
};