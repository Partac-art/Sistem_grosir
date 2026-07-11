console.log('Product.js v3.7 loaded (tipe sederhana + fix bug filter setelah simpan)');

// Utility
const esc     = s => String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
const escAttr = s => String(s||'').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
const fmtDate   = d => d ? new Date(d).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '—';
const fmtRupiah = n => 'Rp ' + Number(n||0).toLocaleString('id-ID');

// ============================================================
// MASTER KATEGORI — satu tempat, berlaku di modal & filter
// 3 kelompok: CEPAT BASI | MENENGAH | BARANG MATI
// ============================================================
const KATEGORI_LIST = [
    // ── FRESH STOCK — barang sensitif, cepat turun kualitas, buang saat expired ──
    { value: 'Fresh Stock', label: 'Fresh Stock', grup: 'fresh', keterangan: 'Barang sensitif & cepat turun kualitas — buang saat expired' },

    // ── ACTIVE STOCK — barang utama penjualan aktif, kemasan pabrik, retur supplier ──
    { value: 'Active Stock', label: 'Active Stock', grup: 'active', keterangan: 'Barang utama penjualan aktif — retur ke supplier saat expired' },

    // ── LONGLIFE STOCK — barang tahan lama, slow moving, cek kondisi fisik ──
    { value: 'Longlife Stock', label: 'Longlife Stock', grup: 'longlife', keterangan: 'Barang tahan lama & slow moving — cek kondisi fisik saat expired' },
];

const GRUP_LABEL = {
    fresh    : 'FRESH STOCK — Barang sensitif, cepat turun kualitas',
    active   : 'ACTIVE STOCK — Barang utama, penjualan aktif',
    longlife : 'LONGLIFE STOCK — Barang tahan lama, slow moving',
};

// ============================================================
// MASTER TIPE PRODUK — jenis barang grosir sembako
// ============================================================
const TIPE_PRODUK_LIST = [
    'Bahan Pokok',
    'Minuman',
    'Makanan Ringan',
    'Mie & Bihun',
    'Bumbu & Rempah',
    'Minyak & Lemak',
    'Produk Segar',
    'Daging & Ikan',
    'Susu & Olahannya',
    'Kebersihan',
    'Perawatan Diri',
    'Rokok',
    'Lainnya',
];
const GRUP_COLOR = {
    fresh    : '#c53030',
    active   : '#975a16',
    longlife : '#276749',
};

/**
 * Inject opsi kategori ke <select id="category"> di modal form.
 * Dipanggil sekali saat DOMContentLoaded, dan saat modal buka (kalau select masih kosong).
 */
function injectKategoriOptions(selectedValue) {
    const sel = document.getElementById('category');
    if (!sel) return;

    // Cek apakah sudah di-inject sebelumnya
    if (sel.dataset.injected === '1') {
        if (selectedValue) sel.value = selectedValue;
        return;
    }

    sel.innerHTML = '';

    let currentGrup = null;
    KATEGORI_LIST.forEach(k => {
        if (k.grup !== currentGrup) {
            currentGrup = k.grup;
            const og = document.createElement('optgroup');
            og.label = GRUP_LABEL[k.grup];
            og.style.color = GRUP_COLOR[k.grup];
            og.style.fontWeight = '700';
            sel.appendChild(og);
        }
        const opt = document.createElement('option');
        opt.value = k.value;
        opt.textContent = k.label;
        opt.title = k.keterangan;
        sel.lastChild.appendChild(opt);
    });

    sel.dataset.injected = '1';
    if (selectedValue) sel.value = selectedValue;
    // Trigger update shelf_life_days default saat kategori berubah
    sel.addEventListener('change', onKategoriChange);
}

/**
 * Saat kategori berubah → isi default shelf_life_days dan tunjukkan hint.
 */
function onKategoriChange() {
    const sel   = document.getElementById('category');
    const shelfInput = document.getElementById('shelf_life_days');
    if (!sel || !shelfInput || shelfInput.value) return; // jangan override kalau sudah diisi

    const cat  = (sel.value || '').toLowerCase();
    let defaultShelf = 730; // Longlife Stock
    if (cat.includes('fresh'))    defaultShelf = 14;
    else if (cat.includes('active')) defaultShelf = 365;

    shelfInput.placeholder = `Default: ${defaultShelf} hari`;
}

/**
 * Inject opsi tipe produk ke <select id="product_type"> di modal form.
 * Selalu rebuild tiap kali dipanggil agar tidak ada state stale.
 */
function injectTipeProdukOptions(selectedValue) {
    const sel = document.getElementById('product_type');
    if (!sel) return;
    sel.innerHTML = '<option value="">-- Pilih Tipe Produk --</option>';
    TIPE_PRODUK_LIST.forEach(tipe => {
        const opt = document.createElement('option');
        opt.value = tipe;
        opt.textContent = tipe;
        sel.appendChild(opt);
    });
    if (selectedValue) sel.value = selectedValue;
}

/**
 * Populate dropdown filter tipe di atas tabel.
 * Hanya inject sekali (dataset.injected guard).
 */
function populateFilterTipe() {
    const sel = document.getElementById('filter-type');
    if (!sel || sel.dataset.injected === '1') return;
    const firstOpt = sel.options[0];
    sel.innerHTML = '';
    if (firstOpt) sel.appendChild(firstOpt);
    TIPE_PRODUK_LIST.forEach(tipe => {
        const opt = document.createElement('option');
        opt.value = tipe;
        opt.textContent = tipe;
        sel.appendChild(opt);
    });
    sel.dataset.injected = '1';
}

/**
 * Populate dropdown filter kategori di halaman (di atas tabel).
 */
function populateFilterKategori() {
    const sel = document.getElementById('filter-category');
    if (!sel || sel.dataset.injected === '1') return;

    // Pertahankan option "Semua Kategori" pertama
    const firstOpt = sel.options[0];
    sel.innerHTML = '';
    if (firstOpt) sel.appendChild(firstOpt);

    let currentGrup = null;
    KATEGORI_LIST.forEach(k => {
        if (k.grup !== currentGrup) {
            currentGrup = k.grup;
            const og = document.createElement('optgroup');
            og.label = GRUP_LABEL[k.grup];
            sel.appendChild(og);
        }
        const opt = document.createElement('option');
        opt.value = k.value;
        opt.textContent = k.label;
        sel.lastChild.appendChild(opt);
    });

    sel.dataset.injected = '1';
}

document.addEventListener('DOMContentLoaded', function () {
    loadProducts();
    initImageInputStyle();
    populateFilterKategori();
    populateFilterTipe();
    injectKategoriOptions(); // inject awal (kalau modal sudah di DOM)
    injectTipeProdukOptions(); // inject awal tipe produk

    // ── Modal Info Kategori: event delegation di document level
    //    agar tombol #btn-info-kategori selalu terbaca meski berada di dalam modal
    document.addEventListener('click', function (e) {
        // Tombol buka modal info
        if (e.target.closest && e.target.closest('#btn-info-kategori')) {
            e.stopPropagation();
            var mInfo = document.getElementById('modal-info-kategori');
            if (mInfo) mInfo.classList.add('is-open');
            return;
        }
        // Tombol tutup modal info
        if (e.target.closest && e.target.closest('#btn-close-info-modal')) {
            var mInfo = document.getElementById('modal-info-kategori');
            if (mInfo) mInfo.classList.remove('is-open');
            return;
        }
        // Klik backdrop modal info
        var mInfo = document.getElementById('modal-info-kategori');
        if (mInfo && e.target === mInfo) mInfo.classList.remove('is-open');
    });

    // Observer: inject widget foto + opsi kategori ketika modal terbuka
    const modal = document.getElementById('product-modal');
    if (modal) {
        new MutationObserver((mutations) => {
            for (const m of mutations) {
                const isOpen = modal.classList.contains('is-open');
                // Hanya jalankan saat modal baru DIBUKA (ada 'is-open' di classList)
                const wasAdded = Array.from(m.addedClasses || []).includes('is-open') ||
                    (m.oldValue !== null && !m.oldValue.includes('is-open') && isOpen);
                if (isOpen) {
                    if (!document.getElementById('photo-widget')) setTimeout(() => injectPhotoWidget(''), 80);
                    injectKategoriOptions();
                    // injectTipeProdukOptions dipanggil dari showAddProductModal/editProduct
                }
            }
        }).observe(modal, { attributes: true, attributeFilter: ['class'], attributeOldValue: true });
    }
});

// ============================================================
// LOAD & RENDER TABEL
// ============================================================
async function loadProducts() {
 const tbody = document.querySelector('#products-table tbody');
 if (tbody) {
 tbody.innerHTML = `<tr><td colspan="12" style="text-align:center;padding:40px;color:#718096;">
 <i class="fas fa-spinner fa-spin"></i> Memuat data...
 </td></tr>`;
 }

 try {
 const ts = Date.now();
 const res = await fetch(`backend/api/products.php?_=${ts}`, {
 cache: 'no-cache',
 headers: { 'Cache-Control': 'no-cache' }
 });

 if (!res.ok) throw new Error(`HTTP ${res.status}`);

 let products = await res.json();
 window._productsCache = products; // cache untuk openFifoDetail modal

 const searchTerm = (document.getElementById('search-product').value || '').toLowerCase();
 const category   = (document.getElementById('filter-category') || {}).value || '';
 const typeFilter  = (document.getElementById('filter-type')    || {}).value || '';
 if (searchTerm) {
 products = products.filter(p =>
 (p.name     || '').toLowerCase().includes(searchTerm) ||
 (p.barcode  || '').toLowerCase().includes(searchTerm) ||
 (p.category || '').toLowerCase().includes(searchTerm) ||
 (p.product_type || '').toLowerCase().includes(searchTerm)
 );
 }
 if (category)   products = products.filter(p => p.category     === category);
 if (typeFilter) products = products.filter(p => (p.product_type || '') === typeFilter);

 renderTable(products);

 } catch (err) {
 console.error('loadProducts error:', err);
 const tbody = document.querySelector('#products-table tbody');
 if (tbody) {
 tbody.innerHTML = `<tr><td colspan="12" style="text-align:center;color:#e53e3e;padding:30px;">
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
 tbody.innerHTML = `<tr><td colspan="12" style="text-align:center;padding:40px;color:#718096;">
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

 const stock = parseInt(p.stock || 0);
 const minStock = parseInt(p.min_stock || 0);
 const isLow = stock <= minStock;
 const buyPrice = parseInt(p.purchase_price || 0);
 const sellPrice = parseInt(p.selling_price || 0);
 const createdBy = p.created_by || 'System';

 const fifo = getFifoStatus(p);
 if (fifo?.zona === 'expired') tr.classList.add('row-expired');
 if (fifo?.zona === 'merah')   tr.classList.add('row-critical'); // fresh/active/longlife semua pakai zona merah

 tr.innerHTML = `
 <td style="text-align:center;padding:6px;">${buildFotoCell(p)}</td>
 <td><strong>${esc(p.barcode || '-')}</strong></td>
 <td>${esc(p.name || '-')}</td>
 <td><span class="badge">${esc(p.category || 'Lainnya')}</span></td>
 <td>${buildTipeBadge(p.product_type)}</td>
 <td class="${isLow ? 'low-stock' : ''}">${stock} ${esc(p.unit || 'pcs')}</td>
 <td>Rp ${buyPrice.toLocaleString('id-ID')}</td>
 <td>Rp ${sellPrice.toLocaleString('id-ID')}</td>
 <td>${esc(p.unit || 'pcs')}</td>
 <td><span class="badge-user"><i class="fas fa-user"></i> ${esc(createdBy)}</span></td>
 <td style="min-width:150px;">${buildFifoCell(p)}</td>
 <td>
 <div class="action-buttons">
 <button class="btn-edit" data-action="edit" data-id="${p.id}">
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

// Badge tipe produk di tabel
function buildTipeBadge(tipe) {
    if (!tipe) return `<span style="font-size:11px;color:#a0aec0;">—</span>`;
    return `<span style="display:inline-block;padding:2px 9px;border-radius:10px;font-size:11px;
                font-weight:600;background:#e9f5ff;color:#2b6cb0;border:1px solid #bee3f8;
                white-space:nowrap;">${esc(tipe)}</span>`;
}

// Foto thumbnail di tabel 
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
 if (btn.dataset.action === 'edit') editProduct(id);
 if (btn.dataset.action === 'delete') deleteProduct(id, btn.dataset.name || '', btn);
}


function getExpiryProfile(p) {
    const shelf = parseInt(p.shelf_life_days) || 0;
    const cat   = (p.category || '').toLowerCase();

    // Mapping kategori ke grup (sinkron dengan KATEGORI_LIST di atas)
    // Deteksi tipe dari nilai kategori langsung
    let tipe = 'longlife'; // default
    if (cat.includes('fresh'))    tipe = 'fresh';
    else if (cat.includes('active')) tipe = 'active';

    const defaultShelf = { fresh: 14, active: 365, longlife: 730 }[tipe];
    const base = shelf > 0 ? shelf : defaultShelf;

    const t = {
        fresh   : { merah: Math.max(1,  Math.round(base * 0.25)), kuning: Math.max(3,  Math.round(base * 0.50)) },
        active  : { merah: Math.max(14, Math.round(base * 0.10)), kuning: Math.max(30, Math.round(base * 0.20)) },
        longlife: { merah: Math.max(7,  Math.round(base * 0.05)), kuning: Math.max(14, Math.round(base * 0.15)) },
    }[tipe];

    return { tipe, thresholds: t };
}

/**
 * Label per tipe & zona — bahasa sesuai kondisi grosir
 */
function getExpiryLabels(tipe) {
    return {
        fresh   : { expired:'Tidak Layak — Segera Buang',  merah:'Segera Buang / Jual',   kuning:'Kualitas Menurun',    hijau:'Kualitas Terjaga'     },
        active  : { expired:'Expired — Proses Retur',      merah:'Segera Ajukan Retur',   kuning:'Mendekati Expired',   hijau:'Stok Aktif Aman'      },
        longlife: { expired:'Habis Masa — Cek Fisik',      merah:'Periksa Kondisi Fisik', kuning:'Pantau Stok Lama',    hijau:'Stok Aman'            },
    }[tipe] || { expired:'EXPIRED', merah:'Kritis', kuning:'Perhatian', hijau:'Aman' };
}

function getFifoStatus(p) {
    if (!p.expired_date) return null;
    const today   = new Date(); today.setHours(0,0,0,0);
    const expDate = new Date(p.expired_date); expDate.setHours(0,0,0,0);
    const daysLeft = Math.ceil((expDate - today) / 86400000);

    const { tipe, thresholds } = getExpiryProfile(p);
    const t = thresholds;

    let zona;
    if (daysLeft < 0)              zona = 'expired';
    else if (daysLeft <= t.merah)  zona = 'merah';
    else if (daysLeft <= t.kuning) zona = 'kuning';
    else                           zona = 'hijau';

    return { zona, daysLeft, tipe, thresholds: t };
}

const FIFO_ICONS = { expired:'', merah:'', kuning:'', hijau:'', none:'' };

// ============================================================
// BUILD FIFO CELL — badge compact di tabel, klik buka modal
// ============================================================
function buildFifoCell(p) {
    const fifo = getFifoStatus(p);

    const PAL = {
        expired : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', dot:'#e53e3e' },
        merah   : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', dot:'#e53e3e' },
        kuning  : { bg:'#fffff0', border:'#f6ad55', text:'#975a16', chip:'#feebc8', dot:'#ed8936' },
        hijau   : { bg:'#f0fff4', border:'#68d391', text:'#276749', chip:'#c6f6d5', dot:'#48bb78' },
        none    : { bg:'#f7fafc', border:'#cbd5e0', text:'#a0aec0', chip:'#edf2f7', dot:'#cbd5e0' },
    };

    if (!fifo) {
        return `<div style="display:inline-flex;align-items:center;gap:5px;
                    padding:5px 10px;border-radius:8px;
                    background:#f7fafc;border:1.5px dashed #cbd5e0;">
            <span style="width:7px;height:7px;border-radius:50%;background:#cbd5e0;flex-shrink:0;"></span>
            <span style="font-size:10px;color:#a0aec0;font-weight:500;">Belum diset</span>
        </div>`;
    }

    const pal      = PAL[fifo.zona] || PAL.hijau;
    const labelMap = getExpiryLabels(fifo.tipe);
    const statusText = fifo.zona === 'expired' ? labelMap.expired
                     : fifo.daysLeft === 0      ? labelMap.merah
                     : labelMap[fifo.zona];
    const pillDays = fifo.zona === 'expired'
        ? `${Math.abs(fifo.daysLeft)}h lalu`
        : fifo.daysLeft === 0 ? 'Hari ini!'
        : `${fifo.daysLeft} hr`;

    const expiredExtraStyle = fifo.zona === 'expired'
        ? 'background:#1a202c;border-color:#e53e3e;'
        : '';

    return `<div onclick="openFifoDetail(${p.id})"
                title="Klik untuk detail lengkap"
                style="display:inline-flex;align-items:center;gap:6px;
                       padding:5px 10px 5px 7px;border-radius:8px;
                       background:${pal.bg};border:1.5px solid ${pal.border};
                       cursor:pointer;user-select:none;
                       box-shadow:0 1px 3px rgba(0,0,0,.06);
                       transition:box-shadow .15s;${expiredExtraStyle}"
                onmouseenter="this.style.boxShadow='0 3px 8px rgba(0,0,0,.13)'"
                onmouseleave="this.style.boxShadow='0 1px 3px rgba(0,0,0,.06)'">
        <span style="width:8px;height:8px;border-radius:50%;flex-shrink:0;
                     background:${pal.dot};box-shadow:0 0 0 2px ${pal.chip};"></span>
        <div style="line-height:1.25;">
            <div style="font-size:10px;font-weight:700;color:${fifo.zona==='expired'?'#fc8181':pal.text};white-space:nowrap;">
                ${fifo.zona === 'expired' ? '⚫ ' : ''}${statusText}
            </div>
            <div style="font-size:10px;color:${fifo.zona==='expired'?'#fc8181':pal.text};opacity:.85;white-space:nowrap;">
                ${pillDays}
            </div>
        </div>
    </div>`;
}

// ============================================================
// FIFO DETAIL MODAL — popup kecil saat card diklik
// ============================================================
(function setupFifoDetailModal() {
    if (document.getElementById('fifo-detail-overlay')) return;

    const overlay = document.createElement('div');
    overlay.id = 'fifo-detail-overlay';
    overlay.style.cssText = `
        display:none;position:fixed;inset:0;z-index:9999;
        background:rgba(0,0,0,0.35);
        align-items:center;justify-content:center;`;
    overlay.innerHTML = `<div id="fifo-detail-box" style="
        background:#fff;border-radius:14px;padding:20px 22px;
        min-width:260px;max-width:320px;width:90%;
        box-shadow:0 8px 32px rgba(0,0,0,0.18);
        position:relative;font-family:inherit;">
        <div id="fifo-detail-content"></div>
    </div>`;

    // Klik luar box → tutup
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) closeFifoDetail();
    });

    document.body.appendChild(overlay);
})();

function openFifoDetail(productId) {
    const p = (window._productsCache || []).find(x => x.id == productId);
    if (!p) return;

    const fifo = getFifoStatus(p);
    if (!fifo) return;

    const PAL = {
        expired : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', chipText:'#9b2c2c', dot:'#e53e3e', bar:'#fc8181' },
        merah   : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', chipText:'#9b2c2c', dot:'#e53e3e', bar:'#fc8181' },
        kuning  : { bg:'#fffbeb', border:'#f6ad55', text:'#975a16', chip:'#feebc8', chipText:'#7b341e', dot:'#ed8936', bar:'#f6ad55' },
        hijau   : { bg:'#f0fff4', border:'#68d391', text:'#276749', chip:'#c6f6d5', chipText:'#22543d', dot:'#48bb78', bar:'#48bb78' },
    };
    const pal = PAL[fifo.zona] || PAL.hijau;
    const labelMap = getExpiryLabels(fifo.tipe);

    const statusText = fifo.zona === 'expired' ? labelMap.expired
        : fifo.daysLeft === 0 ? labelMap.merah : labelMap[fifo.zona];
    const countdownText = fifo.zona === 'expired'
        ? `${Math.abs(fifo.daysLeft)} hari lalu (sudah lewat)`
        : fifo.daysLeft === 0 ? 'Expired hari ini!'
        : `${fifo.daysLeft} hari lagi`;

    const TIPE_LABEL = { fresh:'Fresh Stock', active:'Active Stock', longlife:'Longlife Stock' };
    const TIPE_DESC  = {
        fresh   : 'Barang sensitif — buang saat tidak layak',
        active  : 'Kemasan pabrik — retur ke supplier saat expired',
        longlife : 'Barang tahan lama — cek kondisi fisik',
    };
    const TIPE_ACTION = {
        expired : { fresh:'Segera keluarkan dari rak & buang', active:'Hubungi supplier untuk proses retur', longlife:'Cek kondisi fisik, putuskan jual/buang' },
        merah   : { fresh:'Jual hari ini atau buang segera',   active:'Siapkan dokumen retur ke supplier',  longlife:'Periksa fisik, jual dengan diskon' },
        kuning  : { fresh:'Prioritaskan penjualan',            active:'Pantau dan siapkan retur',          longlife:'Monitor, jual lebih aktif' },
        hijau   : { fresh:'Kondisi baik, jaga rotasi',         active:'Stok normal, FIFO tetap jalan',     longlife:'Aman, pantau rutin' },
    };

    const fmtTgl = d => d ? new Date(d).toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' }) : '—';
    const expDateStr   = fmtTgl(p.expired_date);
    const entryDateStr = fmtTgl(p.entry_date);

    // Progress bar
    let pct = 0, progressHTML = '';
    if (p.entry_date && p.expired_date) {
        const total = Math.max(1, Math.ceil((new Date(p.expired_date) - new Date(p.entry_date)) / 86400000));
        const used  = Math.ceil((new Date() - new Date(p.entry_date)) / 86400000);
        pct = Math.min(100, Math.max(0, Math.round((used / total) * 100)));
        const barColor = pct >= 90 ? '#e53e3e' : pct >= 60 ? '#ed8936' : '#48bb78';
        progressHTML = `
        <div style="margin:12px 0 4px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
                <span style="font-size:11px;color:#718096;font-weight:500;">Masa simpan terpakai</span>
                <span style="font-size:12px;font-weight:700;color:${barColor};">${pct}%</span>
            </div>
            <div style="height:8px;border-radius:99px;background:#e2e8f0;overflow:hidden;">
                <div style="height:100%;width:${pct}%;background:${barColor};border-radius:99px;
                            transition:width .6s ease;"></div>
            </div>
        </div>`;
    }

    // Rekomendasi tindakan
    const action = (TIPE_ACTION[fifo.zona] || TIPE_ACTION.hijau)[fifo.tipe] || '';

    // Batch info dari data produk (kalau ada)
    const totalBatch = parseInt(p.total_active_batches || 0);
    const batchQty   = parseInt(p.nearest_batch_qty || 0);
    const batchCode  = p.nearest_batch_code || null;
    const allBatches = Array.isArray(p.active_batches) ? p.active_batches : [];

    let batchHTML = '';
    if (totalBatch > 0) {
        const batchRows = allBatches.slice(0, 5).map((b, i) => {
            const bd = b.days_until_expired !== null ? parseInt(b.days_until_expired) : null;
            const bStatus = bd === null ? 'none' : bd < 0 ? 'expired' : bd <= 7 ? 'merah' : bd <= 30 ? 'kuning' : 'hijau';
            const bColors = { expired:'#e53e3e', merah:'#e53e3e', kuning:'#ed8936', hijau:'#48bb78', none:'#a0aec0' };
            const bChip   = { expired:'#fed7d7', merah:'#fed7d7', kuning:'#feebc8', hijau:'#c6f6d5', none:'#edf2f7' };
            const bTxt    = { expired:'#9b2c2c', merah:'#9b2c2c', kuning:'#7b341e', hijau:'#22543d', none:'#718096' };
            const bdStr   = bd === null ? '—' : bd < 0 ? `${Math.abs(bd)}h lalu` : bd === 0 ? 'Hari ini' : `${bd}h lagi`;
            const expStr  = b.expired_date ? new Date(b.expired_date).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '—';
            return `<div style="display:flex;align-items:center;gap:8px;
                               padding:6px 8px;border-radius:7px;
                               background:${i===0?pal.bg:'#f7fafc'};
                               border:1px solid ${i===0?pal.border:'#e2e8f0'};">
                <div style="font-size:10px;font-weight:700;color:#a0aec0;min-width:16px;">
                    ${String(i+1).padStart(2,'0')}
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:11px;font-weight:600;color:#2d3748;">
                        ${b.batch_code || 'Batch '+(i+1)}
                    </div>
                    <div style="font-size:10px;color:#718096;">Exp: ${expStr}</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:11px;font-weight:700;color:#2d3748;">
                        ${parseInt(b.quantity_remaining||0)} ${p.unit||'pcs'}
                    </div>
                    <div style="font-size:10px;padding:1px 6px;border-radius:10px;
                                background:${bChip[bStatus]};color:${bTxt[bStatus]};font-weight:600;">
                        ${bdStr}
                    </div>
                </div>
            </div>`;
        }).join('');
        const moreNote = allBatches.length > 5
            ? `<div style="font-size:10px;color:#a0aec0;text-align:center;padding-top:4px;">+${allBatches.length-5} batch lainnya</div>` : '';
        batchHTML = `
        <div style="margin-top:12px;">
            <div style="font-size:11px;font-weight:700;color:#4a5568;margin-bottom:6px;
                        display:flex;align-items:center;gap:6px;">
                <span>Daftar Batch Aktif</span>
                <span style="background:#e2e8f0;color:#718096;font-size:10px;
                             padding:1px 7px;border-radius:10px;">${totalBatch} batch</span>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;">
                ${batchRows}
            </div>
            ${moreNote}
        </div>`;
    }

    document.getElementById('fifo-detail-content').innerHTML = `
        <!-- Status header -->
        <div style="background:${pal.bg};border:1.5px solid ${pal.border};
                    border-radius:10px;padding:12px 14px;margin-bottom:12px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="width:10px;height:10px;border-radius:50%;
                             background:${pal.dot};flex-shrink:0;
                             box-shadow:0 0 0 4px ${pal.chip};"></span>
                <span style="font-size:13px;font-weight:700;color:${pal.text};flex:1;">${statusText}</span>
                <span style="font-size:11px;font-weight:700;
                             background:${pal.chip};color:${pal.chipText};
                             padding:3px 10px;border-radius:20px;white-space:nowrap;">
                    ${countdownText}
                </span>
            </div>
            <div style="margin-top:8px;font-size:11px;color:${pal.text};
                        background:${pal.chip};border-radius:6px;padding:5px 8px;">
                Tindakan: ${action}
            </div>
        </div>

        <!-- Nama & kategori -->
        <div style="margin-bottom:10px;">
            <div style="font-size:14px;font-weight:700;color:#1a202c;">${p.name || '—'}</div>
            <div style="display:flex;align-items:center;gap:6px;margin-top:3px;">
                <span style="font-size:10px;font-weight:600;background:${pal.chip};color:${pal.chipText};
                             padding:2px 8px;border-radius:10px;">${TIPE_LABEL[fifo.tipe]}</span>
                <span style="font-size:10px;color:#718096;">${TIPE_DESC[fifo.tipe]}</span>
            </div>
        </div>

        <!-- Grid info 2x2 -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:4px;">
            <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
                <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
                            letter-spacing:.5px;margin-bottom:3px;">Tanggal Masuk</div>
                <div style="font-size:12px;font-weight:700;color:#2d3748;">${entryDateStr}</div>
            </div>
            <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
                <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
                            letter-spacing:.5px;margin-bottom:3px;">Tanggal Expired</div>
                <div style="font-size:12px;font-weight:700;color:${pal.text};">${expDateStr}</div>
            </div>
            <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
                <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
                            letter-spacing:.5px;margin-bottom:3px;">Lama Simpan</div>
                <div style="font-size:12px;font-weight:700;color:#2d3748;">
                    ${p.shelf_life_days ? p.shelf_life_days+' hari' : '—'}
                </div>
            </div>
            <div style="background:${pal.bg};border:1px solid ${pal.border};border-radius:8px;padding:8px 10px;">
                <div style="font-size:9px;color:${pal.text};font-weight:600;text-transform:uppercase;
                            letter-spacing:.5px;margin-bottom:3px;">Sisa Masa</div>
                <div style="font-size:12px;font-weight:700;color:${pal.text};">${countdownText}</div>
            </div>
        </div>

        <!-- Progress bar -->
        ${progressHTML}

        <!-- Daftar batch -->
        ${batchHTML}

        <!-- Tombol tutup -->
        <button onclick="closeFifoDetail()"
            style="margin-top:14px;width:100%;padding:9px;border:none;border-radius:8px;
                   background:${pal.chip};color:${pal.text};font-weight:700;font-size:13px;
                   cursor:pointer;letter-spacing:.3px;">
            Tutup
        </button>`;

    document.getElementById('fifo-detail-overlay').style.display = 'flex';
}

function closeFifoDetail() {
    const overlay = document.getElementById('fifo-detail-overlay');
    if (overlay) overlay.style.display = 'none';
}
// ============================================================
// MODAL — Tambah / Edit Produk
// ============================================================
function showAddProductModal() {
    document.getElementById('modal-title').innerHTML = '<i class="fas fa-plus"></i> Tambah Produk Baru';
    document.getElementById('product-id').value = '';
    document.getElementById('product-form').reset();
    // Reset foto widget
    const pw = document.getElementById('photo-widget');
    if (pw) pw.remove();
    // Buka modal dulu
    document.getElementById('product-modal').classList.add('is-open');
    // Inject setelah modal terbuka
    injectKategoriOptions('');
    injectTipeProdukOptions('');
    injectPhotoWidget('');
    setTimeout(() => document.getElementById('barcode').focus(), 100);
}

function closeModal() {
    document.getElementById('product-modal').classList.remove('is-open');
    const pw = document.getElementById('photo-widget');
    if (pw) pw.remove();
}

async function editProduct(id) {
    try {
        const res = await fetch(`backend/api/products.php?id=${id}&_=${Date.now()}`);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const p = await res.json();

        document.getElementById('modal-title').innerHTML = '<i class="fas fa-edit"></i> Edit Produk';
        document.getElementById('product-id').value    = p.id;
        document.getElementById('barcode').value       = p.barcode || '';
        document.getElementById('name').value          = p.name || '';
        document.getElementById('purchase_price').value = p.purchase_price || '';
        document.getElementById('selling_price').value  = p.selling_price || '';
        document.getElementById('stock').value          = p.stock || 0;
        document.getElementById('min_stock').value      = p.min_stock || 10;
        document.getElementById('unit').value           = p.unit || 'pcs';
        document.getElementById('entry_date').value     = p.entry_date ? p.entry_date.split(' ')[0] : '';
        document.getElementById('shelf_life_days').value = p.shelf_life_days || '';
        document.getElementById('expired_date').value   = p.expired_date ? p.expired_date.split(' ')[0] : '';

        // Buka modal dulu
        document.getElementById('product-modal').classList.add('is-open');
        // Inject options setelah modal terbuka
        injectKategoriOptions(p.category || '');
        injectTipeProdukOptions(p.product_type || '');

        // Foto
        const pw = document.getElementById('photo-widget');
        if (pw) pw.remove();
        injectPhotoWidget(p.photo_url || '');
    } catch (err) {
        alert('Gagal memuat data produk: ' + err.message);
    }
}

async function saveProduct() {
    const id   = document.getElementById('product-id').value;
    const data = {
        id            : id || null,
        barcode       : document.getElementById('barcode').value.trim(),
        name          : document.getElementById('name').value.trim(),
        category      : document.getElementById('category').value,
        product_type  : (document.getElementById('product_type') || {}).value || null,
        purchase_price: document.getElementById('purchase_price').value,
        selling_price : document.getElementById('selling_price').value,
        stock         : document.getElementById('stock').value,
        min_stock     : document.getElementById('min_stock').value,
        unit          : document.getElementById('unit').value,
        entry_date    : document.getElementById('entry_date').value || null,
        shelf_life_days: document.getElementById('shelf_life_days').value || null,
        expired_date  : document.getElementById('expired_date').value || null,
    };

    // Ambil foto dari widget (base64 atau url lama)
    const photoInput = document.getElementById('photo-file-input');
    if (photoInput) {
        if (photoInput._base64) {
            // Foto baru dipilih — kirim sebagai base64
            data.photo_base64 = photoInput._base64;
        } else if (photoInput._existingUrl !== undefined) {
            // Tidak ganti foto — kirim URL lama agar tidak di-null-kan server
            // Kalau _existingUrl === '' berarti user klik Hapus Foto → kirim string kosong
            data.photo_url = photoInput._existingUrl;
        }
    }

    if (!data.barcode) { alert('Barcode wajib diisi'); return; }
    if (!data.name)    { alert('Nama produk wajib diisi'); return; }

    const btnSimpan = document.getElementById('btn-simpan');
    btnSimpan.disabled = true;
    btnSimpan.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

    try {
        const method = id ? 'PUT' : 'POST';
        const res = await fetch('backend/api/products.php', {
            method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();
        if (!res.ok || result.error) throw new Error(result.error || result.message || 'Gagal simpan');
        closeModal();
        // Reset semua filter supaya produk yang baru disimpan pasti muncul
        const sf = document.getElementById('search-product');   if (sf) sf.value = '';
        const cf = document.getElementById('filter-category');  if (cf) cf.value = '';
        const tf = document.getElementById('filter-type');      if (tf) tf.value = '';
        await loadProducts();
    } catch (err) {
        alert('Gagal menyimpan: ' + err.message);
    } finally {
        btnSimpan.disabled = false;
        btnSimpan.innerHTML = '<i class="fas fa-save"></i> Simpan Produk';
    }
}

async function deleteProduct(id, name, btn) {
    if (!confirm(`Hapus produk "${name}"?\nTindakan ini tidak dapat dibatalkan.`)) return;
    btn.disabled = true;
    try {
        const res = await fetch('backend/api/products.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const result = await res.json();
        if (!res.ok || result.error) throw new Error(result.error || 'Gagal hapus');
        loadProducts();
    } catch (err) {
        alert('Gagal hapus: ' + err.message);
        btn.disabled = false;
    }
}

// ============================================================
// FIFO AUTO-SYNC (dipanggil dari products.php)
// ============================================================
function syncFifo() {
    const entry = document.getElementById('entry_date').value;
    const shelf = parseInt(document.getElementById('shelf_life_days').value);
    if (entry && shelf > 0) {
        const d = new Date(entry);
        d.setDate(d.getDate() + shelf);
        document.getElementById('expired_date').value = d.toISOString().split('T')[0];
    }
}

function syncFromExpired() {
    const entry   = document.getElementById('entry_date').value;
    const expired = document.getElementById('expired_date').value;
    if (entry && expired) {
        const diff = Math.ceil((new Date(expired) - new Date(entry)) / 86400000);
        if (diff > 0) document.getElementById('shelf_life_days').value = diff;
    }
}

// ============================================================
// FOTO PRODUK — Widget upload inline
// ============================================================
function initImageInputStyle() { /* placeholder */ }

function injectPhotoWidget(existingUrl) {
    // Cegah duplikat
    if (document.getElementById('photo-widget')) return;

    const container = document.querySelector('.modal-form-footer');
    if (!container) return;

    const widget = document.createElement('div');
    widget.id = 'photo-widget';
    widget.style.cssText = 'margin-bottom:12px;';

    const hasPhoto = existingUrl && existingUrl.trim() !== '';
    widget.innerHTML = `
        <div style="font-size:12px;font-weight:500;color:#333;margin-bottom:6px;">
            <i class="fas fa-image" style="color:#4299e1;"></i> Foto Produk
            <small style="color:#718096;font-weight:400;">(opsional)</small>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <div id="photo-preview-wrap" style="width:64px;height:64px;border-radius:8px;
                 background:#f0f4f8;border:2px dashed #cbd5e0;display:flex;
                 align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                ${hasPhoto
                    ? `<img id="photo-preview-img" src="${existingUrl}" style="width:100%;height:100%;object-fit:cover;">`
                    : `<i class="fas fa-image" style="color:#cbd5e0;font-size:22px;"></i>`}
            </div>
            <div style="flex:1;">
                <label style="display:inline-flex;align-items:center;gap:6px;
                              padding:7px 14px;background:#ebf8ff;color:#2b6cb0;
                              border:1.5px solid #90cdf4;border-radius:6px;
                              cursor:pointer;font-size:12px;font-weight:600;">
                    <i class="fas fa-upload"></i> Pilih Foto
                    <input id="photo-file-input" type="file" accept="image/*"
                           style="display:none;" onchange="handlePhotoChange(this)">
                </label>
                ${hasPhoto ? `<button type="button" onclick="clearPhoto()"
                    style="margin-left:6px;padding:7px 12px;background:#fff5f5;
                           color:#c53030;border:1.5px solid #fc8181;border-radius:6px;
                           cursor:pointer;font-size:12px;font-weight:600;">
                    <i class="fas fa-trash"></i> Hapus
                </button>` : ''}
                <div style="font-size:10px;color:#a0aec0;margin-top:4px;">
                    Max 2MB · JPG/PNG/WEBP
                </div>
            </div>
        </div>`;

    container.parentNode.insertBefore(widget, container);

    // Simpan URL lama di input (untuk PUT tanpa ganti foto)
    const fileInput = widget.querySelector('#photo-file-input');
    fileInput._existingUrl = existingUrl || '';
}

function handlePhotoChange(input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran foto maksimal 2MB');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        input._base64 = e.target.result; // simpan base64
        const wrap = document.getElementById('photo-preview-wrap');
        if (wrap) wrap.innerHTML = `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
    };
    reader.readAsDataURL(file);
}

function clearPhoto() {
    const input = document.getElementById('photo-file-input');
    if (input) { input.value = ''; input._base64 = null; input._existingUrl = ''; }
    const wrap = document.getElementById('photo-preview-wrap');
    if (wrap) wrap.innerHTML = `<i class="fas fa-image" style="color:#cbd5e0;font-size:22px;"></i>`;
    // Hapus tombol hapus foto
    const pw = document.getElementById('photo-widget');
    if (pw) {
        const delBtn = pw.querySelector('button[onclick="clearPhoto()"]');
        if (delBtn) delBtn.remove();
    }
}

// ============================================================
// CAMERA SCANNER (kamera HP) — pakai library html5-qrcode
// ============================================================
const CAM = {
    scanner    : null,        // instance Html5Qrcode aktif
    facingMode : 'environment', // 'environment' = kamera belakang, 'user' = depan
    busy       : false        // cegah double-trigger saat 1 barcode kedetect
};

async function openCameraScanner() {
    const modal = document.getElementById('modal-camera-scan');
    if (!modal) return;

    if (typeof Html5Qrcode === 'undefined') {
        alert('Library kamera gagal dimuat, cek koneksi internet');
        return;
    }

    modal.classList.add('is-open');
    CAM.busy = false;

    try {
        if (!CAM.scanner) {
            CAM.scanner = new Html5Qrcode('camera-scan-reader');
        }
        await CAM.scanner.start(
            { facingMode: CAM.facingMode },
            {
                fps: 10,
                qrbox: { width: 260, height: 160 },
                aspectRatio: 1.0
            },
            onCameraDetected,
            () => { /* frame tanpa barcode — abaikan */ }
        );
        checkTorchSupport();
    } catch (err) {
        alert('Tidak bisa akses kamera: ' + (err?.message || err));
        closeCameraScanner();
    }
}

async function onCameraDetected(decodedText) {
    if (CAM.busy) return;   // 1 hasil scan saja sampai modal ditutup
    CAM.busy = true;

    const code = (decodedText || '').trim();
    await closeCameraScanner();

    // Isi field barcode & tampilkan status sukses (sama seperti scan USB/BT)
    const input      = document.getElementById('barcode');
    const statusEl   = document.getElementById('scan-status');
    const statusText = document.getElementById('scan-status-text');
    if (input) input.value = code;
    if (statusEl)   statusEl.className = 'scan-status success';
    if (statusText) statusText.textContent = '✅ Barcode terbaca: ' + code;
    if (statusEl) setTimeout(() => { statusEl.className = 'scan-status'; }, 1800);

    setTimeout(() => { document.getElementById('name')?.focus(); }, 200);
}

async function closeCameraScanner() {
    const modal = document.getElementById('modal-camera-scan');
    if (modal) modal.classList.remove('is-open');

    if (CAM.scanner) {
        try { await CAM.scanner.stop(); }
        catch (e) { /* sudah berhenti / belum sempat start, abaikan */ }
    }

    const torchBtn = document.getElementById('btn-torch');
    if (torchBtn) { torchBtn.style.display = 'none'; torchBtn.dataset.on = 'false'; torchBtn.style.background = ''; }
}

async function switchCameraScanner() {
    CAM.facingMode = CAM.facingMode === 'environment' ? 'user' : 'environment';
    try {
        if (CAM.scanner) await CAM.scanner.stop();
    } catch (e) {}
    openCameraScanner();
}

function checkTorchSupport() {
    const torchBtn = document.getElementById('btn-torch');
    if (!torchBtn || !CAM.scanner) return;
    try {
        const caps = CAM.scanner.getRunningTrackCapabilities
            ? CAM.scanner.getRunningTrackCapabilities()
            : {};
        torchBtn.style.display = caps && caps.torch ? 'flex' : 'none';
        torchBtn.dataset.on = 'false';
    } catch (e) {
        torchBtn.style.display = 'none';
    }
}

async function toggleTorchScanner() {
    const torchBtn = document.getElementById('btn-torch');
    if (!torchBtn || !CAM.scanner) return;
    const isOn = torchBtn.dataset.on === 'true';
    try {
        await CAM.scanner.applyVideoConstraints({ advanced: [{ torch: !isOn }] });
        torchBtn.dataset.on = (!isOn).toString();
        torchBtn.style.background = !isOn ? '#faf089' : '';
    } catch (e) {
        alert('Lampu kilat tidak didukung di perangkat ini');
    }
}

// ============================================================
// BARCODE SCANNER
// ============================================================
function initBarcodeScanner() {
    const btn        = document.getElementById('btn-scan-barcode');
    const input      = document.getElementById('barcode');
    const statusEl   = document.getElementById('scan-status');
    const statusText = document.getElementById('scan-status-text');
    if (!btn || !input) return;

    let scanMode    = false;
    let scanBuffer  = '';
    let bufferTimer = null;

    btn.addEventListener('click', function () {
        scanMode = !scanMode;
        if (scanMode) {
            btn.classList.add('scanning');
            if (statusEl) { statusEl.className = 'scan-status active'; }
            if (statusText) statusText.textContent = 'Mode scan aktif — arahkan scanner ke barcode produk...';
            input.value = '';
            input.focus();
        } else {
            deactivateScan();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (!document.getElementById('product-modal').classList.contains('is-open')) return;
        const active = document.activeElement;
        const ignoredFields = ['name','purchase_price','selling_price','stock','min_stock',
                               'entry_date','shelf_life_days','expired_date','category','unit'];
        if (ignoredFields.includes(active.id)) return;

        if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            scanBuffer += e.key;
            clearTimeout(bufferTimer);
            bufferTimer = setTimeout(() => { scanBuffer = ''; }, 100);
        }

        if (e.key === 'Enter') {
            const code = scanBuffer.replace(/\r?\n?$/, '').trim();
            scanBuffer = '';
            clearTimeout(bufferTimer);
            if (code.length >= 3) {
                e.preventDefault();
                handleScanResult(code);
            }
        }
    });

    let prevLength = 0;
    input.addEventListener('input', function () {
        const val = input.value;
        if (val.length - prevLength >= 6) {
            clearTimeout(bufferTimer);
            bufferTimer = setTimeout(function () {
                const code = input.value.trim();
                if (code.length >= 3) handleScanResult(code);
            }, 80);
        }
        prevLength = val.length;
    });

    function handleScanResult(code) {
        input.value = code;
        prevLength  = code.length;
        if (statusEl) statusEl.className = 'scan-status success';
        if (statusText) statusText.textContent = '✅ Barcode terbaca: ' + code;
        setTimeout(deactivateScan, 1800);
        setTimeout(function () {
            const nameEl = document.getElementById('name');
            if (nameEl) nameEl.focus();
        }, 200);
    }

    function deactivateScan() {
        scanMode = false;
        btn.classList.remove('scanning');
        if (statusEl) statusEl.className = 'scan-status';
    }
}