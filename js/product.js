console.log('Product.js v3.3 loaded (+ foto produk)');

document.addEventListener('DOMContentLoaded', function () {
    loadProducts();
    initImageInputStyle();

    // Observer: inject widget foto ketika modal terbuka
    const modal = document.getElementById('product-modal');
    if (modal) {
        new MutationObserver(() => {
            if (modal.classList.contains('is-open') && !document.getElementById('photo-widget')) {
                setTimeout(() => injectPhotoWidget(''), 80);
            }
        }).observe(modal, { attributes: true, attributeFilter: ['class'] });
    }
});

// ============================================================
// LOAD & RENDER TABEL
// ============================================================
async function loadProducts() {
    const tbody = document.querySelector('#products-table tbody');
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="11" style="text-align:center;padding:40px;color:#718096;">
            <i class="fas fa-spinner fa-spin"></i> Memuat data...
        </td></tr>`;
    }

    try {
        const ts  = Date.now();
        const res = await fetch(`backend/api/products.php?_=${ts}`, {
            cache: 'no-cache',
            headers: { 'Cache-Control': 'no-cache' }
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        let products = await res.json();

        const searchTerm = (document.getElementById('search-product').value || '').toLowerCase();
        const category   =  document.getElementById('filter-category').value;

        if (searchTerm) {
            products = products.filter(p =>
                (p.name     || '').toLowerCase().includes(searchTerm) ||
                (p.barcode  || '').toLowerCase().includes(searchTerm) ||
                (p.category || '').toLowerCase().includes(searchTerm)
            );
        }
        if (category) {
            products = products.filter(p => p.category === category);
        }

        renderTable(products);

    } catch (err) {
        console.error('loadProducts error:', err);
        const tbody = document.querySelector('#products-table tbody');
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="11" style="text-align:center;color:#e53e3e;padding:30px;">
                <i class="fas fa-exclamation-triangle"></i> Gagal memuat: ${err.message}
            </td></tr>`;
        }
    }
}

function renderTable(products) {
    const tbody = document.querySelector('#products-table tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!products.length) {
        tbody.innerHTML = `<tr><td colspan="11" style="text-align:center;padding:40px;color:#718096;">
            <i class="fas fa-box-open" style="font-size:24px;display:block;margin-bottom:8px;"></i>
            Tidak ada produk ditemukan.
        </td></tr>`;
        return;
    }

    // Sort FIFO: expired soonest first, no-date last
    products.sort((a, b) => {
        if (!a.expired_date && !b.expired_date) return 0;
        if (!a.expired_date) return 1;
        if (!b.expired_date) return -1;
        return new Date(a.expired_date) - new Date(b.expired_date);
    });

    products.forEach(p => {
        const tr = document.createElement('tr');

        const stock     = parseInt(p.stock         || 0);
        const minStock  = parseInt(p.min_stock      || 0);
        const isLow     = stock <= minStock;
        const buyPrice  = parseInt(p.purchase_price || 0);
        const sellPrice = parseInt(p.selling_price  || 0);
        const createdBy = p.created_by || 'System';

        const fifo = getFifoStatus(p);
        if (fifo?.status === 'expired')  tr.classList.add('row-expired');
        if (fifo?.status === 'critical') tr.classList.add('row-critical');

        tr.innerHTML = `
            <td style="text-align:center;padding:6px;">${buildFotoCell(p)}</td>
            <td><strong>${esc(p.barcode || '-')}</strong></td>
            <td>${esc(p.name || '-')}</td>
            <td><span class="badge">${esc(p.category || 'Lainnya')}</span></td>
            <td class="${isLow ? 'low-stock' : ''}">${stock} ${esc(p.unit || 'pcs')}</td>
            <td>Rp ${buyPrice.toLocaleString('id-ID')}</td>
            <td>Rp ${sellPrice.toLocaleString('id-ID')}</td>
            <td>${esc(p.unit || 'pcs')}</td>
            <td><span class="badge-user"><i class="fas fa-user"></i> ${esc(createdBy)}</span></td>
            <td style="min-width:150px;">${buildFifoCell(p)}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn-edit"  data-action="edit"   data-id="${p.id}">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn-hapus" data-action="delete" data-id="${p.id}" data-name="${escAttr(p.name)}">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </div>
            </td>
        `;

        tbody.appendChild(tr);
    });

    tbody.removeEventListener('click', handleTableClick);
    tbody.addEventListener('click', handleTableClick);
}

// ── Foto thumbnail di tabel ──
function buildFotoCell(p) {
    if (!p.photo_url) {
        return `<div style="width:48px;height:48px;border-radius:8px;background:#f0f4f8;
                    display:flex;align-items:center;justify-content:center;
                    margin:auto;color:#cbd5e0;font-size:20px;">
                    <i class='fas fa-image'></i>
                </div>`;
    }
    return `<img src="${escAttr(p.photo_url)}" alt="${escAttr(p.name)}"
        style="width:48px;height:48px;object-fit:cover;border-radius:8px;
               cursor:pointer;border:2px solid #e2e8f0;display:block;margin:auto;"
        title="Klik untuk lihat foto"
        onclick="previewPhoto('${escAttr(p.photo_url)}','${escAttr(p.name)}')"
        onerror="this.outerHTML='<div style=\'width:48px;height:48px;border-radius:8px;background:#fff5f5;display:flex;align-items:center;justify-content:center;margin:auto;color:#fc8181;font-size:18px;\'><i class=\'fas fa-exclamation-triangle\'></i></div>'"
    >`;
}

// Lightbox preview foto
function previewPhoto(url, name) {
    let ov = document.getElementById('_photo_ov');
    if (!ov) {
        ov = document.createElement('div');
        ov.id = '_photo_ov';
        ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.82);z-index:99999;display:flex;align-items:center;justify-content:center;cursor:zoom-out;';
        ov.innerHTML = `<div style="text-align:center;pointer-events:none;">
            <img id="_photo_ov_img" style="max-width:88vw;max-height:78vh;border-radius:14px;box-shadow:0 8px 40px rgba(0,0,0,.6);">
            <div id="_photo_ov_name" style="color:#fff;margin-top:12px;font-size:16px;font-weight:700;"></div>
            <div style="color:#a0aec0;margin-top:4px;font-size:12px;">Klik di mana saja untuk tutup</div>
        </div>`;
        ov.addEventListener('click', () => ov.remove());
        document.body.appendChild(ov);
    }
    document.getElementById('_photo_ov_img').src = url;
    document.getElementById('_photo_ov_name').textContent = name;
    ov.style.display = 'flex';
}

function handleTableClick(e) {
    const btn = e.target.closest('button[data-action]');
    if (!btn) return;
    const id = parseInt(btn.dataset.id);
    if (btn.dataset.action === 'edit')   editProduct(id);
    if (btn.dataset.action === 'delete') deleteProduct(id, btn.dataset.name || '', btn);
}

// ============================================================
// FIFO
// ============================================================
function getFifoStatus(p) {
    if (!p.expired_date) return null;
    const today   = new Date(); today.setHours(0,0,0,0);
    const expired = new Date(p.expired_date); expired.setHours(0,0,0,0);
    const daysLeft = Math.ceil((expired - today) / 86400000);
    if (daysLeft <  0)  return { status:'expired',  daysLeft };
    if (daysLeft <= 7)  return { status:'critical', daysLeft };
    if (daysLeft <= 30) return { status:'warning',  daysLeft };
    if (daysLeft <= 90) return { status:'good',     daysLeft };
    return                     { status:'safe',     daysLeft };
}

const FIFO_ICONS = { expired:'💀', critical:'🚨', warning:'⚠️', good:'✅', safe:'🧊' };

function buildFifoCell(p) {
    const fifo = getFifoStatus(p);

    // ── Palette per status ──
    const palette = {
        expired:  { bg:'#fff5f5', border:'#fc8181', text:'#c53030', labelBg:'#fed7d7', labelText:'#9b2c2c', dot:'#e53e3e' },
        critical: { bg:'#fffaf0', border:'#f6ad55', text:'#c05621', labelBg:'#feebc8', labelText:'#7b341e', dot:'#ed8936' },
        warning:  { bg:'#fffff0', border:'#f6e05e', text:'#975a16', labelBg:'#fefcbf', labelText:'#744210', dot:'#d69e2e' },
        good:     { bg:'#f0fff4', border:'#68d391', text:'#276749', labelBg:'#c6f6d5', labelText:'#22543d', dot:'#48bb78' },
        safe:     { bg:'#ebf8ff', border:'#63b3ed', text:'#2b6cb0', labelBg:'#bee3f8', labelText:'#2a4365', dot:'#4299e1' },
    };

    // ── Tidak ada data expired ──
    if (!fifo) {
        return `<div style="display:inline-flex;align-items:center;gap:6px;
                    padding:5px 10px;border-radius:20px;
                    background:#f7fafc;border:1px dashed #cbd5e0;">
            <span style="width:7px;height:7px;border-radius:50%;background:#cbd5e0;flex-shrink:0;"></span>
            <span style="font-size:11px;color:#a0aec0;font-weight:500;">Belum diset</span>
        </div>`;
    }

    const pal   = palette[fifo.status] || palette.safe;
    const icon  = FIFO_ICONS[fifo.status];

    // Label teks
    let statusText, countdownText;
    if (fifo.status === 'expired') {
        statusText    = 'EXPIRED';
        countdownText = `${Math.abs(fifo.daysLeft)} hari lalu`;
    } else if (fifo.daysLeft === 0) {
        statusText    = 'HARI INI';
        countdownText = 'Expired hari ini!';
    } else {
        const map = { critical:'Kritis', warning:'Perhatian', good:'Aman', safe:'Sangat Aman' };
        statusText    = map[fifo.status] || '';
        countdownText = `${fifo.daysLeft} hari lagi`;
    }

    // Tanggal expired formatted
    const expDateStr = p.expired_date
        ? new Date(p.expired_date).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' })
        : '';

    // Progress bar waktu simpan
    let progressHTML = '';
    if (p.entry_date && p.expired_date) {
        const entry   = new Date(p.entry_date);
        const expired = new Date(p.expired_date);
        const today   = new Date();
        const total   = Math.max(1, Math.ceil((expired - entry) / 86400000));
        const used    = Math.ceil((today - entry) / 86400000);
        const pct     = Math.min(100, Math.max(0, Math.round((used / total) * 100)));
        progressHTML = `
        <div style="margin-top:6px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2px;">
                <span style="font-size:9px;color:${pal.text};opacity:.8;">Masa simpan terpakai</span>
                <span style="font-size:9px;font-weight:700;color:${pal.text};">${pct}%</span>
            </div>
            <div style="height:5px;border-radius:99px;background:${pal.labelBg};overflow:hidden;">
                <div style="height:100%;width:${pct}%;background:${pal.dot};border-radius:99px;
                            transition:width .4s ease;"></div>
            </div>
        </div>`;
    }

    // Info baris bawah
    const infoMasuk  = p.entry_date
        ? `<span style="color:#718096;font-size:10px;">📥 Masuk: ${fmtDate(p.entry_date)}</span>` : '';
    const infoSimpan = p.shelf_life_days
        ? `<span style="color:#718096;font-size:10px;">🗓 ${p.shelf_life_days}h simpan</span>` : '';
    const infoRow    = (infoMasuk || infoSimpan)
        ? `<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:5px;">${infoMasuk}${infoSimpan}</div>` : '';

    return `<div style="
                min-width:160px;max-width:200px;
                background:${pal.bg};
                border:1.5px solid ${pal.border};
                border-radius:10px;
                padding:8px 10px;
                font-family:inherit;
                line-height:1.3;">

        <!-- Baris atas: dot + status label + countdown pill -->
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <span style="width:8px;height:8px;border-radius:50%;
                         background:${pal.dot};flex-shrink:0;
                         box-shadow:0 0 0 3px ${pal.labelBg};"></span>
            <span style="font-size:11px;font-weight:700;color:${pal.text};flex:1;">${icon} ${statusText}</span>
            <span style="font-size:10px;font-weight:600;
                         background:${pal.labelBg};color:${pal.labelText};
                         padding:2px 7px;border-radius:20px;white-space:nowrap;">
                ${countdownText}
            </span>
        </div>

        <!-- Tanggal expired -->
        ${expDateStr ? `<div style="margin-top:4px;font-size:11px;color:${pal.text};font-weight:500;">
            📅 ${expDateStr}
        </div>` : ''}

        <!-- Progress bar -->
        ${progressHTML}

        <!-- Info masuk & simpan -->
        ${infoRow}
    </div>`;
}

// ============================================================
// MODAL OPEN / CLOSE
// ============================================================
function openModal() {
    const m = document.getElementById('product-modal');
    m.style.display = '';
    m.classList.add('is-open');
}

function closeModal() {
    const m = document.getElementById('product-modal');
    m.classList.remove('is-open');
    m.style.display = 'none';
    document.getElementById('product-form').reset();
    resetPhotoInput();
    const statusEl = document.getElementById('scan-status');
    if (statusEl) statusEl.className = 'scan-status';
    const btn = document.getElementById('btn-scan-barcode');
    if (btn) btn.classList.remove('scanning');
}

function showAddProductModal() {
    document.getElementById('product-form').reset();
    document.getElementById('product-id').value = '';
    document.getElementById('modal-title').innerHTML = '<i class="fas fa-plus"></i> Tambah Produk Baru';

    const today = new Date().toISOString().split('T')[0];
    document.getElementById('entry_date').value = today;
    document.getElementById('shelf_life_days').value = 365;
    const exp = new Date();
    exp.setDate(exp.getDate() + 365);
    document.getElementById('expired_date').value = exp.toISOString().split('T')[0];

    openModal();
    setTimeout(() => {
        injectPhotoWidget('');
        document.getElementById('barcode').focus();
    }, 120);
}

// ============================================================
// WIDGET FOTO DI MODAL
// ============================================================
function initImageInputStyle() {
    if (document.getElementById('_photo_css')) return;
    const s = document.createElement('style');
    s.id = '_photo_css';
    s.textContent = `
        #photo-widget { margin:14px 0 10px; }
        #photo-widget label.photo-label {
            display:block; font-weight:600; font-size:13px;
            color:#2d3748; margin-bottom:6px;
        }
        .photo-tabs { display:flex; gap:6px; margin-bottom:8px; }
        .photo-tab {
            padding:5px 14px; border-radius:20px; border:1.5px solid #cbd5e0;
            background:#f7fafc; cursor:pointer; font-size:12px; color:#718096;
            font-weight:600; transition:all .18s;
        }
        .photo-tab.active { background:#4299e1; color:#fff; border-color:#4299e1; }
        .photo-panel { display:none; }
        .photo-panel.active { display:block; }
        .photo-panel input[type=file],
        .photo-panel input[type=url] {
            width:100%; padding:7px 10px; border:1.5px solid #e2e8f0;
            border-radius:7px; font-size:13px; box-sizing:border-box;
        }
        .photo-panel input:focus { outline:none; border-color:#4299e1; }
        .photo-hint { font-size:11px; color:#a0aec0; margin-top:3px; }
        .photo-preview-area {
            margin-top:10px; border:2px dashed #e2e8f0; border-radius:10px;
            padding:12px; background:#f8fafc; min-height:70px;
            display:flex; align-items:center; justify-content:center; text-align:center;
        }
        .photo-preview-area .empty-state { color:#cbd5e0; }
        .photo-preview-area .empty-state i { font-size:26px; display:block; margin-bottom:4px; }
        .photo-preview-area .empty-state span { font-size:12px; }
        #_modal_foto_img {
            max-width:160px; max-height:120px; border-radius:8px;
            object-fit:contain; box-shadow:0 2px 8px rgba(0,0,0,.12);
        }
        .btn-hapus-foto {
            display:block; margin:6px auto 0; font-size:12px; color:#e53e3e;
            background:none; border:none; cursor:pointer;
        }
        .btn-hapus-foto:hover { text-decoration:underline; }
    `;
    document.head.appendChild(s);
}

function injectPhotoWidget(currentUrl) {
    initImageInputStyle();

    // Jika widget sudah ada, cukup update preview + hidden field
    if (document.getElementById('photo-widget')) {
        document.getElementById('_foto_hidden').value = currentUrl || '';
        _updatePhotoPreview(currentUrl || '');
        return;
    }

    const form = document.getElementById('product-form');
    if (!form) return;

    const wrap = document.createElement('div');
    wrap.id = 'photo-widget';
    wrap.innerHTML = `
        <label class="photo-label">
            <i class="fas fa-camera"></i> Foto Produk
            <span style="font-weight:400;color:#a0aec0;font-size:12px;"> (opsional)</span>
        </label>

        <div class="photo-tabs">
            <button type="button" class="photo-tab active" id="_ptab_file" onclick="_switchPhotoTab('file')">
                <i class="fas fa-upload"></i> Upload File
            </button>
            <button type="button" class="photo-tab" id="_ptab_url" onclick="_switchPhotoTab('url')">
                <i class="fas fa-link"></i> Pakai URL
            </button>
        </div>

        <div class="photo-panel active" id="_ppanel_file">
            <input type="file" id="_foto_file" accept="image/jpeg,image/png,image/gif,image/webp"
                onchange="_onFotoFile(this)">
            <div class="photo-hint">Format: JPG · PNG · GIF · WebP &nbsp;|&nbsp; Maks 2 MB</div>
        </div>

        <div class="photo-panel" id="_ppanel_url">
            <input type="url" id="_foto_url" placeholder="https://contoh.com/gambar.jpg"
                oninput="_onFotoUrl(this.value)">
            <div class="photo-hint">Masukkan URL gambar yang dapat diakses publik</div>
        </div>

        <input type="hidden" id="_foto_hidden" name="photo_url" value="${escAttr(currentUrl || '')}">

        <div class="photo-preview-area" id="_foto_preview">
            <div class="empty-state" id="_foto_empty">
                <i class="fas fa-image"></i>
                <span>Belum ada foto</span>
            </div>
            <div id="_foto_filled" style="display:none;flex-direction:column;align-items:center;">
                <img id="_modal_foto_img" src="" alt="preview foto">
                <button type="button" class="btn-hapus-foto" onclick="_clearFoto()">
                    <i class="fas fa-times-circle"></i> Hapus foto
                </button>
            </div>
        </div>
    `;

    // Sisipkan sebelum tombol (modal-form-footer ada di dalam form)
    const footer = form.querySelector('.modal-form-footer, .form-footer, .form-actions');
    if (footer) {
        form.insertBefore(wrap, footer);
    } else {
        form.appendChild(wrap);
    }

    _updatePhotoPreview(currentUrl || '');
}

function _switchPhotoTab(tab) {
    ['file','url'].forEach(t => {
        document.getElementById(`_ppanel_${t}`)?.classList.toggle('active', t === tab);
        document.getElementById(`_ptab_${t}`)?.classList.toggle('active', t === tab);
    });
}

function _onFotoFile(input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        alert('❌ File terlalu besar! Maksimal 2MB.');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('_foto_hidden').value = e.target.result;
        _updatePhotoPreview(e.target.result);
    };
    reader.readAsDataURL(file);
}

let _urlTimer = null;
function _onFotoUrl(val) {
    clearTimeout(_urlTimer);
    _urlTimer = setTimeout(() => {
        document.getElementById('_foto_hidden').value = val;
        _updatePhotoPreview(val);
    }, 600);
}

function _updatePhotoPreview(url) {
    const empty  = document.getElementById('_foto_empty');
    const filled = document.getElementById('_foto_filled');
    const img    = document.getElementById('_modal_foto_img');
    if (!empty || !filled || !img) return;

    if (!url) {
        empty.style.display  = '';
        filled.style.display = 'none';
        return;
    }
    img.src = url;
    img.onload  = () => { empty.style.display = 'none';  filled.style.display = 'flex'; };
    img.onerror = () => { empty.style.display = '';      filled.style.display = 'none'; };
}

function _clearFoto() {
    const hid = document.getElementById('_foto_hidden');
    const fi  = document.getElementById('_foto_file');
    const ui  = document.getElementById('_foto_url');
    if (hid) hid.value = '';
    if (fi)  fi.value  = '';
    if (ui)  ui.value  = '';
    _updatePhotoPreview('');
}

function resetPhotoInput() {
    _clearFoto();
    _switchPhotoTab('file');
}

// ============================================================
// EDIT PRODUK
// ============================================================
async function editProduct(id) {
    try {
        const res = await fetch(`backend/api/products.php?id=${id}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const p = await res.json();
        if (p.error) { alert(p.error); return; }

        document.getElementById('product-id').value      = p.id;
        document.getElementById('barcode').value          = p.barcode         || '';
        document.getElementById('name').value             = p.name            || '';
        document.getElementById('category').value         = p.category        || 'Lainnya';
        document.getElementById('purchase_price').value   = p.purchase_price  || 0;
        document.getElementById('selling_price').value    = p.selling_price   || 0;
        document.getElementById('stock').value            = p.stock           || 0;
        document.getElementById('min_stock').value        = p.min_stock       || 10;
        document.getElementById('unit').value             = p.unit            || 'pcs';
        document.getElementById('entry_date').value       = p.entry_date      || '';
        document.getElementById('shelf_life_days').value  = p.shelf_life_days || '';
        document.getElementById('expired_date').value     = p.expired_date    || '';

        document.getElementById('modal-title').innerHTML = '<i class="fas fa-edit"></i> Edit Produk';
        openModal();
        setTimeout(() => injectPhotoWidget(p.photo_url || ''), 80);

    } catch (err) {
        alert('Gagal memuat data produk: ' + err.message);
    }
}

// ============================================================
// SAVE PRODUK
// ============================================================
async function saveProduct() {
    const productId = document.getElementById('product-id').value;
    const photoUrl  = (document.getElementById('_foto_hidden')?.value || '').trim();

    const data = {
        barcode         : document.getElementById('barcode').value.trim(),
        name            : document.getElementById('name').value.trim(),
        category        : document.getElementById('category').value,
        purchase_price  : parseFloat(document.getElementById('purchase_price').value) || 0,
        selling_price   : parseFloat(document.getElementById('selling_price').value)  || 0,
        stock           : parseInt(document.getElementById('stock').value)             || 0,
        min_stock       : parseInt(document.getElementById('min_stock').value)         || 10,
        unit            : document.getElementById('unit').value,
        entry_date      : document.getElementById('entry_date').value      || null,
        expired_date    : document.getElementById('expired_date').value    || null,
        shelf_life_days : parseInt(document.getElementById('shelf_life_days').value)   || null,
        photo_url       : photoUrl || null,
    };

    if (!data.barcode) { alert('Barcode tidak boleh kosong!'); return; }
    if (!data.name)    { alert('Nama produk tidak boleh kosong!'); return; }
    if (data.selling_price <= data.purchase_price) {
        alert('Harga jual harus lebih besar dari harga beli!'); return;
    }
    if (data.entry_date && data.expired_date && new Date(data.expired_date) <= new Date(data.entry_date)) {
        alert('Tanggal expired harus setelah tanggal masuk!'); return;
    }

    const btnSimpan = document.getElementById('btn-simpan');
    if (btnSimpan) { btnSimpan.disabled = true; btnSimpan.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...'; }

    try {
        const method = productId ? 'PUT' : 'POST';
        if (productId) data.id = parseInt(productId);

        const res = await fetch('backend/api/products.php', {
            method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const rawText = await res.text();
        let result;
        try { result = JSON.parse(rawText); }
        catch (e) {
            alert('❌ Server error (PHP):\n' + rawText.substring(0, 300));
            return;
        }

        if (result.success) {
            alert('✅ ' + (result.message || 'Produk berhasil disimpan!'));
            closeModal();
            loadProducts();
        } else {
            const errMsg = result.error || 'Terjadi kesalahan';
            const dbgMsg = result.debug ? '\n\nDetail: ' + result.debug : '';
            alert('❌ ' + errMsg + dbgMsg);
        }
    } catch (err) {
        alert('Gagal menyimpan: ' + err.message);
    } finally {
        if (btnSimpan) { btnSimpan.disabled = false; btnSimpan.innerHTML = '<i class="fas fa-save"></i> Simpan Produk'; }
    }
}

// ============================================================
// DELETE PRODUK
// ============================================================
async function deleteProduct(id, name, btn) {
    if (!confirm(`Hapus produk "${name}"?\n\nData yang dihapus tidak dapat dikembalikan!`)) return;
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; }
    try {
        const res    = await fetch(`backend/api/products.php?id=${id}`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        });
        const result = await res.json();
        if (result.success) {
            alert('✅ ' + result.message);
            loadProducts();
        } else {
            let msg = '❌ ' + (result.error || 'Terjadi kesalahan');
            if (res.status === 409 && result.message) msg += '\n\n' + result.message;
            alert(msg);
        }
    } catch (err) {
        alert('❌ Gagal menghapus: ' + err.message);
    } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash"></i> Hapus'; }
    }
}

// ============================================================
// UTILS
// ============================================================
function esc(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
function escAttr(str) {
    return (str || '').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
function fmtDate(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' });
}